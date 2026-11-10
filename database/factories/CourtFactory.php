<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CourtFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'        => 'Terrain '.fake()->unique()->numberBetween(1, 9999),
            'surface'     => 'Gazon synthetique',
            'is_covered'  => false,
            'is_active'   => true,
        ];
    }
}
