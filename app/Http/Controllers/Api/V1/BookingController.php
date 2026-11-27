<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelBookingRequest;
use App\Http\Requests\CreateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(protected BookingService $bookingService) {}

    public function index(Request $request): JsonResponse
    {
        $query = Booking::with(['lapangan.jenisLapangan', 'lapangan.primaryImage', 'slots', 'latestPayment', 'ticket'])
            ->where('user_id', $request->user()->id);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhereHas('lapangan', fn ($f) => $f->where('name', 'like', "%{$search}%"));
            });
        }

        $perPage = min((int) $request->input('per_page', 10), 50);
        $paginator = $query->latest()->paginate($perPage);

        return ApiResponse::paginated(
            $paginator->through(fn ($b) => new BookingResource($b)),
            'Riwayat booking berhasil diambil'
        );
    }

    public function store(CreateBookingRequest $request): JsonResponse
    {
        $booking = $this->bookingService->createBooking($request->user(), $request->validated());

        return ApiResponse::success(
            new BookingResource($booking->load(['lapangan', 'slots'])),
            'Pemesanan berhasil dibuat. Silakan selesaikan pembayaran sebelum batas waktu.',
            201
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $booking = Booking::with(['lapangan.jenisLapangan', 'slots', 'payments', 'latestPayment', 'ticket', 'cancellation'])
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return ApiResponse::success(
            new BookingResource($booking),
            'Detail booking berhasil diambil'
        );
    }

    public function cancel(CancelBookingRequest $request, int $id): JsonResponse
    {
        $booking = Booking::where('user_id', $request->user()->id)->findOrFail($id);

        $cancelled = $this->bookingService->cancelBooking($booking, $request->user(), $request->input('reason'));

        return ApiResponse::success(
            new BookingResource($cancelled),
            'Booking berhasil dibatalkan'
        );
    }
}
