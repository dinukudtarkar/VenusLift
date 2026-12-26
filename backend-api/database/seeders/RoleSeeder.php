<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Administrator', 'slug' => 'admin', 'description' => 'Full access to the application.'],
            ['name' => 'Staff', 'slug' => 'staff', 'description' => 'Operational user with staff access.'],
            ['name' => 'Citizen', 'slug' => 'citizen', 'description' => 'Standard citizen account.'],
        ] as $role) {
            Role::query()->updateOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
