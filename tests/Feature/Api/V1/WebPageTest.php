<?php

namespace Tests\Feature\Api\V1;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_halaman_jadwal_mingguan_ditampilkan(): void
    {
        $field = Lapangan::first();

        $response = $this->get('/?lapangan_id='.$field->id);

        $response->assertOk()
            ->assertSee($field->nama)
            ->assertSee('Jadwal Mingguan');
    }

    public function test_halaman_jadwal_menampilkan_gambar_lapangan(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertSee('<img', false);
    }

    public function test_bukti_booking_dapat_diakses_pemilik_dan_dicetak(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        $field = Lapangan::first();

        $booking = Booking::create([
            'kode_booking' => 'SP-WEB-001',
            'user_id' => $penyewa->id,
            'lapangan_id' => $field->id,
            'tanggal' => Carbon::now()->addDays(4)->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_jam' => 1,
            'total_biaya' => 350000,
            'status' => 'dibayar',
            'batas_pembayaran' => null,
        ]);

        $this->actingAs($penyewa)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('SP-WEB-001')
            ->assertSee($field->nama);

        $this->actingAs($penyewa)
            ->get(route('bookings.pdf', $booking))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_bukti_booking_ditolak_bila_bukan_pemilik(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        $lain = User::where('username', 'penyewa2')->first();
        $field = Lapangan::first();

        $booking = Booking::create([
            'kode_booking' => 'SP-WEB-002',
            'user_id' => $penyewa->id,
            'lapangan_id' => $field->id,
            'tanggal' => Carbon::now()->addDays(4)->toDateString(),
            'jam_mulai' => '12:00:00',
            'jam_selesai' => '13:00:00',
            'durasi_jam' => 1,
            'total_biaya' => 350000,
            'status' => 'dibayar',
            'batas_pembayaran' => null,
        ]);

        $this->actingAs($lain)
            ->get(route('bookings.show', $booking))
            ->assertForbidden();
    }

    public function test_bukti_booking_butuh_login(): void
    {
        $this->get(route('bookings.show', 1))->assertRedirect('/login');
    }
}
