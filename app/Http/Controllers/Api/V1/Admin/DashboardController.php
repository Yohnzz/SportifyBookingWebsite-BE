<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\BookingStatus;
use App\Enums\LapanganStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\LapanganResource;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Payment;
use App\Models\User;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        $totalFields = Lapangan::count();
        $activeFields = Lapangan::where('status', LapanganStatus::Active)->count();
        $totalPenyewa = User::role('penyewa')->count();
        $totalPetugas = User::role('petugas')->count();

        $totalBookings = Booking::count();
        $pendingBookings = Booking::where('status', BookingStatus::PendingPayment)->count();
        $successfulBookings = Booking::whereIn('status', [BookingStatus::Paid, BookingStatus::Confirmed, BookingStatus::Completed])->count();

        $totalRevenue = (float) Payment::where('status', PaymentStatus::Paid)->sum('amount');

        return ApiResponse::success([
            'total_fields' => $totalFields,
            'active_fields' => $activeFields,
            'total_penyewa' => $totalPenyewa,
            'total_petugas' => $totalPetugas,
            'total_bookings' => $totalBookings,
            'pending_bookings' => $pendingBookings,
            'successful_bookings' => $successfulBookings,
            'total_revenue' => $totalRevenue,
        ], 'Ringkasan dashboard admin berhasil diambil');
    }

    public function revenue(Request $request): JsonResponse
    {
        // Monthly breakdown for current year
        $year = (int) $request->input('year', now()->year);

        $monthlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $start = Carbon::createFromDate($year, $m, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            $sum = (float) Payment::where('status', PaymentStatus::Paid)
                ->whereBetween('paid_at', [$start, $end])
                ->sum('amount');

            $monthlyData[] = [
                'month' => $start->format('M'),
                'month_num' => $m,
                'revenue' => $sum,
            ];
        }

        return ApiResponse::success([
            'year' => $year,
            'monthly_revenue' => $monthlyData,
        ], 'Statistik pendapatan bulanan berhasil diambil');
    }

    public function bookings(): JsonResponse
    {
        $byStatus = Booking::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        return ApiResponse::success($byStatus, 'Statistik booking berhasil diambil');
    }

    public function recentActivities(): JsonResponse
    {
        $activities = AuditLog::with('user')->latest()->limit(10)->get();

        return ApiResponse::success($activities, 'Aktivitas audit terbaru berhasil diambil');
    }

    public function topFields(): JsonResponse
    {
        $topFields = Lapangan::with(['jenisLapangan', 'primaryImage'])
            ->withCount(['bookings' => fn ($q) => $q->whereIn('status', [BookingStatus::Paid, BookingStatus::Confirmed, BookingStatus::Completed])])
            ->orderByDesc('bookings_count')
            ->limit(5)
            ->get();

        return ApiResponse::success(
            $topFields->map(fn ($f) => [
                'field' => new LapanganResource($f),
                'successful_bookings_count' => $f->bookings_count,
            ]),
            'Lapangan terpopuler berhasil diambil'
        );
    }
}
