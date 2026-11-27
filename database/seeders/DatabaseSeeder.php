<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            CompanySettingSeeder::class,
            UserSeeder::class,
            JenisLapanganSeeder::class,
            LapanganSeeder::class,
            BookingSeeder::class,
        ]);
    }
}
