<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $table = 'booking';

    protected $fillable = [
        'user_id',
        'lapangan_id',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'durasi_jam',
        'total_biaya',
        'status',
        'metode_pembayaran',
        'kode_booking',
        'kode_tiket',
        'disetujui_pada',
        'disetujui_oleh',
        'alasan_pembatalan',
        'bukti_pembayaran',
        'batas_pembayaran',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'durasi_jam' => 'integer',
            'total_biaya' => 'decimal:2',
            'batas_pembayaran' => 'datetime',
            'disetujui_pada' => 'datetime',
        ];
    }

    /**
     * Tiket hanya sah setelah petugas menyetujui pembayaran tunai.
     */
    public function punyaTiket(): bool
    {
        return in_array($this->status, ['dibayar', 'selesai'], true) && $this->kode_tiket !== null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class, 'lapangan_id');
    }

    /**
     * Petugas yang menyetujui pembayaran tunai.
     */
    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'booking_id');
    }
}
