<?php

namespace App\Services;

use App\Models\AuditLog;

class AuditLogService
{
    public static function log(string $aksi, ?int $bookingId = null, ?int $userId = null): AuditLog
    {
        return AuditLog::create([
            'user_id' => $userId ?? auth()->id() ?? 1,
            'aksi' => $aksi,
            'booking_id' => $bookingId,
            'waktu' => now(),
        ]);
    }
}
