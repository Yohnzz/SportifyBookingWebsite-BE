<?php

namespace App\Models;

use App\Enums\ValidationResult;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GateCheckinLog extends Model
{
    use HasFactory;

    protected $table = 'gate_checkin_logs';

    protected $fillable = [
        'ticket_id',
        'booking_id',
        'checked_in_by',
        'checked_in_at',
        'validation_result',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'validation_result' => ValidationResult::class,
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }
}
