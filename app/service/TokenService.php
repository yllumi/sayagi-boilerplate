<?php

declare(strict_types=1);

namespace app\service;

use app\support\AppLog;
use app\support\ErrorCode;
use support\Db;
use Throwable;
use Webman\Http\Request;

/**
 * Tracks issued JWTs in jwt_sessions so sessions can be listed, rotated,
 * revoked per device, or revoked globally.
 *
 * JWTs remain stateless: a token with no tracked session is still valid. That
 * keeps pre-migration tokens working and avoids a DB dependency for every
 * request when session tracking is unavailable.
 */
final class TokenService
{
    /**
     * Set once the jwt_sessions table is known to be missing/unreachable, so a
     * missing migration does not log a warning on every authenticated request.
     */
    private static bool $tableMissing = false;

    /**
     * @return array{token: string, expires_in: int, expires_at: int, jti: string}
     */
    public static function issueForUser(object $user, ?Request $request = null): array
    {
        $issued = JwtService::issue([
            'sub' => (string) $user->id,
            'name' => $user->name ?? null,
            'username' => $user->username ?? null,
            'email' => $user->email ?? null,
            'role_id' => isset($user->role_id) ? (int) $user->role_id : null,
        ]);

        self::store($user, $issued, $request);

        return $issued;
    }

    /**
     * @param array{token: string, expires_in: int, expires_at: int, jti: string} $issued
     */
    private static function store(object $user, array $issued, ?Request $request): void
    {
        try {
            Db::table('jwt_sessions')->insert([
                'user_id' => (int) $user->id,
                'jti' => $issued['jti'],
                'user_agent' => $request !== null
                    ? substr((string) $request->header('user-agent', ''), 0, 255)
                    : null,
                'ip' => $request?->getRealIp(),
                'created_at' => date('Y-m-d H:i:s'),
                'last_used_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', $issued['expires_at']),
            ]);
        } catch (Throwable $exception) {
            self::$tableMissing = true;
            AppLog::event('warning', 'auth.session_tracking_unavailable', [
                'error_message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Returns the error code when the session must be rejected.
     */
    public static function assertActive(array $claims): ?ErrorCode
    {
        $jti = (string) ($claims['jti'] ?? '');

        if ($jti === '') {
            return ErrorCode::AuthTokenInvalid;
        }

        $session = self::findByJti($jti);

        if ($session === null) {
            return null;
        }

        if (($session->revoked_at ?? null) !== null) {
            return ErrorCode::AuthTokenRevoked;
        }

        $expiresAt = strtotime((string) ($session->expires_at ?? ''));

        if ($expiresAt !== false && $expiresAt <= time()) {
            return ErrorCode::AuthTokenInvalid;
        }

        self::touch($session);

        return null;
    }

    public static function findByJti(string $jti): ?object
    {
        if (self::$tableMissing) {
            return null;
        }

        try {
            return Db::table('jwt_sessions')->where('jti', $jti)->first();
        } catch (Throwable $exception) {
            self::$tableMissing = true;
            AppLog::event('warning', 'auth.session_lookup_failed', [
                'error_message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @return array{token: string, expires_in: int, expires_at: int, jti: string}
     */
    public static function rotate(object $user, ?Request $request, ?string $currentJti): array
    {
        if ($currentJti !== null && $currentJti !== '') {
            self::revokeJti($currentJti, 'rotated');
        }

        return self::issueForUser($user, $request);
    }

    public static function revokeJti(string $jti, string $reason = 'logout'): void
    {
        if (self::$tableMissing) {
            return;
        }

        try {
            Db::table('jwt_sessions')
                ->where('jti', $jti)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => date('Y-m-d H:i:s'),
                    'revoked_reason' => $reason,
                ]);
        } catch (Throwable $exception) {
            AppLog::event('warning', 'auth.session_revoke_failed', [
                'reason' => $reason,
                'error_message' => $exception->getMessage(),
            ]);
        }
    }

    public static function revokeAll(int $userId, string $reason = 'logout_all'): int
    {
        if (self::$tableMissing) {
            return 0;
        }

        try {
            return Db::table('jwt_sessions')
                ->where('user_id', $userId)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => date('Y-m-d H:i:s'),
                    'revoked_reason' => $reason,
                ]);
        } catch (Throwable $exception) {
            AppLog::event('warning', 'auth.session_revoke_all_failed', [
                'user_id' => $userId,
                'error_message' => $exception->getMessage(),
            ]);

            return 0;
        }
    }

    public static function revokeSession(int $userId, int $sessionId, string $reason = 'device_revoked'): bool
    {
        if (self::$tableMissing) {
            return false;
        }

        try {
            $session = Db::table('jwt_sessions')
                ->where('id', $sessionId)
                ->where('user_id', $userId)
                ->first();
        } catch (Throwable) {
            return false;
        }

        if (!$session) {
            return false;
        }

        try {
            Db::table('jwt_sessions')
                ->where('id', $sessionId)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => date('Y-m-d H:i:s'),
                    'revoked_reason' => $reason,
                ]);
        } catch (Throwable) {
            return false;
        }

        return true;
    }

    /**
     * @return list<array<string,mixed>>
     */
    public static function sessionsFor(int $userId, ?string $currentJti = null): array
    {
        if (self::$tableMissing) {
            return [];
        }

        try {
            $rows = Db::table('jwt_sessions')
                ->where('user_id', $userId)
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get();
        } catch (Throwable) {
            return [];
        }

        $sessions = [];

        foreach ($rows as $row) {
            $sessions[] = [
                'id' => (int) $row->id,
                'ip' => $row->ip,
                'user_agent' => $row->user_agent,
                'created_at' => $row->created_at,
                'last_used_at' => $row->last_used_at,
                'expires_at' => $row->expires_at,
                'revoked_at' => $row->revoked_at,
                'current' => $currentJti !== null && $row->jti === $currentJti,
                'active' => $row->revoked_at === null
                    && strtotime((string) $row->expires_at) > time(),
            ];
        }

        return $sessions;
    }

    private static function touch(object $session): void
    {
        if (self::$tableMissing) {
            return;
        }

        $lastUsed = $session->last_used_at !== null ? strtotime((string) $session->last_used_at) : false;

        if ($lastUsed !== false && $lastUsed > time() - 60) {
            return;
        }

        try {
            Db::table('jwt_sessions')
                ->where('id', $session->id)
                ->update(['last_used_at' => date('Y-m-d H:i:s')]);
        } catch (Throwable) {
            // Best effort: a stale last_used_at is not a security problem.
        }
    }
}
