<?php

namespace App\Http\Controllers\Api\V1\User;

use App\Enums\BookingStatus;
use App\Enums\LapanganStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Http\Resources\LapanganResource;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $activeCount = Booking::where('user_id', $userId)
            ->whereIn('status', [BookingStatus::Paid, BookingStatus::Confirmed])
            ->where('booking_date', '>=', now()->toDateString())
            ->count();

        $pendingCount = Booking::where('user_id', $userId)
            ->where('status', BookingStatus::PendingPayment)
            ->where('payment_deadline', '>', now())
            ->count();

        $completedCount = Booking::where('user_id', $userId)
            ->where('status', BookingStatus::Completed)
            ->count();

        return ApiResponse::success([
            'active_bookings' => $activeCount,
            'pending_payment_bookings' => $pendingCount,
            'completed_bookings' => $completedCount,
        ], 'Ringkasan dashboard penyewa berhasil diambil');
    }

    public function activeBookings(Request $request): JsonResponse
    {
        $bookings = Booking::with(['lapangan.primaryImage', 'slots', 'ticket'])
            ->where('user_id', $request->user()->id)
            ->whereIn('status', [BookingStatus::Paid, BookingStatus::Confirmed])
            ->where('booking_date', '>=', now()->toDateString())
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->get();

        return ApiResponse::success(
            BookingResource::collection($bookings),
            'Booking aktif penyewa berhasil diambil'
        );
    }

    public function recentBookings(Request $request): JsonResponse
    {
        $bookings = Booking::with(['lapangan.primaryImage', 'slots', 'latestPayment', 'ticket'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->limit(5)
            ->get();

        return ApiResponse::success(
            BookingResource::collection($bookings),
            'Riwayat booking terbaru berhasil diambil'
        );
    }

    public function recommendedFields(): JsonResponse
    {
        $fields = Lapangan::with(['jenisLapangan', 'primaryImage', 'facilities'])
            ->where('status', LapanganStatus::Active)
            ->latest()
            ->limit(4)
            ->get();

        return ApiResponse::success(
            LapanganResource::collection($fields),
            'Rekomendasi lapangan berhasil diambil'
        );
    }
}
