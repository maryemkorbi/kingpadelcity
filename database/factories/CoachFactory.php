<?php

namespace Database\Factories;

use App\Models\StaffMember;
use Illuminate\Database\Eloquent\Factories\Factory;

class CoachFactory extends Factory
{
    public function definition(): array
    {
        return [
            'staff_member_id' => StaffMember::factory(),
            'speciality'      => 'Technique',
            'session_fee'     => 50.000,
            'active'          => true,
        ];
    }
}
