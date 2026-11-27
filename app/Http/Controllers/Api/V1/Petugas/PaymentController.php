<?php

namespace App\Http\Controllers\Api\V1\Petugas;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $assignedFieldIds = $request->user()->assignedFields()->pluck('lapangan.id')->toArray();

        $query = Payment::with(['booking.user', 'booking.lapangan'])
            ->whereHas('booking', fn ($q) => $q->whereIn('lapangan_id', $assignedFieldIds));

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = min((int) $request->input('per_page', 15), 50);
        $paginator = $query->latest()->paginate($perPage);

        return ApiResponse::paginated(
            $paginator->through(fn ($p) => new PaymentResource($p)),
            'Daftar pembayaran lapangan penugasan berhasil diambil'
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $assignedFieldIds = $request->user()->assignedFields()->pluck('lapangan.id')->toArray();

        $payment = Payment::with(['booking.user', 'booking.lapangan'])->findOrFail($id);

        if (! in_array($payment->booking->lapangan_id, $assignedFieldIds)) {
            return ApiResponse::error('Anda tidak memiliki akses ke transaksi ini karena bukan lapangan penugasan Anda.', 403);
        }

        return ApiResponse::success(
            new PaymentResource($payment),
            'Detail transaksi berhasil diambil'
        );
    }
}
