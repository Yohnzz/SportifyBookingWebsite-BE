<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        $perPage = min((int) $request->input('per_page', 15), 100);

        return ApiResponse::paginated(
            $query->latest()->paginate($perPage)->through(fn ($u) => new UserResource($u)),
            'Daftar pengguna berhasil diambil'
        );
    }

    /**
     * Tambah pengguna baru (petugas atau penyewa) dari halaman admin.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(['petugas', 'penyewa'])],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'max:30'],
            'username' => ['nullable', 'string', 'max:255', 'unique:users,username'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $username = $data['username'] ?? null;
        if (! $username) {
            $base = Str::slug($data['nama'], '');
            $username = $base !== '' ? $base : $data['role'];
            $suffix = 1;
            while (User::where('username', $username)->exists()) {
                $username = $base.$suffix;
                $suffix += 1;
            }
        }

        $user = User::create([
            'nama' => $data['nama'],
            'username' => $username,
            'email' => $data['email'],
            'no_hp' => $data['no_hp'],
            'password' => $data['password'] ?? Str::random(12),
            'role' => $data['role'],
            'is_active' => true,
        ]);

        return ApiResponse::success(new UserResource($user), 'Pengguna berhasil ditambahkan', 201);
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::success(new UserResource(User::findOrFail($id)), 'Detail pengguna berhasil diambil');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $data = $request->validate([
            'nama' => ['sometimes', 'string', 'max:255'],
            'role' => ['sometimes', 'in:penyewa,petugas,admin'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $user->update($data);

        return ApiResponse::success(new UserResource($user), 'Pengguna berhasil diperbarui');
    }
}
