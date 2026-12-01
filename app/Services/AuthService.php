<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function register(array $data): array
    {
        $user = User::create([
            'nama' => $data['nama'] ?? $data['name'],
            'username' => $data['username'],
            'email' => $data['email'] ?? null,
            'no_hp' => $data['no_hp'] ?? $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 'penyewa',
            'is_active' => true,
        ]);

        AuditLogService::log('login', null, $user->id);

        return ['user' => $user, 'token' => $user->createToken('auth_token')->plainTextToken];
    }

    public function login(string $login, string $password): array
    {
        $user = User::where('username', $login)->orWhere('email', $login)->first();

        // Email / username tidak ditemukan
        if (! $user) {
            throw ValidationException::withMessages([
                'username' => ['Email atau username tidak terdaftar.'],
            ]);
        }

        // Password salah
        if (! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['Password yang Anda masukkan salah.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'username' => ['Akun Anda sedang dinonaktifkan. Silakan hubungi pengelola.'],
            ]);
        }

        AuditLogService::log('login', null, $user->id);

        return ['user' => $user, 'token' => $user->createToken('auth_token')->plainTextToken];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
        AuditLogService::log('logout', null, $user->id);
    }
}
