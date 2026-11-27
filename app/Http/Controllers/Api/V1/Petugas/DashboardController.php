<?php

namespace App\Http\Controllers\Api\V1\Petugas;

use App\Enums\BookingStatus;
use App\Enums\ValidationResult;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\GateCheckinLog;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $assignedFieldIds = $request->user()->assignedFields()->pluck('lapangan.id')->toArray();

        $today = now()->toDateString();
        $todayBookings = Booking::whereIn('lapangan_id', $assignedFieldIds)
            ->where('booking_date', $today)
            ->count();

        $todayCheckedIn = GateCheckinLog::where('checked_in_by', $request->user()->id)
            ->whereDate('checked_in_at', $today)
            ->where('validation_result', ValidationResult::Valid)
            ->count();

        return ApiResponse::success([
            'assigned_fields_count' => count($assignedFieldIds),
            'today_bookings_count' => $todayBookings,
            'today_checkins_count' => $todayCheckedIn,
        ], 'Ringkasan dashboard petugas berhasil diambil');
    }

    public function todayBookings(Request $request): JsonResponse
    {
        $assignedFieldIds = $request->user()->assignedFields()->pluck('lapangan.id')->toArray();
        $today = now()->toDateString();

        $bookings = Booking::with(['user', 'lapangan', 'slots', 'ticket'])
            ->whereIn('lapangan_id', $assignedFieldIds)
            ->where('booking_date', $today)
            ->orderBy('start_time')
            ->get();

        return ApiResponse::success(
            BookingResource::collection($bookings),
            'Booking hari ini pada lapangan penugasan berhasil diambil'
        );
    }

    public function schedules(Request $request): JsonResponse
    {
        $assignedFieldIds = $request->user()->assignedFields()->pluck('lapangan.id')->toArray();

        $upcoming = Booking::with(['user', 'lapangan', 'slots'])
            ->whereIn('lapangan_id', $assignedFieldIds)
            ->where('booking_date', '>=', now()->toDateString())
            ->whereIn('status', [BookingStatus::Paid, BookingStatus::Confirmed])
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(10)
            ->get();

        return ApiResponse::success(
            BookingResource::collection($upcoming),
            'Jadwal mendatang lapangan penugasan berhasil diambil'
        );
    }

    public function activities(Request $request): JsonResponse
    {
        $activities = GateCheckinLog::with(['ticket', 'booking.lapangan', 'booking.user'])
            ->where('checked_in_by', $request->user()->id)
            ->latest('checked_in_at')
            ->limit(10)
            ->get();

        return ApiResponse::success(
            $activities,
            'Aktivitas check-in terbaru berhasil diambil'
        );
    }
}
