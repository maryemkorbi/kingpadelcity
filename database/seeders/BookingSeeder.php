<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Client;
use App\Models\Coach;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Rate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class BookingSeeder extends Seeder
{
    /**
     * Bookings are laid out on a two-hour grid and last ninety minutes, so no
     * two can overlap on the same court. That is not a convenience: the
     * exclusion constraint on `bookings` would reject the seeder outright if
     * this produced an overlap, which makes the seeder a first proof that the
     * rule works.
     */
    public function run(): void
    {
        $courts  = Court::active()->get();
        $clients = Client::query()->get();
        $coaches = Coach::query()->get();

        if ($courts->isEmpty() || $clients->isEmpty()) {
            return;
        }

        $startHours = [8, 10, 12, 14, 16, 18, 20];
        $seed       = 20261110;

        foreach (range(-14, 13) as $dayOffset) {
            $day = Carbon::today()->addDays($dayOffset);

            foreach ($courts as $court) {
                // Two or three bookings per court per day, busier at weekends.
                $perDay = in_array($day->dayOfWeek, [0, 5, 6], true) ? 4 : 2;

                $hours = $startHours;
                shuffle($hours);
                $chosen = array_slice($hours, 0, $perDay);

                foreach ($chosen as $hour) {
                    $seed      = ($seed * 1103515245 + 12345) % 2147483648;
                    $client    = $clients[$seed % $clients->count()];
                    $startsAt  = $day->copy()->setTime($hour, 0);
                    $endsAt    = $startsAt->copy()->addMinutes(90);
                    $rate      = Rate::activeFor($startsAt);
                    $isCoached = $coaches->isNotEmpty() && ($seed % 7 === 0);

                    $state = match (true) {
                        $startsAt->isPast() && $seed % 11 === 0 => Booking::STATE_NO_SHOW,
                        $startsAt->isPast()                     => Booking::STATE_COMPLETED,
                        default                                 => Booking::STATE_CONFIRMED,
                    };

                    $amount = $rate ? $rate->amountFor($client) : 60.000;
                    if ($isCoached) {
                        $amount += $coaches[$seed % $coaches->count()]->session_fee;
                    }

                    $booking = Booking::create([
                        'court_id'     => $court->id,
                        'client_id'    => $client->id,
                        'coach_id'     => $isCoached ? $coaches[$seed % $coaches->count()]->id : null,
                        'rate_id'      => $rate?->id,
                        'starts_at'    => $startsAt,
                        'ends_at'      => $endsAt,
                        'state'        => $state,
                        'rate_applied' => $amount,
                    ]);

                    // Payment is taken at reception, so only sessions that
                    // actually took place have a payment against them.
                    if ($state === Booking::STATE_COMPLETED) {
                        Payment::create([
                            'booking_id' => $booking->id,
                            'amount'     => $amount,
                            'method'     => [Payment::METHOD_CASH, Payment::METHOD_CARD][$seed % 2],
                            'paid_at'    => $startsAt,
                        ]);
                    }
                }
            }
        }
    }
}
