<?php

namespace App\Http\Requests;

use App\Enums\DayType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateTarifRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'day_type' => ['sometimes', 'required', new Enum(DayType::class)],
            'start_time' => ['sometimes', 'required', 'date_format:H:i:s,H:i'],
            'end_time' => ['sometimes', 'required', 'date_format:H:i:s,H:i'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date'],
        ];
    }
}
