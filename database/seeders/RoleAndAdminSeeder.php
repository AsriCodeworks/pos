<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;

class RoleAndAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Create roles
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $cashierRole = Role::firstOrCreate(['name' => 'cashier']);

        // Create an admin user
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@pos.local',
        ]);
        $admin->assignRole($adminRole);

        // Optional: create a demo cashier
        $cashier = User::factory()->create([
            'name' => 'Cashier Demo',
            'email' => 'cashier@pos.local',
        ]);
        $cashier->assignRole($cashierRole);
    }
}
