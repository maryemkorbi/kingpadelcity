<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Client;
use App\Models\Payment;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'bookingsToday' => Booking::live()->forDay(today()->toDateString())->count(),
            'bookingsWeek'  => Booking::live()
                ->whereBetween('starts_at', [now()->startOfWeek(), now()->endOfWeek()])
                ->count(),
            'clients'       => Client::active()->count(),
            'takingsToday'  => Payment::whereDate('paid_at', today())->sum('amount'),
            'nextBookings'  => Booking::with(['court', 'client', 'coach.staffMember'])
                ->live()
                ->where('starts_at', '>=', now())
                ->orderBy('starts_at')
                ->limit(10)
                ->get(),
        ]);
    }
}
