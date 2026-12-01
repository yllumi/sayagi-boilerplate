<?php

declare(strict_types=1);

namespace app\service;

use app\support\AppLog;
use app\support\Feature;
use app\support\TraceContext;
use support\Db;
use Throwable;
use Webman\Http\Request;

/**
 * Writes sensitive actions to the audit_logs table.
 *
 * Never throws: an audit failure must not break the action being audited,
 * but it is reported to the structured log so it can be alerted on.
 */
final class AuditLogger
{
    /**
     * @param array{
     *     actor_id?: int|null,
     *     actor_type?: string,
     *     subject_type?: string|null,
     *     subject_id?: string|int|null,
     *     status?: string,
     *     metadata?: array<string,mixed>,
     *     request?: Request|null
     * } $options
     */
    public static function record(string $action, array $options = []): void
    {
        if (function_exists('config') && !Feature::enabled('audit_log')) {
            return;
        }

        try {
            $request = $options['request'] ?? null;
            $metadata = isset($options['metadata'])
                ? json_encode($options['metadata'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                : null;

            Db::table('audit_logs')->insert([
                'trace_id' => TraceContext::peek(),
                'actor_id' => $options['actor_id'] ?? null,
                'actor_type' => $options['actor_type'] ?? 'user',
                'action' => $action,
                'subject_type' => $options['subject_type'] ?? null,
                'subject_id' => isset($options['subject_id']) ? (string) $options['subject_id'] : null,
                'status' => $options['status'] ?? 'success',
                'ip' => $request instanceof Request ? $request->getRealIp() : null,
                'user_agent' => $request instanceof Request
                    ? substr((string) $request->header('user-agent', ''), 0, 255)
                    : null,
                'metadata' => $metadata === false ? null : $metadata,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $exception) {
            AppLog::event('warning', 'audit.write_failed', [
                'action' => $action,
                'error_message' => $exception->getMessage(),
            ]);
        }
    }
}
