<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\TarifResource;
use App\Models\Lapangan;
use App\Models\Tarif;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TarifController extends Controller
{
    private const HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    public function index(int $lapanganId): JsonResponse
    {
        return ApiResponse::success(
            TarifResource::collection(Tarif::where('lapangan_id', $lapanganId)->get()),
            'Daftar tarif berhasil diambil'
        );
    }

    /**
     * Simpan tarif untuk beberapa hari sekaligus. Hari yang sudah punya tarif
     * akan diperbarui, hari baru akan ditambahkan.
     */
    public function store(Request $request, int $lapanganId): JsonResponse
    {
        Lapangan::findOrFail($lapanganId);

        $data = $request->validate([
            'hari' => ['required', 'array', 'min:1'],
            'hari.*' => ['in:'.implode(',', self::HARI)],
            'harga_per_jam' => ['required', 'numeric', 'min:0'],
        ]);

        foreach (array_unique($data['hari']) as $hari) {
            Tarif::updateOrCreate(
                ['lapangan_id' => $lapanganId, 'hari' => $hari],
                ['harga_per_jam' => $data['harga_per_jam']]
            );
        }

        return ApiResponse::success(
            TarifResource::collection(Tarif::where('lapangan_id', $lapanganId)->get()),
            'Tarif berhasil disimpan',
            201
        );
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $tarif = Tarif::findOrFail($id);
        $data = $request->validate([
            'hari' => ['sometimes', 'in:'.implode(',', self::HARI)],
            'harga_per_jam' => ['sometimes', 'numeric', 'min:0'],
        ]);
        $tarif->update($data);

        return ApiResponse::success(new TarifResource($tarif), 'Tarif berhasil diperbarui');
    }

    public function destroy(int $id): JsonResponse
    {
        Tarif::findOrFail($id)->delete();

        return ApiResponse::success(null, 'Tarif berhasil dihapus');
    }
}
