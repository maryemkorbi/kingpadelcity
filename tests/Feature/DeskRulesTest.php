<?php

/*
|--------------------------------------------------------------------------
| The rules of the desk: payment, cancellation, court blocks
|--------------------------------------------------------------------------
| Tables 2.3, 2.5 and 2.6 of the report. Each rule lives in a service; these
| tests call the service directly, then once through HTTP to check that the
| controller shows the refusal instead of failing.
*/

use App\Exceptions\RuleRefusedException;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\Payment;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Support\Roles;
use Database\Seeders\OpeningHourSeeder;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Roles::ALL as $role) {
        Role::findOrCreate($role, 'web');
    }

    $this->court = Court::factory()->create();
});

function deskBooking(array $attributes = []): Booking
{
    $startsAt = $attributes['starts_at'] ?? now()->addDay()->setTime(10, 0);

    return Booking::factory()->create(array_merge([
        'court_id'     => test()->court->id,
        'starts_at'    => $startsAt,
        'ends_at'      => $startsAt->copy()->addMinutes(90),
        'rate_applied' => 60.000,
    ], $attributes));
}

function deskUser(string $role = Roles::RECEPTIONIST): User
{
    $user = $role === Roles::CLIENT
        ? User::factory()->create(['client_id' => Client::factory()->create()->id])
        : User::factory()->create(['staff_member_id' => StaffMember::factory()->create()->id]);

    $user->assignRole($role);

    return $user;
}

/* ---- Record a payment (Table 2.5) ------------------------------------ */

it('records the amount the booking was sold at and gives it a receipt number', function () {
    $booking = deskBooking(['rate_applied' => 75.500]);

    $payment = app(PaymentService::class)->record($booking, Payment::METHOD_CARD);

    expect((float) $payment->amount)->toBe(75.5)
        ->and($payment->receipt_number)->not->toBeNull()
        ->and($payment->receipt_reference)->toStartWith('REC-');
});

it('refuses to settle a booking twice', function () {
    $booking  = deskBooking();
    $payments = app(PaymentService::class);

    $payments->record($booking, Payment::METHOD_CASH);

    expect(fn () => $payments->record($booking, Payment::METHOD_CASH))
        ->toThrow(RuleRefusedException::class, 'déjà réglée');

    expect(Payment::where('booking_id', $booking->id)->count())->toBe(1);
});

it('marks a session that took place without being marked as completed', function () {
    $booking = deskBooking(['starts_at' => now()->subHours(3)]);

    app(PaymentService::class)->record($booking, Payment::METHOD_CASH);

    expect($booking->fresh()->state)->toBe(Booking::STATE_COMPLETED);
});

it('takes no money for a hold or for a cancellation made in time', function () {
    $held = deskBooking(['state' => Booking::STATE_HELD]);
    $free = deskBooking([
        'starts_at'     => now()->addDays(3)->setTime(10, 0),
        'state'         => Booking::STATE_CANCELLED,
        'charge_stands' => false,
    ]);

    $payments = app(PaymentService::class);

    expect(fn () => $payments->record($held, Payment::METHOD_CASH))->toThrow(RuleRefusedException::class)
        ->and(fn () => $payments->record($free, Payment::METHOD_CASH))->toThrow(RuleRefusedException::class)
        ->and(Payment::count())->toBe(0);
});

it('records a late cancellation against the client until it is paid', function () {
    $booking = deskBooking(['starts_at' => now()->addHours(3)]);

    app(BookingService::class)->cancel($booking);

    expect($booking->fresh()->charge_stands)->toBeTrue()
        ->and(Booking::owed()->pluck('id')->all())->toContain($booking->id);

    app(PaymentService::class)->record($booking->fresh(), Payment::METHOD_CASH);

    expect(Booking::owed()->pluck('id')->all())->not->toContain($booking->id)
        ->and($booking->fresh()->state)->toBe(Booking::STATE_CANCELLED);
});
// Table 2.3: under 24 hours "the amount remains due and is recorded against the client".

it('tells the desk when a booking is already settled instead of failing', function () {
    $booking = deskBooking();
    $desk    = deskUser();

    $this->actingAs($desk)->from('/caisse')
        ->post(route('payments.store', $booking), ['method' => Payment::METHOD_CASH])
        ->assertSessionHas('status');

    $this->actingAs($desk)->from('/caisse')
        ->post(route('payments.store', $booking), ['method' => Payment::METHOD_CASH])
        ->assertRedirect('/caisse')
        ->assertSessionHas('error', 'Cette réservation est déjà réglée.');
});

/* ---- Cancel a booking (Table 2.3) ------------------------------------ */

it('refuses to cancel a session that has already begun', function () {
    $booking = deskBooking(['starts_at' => now()->subMinutes(20)]);

    expect(fn () => app(BookingService::class)->cancel($booking))
        ->toThrow(RuleRefusedException::class, 'déjà commencé');

    expect($booking->fresh()->state)->toBe(Booking::STATE_CONFIRMED);
});

it('refuses to cancel a booking that is already completed', function () {
    $booking = deskBooking(['state' => Booking::STATE_COMPLETED]);

    expect(fn () => app(BookingService::class)->cancel($booking))->toThrow(RuleRefusedException::class);
});

it('shows a client the refusal when the session has begun', function () {
    $user    = deskUser(Roles::CLIENT);
    $booking = deskBooking(['client_id' => $user->client_id, 'starts_at' => now()->subMinutes(20)]);

    $this->actingAs($user)
        ->delete(route('bookings.cancel', $booking))
        ->assertRedirect(route('bookings.show', $booking))
        ->assertSessionHas('error');

    expect($booking->fresh()->state)->toBe(Booking::STATE_CONFIRMED);
});

/* ---- Block a court (Table 2.6) --------------------------------------- */

it('refuses to block a period that still holds bookings', function () {
    $booking = deskBooking();

    expect(fn () => app(AvailabilityService::class)->blockCourt(
        $this->court->id, $booking->starts_at->copy()->subHour(), $booking->ends_at, 'Entretien'
    ))->toThrow(RuleRefusedException::class, 'Annulez-les');

    expect(CourtBlock::count())->toBe(0);
});

it('blocks a free period, which can then no longer be booked', function () {
    $this->seed(OpeningHourSeeder::class);

    $availability = app(AvailabilityService::class);
    $start        = now()->addDays(2)->setTime(14, 0);

    $availability->blockCourt($this->court->id, $start, $start->copy()->addHours(3), 'Tournoi privé');

    expect(CourtBlock::count())->toBe(1)
        ->and($availability->isBookable($this->court->id, $start->copy()->addHour(), 60))->toBeFalse();
});

it('refuses a block that ends before it starts', function () {
    $start = now()->addDays(2)->setTime(14, 0);

    expect(fn () => app(AvailabilityService::class)->blockCourt(
        $this->court->id, $start, $start->copy()->subHour(), 'Entretien'
    ))->toThrow(RuleRefusedException::class);
});

it('tells the desk why a block was refused', function () {
    $booking = deskBooking();

    $this->actingAs(deskUser())->from('/planning')
        ->post(route('planning.block'), [
            'court_id'  => $this->court->id,
            'starts_at' => $booking->starts_at->format('Y-m-d H:i'),
            'ends_at'   => $booking->ends_at->format('Y-m-d H:i'),
            'reason'    => 'Entretien',
        ])
        ->assertRedirect('/planning')
        ->assertSessionHas('error');

    expect(CourtBlock::count())->toBe(0);
});
