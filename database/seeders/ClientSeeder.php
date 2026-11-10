<?php

namespace Database\Seeders;

use App\Support\Roles;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    private const DEV_PASSWORD = 'motdepasse';

    public function run(): void
    {
        $people = [
            ['Khelifi',   'Amine',    true],
            ['Bouazizi',  'Ines',     true],
            ['Mansouri',  'Yassine',  true],
            ['Hammami',   'Rania',    false],
            ['Chaouachi', 'Karim',    true],
            ['Sassi',     'Emna',     false],
            ['Zouari',    'Hatem',    false],
            ['Ayari',     'Dorra',    true],
            ['Mejri',     'Bilel',    false],
            ['Ferchichi', 'Salma',    false],
            ['Ouali',     'Skander',  true],
            ['Dridi',     'Mariem',   false],
            ['Rekik',     'Aymen',    false],
            ['Belhaj',    'Olfa',     false],
            ['Nasri',     'Wassim',   true],
            ['Tlili',     'Chaima',   false],
            ['Guesmi',    'Firas',    false],
            ['Abidi',     'Hela',     false],
            ['Chermiti',  'Nizar',    false],
            ['Lahmar',    'Syrine',   false],
        ];

        foreach ($people as $i => [$surname, $forename, $isMember]) {
            $client = Client::updateOrCreate(
                ['telephone' => '2'.str_pad((string) (1000000 + $i * 7919), 7, '0', STR_PAD_LEFT)],
                [
                    'surname'      => $surname,
                    'forename'     => $forename,
                    'email'        => strtolower($forename.'.'.str_replace(' ', '', $surname)).'@example.tn',
                    'is_member'    => $isMember,
                    'member_until' => $isMember ? now()->addMonths(6)->toDateString() : null,
                ]
            );

            // The first eight clients also hold an online account.
            if ($i < 8) {
                $user = User::updateOrCreate(
                    ['email' => $client->email],
                    [
                        'name'      => $client->full_name,
                        'password'  => self::DEV_PASSWORD,
                        'client_id' => $client->id,
                    ]
                );
                $user->syncRoles([Roles::CLIENT]);
            }
        }
    }
}
