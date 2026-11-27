<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@sportify.test'],
            [
                'name' => 'Admin SPORTIFY',
                'username' => 'admin',
                'phone' => '0811100001',
                'password' => Hash::make('password123'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles(['admin']);

        // 2. Petugas 1
        $petugas1 = User::firstOrCreate(
            ['email' => 'petugas1@sportify.test'],
            [
                'name' => 'Budi Petugas',
                'username' => 'petugas1',
                'phone' => '0811100002',
                'password' => Hash::make('password123'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $petugas1->syncRoles(['petugas']);

        // 3. Petugas 2
        $petugas2 = User::firstOrCreate(
            ['email' => 'petugas2@sportify.test'],
            [
                'name' => 'Siti Petugas',
                'username' => 'petugas2',
                'phone' => '0811100003',
                'password' => Hash::make('password123'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $petugas2->syncRoles(['petugas']);

        // 4. Penyewa 1
        $penyewa1 = User::firstOrCreate(
            ['email' => 'penyewa1@sportify.test'],
            [
                'name' => 'Ahmad Penyewa',
                'username' => 'penyewa1',
                'phone' => '0811100004',
                'password' => Hash::make('password123'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $penyewa1->syncRoles(['penyewa']);

        // 5. Penyewa 2
        $penyewa2 = User::firstOrCreate(
            ['email' => 'penyewa2@sportify.test'],
            [
                'name' => 'Rian Penyewa',
                'username' => 'penyewa2',
                'phone' => '0811100005',
                'password' => Hash::make('password123'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $penyewa2->syncRoles(['penyewa']);
    }
}
