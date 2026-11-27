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
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'location' => $this->location,
            'address' => $this->address,
            'opening_time' => substr($this->opening_time, 0, 5),
            'closing_time' => substr($this->closing_time, 0, 5),
            'minimum_booking_duration' => $this->minimum_booking_duration,
            'maximum_booking_duration' => $this->maximum_booking_duration,
            'status' => $this->status instanceof \BackedEnum ? $this->status->value : $this->status,
            'category' => new CategoryResource($this->whenLoaded('jenisLapangan')),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($img) => [
                'id' => $img->id,
                'image_path' => $img->image_path,
                'is_primary' => (bool) $img->is_primary,
                'sort_order' => $img->sort_order,
            ])),
            'primary_image' => $this->primaryImage?->image_path,
            'facilities' => $this->whenLoaded('facilities', fn () => $this->facilities->pluck('facility_name')),
            'tarif' => TarifResource::collection($this->whenLoaded('tarif')),
            'assigned_staff' => $this->whenLoaded('staff', fn () => $this->staff->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'username' => $s->username,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
