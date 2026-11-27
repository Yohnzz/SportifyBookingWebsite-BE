<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(protected PaymentService $paymentService) {}

    public function create(Request $request, int $id): JsonResponse
    {
        $booking = Booking::where('user_id', $request->user()->id)->findOrFail($id);
        $method = $request->input('payment_method', 'qris');

        $payment = $this->paymentService->initiatePayment($booking, $method);

        return ApiResponse::success(
            new PaymentResource($payment->load('booking')),
            'Instruksi pembayaran berhasil dibuat',
            201
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $payment = Payment::with('booking')
            ->whereHas('booking', fn ($q) => $q->where('user_id', $request->user()->id))
            ->findOrFail($id);

        return ApiResponse::success(
            new PaymentResource($payment),
            'Detail pembayaran berhasil diambil'
        );
    }

    public function bookingPayment(Request $request, int $id): JsonResponse
    {
        $booking = Booking::where('user_id', $request->user()->id)->findOrFail($id);
        $payment = $booking->latestPayment;

        if (! $payment) {
            return ApiResponse::error('Belum ada transaksi pembayaran untuk booking ini.', 404);
        }

        return ApiResponse::success(
            new PaymentResource($payment),
            'Transaksi pembayaran berhasil diambil'
        );
    }

    public function checkStatus(Request $request, int $id): JsonResponse
    {
        $payment = Payment::with('booking')
            ->whereHas('booking', fn ($q) => $q->where('user_id', $request->user()->id))
            ->findOrFail($id);

        $synced = $this->paymentService->checkStatus($payment);

        return ApiResponse::success(
            new PaymentResource($synced),
            'Status pembayaran berhasil diperbarui'
        );
    }
}
