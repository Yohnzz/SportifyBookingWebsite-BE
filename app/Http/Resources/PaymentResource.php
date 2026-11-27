<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_id' => $this->booking_id,
            'booking_code' => $this->booking?->booking_code,
            'payment_reference' => $this->payment_reference,
            'provider' => $this->provider,
            'payment_method' => $this->payment_method,
            'amount' => (float) $this->amount,
            'status' => $this->status instanceof \BackedEnum ? $this->status->value : $this->status,
            'qr_payload' => $this->qr_payload,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'expired_at' => $this->expired_at?->toIso8601String(),
            'provider_transaction_id' => $this->provider_transaction_id,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
