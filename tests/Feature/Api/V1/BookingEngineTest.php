<?php

namespace Tests\Feature\Api\V1;

use App\Enums\BookingStatus;
use App\Models\BlockedSchedule;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_can_check_field_availability_and_calendar(): void
    {
        $field = Lapangan::first();
        $date = Carbon::now()->addDays(5)->toDateString();

        $res = $this->getJson("/api/v1/fields/{$field->id}/availability?date={$date}");
        $res->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    '*' => ['date', 'start_time', 'end_time', 'status', 'price'],
                ],
            ]);

        $calRes = $this->getJson("/api/v1/fields/{$field->id}/calendar?year=2026&month=12");
        $calRes->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_penyewa_can_create_booking_with_temporary_hold_and_accurate_backend_pricing(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        Sanctum::actingAs($penyewa);

        $field = Lapangan::where('slug', 'mini-soccer-arena-1')->first();
        $bookingDate = Carbon::now()->addDays(7)->toDateString();

        $response = $this->postJson('/api/v1/bookings', [
            'field_id' => $field->id,
            'booking_date' => $bookingDate,
            'start_time' => '10:00',
            'duration' => 120, // 2 hours
            'notes' => 'Latihan bersama',
            'total_amount' => 1000, // Frontend trying to send arbitrary price - backend must ignore/calculate
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.status', 'pending_payment')
            ->assertJsonPath('data.duration', 120)
            ->assertJsonPath('data.slots.0.status', 'held');

        // Verify total amount is calculated by PricingService, not frontend value
        $this->assertNotEquals(1000, $response->json('data.total_amount'));
        $this->assertGreaterThan(0, $response->json('data.total_amount'));
    }

    public function test_double_booking_is_strictly_prevented(): void
    {
        $penyewa1 = User::where('username', 'penyewa1')->first();
        $penyewa2 = User::where('username', 'penyewa2')->first();

        $field = Lapangan::where('slug', 'mini-soccer-arena-1')->first();
        $bookingDate = Carbon::now()->addDays(10)->toDateString();

        // 1st Booking
        Sanctum::actingAs($penyewa1);
        $res1 = $this->postJson('/api/v1/bookings', [
            'field_id' => $field->id,
            'booking_date' => $bookingDate,
            'start_time' => '14:00',
            'duration' => 60,
        ]);
        $res1->assertStatus(201);

        // 2nd Booking on overlapping slot by another user
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($penyewa2);

        $res2 = $this->postJson('/api/v1/bookings', [
            'field_id' => $field->id,
            'booking_date' => $bookingDate,
            'start_time' => '14:00',
            'duration' => 60,
        ]);

        $res2->assertStatus(409)
            ->assertJson(['success' => false]);
    }

    public function test_cannot_book_blocked_schedule(): void
    {
        $admin = User::where('username', 'admin')->first();
        $penyewa = User::where('username', 'penyewa1')->first();
        $field = Lapangan::first();

        $blockDate = Carbon::now()->addDays(12)->toDateString();

        // Block schedule
        BlockedSchedule::create([
            'lapangan_id' => $field->id,
            'created_by' => $admin->id,
            'block_date' => $blockDate,
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'reason' => 'Perawatan Rumput',
            'status' => 'active',
        ]);

        Sanctum::actingAs($penyewa);
        $response = $this->postJson('/api/v1/bookings', [
            'field_id' => $field->id,
            'booking_date' => $blockDate,
            'start_time' => '10:00',
            'duration' => 60,
        ]);

        $response->assertStatus(409)
            ->assertJson(['success' => false]);
    }

    public function test_expired_booking_scheduler_releases_held_slot(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        Sanctum::actingAs($penyewa);

        $field = Lapangan::first();
        $bookingDate = Carbon::now()->addDays(15)->toDateString();

        $res = $this->postJson('/api/v1/bookings', [
            'field_id' => $field->id,
            'booking_date' => $bookingDate,
            'start_time' => '15:00',
            'duration' => 60,
        ]);
        $res->assertStatus(201);

        $bookingId = $res->json('data.id');
        $booking = Booking::find($bookingId);

        // Fast forward payment deadline into past
        $booking->payment_deadline = Carbon::now()->subMinutes(5);
        $booking->save();

        // Run artisan command
        $this->artisan('sportify:release-expired-bookings')->assertSuccessful();

        $booking->refresh();
        $this->assertEquals(BookingStatus::Expired, $booking->status);
        $this->assertCount(0, $booking->slots);

        // Now another user can book this slot!
        $penyewa2 = User::where('username', 'penyewa2')->first();
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($penyewa2);

        $resSecond = $this->postJson('/api/v1/bookings', [
            'field_id' => $field->id,
            'booking_date' => $bookingDate,
            'start_time' => '15:00',
            'duration' => 60,
        ]);
        $resSecond->assertStatus(201);
    }
}
