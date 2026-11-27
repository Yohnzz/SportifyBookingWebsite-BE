<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CompanySetting;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_populate_all_required_entities_and_relationships(): void
    {
        $this->seed();

        // 1. Company Setting
        $setting = CompanySetting::first();
        $this->assertNotNull($setting);
        $this->assertEquals('SPORTIFY INDONESIA', $setting->company_name);

        // 2. Users & Roles
        $admin = User::where('username', 'admin')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('admin'));

        $petugas1 = User::where('username', 'petugas1')->first();
        $this->assertNotNull($petugas1);
        $this->assertTrue($petugas1->hasRole('petugas'));
        $this->assertGreaterThanOrEqual(1, $petugas1->assignedFields()->count());

        $penyewa1 = User::where('username', 'penyewa1')->first();
        $this->assertNotNull($penyewa1);
        $this->assertTrue($penyewa1->hasRole('penyewa'));

        // 3. Sports Categories (7)
        $this->assertEquals(7, JenisLapangan::count());

        // 4. Fields, Facilities & Pricing
        $this->assertGreaterThanOrEqual(3, Lapangan::count());
        $field = Lapangan::first();
        $this->assertGreaterThanOrEqual(1, $field->facilities()->count());
        $this->assertGreaterThanOrEqual(1, $field->tarif()->count());
        $this->assertNotNull($field->primaryImage);

        // 5. Bookings, Payments, Tickets
        $booking = Booking::with(['user', 'lapangan', 'slots', 'payments', 'ticket'])->first();
        $this->assertNotNull($booking);
        $this->assertNotNull($booking->user);
        $this->assertNotNull($booking->lapangan);
        $this->assertGreaterThanOrEqual(1, $booking->slots->count());
        $this->assertGreaterThanOrEqual(1, $booking->payments->count());
        $this->assertInstanceOf(Ticket::class, $booking->ticket);
    }
}
