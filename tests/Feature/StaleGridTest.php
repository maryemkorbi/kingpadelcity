<?php

/*
|--------------------------------------------------------------------------
| A grid that is out of date — the database is the only judge of overlap
|--------------------------------------------------------------------------
| A client can look at a slot shown as free while someone else books it. The
| click that follows is the request a stale grid sends. The application must
| not answer it with its own reading of the bookings table: it attempts the
| write, PostgreSQL refuses it with SQLSTATE 23P01, and the client reads the
| message that refusal is translated into.
*/

use App\Models\Booking;
use App\Models\Client;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\Rate;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Support\Roles;
use Database\Seeders\OpeningHourSeeder;
use Spatie\Permission\Models\Role;

const SLOT_TAKEN = "vient d'être réservé";

beforeEach(function () {
    foreach (Roles::ALL as $role) {
        Role::findOrCreate($role, 'web');
    }

    $this->seed(OpeningHourSeeder::class);
    Rate::factory()->create();

    $this->court = Court::factory()->create();
    $this->slot  = now()->addDays(2)->setTime(10, 0);

    // Someone else has just booked 10:00–11:30 on this court.
    Booking::factory()->create([
        'court_id'  => $this->court->id,
        'starts_at' => $this->slot,
        'ends_at'   => $this->slot->copy()->addMinutes(90),
    ]);
});

function accountFor(string $role): User
{
    $user = User::factory()->create(
        $role === Roles::CLIENT
            ? ['client_id' => Client::factory()->create()->id]
            : ['staff_member_id' => StaffMember::factory()->create()->id]
    );

    $user->assignRole($role);

    return $user;
}

it('does not answer the overlap question in PHP', function () {
    $availability = app(AvailabilityService::class);

    expect($availability->isBookable($this->court->id, $this->slot, 90))->toBeTrue();
});
// The slot is occupied, yet isBookable says "attempt it": overlap is not its question.

it('gives a client on a stale grid the refusal of the database', function () {
    $this->actingAs(accountFor(Roles::CLIENT))
        ->post('/reservations/attente', [
            'court_id'  => $this->court->id,
            'starts_at' => $this->slot->format('Y-m-d H:i'),
            'duration'  => 90,
        ])
        ->assertRedirect(route('availability', [
            'date'     => $this->slot->toDateString(),
            'duration' => 90,
        ]))
        ->assertSessionHas('error', fn (string $message) => str_contains($message, SLOT_TAKEN));

    expect(Booking::live()->where('court_id', $this->court->id)->count())->toBe(1);
});
// That message is produced only by BookingService::translate() on SQLSTATE 23P01.

it('refuses an overlapping slot that starts half an hour later', function () {
    $this->actingAs(accountFor(Roles::CLIENT))
        ->post('/reservations/attente', [
            'court_id'  => $this->court->id,
            'starts_at' => $this->slot->copy()->addMinutes(30)->format('Y-m-d H:i'),
            'duration'  => 60,
        ])
        ->assertSessionHas('error', fn (string $message) => str_contains($message, SLOT_TAKEN));
});

it('gives the desk the same refusal and creates no client record', function () {
    $clientsBefore = Client::count();

    $this->actingAs(accountFor(Roles::RECEPTIONIST))
        ->from('/planning')
        ->post('/planning/comptoir', [
            'court_id'  => $this->court->id,
            'starts_at' => $this->slot->format('Y-m-d H:i'),
            'duration'  => 90,
            'forename'  => 'Sami',
            'surname'   => 'Ben Salah',
            'telephone' => '98000111',
        ])
        ->assertRedirect('/planning')
        ->assertSessionHas('error', fn (string $message) => str_contains($message, SLOT_TAKEN));

    // The new client was created inside the same transaction as the booking,
    // so the refusal rolled both back.
    expect(Client::count())->toBe($clientsBefore);
});

it('still refuses what the database cannot judge', function () {
    $availability = app(AvailabilityService::class);
    $other        = Court::factory()->create();
    $tomorrow     = now()->addDay();

    CourtBlock::create([
        'court_id'  => $other->id,
        'starts_at' => $tomorrow->copy()->setTime(14, 0),
        'ends_at'   => $tomorrow->copy()->setTime(18, 0),
        'reason'    => 'Entretien',
    ]);

    expect($availability->isBookable($other->id, $tomorrow->copy()->setTime(15, 0), 90))->toBeFalse()   // court blocked
        ->and($availability->isBookable($other->id, $tomorrow->copy()->setTime(6, 0), 90))->toBeFalse()  // before opening
        ->and($availability->isBookable($other->id, $tomorrow->copy()->setTime(22, 0), 90))->toBeFalse() // runs past closing
        ->and($availability->isBookable($other->id, $tomorrow->copy()->setTime(10, 15), 90))->toBeFalse() // not on the half hour
        ->and($availability->isBookable($other->id, now()->subDay()->setTime(10, 0), 90))->toBeFalse()   // in the past
        ->and($availability->isBookable($other->id, now()->addDays(40)->setTime(10, 0), 90))->toBeFalse() // beyond 30 days
        ->and($availability->isBookable($other->id, $tomorrow->copy()->setTime(10, 0), 90))->toBeTrue();
});
// Opening hours, the past, the horizon, the half-hour grid and court blocks are
// not in the bookings table, so the constraint cannot see them: those stay here.
