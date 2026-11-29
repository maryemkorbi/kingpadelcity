<?php

namespace App\Services;

use App\Exceptions\RuleRefusedException;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Use case "Record a payment". Money is taken at reception, never online, so a
 * payment row means cash, card or a transfer actually received at the desk.
 */
class PaymentService
{
    /**
     * Records the money received for a booking and returns the payment with
     * its receipt number.
     *
     * The booking row is locked for the length of the transaction. Two
     * receptionists, or one double click, can send the same payment twice at
     * the same moment; the second request waits for the first, then finds the
     * booking settled and is refused, instead of producing a second receipt.
     */
    public function record(Booking $booking, string $method, ?int $receivedBy = null): Payment
    {
        return DB::transaction(function () use ($booking, $method, $receivedBy) {
            $locked = Booking::lockForUpdate()->findOrFail($booking->id);

            if (Payment::where('booking_id', $locked->id)->exists()) {
                throw new RuleRefusedException('Cette réservation est déjà réglée.');
            }

            if (! $locked->isPayable()) {
                throw new RuleRefusedException("Cette réservation n'a aucun montant à régler.");
            }

            // The amount is the one the booking was sold at, never today's rate.
            $payment = Payment::create([
                'booking_id'  => $locked->id,
                'amount'      => $locked->rate_applied,
                'method'      => $method,
                'paid_at'     => now(),
                'received_by' => $receivedBy,
            ]);

            // The receipt number is assigned by a database sequence, so it has
            // to be read back rather than guessed.
            $payment->refresh();

            // A session that has taken place without being marked is marked
            // completed by its payment (Table 2.5, alternative scenario).
            if ($locked->state === Booking::STATE_CONFIRMED && $locked->starts_at->isPast()) {
                $locked->update(['state' => Booking::STATE_COMPLETED]);
            }

            return $payment;
        });
    }
}
