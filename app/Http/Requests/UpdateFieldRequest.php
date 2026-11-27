<?php

namespace App\Http\Requests;

use App\Enums\LapanganStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'jenis_lapangan_id' => ['sometimes', 'required', 'integer', 'exists:jenis_lapangan,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('lapangan', 'slug')->ignore($id)],
            'description' => ['nullable', 'string'],
            'location' => ['sometimes', 'required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'opening_time' => ['sometimes', 'required', 'date_format:H:i:s,H:i'],
            'closing_time' => ['sometimes', 'required', 'date_format:H:i:s,H:i'],
            'minimum_booking_duration' => ['sometimes', 'required', 'integer', 'min:30'],
            'maximum_booking_duration' => ['sometimes', 'required', 'integer'],
            'status' => ['sometimes', new Enum(LapanganStatus::class)],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'max:255'],
        ];
    }
}
