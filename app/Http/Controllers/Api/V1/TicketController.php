<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(protected TicketService $ticketService) {}

    public function index(Request $request): JsonResponse
    {
        $query = Ticket::with(['booking.lapangan.primaryImage', 'booking.user'])
            ->whereHas('booking', fn ($q) => $q->where('user_id', $request->user()->id));

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = min((int) $request->input('per_page', 10), 50);
        $paginator = $query->latest('issued_at')->paginate($perPage);

        return ApiResponse::paginated(
            $paginator->through(fn ($t) => new TicketResource($t)),
            'Daftar tiket digital berhasil diambil'
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $ticket = Ticket::with(['booking.lapangan', 'booking.user', 'checkinLogs'])
            ->whereHas('booking', fn ($q) => $q->where('user_id', $request->user()->id))
            ->findOrFail($id);

        return ApiResponse::success(
            new TicketResource($ticket),
            'Detail tiket digital berhasil diambil'
        );
    }

    public function qr(Request $request, int $id): JsonResponse
    {
        $ticket = Ticket::with(['booking.lapangan', 'booking.user'])
            ->whereHas('booking', fn ($q) => $q->where('user_id', $request->user()->id))
            ->findOrFail($id);

        $qrData = $this->ticketService->getQrData($ticket);

        return ApiResponse::success(
            $qrData,
            'Data QR tiket berhasil dibuat'
        );
    }
}
