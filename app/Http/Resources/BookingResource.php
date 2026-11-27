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
            'booking_code' => $this->booking_code,
            'user' => new UserResource($this->whenLoaded('user')),
            'lapangan' => new LapanganResource($this->whenLoaded('lapangan')),
            'booking_date' => $this->booking_date?->toDateString(),
            'start_time' => substr($this->start_time, 0, 5),
            'end_time' => substr($this->end_time, 0, 5),
            'duration' => $this->duration,
            'subtotal' => (float) $this->subtotal,
            'discount_amount' => (float) $this->discount_amount,
            'total_amount' => (float) $this->total_amount,
            'status' => $this->status instanceof \BackedEnum ? $this->status->value : $this->status,
            'payment_deadline' => $this->payment_deadline?->toIso8601String(),
            'notes' => $this->notes,
            'slots' => BookingSlotResource::collection($this->whenLoaded('slots')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'latest_payment' => new PaymentResource($this->whenLoaded('latestPayment')),
            'ticket' => new TicketResource($this->whenLoaded('ticket')),
            'cancellation' => $this->whenLoaded('cancellation'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
