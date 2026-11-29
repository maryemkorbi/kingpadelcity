<?php

namespace App\Services;

use App\Exceptions\RuleRefusedException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\OpeningHour;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Works out what is free, held, booked, blocked or closed on a given day.
 *
 * The grid is a view of the data, never the authority on it. A slot shown as
 * free here may be taken a second later; the exclusion constraint on
 * `bookings` is what finally decides. This class exists so that a client is
 * rarely shown a slot they cannot have, not so that the rule is enforced here.
 */
class AvailabilityService
{
    /** The grid is drawn in half-hour rows. */
    public const SLOT_MINUTES = 30;

    /** Durations a client may book. */
    public const DURATIONS = [60, 90, 120];

    /** How far ahead the diary is open. */
    public const HORIZON_DAYS = 30;

    public const STATE_FREE    = 'free';
    public const STATE_HELD    = 'held';
    public const STATE_BOOKED  = 'booked';
    public const STATE_BLOCKED = 'blocked';
    public const STATE_CLOSED  = 'closed';
    public const STATE_PAST    = 'past';

    public function grid(Carbon $date, int $durationMinutes = 90): array
    {
        $hours = OpeningHour::where('day_of_week', $date->dayOfWeek)->first();

        if (! $hours || $hours->is_closed) {
            return ['times' => [], 'courts' => [], 'closed' => true];
        }

        $times  = $this->slotTimes($date, $hours->opens_at, $hours->closes_at);
        $courts = Court::active()->get();

        $bookings = Booking::live()
            ->whereDate('starts_at', $date->toDateString())
            ->with(['client', 'coach.staffMember'])
            ->get()
            ->groupBy('court_id');

        $blocks = CourtBlock::whereDate('starts_at', $date->toDateString())
            ->get()
            ->groupBy('court_id');

        $closesAt = $date->copy()->setTimeFromTimeString($hours->closes_at);

        $rows = [];

        foreach ($courts as $court) {
            $cells = [];

            foreach ($times as $slotStart) {
                $slotEnd = $slotStart->copy()->addMinutes(self::SLOT_MINUTES);

                $cells[$slotStart->format('H:i')] = $this->cellFor(
                    $slotStart,
                    $slotEnd,
                    $closesAt,
                    $durationMinutes,
                    $bookings->get($court->id, collect()),
                    $blocks->get($court->id, collect()),
                );
            }

            $rows[] = ['court' => $court, 'cells' => $cells];
        }

        return ['times' => $times, 'courts' => $rows, 'closed' => false];
    }

    /**
     * May a booking of this length be ATTEMPTED here? Checked on the server
     * before a hold is written, because the request can be sent by anything,
     * not only by the grid.
     *
     * It answers only the questions the database cannot: is the club open, is
     * the slot in the future and inside the horizon, does it start on the half
     * hour, and is the court blocked (court blocks live in their own table,
     * which the exclusion constraint does not see).
     *
     * It deliberately does NOT ask whether another booking overlaps. That
     * question has one judge, the bookings_no_overlap constraint: a check here
     * would be stale by the time the row is written, so the hold is attempted
     * and PostgreSQL accepts it or refuses it with SQLSTATE 23P01.
     */
    public function isBookable(int $courtId, Carbon $startsAt, int $durationMinutes): bool
    {
        $endsAt = $startsAt->copy()->addMinutes($durationMinutes);

        $hours = OpeningHour::where('day_of_week', $startsAt->dayOfWeek)->first();

        if (! $hours || $hours->is_closed) {
            return false;
        }

        $opensAt  = $startsAt->copy()->setTimeFromTimeString($hours->opens_at);
        $closesAt = $startsAt->copy()->setTimeFromTimeString($hours->closes_at);

        if ($startsAt->lt($opensAt) || $endsAt->gt($closesAt) || $startsAt->isPast()) {
            return false;
        }

        // Outside the booking horizon.
        if ($startsAt->gt(now()->addDays(self::HORIZON_DAYS)->endOfDay())) {
            return false;
        }

        // Slots start on the half hour; anything else did not come from the grid.
        if ((int) $startsAt->format('i') % self::SLOT_MINUTES !== 0 || (int) $startsAt->format('s') !== 0) {
            return false;
        }

        $blocked = CourtBlock::where('court_id', $courtId)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();

        return ! $blocked;
    }

    /**
     * Use case "Block a court": closes a court for maintenance or a private
     * event. A period that still holds live bookings is refused, and the desk
     * is asked to cancel them first, rather than the platform cancelling them
     * without warning (Table 2.6).
     *
     * Blocks live in their own table, so this check is made here and not by
     * the exclusion constraint, which only compares bookings with bookings.
     */
    public function blockCourt(int $courtId, Carbon $startsAt, Carbon $endsAt, string $reason, ?int $createdBy = null): CourtBlock
    {
        if ($endsAt->lte($startsAt)) {
            throw new RuleRefusedException('La fin du blocage doit être postérieure à son début.');
        }

        $clash = Booking::live()
            ->where('court_id', $courtId)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();

        if ($clash) {
            throw new RuleRefusedException(
                'Des réservations existent sur cette période. Annulez-les avant de bloquer le terrain.'
            );
        }

        return CourtBlock::create([
            'court_id'   => $courtId,
            'starts_at'  => $startsAt,
            'ends_at'    => $endsAt,
            'reason'     => $reason,
            'created_by' => $createdBy,
        ]);
    }

    /** @return Carbon[] */
    private function slotTimes(Carbon $date, string $opensAt, string $closesAt): array
    {
        $cursor = $date->copy()->setTimeFromTimeString($opensAt);
        $end    = $date->copy()->setTimeFromTimeString($closesAt);
        $times  = [];

        while ($cursor->lt($end)) {
            $times[] = $cursor->copy();
            $cursor->addMinutes(self::SLOT_MINUTES);
        }

        return $times;
    }

    private function cellFor(
        Carbon $slotStart,
        Carbon $slotEnd,
        Carbon $closesAt,
        int $durationMinutes,
        Collection $bookings,
        Collection $blocks,
    ): array {
        $booking = $bookings->first(
            fn (Booking $b) => $b->starts_at->lt($slotEnd) && $b->ends_at->gt($slotStart)
        );

        if ($booking) {
            return [
                'state'    => $booking->state === Booking::STATE_HELD ? self::STATE_HELD : self::STATE_BOOKED,
                'bookable' => false,
                'label'    => $booking->state === Booking::STATE_HELD
                    ? __('kpc.states.held')
                    : $booking->client?->full_name,
                'booking'  => $booking,
            ];
        }

        $block = $blocks->first(
            fn (CourtBlock $b) => $b->starts_at->lt($slotEnd) && $b->ends_at->gt($slotStart)
        );

        if ($block) {
            return ['state' => self::STATE_BLOCKED, 'bookable' => false, 'label' => $block->reason];
        }

        if ($slotStart->isPast()) {
            return ['state' => self::STATE_PAST, 'bookable' => false, 'label' => null];
        }

        // Free, but a booking of the chosen length may not fit before closing
        // or may run into a booking further down the column.
        $wouldEnd = $slotStart->copy()->addMinutes($durationMinutes);

        $fits = $wouldEnd->lte($closesAt)
            && ! $bookings->contains(fn (Booking $b) => $b->starts_at->lt($wouldEnd) && $b->ends_at->gt($slotStart))
            && ! $blocks->contains(fn (CourtBlock $b) => $b->starts_at->lt($wouldEnd) && $b->ends_at->gt($slotStart));

        return [
            'state'    => self::STATE_FREE,
            'bookable' => $fits,
            'label'    => null,
        ];
    }
}
