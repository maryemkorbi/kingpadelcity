<?php

/*
|--------------------------------------------------------------------------
| BR-01 — no two live bookings may overlap on the same court
|--------------------------------------------------------------------------
| These tests write directly to the table. They deliberately bypass the
| services and controllers, because what is under test is the database
| constraint itself: if the rule only held when the application remembered to
| ask for it, it would not be a rule.
*/

use App\Models\Booking;
use App\Models\Client;
use App\Models\Coach;
use App\Models\Court;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function bookingOn(Court $court, string $start, string $end, string $state = Booking::STATE_CONFIRMED): Booking
{
    return Booking::create([
        'court_id'     => $court->id,
        'client_id'    => Client::factory()->create()->id,
        'starts_at'    => $start,
        'ends_at'      => $end,
        'state'        => $state,
        'rate_applied' => 60.000,
    ]);
}

it('refuses two overlapping bookings on the same court', function () {
    $court = Court::factory()->create();

    bookingOn($court, '2026-12-01 10:00', '2026-12-01 11:30');

    expect(fn () => bookingOn($court, '2026-12-01 11:00', '2026-12-01 12:30'))
        ->toThrow(QueryException::class);
});

it('allows the same hours on a different court', function () {
    $a = Court::factory()->create();
    $b = Court::factory()->create();

    bookingOn($a, '2026-12-01 10:00', '2026-12-01 11:30');
    $second = bookingOn($b, '2026-12-01 10:00', '2026-12-01 11:30');

    expect($second->exists)->toBeTrue();
});

it('allows two bookings that touch but do not overlap', function () {
    $court = Court::factory()->create();

    bookingOn($court, '2026-12-01 10:00', '2026-12-01 11:30');
    $second = bookingOn($court, '2026-12-01 11:30', '2026-12-01 13:00');

    expect($second->exists)->toBeTrue();
});
// A range in PostgreSQL excludes its upper bound, so 11:30–13:00 does not overlap 10:00–11:30.

it('frees the slot once a booking is cancelled', function () {
    $court = Court::factory()->create();

    $first = bookingOn($court, '2026-12-01 10:00', '2026-12-01 11:30');
    $first->update(['state' => Booking::STATE_CANCELLED]);

    $second = bookingOn($court, '2026-12-01 10:00', '2026-12-01 11:30');

    expect($second->exists)->toBeTrue();
});

it('frees the slot once a hold has expired', function () {
    $court = Court::factory()->create();

    $held = bookingOn($court, '2026-12-01 10:00', '2026-12-01 11:30', Booking::STATE_HELD);
    $held->update(['state' => Booking::STATE_EXPIRED]);

    expect(bookingOn($court, '2026-12-01 10:00', '2026-12-01 11:30')->exists)->toBeTrue();
});

it('keeps a no-show on the court', function () {
    $court = Court::factory()->create();

    bookingOn($court, '2026-12-01 10:00', '2026-12-01 11:30', Booking::STATE_NO_SHOW);

    expect(fn () => bookingOn($court, '2026-12-01 10:30', '2026-12-01 12:00'))
        ->toThrow(QueryException::class, '23P01');
});
// Table 3.1: the client did not come, but the slot was sold and is still owed.

it('covers in the constraint exactly the states the application calls live', function () {
    $definition = DB::selectOne(
        "SELECT pg_get_constraintdef(oid) AS def FROM pg_constraint WHERE conname = 'bookings_no_overlap'"
    )->def;

    preg_match_all("/'([a-z_]+)'/", $definition, $states);

    expect($states[1])->toEqualCanonicalizing(Booking::LIVE_STATES);
});
// If the two lists ever drift apart, the grid would show a slot as free that
// the database refuses, or the reverse. This test fails before that can ship.

it('lets a held booking block a confirmed one', function () {
    $court = Court::factory()->create();

    bookingOn($court, '2026-12-01 10:00', '2026-12-01 11:30', Booking::STATE_HELD);

    expect(fn () => bookingOn($court, '2026-12-01 10:00', '2026-12-01 11:30'))
        ->toThrow(QueryException::class);
});
// A ten-minute hold really holds the slot: the constraint covers held as well as confirmed.

it('stops a coaching session taking a court a client already has', function () {
    $court = Court::factory()->create();
    $coach = Coach::factory()->create();

    bookingOn($court, '2026-12-01 10:00', '2026-12-01 11:30');

    expect(fn () => Booking::create([
        'court_id'     => $court->id,
        'client_id'    => Client::factory()->create()->id,
        'coach_id'     => $coach->id,
        'starts_at'    => '2026-12-01 10:30',
        'ends_at'      => '2026-12-01 12:00',
        'state'        => Booking::STATE_CONFIRMED,
        'rate_applied' => 110.000,
    ]))->toThrow(QueryException::class);
});
// This is what one bookings table buys: no constraint could span two separate tables.

it('refuses a booking that ends before it starts', function () {
    $court = Court::factory()->create();

    expect(fn () => bookingOn($court, '2026-12-01 11:30', '2026-12-01 10:00'))
        ->toThrow(QueryException::class);
});
