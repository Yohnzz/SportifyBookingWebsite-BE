<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Register a new public Penyewa account.
     */
    public function register(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);

        // Always assign 'penyewa' role automatically
        $user->assignRole('penyewa');

        AuditLogService::log(
            action: 'user_registered',
            entityType: 'User',
            entityId: $user->id,
            newValues: ['name' => $user->name, 'username' => $user->username, 'email' => $user->email],
            user: $user
        );

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Authenticate a user by username or email.
     */
    public function login(string $login, string $password): array
    {
        $user = User::where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'username' => ['Kredensial yang diberikan tidak cocok dengan data kami.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'username' => ['Akun Anda sedang dinonaktifkan. Silakan hubungi pengelola.'],
            ]);
        }

        AuditLogService::log(
            action: 'user_login',
            entityType: 'User',
            entityId: $user->id,
            user: $user
        );

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Logout and revoke current token.
     */
    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();

        AuditLogService::log(
            action: 'user_logout',
            entityType: 'User',
            entityId: $user->id,
            user: $user
        );
    }

    /**
     * Update user profile.
     */
    public function updateProfile(User $user, array $data): User
    {
        $old = $user->only(['name', 'username', 'email', 'phone']);

        $user->update(array_filter([
            'name' => $data['name'] ?? null,
            'username' => $data['username'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
        ], fn ($val) => ! is_null($val)));

        AuditLogService::log(
            action: 'profile_updated',
            entityType: 'User',
            entityId: $user->id,
            oldValues: $old,
            newValues: $user->only(['name', 'username', 'email', 'phone']),
            user: $user
        );

        return $user;
    }

    /**
     * Change user password.
     */
    public function changePassword(User $user, string $newPassword): void
    {
        $user->update([
            'password' => Hash::make($newPassword),
        ]);

        AuditLogService::log(
            action: 'password_changed',
            entityType: 'User',
            entityId: $user->id,
            user: $user
        );
    }
}
