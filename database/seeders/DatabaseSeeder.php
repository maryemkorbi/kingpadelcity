<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CourtSeeder::class,
            OpeningHourSeeder::class,
            RateSeeder::class,
            StaffSeeder::class,
            ClientSeeder::class,
            BookingSeeder::class,
        ]);
    }
}
