<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\Tarif;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect(['Sepak Bola', 'Mini Soccer', 'Futsal', 'Voli', 'Tennis', 'Padel', 'Badminton'])
            ->mapWithKeys(fn ($name) => [$name => JenisLapangan::firstOrCreate(['nama' => $name])]);

        $admin = $this->user('Admin SPORTIFY', 'admin', 'admin@sportify.test', '0811100001', 'admin');
        $petugas1 = $this->user('Budi Petugas', 'petugas1', 'petugas1@sportify.test', '0811100002', 'petugas');
        $this->user('Siti Petugas', 'petugas2', 'petugas2@sportify.test', '0811100003', 'petugas');
        $penyewa1 = $this->user('Ahmad Penyewa', 'penyewa1', 'penyewa1@sportify.test', '0811100004', 'penyewa');
        $this->user('Rian Penyewa', 'penyewa2', 'penyewa2@sportify.test', '0811100005', 'penyewa');

        $fields = [
            ['Mini Soccer Arena 1', 'Mini Soccer', '08:00:00', '23:00:00', 350000],
            ['Futsal Court Pro A', 'Futsal', '08:00:00', '23:00:00', 175000],
            ['Badminton Hall Center 1', 'Badminton', '08:00:00', '22:00:00', 75000],
        ];

        $semuaHari = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

        foreach ($fields as [$name, $category, $open, $close, $price]) {
            $field = Lapangan::firstOrCreate(
                ['nama' => $name],
                [
                    'jenis_id' => $categories[$category]->id,
                    'gambar' => 'fields/'.strtolower(str_replace(' ', '-', $name)).'.jpg',
                    'jam_buka' => $open,
                    'jam_tutup' => $close,
                    'hari_operasional' => $semuaHari,
                    'foto' => [],
                ]
            );

            foreach ($semuaHari as $hari) {
                $weekend = in_array($hari, ['sabtu', 'minggu'], true);
                Tarif::firstOrCreate(
                    ['lapangan_id' => $field->id, 'hari' => $hari],
                    ['harga_per_jam' => $price * ($weekend ? 1.2 : 1)]
                );
            }
        }

        $field = Lapangan::where('nama', 'Mini Soccer Arena 1')->firstOrFail();
        Booking::firstOrCreate(
            ['kode_booking' => 'SP-DEMO-001'],
            [
                'user_id' => $penyewa1->id,
                'lapangan_id' => $field->id,
                'tanggal' => now()->addDays(3)->toDateString(),
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '11:00:00',
                'durasi_jam' => 1,
                'total_biaya' => 350000,
                'status' => 'dibayar',
                'batas_pembayaran' => null,
            ]
        );

        $this->call(RolePermissionSeeder::class);
        $admin->update(['role' => 'admin']);
        $petugas1->update(['role' => 'petugas']);
    }

    private function user(string $nama, string $username, string $email, string $noHp, string $role): User
    {
        return User::firstOrCreate(
            ['username' => $username],
            [
                'nama' => $nama,
                'password' => Hash::make('password123'),
                'role' => $role,
                'no_hp' => $noHp,
                'email' => $email,
                'is_active' => true,
            ]
        );
    }
}
