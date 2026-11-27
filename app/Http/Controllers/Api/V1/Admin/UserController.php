<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::with(['roles', 'assignedFields']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->role($request->input('role'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = min((int) $request->input('per_page', 15), 100);
        $paginator = $query->latest()->paginate($perPage);

        return ApiResponse::paginated(
            $paginator->through(fn ($user) => new UserResource($user)),
            'Daftar pengguna berhasil diambil'
        );
    }

    public function show(int $id): JsonResponse
    {
        $user = User::with(['roles', 'assignedFields'])->findOrFail($id);

        return ApiResponse::success(
            new UserResource($user),
            'Detail pengguna berhasil diambil'
        );
    }

    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        // Protect primary admin from demotion or deactivation
        if ($user->hasRole('admin') && $user->id === 1 && $request->has('is_active') && ! $request->boolean('is_active')) {
            return ApiResponse::error('Akun Admin utama tidak dapat dinonaktifkan.', 403);
        }

        $old = $user->only(['name', 'username', 'email', 'phone', 'is_active']);
        $user->update($request->validated());

        AuditLogService::log(
            action: 'admin_updated_user',
            entityType: 'User',
            entityId: $user->id,
            oldValues: $old,
            newValues: $user->only(['name', 'username', 'email', 'phone', 'is_active'])
        );

        return ApiResponse::success(
            new UserResource($user->load(['roles', 'assignedFields'])),
            'Data pengguna berhasil diperbarui'
        );
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $user = User::findOrFail($id);

        if ($user->hasRole('admin') && $user->id === 1 && ! $request->boolean('is_active')) {
            return ApiResponse::error('Akun Admin utama tidak dapat dinonaktifkan.', 403);
        }

        $user->is_active = $request->boolean('is_active');
        $user->save();

        AuditLogService::log(
            action: 'admin_toggled_user_status',
            entityType: 'User',
            entityId: $user->id,
            newValues: ['is_active' => $user->is_active]
        );

        return ApiResponse::success(
            new UserResource($user),
            'Status pengguna berhasil diperbarui'
        );
    }
}
