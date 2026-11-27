<?php

namespace App\Http\Controllers\Api\V1\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $assignedFieldIds = $request->user()->assignedFields()->pluck('lapangan.id')->toArray();
        $date = $request->input('date', now()->toDateString());

        $bookings = Booking::with(['user', 'lapangan', 'slots'])
            ->whereIn('lapangan_id', $assignedFieldIds)
            ->where('booking_date', $date)
            ->whereIn('status', ['paid', 'confirmed', 'pending_payment'])
            ->orderBy('start_time')
            ->get();

        return ApiResponse::success(
            $bookings,
            'Jadwal operasional harian lapangan penugasan berhasil diambil'
        );
    }
}
