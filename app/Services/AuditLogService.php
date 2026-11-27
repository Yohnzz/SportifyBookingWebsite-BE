<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Request;

class AuditLogService
{
    /**
     * Log a sensitive or important activity.
     */
    public static function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $user = null
    ): AuditLog {
        // Strip sensitive fields
        $sensitiveKeys = ['password', 'remember_token', 'token', 'secret'];
        if ($oldValues) {
            foreach ($sensitiveKeys as $k) {
                unset($oldValues[$k]);
            }
        }
        if ($newValues) {
            foreach ($sensitiveKeys as $k) {
                unset($newValues[$k]);
            }
        }

        $userId = $user ? $user->id : auth()->id();

        return AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }
}
