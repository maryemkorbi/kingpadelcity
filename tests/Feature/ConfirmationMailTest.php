<?php

/*
|--------------------------------------------------------------------------
| The e-mails the platform sends
|--------------------------------------------------------------------------
| Use case "Book a court", step 6: the system records the booking and sends a
| confirmation e-mail. The mail service is a secondary actor; in development
| its messages go to the log (MAIL_MAILER=log), in the tests to Mail::fake().
*/

use App\Mail\BookingConfirmed;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Court;
use App\Models\Rate;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\BookingService;
use App\Support\Roles;
use Database\Seeders\OpeningHourSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Roles::ALL as $role) {
        Role::findOrCreate($role, 'web');
    }

    Mail::fake();
    Rate::factory()->create();

    $this->service = app(BookingService::class);
    $this->court   = Court::factory()->create(['name' => 'Terrain Central']);
});

it('sends the client a confirmation once the booking is confirmed', function () {
    $client  = Client::factory()->create(['email' => 'amira@example.tn']);
    $booking = $this->service->hold($this->court->id, $client, Carbon::parse('2026-12-10 18:00'), 90);

    Mail::assertNothingSent();   // a hold is not a booking yet

    $this->service->confirm($booking);

    Mail::assertSent(BookingConfirmed::class, fn (BookingConfirmed $mail) => $mail->hasTo('amira@example.tn')
        && $mail->booking->is($booking));
});

it('writes the confirmation in French with what the client needs to know', function () {
    $client  = Client::factory()->create(['forename' => 'Amira']);
    $booking = $this->service->confirm(
        $this->service->hold($this->court->id, $client, Carbon::parse('2026-12-10 18:00'), 90)
    );

    $mail = new BookingConfirmed($booking);

    $mail->assertHasSubject('Votre réservation est confirmée — 10 décembre 2026 à 18:00');
    $mail->assertSeeInText('Bonjour Amira');
    $mail->assertSeeInText('Terrain Central');
    $mail->assertSeeInText('18:00 – 19:30');
    $mail->assertSeeInText('60,000 DT');
    $mail->assertSeeInText('gratuite jusqu\'à 24 heures');
    $mail->assertSeeInHtml('Voir ma réservation');
});

it('sends nothing when the hold has expired', function () {
    $client  = Client::factory()->create();
    $booking = $this->service->hold($this->court->id, $client, Carbon::parse('2026-12-10 18:00'), 90);
    $booking->update(['held_until' => now()->subMinute()]);

    expect(fn () => $this->service->confirm($booking))->toThrow(\App\Exceptions\SlotTakenException::class);

    Mail::assertNothingSent();
});

it('books a walk-in client without an e-mail and sends nothing', function () {
    $this->seed(OpeningHourSeeder::class);

    $desk = User::factory()->create(['staff_member_id' => StaffMember::factory()->create()->id]);
    $desk->assignRole(Roles::RECEPTIONIST);

    $this->actingAs($desk)->post('/planning/comptoir', [
        'court_id'  => $this->court->id,
        'starts_at' => now()->addDays(2)->setTime(10, 0)->format('Y-m-d H:i'),
        'duration'  => 90,
        'forename'  => 'Sami',
        'surname'   => 'Ben Salah',
        'telephone' => '98000222',
    ])->assertSessionHasNoErrors();

    expect(Booking::where('state', Booking::STATE_CONFIRMED)->count())->toBe(1);
    Mail::assertNothingSent();
});

it('confirms a desk booking by e-mail when the client is already known', function () {
    $this->seed(OpeningHourSeeder::class);

    Client::factory()->create(['telephone' => '98000333', 'email' => 'yassine@example.tn']);

    $desk = User::factory()->create(['staff_member_id' => StaffMember::factory()->create()->id]);
    $desk->assignRole(Roles::RECEPTIONIST);

    $this->actingAs($desk)->post('/planning/comptoir', [
        'court_id'  => $this->court->id,
        'starts_at' => now()->addDays(2)->setTime(12, 0)->format('Y-m-d H:i'),
        'duration'  => 60,
        'forename'  => 'Yassine',
        'surname'   => 'Trabelsi',
        'telephone' => '98000333',
    ]);

    Mail::assertSent(BookingConfirmed::class, fn (BookingConfirmed $mail) => $mail->hasTo('yassine@example.tn'));
});

it('sends the password-reset message in French', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => 'reset@example.tn']);

    $this->post('/mot-de-passe-oublie', ['email' => 'reset@example.tn']);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $mail = $notification->toMail($user);

        return $mail->subject === 'Réinitialisation de votre mot de passe'
            && $mail->actionText === 'Réinitialiser le mot de passe';
    });
});
