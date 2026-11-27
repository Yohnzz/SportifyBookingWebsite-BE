<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignStaffFieldsRequest;
use App\Http\Resources\LapanganResource;
use App\Http\Resources\UserResource;
use App\Models\StaffFieldAssignment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class StaffAssignmentController extends Controller
{
    public function index(): JsonResponse
    {
        $staff = User::role('petugas')->with('assignedFields')->latest()->get();

        return ApiResponse::success(
            UserResource::collection($staff),
            'Daftar petugas dan penugasan lapangan berhasil diambil'
        );
    }

    public function staffFields(int $id): JsonResponse
    {
        $staff = User::role('petugas')->findOrFail($id);
        $fields = $staff->assignedFields()->with(['jenisLapangan', 'primaryImage'])->get();

        return ApiResponse::success(
            LapanganResource::collection($fields),
            'Daftar lapangan yang ditugaskan kepada petugas berhasil diambil'
        );
    }

    public function assign(AssignStaffFieldsRequest $request, int $id): JsonResponse
    {
        $staff = User::role('petugas')->findOrFail($id);

        foreach ($request->input('field_ids') as $fieldId) {
            StaffFieldAssignment::firstOrCreate(
                ['user_id' => $staff->id, 'lapangan_id' => $fieldId],
                ['assigned_at' => now(), 'assigned_by' => auth()->id()]
            );
        }

        AuditLogService::log(
            action: 'staff_fields_assigned',
            entityType: 'StaffFieldAssignment',
            entityId: $staff->id,
            newValues: ['field_ids' => $request->input('field_ids')]
        );

        return ApiResponse::success(
            new UserResource($staff->load('assignedFields')),
            'Penugasan lapangan untuk petugas berhasil diperbarui'
        );
    }

    public function unassign(int $id, int $fieldId): JsonResponse
    {
        $staff = User::role('petugas')->findOrFail($id);
        StaffFieldAssignment::where('user_id', $staff->id)->where('lapangan_id', $fieldId)->delete();

        AuditLogService::log(
            action: 'staff_fields_unassigned',
            entityType: 'StaffFieldAssignment',
            entityId: $staff->id,
            oldValues: ['field_id' => $fieldId]
        );

        return ApiResponse::success(null, 'Penugasan lapangan berhasil dicabut');
    }
}
