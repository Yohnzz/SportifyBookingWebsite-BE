<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Payment;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function revenue(Request $request): JsonResponse
    {
        $query = Payment::with('booking.lapangan')
            ->where('status', PaymentStatus::Paid);

        if ($request->filled('start_date')) {
            $query->whereDate('paid_at', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('paid_at', '<=', $request->input('end_date'));
        }
        if ($request->filled('field_id')) {
            $query->whereHas('booking', fn ($b) => $b->where('lapangan_id', $request->input('field_id')));
        }

        $payments = $query->latest('paid_at')->get();
        $totalRevenue = (float) $payments->sum('amount');

        return ApiResponse::success([
            'total_revenue' => $totalRevenue,
            'total_transactions' => $payments->count(),
            'transactions' => $payments,
        ], 'Laporan pendapatan berhasil diambil');
    }

    public function bookings(Request $request): JsonResponse
    {
        $query = Booking::with(['user', 'lapangan']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('start_date')) {
            $query->whereDate('booking_date', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('booking_date', '<=', $request->input('end_date'));
        }
        if ($request->filled('field_id')) {
            $query->where('lapangan_id', $request->input('field_id'));
        }

        $bookings = $query->latest('booking_date')->get();

        return ApiResponse::success([
            'total_bookings' => $bookings->count(),
            'bookings' => $bookings,
        ], 'Laporan booking berhasil diambil');
    }

    public function fieldUsage(): JsonResponse
    {
        $fields = Lapangan::withCount(['bookings' => fn ($q) => $q->whereIn('status', [BookingStatus::Paid, BookingStatus::Confirmed, BookingStatus::Completed])])
            ->get();

        $usage = $fields->map(fn ($f) => [
            'id' => $f->id,
            'name' => $f->name,
            'total_bookings' => $f->bookings_count,
            'status' => $f->status->value,
        ]);

        return ApiResponse::success($usage, 'Laporan utilitas lapangan berhasil diambil');
    }
}
