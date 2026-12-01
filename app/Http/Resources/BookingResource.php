<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_booking' => $this->kode_booking,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'nama' => $this->user->nama,
                'username' => $this->user->username,
            ] : null),
            'lapangan_id' => $this->lapangan_id,
            'lapangan' => $this->whenLoaded('lapangan', fn () => [
                'id' => $this->lapangan?->id,
                'nama' => $this->lapangan?->nama,
                'jenis' => $this->lapangan?->jenis ? [
                    'id' => $this->lapangan->jenis->id,
                    'nama' => $this->lapangan->jenis->nama,
                ] : null,
            ]),
            'batas_pembayaran' => $this->batas_pembayaran?->toIso8601String(),
            'tanggal' => $this->tanggal?->toDateString(),
            'jam_mulai' => substr($this->jam_mulai, 0, 5),
            'jam_selesai' => substr($this->jam_selesai, 0, 5),
            'durasi_jam' => $this->durasi_jam,
            'total_biaya' => (float) $this->total_biaya,
            'status' => $this->status,
            'metode_pembayaran' => $this->metode_pembayaran,
            'kode_tiket' => $this->kode_tiket,
            'punya_tiket' => $this->punyaTiket(),
            'disetujui_pada' => $this->disetujui_pada?->toIso8601String(),
            'disetujui_oleh' => $this->whenLoaded('penyetuju', fn () => $this->penyetuju ? [
                'id' => $this->penyetuju->id,
                'nama' => $this->penyetuju->nama,
            ] : null),
            'alasan_pembatalan' => $this->alasan_pembatalan,
            'bukti_pembayaran' => $this->bukti_pembayaran,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
