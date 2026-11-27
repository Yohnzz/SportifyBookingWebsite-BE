<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\GateCheckinLog;
use App\Models\Ticket;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Ticket::with(['booking.user', 'booking.lapangan']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('ticket_code', 'like', "%{$search}%")
                    ->orWhereHas('booking', fn ($b) => $b->where('booking_code', 'like', "%{$search}%"));
            });
        }

        $perPage = min((int) $request->input('per_page', 15), 100);
        $paginator = $query->latest()->paginate($perPage);

        return ApiResponse::paginated(
            $paginator->through(fn ($t) => new TicketResource($t)),
            'Daftar tiket perusahaan berhasil diambil'
        );
    }

    public function show(int $id): JsonResponse
    {
        $ticket = Ticket::with(['booking.user', 'booking.lapangan', 'checkinLogs.staff'])->findOrFail($id);

        return ApiResponse::success(
            new TicketResource($ticket),
            'Detail tiket berhasil diambil'
        );
    }

    public function checkinLogs(Request $request): JsonResponse
    {
        $query = GateCheckinLog::with(['ticket', 'booking.lapangan', 'staff']);

        if ($request->filled('field_id')) {
            $query->whereHas('booking', fn ($b) => $b->where('lapangan_id', $request->input('field_id')));
        }

        $perPage = min((int) $request->input('per_page', 15), 100);
        $paginator = $query->latest('checked_in_at')->paginate($perPage);

        return ApiResponse::paginated(
            $paginator,
            'Log check-in seluruh perusahaan berhasil diambil'
        );
    }
}
