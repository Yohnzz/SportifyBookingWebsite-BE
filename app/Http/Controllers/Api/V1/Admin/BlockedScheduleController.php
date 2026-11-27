<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateBlockedScheduleRequest;
use App\Http\Requests\UpdateBlockedScheduleRequest;
use App\Http\Resources\BlockedScheduleResource;
use App\Models\BlockedSchedule;
use App\Models\Booking;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BlockedScheduleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = BlockedSchedule::with(['lapangan', 'creator']);

        if ($request->filled('lapangan_id')) {
            $query->where('lapangan_id', $request->input('lapangan_id'));
        }

        if ($request->filled('date')) {
            $query->where('block_date', $request->input('date'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $schedules = $query->latest('block_date')->get();

        return ApiResponse::success(
            BlockedScheduleResource::collection($schedules),
            'Daftar jadwal terblokir berhasil diambil'
        );
    }

    public function store(CreateBlockedScheduleRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Check if there are active bookings overlapping
        $hasActiveBookings = Booking::where('lapangan_id', $data['lapangan_id'])
            ->where('booking_date', $data['block_date'])
            ->whereIn('status', ['paid', 'confirmed'])
            ->where(function ($q) use ($data) {
                $q->where('start_time', '<', $data['end_time'])
                    ->where('end_time', '>', $data['start_time']);
            })
            ->exists();

        if ($hasActiveBookings) {
            return ApiResponse::error('Terdapat booking yang sudah dibayar pada rentang waktu ini. Jadwal tidak dapat diblokir.', 409);
        }

        $data['created_by'] = auth()->id();
        $blocked = BlockedSchedule::create($data);

        AuditLogService::log(
            action: 'schedule_blocked',
            entityType: 'BlockedSchedule',
            entityId: $blocked->id,
            newValues: $blocked->toArray()
        );

        return ApiResponse::success(
            new BlockedScheduleResource($blocked->load(['lapangan', 'creator'])),
            'Jadwal berhasil diblokir',
            201
        );
    }

    public function update(UpdateBlockedScheduleRequest $request, int $id): JsonResponse
    {
        $blocked = BlockedSchedule::findOrFail($id);
        $old = $blocked->toArray();
        $blocked->update($request->validated());

        AuditLogService::log(
            action: 'blocked_schedule_updated',
            entityType: 'BlockedSchedule',
            entityId: $blocked->id,
            oldValues: $old,
            newValues: $blocked->toArray()
        );

        return ApiResponse::success(
            new BlockedScheduleResource($blocked->load(['lapangan', 'creator'])),
            'Jadwal terblokir berhasil diperbarui'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $blocked = BlockedSchedule::findOrFail($id);
        $blocked->delete();

        AuditLogService::log(
            action: 'blocked_schedule_deleted',
            entityType: 'BlockedSchedule',
            entityId: $id
        );

        return ApiResponse::success(null, 'Blokir jadwal berhasil dihapus');
    }
}
