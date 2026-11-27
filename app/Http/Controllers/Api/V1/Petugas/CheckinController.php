<?php

namespace App\Http\Controllers\Api\V1\Petugas;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Http\Resources\TicketResource;
use App\Models\GateCheckinLog;
use App\Services\TicketService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckinController extends Controller
{
    public function __construct(protected TicketService $ticketService) {}

    public function validateTicket(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
        ]);

        $result = $this->ticketService->validateForCheckin($request->input('token'), $request->user());

        return ApiResponse::success([
            'ticket' => new TicketResource($result['ticket']),
            'booking' => new BookingResource($result['booking']),
            'validation_result' => $result['validation_result'],
            'can_checkin' => $result['can_checkin'],
        ], 'Tiket valid dan siap untuk check-in');
    }

    public function confirm(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
        ]);

        $log = $this->ticketService->confirmCheckin($request->input('token'), $request->user());

        return ApiResponse::success([
            'checkin_log_id' => $log->id,
            'ticket_code' => $log->ticket->ticket_code,
            'booking_code' => $log->booking->booking_code,
            'checked_in_at' => $log->checked_in_at->toIso8601String(),
            'validation_result' => $log->validation_result->value,
        ], 'Check-in berhasil dikonfirmasi');
    }

    public function history(Request $request): JsonResponse
    {
        $query = GateCheckinLog::with(['ticket', 'booking.lapangan', 'booking.user'])
            ->where('checked_in_by', $request->user()->id);

        $perPage = min((int) $request->input('per_page', 15), 50);
        $paginator = $query->latest('checked_in_at')->paginate($perPage);

        return ApiResponse::paginated(
            $paginator,
            'Riwayat check-in petugas berhasil diambil'
        );
    }
}
