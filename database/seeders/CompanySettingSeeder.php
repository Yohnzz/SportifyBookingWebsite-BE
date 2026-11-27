<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use Illuminate\Database\Seeder;

class CompanySettingSeeder extends Seeder
{
    public function run(): void
    {
        CompanySetting::updateOrCreate(
            ['id' => 1],
            [
                'company_name' => 'SPORTIFY INDONESIA',
                'logo' => 'company/logo-sportify.png',
                'email' => 'contact@sportify.test',
                'phone' => '+6281234567890',
                'address' => 'Jl. Stadion Utama No. 88, Senayan, Jakarta Pusat',
                'description' => 'Platform resmi penyedia dan pengelola fasilitas olahraga terpadu berkualitas tinggi.',
                'operating_information' => [
                    'working_days' => 'Senin - Minggu',
                    'operational_hours' => '08:00 - 23:00 WIB',
                    'helpdesk' => 'cs@sportify.test',
                ],
                'booking_policy' => 'Pemesanan dapat dilakukan maksimal 30 hari sebelumnya. Pembayaran harus diselesaikan dalam batas waktu 15 menit setelah pemesanan.',
                'cancellation_policy' => 'Pembatalan dapat diajukan minimal 24 jam sebelum jadwal pertandingan dengan potensi pengembalian dana sesuai syarat dan ketentuan.',
            ]
        );
    }
}
