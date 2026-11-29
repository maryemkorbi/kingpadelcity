<?php

/*
|--------------------------------------------------------------------------
| The club's clock
|--------------------------------------------------------------------------
| "Now", the past slots on the grid, the 24-hour cancellation rule and the
| ten-minute hold are all read on Tunis time. The application and the
| database session must agree on that zone, otherwise a booking is stored an
| hour away from the time the client chose.
*/

use App\Models\Booking;
use App\Models\Court;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

it('runs the application and the database session on Tunis time', function () {
    $session = DB::selectOne("SELECT current_setting('TimeZone') AS tz")->tz;

    expect(config('app.timezone'))->toBe('Africa/Tunis')
        ->and($session)->toBe('Africa/Tunis');
});

it('stores a 10:00 booking in Sousse as 09:00 UTC and reads it back as 10:00', function () {
    $booking = Booking::factory()->create([
        'court_id'  => Court::factory()->create()->id,
        'starts_at' => Carbon::parse('2026-12-01 10:00'),
        'ends_at'   => Carbon::parse('2026-12-01 11:30'),
    ]);

    $utc = DB::selectOne(
        "SELECT to_char(starts_at AT TIME ZONE 'UTC', 'HH24:MI') AS t FROM bookings WHERE id = ?",
        [$booking->id]
    )->t;

    expect($utc)->toBe('09:00')
        ->and($booking->fresh()->starts_at->format('H:i'))->toBe('10:00');
});
// Tunisia is UTC+1 all year, with no summer time.
