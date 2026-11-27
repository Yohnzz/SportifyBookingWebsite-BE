<?php

namespace App\Services\Payment;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentProviderInterface
{
    /**
     * Create payment transaction (e.g. generate QRIS).
     *
     * @return array{payment_reference: string, qr_payload: string, expired_at: string, provider_response: array}
     */
    public function createTransaction(Booking $booking, string $paymentMethod = 'qris'): array;

    /**
     * Inquire payment status from provider.
     *
     * @return array{status: string, provider_transaction_id: ?string, provider_response: array}
     */
    public function checkStatus(Payment $payment): array;

    /**
     * Verify incoming webhook request.
     *
     * @return array{is_valid: bool, event_id: ?string, event_type: ?string, payment_reference: ?string, status: ?string, amount: ?float, payload: array}
     */
    public function verifyWebhook(Request $request): array;
}
