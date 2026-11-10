<?php

use App\Models\Booking;
use App\Models\Client;
use App\Models\Court;
use App\Models\Payment;
use Illuminate\Database\QueryException;

it('refuses a second client with the same e-mail', function () {
    Client::factory()->create(['email' => 'doublon@example.tn']);

    expect(fn () => Client::factory()->create(['email' => 'doublon@example.tn']))
        ->toThrow(QueryException::class);
});
// FR-04-05.

it('refuses a second client with the same telephone', function () {
    Client::factory()->create(['telephone' => '20000000']);

    expect(fn () => Client::factory()->create(['telephone' => '20000000']))
        ->toThrow(QueryException::class);
});

it('gives every receipt a different number', function () {
    $court = Court::factory()->create();

    $numbers = collect(range(1, 5))->map(function (int $i) use ($court) {
        $booking = Booking::factory()->create([
            'court_id'  => $court->id,
            'starts_at' => now()->addDays($i)->setTime(10, 0),
            'ends_at'   => now()->addDays($i)->setTime(11, 30),
        ]);

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'amount'     => 60.000,
            'method'     => Payment::METHOD_CASH,
            'paid_at'    => now(),
        ]);

        return $payment->refresh()->receipt_number;
    });

    expect($numbers->unique())->toHaveCount(5)
        ->and($numbers->first())->toBeLessThan($numbers->last());
});
// FR-06-04: the numbers come from a PostgreSQL sequence, not from counting rows.
