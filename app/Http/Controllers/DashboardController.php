<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Client;
use App\Models\Payment;
use App\Support\Roles;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The dashboard shows two different things to two different audiences.
     *
     * A client sees their own bookings and nothing else. Club-wide figures —
     * other clients' names, the day's takings — belong to staff. Role is
     * decided here rather than hidden in the template, so that the data is
     * never loaded for someone who may not see it.
     */
    public function __invoke(): View
    {
        return auth()->user()->hasAnyRole(Roles::STAFF)
            ? $this->staffDashboard()
            : $this->clientDashboard();
    }

    private function staffDashboard(): View
    {
        return view('dashboard-staff', [
            'bookingsToday' => Booking::live()->forDay(today()->toDateString())->count(),
            'bookingsWeek'  => Booking::live()
                ->whereBetween('starts_at', [now()->startOfWeek(), now()->endOfWeek()])
                ->count(),
            'clients'      => Client::active()->count(),
            'takingsToday' => Payment::whereDate('paid_at', today())->sum('amount'),
            'unpaid'       => Booking::query()
                ->whereIn('state', [Booking::STATE_COMPLETED, Booking::STATE_NO_SHOW])
                ->whereDoesntHave('payment')
                ->count(),
            'nextBookings' => Booking::with(['court', 'client', 'coach.staffMember'])
                ->live()
                ->where('starts_at', '>=', now())
                ->orderBy('starts_at')
                ->limit(10)
                ->get(),
        ]);
    }

    private function clientDashboard(): View
    {
        $client = auth()->user()->client;

        $mine = Booking::query()->where('client_id', $client?->id);

        return view('dashboard-client', [
            'client'   => $client,
            'upcoming' => (clone $mine)
                ->with(['court', 'coach.staffMember'])
                ->live()
                ->where('starts_at', '>=', now())
                ->orderBy('starts_at')
                ->limit(5)
                ->get(),
            'playedThisYear' => (clone $mine)
                ->where('state', Booking::STATE_COMPLETED)
                ->whereYear('starts_at', now()->year)
                ->count(),
            'outstanding' => (clone $mine)
                ->whereIn('state', [Booking::STATE_COMPLETED, Booking::STATE_NO_SHOW])
                ->whereDoesntHave('payment')
                ->sum('rate_applied'),
        ]);
    }
}
