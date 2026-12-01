<?php

namespace App\Services;

use App\Models\Lapangan;
use App\Models\Tarif;
use Carbon\Carbon;
use InvalidArgumentException;

class PricingService
{
    /**
     * Hitung total biaya berdasarkan hari (senin..minggu). Lampu sudah termasuk
     * dalam harga, jadi tidak ada penambahan tarif lampu lagi.
     */
    public function calculate(Lapangan $lapangan, string $tanggal, string $jamMulai, string $jamSelesai): array
    {
        $start = Carbon::parse("{$tanggal} {$jamMulai}");
        $end = Carbon::parse("{$tanggal} {$jamSelesai}");

        if ($end->lessThanOrEqualTo($start)) {
            throw new InvalidArgumentException('Jam selesai harus lebih besar dari jam mulai.');
        }

        $durasiMenit = (int) $start->diffInMinutes($end);
        $hari = $this->namaHari($start);

        $tarif = Tarif::where('lapangan_id', $lapangan->id)
            ->where('hari', $hari)
            ->first();

        if (! $tarif) {
            throw new InvalidArgumentException('Tarif untuk hari '.ucfirst($hari).' belum tersedia.');
        }

        $total = round((float) $tarif->harga_per_jam * ($durasiMenit / 60), 2);

        return [
            'subtotal' => $total,
            'total' => $total,
            'duration_minutes' => $durasiMenit,
            'breakdown' => [[
                'hari' => $hari,
                'harga_per_jam' => (float) $tarif->harga_per_jam,
                'minutes' => $durasiMenit,
            ]],
        ];
    }

    /**
     * Nama hari bahasa Indonesia dari sebuah tanggal.
     */
    public function namaHari(Carbon $tanggal): string
    {
        return ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'][(int) $tanggal->dayOfWeek];
    }
}
