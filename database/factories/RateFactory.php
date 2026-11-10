<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class RateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'label'           => 'Tarif test',
            'applies_from'    => '00:00:00',
            'applies_to'      => '23:59:59',
            'standard_amount' => 60.000,
            'member_amount'   => 50.000,
            'valid_from'      => now()->subYear()->toDateString(),
            'valid_until'     => null,
        ];
    }
}
