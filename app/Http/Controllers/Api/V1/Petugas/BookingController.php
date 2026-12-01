<?php

namespace App\Http\Controllers\Api\V1\Petugas;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Http\Resources\UserResource;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use App\Support\ApiResponse;
use App\Support\ListQuery;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function __construct(protected BookingService $bookingService) {}

    public function index(Request $request): JsonResponse
    {
        // Pilih kolom booking secara eksplisit: tabel lapangan juga punya kolom
        // `status`, sehingga SELECT * + join akan menimpa booking.status.
        $query = Booking::query()
            ->select('booking.*')
            ->with(['lapangan.jenis', 'user']);

        if ($request->filled('status')) {
            $status = $request->input('status');

            // "Menunggu" mencakup booking baru (menunggu_persetujuan) dan
            // booking lama yang masih memakai status menunggu_pembayaran.
            if (in_array($status, ['menunggu_persetujuan', 'menunggu_pembayaran'], true)) {
                $query->whereIn('booking.status', ['menunggu_persetujuan', 'menunggu_pembayaran']);
            } else {
                $query->where('booking.status', $status);
            }
        }

        $perPage = min((int) $request->input('per_page', 15), 50);

        ListQuery::apply(
            $request,
            $query,
            ['kode' => ['booking.kode_booking'], 'lapangan' => ['lapangan.nama'], 'penyewa' => ['users.nama', 'users.username']],
            ['tanggal' => 'booking.tanggal', 'jam_mulai' => 'booking.jam_mulai', 'total_biaya' => 'booking.total_biaya', 'status' => 'booking.status'],
            'booking.tanggal',
            'desc',
            [
                ['table' => 'lapangan', 'first' => 'lapangan.id', 'second' => 'booking.lapangan_id'],
                ['table' => 'users', 'first' => 'users.id', 'second' => 'booking.user_id'],
            ]
        );

        return ApiResponse::paginated(
            $query->paginate($perPage)->through(fn ($b) => new BookingResource($b)),
            'Daftar booking berhasil diambil'
        );
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::success(
            new BookingResource(Booking::with(['lapangan.jenis', 'user', 'penyetuju'])->findOrFail($id)),
            'Detail booking berhasil diambil'
        );
    }

    /**
     * Unduh bukti booking sebagai file PDF.
     */
    public function pdf(Request $request, int $id): Response
    {
        $booking = Booking::with(['lapangan.jenis', 'user'])->findOrFail($id);

        $pdf = Pdf::loadView('bookings.bukti', ['booking' => $booking]);

        return $pdf->download('bukti-'.$booking->kode_booking.'.pdf');
    }

    /**
     * Daftar penyewa, dipakai petugas untuk memilih atas nama siapa booking dibuat.
     */
    public function penyewa(): JsonResponse
    {
        return ApiResponse::success(
            UserResource::collection(User::where('role', 'penyewa')->where('is_active', true)->orderBy('nama')->get()),
            'Daftar penyewa berhasil diambil'
        );
    }

    /**
     * Petugas menambah penyewa baru langsung dari halaman jadwal.
     * Hanya butuh nama, email, dan nomor telepon; username & password dibuat otomatis.
     */
    public function storePenyewa(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'max:30'],
        ]);

        $base = Str::slug($data['nama'], '');
        $username = $base !== '' ? $base : 'penyewa';
        $suffix = 1;

        while (User::where('username', $username)->exists()) {
            $username = $base.$suffix;
            $suffix += 1;
        }

        $penyewa = User::create([
            'nama' => $data['nama'],
            'username' => $username,
            'email' => $data['email'],
            'no_hp' => $data['no_hp'],
            'password' => Hash::make(Str::random(12)),
            'role' => 'penyewa',
            'is_active' => true,
        ]);

        return ApiResponse::success(
            new UserResource($penyewa),
            'Penyewa berhasil ditambahkan',
            201
        );
    }

    /**
     * Petugas membuat booking atas nama penyewa.
     */
    public function storeManual(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'lapangan_id' => ['required', 'integer', 'exists:lapangan,id'],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i:s,H:i'],
            'durasi_jam' => ['required', 'integer', 'min:1', 'max:8'],
            'metode_pembayaran' => ['required', 'in:cash'],
        ]);

        $penyewa = User::findOrFail($data['user_id']);
        $booking = $this->bookingService->createBookingForPenyewa($request->user(), $penyewa, $data);

        return ApiResponse::success(
            new BookingResource($booking->load('lapangan.jenis')),
            'Booking atas nama penyewa berhasil dibuat',
            201
        );
    }

    /**
     * Petugas menyetujui pembayaran tunai dan menerbitkan tiket.
     */
    public function approve(int $id): JsonResponse
    {
        $booking = Booking::findOrFail($id);
        $approved = $this->bookingService->approvePayment($booking, request()->user());

        return ApiResponse::success(
            new BookingResource($approved->load(['lapangan.jenis', 'user', 'penyetuju'])),
            'Pembayaran tunai disetujui, tiket diterbitkan'
        );
    }

    public function confirm(int $id): JsonResponse
    {
        return $this->approve($id);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $booking = Booking::findOrFail($id);
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:500']]);

        return ApiResponse::success(
            new BookingResource($this->bookingService->cancelBooking($booking, $request->user(), $data['alasan'])),
            'Booking berhasil dibatalkan'
        );
    }

    public function complete(int $id): JsonResponse
    {
        $booking = Booking::findOrFail($id);

        return ApiResponse::success(
            new BookingResource($this->bookingService->completeBooking($booking, request()->user())),
            'Booking berhasil ditandai selesai'
        );
    }
}
