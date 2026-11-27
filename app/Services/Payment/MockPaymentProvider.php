<?php

namespace App\Services\Payment;

use App\Models\Booking;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MockPaymentProvider implements PaymentProviderInterface
{
    protected string $webhookSecret;

    public function __construct()
    {
        $this->webhookSecret = config('services.payment.webhook_secret', 'sportify_secret_key');
    }

    public function createTransaction(Booking $booking, string $paymentMethod = 'qris'): array
    {
        $reference = 'PAY-'.$booking->booking_code.'-'.strtoupper(Str::random(4));
        $expiredAt = Carbon::now()->addMinutes(15)->toIso8601String();

        // Standard mock QRIS payload
        $amountFormatted = number_format($booking->total_amount, 0, '', '');
        $qrPayload = "00020101021226670016ID.CO.SPORTIFY0118{$reference}520458125303360540{$amountFormatted}5802ID5914SPORTIFY INDO6007JAKARTA6304".strtoupper(substr(md5($reference), 0, 4));

        return [
            'payment_reference' => $reference,
            'qr_payload' => $qrPayload,
            'expired_at' => $expiredAt,
            'provider_response' => [
                'provider' => 'mock_qris',
                'reference' => $reference,
                'amount' => (float) $booking->total_amount,
                'qr_string' => $qrPayload,
                'status' => 'pending',
                'created_at' => Carbon::now()->toIso8601String(),
            ],
        ];
    }

    public function checkStatus(Payment $payment): array
    {
        return [
            'status' => $payment->status->value,
            'provider_transaction_id' => $payment->provider_transaction_id ?? 'TXN-'.Str::random(12),
            'provider_response' => $payment->provider_response ?? [],
        ];
    }

    public function verifyWebhook(Request $request): array
    {
        $signature = $request->header('X-Payment-Signature');
        $rawPayload = $request->getContent();

        $expectedSignature = hash_hmac('sha256', $rawPayload, $this->webhookSecret);
        $isValid = hash_equals($expectedSignature, (string) $signature);

        $data = $request->json()->all();

        return [
            'is_valid' => $isValid,
            'event_id' => $data['event_id'] ?? null,
            'event_type' => $data['event_type'] ?? 'payment.settled',
            'payment_reference' => $data['payment_reference'] ?? null,
            'status' => $data['status'] ?? 'paid',
            'amount' => isset($data['amount']) ? (float) $data['amount'] : null,
            'payload' => $data,
        ];
    }
}
