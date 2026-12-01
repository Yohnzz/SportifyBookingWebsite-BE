<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class BookingService
{
    public function createBooking(User $user, array $data): Booking
    {
        return $this->createBookingRecord($user, $data, $user);
    }

    /**
     * @param  User  $pemesan  pemilik booking (tercatat pada user_id)
     * @param  User  $pelaku  pengguna yang menjalankan aksi (untuk audit log)
     */
    private function createBookingRecord(User $pemesan, array $data, User $pelaku): Booking
    {
        $lapangan = Lapangan::findOrFail($data['lapangan_id'] ?? $data['field_id']);
        $tanggal = Carbon::parse($data['tanggal'] ?? $data['booking_date'])->toDateString();
        $jamMulai = Carbon::parse("{$tanggal} ".($data['jam_mulai'] ?? $data['start_time']))->format('H:i:s');
        $durasiJam = (int) ($data['durasi_jam'] ?? $data['duration']);
        $jamSelesai = Carbon::parse("{$tanggal} {$jamMulai}")->addHours($durasiJam)->format('H:i:s');

        if (Carbon::parse("{$tanggal} {$jamMulai}")->isPast()) {
            throw new InvalidArgumentException('Waktu pemesanan tidak boleh di masa lalu.');
        }

        if ($jamMulai < $lapangan->jam_buka || $jamSelesai > $lapangan->jam_tutup) {
            throw new InvalidArgumentException('Pemesanan harus dalam jam operasional lapangan.');
        }

        $harga = $this->pricing->calculate($lapangan, $tanggal, $jamMulai, $jamSelesai);

        return DB::transaction(function () use ($pemesan, $pelaku, $lapangan, $tanggal, $jamMulai, $jamSelesai, $durasiJam, $harga) {
            $this->assertSlotAvailable($lapangan->id, $tanggal, $jamMulai, $jamSelesai);

            $booking = Booking::create([
                'kode_booking' => 'SP-'.Carbon::now()->format('ymd').'-'.strtoupper(Str::random(4)),
                'user_id' => $pemesan->id,
                'lapangan_id' => $lapangan->id,
                'tanggal' => $tanggal,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'durasi_jam' => $durasiJam,
                'total_biaya' => $harga['total'],
                // Pembayaran hanya tunai: booking menunggu persetujuan petugas,
                // bukan menunggu transfer/QRIS. Tidak ada batas pembayaran.
                'status' => 'menunggu_persetujuan',
                'metode_pembayaran' => 'cash',
                'batas_pembayaran' => null,
            ]);

            AuditLogService::log('booking', $booking->id, $pelaku->id);

            return $booking;
        });
    }

    /**
     * Petugas membuat booking atas nama penyewa.
     */
    public function createBookingForPenyewa(User $staff, User $penyewa, array $data): Booking
    {
        if ($penyewa->role !== 'penyewa') {
            throw new InvalidArgumentException('Booking hanya dapat dibuat atas nama pengguna dengan role penyewa.');
        }

        return $this->createBookingRecord($penyewa, $data, $staff);
    }

    /**
     * Petugas menyetujui pembayaran tunai. Setelah disetujui, tiket diterbitkan.
     */
    public function approvePayment(Booking $booking, User $staff): Booking
    {
        if ($booking->status !== 'menunggu_persetujuan') {
            throw new InvalidArgumentException('Hanya booking yang menunggu persetujuan yang dapat disetujui.');
        }

        $booking->status = 'dibayar';
        $booking->metode_pembayaran = 'cash';
        $booking->disetujui_pada = Carbon::now();
        $booking->disetujui_oleh = $staff->id;
        $booking->kode_tiket = 'TIK-'.strtoupper(Str::random(8));
        $booking->save();

        AuditLogService::log('setujui', $booking->id, $staff->id);

        return $booking;
    }

    /**
     * Nama metode lama untuk kompatibilitas kode/test lama.
     */
    public function confirmPayment(Booking $booking, User $staff): Booking
    {
        return $this->approvePayment($booking, $staff);
    }

    public function cancelBooking(Booking $booking, User $user, string $alasan): Booking
    {
        if (! in_array($booking->status, ['menunggu_persetujuan', 'menunggu_pembayaran'], true)) {
            throw new InvalidArgumentException('Booking hanya dapat dibatalkan sebelum disetujui petugas.');
        }

        $booking->status = 'dibatalkan';
        $booking->alasan_pembatalan = $alasan;
        $booking->save();

        AuditLogService::log('batal', $booking->id, $user->id);

        return $booking;
    }

    public function completeBooking(Booking $booking, User $staff): Booking
    {
        if ($booking->status !== 'dibayar') {
            throw new InvalidArgumentException('Hanya booking dibayar yang dapat ditandai selesai.');
        }

        $booking->status = 'selesai';
        $booking->save();

        return $booking;
    }

    /**
     * Batalkan booking yang melewati batas pembayaran dan masih menunggu pembayaran,
     * sehingga slot yang ditahannya kembali tersedia.
     *
     * @return int jumlah booking yang dilepas
     */
    public function releaseExpiredBookings(): int
    {
        $kadaluarsa = Booking::where('status', 'menunggu_persetujuan')
            ->whereNotNull('batas_pembayaran')
            ->where('batas_pembayaran', '<', now())
            ->get();

        foreach ($kadaluarsa as $booking) {
            $booking->status = 'dibatalkan';
            $booking->alasan_pembatalan = 'Dibatalkan otomatis karena melewati batas pembayaran.';
            $booking->save();

            AuditLogService::log('batal', $booking->id, $booking->user_id);
        }

        return $kadaluarsa->count();
    }

    private function assertSlotAvailable(int $lapanganId, string $tanggal, string $jamMulai, string $jamSelesai): void
    {
        $bentrok = Booking::where('lapangan_id', $lapanganId)
            ->whereDate('tanggal', $tanggal)
            ->whereIn('status', ['menunggu_persetujuan', 'menunggu_pembayaran', 'dibayar'])
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->lockForUpdate()
            ->exists();

        if ($bentrok) {
            throw new ConflictHttpException('Jadwal pada lapangan dan jam tersebut sudah terisi.');
        }
    }

    public function __construct(protected PricingService $pricing) {}
}
