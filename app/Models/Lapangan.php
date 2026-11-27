<?php

namespace App\Models;

use App\Enums\LapanganStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lapangan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lapangan';

    protected $fillable = [
        'jenis_lapangan_id',
        'name',
        'slug',
        'description',
        'location',
        'address',
        'opening_time',
        'closing_time',
        'minimum_booking_duration',
        'maximum_booking_duration',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => LapanganStatus::class,
            'minimum_booking_duration' => 'integer',
            'maximum_booking_duration' => 'integer',
        ];
    }

    public function jenisLapangan(): BelongsTo
    {
        return $this->belongsTo(JenisLapangan::class, 'jenis_lapangan_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(LapanganImage::class, 'lapangan_id')->orderBy('sort_order');
    }

    public function primaryImage()
    {
        return $this->hasOne(LapanganImage::class, 'lapangan_id')->where('is_primary', true);
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(LapanganFacility::class, 'lapangan_id');
    }

    public function tarif(): HasMany
    {
        return $this->hasMany(Tarif::class, 'lapangan_id');
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'staff_field_assignments', 'lapangan_id', 'user_id')
            ->withTimestamps();
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(StaffFieldAssignment::class, 'lapangan_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'lapangan_id');
    }

    public function blockedSchedules(): HasMany
    {
        return $this->hasMany(BlockedSchedule::class, 'lapangan_id');
    }
}
