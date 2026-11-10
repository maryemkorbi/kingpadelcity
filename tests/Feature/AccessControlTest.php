<?php

use App\Models\Client;
use App\Models\StaffMember;
use App\Models\User;
use App\Support\Roles;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Roles::ALL as $role) {
        Role::findOrCreate($role, 'web');
    }
});

function userWithRole(string $role): User
{
    $user = User::factory()->create(
        $role === Roles::CLIENT
            ? ['client_id' => Client::factory()->create()->id]
            : ['staff_member_id' => StaffMember::factory()->create()->id]
    );

    $user->assignRole($role);

    return $user;
}

it('keeps a client out of the reception planning board', function () {
    $this->actingAs(userWithRole(Roles::CLIENT))
        ->get('/planning')
        ->assertForbidden();
});

it('keeps a client out of the cash desk', function () {
    $this->actingAs(userWithRole(Roles::CLIENT))
        ->get('/caisse')
        ->assertForbidden();
});

it('keeps a client out of the reports', function () {
    $this->actingAs(userWithRole(Roles::CLIENT))
        ->get('/rapports')
        ->assertForbidden();
});

it('lets a receptionist open the planning board', function () {
    $this->actingAs(userWithRole(Roles::RECEPTIONIST))
        ->get('/planning')
        ->assertOk();
});

it('sends a signed-out visitor to the sign-in page', function () {
    $this->get('/tableau-de-bord')->assertRedirect('/connexion');
});
