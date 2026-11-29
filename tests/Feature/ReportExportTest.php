<?php

/*
|--------------------------------------------------------------------------
| Use case "Consult the reports" — manager only, exportable in PDF
|--------------------------------------------------------------------------
*/

use App\Models\Client;
use App\Models\Court;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Roles;
use Database\Seeders\OpeningHourSeeder;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Roles::ALL as $role) {
        Role::findOrCreate($role, 'web');
    }
});

function reportReader(string $role): User
{
    $user = User::factory()->create(
        $role === Roles::CLIENT
            ? ['client_id' => Client::factory()->create()->id]
            : ['staff_member_id' => StaffMember::factory()->create(['role' => $role])->id]
    );

    $user->assignRole($role);

    return $user;
}

it('gives the manager the reports as a PDF for the chosen period', function () {
    $this->seed(OpeningHourSeeder::class);
    Court::factory()->count(2)->create();

    $response = $this->actingAs(reportReader(Roles::MANAGER))
        ->get('/rapports/pdf?from=2026-11-01&to=2026-11-28')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($response->headers->get('content-disposition'))
        ->toContain('rapport-gestion-2026-11-01-au-2026-11-28.pdf')
        ->and(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

it('refuses the reports to a receptionist with a 403', function () {
    $desk = reportReader(Roles::RECEPTIONIST);

    $this->actingAs($desk)->get('/rapports')->assertForbidden();
    $this->actingAs($desk)->get('/rapports/pdf')->assertForbidden();
});
// Table 2.7, alternative scenario: a client or a receptionist is refused with 403.

it('refuses the PDF to a client with a 403', function () {
    $this->actingAs(reportReader(Roles::CLIENT))->get('/rapports/pdf')->assertForbidden();
});

it('shows a week without takings as zero instead of leaving it out', function () {
    $weeks = app(ReportService::class)->revenueByWeek(
        Carbon::parse('2026-11-02'), Carbon::parse('2026-11-22')->endOfDay()
    );

    expect($weeks)->toHaveCount(3)
        ->and(array_map(fn ($w) => (float) $w->revenue, $weeks))->toBe([0.0, 0.0, 0.0]);
});

it('reads a period typed in the wrong order the right way round', function () {
    [$from, $to] = app(ReportService::class)->period('2026-11-28', '2026-11-01');

    expect($from->toDateString())->toBe('2026-11-01')
        ->and($to->toDateString())->toBe('2026-11-28');
});
