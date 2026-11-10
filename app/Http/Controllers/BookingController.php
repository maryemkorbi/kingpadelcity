<?php

namespace App\Http\Controllers;

use App\Exceptions\SlotTakenException;
use App\Models\Booking;
use App\Models\Coach;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly AvailabilityService $availability,
    ) {
    }

    /** The signed-in client's own bookings. */
    public function index(): View
    {
        $client = auth()->user()->client;

        abort_unless($client, 403);

        return view('bookings.index', [
            'upcoming' => Booking::with(['court', 'coach.staffMember', 'payment'])
                ->where('client_id', $client->id)
                ->where('starts_at', '>=', now())
                ->whereIn('state', [Booking::STATE_HELD, Booking::STATE_CONFIRMED])
                ->orderBy('starts_at')
                ->get(),
            'past' => Booking::with(['court', 'coach.staffMember', 'payment'])
                ->where('client_id', $client->id)
                ->where('starts_at', '<', now())
                ->orderByDesc('starts_at')
                ->limit(25)
                ->get(),
        ]);
    }

    /** Step 1 — clicking a free slot reserves it for ten minutes. */
    public function hold(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'court_id'  => ['required', 'integer', 'exists:courts,id'],
            'starts_at' => ['required', 'date'],
            'duration'  => ['required', 'integer', 'in:'.implode(',', AvailabilityService::DURATIONS)],
            'coach_id'  => ['nullable', 'integer', 'exists:coaches,id'],
        ]);

        $client = auth()->user()->client;

        if (! $client) {
            return back()->with('error',
                "Ce compte n'est pas rattaché à une fiche client. Utilisez le planning de la réception.");
        }

        $startsAt = Carbon::parse($data['starts_at']);
        $coach    = $data['coach_id'] ?? null ? Coach::find($data['coach_id']) : null;

        try {
            $booking = $this->bookings->hold(
                $data['court_id'], $client, $startsAt, $data['duration'], $coach
            );
        } catch (SlotTakenException $e) {
            return redirect()
                ->route('availability', ['date' => $startsAt->toDateString(), 'duration' => $data['duration']])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('bookings.confirm', $booking);
    }

    /** Step 2 — the summary shown while the hold is running. */
    public function confirmForm(Booking $booking): View|RedirectResponse
    {
        $this->authoriseOwner($booking);

        if ($booking->state !== Booking::STATE_HELD) {
            return redirect()->route('bookings.show', $booking);
        }

        return view('bookings.confirm', ['booking' => $booking->load(['court', 'coach.staffMember'])]);
    }

    /** Step 3 — confirm. The constraint has the final word. */
    public function confirm(Booking $booking): RedirectResponse
    {
        $this->authoriseOwner($booking);

        try {
            $this->bookings->confirm($booking);
        } catch (SlotTakenException $e) {
            return redirect()
                ->route('availability', ['date' => $booking->starts_at->toDateString()])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('bookings.show', $booking)
            ->with('status', 'Votre réservation est confirmée. Le paiement se fait à la réception.');
    }

    public function show(Booking $booking): View
    {
        $this->authoriseOwner($booking);

        return view('bookings.show', [
            'booking' => $booking->load(['court', 'client', 'coach.staffMember', 'payment']),
        ]);
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->authoriseOwner($booking);

        abort_unless(
            in_array($booking->state, [Booking::STATE_HELD, Booking::STATE_CONFIRMED], true),
            403
        );

        $this->bookings->cancel($booking, $request->string('reason')->toString() ?: null);

        return redirect()->route('bookings.index')->with(
            'status',
            $booking->charge_stands
                ? 'Réservation annulée. Annulation tardive : le montant reste dû à la réception.'
                : 'Réservation annulée. Aucun montant n\'est dû.'
        );
    }

    /** A client may only see and act on their own bookings. */
    private function authoriseOwner(Booking $booking): void
    {
        $user = auth()->user();

        if ($user->hasAnyRole(\App\Support\Roles::STAFF)) {
            return;
        }

        abort_unless($user->client_id === $booking->client_id, 403);
    }
}
