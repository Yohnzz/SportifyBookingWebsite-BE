<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\LapanganStatus;
use App\Models\BlockedSchedule;
use App\Models\BookingSlot;
use App\Models\Lapangan;
use Carbon\Carbon;

class ScheduleService
{
    public function __construct(protected PricingService $pricingService) {}

    /**
     * Get availability slots for a field on a specific date.
     */
    public function getAvailability(Lapangan $lapangan, string $date, int $slotDurationMinutes = 60): array
    {
        if ($lapangan->status !== LapanganStatus::Active) {
            return [];
        }

        $bookingDate = Carbon::parse($date);
        $openTime = Carbon::parse("{$date} {$lapangan->opening_time}");
        $closeTime = Carbon::parse("{$date} {$lapangan->closing_time}");

        // Fetch blocked schedules on this date
        $blockedSchedules = BlockedSchedule::where('lapangan_id', $lapangan->id)
            ->whereDate('block_date', $bookingDate->toDateString())
            ->where('status', 'active')
            ->get();

        // Fetch existing active booking slots on this date
        $activeSlots = BookingSlot::with('booking')
            ->where('lapangan_id', $lapangan->id)
            ->whereDate('slot_date', $bookingDate->toDateString())
            ->whereHas('booking', function ($q) {
                $q->whereIn('status', [
                    BookingStatus::PendingPayment,
                    BookingStatus::Paid,
                    BookingStatus::Confirmed,
                ])->where(function ($sub) {
                    $sub->where('status', '!=', BookingStatus::PendingPayment)
                        ->orWhere('payment_deadline', '>', now());
                });
            })
            ->get();

        $slots = [];
        $current = $openTime->copy();

        while ($current->copy()->addMinutes($slotDurationMinutes)->lessThanOrEqualTo($closeTime)) {
            $slotStart = $current->format('H:i:s');
            $slotEnd = $current->copy()->addMinutes($slotDurationMinutes)->format('H:i:s');

            // Determine status
            $status = 'available';
            $reason = null;

            // Check blocked
            $isBlocked = $blockedSchedules->contains(function ($block) use ($slotStart, $slotEnd) {
                return ! ($slotEnd <= $block->start_time || $slotStart >= $block->end_time);
            });

            if ($isBlocked) {
                $status = 'blocked';
                $reason = 'Jadwal diblokir oleh manajemen';
            } else {
                // Check booked or held
                $matchedSlot = $activeSlots->first(function ($slot) use ($slotStart, $slotEnd) {
                    return ! ($slotEnd <= $slot->start_time || $slotStart >= $slot->end_time);
                });

                if ($matchedSlot) {
                    if ($matchedSlot->booking->status === BookingStatus::PendingPayment) {
                        $status = 'held';
                        $reason = 'Sedang dipesan (menunggu pembayaran)';
                    } else {
                        $status = 'booked';
                        $reason = 'Sudah dipesan';
                    }
                }
            }

            // Estimate price for this slot
            $price = 0;
            try {
                $calc = $this->pricingService->calculate($lapangan, $date, $slotStart, $slotEnd);
                $price = $calc['total'];
            } catch (\Throwable $e) {
                $price = 0;
            }

            $slots[] = [
                'date' => $bookingDate->toDateString(),
                'start_time' => substr($slotStart, 0, 5),
                'end_time' => substr($slotEnd, 0, 5),
                'duration_minutes' => $slotDurationMinutes,
                'status' => $status,
                'price' => $price,
                'reason' => $reason,
            ];

            $current->addMinutes($slotDurationMinutes);
        }

        return $slots;
    }

    /**
     * Get monthly calendar overview.
     */
    public function getMonthlyCalendar(Lapangan $lapangan, int $year, int $month): array
    {
        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $calendar = [];
        $day = $startDate->copy();

        while ($day->lessThanOrEqualTo($endDate)) {
            $dateString = $day->toDateString();
            $slots = $this->getAvailability($lapangan, $dateString);

            $totalSlots = count($slots);
            $availableSlots = count(array_filter($slots, fn ($s) => $s['status'] === 'available'));

            $calendar[] = [
                'date' => $dateString,
                'day_name' => $day->format('l'),
                'is_weekend' => $day->isWeekend(),
                'total_slots' => $totalSlots,
                'available_slots' => $availableSlots,
                'is_fully_booked' => $totalSlots > 0 && $availableSlots === 0,
            ];

            $day->addDay();
        }

        return $calendar;
    }
}
