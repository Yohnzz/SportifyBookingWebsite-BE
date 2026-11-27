<?php

namespace App\Http\Controllers\Api\V1\Petugas;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $assignedFieldIds = $request->user()->assignedFields()->pluck('lapangan.id')->toArray();

        $query = Booking::with(['user', 'lapangan.jenisLapangan', 'slots', 'latestPayment', 'ticket'])
            ->whereIn('lapangan_id', $assignedFieldIds);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('date')) {
            $query->where('booking_date', $request->input('date'));
        }

        $perPage = min((int) $request->input('per_page', 15), 50);
        $paginator = $query->latest()->paginate($perPage);

        return ApiResponse::paginated(
            $paginator->through(fn ($b) => new BookingResource($b)),
            'Daftar booking lapangan penugasan berhasil diambil'
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $assignedFieldIds = $request->user()->assignedFields()->pluck('lapangan.id')->toArray();

        $booking = Booking::with(['user', 'lapangan.jenisLapangan', 'slots', 'latestPayment', 'ticket'])
            ->findOrFail($id);

        if (! in_array($booking->lapangan_id, $assignedFieldIds)) {
            return ApiResponse::error('Anda tidak memiliki akses ke booking ini karena bukan lapangan penugasan Anda.', 403);
        }

        return ApiResponse::success(
            new BookingResource($booking),
            'Detail booking lapangan penugasan berhasil diambil'
        );
    }
}
