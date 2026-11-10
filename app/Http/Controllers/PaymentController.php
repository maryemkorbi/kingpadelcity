<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Money is taken at reception, never online. A payment row therefore means
 * cash, card or transfer actually received at the desk.
 */
class PaymentController extends Controller
{
    /** The day's takings, totalled by method, plus what is still owed. */
    public function index(Request $request): View
    {
        $date = $request->date('date')
            ? Carbon::parse($request->string('date')->toString())
            : Carbon::today();

        $payments = Payment::with(['booking.client', 'booking.court'])
            ->whereDate('paid_at', $date->toDateString())
            ->orderBy('paid_at')
            ->get();

        return view('payments.index', [
            'date'       => $date,
            'payments'   => $payments,
            'byMethod'   => $payments->groupBy('method')->map->sum('amount'),
            'total'      => $payments->sum('amount'),
            'outstanding' => Booking::with(['client', 'court'])
                ->whereIn('state', [Booking::STATE_COMPLETED, Booking::STATE_NO_SHOW])
                ->whereDoesntHave('payment')
                ->whereDate('starts_at', '<=', $date->toDateString())
                ->orderByDesc('starts_at')
                ->limit(50)
                ->get(),
        ]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'method' => ['required', 'in:'.implode(',', Payment::METHODS)],
        ]);

        if ($booking->payment) {
            return back()->with('error', 'Cette réservation est déjà réglée.');
        }

        $payment = Payment::create([
            'booking_id'  => $booking->id,
            'amount'      => $booking->rate_applied,
            'method'      => $data['method'],
            'paid_at'     => now(),
            'received_by' => auth()->id(),
        ]);

        // The receipt number is assigned by a database sequence, so it has to
        // be read back rather than guessed.
        $payment->refresh();

        if ($booking->state === Booking::STATE_CONFIRMED && $booking->starts_at->isPast()) {
            $booking->update(['state' => Booking::STATE_COMPLETED]);
        }

        return back()->with('status', 'Paiement enregistré — reçu '.$payment->receipt_reference.'.');
    }

    /** A printable receipt (FR-06-04). */
    public function receipt(Request $request, Payment $payment)
    {
        $payment->load(['booking.client', 'booking.court', 'booking.coach.staffMember']);

        $pdf  = Pdf::loadView('payments.receipt', ['payment' => $payment]);
        $file = 'recu-'.$payment->receipt_reference.'.pdf';

        // ?inline=1 opens the receipt in the browser instead of downloading it,
        // which is what the desk wants when it only needs to read a number back
        // to a client on the telephone.
        return $request->boolean('inline')
            ? $pdf->stream($file)
            : $pdf->download($file);
    }
}
