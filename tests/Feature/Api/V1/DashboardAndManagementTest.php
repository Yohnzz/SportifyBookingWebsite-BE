<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardAndManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_dashboard_and_management_endpoints(): void
    {
        $admin = User::where('username', 'admin')->first();
        Sanctum::actingAs($admin);

        // 1. Dashboard summary
        $sumRes = $this->getJson('/api/v1/admin/dashboard/summary');
        $sumRes->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    'total_fields',
                    'active_fields',
                    'total_penyewa',
                    'total_petugas',
                    'total_bookings',
                    'total_revenue',
                ],
            ]);

        // 2. Revenue chart
        $revRes = $this->getJson('/api/v1/admin/dashboard/revenue');
        $revRes->assertStatus(200)
            ->assertJsonStructure(['data' => ['year', 'monthly_revenue']]);

        // 3. Reports
        $repRev = $this->getJson('/api/v1/admin/reports/revenue');
        $repRev->assertStatus(200)
            ->assertJsonStructure(['data' => ['total_revenue', 'total_transactions']]);

        $repUsage = $this->getJson('/api/v1/admin/reports/field-usage');
        $repUsage->assertStatus(200);

        // 4. Audit logs
        $auditRes = $this->getJson('/api/v1/admin/audit-logs');
        $auditRes->assertStatus(200);

        // 5. Company settings
        $settingsRes = $this->getJson('/api/v1/admin/settings/company');
        $settingsRes->assertStatus(200)
            ->assertJsonPath('data.company_name', 'SPORTIFY INDONESIA');

        $updateSettings = $this->putJson('/api/v1/admin/settings/company', [
            'company_name' => 'SPORTIFY INDONESIA JAYA',
        ]);
        $updateSettings->assertStatus(200)
            ->assertJsonPath('data.company_name', 'SPORTIFY INDONESIA JAYA');
    }

    public function test_petugas_dashboard_endpoints(): void
    {
        $petugas1 = User::where('username', 'petugas1')->first();
        Sanctum::actingAs($petugas1);

        $summaryRes = $this->getJson('/api/v1/petugas/dashboard/summary');
        $summaryRes->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['assigned_fields_count', 'today_bookings_count', 'today_checkins_count'],
            ]);

        $todayRes = $this->getJson('/api/v1/petugas/dashboard/today-bookings');
        $todayRes->assertStatus(200);

        $schedRes = $this->getJson('/api/v1/petugas/dashboard/schedules');
        $schedRes->assertStatus(200);
    }

    public function test_penyewa_dashboard_endpoints(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        Sanctum::actingAs($penyewa);

        $summaryRes = $this->getJson('/api/v1/user/dashboard/summary');
        $summaryRes->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['active_bookings', 'pending_payment_bookings', 'completed_bookings'],
            ]);

        $activeRes = $this->getJson('/api/v1/user/dashboard/active-bookings');
        $activeRes->assertStatus(200);

        $recentRes = $this->getJson('/api/v1/user/dashboard/recent-bookings');
        $recentRes->assertStatus(200);

        $recFieldsRes = $this->getJson('/api/v1/user/dashboard/recommended-fields');
        $recFieldsRes->assertStatus(200);
    }

    public function test_role_dashboard_access_isolation(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        Sanctum::actingAs($penyewa);

        // Penyewa attempting to access admin dashboard -> 403
        $this->getJson('/api/v1/admin/dashboard/summary')->assertStatus(403);

        // Penyewa attempting to access petugas dashboard -> 403
        $this->getJson('/api/v1/petugas/dashboard/summary')->assertStatus(403);

        // Penyewa attempting to access audit logs -> 403
        $this->getJson('/api/v1/admin/audit-logs')->assertStatus(403);
    }
}
