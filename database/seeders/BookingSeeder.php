<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\SlotStatus;
use App\Enums\TicketStatus;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Lapangan;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $penyewa1 = User::where('username', 'penyewa1')->first();
        $penyewa2 = User::where('username', 'penyewa2')->first();
        $lapangan1 = Lapangan::first();

        if (! $penyewa1 || ! $lapangan1) {
            return;
        }

        // 1. Confirmed Booking with Paid Payment and Active Ticket
        $bookingDate = now()->addDays(2)->format('Y-m-d');
        $code1 = 'SP-'.strtoupper(Str::random(8));

        $booking1 = Booking::updateOrCreate(
            ['booking_code' => $code1],
            [
                'user_id' => $penyewa1->id,
                'lapangan_id' => $lapangan1->id,
                'booking_date' => $bookingDate,
                'start_time' => '19:00:00',
                'end_time' => '21:00:00',
                'duration' => 120,
                'subtotal' => 700000,
                'discount_amount' => 0,
                'total_amount' => 700000,
                'status' => BookingStatus::Confirmed,
                'payment_deadline' => now()->subHours(1),
                'notes' => 'Pertandingan persahabatan kantor',
            ]
        );

        BookingSlot::updateOrCreate(
            ['booking_id' => $booking1->id, 'lapangan_id' => $lapangan1->id, 'start_time' => '19:00:00'],
            [
                'slot_date' => $bookingDate,
                'end_time' => '21:00:00',
                'status' => SlotStatus::Booked,
            ]
        );

        $payment1 = Payment::updateOrCreate(
            ['payment_reference' => 'PAY-'.$booking1->booking_code],
            [
                'booking_id' => $booking1->id,
                'provider' => 'mock_qris',
                'payment_method' => 'qris',
                'amount' => 700000,
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'provider_transaction_id' => 'TXN-'.Str::random(12),
                'provider_response' => ['status' => 'settlement'],
            ]
        );

        Ticket::updateOrCreate(
            ['booking_id' => $booking1->id],
            [
                'ticket_code' => 'TCK-'.strtoupper(Str::random(8)),
                'qr_token_hash' => hash('sha256', Str::random(40)),
                'status' => TicketStatus::Active,
                'issued_at' => now(),
            ]
        );

        // 2. Pending Payment Booking
        if ($penyewa2) {
            $bookingDate2 = now()->addDays(3)->format('Y-m-d');
            $code2 = 'SP-'.strtoupper(Str::random(8));

            $booking2 = Booking::updateOrCreate(
                ['booking_code' => $code2],
                [
                    'user_id' => $penyewa2->id,
                    'lapangan_id' => $lapangan1->id,
                    'booking_date' => $bookingDate2,
                    'start_time' => '16:00:00',
                    'end_time' => '17:00:00',
                    'duration' => 60,
                    'subtotal' => 350000,
                    'discount_amount' => 0,
                    'total_amount' => 350000,
                    'status' => BookingStatus::PendingPayment,
                    'payment_deadline' => now()->addMinutes(15),
                    'notes' => 'Latihan rutin',
                ]
            );

            BookingSlot::updateOrCreate(
                ['booking_id' => $booking2->id, 'lapangan_id' => $lapangan1->id, 'start_time' => '16:00:00'],
                [
                    'slot_date' => $bookingDate2,
                    'end_time' => '17:00:00',
                    'status' => SlotStatus::Held,
                ]
            );

            Payment::updateOrCreate(
                ['payment_reference' => 'PAY-'.$booking2->booking_code],
                [
                    'booking_id' => $booking2->id,
                    'provider' => 'mock_qris',
                    'payment_method' => 'qris',
                    'amount' => 350000,
                    'status' => PaymentStatus::Pending,
                    'expired_at' => now()->addMinutes(15),
                    'qr_payload' => '00020101021226670016ID.CO.SPORTIFY01189360099887766554435204581253033605802ID5914SPORTIFY INDO6007JAKARTA62070703A016304',
                ]
            );
        }
    }
}
