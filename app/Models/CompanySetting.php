<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_name',
        'logo',
        'email',
        'phone',
        'address',
        'description',
        'operating_information',
        'booking_policy',
        'cancellation_policy',
    ];

    protected function casts(): array
    {
        return [
            'operating_information' => 'array',
        ];
    }
}
