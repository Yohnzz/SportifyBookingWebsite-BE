<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\SlotStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentWebhookLog;
use App\Services\Payment\MockPaymentProvider;
use App\Services\Payment\PaymentProviderInterface;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class PaymentService
{
    protected PaymentProviderInterface $provider;

    public function __construct(protected TicketService $ticketService)
    {
        // Modular: can resolve dynamic provider based on configuration
        $this->provider = new MockPaymentProvider;
    }

    /**
     * Initiate payment for a booking.
     */
    public function initiatePayment(Booking $booking, string $paymentMethod = 'qris'): Payment
    {
        if ($booking->status !== BookingStatus::PendingPayment) {
            throw new InvalidArgumentException("Pembayaran tidak dapat dibuat karena status booking adalah {$booking->status->value}.");
        }

        if ($booking->payment_deadline && Carbon::now()->greaterThan($booking->payment_deadline)) {
            $booking->status = BookingStatus::Expired;
            $booking->save();
            throw new InvalidArgumentException('Batas waktu pembayaran untuk booking ini telah kedaluwarsa.');
        }

        // Reuse active unexpired payment if exists
        $existingPayment = $booking->payments()
            ->where('status', PaymentStatus::Pending)
            ->where(function ($q) {
                $q->whereNull('expired_at')->orWhere('expired_at', '>', now());
            })
            ->latest()
            ->first();

        if ($existingPayment) {
            return $existingPayment;
        }

        $trxData = $this->provider->createTransaction($booking, $paymentMethod);

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'payment_reference' => $trxData['payment_reference'],
            'provider' => 'mock_qris',
            'payment_method' => $paymentMethod,
            'amount' => $booking->total_amount,
            'status' => PaymentStatus::Pending,
            'qr_payload' => $trxData['qr_payload'],
            'expired_at' => $trxData['expired_at'],
            'provider_response' => $trxData['provider_response'],
        ]);

        AuditLogService::log(
            action: 'payment_initiated',
            entityType: 'Payment',
            entityId: $payment->id,
            newValues: ['reference' => $payment->payment_reference, 'amount' => $payment->amount]
        );

        return $payment;
    }

    /**
     * Handle incoming payment webhook with idempotency and signature validation.
     */
    public function handleWebhook(string $providerName, Request $request): array
    {
        $verified = $this->provider->verifyWebhook($request);

        // Check duplicate event_id for idempotency
        if (! empty($verified['event_id'])) {
            $existingLog = PaymentWebhookLog::where('provider', $providerName)
                ->where('event_id', $verified['event_id'])
                ->where('processing_status', 'processed')
                ->first();

            if ($existingLog) {
                return ['success' => true, 'message' => 'Event webhook duplikat telah diproses sebelumnya (idempotent).'];
            }
        }

        $log = PaymentWebhookLog::create([
            'provider' => $providerName,
            'event_id' => $verified['event_id'],
            'event_type' => $verified['event_type'],
            'payload' => $verified['payload'],
            'signature_valid' => $verified['is_valid'],
            'processing_status' => $verified['is_valid'] ? 'pending' : 'failed',
        ]);

        if (! $verified['is_valid']) {
            throw new BadRequestHttpException('Signature webhook tidak valid.');
        }

        $payment = Payment::with('booking')->where('payment_reference', $verified['payment_reference'])->first();
        if (! $payment) {
            $log->update(['processing_status' => 'failed']);
            throw new BadRequestHttpException('Transaksi pembayaran tidak ditemukan.');
        }

        // Verify amount
        if ($verified['amount'] !== null && (float) $verified['amount'] !== (float) $payment->amount) {
            $log->update(['processing_status' => 'failed']);
            throw new BadRequestHttpException('Jumlah pembayaran pada webhook tidak sesuai dengan tagihan.');
        }

        // Process status update atomically
        DB::transaction(function () use ($payment, $verified, $log) {
            $lockedPayment = Payment::where('id', $payment->id)->lockForUpdate()->first();
            $booking = $lockedPayment->booking;

            if ($verified['status'] === 'paid' || $verified['status'] === 'settlement') {
                if ($lockedPayment->status === PaymentStatus::Paid) {
                    return; // Already processed
                }

                $lockedPayment->status = PaymentStatus::Paid;
                $lockedPayment->paid_at = now();
                $lockedPayment->provider_transaction_id = $verified['payload']['transaction_id'] ?? 'TXN-'.now()->timestamp;
                $lockedPayment->save();

                $booking->status = BookingStatus::Paid;
                $booking->save();

                // Convert held slots to booked
                $booking->slots()->update(['status' => SlotStatus::Booked]);

                // Automatically generate digital ticket
                $this->ticketService->issueTicket($booking);

                AuditLogService::log(
                    action: 'payment_verified_paid',
                    entityType: 'Payment',
                    entityId: $lockedPayment->id,
                    newValues: ['status' => 'paid', 'amount' => $lockedPayment->amount]
                );
            } elseif (in_array($verified['status'], ['expired', 'failed'])) {
                $lockedPayment->status = $verified['status'] === 'expired' ? PaymentStatus::Expired : PaymentStatus::Failed;
                $lockedPayment->save();
            }

            $log->update([
                'processing_status' => 'processed',
                'processed_at' => now(),
            ]);
        });

        return ['success' => true, 'message' => 'Webhook berhasil diproses'];
    }

    /**
     * Check and sync status from provider.
     */
    public function checkStatus(Payment $payment): Payment
    {
        $statusInfo = $this->provider->checkStatus($payment);

        if ($statusInfo['status'] === 'paid' && $payment->status !== PaymentStatus::Paid) {
            $payment->status = PaymentStatus::Paid;
            $payment->paid_at = now();
            $payment->provider_transaction_id = $statusInfo['provider_transaction_id'];
            $payment->save();

            $booking = $payment->booking;
            $booking->status = BookingStatus::Paid;
            $booking->save();
            $booking->slots()->update(['status' => SlotStatus::Booked]);

            $this->ticketService->issueTicket($booking);
        }

        return $payment;
    }
}
