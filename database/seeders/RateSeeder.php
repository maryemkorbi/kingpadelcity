<?php

namespace Database\Seeders;

use App\Models\Rate;
use Illuminate\Database\Seeder;

class RateSeeder extends Seeder
{
    public function run(): void
    {
        // Amounts in Tunisian dinar. Two bands, as the club prices today.
        $rates = [
            [
                'label'           => 'Heures creuses',
                'applies_from'    => '08:00:00',
                'applies_to'      => '17:00:00',
                'standard_amount' => 60.000,
                'member_amount'   => 50.000,
                'valid_from'      => now()->startOfYear()->toDateString(),
            ],
            [
                'label'           => 'Heures pleines',
                'applies_from'    => '17:00:00',
                'applies_to'      => '23:00:00',
                'standard_amount' => 80.000,
                'member_amount'   => 70.000,
                'valid_from'      => now()->startOfYear()->toDateString(),
            ],
        ];

        foreach ($rates as $rate) {
            Rate::updateOrCreate(
                ['label' => $rate['label'], 'valid_from' => $rate['valid_from']],
                $rate
            );
        }
    }
}
