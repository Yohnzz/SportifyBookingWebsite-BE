<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use App\Services\ScheduleService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __construct(protected ScheduleService $scheduleService) {}

    public function availability(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'date' => ['nullable', 'date'],
            'duration' => ['nullable', 'integer', 'min:30', 'max:360'],
        ]);

        $field = Lapangan::findOrFail($id);
        $date = $request->input('date', now()->toDateString());
        $duration = (int) $request->input('duration', 60);

        $slots = $this->scheduleService->getAvailability($field, $date, $duration);

        return ApiResponse::success(
            $slots,
            'Jadwal ketersediaan lapangan berhasil diambil'
        );
    }

    public function calendar(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'year' => ['nullable', 'integer', 'min:2025', 'max:2030'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $field = Lapangan::findOrFail($id);
        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        $calendar = $this->scheduleService->getMonthlyCalendar($field, $year, $month);

        return ApiResponse::success(
            $calendar,
            'Kalender ketersediaan bulanan berhasil diambil'
        );
    }
}
