<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TarifResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lapangan_id' => $this->lapangan_id,
            'day_type' => $this->day_type instanceof \BackedEnum ? $this->day_type->value : $this->day_type,
            'start_time' => substr($this->start_time, 0, 5),
            'end_time' => substr($this->end_time, 0, 5),
            'price' => (float) $this->price,
            'is_active' => (bool) $this->is_active,
            'effective_from' => $this->effective_from?->toDateString(),
            'effective_until' => $this->effective_until?->toDateString(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
