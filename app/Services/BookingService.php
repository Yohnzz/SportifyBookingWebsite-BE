<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\LapanganStatus;
use App\Enums\PaymentStatus;
use App\Enums\SlotStatus;
use App\Models\BlockedSchedule;
use App\Models\Booking;
use App\Models\BookingCancellation;
use App\Models\BookingSlot;
use App\Models\Lapangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class BookingService
{
    public function __construct(protected PricingService $pricingService) {}

    /**
     * Create a new booking with temporary hold and double booking prevention.
     */
    public function createBooking(User $user, array $data): Booking
    {
        $lapangan = Lapangan::findOrFail($data['field_id']);

        if ($lapangan->status !== LapanganStatus::Active) {
            throw new InvalidArgumentException('Lapangan tidak aktif dan tidak dapat dipesan.');
        }

        $bookingDate = Carbon::parse($data['booking_date'])->toDateString();
        $startTime = Carbon::parse("{$bookingDate} {$data['start_time']}")->format('H:i:s');
        $duration = (int) $data['duration'];
        $endTime = Carbon::parse("{$bookingDate} {$startTime}")->addMinutes($duration)->format('H:i:s');

        // Check if booking is in the past
        $startDateTime = Carbon::parse("{$bookingDate} {$startTime}");
        if ($startDateTime->isPast()) {
            throw new InvalidArgumentException('Waktu pemesanan tidak boleh di masa lalu.');
        }

        // Check operating hours
        if ($startTime < $lapangan->opening_time || $endTime > $lapangan->closing_time) {
            throw new InvalidArgumentException("Pemesanan harus dalam jam operasional lapangan ({$lapangan->opening_time} - {$lapangan->closing_time}).");
        }

        // Calculate pricing
        $pricing = $this->pricingService->calculate($lapangan, $bookingDate, $startTime, $endTime);

        // Atomic double booking check and reservation inside transaction
        return DB::transaction(function () use ($user, $lapangan, $bookingDate, $startTime, $endTime, $duration, $pricing, $data) {
            // First release any expired bookings to free up slots
            $this->releaseExpiredBookings();

            // Lock conflicting blocked schedules
            $hasBlocked = BlockedSchedule::where('lapangan_id', $lapangan->id)
                ->whereDate('block_date', $bookingDate)
                ->where('status', 'active')
                ->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                        ->where('end_time', '>', $startTime);
                })
                ->lockForUpdate()
                ->exists();

            if ($hasBlocked) {
                throw new ConflictHttpException('Slot waktu yang dipilih telah diblokir untuk pemeliharaan/acara.');
            }

            // Lock conflicting active booking slots
            $conflictingSlot = BookingSlot::with('booking')
                ->where('lapangan_id', $lapangan->id)
                ->whereDate('slot_date', $bookingDate)
                ->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                        ->where('end_time', '>', $startTime);
                })
                ->whereHas('booking', function ($q) {
                    $q->whereIn('status', [
                        BookingStatus::PendingPayment,
                        BookingStatus::Paid,
                        BookingStatus::Confirmed,
                    ]);
                })
                ->lockForUpdate()
                ->first();

            if ($conflictingSlot) {
                throw new ConflictHttpException('Slot waktu yang Anda pilih sudah terisi atau sedang ditahan oleh penyewa lain.');
            }

            // Generate unique booking code
            $code = 'SP-'.Carbon::now()->format('ymd').'-'.strtoupper(Str::random(4));

            $booking = Booking::create([
                'booking_code' => $code,
                'user_id' => $user->id,
                'lapangan_id' => $lapangan->id,
                'booking_date' => $bookingDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'duration' => $duration,
                'subtotal' => $pricing['subtotal'],
                'discount_amount' => 0,
                'total_amount' => $pricing['total'],
                'status' => BookingStatus::PendingPayment,
                'payment_deadline' => Carbon::now()->addMinutes(15),
                'notes' => $data['notes'] ?? null,
            ]);

            // Create held booking slot
            BookingSlot::create([
                'booking_id' => $booking->id,
                'lapangan_id' => $lapangan->id,
                'slot_date' => $bookingDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => SlotStatus::Held,
            ]);

            AuditLogService::log(
                action: 'booking_created',
                entityType: 'Booking',
                entityId: $booking->id,
                newValues: ['code' => $booking->booking_code, 'total' => $booking->total_amount],
                user: $user
            );

            return $booking;
        });
    }

    /**
     * Cancel a booking.
     */
    public function cancelBooking(Booking $booking, User $user, string $reason): Booking
    {
        if (in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::Expired, BookingStatus::Completed])) {
            throw new InvalidArgumentException("Booking tidak dapat dibatalkan karena status saat ini adalah {$booking->status->value}.");
        }

        return DB::transaction(function () use ($booking, $user, $reason) {
            $isPaid = in_array($booking->status, [BookingStatus::Paid, BookingStatus::Confirmed]);

            // Release booking slots
            BookingSlot::where('booking_id', $booking->id)->delete();

            $newStatus = $isPaid ? BookingStatus::RefundPending : BookingStatus::Cancelled;
            $booking->status = $newStatus;
            $booking->save();

            BookingCancellation::create([
                'booking_id' => $booking->id,
                'cancelled_by' => $user->id,
                'reason' => $reason,
                'cancellation_status' => $isPaid ? 'pending' : 'completed',
                'refund_amount' => $isPaid ? $booking->total_amount : 0,
                'cancelled_at' => now(),
            ]);

            AuditLogService::log(
                action: 'booking_cancelled',
                entityType: 'Booking',
                entityId: $booking->id,
                newValues: ['status' => $newStatus->value, 'reason' => $reason],
                user: $user
            );

            return $booking;
        });
    }

    /**
     * Release all expired pending bookings and their slots.
     */
    public function releaseExpiredBookings(): int
    {
        $expiredBookings = Booking::where('status', BookingStatus::PendingPayment)
            ->where('payment_deadline', '<=', now())
            ->get();

        $count = 0;
        foreach ($expiredBookings as $booking) {
            DB::transaction(function () use ($booking) {
                $booking->status = BookingStatus::Expired;
                $booking->save();

                // Release slots
                BookingSlot::where('booking_id', $booking->id)->delete();

                // Expire pending payments if any
                $booking->payments()->where('status', PaymentStatus::Pending)->update([
                    'status' => PaymentStatus::Expired,
                ]);

                AuditLogService::log(
                    action: 'booking_expired',
                    entityType: 'Booking',
                    entityId: $booking->id,
                    newValues: ['status' => 'expired']
                );
            });
            $count++;
        }

        return $count;
    }
}
