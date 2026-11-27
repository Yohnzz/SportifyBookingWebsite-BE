<?php

namespace Database\Seeders;

use App\Enums\DayType;
use App\Enums\LapanganStatus;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\LapanganFacility;
use App\Models\LapanganImage;
use App\Models\StaffFieldAssignment;
use App\Models\Tarif;
use App\Models\User;
use Illuminate\Database\Seeder;

class LapanganSeeder extends Seeder
{
    public function run(): void
    {
        $miniSoccerCat = JenisLapangan::where('slug', 'mini-soccer')->first();
        $futsalCat = JenisLapangan::where('slug', 'futsal')->first();
        $badmintonCat = JenisLapangan::where('slug', 'badminton')->first();

        $admin = User::where('username', 'admin')->first();
        $petugas1 = User::where('username', 'petugas1')->first();
        $petugas2 = User::where('username', 'petugas2')->first();

        // 1. Lapangan Mini Soccer
        $field1 = Lapangan::updateOrCreate(
            ['slug' => 'mini-soccer-arena-1'],
            [
                'jenis_lapangan_id' => $miniSoccerCat->id,
                'name' => 'Mini Soccer Arena 1',
                'description' => 'Lapangan mini soccer 7 vs 7 dengan rumput sintetis monofilamen dan lampu stadion LED 500 lux.',
                'location' => 'Jakarta Selatan',
                'address' => 'Jl. TB Simatupang No. 45, Cilandak, Jakarta Selatan',
                'opening_time' => '08:00:00',
                'closing_time' => '23:00:00',
                'minimum_booking_duration' => 60,
                'maximum_booking_duration' => 180,
                'status' => LapanganStatus::Active,
            ]
        );

        // 2. Lapangan Futsal
        $field2 = Lapangan::updateOrCreate(
            ['slug' => 'futsal-court-pro-a'],
            [
                'jenis_lapangan_id' => $futsalCat->id,
                'name' => 'Futsal Court Pro A',
                'description' => 'Lapangan futsal vinyl indoor empuk dan aman untuk pergelangan kaki, dilengkapi tribun penonton.',
                'location' => 'Jakarta Barat',
                'address' => 'Jl. Panjang No. 12, Kebon Jeruk, Jakarta Barat',
                'opening_time' => '08:00:00',
                'closing_time' => '23:00:00',
                'minimum_booking_duration' => 60,
                'maximum_booking_duration' => 120,
                'status' => LapanganStatus::Active,
            ]
        );

        // 3. Lapangan Badminton
        $field3 = Lapangan::updateOrCreate(
            ['slug' => 'badminton-hall-center-1'],
            [
                'jenis_lapangan_id' => $badmintonCat->id,
                'name' => 'Badminton Hall Center 1',
                'description' => 'Lapangan bulutangkis karpet vinyl standar PBSI dengan sirkulasi udara sejuk dan pencahayaan optimal.',
                'location' => 'Jakarta Pusat',
                'address' => 'Jl. Tanah Abang II No. 8, Petojo Selatan, Jakarta Pusat',
                'opening_time' => '08:00:00',
                'closing_time' => '22:00:00',
                'minimum_booking_duration' => 60,
                'maximum_booking_duration' => 180,
                'status' => LapanganStatus::Active,
            ]
        );

        $fields = [$field1, $field2, $field3];

        // Facilities & Images & Pricing for each field
        foreach ($fields as $index => $field) {
            // Facilities
            LapanganFacility::where('lapangan_id', $field->id)->delete();
            $facilities = ['Parkir Mobil & Motor', 'Kamar Mandi / Shower', 'Ruang Ganti', 'Lampu Stadion / Penerangan', 'Kantin / Resto', 'Musholla'];
            foreach ($facilities as $fac) {
                LapanganFacility::create([
                    'lapangan_id' => $field->id,
                    'facility_name' => $fac,
                ]);
            }

            // Images
            LapanganImage::where('lapangan_id', $field->id)->delete();
            LapanganImage::create([
                'lapangan_id' => $field->id,
                'image_path' => "fields/field-{$field->id}-main.jpg",
                'is_primary' => true,
                'sort_order' => 1,
            ]);
            LapanganImage::create([
                'lapangan_id' => $field->id,
                'image_path' => "fields/field-{$field->id}-gallery1.jpg",
                'is_primary' => false,
                'sort_order' => 2,
            ]);

            // Pricing (Tarif)
            Tarif::where('lapangan_id', $field->id)->delete();

            $basePrice = match ($field->slug) {
                'mini-soccer-arena-1' => 350000,
                'futsal-court-pro-a' => 175000,
                'badminton-hall-center-1' => 75000,
            };

            // Weekday Siang (08:00 - 17:00)
            Tarif::create([
                'lapangan_id' => $field->id,
                'day_type' => DayType::Weekday,
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'price' => $basePrice,
                'is_active' => true,
            ]);

            // Weekday Malam (17:00 - 23:00)
            Tarif::create([
                'lapangan_id' => $field->id,
                'day_type' => DayType::Weekday,
                'start_time' => '17:00:00',
                'end_time' => '23:00:00',
                'price' => $basePrice * 1.3,
                'is_active' => true,
            ]);

            // Weekend Siang (08:00 - 17:00)
            Tarif::create([
                'lapangan_id' => $field->id,
                'day_type' => DayType::Weekend,
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'price' => $basePrice * 1.2,
                'is_active' => true,
            ]);

            // Weekend Malam (17:00 - 23:00)
            Tarif::create([
                'lapangan_id' => $field->id,
                'day_type' => DayType::Weekend,
                'start_time' => '17:00:00',
                'end_time' => '23:00:00',
                'price' => $basePrice * 1.5,
                'is_active' => true,
            ]);
        }

        // Staff Assignment
        if ($petugas1 && $admin) {
            StaffFieldAssignment::updateOrCreate(
                ['user_id' => $petugas1->id, 'lapangan_id' => $field1->id],
                ['assigned_at' => now(), 'assigned_by' => $admin->id]
            );
            StaffFieldAssignment::updateOrCreate(
                ['user_id' => $petugas1->id, 'lapangan_id' => $field2->id],
                ['assigned_at' => now(), 'assigned_by' => $admin->id]
            );
        }

        if ($petugas2 && $admin) {
            StaffFieldAssignment::updateOrCreate(
                ['user_id' => $petugas2->id, 'lapangan_id' => $field3->id],
                ['assigned_at' => now(), 'assigned_by' => $admin->id]
            );
        }
    }
}
