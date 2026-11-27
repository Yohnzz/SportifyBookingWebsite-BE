<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LapanganStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\LapanganResource;
use App\Http\Resources\TarifResource;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicFieldController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Lapangan::with(['jenisLapangan', 'primaryImage', 'facilities', 'tarif'])
            ->where('status', LapanganStatus::Active);

        // Filter by category slug or ID
        if ($request->filled('category')) {
            $cat = $request->input('category');
            $query->whereHas('jenisLapangan', function ($q) use ($cat) {
                $q->where('slug', $cat)->orWhere('id', $cat);
            });
        }

        // Search name or location
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        // Filter by location
        if ($request->filled('location')) {
            $query->where('location', 'like', "%{$request->input('location')}%");
        }

        // Sorting
        $sort = $request->input('sort', 'latest');
        match ($sort) {
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            default => $query->latest(),
        };

        $perPage = min((int) $request->input('per_page', 12), 50);
        $paginator = $query->paginate($perPage);

        return ApiResponse::paginated(
            $paginator->through(fn ($field) => new LapanganResource($field)),
            'Katalog lapangan berhasil diambil'
        );
    }

    public function show(string $slug): JsonResponse
    {
        $field = Lapangan::with(['jenisLapangan', 'images', 'facilities', 'tarif'])
            ->where('slug', $slug)
            ->where('status', LapanganStatus::Active)
            ->firstOrFail();

        return ApiResponse::success(
            new LapanganResource($field),
            'Detail lapangan berhasil diambil'
        );
    }

    public function categories(): JsonResponse
    {
        $categories = JenisLapangan::where('is_active', true)
            ->withCount(['lapangan' => fn ($q) => $q->where('status', LapanganStatus::Active)])
            ->get();

        return ApiResponse::success(
            CategoryResource::collection($categories),
            'Daftar kategori berhasil diambil'
        );
    }

    public function pricing(int $id): JsonResponse
    {
        $field = Lapangan::where('status', LapanganStatus::Active)->findOrFail($id);
        $pricing = $field->tarif()->where('is_active', true)->get();

        return ApiResponse::success(
            TarifResource::collection($pricing),
            'Daftar tarif lapangan berhasil diambil'
        );
    }

    public function facilities(int $id): JsonResponse
    {
        $field = Lapangan::where('status', LapanganStatus::Active)->findOrFail($id);
        $facilities = $field->facilities()->pluck('facility_name');

        return ApiResponse::success(
            $facilities,
            'Fasilitas lapangan berhasil diambil'
        );
    }
}
