<?php

namespace App\Http\Controllers;

use App\Models\Coach;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability)
    {
    }

    public function __invoke(Request $request): View
    {
        $date = $request->date('date')
            ? Carbon::parse($request->string('date')->toString())
            : Carbon::today();

        // Bookings open for the next 30 days only.
        if ($date->lt(Carbon::today())) {
            $date = Carbon::today();
        }

        $duration = (int) $request->integer('duration', 90);

        if (! in_array($duration, AvailabilityService::DURATIONS, true)) {
            $duration = 90;
        }

        /*
         * FR-03 — a coaching session is a booking that carries a coach. The
         * client chooses the coach here, before picking a slot, and the choice
         * travels with the hold. Nothing else in the booking path changes,
         * which is the whole point of keeping one bookings table.
         */
        $coachId = $request->integer('coach_id') ?: null;

        if ($coachId !== null && ! Coach::where('id', $coachId)->where('active', true)->exists()) {
            $coachId = null;
        }

        return view('bookings.availability', [
            'date'     => $date,
            'duration' => $duration,
            'coaches'  => Coach::with('staffMember')->where('active', true)->get(),
            'coachId'  => $coachId,
            'grid'     => $this->availability->grid($date, $duration),
        ]);
    }
}
