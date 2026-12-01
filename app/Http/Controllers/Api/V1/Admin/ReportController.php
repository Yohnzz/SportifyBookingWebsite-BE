<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    /** Status yang dihitung sebagai pendapatan nyata. */
    private const STATUS_PENDAPATAN = ['dibayar', 'selesai'];

    private function query(Request $request)
    {
        $query = Booking::with(['lapangan.jenis', 'user'])
            ->whereIn('booking.status', self::STATUS_PENDAPATAN);

        if ($request->filled('start_date')) {
            $query->where('booking.tanggal', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->where('booking.tanggal', '<=', $request->input('end_date'));
        }
        if ($request->filled('lapangan_id')) {
            $query->where('booking.lapangan_id', $request->input('lapangan_id'));
        }

        return $query->orderBy('booking.tanggal')->get();
    }

    public function revenue(Request $request): JsonResponse
    {
        $bookings = $this->query($request);

        $perField = $bookings->groupBy('lapangan_id')->map(fn ($items, $id) => [
            'lapangan_id' => $id,
            'nama_lapangan' => $items->first()->lapangan?->nama ?? '-',
            'total_transaksi' => $items->count(),
            'total_pendapatan' => (float) $items->sum('total_biaya'),
        ])->sortByDesc('total_pendapatan')->values();

        return ApiResponse::success([
            'total_pendapatan' => (float) $bookings->sum('total_biaya'),
            'total_transaksi' => $bookings->count(),
            'per_lapangan' => $perField,
            'rincian' => $bookings->map(fn ($b) => [
                'id' => $b->id,
                'kode_booking' => $b->kode_booking,
                'lapangan' => $b->lapangan?->nama ?? '-',
                'penyewa' => $b->user?->nama ?? '-',
                'tanggal' => $b->tanggal?->toDateString(),
                'jam' => substr($b->jam_mulai, 0, 5).' - '.substr($b->jam_selesai, 0, 5),
                'status' => $b->status,
                'total_biaya' => (float) $b->total_biaya,
            ])->values(),
        ], 'Rekap pendapatan berhasil diambil');
    }

    /**
     * Unduh rekap pendapatan sebagai file PDF sesuai filter yang dipilih.
     */
    public function export(Request $request): Response
    {
        $bookings = $this->query($request);
        AuditLogService::log('ekspor');

        $total = (float) $bookings->sum('total_biaya');

        $periode = ($request->input('start_date') || $request->input('end_date'))
            ? ($request->input('start_date') ?: '...').' s/d '.($request->input('end_date') ?: '...')
            : 'Semua periode';

        $lapanganFilter = $request->filled('lapangan_id')
            ? ($bookings->first()?->lapangan?->nama ?? '-')
            : 'Semua lapangan';

        $pdf = Pdf::loadView('reports.pendapatan', [
            'bookings' => $bookings->values(),
            'total' => $total,
            'periode' => $periode,
            'lapanganFilter' => $lapanganFilter,
        ]);

        return $pdf->download('rekap-pendapatan-'.now()->format('Ymd-His').'.pdf');
    }
}
