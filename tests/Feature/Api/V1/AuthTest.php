<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_penyewa_can_register_and_automatically_receives_penyewa_role(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Bambang Penyewa',
            'username' => 'bambang',
            'email' => 'bambang@example.com',
            'phone' => '081299998888',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin', // attempting privilege escalation
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Registrasi berhasil',
            ])
            ->assertJsonPath('data.user.username', 'bambang')
            ->assertJsonPath('data.user.roles.0', 'penyewa');

        $user = User::where('username', 'bambang')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('penyewa'));
        $this->assertFalse($user->hasRole('admin'));
    }

    public function test_user_can_login_with_email_or_username(): void
    {
        // Login with email
        $resEmail = $this->postJson('/api/v1/auth/login', [
            'login' => 'admin@sportify.test',
            'password' => 'password123',
        ]);
        $resEmail->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.user.username', 'admin');

        // Login with username
        $resUsername = $this->postJson('/api/v1/auth/login', [
            'login' => 'admin',
            'password' => 'password123',
        ]);
        $resUsername->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.user.email', 'admin@sportify.test');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        $penyewa->is_active = false;
        $penyewa->save();

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'penyewa1',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_authenticated_user_can_get_profile_and_logout(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        Sanctum::actingAs($penyewa);

        // GET /auth/me
        $meRes = $this->getJson('/api/v1/auth/me');
        $meRes->assertStatus(200)
            ->assertJsonPath('data.username', 'penyewa1');

        // POST /auth/logout
        $logoutRes = $this->postJson('/api/v1/auth/logout');
        $logoutRes->assertStatus(200)
            ->assertJson(['success' => true]);

        // Clear actingAs
        $this->app['auth']->forgetGuards();

        $meAfter = $this->getJson('/api/v1/auth/me');
        $meAfter->assertStatus(401);
    }

    public function test_only_admin_can_access_admin_user_management(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        Sanctum::actingAs($penyewa);

        // Penyewa forbidden
        $forbiddenRes = $this->getJson('/api/v1/admin/users');
        $forbiddenRes->assertStatus(403);

        $this->app['auth']->forgetGuards();

        // Admin allowed
        $admin = User::where('username', 'admin')->first();
        Sanctum::actingAs($admin);

        $allowedRes = $this->getJson('/api/v1/admin/users');
        $allowedRes->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_admin_can_create_staff_and_assign_fields(): void
    {
        $admin = User::where('username', 'admin')->first();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/admin/staff', [
            'name' => 'Petugas Baru',
            'username' => 'petugas_baru',
            'email' => 'baru@sportify.test',
            'phone' => '0812345566',
            'password' => 'password123',
            'assigned_field_ids' => [1],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.username', 'petugas_baru')
            ->assertJsonPath('data.roles.0', 'petugas');

        $staff = User::where('username', 'petugas_baru')->first();
        $this->assertNotNull($staff);
        $this->assertTrue($staff->hasRole('petugas'));
        $this->assertCount(1, $staff->assignedFields);
    }
}
