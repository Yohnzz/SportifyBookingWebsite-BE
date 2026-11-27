<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_code' => $this->ticket_code,
            'status' => $this->status instanceof \BackedEnum ? $this->status->value : $this->status,
            'booking_id' => $this->booking_id,
            'booking_code' => $this->booking?->booking_code,
            'field_name' => $this->booking?->lapangan?->name,
            'user_name' => $this->booking?->user?->name,
            'booking_date' => $this->booking?->booking_date?->toDateString(),
            'start_time' => $this->booking ? substr($this->booking->start_time, 0, 5) : null,
            'end_time' => $this->booking ? substr($this->booking->end_time, 0, 5) : null,
            'issued_at' => $this->issued_at?->toIso8601String(),
        ];
    }
}
