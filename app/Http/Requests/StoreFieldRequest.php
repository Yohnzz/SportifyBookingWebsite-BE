<?php

namespace App\Http\Requests;

use App\Enums\LapanganStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis_lapangan_id' => ['required', 'integer', 'exists:jenis_lapangan,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:lapangan,slug'],
            'description' => ['nullable', 'string'],
            'location' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'opening_time' => ['required', 'date_format:H:i:s,H:i'],
            'closing_time' => ['required', 'date_format:H:i:s,H:i', 'after:opening_time'],
            'minimum_booking_duration' => ['required', 'integer', 'min:30', 'max:360'],
            'maximum_booking_duration' => ['required', 'integer', 'gte:minimum_booking_duration'],
            'status' => ['sometimes', new Enum(LapanganStatus::class)],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'max:255'],
        ];
    }
}
