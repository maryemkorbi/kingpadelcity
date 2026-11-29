<?php

namespace App\Http\Controllers;

use App\Exceptions\RuleRefusedException;
use App\Exceptions\SlotTakenException;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Coach;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The reception's view of the day: every court, every booking, and the actions
 * taken at the desk — booking a walk-in, blocking a court, recording a no-show.
 */
class PlanningController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly BookingService $bookings,
    ) {
    }

    public function index(Request $request): View
    {
        $date = $request->date('date')
            ? Carbon::parse($request->string('date')->toString())
            : Carbon::today();

        $duration = (int) $request->integer('duration', 90);

        if (! in_array($duration, AvailabilityService::DURATIONS, true)) {
            $duration = 90;
        }

        return view('planning.index', [
            'date'     => $date,
            'duration' => $duration,
            'grid'     => $this->availability->grid($date, $duration),
            'courts'   => Court::active()->get(),
            'coaches'  => Coach::with('staffMember')->where('active', true)->get(),
            'bookings' => Booking::with(['court', 'client', 'coach.staffMember', 'payment'])
                ->whereDate('starts_at', $date->toDateString())
                ->orderBy('starts_at')
                ->get(),
        ]);
    }

    /**
     * FR-02-15 — a walk-in client is booked in at the desk with a name and a
     * telephone only. If that telephone is already known the existing client is
     * reused, so the desk cannot create a second record for the same person.
     */
    public function walkIn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'court_id'  => ['required', 'integer', 'exists:courts,id'],
            'starts_at' => ['required', 'date'],
            'duration'  => ['required', 'integer', 'in:'.implode(',', AvailabilityService::DURATIONS)],
            'forename'  => ['required', 'string', 'max:100'],
            'surname'   => ['required', 'string', 'max:100'],
            'telephone' => ['required', 'string', 'max:30'],
            'coach_id'  => ['nullable', 'integer', 'exists:coaches,id'],
        ]);

        $startsAt = Carbon::parse($data['starts_at']);

        if (! $this->availability->isBookable($data['court_id'], $startsAt, $data['duration'])) {
            return back()->with('error', "Ce créneau n'est pas réservable.");
        }

        try {
            $booking = DB::transaction(function () use ($data, $startsAt) {
                $client = Client::firstOrCreate(
                    ['telephone' => Client::normalizeTelephone($data['telephone'])],
                    ['forename' => $data['forename'], 'surname' => $data['surname']]
                );

                $coach = isset($data['coach_id']) ? Coach::find($data['coach_id']) : null;

                $booking = $this->bookings->hold(
                    $data['court_id'], $client, $startsAt, $data['duration'], $coach
                );

                // A desk booking is confirmed at once: the client is standing there.
                return $this->bookings->confirm($booking);
            });
        } catch (SlotTakenException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('planning', ['date' => $startsAt->toDateString()])
            ->with('status', 'Réservation enregistrée pour '.$booking->client->full_name.'.');
    }

    /** FR-02-17 — close a court for maintenance or a private event. */
    public function block(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'court_id'  => ['required', 'integer', 'exists:courts,id'],
            'starts_at' => ['required', 'date'],
            'ends_at'   => ['required', 'date', 'after:starts_at'],
            'reason'    => ['required', 'string', 'max:255'],
        ]);

        $startsAt = Carbon::parse($data['starts_at']);

        try {
            $this->availability->blockCourt(
                $data['court_id'], $startsAt, Carbon::parse($data['ends_at']), $data['reason'], auth()->id()
            );
        } catch (RuleRefusedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('planning', ['date' => $startsAt->toDateString()])
            ->with('status', 'Terrain bloqué.');
    }

    public function unblock(CourtBlock $block): RedirectResponse
    {
        $date = $block->starts_at->toDateString();
        $block->delete();

        return redirect()->route('planning', ['date' => $date])->with('status', 'Blocage levé.');
    }

    /** FR-02-16 — record what actually happened to a booking. */
    public function setState(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'state' => ['required', 'in:'.implode(',', [
                Booking::STATE_COMPLETED,
                Booking::STATE_NO_SHOW,
                Booking::STATE_CANCELLED,
            ])],
        ]);

        if ($data['state'] === Booking::STATE_CANCELLED) {
            try {
                $this->bookings->cancel($booking, 'Annulée à la réception');
            } catch (RuleRefusedException $e) {
                return back()->with('error', $e->getMessage());
            }

            return back()->with('status', $booking->charge_stands
                ? 'Réservation annulée. Annulation tardive : le montant reste dû.'
                : 'Réservation annulée. Aucun montant n\'est dû.');
        }

        $booking->update(['state' => $data['state']]);

        return back()->with('status', 'Réservation mise à jour.');
    }
}
