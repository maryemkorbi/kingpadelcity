<?php

namespace App\Http\Controllers;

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

        return view('bookings.availability', [
            'date'     => $date,
            'duration' => $duration,
            'grid'     => $this->availability->grid($date, $duration),
        ]);
    }
}
