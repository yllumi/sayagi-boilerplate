<?php

declare(strict_types=1);

namespace app\controller\Api;

use app\service\AuditLogger;
use app\support\ApiResponse;
use app\support\Authorization;
use app\support\ErrorCode;
use support\Db;
use support\Request;
use Throwable;

/**
 * Read access to the audit trail. Requires the `audit.read` privilege or the
 * documented superadmin role.
 */
final class AuditLogController
{
    public function index(Request $request)
    {
        $denied = Authorization::requirePrivilege($request->user, 'audit.read');

        if ($denied !== null) {
            return $denied;
        }

        $page = max(1, (int) $request->get('page', 1));
        $perPage = min(100, max(1, (int) $request->get('per_page', 25)));

        try {
            $query = Db::table('audit_logs');

            if (($action = trim((string) $request->get('action', ''))) !== '') {
                $query->where('action', $action);
            }

            if (($status = trim((string) $request->get('status', ''))) !== '') {
                $query->where('status', $status);
            }

            if (($actorId = trim((string) $request->get('actor_id', ''))) !== '') {
                $query->where('actor_id', (int) $actorId);
            }

            if (($from = trim((string) $request->get('from', ''))) !== '') {
                $query->where('created_at', '>=', $from . ' 00:00:00');
            }

            if (($to = trim((string) $request->get('to', ''))) !== '') {
                $query->where('created_at', '<=', $to . ' 23:59:59');
            }

            $total = (clone $query)->count();
            $rows = $query
                ->orderBy('id', 'desc')
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get();
        } catch (Throwable) {
            return ApiResponse::fail(ErrorCode::DatabaseUnavailable);
        }

        $items = [];

        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row->id,
                'trace_id' => $row->trace_id,
                'actor_id' => $row->actor_id !== null ? (int) $row->actor_id : null,
                'actor_type' => $row->actor_type,
                'action' => $row->action,
                'subject_type' => $row->subject_type,
                'subject_id' => $row->subject_id,
                'status' => $row->status,
                'ip' => $row->ip,
                'user_agent' => $row->user_agent,
                'metadata' => is_string($row->metadata) && $row->metadata !== ''
                    ? json_decode($row->metadata, true)
                    : null,
                'created_at' => $row->created_at,
            ];
        }

        AuditLogger::record('audit.viewed', [
            'actor_id' => (int) $request->user->id,
            'request' => $request,
            'metadata' => ['page' => $page, 'per_page' => $perPage],
        ]);

        return ApiResponse::success($items, 'OK', 200, [
            'page' => $page,
            'per_page' => $perPage,
            'total' => (int) $total,
        ]);
    }
}
