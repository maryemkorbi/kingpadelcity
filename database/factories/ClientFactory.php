<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'surname'   => fake()->lastName(),
            'forename'  => fake()->firstName(),
            'email'     => fake()->unique()->safeEmail(),
            'telephone' => fake()->unique()->numerify('2#######'),
            'is_member' => false,
        ];
    }

    public function member(): static
    {
        return $this->state(fn () => [
            'is_member'    => true,
            'member_until' => now()->addMonths(6)->toDateString(),
        ]);
    }
}
