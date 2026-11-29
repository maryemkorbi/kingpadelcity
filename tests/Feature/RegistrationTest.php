<?php

/*
|--------------------------------------------------------------------------
| Registration — "a client already known at the desk is linked to his
| existing record instead of being created a second time" (section 4.7.3)
|--------------------------------------------------------------------------
*/

use App\Models\Client;
use App\Models\Court;
use App\Models\Rate;
use App\Models\StaffMember;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\OpeningHourSeeder;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Roles::ALL as $role) {
        Role::findOrCreate($role, 'web');
    }
});

function registrationForm(array $overrides = []): array
{
    return array_merge([
        'forename'              => 'Ines',
        'surname'               => 'Gharbi',
        'telephone'             => '20123456',
        'email'                 => 'ines@example.tn',
        'password'              => 'motdepasse',
        'password_confirmation' => 'motdepasse',
    ], $overrides);
}

it('creates a client record and an account for someone new', function () {
    $this->post('/inscription', registrationForm())->assertRedirect(route('dashboard'));

    $user = User::where('email', 'ines@example.tn')->first();

    expect(Client::count())->toBe(1)
        ->and($user->client->telephone)->toBe('20123456')
        ->and($user->hasRole(Roles::CLIENT))->toBeTrue();
});

it('links the account to the record the desk created from a telephone', function () {
    $desk = Client::factory()->create(['forename' => 'Ines', 'surname' => 'Gharbi', 'telephone' => '20123456', 'email' => null]);

    $this->post('/inscription', registrationForm())->assertRedirect(route('dashboard'));

    expect(Client::count())->toBe(1)
        ->and(User::where('email', 'ines@example.tn')->first()->client_id)->toBe($desk->id)
        ->and($desk->fresh()->email)->toBe('ines@example.tn');
});

it('recognises the telephone however it is typed', function () {
    $desk = Client::factory()->create(['telephone' => '20 12 34 56', 'email' => null]);

    expect($desk->telephone)->toBe('20123456');

    $this->post('/inscription', registrationForm(['telephone' => '20.12.34.56']));

    expect(Client::count())->toBe(1)
        ->and(User::where('email', 'ines@example.tn')->first()->client_id)->toBe($desk->id);
});

it('refuses a telephone whose record already has an account', function () {
    $client = Client::factory()->create(['telephone' => '20123456']);
    User::factory()->create(['client_id' => $client->id]);

    $this->from('/inscription')
        ->post('/inscription', registrationForm(['email' => 'autre@example.tn']))
        ->assertRedirect('/inscription')
        ->assertSessionHasErrors(['telephone' => 'Ce numéro de téléphone est déjà associé à un compte. Connectez-vous, ou utilisez « Mot de passe oublié ».']);

    expect(User::where('client_id', $client->id)->count())->toBe(1);
    $this->assertGuest();
});
// Two logins on one client record would let two people book as the same client.

it('refuses a telephone and an e-mail that belong to two different records', function () {
    Client::factory()->create(['telephone' => '20123456', 'email' => null]);           // booked at the desk
    Client::factory()->create(['telephone' => '20999999', 'email' => 'ines@example.tn']); // another record

    $this->from('/inscription')
        ->post('/inscription', registrationForm())
        ->assertRedirect('/inscription')
        ->assertSessionHasErrors('telephone');

    expect(User::count())->toBe(0)->and(Client::count())->toBe(2);
});
// Before, the form copied the e-mail onto the desk's record, ran into the unique index
// on clients.email and ended on an error page.

it('reuses the record at the desk however the telephone is typed', function () {
    $this->seed(OpeningHourSeeder::class);
    Rate::factory()->create();
    $court  = Court::factory()->create();
    $known  = Client::factory()->create(['telephone' => '98111222']);

    $desk = User::factory()->create(['staff_member_id' => StaffMember::factory()->create()->id]);
    $desk->assignRole(Roles::RECEPTIONIST);

    $this->actingAs($desk)->post('/planning/comptoir', [
        'court_id'  => $court->id,
        'starts_at' => now()->addDays(2)->setTime(10, 0)->format('Y-m-d H:i'),
        'duration'  => 90,
        'forename'  => $known->forename,
        'surname'   => $known->surname,
        'telephone' => '98 111 222',
    ])->assertSessionHasNoErrors();

    expect(Client::count())->toBe(1)
        ->and($known->bookings()->count())->toBe(1);
});
