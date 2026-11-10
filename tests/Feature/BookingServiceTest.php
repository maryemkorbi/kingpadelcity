<?php

use App\Exceptions\SlotTakenException;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Court;
use App\Models\Rate;
use App\Services\BookingService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->service = app(BookingService::class);
    $this->court   = Court::factory()->create();
    Rate::factory()->create();
});

it('prices a booking at the member rate for a member', function () {
    $member = Client::factory()->member()->create();

    $booking = $this->service->hold(
        $this->court->id, $member, Carbon::parse('2026-12-01 10:00'), 90
    );

    expect((float) $booking->rate_applied)->toBe(50.0);
});

it('keeps the price a booking was sold at when the rate later changes', function () {
    $client  = Client::factory()->create();
    $booking = $this->service->hold(
        $this->court->id, $client, Carbon::parse('2026-12-01 10:00'), 90
    );

    Rate::query()->update(['standard_amount' => 999.000]);

    expect((float) $booking->fresh()->rate_applied)->toBe(60.0);
});
// FR-08-06. This is why rate_applied is stored on the booking instead of read from rates.

it('tells the client when the slot has gone rather than failing', function () {
    $one = Client::factory()->create();
    $two = Client::factory()->create();

    $this->service->hold($this->court->id, $one, Carbon::parse('2026-12-01 10:00'), 90);

    expect(fn () => $this->service->hold($this->court->id, $two, Carbon::parse('2026-12-01 10:00'), 90))
        ->toThrow(SlotTakenException::class);
});

it('refuses to confirm a hold whose ten minutes have run out', function () {
    $client  = Client::factory()->create();
    $booking = $this->service->hold(
        $this->court->id, $client, Carbon::parse('2026-12-01 10:00'), 90
    );

    $booking->update(['held_until' => now()->subMinute()]);

    expect(fn () => $this->service->confirm($booking))->toThrow(SlotTakenException::class);

    // The expiry must survive: it is written inside a transaction that the
    // refusal used to roll back.
    expect($booking->fresh()->state)->toBe(Booking::STATE_EXPIRED);
});

it('releases holds that are past their deadline', function () {
    $client = Client::factory()->create();

    $booking = $this->service->hold(
        $this->court->id, $client, Carbon::parse('2026-12-01 10:00'), 90
    );
    $booking->update(['held_until' => now()->subMinutes(5)]);

    expect($this->service->expireStaleHolds())->toBe(1)
        ->and($booking->fresh()->state)->toBe(Booking::STATE_EXPIRED);
});

it('charges nothing for a cancellation more than 24 hours ahead', function () {
    $booking = Booking::factory()->create([
        'court_id'  => $this->court->id,
        'starts_at' => now()->addDays(3),
        'ends_at'   => now()->addDays(3)->addMinutes(90),
    ]);

    $this->service->cancel($booking);

    expect($booking->fresh()->charge_stands)->toBeFalse();
});

it('keeps the charge for a cancellation inside 24 hours', function () {
    $booking = Booking::factory()->create([
        'court_id'  => $this->court->id,
        'starts_at' => now()->addHours(3),
        'ends_at'   => now()->addHours(3)->addMinutes(90),
    ]);

    $this->service->cancel($booking);

    expect($booking->fresh()->charge_stands)->toBeTrue();
});
// BR-05: inside the threshold the court can no longer be resold.
