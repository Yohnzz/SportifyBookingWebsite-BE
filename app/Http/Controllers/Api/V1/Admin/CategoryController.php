<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisLapangan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return ApiResponse::success(JenisLapangan::all(), 'Daftar jenis lapangan berhasil diambil');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['nama' => ['required', 'string', 'max:255']]);

        return ApiResponse::success(JenisLapangan::create($data), 'Jenis lapangan berhasil dibuat', 201);
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::success(JenisLapangan::findOrFail($id), 'Detail jenis lapangan berhasil diambil');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $category = JenisLapangan::findOrFail($id);
        $data = $request->validate(['nama' => ['required', 'string', 'max:255']]);
        $category->update($data);

        return ApiResponse::success($category, 'Jenis lapangan berhasil diperbarui');
    }

    public function destroy(int $id): JsonResponse
    {
        JenisLapangan::findOrFail($id)->delete();

        return ApiResponse::success(null, 'Jenis lapangan berhasil dihapus');
    }
}
