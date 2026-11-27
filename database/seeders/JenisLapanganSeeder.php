<?php

namespace Database\Seeders;

use App\Models\JenisLapangan;
use Illuminate\Database\Seeder;

class JenisLapanganSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Sepak Bola',
                'slug' => 'sepak-bola',
                'description' => 'Lapangan sepak bola berstandar FIFA dengan rumput alami atau sintetis premium.',
                'icon' => 'icons/football.svg',
            ],
            [
                'name' => 'Mini Soccer',
                'slug' => 'mini-soccer',
                'description' => 'Lapangan mini soccer 7 vs 7 dengan rumput sintetis lembut dan pencahayaan malam memadai.',
                'icon' => 'icons/mini-soccer.svg',
            ],
            [
                'name' => 'Futsal',
                'slug' => 'futsal',
                'description' => 'Lapangan futsal indoor beralaskan vinyl atau interlock berstandar kompetisi nasional.',
                'icon' => 'icons/futsal.svg',
            ],
            [
                'name' => 'Voli',
                'slug' => 'voli',
                'description' => 'Lapangan bola voli indoor/outdoor dengan net regulasi dan area servis nyaman.',
                'icon' => 'icons/volleyball.svg',
            ],
            [
                'name' => 'Tennis',
                'slug' => 'tennis',
                'description' => 'Lapangan tenis outdoor hard-court dengan garis regulasi dan area baseline luas.',
                'icon' => 'icons/tennis.svg',
            ],
            [
                'name' => 'Padel',
                'slug' => 'padel',
                'description' => 'Lapangan padel modern dengan dinding kaca panoramic berstandar WPT.',
                'icon' => 'icons/padel.svg',
            ],
            [
                'name' => 'Badminton',
                'slug' => 'badminton',
                'description' => 'Lapangan bulu tangkis indoor karpet vinyl Yonex dengan pencahayaan anti-silau.',
                'icon' => 'icons/badminton.svg',
            ],
        ];

        foreach ($categories as $cat) {
            JenisLapangan::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'icon' => $cat['icon'],
                    'is_active' => true,
                ]
            );
        }
    }
}
