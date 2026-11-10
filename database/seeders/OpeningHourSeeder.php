<?php

namespace Database\Seeders;

use App\Models\OpeningHour;
use Illuminate\Database\Seeder;

class OpeningHourSeeder extends Seeder
{
    public function run(): void
    {
        // 0 = dimanche ... 6 = samedi. The club opens every day.
        foreach (range(0, 6) as $day) {
            OpeningHour::updateOrCreate(
                ['day_of_week' => $day],
                ['opens_at' => '08:00:00', 'closes_at' => '23:00:00', 'is_closed' => false]
            );
        }
    }
}
