<?php

namespace Database\Seeders;

use App\Models\User;
use Spatie\Permission\Models\Role;

$adminRole = Role::firstOrCreate(['name' => 'admin']);
$cashierRole = Role::firstOrCreate(['name' => 'cashier']);

// Assign roles to users
User::find(1)?->assignRole('admin');   // first user becomes admin
User::find(2)?->assignRole('cashier'); // second user becomes cashier

