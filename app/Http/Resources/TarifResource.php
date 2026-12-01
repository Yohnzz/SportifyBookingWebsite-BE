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
            'hari' => $this->hari,
            'harga_per_jam' => (float) $this->harga_per_jam,
        ];
    }
}
