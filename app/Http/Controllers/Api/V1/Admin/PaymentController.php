<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\PaymentStatus;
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
        $query = Payment::with(['booking.user', 'booking.lapangan']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('payment_reference', 'like', "%{$search}%")
                    ->orWhereHas('booking', fn ($b) => $b->where('booking_code', 'like', "%{$search}%"));
            });
        }

        $perPage = min((int) $request->input('per_page', 15), 100);
        $paginator = $query->latest()->paginate($perPage);

        return ApiResponse::paginated(
            $paginator->through(fn ($p) => new PaymentResource($p)),
            'Daftar pembayaran perusahaan berhasil diambil'
        );
    }

    public function show(int $id): JsonResponse
    {
        $payment = Payment::with(['booking.user', 'booking.lapangan.jenisLapangan'])->findOrFail($id);

        return ApiResponse::success(
            new PaymentResource($payment),
            'Detail pembayaran berhasil diambil'
        );
    }

    public function transactions(Request $request): JsonResponse
    {
        return $this->index($request);
    }

    public function summary(): JsonResponse
    {
        $totalRevenue = (float) Payment::where('status', PaymentStatus::Paid)->sum('amount');
        $totalTransactions = Payment::count();
        $paidCount = Payment::where('status', PaymentStatus::Paid)->count();
        $pendingCount = Payment::where('status', PaymentStatus::Pending)->count();
        $failedCount = Payment::whereIn('status', [PaymentStatus::Failed, PaymentStatus::Expired])->count();

        return ApiResponse::success([
            'total_revenue' => $totalRevenue,
            'total_transactions' => $totalTransactions,
            'paid_transactions' => $paidCount,
            'pending_transactions' => $pendingCount,
            'failed_transactions' => $failedCount,
        ], 'Ringkasan transaksi berhasil diambil');
    }
}
