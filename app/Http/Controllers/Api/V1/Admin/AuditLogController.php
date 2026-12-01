<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\ApiResponse;
use App\Support\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::with(['user', 'booking.lapangan']);

        if ($request->filled('aksi')) {
            $query->where('aksi', $request->input('aksi'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        $perPage = min((int) $request->input('per_page', 20), 100);

        ListQuery::apply(
            $request,
            $query,
            ['user' => ['users.nama', 'users.username']],
            ['waktu' => 'audit_log.waktu', 'aksi' => 'audit_log.aksi'],
            'audit_log.waktu',
            'desc',
            [['table' => 'users', 'first' => 'users.id', 'second' => 'audit_log.user_id']]
        );

        return ApiResponse::paginated(
            $query->paginate($perPage),
            'Log audit berhasil diambil'
        );
    }
}
