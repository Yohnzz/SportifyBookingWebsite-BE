<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LapanganResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'jenis_id' => $this->jenis_id,
            'jenis' => $this->whenLoaded('jenis', fn () => [
                'id' => $this->jenis?->id,
                'nama' => $this->jenis?->nama,
            ]),
            'gambar' => $this->gambar,
            'foto' => $this->foto ?? [],
            'semua_foto' => $this->semuaFoto(),
            'jam_buka' => substr($this->jam_buka, 0, 5),
            'jam_tutup' => substr($this->jam_tutup, 0, 5),
            'hari_operasional' => $this->hari_operasional ?? [],
            'tarif' => TarifResource::collection($this->whenLoaded('tarif')),
        ];
    }
}
