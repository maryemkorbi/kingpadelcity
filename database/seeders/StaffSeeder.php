<?php

namespace Database\Seeders;

use App\Models\Coach;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder
{
    /**
     * Development accounts only. The password below exists so that the three
     * roles can be demonstrated on a local machine; it is never used anywhere
     * that is reachable from outside this laptop.
     */
    private const DEV_PASSWORD = 'motdepasse';

    public function run(): void
    {
        $people = [
            ['Snoussi', 'Ghaith',  'gerant',         'gerant@kingpadelcity.test',        RoleSeeder::MANAGER],
            ['Ben Ali', 'Sarra',   'receptionniste', 'reception1@kingpadelcity.test',    RoleSeeder::RECEPTIONIST],
            ['Trabelsi','Oussama', 'receptionniste', 'reception2@kingpadelcity.test',    RoleSeeder::RECEPTIONIST],
            ['Jebali',  'Mehdi',   'coach',          'coach1@kingpadelcity.test',        RoleSeeder::RECEPTIONIST],
            ['Gharbi',  'Nour',    'coach',          'coach2@kingpadelcity.test',        RoleSeeder::RECEPTIONIST],
        ];

        foreach ($people as [$surname, $forename, $role, $email, $appRole]) {
            $staff = StaffMember::updateOrCreate(
                ['surname' => $surname, 'forename' => $forename],
                ['role' => $role, 'active' => true]
            );

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name'            => $forename.' '.$surname,
                    'password'        => self::DEV_PASSWORD,
                    'staff_member_id' => $staff->id,
                ]
            );
            $user->syncRoles([$appRole]);

            if ($role === 'coach') {
                Coach::updateOrCreate(
                    ['staff_member_id' => $staff->id],
                    [
                        'speciality'  => $forename === 'Mehdi' ? 'Initiation et technique' : 'Competition',
                        'session_fee' => 50.000,
                        'active'      => true,
                    ]
                );
            }
        }
    }
}
