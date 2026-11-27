<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanySettingController extends Controller
{
    public function show(): JsonResponse
    {
        $setting = CompanySetting::firstOrCreate(
            ['id' => 1],
            ['company_name' => 'SPORTIFY INDONESIA']
        );

        return ApiResponse::success($setting, 'Pengaturan perusahaan berhasil diambil');
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_name' => ['sometimes', 'required', 'string', 'max:255'],
            'logo' => ['nullable', 'string'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'operating_information' => ['nullable', 'array'],
            'booking_policy' => ['nullable', 'string'],
            'cancellation_policy' => ['nullable', 'string'],
        ]);

        $setting = CompanySetting::firstOrCreate(['id' => 1], ['company_name' => 'SPORTIFY INDONESIA']);
        $old = $setting->toArray();
        $setting->update($validated);

        AuditLogService::log(
            action: 'company_settings_updated',
            entityType: 'CompanySetting',
            entityId: $setting->id,
            oldValues: $old,
            newValues: $setting->toArray()
        );

        return ApiResponse::success($setting, 'Pengaturan perusahaan berhasil diperbarui');
    }
}
