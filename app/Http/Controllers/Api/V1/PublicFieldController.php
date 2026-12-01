<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\LapanganResource;
use App\Models\Booking;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Services\PricingService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicFieldController extends Controller
{
    public function __construct(protected PricingService $pricing) {}

    public function categories(): JsonResponse
    {
        $categories = JenisLapangan::withCount('lapangan')
            ->orderBy('nama')
            ->get()
            ->map(fn (JenisLapangan $jenis) => [
                'id' => $jenis->id,
                'nama' => $jenis->nama,
                'lapangan_count' => $jenis->lapangan_count,
            ]);

        return ApiResponse::success($categories, 'Daftar jenis lapangan berhasil diambil');
    }

    public function index(Request $request): JsonResponse
    {
        $query = Lapangan::with(['jenis', 'tarif']);

        if ($request->filled('jenis_id')) {
            $query->where('jenis_id', $request->input('jenis_id'));
        }

        $perPage = min((int) $request->input('per_page', 12), 50);

        return ApiResponse::paginated(
            $query->latest()->paginate($perPage)->through(fn ($f) => new LapanganResource($f)),
            'Daftar lapangan berhasil diambil'
        );
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::success(
            new LapanganResource(Lapangan::with(['jenis', 'tarif'])->findOrFail($id)),
            'Detail lapangan berhasil diambil'
        );
    }

    /**
     * Nama hari bahasa Indonesia dari sebuah tanggal.
     */
    private function namaHari(Carbon $tanggal): string
    {
        return ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'][(int) $tanggal->dayOfWeek];
    }

    public function availability(int $id, Request $request): JsonResponse
    {
        $field = Lapangan::with('tarif')->findOrFail($id);
        $tanggal = $request->input('tanggal', now()->toDateString());

        // Hari yang tidak termasuk hari operasional tidak punya slot.
        $hari = $this->namaHari(Carbon::parse($tanggal));
        if (! in_array($hari, $field->hari_operasional ?? [], true)) {
            return ApiResponse::success([], 'Lapangan tidak beroperasi pada hari ini');
        }

        $booked = Booking::where('lapangan_id', $id)
            ->where('tanggal', $tanggal)
            ->whereIn('status', ['menunggu_pembayaran', 'dibayar'])
            ->get(['jam_mulai', 'jam_selesai']);

        $tarifHari = $field->tarif->firstWhere('hari', $hari);
        $hargaPerJam = $tarifHari ? (float) $tarifHari->harga_per_jam : null;

        $slots = [];
        $cursor = Carbon::parse("{$tanggal} {$field->jam_buka}");
        $close = Carbon::parse("{$tanggal} {$field->jam_tutup}");

        while ($cursor->copy()->addHour()->lessThanOrEqualTo($close)) {
            $start = $cursor->format('H:i:s');
            $end = $cursor->copy()->addHour()->format('H:i:s');

            $terisi = $booked->contains(fn ($b) => $b->jam_mulai < $end && $b->jam_selesai > $start);

            $slots[] = [
                'tanggal' => $tanggal,
                'jam_mulai' => substr($start, 0, 5),
                'jam_selesai' => substr($end, 0, 5),
                'status' => $terisi ? 'terisi' : 'kosong',
                'harga_per_jam' => $hargaPerJam,
                'harga' => $hargaPerJam,
            ];

            $cursor->addHour();
        }

        return ApiResponse::success($slots, 'Jadwal ketersediaan lapangan berhasil diambil');
    }

    /**
     * Jadwal mingguan (7 hari) untuk satu lapangan, dimulai dari tanggal mulai.
     */
    public function weekly(int $id, Request $request): JsonResponse
    {
        $field = Lapangan::findOrFail($id);
        $mulai = Carbon::parse($request->input('tanggal', now()->toDateString()));

        $booked = Booking::where('lapangan_id', $id)
            ->whereBetween('tanggal', [$mulai->toDateString(), $mulai->copy()->addDays(6)->toDateString()])
            ->whereIn('status', ['menunggu_pembayaran', 'dibayar'])
            ->get(['tanggal', 'jam_mulai', 'jam_selesai']);

        $days = [];
        for ($offset = 0; $offset < 7; $offset++) {
            $tanggal = $mulai->copy()->addDays($offset);
            $tanggalString = $tanggal->toDateString();
            $operasional = in_array($this->namaHari($tanggal), $field->hari_operasional ?? [], true);

            $bookedHari = $booked->where('tanggal', $tanggalString);
            $slots = [];
            $cursor = Carbon::parse("{$tanggalString} {$field->jam_buka}");
            $close = Carbon::parse("{$tanggalString} {$field->jam_tutup}");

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
                'operasional' => $operasional,
                'slots' => $operasional ? $slots : [],
            ];
        }

        return ApiResponse::success([
            'lapangan' => new LapanganResource($field->load(['jenis', 'tarif'])),
            'mulai' => $mulai->toDateString(),
            'sampai' => $mulai->copy()->addDays(6)->toDateString(),
            'days' => $days,
        ], 'Jadwal mingguan lapangan berhasil diambil');
    }

    /**
     * Pratinjau harga untuk slot yang dipilih tanpa membuat booking. Dipakai FE
     * pada langkah rincian pembayaran agar menampilkan angka nyata, bukan
     * "belum tersedia".
     */
    public function price(int $id, Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i:s,H:i'],
            'durasi_jam' => ['required', 'integer', 'min:1', 'max:8'],
        ]);

        $lapangan = Lapangan::with('tarif')->findOrFail($id);
        $jamMulai = Carbon::parse($data['jam_mulai'])->format('H:i:s');
        $jamSelesai = Carbon::parse("{$data['tanggal']} {$jamMulai}")
            ->addHours((int) $data['durasi_jam'])
            ->format('H:i:s');

        $harga = $this->pricing->calculate($lapangan, $data['tanggal'], $jamMulai, $jamSelesai);

        return ApiResponse::success([
            'lapangan_id' => $lapangan->id,
            'tanggal' => $data['tanggal'],
            'jam_mulai' => substr($jamMulai, 0, 5),
            'jam_selesai' => substr($jamSelesai, 0, 5),
            'durasi_jam' => (int) $data['durasi_jam'],
            'harga_per_jam' => (float) $harga['breakdown'][0]['harga_per_jam'],
            'total' => (float) $harga['total'],
            'metode_pembayaran' => ['cash'],
        ], 'Pratinjau harga berhasil dihitung');
    }
}
