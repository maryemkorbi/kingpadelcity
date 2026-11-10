<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public const CLIENT        = 'client';
    public const RECEPTIONIST  = 'receptionniste';
    public const MANAGER       = 'gerant';

    public function run(): void
    {
        foreach ([self::CLIENT, self::RECEPTIONIST, self::MANAGER] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}
