<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\LapanganStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFieldRequest;
use App\Http\Requests\UpdateFieldRequest;
use App\Http\Requests\UploadFieldImageRequest;
use App\Http\Resources\LapanganResource;
use App\Models\Lapangan;
use App\Models\LapanganFacility;
use App\Models\LapanganImage;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Enum;

class FieldController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Lapangan::with(['jenisLapangan', 'primaryImage', 'facilities', 'tarif', 'staff']);

        if ($request->filled('category_id')) {
            $query->where('jenis_lapangan_id', $request->input('category_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $perPage = min((int) $request->input('per_page', 15), 100);
        $paginator = $query->latest()->paginate($perPage);

        return ApiResponse::paginated(
            $paginator->through(fn ($f) => new LapanganResource($f)),
            'Daftar lapangan berhasil diambil'
        );
    }

    public function store(StoreFieldRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $field = DB::transaction(function () use ($validated) {
            if (empty($validated['slug'])) {
                $validated['slug'] = Str::slug($validated['name']).'-'.Str::random(4);
            }

            $lapangan = Lapangan::create([
                'jenis_lapangan_id' => $validated['jenis_lapangan_id'],
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'description' => $validated['description'] ?? null,
                'location' => $validated['location'],
                'address' => $validated['address'] ?? null,
                'opening_time' => $validated['opening_time'],
                'closing_time' => $validated['closing_time'],
                'minimum_booking_duration' => $validated['minimum_booking_duration'],
                'maximum_booking_duration' => $validated['maximum_booking_duration'],
                'status' => $validated['status'] ?? LapanganStatus::Active,
            ]);

            if (! empty($validated['facilities'])) {
                foreach ($validated['facilities'] as $fac) {
                    LapanganFacility::create([
                        'lapangan_id' => $lapangan->id,
                        'facility_name' => $fac,
                    ]);
                }
            }

            AuditLogService::log(
                action: 'field_created',
                entityType: 'Lapangan',
                entityId: $lapangan->id,
                newValues: $lapangan->toArray()
            );

            return $lapangan;
        });

        return ApiResponse::success(
            new LapanganResource($field->load(['jenisLapangan', 'facilities'])),
            'Lapangan berhasil dibuat',
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        $field = Lapangan::with(['jenisLapangan', 'images', 'facilities', 'tarif', 'staff'])->findOrFail($id);

        return ApiResponse::success(
            new LapanganResource($field),
            'Detail lapangan berhasil diambil'
        );
    }

    public function update(UpdateFieldRequest $request, int $id): JsonResponse
    {
        $field = Lapangan::findOrFail($id);
        $old = $field->toArray();
        $validated = $request->validated();

        DB::transaction(function () use ($field, $validated) {
            $field->update($validated);

            if (isset($validated['facilities'])) {
                $field->facilities()->delete();
                foreach ($validated['facilities'] as $fac) {
                    LapanganFacility::create([
                        'lapangan_id' => $field->id,
                        'facility_name' => $fac,
                    ]);
                }
            }
        });

        AuditLogService::log(
            action: 'field_updated',
            entityType: 'Lapangan',
            entityId: $field->id,
            oldValues: $old,
            newValues: $field->toArray()
        );

        return ApiResponse::success(
            new LapanganResource($field->load(['jenisLapangan', 'images', 'facilities', 'tarif', 'staff'])),
            'Lapangan berhasil diperbarui'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $field = Lapangan::withCount(['bookings' => fn ($q) => $q->whereIn('status', ['paid', 'confirmed'])])->findOrFail($id);

        if ($field->bookings_count > 0) {
            return ApiResponse::error('Lapangan tidak dapat dihapus karena memiliki booking aktif.', 409);
        }

        $field->delete(); // Soft delete

        AuditLogService::log(
            action: 'field_deleted',
            entityType: 'Lapangan',
            entityId: $id
        );

        return ApiResponse::success(null, 'Lapangan berhasil dinonaktifkan/dihapus');
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate(['status' => ['required', new Enum(LapanganStatus::class)]]);

        $field = Lapangan::findOrFail($id);
        $field->status = $request->input('status');
        $field->save();

        AuditLogService::log(
            action: 'field_status_updated',
            entityType: 'Lapangan',
            entityId: $id,
            newValues: ['status' => $field->status->value]
        );

        return ApiResponse::success(
            new LapanganResource($field),
            'Status lapangan berhasil diperbarui'
        );
    }

    public function uploadImage(UploadFieldImageRequest $request, int $id): JsonResponse
    {
        $field = Lapangan::findOrFail($id);
        $path = $request->file('image')->store("fields/{$field->id}", 'public');

        $isPrimary = $request->boolean('is_primary');
        if ($isPrimary) {
            LapanganImage::where('lapangan_id', $field->id)->update(['is_primary' => false]);
        }

        $image = LapanganImage::create([
            'lapangan_id' => $field->id,
            'image_path' => $path,
            'is_primary' => $isPrimary || $field->images()->count() === 0,
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);

        return ApiResponse::success($image, 'Foto lapangan berhasil diunggah', 201);
    }

    public function deleteImage(int $fieldId, int $imageId): JsonResponse
    {
        $image = LapanganImage::where('lapangan_id', $fieldId)->findOrFail($imageId);
        Storage::disk('public')->delete($image->image_path);
        $image->delete();

        return ApiResponse::success(null, 'Foto lapangan berhasil dihapus');
    }

    public function setPrimaryImage(int $fieldId, int $imageId): JsonResponse
    {
        $image = LapanganImage::where('lapangan_id', $fieldId)->findOrFail($imageId);
        LapanganImage::where('lapangan_id', $fieldId)->update(['is_primary' => false]);
        $image->is_primary = true;
        $image->save();

        return ApiResponse::success($image, 'Foto utama berhasil ditetapkan');
    }
}
