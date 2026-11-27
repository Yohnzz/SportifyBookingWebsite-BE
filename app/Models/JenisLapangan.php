<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisLapangan extends Model
{
    use HasFactory;

    protected $table = 'jenis_lapangan';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function lapangan(): HasMany
    {
        return $this->hasMany(Lapangan::class, 'jenis_lapangan_id');
    }
}
