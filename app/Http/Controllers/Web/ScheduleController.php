<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Lapangan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    /**
     * Halaman jadwal mingguan (7 hari) untuk satu lapangan.
     * Gambar lapangan ditampilkan pada halaman ini.
     */
    public function index(Request $request): View
    {
        $fields = Lapangan::with('jenis')->orderBy('nama')->get();
        $selectedId = $request->integer('lapangan_id');
        $selected = $selectedId ? $fields->firstWhere('id', $selectedId) : $fields->first();

        $days = [];
        $mulai = Carbon::parse($request->input('tanggal', now()->toDateString()));
        $sampai = $mulai->copy()->addDays(6);

        if ($selected !== null) {
            $booked = Booking::where('lapangan_id', $selected->id)
                ->whereBetween('tanggal', [$mulai->toDateString(), $sampai->toDateString()])
                ->whereIn('status', ['menunggu_pembayaran', 'dibayar'])
                ->get(['tanggal', 'jam_mulai', 'jam_selesai']);

            for ($offset = 0; $offset < 7; $offset++) {
                $tanggal = $mulai->copy()->addDays($offset);
                $tanggalString = $tanggal->toDateString();
                $bookedHari = $booked->where('tanggal', $tanggalString);

                $slots = [];
                $cursor = Carbon::parse("{$tanggalString} {$selected->jam_buka}");
                $close = Carbon::parse("{$tanggalString} {$selected->jam_tutup}");

                while ($cursor->copy()->addHour()->lessThanOrEqualTo($close)) {
                    $start = $cursor->format('H:i:s');
                    $end = $cursor->copy()->addHour()->format('H:i:s');

                    $terisi = $bookedHari->contains(fn ($b) => $b->jam_mulai < $end && $b->jam_selesai > $start);

                    $slots[] = [
                        'jam_mulai' => substr($start, 0, 5),
                        'jam_selesai' => substr($end, 0, 5),
                        'status' => $terisi ? 'terisi' : 'kosong',
                    ];

                    $cursor->addHour();
                }

                $days[] = [
                    'tanggal' => $tanggalString,
                    'hari' => $tanggal->translatedFormat('l'),
                    'slots' => $slots,
                ];
            }
        }

        return view('jadwal', [
            'fields' => $fields,
            'selected' => $selected,
            'days' => $days,
            'mulai' => $mulai,
            'sampai' => $sampai,
        ]);
    }
}
