<?php

namespace Tests\Feature\Api\V1;

use App\Models\Booking;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PraktikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_seed_berisi_akun_dan_data_dummy_sesuai_soal(): void
    {
        $this->assertEquals(5, User::count());
        $this->assertEquals(7, JenisLapangan::count());
        $this->assertGreaterThanOrEqual(3, Lapangan::count());
        $this->assertEquals('admin', User::where('username', 'admin')->first()->role);
    }

    public function test_register_login_dan_logout_berfungsi(): void
    {
        $register = $this->postJson('/api/v1/auth/register', [
            'nama' => 'Penyewa Baru',
            'username' => 'penyewabaru',
            'email' => 'baru@sportify.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $register->assertCreated()->assertJsonPath('data.user.role', 'penyewa');

        $login = $this->postJson('/api/v1/auth/login', [
            'username' => 'penyewa1',
            'password' => 'password123',
        ]);
        $login->assertOk()->assertJsonStructure(['data' => ['user', 'token']]);

        Sanctum::actingAs(User::where('username', 'penyewa1')->first());
        $this->postJson('/api/v1/auth/logout')->assertOk();
    }

    public function test_halaman_jadwal_menampilkan_slot_kosong_dan_terisi(): void
    {
        $field = Lapangan::first();
        $tanggal = Carbon::now()->addDays(5)->toDateString();

        $response = $this->getJson("/api/v1/lapangan/{$field->id}/availability?tanggal={$tanggal}");
        $response->assertOk()
            ->assertJsonStructure(['data' => ['*' => ['jam_mulai', 'jam_selesai', 'status']]]);

        $this->assertContains($response->json('data.0.status'), ['kosong', 'terisi']);
    }

    public function test_penyewa_buat_booking_dan_harga_dihitung_server(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        Sanctum::actingAs($penyewa);

        $field = Lapangan::first();
        $response = $this->postJson('/api/v1/bookings', [
            'lapangan_id' => $field->id,
            'tanggal' => Carbon::now()->addDays(7)->toDateString(),
            'jam_mulai' => '10:00',
            'durasi_jam' => 2,
            'total_biaya' => 1000,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'menunggu_persetujuan')
            ->assertJsonPath('data.metode_pembayaran', 'cash')
            ->assertJsonPath('data.durasi_jam', 2);

        $this->assertGreaterThan(1000, $response->json('data.total_biaya'));
        $this->assertDatabaseHas('audit_log', ['aksi' => 'booking']);
    }

    public function test_double_booking_ditolak(): void
    {
        $penyewa1 = User::where('username', 'penyewa1')->first();
        $penyewa2 = User::where('username', 'penyewa2')->first();
        $field = Lapangan::first();
        $tanggal = Carbon::now()->addDays(10)->toDateString();

        Sanctum::actingAs($penyewa1);
        $this->postJson('/api/v1/bookings', [
            'lapangan_id' => $field->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '14:00',
            'durasi_jam' => 1,
        ])->assertCreated();

        $this->assertSame(1, DB::table('booking')
            ->where('lapangan_id', $field->id)
            ->whereDate('tanggal', $tanggal)
            ->where('user_id', $penyewa1->id)
            ->count());

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($penyewa2);
        $this->postJson('/api/v1/bookings', [
            'lapangan_id' => $field->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '14:00',
            'durasi_jam' => 1,
        ])->assertStatus(409);
    }

    public function test_penyewa_hanya_bisa_batalkan_booking_menunggu_pembayaran(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        Sanctum::actingAs($penyewa);
        $field = Lapangan::first();

        $booking = Booking::create([
            'kode_booking' => 'SP-BATAL-01',
            'user_id' => $penyewa->id,
            'lapangan_id' => $field->id,
            'tanggal' => Carbon::now()->addDays(11)->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:00:00',
            'durasi_jam' => 1,
            'total_biaya' => 100000,
            'status' => 'menunggu_persetujuan',
            'metode_pembayaran' => 'cash',
        ]);

        $this->postJson("/api/v1/bookings/{$booking->id}/cancel", ['alasan' => 'Berubah pikiran'])
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan');

        $booking->update(['status' => 'dibayar']);
        $this->postJson("/api/v1/bookings/{$booking->id}/cancel", ['alasan' => 'Sudah bayar'])->assertStatus(422);
    }

    public function test_petugas_konfirmasi_bayar_batalkan_dan_tandai_selesai(): void
    {
        $petugas = User::where('username', 'petugas1')->first();
        $penyewa = User::where('username', 'penyewa1')->first();
        $field = Lapangan::first();

        $booking = Booking::create([
            'kode_booking' => 'SP-PETUGAS-01',
            'user_id' => $penyewa->id,
            'lapangan_id' => $field->id,
            'tanggal' => Carbon::now()->addDays(12)->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_jam' => 1,
            'total_biaya' => 100000,
            'status' => 'menunggu_persetujuan',
            'metode_pembayaran' => 'cash',
        ]);

        Sanctum::actingAs($petugas);
        $this->postJson("/api/v1/petugas/bookings/{$booking->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'dibayar')
            ->assertJsonPath('data.punya_tiket', true);
        $this->assertNotNull($booking->fresh()->kode_tiket);
        $this->postJson("/api/v1/petugas/bookings/{$booking->id}/complete")->assertOk()->assertJsonPath('data.status', 'selesai');

        $pending = Booking::create([
            'kode_booking' => 'SP-PETUGAS-02',
            'user_id' => $penyewa->id,
            'lapangan_id' => $field->id,
            'tanggal' => Carbon::now()->addDays(13)->toDateString(),
            'jam_mulai' => '12:00:00',
            'jam_selesai' => '13:00:00',
            'durasi_jam' => 1,
            'total_biaya' => 100000,
            'status' => 'menunggu_persetujuan',
            'metode_pembayaran' => 'cash',
        ]);

        $this->postJson("/api/v1/petugas/bookings/{$pending->id}/cancel", ['alasan' => 'Lapangan ditutup'])
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan');
    }

    public function test_admin_crud_lapangan_tarif_user_dan_laporan(): void
    {
        $admin = User::where('username', 'admin')->first();
        Sanctum::actingAs($admin);

        $jenis = JenisLapangan::first();
        $field = $this->postJson('/api/v1/admin/lapangan', [
            'nama' => 'Lapangan Uji',
            'jenis_id' => $jenis->id,
            'jam_buka' => '08:00',
            'jam_tutup' => '22:00',
            'hari_operasional' => ['senin', 'rabu', 'jumat'],
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/v1/admin/lapangan/{$field}/tarif", [
            'hari' => ['senin', 'rabu'],
            'harga_per_jam' => 200000,
        ])->assertCreated();

        $this->getJson('/api/v1/admin/users')->assertOk();
        $this->getJson('/api/v1/admin/laporan/pendapatan')->assertOk()
            ->assertJsonStructure(['data' => ['total_pendapatan', 'total_transaksi', 'per_lapangan']]);
        $this->getJson('/api/v1/admin/laporan/pendapatan/export')->assertOk();
        $this->getJson('/api/v1/admin/audit-log')->assertOk();
        $this->assertDatabaseHas('audit_log', ['aksi' => 'ekspor']);
    }

    /**
     * Filter status dikombinasikan dengan search/sort pada query yang di-join
     * (lapangan, users) tidak boleh memicu error kolom ambigu.
     */
    public function test_filter_status_dengan_search_dan_sort_tidak_ambigu(): void
    {
        $admin = User::where('username', 'admin')->first();
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/bookings?status=dibayar&search=Mini&search_by=lapangan&sort=total_biaya&direction=asc')
            ->assertOk();

        $this->getJson('/api/v1/admin/audit-log?aksi=login&search=penyewa&search_by=user&sort=waktu&direction=desc')
            ->assertOk();

        $petugas = User::where('username', 'petugas1')->first();
        Sanctum::actingAs($petugas);

        $this->getJson('/api/v1/petugas/bookings?status=menunggu_persetujuan&search=penyewa&search_by=penyewa&sort=tanggal&direction=desc')
            ->assertOk();

        $penyewa = User::where('username', 'penyewa1')->first();
        Sanctum::actingAs($penyewa);

        $this->getJson('/api/v1/bookings?status=dibayar&search=SP&search_by=kode&sort=tanggal&direction=desc')
            ->assertOk();
    }

    public function test_isolasi_role(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        Sanctum::actingAs($penyewa);

        $this->getJson('/api/v1/admin/users')->assertForbidden();
        $this->getJson('/api/v1/petugas/bookings')->assertForbidden();
    }

    public function test_alur_penuh_pratinjau_harga_booking_cash_persetujuan_dan_tiket(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        $petugas = User::where('username', 'petugas1')->first();
        $field = Lapangan::first();
        $tanggal = Carbon::now()->addDays(14)->toDateString();

        // Langkah 2: pratinjau harga nyata (bukan "belum tersedia").
        Sanctum::actingAs($penyewa);
        $preview = $this->postJson("/api/v1/lapangan/{$field->id}/price", [
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'durasi_jam' => 2,
        ])->assertOk()
            ->assertJsonPath('data.metode_pembayaran.0', 'cash');
        $this->assertGreaterThan(0, $preview->json('data.total'));

        // Slot availability menyertakan harga per jam.
        $this->getJson("/api/v1/lapangan/{$field->id}/availability?tanggal={$tanggal}")
            ->assertOk()
            ->assertJsonPath('data.0.harga_per_jam', $preview->json('data.harga_per_jam'));

        // Booking dibuat: cash, menunggu persetujuan, tanpa tiket.
        $booking = $this->postJson('/api/v1/bookings', [
            'lapangan_id' => $field->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'durasi_jam' => 2,
        ])->assertCreated()->json('data');
        $this->assertEquals('menunggu_persetujuan', $booking['status']);
        $this->assertEquals('cash', $booking['metode_pembayaran']);
        $this->assertFalse($booking['punya_tiket']);

        // Penyewa tidak bisa menyetujui sendiri.
        $this->postJson("/api/v1/petugas/bookings/{$booking['id']}/approve")->assertStatus(403);

        // Petugas menyetujui -> tiket terbit.
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($petugas);
        $approved = $this->postJson("/api/v1/petugas/bookings/{$booking['id']}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'dibayar')
            ->assertJsonPath('data.punya_tiket', true)
            ->json('data');
        $this->assertNotEmpty($approved['kode_tiket']);
    }

    public function test_halaman_wizard_pemesanan_ditampilkan(): void
    {
        $this->get(route('booking.wizard'))->assertOk()->assertSee('Pemesanan Lapangan');
    }

    public function test_petugas_semua_lihat_seluruh_lapangan_tanpa_penugasan(): void
    {
        $petugas = User::where('username', 'petugas1')->first();
        $penyewa = User::where('username', 'penyewa1')->first();
        $fields = Lapangan::all();
        $tanggal = Carbon::now()->addDays(20)->toDateString();

        foreach ($fields as $field) {
            Booking::create([
                'kode_booking' => 'SP-PETUGAS-ALL-'.$field->id,
                'user_id' => $penyewa->id,
                'lapangan_id' => $field->id,
                'tanggal' => $tanggal,
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '10:00:00',
                'durasi_jam' => 1,
                'total_biaya' => 100000,
                'status' => 'menunggu_persetujuan',
                'metode_pembayaran' => 'cash',
            ]);
        }

        Sanctum::actingAs($petugas);
        $this->getJson('/api/v1/petugas/bookings?per_page=50')
            ->assertOk()
            ->assertJsonCount(Booking::count(), 'data');
    }
}
