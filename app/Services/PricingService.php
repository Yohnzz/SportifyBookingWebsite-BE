<?php

namespace App\Services;

use App\Enums\DayType;
use App\Models\Lapangan;
use App\Models\Tarif;
use Carbon\Carbon;
use InvalidArgumentException;

class PricingService
{
    /**
     * Calculate price for a field booking interval.
     *
     * @return array{subtotal: float, total: float, duration_minutes: int, breakdown: array}
     */
    public function calculate(Lapangan $lapangan, string $bookingDate, string $startTime, string $endTime): array
    {
        $date = Carbon::parse($bookingDate);
        $isWeekend = $date->isWeekend();
        $targetDayType = $isWeekend ? DayType::Weekend : DayType::Weekday;

        $start = Carbon::parse("{$bookingDate} {$startTime}");
        $end = Carbon::parse("{$bookingDate} {$endTime}");

        if ($end->lessThanOrEqualTo($start)) {
            throw new InvalidArgumentException('Jam selesai harus lebih besar dari jam mulai.');
        }

        $durationMinutes = $start->diffInMinutes($end);
        if ($durationMinutes < $lapangan->minimum_booking_duration) {
            throw new InvalidArgumentException("Durasi minimal booking adalah {$lapangan->minimum_booking_duration} menit.");
        }
        if ($durationMinutes > $lapangan->maximum_booking_duration) {
            throw new InvalidArgumentException("Durasi maksimal booking adalah {$lapangan->maximum_booking_duration} menit.");
        }

        // Fetch all active tariffs for this field
        $tarifs = Tarif::where('lapangan_id', $lapangan->id)
            ->where('is_active', true)
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_from')->orWhere('effective_from', '<=', $date->toDateString());
            })
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_until')->orWhere('effective_until', '>=', $date->toDateString());
            })
            ->get();

        if ($tarifs->isEmpty()) {
            throw new InvalidArgumentException('Tarif untuk lapangan ini belum tersedia.');
        }

        $subtotal = 0.0;
        $breakdown = [];

        // Break down into 1-hour segments
        $current = $start->copy();
        while ($current->lessThan($end)) {
            $next = $current->copy()->addHour();
            if ($next->greaterThan($end)) {
                $next = $end->copy();
            }

            $segmentMinutes = $current->diffInMinutes($next);
            $segmentStart = $current->format('H:i:s');
            $segmentEnd = $next->format('H:i:s');

            // Find matching tariff: first prefer specific DayType (Weekend/Weekday), then fallback to DayType::All
            $matchedTarif = $tarifs->first(function ($t) use ($targetDayType, $segmentStart, $segmentEnd) {
                return $t->day_type === $targetDayType
                    && $t->start_time <= $segmentStart
                    && $t->end_time >= $segmentEnd;
            }) ?? $tarifs->first(function ($t) use ($segmentStart, $segmentEnd) {
                return $t->day_type === DayType::All
                    && $t->start_time <= $segmentStart
                    && $t->end_time >= $segmentEnd;
            });

            if (! $matchedTarif) {
                // If no exact window, fallback to first valid active tariff for day type
                $matchedTarif = $tarifs->firstWhere('day_type', $targetDayType)
                    ?? $tarifs->firstWhere('day_type', DayType::All)
                    ?? $tarifs->first();
            }

            $hourlyRate = (float) $matchedTarif->price;
            $segmentCost = ($hourlyRate / 60) * $segmentMinutes;

            $subtotal += $segmentCost;
            $breakdown[] = [
                'start_time' => $current->format('H:i'),
                'end_time' => $next->format('H:i'),
                'minutes' => $segmentMinutes,
                'hourly_rate' => $hourlyRate,
                'segment_cost' => $segmentCost,
                'tarif_id' => $matchedTarif->id,
            ];

            $current = $next;
        }

        return [
            'subtotal' => round($subtotal, 2),
            'total' => round($subtotal, 2),
            'duration_minutes' => $durationMinutes,
            'breakdown' => $breakdown,
        ];
    }
}
