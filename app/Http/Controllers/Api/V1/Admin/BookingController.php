<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Support\ApiResponse;
use App\Support\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        // Pilih kolom booking eksplisit: join ke lapangan/users juga punya kolom
        // `status`, sehingga SELECT * akan menimpa booking.status.
        $query = Booking::query()->select('booking.*')->with(['lapangan.jenis', 'user']);

        if ($request->filled('status')) {
            $query->where('booking.status', $request->input('status'));
        }

        $perPage = min((int) $request->input('per_page', 15), 100);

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
            'Daftar seluruh booking berhasil diambil'
        );
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::success(
            new BookingResource(Booking::with(['lapangan.jenis', 'user'])->findOrFail($id)),
            'Detail booking berhasil diambil'
        );
    }
}
