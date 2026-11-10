<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Client;
use App\Models\Court;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    public function definition(): array
    {
        $startsAt = now()->addDay()->setTime(10, 0);

        return [
            'court_id'     => Court::factory(),
            'client_id'    => Client::factory(),
            'starts_at'    => $startsAt,
            'ends_at'      => $startsAt->copy()->addMinutes(90),
            'state'        => Booking::STATE_CONFIRMED,
            'rate_applied' => 60.000,
        ];
    }
}
