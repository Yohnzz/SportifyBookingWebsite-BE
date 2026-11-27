<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Define permissions
        $permissions = [
            // Admin
            'manage users',
            'manage staff',
            'manage fields',
            'manage categories',
            'manage pricing',
            'manage schedules',
            'manage bookings',
            'manage payments',
            'manage reports',
            'manage settings',
            'view audit logs',

            // Petugas
            'view assigned fields',
            'view assigned schedules',
            'view assigned bookings',
            'manage operational schedules',
            'checkin tickets',
            'view assigned payments',

            // Penyewa
            'view fields',
            'view schedules',
            'create booking',
            'view own booking',
            'cancel own booking',
            'pay own booking',
            'view own tickets',
            'manage own profile',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Create Admin Role & assign all permissions
        $adminRole = Role::findOrCreate('admin', 'web');
        $adminRole->syncPermissions(Permission::all());

        // Create Petugas Role
        $petugasRole = Role::findOrCreate('petugas', 'web');
        $petugasRole->syncPermissions([
            'view assigned fields',
            'view assigned schedules',
            'view assigned bookings',
            'manage operational schedules',
            'checkin tickets',
            'view assigned payments',
            'manage own profile',
        ]);

        // Create Penyewa Role
        $penyewaRole = Role::findOrCreate('penyewa', 'web');
        $penyewaRole->syncPermissions([
            'view fields',
            'view schedules',
            'create booking',
            'view own booking',
            'cancel own booking',
            'pay own booking',
            'view own tickets',
            'manage own profile',
        ]);
    }
}
