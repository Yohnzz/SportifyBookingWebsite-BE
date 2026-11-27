<?php

namespace Tests\Feature\Api\V1;

use App\Enums\DayType;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\User;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FieldManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_can_browse_fields_and_view_by_slug(): void
    {
        $response = $this->getJson('/api/v1/fields');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'slug',
                        'location',
                        'category',
                        'facilities',
                    ],
                ],
                'meta' => ['current_page', 'total'],
            ]);

        $field = Lapangan::first();
        $slugResponse = $this->getJson("/api/v1/fields/{$field->slug}");
        $slugResponse->assertStatus(200)
            ->assertJsonPath('data.name', $field->name);
    }

    public function test_pricing_service_calculates_rates_correctly(): void
    {
        $field = Lapangan::where('slug', 'mini-soccer-arena-1')->first();
        $pricingService = new PricingService;

        // Calculate for weekday afternoon 14:00 - 16:00 (2 hours)
        // Base price is 350,000 / hour => 700,000
        $result = $pricingService->calculate($field, '2026-12-01', '14:00:00', '16:00:00'); // Tuesday
        $this->assertEquals(700000, $result['total']);
        $this->assertEquals(120, $result['duration_minutes']);
        $this->assertCount(2, $result['breakdown']);
    }

    public function test_admin_can_create_field_and_tarif(): void
    {
        $admin = User::where('username', 'admin')->first();
        Sanctum::actingAs($admin);

        $category = JenisLapangan::first();

        // Create Field
        $fieldRes = $this->postJson('/api/v1/admin/fields', [
            'jenis_lapangan_id' => $category->id,
            'name' => 'Lapangan Baru Senayan',
            'location' => 'Jakarta Pusat',
            'opening_time' => '07:00',
            'closing_time' => '23:00',
            'minimum_booking_duration' => 60,
            'maximum_booking_duration' => 180,
            'facilities' => ['Loker', 'Shower'],
        ]);

        $fieldRes->assertStatus(201)
            ->assertJsonPath('data.name', 'Lapangan Baru Senayan');

        $fieldId = $fieldRes->json('data.id');

        // Add Tarif
        $tarifRes = $this->postJson("/api/v1/admin/fields/{$fieldId}/pricing", [
            'day_type' => DayType::All->value,
            'start_time' => '07:00',
            'end_time' => '23:00',
            'price' => 250000,
        ]);

        $tarifRes->assertStatus(201)
            ->assertJsonPath('data.price', 250000);
    }

    public function test_petugas_can_only_access_assigned_fields(): void
    {
        $petugas1 = User::where('username', 'petugas1')->first();
        Sanctum::actingAs($petugas1);

        $assignedFields = $petugas1->assignedFields()->get();
        $this->assertNotEmpty($assignedFields);
        $assignedFieldId = $assignedFields->first()->id;

        // Accessible
        $okRes = $this->getJson("/api/v1/petugas/fields/{$assignedFieldId}");
        $okRes->assertStatus(200);

        // Find a field not assigned to petugas1
        $unassignedField = Lapangan::whereNotIn('id', $assignedFields->pluck('id'))->first();
        if ($unassignedField) {
            $forbiddenRes = $this->getJson("/api/v1/petugas/fields/{$unassignedField->id}");
            $forbiddenRes->assertStatus(403);
        }
    }
}
