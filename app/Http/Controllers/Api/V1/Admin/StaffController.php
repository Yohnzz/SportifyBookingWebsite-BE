<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateStaffRequest;
use App\Http\Resources\UserResource;
use App\Models\StaffFieldAssignment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function store(CreateStaffRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $staff = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $user->assignRole('petugas');

            if (! empty($validated['assigned_field_ids'])) {
                foreach ($validated['assigned_field_ids'] as $fieldId) {
                    StaffFieldAssignment::create([
                        'user_id' => $user->id,
                        'lapangan_id' => $fieldId,
                        'assigned_at' => now(),
                        'assigned_by' => auth()->id(),
                    ]);
                }
            }

            AuditLogService::log(
                action: 'staff_created',
                entityType: 'User',
                entityId: $user->id,
                newValues: ['name' => $user->name, 'email' => $user->email, 'fields' => $validated['assigned_field_ids'] ?? []]
            );

            return $user;
        });

        return ApiResponse::success(
            new UserResource($staff->load(['roles', 'assignedFields'])),
            'Petugas berhasil ditambahkan',
            201
        );
    }

    public function updatePermissions(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $staff = User::role('petugas')->findOrFail($id);
        $staff->syncPermissions($request->input('permissions'));

        AuditLogService::log(
            action: 'staff_permissions_updated',
            entityType: 'User',
            entityId: $staff->id,
            newValues: ['permissions' => $request->input('permissions')]
        );

        return ApiResponse::success(
            new UserResource($staff->load(['roles', 'assignedFields'])),
            'Hak akses Petugas berhasil diperbarui'
        );
    }
}
