<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use App\Support\ApiResponse;
use App\Support\ListQuery;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BookingController extends Controller
{
    public function __construct(protected BookingService $bookingService) {}

    public function index(Request $request): JsonResponse
    {
        $query = Booking::with(['lapangan.jenis', 'user'])->where('booking.user_id', $request->user()->id);

        if ($request->filled('status')) {
            $query->where('booking.status', $request->input('status'));
        }

        $perPage = min((int) $request->input('per_page', 10), 50);

        ListQuery::apply(
            $request,
            $query,
            ['kode' => ['booking.kode_booking'], 'lapangan' => ['lapangan.nama']],
            ['tanggal' => 'booking.tanggal', 'jam_mulai' => 'booking.jam_mulai', 'total_biaya' => 'booking.total_biaya', 'status' => 'booking.status'],
            'booking.tanggal',
            'desc',
            [['table' => 'lapangan', 'first' => 'lapangan.id', 'second' => 'booking.lapangan_id']]
        );

        $paginator = $query->paginate($perPage);

        return ApiResponse::paginated(
            $paginator->through(fn ($b) => new BookingResource($b)),
            'Riwayat booking berhasil diambil'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lapangan_id' => ['required', 'integer', 'exists:lapangan,id'],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i:s,H:i'],
            'durasi_jam' => ['required', 'integer', 'min:1', 'max:8'],
        ]);

        $booking = $this->bookingService->createBooking($request->user(), $data);

        return ApiResponse::success(
            new BookingResource($booking->load('lapangan')),
            'Booking berhasil dibuat. Silakan lakukan pembayaran tunai di kasir.',
            201
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $booking = Booking::with(['lapangan.jenis', 'user'])->where('user_id', $request->user()->id)->findOrFail($id);

        return ApiResponse::success(new BookingResource($booking), 'Detail booking berhasil diambil');
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $booking = Booking::where('user_id', $request->user()->id)->findOrFail($id);
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:500']]);

        $cancelled = $this->bookingService->cancelBooking($booking, $request->user(), $data['alasan']);

        return ApiResponse::success(new BookingResource($cancelled), 'Booking berhasil dibatalkan');
    }

    /**
     * Unduh bukti booking milik penyewa sebagai file PDF.
     */
    public function pdf(Request $request, int $id): Response
    {
        $booking = Booking::with(['lapangan.jenis', 'user'])->where('user_id', $request->user()->id)->findOrFail($id);

        $pdf = Pdf::loadView('bookings.bukti', ['booking' => $booking]);

        return $pdf->download('bukti-'.$booking->kode_booking.'.pdf');
    }
}
