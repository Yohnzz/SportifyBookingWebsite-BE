<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LapanganFacility extends Model
{
    use HasFactory;

    protected $table = 'lapangan_facilities';

    protected $fillable = [
        'lapangan_id',
        'facility_name',
    ];

    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class, 'lapangan_id');
    }
}
