<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\JenisLapangan;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = JenisLapangan::withCount('lapangan');

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->input('search')}%");
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $categories = $query->latest()->get();

        return ApiResponse::success(
            CategoryResource::collection($categories),
            'Daftar kategori berhasil diambil'
        );
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $data = $request->validated();
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $category = JenisLapangan::create($data);

        AuditLogService::log(
            action: 'category_created',
            entityType: 'JenisLapangan',
            entityId: $category->id,
            newValues: $category->toArray()
        );

        return ApiResponse::success(
            new CategoryResource($category),
            'Kategori berhasil dibuat',
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        $category = JenisLapangan::withCount('lapangan')->findOrFail($id);

        return ApiResponse::success(
            new CategoryResource($category),
            'Detail kategori berhasil diambil'
        );
    }

    public function update(UpdateCategoryRequest $request, int $id): JsonResponse
    {
        $category = JenisLapangan::findOrFail($id);
        $old = $category->toArray();

        $data = $request->validated();
        if (isset($data['name']) && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $category->update($data);

        AuditLogService::log(
            action: 'category_updated',
            entityType: 'JenisLapangan',
            entityId: $category->id,
            oldValues: $old,
            newValues: $category->toArray()
        );

        return ApiResponse::success(
            new CategoryResource($category),
            'Kategori berhasil diperbarui'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $category = JenisLapangan::withCount('lapangan')->findOrFail($id);

        if ($category->lapangan_count > 0) {
            return ApiResponse::error('Kategori tidak dapat dihapus karena masih digunakan oleh lapangan.', 409);
        }

        $category->delete();

        AuditLogService::log(
            action: 'category_deleted',
            entityType: 'JenisLapangan',
            entityId: $id
        );

        return ApiResponse::success(null, 'Kategori berhasil dihapus');
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);
        $category = JenisLapangan::findOrFail($id);
        $category->is_active = $request->boolean('is_active');
        $category->save();

        AuditLogService::log(
            action: 'category_status_updated',
            entityType: 'JenisLapangan',
            entityId: $id,
            newValues: ['is_active' => $category->is_active]
        );

        return ApiResponse::success(
            new CategoryResource($category),
            'Status kategori berhasil diperbarui'
        );
    }
}
