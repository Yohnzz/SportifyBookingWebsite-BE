<?php

namespace App\Http\Controllers\Api\V1\Petugas;

use App\Http\Controllers\Controller;
use App\Http\Resources\LapanganResource;
use App\Models\Lapangan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FieldController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $fields = $request->user()->assignedFields()->with(['jenisLapangan', 'primaryImage', 'facilities', 'tarif'])->get();

        return ApiResponse::success(
            LapanganResource::collection($fields),
            'Daftar lapangan yang ditugaskan berhasil diambil'
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $isAssigned = $request->user()->assignedFields()->where('lapangan.id', $id)->exists();

        if (! $isAssigned) {
            return ApiResponse::error('Anda tidak memiliki akses ke lapangan ini karena bukan penugasan Anda.', 403);
        }

        $field = Lapangan::with(['jenisLapangan', 'images', 'facilities', 'tarif'])->findOrFail($id);

        return ApiResponse::success(
            new LapanganResource($field),
            'Detail lapangan penugasan berhasil diambil'
        );
    }
}
