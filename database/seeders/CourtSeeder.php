<?php

namespace Database\Seeders;

use App\Models\Court;
use Illuminate\Database\Seeder;

class CourtSeeder extends Seeder
{
    public function run(): void
    {
        $courts = [
            ['name' => 'Terrain 1', 'surface' => 'Gazon synthetique', 'is_covered' => true,  'display_order' => 1],
            ['name' => 'Terrain 2', 'surface' => 'Gazon synthetique', 'is_covered' => true,  'display_order' => 2],
            ['name' => 'Terrain 3', 'surface' => 'Gazon synthetique', 'is_covered' => false, 'display_order' => 3],
            ['name' => 'Terrain 4', 'surface' => 'Gazon synthetique', 'is_covered' => false, 'display_order' => 4],
        ];

        foreach ($courts as $court) {
            Court::updateOrCreate(['name' => $court['name']], $court);
        }
    }
}
