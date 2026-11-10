<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class StaffMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'surname'  => fake()->lastName(),
            'forename' => fake()->firstName(),
            'role'     => 'receptionniste',
            'active'   => true,
        ];
    }
}
