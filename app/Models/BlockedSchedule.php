<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedSchedule extends Model
{
    use HasFactory;

    protected $table = 'blocked_schedules';

    protected $fillable = [
        'lapangan_id',
        'created_by',
        'block_date',
        'start_time',
        'end_time',
        'reason',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'block_date' => 'date',
        ];
    }

    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
