<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Booking::with(['user', 'lapangan.jenisLapangan', 'slots', 'latestPayment', 'ticket']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('lapangan_id')) {
            $query->where('lapangan_id', $request->input('lapangan_id'));
        }

        if ($request->filled('date')) {
            $query->where('booking_date', $request->input('date'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('lapangan', fn ($f) => $f->where('name', 'like', "%{$search}%"));
            });
        }

        $perPage = min((int) $request->input('per_page', 15), 100);
        $paginator = $query->latest()->paginate($perPage);

        return ApiResponse::paginated(
            $paginator->through(fn ($b) => new BookingResource($b)),
            'Seluruh data booking perusahaan berhasil diambil'
        );
    }

    public function show(int $id): JsonResponse
    {
        $booking = Booking::with(['user', 'lapangan.jenisLapangan', 'slots', 'payments', 'ticket', 'cancellation'])->findOrFail($id);

        return ApiResponse::success(
            new BookingResource($booking),
            'Detail booking berhasil diambil'
        );
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate(['status' => ['required', new Enum(BookingStatus::class)]]);

        $booking = Booking::findOrFail($id);
        $old = $booking->status->value;
        $booking->status = $request->input('status');
        $booking->save();

        AuditLogService::log(
            action: 'admin_updated_booking_status',
            entityType: 'Booking',
            entityId: $booking->id,
            oldValues: ['status' => $old],
            newValues: ['status' => $booking->status->value]
        );

        return ApiResponse::success(
            new BookingResource($booking->load(['user', 'lapangan'])),
            'Status booking berhasil diperbarui'
        );
    }
}
