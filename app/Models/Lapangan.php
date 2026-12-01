<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lapangan extends Model
{
    protected $table = 'lapangan';

    protected $fillable = [
        'nama',
        'jenis_id',
        'gambar',
        'foto',
        'jam_buka',
        'jam_tutup',
        'hari_operasional',
    ];

    protected function casts(): array
    {
        return [
            'foto' => 'array',
            'hari_operasional' => 'array',
        ];
    }

    /**
     * Semua foto lapangan: gambar utama + foto tambahan hasil upload admin.
     *
     * @return array<int, string>
     */
    public function semuaFoto(): array
    {
        $foto = $this->foto ?? [];
        $utama = $this->gambar ? [$this->gambar] : [];

        return array_values(array_unique(array_filter(array_merge($utama, $foto))));
    }

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisLapangan::class, 'jenis_id');
    }

    public function tarif(): HasMany
    {
        return $this->hasMany(Tarif::class, 'lapangan_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'lapangan_id');
    }
}
