<?php

namespace App\Services;

use App\Exceptions\RuleRefusedException;
use App\Exceptions\SlotTakenException;
use App\Mail\BookingConfirmed;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Coach;
use App\Models\Rate;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class BookingService
{
    /**
     * PostgreSQL's SQLSTATE for exclusion_violation. This is the code the
     * database returns when bookings_no_overlap refuses a row, and the only
     * thing that distinguishes "somebody else got that slot" from a genuine
     * fault we should not swallow.
     */
    private const EXCLUSION_VIOLATION = '23P01';

    /** Hours before the start after which a cancellation still carries a charge. */
    public const FREE_CANCELLATION_HOURS = 24;

    /**
     * Reserve a slot for ten minutes while the client fills in the form.
     *
     * Notice what this method does NOT do: it does not check whether the slot
     * is free before writing. Such a check cannot make the write safe, because
     * another request can take the slot in the microseconds between the check
     * and the insert. The constraint on the table is the check, and it is
     * applied by PostgreSQL at the moment of writing, where no race can get in.
     */
    public function hold(int $courtId, Client $client, Carbon $startsAt, int $durationMinutes, ?Coach $coach = null): Booking
    {
        $endsAt = $startsAt->copy()->addMinutes($durationMinutes);
        $rate   = Rate::activeFor($startsAt);

        if (! $rate) {
            // Refuse rather than sell a court for nothing. A missing rate is a
            // configuration fault, and silently pricing at zero would hide it
            // until somebody read the revenue report.
            throw new SlotTakenException(
                "Aucun tarif n'est défini pour ce créneau. Contactez la réception."
            );
        }

        $amount = (float) $rate->amountFor($client);

        if ($coach) {
            $amount += (float) $coach->session_fee;
        }

        /*
         * No availability check comes before this write: the row is inserted
         * and PostgreSQL decides. The insert runs in its own transaction so
         * that a refusal (SQLSTATE 23P01) leaves any enclosing transaction —
         * the desk's walk-in booking, for instance — still usable.
         */
        try {
            return DB::transaction(fn () => Booking::create([
                'court_id' => $courtId,
                'client_id' => $client->id,
                'coach_id' => $coach?->id,
                'rate_id' => $rate?->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'state' => Booking::STATE_HELD,
                // Stored, not referenced: a later price change must not alter
                // what this booking was sold for (FR-08-06).
                'rate_applied' => $amount,
                'held_until' => now()->addMinutes(Booking::HOLD_MINUTES),
                'created_by' => auth()->id(),
            ]));
        } catch (QueryException $e) {
            throw $this->translate($e);
        }
    }

    /**
     * Turn a hold into a confirmed booking.
     *
     * The state change is wrapped in a transaction and re-reads the row, so a
     * hold that expired while the form was open cannot be confirmed. The
     * exclusion constraint covers both `held` and `confirmed`, so this update
     * is itself checked against every other live booking on that court.
     */
    public function confirm(Booking $booking): Booking
    {
        try {
            /*
             * The outcome is returned, not thrown, from inside the
             * transaction. Throwing would roll the transaction back — and the
             * expiry written just above it would be rolled back with it,
             * leaving the slot held by a booking the client was already told
             * had expired.
             */
            $outcome = DB::transaction(function () use ($booking) {
                $fresh = Booking::lockForUpdate()->findOrFail($booking->id);

                if ($fresh->state !== Booking::STATE_HELD) {
                    return ['refused' => "Cette réservation n'est plus en attente de confirmation."];
                }

                if ($fresh->held_until !== null && $fresh->held_until->isPast()) {
                    $fresh->update([
                        'state'      => Booking::STATE_EXPIRED,
                        'held_until' => null,
                    ]);

                    return ['refused' => 'Le délai de dix minutes est écoulé et le créneau a été libéré.'];
                }

                $fresh->update([
                    'state'      => Booking::STATE_CONFIRMED,
                    'held_until' => null,
                ]);

                return ['booking' => $fresh];
            });

            if (isset($outcome['refused'])) {
                throw new SlotTakenException($outcome['refused']);
            }
        } catch (QueryException $e) {
            throw $this->translate($e);
        }

        $this->sendConfirmation($outcome['booking']);

        return $outcome['booking'];
    }

    /**
     * Step 6 of "Book a court": the confirmation e-mail.
     *
     * It leaves only once the booking is committed. At the desk, confirm() runs
     * inside the walk-in transaction, and a message sent before that
     * transaction commits could announce a booking that was then rolled back.
     *
     * A client booked at the desk from a name and a telephone may have no
     * e-mail address; nothing is sent then. And a mail service that fails must
     * not undo a booking the database has already accepted, so the failure is
     * logged and the booking stands.
     */
    private function sendConfirmation(Booking $booking): void
    {
        DB::afterCommit(function () use ($booking) {
            $email = $booking->client()->value('email');

            if (! $email) {
                return;
            }

            try {
                Mail::to($email)->send(new BookingConfirmed($booking));
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    /**
     * Cancel a booking.
     *
     * BR-05: a cancellation 24 hours or more before the start costs nothing.
     * Later than that the charge stands and is recorded against the client as
     * unpaid, because the court could no longer be resold.
     */
    public function cancel(Booking $booking, ?string $reason = null): Booking
    {
        if (! in_array($booking->state, [Booking::STATE_HELD, Booking::STATE_CONFIRMED], true)) {
            throw new RuleRefusedException('Seule une réservation en attente ou confirmée peut être annulée.');
        }

        // Use case "Cancel a booking": a session that has already begun can no
        // longer be cancelled; it is recorded as completed or as an absence.
        if (! $booking->starts_at->isFuture()) {
            throw new RuleRefusedException(
                'La séance a déjà commencé : elle ne peut plus être annulée. Marquez-la terminée ou en absence.'
            );
        }

        $late = now()->diffInHours($booking->starts_at, false) < self::FREE_CANCELLATION_HOURS;

        $booking->update([
            'state'               => Booking::STATE_CANCELLED,
            'cancelled_at'        => now(),
            'cancellation_reason' => $reason,
            'charge_stands'       => $late,
        ]);

        return $booking;
    }

    /**
     * Release holds whose ten minutes have run out. Called every minute by the
     * scheduler. Until this runs, an abandoned hold keeps blocking its slot —
     * which is correct, because the constraint covers `held` too.
     */
    public function expireStaleHolds(): int
    {
        return Booking::where('state', Booking::STATE_HELD)
            ->whereNotNull('held_until')
            ->where('held_until', '<', now())
            ->update(['state' => Booking::STATE_EXPIRED, 'held_until' => null]);
    }

    /**
     * An exclusion violation means the slot went to somebody else. Anything
     * else is a real database fault and must not be disguised as one.
     */
    private function translate(QueryException $e): \Throwable
    {
        $sqlState = $e->errorInfo[0] ?? null;

        if ($sqlState === self::EXCLUSION_VIOLATION) {
            return new SlotTakenException(
                'Ce créneau vient d\'être réservé par quelqu\'un d\'autre. Choisissez un autre horaire.'
            );
        }

        return $e;
    }
}
