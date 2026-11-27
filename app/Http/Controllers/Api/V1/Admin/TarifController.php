<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTarifRequest;
use App\Http\Requests\UpdateTarifRequest;
use App\Http\Resources\TarifResource;
use App\Models\Lapangan;
use App\Models\Tarif;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class TarifController extends Controller
{
    public function index(int $fieldId): JsonResponse
    {
        $field = Lapangan::findOrFail($fieldId);
        $tarifs = $field->tarif()->latest()->get();

        return ApiResponse::success(
            TarifResource::collection($tarifs),
            'Daftar tarif berhasil diambil'
        );
    }

    public function store(StoreTarifRequest $request, int $fieldId): JsonResponse
    {
        $field = Lapangan::findOrFail($fieldId);
        $data = $request->validated();
        $data['lapangan_id'] = $field->id;

        $tarif = Tarif::create($data);

        AuditLogService::log(
            action: 'tarif_created',
            entityType: 'Tarif',
            entityId: $tarif->id,
            newValues: $tarif->toArray()
        );

        return ApiResponse::success(
            new TarifResource($tarif),
            'Tarif berhasil ditambahkan',
            201
        );
    }

    public function update(UpdateTarifRequest $request, int $id): JsonResponse
    {
        $tarif = Tarif::findOrFail($id);
        $old = $tarif->toArray();
        $tarif->update($request->validated());

        AuditLogService::log(
            action: 'tarif_updated',
            entityType: 'Tarif',
            entityId: $tarif->id,
            oldValues: $old,
            newValues: $tarif->toArray()
        );

        return ApiResponse::success(
            new TarifResource($tarif),
            'Tarif berhasil diperbarui'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $tarif = Tarif::findOrFail($id);
        $fieldId = $tarif->lapangan_id;
        $tarif->delete();

        AuditLogService::log(
            action: 'tarif_deleted',
            entityType: 'Tarif',
            entityId: $id
        );

        return ApiResponse::success(null, 'Tarif berhasil dihapus');
    }
}
