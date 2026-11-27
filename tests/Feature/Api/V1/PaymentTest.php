<?php

namespace Tests\Feature\Api\V1;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\SlotStatus;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_penyewa_can_initiate_qris_payment(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        Sanctum::actingAs($penyewa);

        $field = Lapangan::first();
        $booking = Booking::create([
            'booking_code' => 'SP-TESTPAY-01',
            'user_id' => $penyewa->id,
            'lapangan_id' => $field->id,
            'booking_date' => Carbon::now()->addDays(3)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration' => 60,
            'subtotal' => 200000,
            'discount_amount' => 0,
            'total_amount' => 200000,
            'status' => BookingStatus::PendingPayment,
            'payment_deadline' => Carbon::now()->addMinutes(15),
        ]);

        $response = $this->postJson("/api/v1/bookings/{$booking->id}/payments", [
            'payment_method' => 'qris',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonStructure([
                'data' => [
                    'payment_reference',
                    'qr_payload',
                    'amount',
                    'status',
                ],
            ]);
    }

    public function test_webhook_with_invalid_signature_is_rejected(): void
    {
        $payload = [
            'event_id' => 'EVT-001',
            'payment_reference' => 'PAY-DUMMY',
            'status' => 'paid',
            'amount' => 100000,
        ];

        $response = $this->withHeader('X-Payment-Signature', 'invalid_signature')
            ->postJson('/api/v1/webhooks/payments/mock_qris', $payload);

        $response->assertStatus(400)
            ->assertJson(['success' => false]);
    }

    public function test_webhook_with_valid_signature_settles_payment_and_issues_ticket(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        $field = Lapangan::first();

        $booking = Booking::create([
            'booking_code' => 'SP-TESTPAY-02',
            'user_id' => $penyewa->id,
            'lapangan_id' => $field->id,
            'booking_date' => Carbon::now()->addDays(4)->toDateString(),
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'duration' => 60,
            'subtotal' => 300000,
            'discount_amount' => 0,
            'total_amount' => 300000,
            'status' => BookingStatus::PendingPayment,
            'payment_deadline' => Carbon::now()->addMinutes(15),
        ]);

        $booking->slots()->create([
            'lapangan_id' => $field->id,
            'slot_date' => $booking->booking_date,
            'start_time' => $booking->start_time,
            'end_time' => $booking->end_time,
            'status' => SlotStatus::Held,
        ]);

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'payment_reference' => 'PAY-REF-VALID-01',
            'provider' => 'mock_qris',
            'payment_method' => 'qris',
            'amount' => 300000,
            'status' => PaymentStatus::Pending,
        ]);

        $rawPayload = json_encode([
            'event_id' => 'EVT-VALID-01',
            'event_type' => 'payment.settled',
            'payment_reference' => $payment->payment_reference,
            'status' => 'paid',
            'amount' => 300000,
            'transaction_id' => 'TXN-SETTLED-99',
        ]);

        $secret = config('services.payment.webhook_secret', 'sportify_secret_key');
        $signature = hash_hmac('sha256', $rawPayload, $secret);

        $response = $this->call(
            'POST',
            '/api/v1/webhooks/payments/mock_qris',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYMENT_SIGNATURE' => $signature,
            ],
            $rawPayload
        );

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $payment->refresh();
        $booking->refresh();

        $this->assertEquals(PaymentStatus::Paid, $payment->status);
        $this->assertEquals(BookingStatus::Paid, $booking->status);
        $this->assertEquals(SlotStatus::Booked, $booking->slots->first()->status);
        $this->assertNotNull($booking->ticket);

        // Test idempotency: sending again with same event_id
        $dupResponse = $this->call(
            'POST',
            '/api/v1/webhooks/payments/mock_qris',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYMENT_SIGNATURE' => $signature,
            ],
            $rawPayload
        );
        $dupResponse->assertStatus(200);
    }
}
