<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'username' => $this->username,
            'role' => $this->role,
            'no_hp' => $this->no_hp,
            'email' => $this->email,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
