<?php

declare(strict_types=1);

namespace app\controller\Api;

use app\service\AuditLogger;
use app\service\RateLimiter;
use app\service\TokenService;
use app\support\ApiResponse;
use app\support\ErrorCode;
use app\support\RequestInput;
use app\support\UserPresenter;
use app\validation\AuthValidator;
use support\Db;
use support\Request;
use Throwable;
use Yllumi\Sayagi\libraries\Phpass;

final class AuthController
{
    /**
     * A valid phpass hash for a random throwaway password. Checking it when the
     * user does not exist keeps login timing comparable, which avoids leaking
     * whether an account exists.
     */
    private const DUMMY_PASSWORD_HASH = '$P$B24C1LLFGKqnKMpbOt2L2wiNJeqQkq/';

    public function login(Request $request)
    {
        $input = array_filter(
            RequestInput::all($request),
            static fn (mixed $value): bool => $value !== '' && $value !== null,
        );

        $validator = AuthValidator::make($input)->withScene('login');

        if ($validator->fails()) {
            return ApiResponse::fail(
                ErrorCode::ValidationFailed,
                null,
                $validator->errors()->toArray(),
            );
        }

        $validated = $validator->validated();
        $login = trim((string) ($validated['username'] ?? $validated['email'] ?? ''));
        $password = (string) ($validated['password'] ?? '');

        if ($login === '') {
            return ApiResponse::fail(ErrorCode::ValidationFailed, null, [
                'username' => ['Username/email wajib diisi.'],
            ]);
        }
        $limits = $this->loginLimits($login, $request);

        foreach ($limits as $limit) {
            if (!$limit['allowed']) {
                AuditLogger::record('auth.login_blocked', [
                    'request' => $request,
                    'status' => 'failure',
                    'metadata' => ['identifier' => $login, 'retry_after' => $limit['retry_after']],
                ]);

                return ApiResponse::fail(ErrorCode::AuthTooManyAttempts)
                    ->withHeader('Retry-After', (string) $limit['retry_after']);
            }
        }

        try {
            $user = Db::table(panelTable('users'))
                ->where('username', $login)
                ->orWhere('email', $login)
                ->first();
        } catch (Throwable) {
            return ApiResponse::fail(ErrorCode::DatabaseUnavailable);
        }

        $phpass = new Phpass();
        $passwordMatches = $phpass->CheckPassword(
            $password,
            $user ? (string) $user->password : self::DUMMY_PASSWORD_HASH,
        );

        if (!$user || !$passwordMatches) {
            foreach ($limits as $limit) {
                RateLimiter::hit($limit['key'], $limit['decay']);
            }

            AuditLogger::record('auth.login_failed', [
                'request' => $request,
                'status' => 'failure',
                'metadata' => ['identifier' => $login, 'reason' => 'invalid_credentials'],
            ]);

            return ApiResponse::fail(ErrorCode::AuthInvalidCredentials);
        }

        if ((string) ($user->status ?? '') !== 'active') {
            AuditLogger::record('auth.login_failed', [
                'actor_id' => (int) $user->id,
                'request' => $request,
                'status' => 'failure',
                'metadata' => ['identifier' => $login, 'reason' => 'inactive'],
            ]);

            return ApiResponse::fail(ErrorCode::AuthInactiveAccount);
        }

        foreach ($limits as $limit) {
            RateLimiter::clear($limit['key']);
        }

        try {
            $issued = TokenService::issueForUser($user, $request);
        } catch (Throwable) {
            return ApiResponse::fail(ErrorCode::AuthJwtNotConfigured);
        }

        try {
            Db::table(panelTable('users'))->where('id', $user->id)->update([
                'last_login' => date('Y-m-d H:i:s'),
            ]);
            $user->last_login = date('Y-m-d H:i:s');
        } catch (Throwable) {
            // Login already succeeded; failing to record last_login is non-fatal.
        }

        AuditLogger::record('auth.login', [
            'actor_id' => (int) $user->id,
            'request' => $request,
            'metadata' => ['session_id' => $issued['jti']],
        ]);

        return ApiResponse::success(
            $this->tokenPayload($user, $issued),
            'Login berhasil.',
        );
    }

    public function refresh(Request $request)
    {
        $user = $request->user;
        $jti = (string) ($request->jwt['jti'] ?? '');

        if (!$user || $jti === '') {
            return ApiResponse::fail(ErrorCode::AuthRefreshNotAllowed);
        }

        try {
            $issued = TokenService::rotate($user, $request, $jti);
        } catch (Throwable) {
            return ApiResponse::fail(ErrorCode::AuthJwtNotConfigured);
        }

        AuditLogger::record('auth.refresh', [
            'actor_id' => (int) $user->id,
            'request' => $request,
            'metadata' => ['session_id' => $issued['jti']],
        ]);

        return ApiResponse::success($this->tokenPayload($user, $issued), 'Sesi diperbarui.');
    }

    public function logout(Request $request)
    {
        $user = $request->user;
        $jti = (string) ($request->jwt['jti'] ?? '');

        if ($jti !== '') {
            TokenService::revokeJti($jti, 'logout');
        }

        if ($user) {
            AuditLogger::record('auth.logout', [
                'actor_id' => (int) $user->id,
                'request' => $request,
                'metadata' => ['session_id' => $jti],
            ]);
        }

        return ApiResponse::success(null, 'Logout berhasil. Token sudah dicabut.');
    }

    public function logoutAll(Request $request)
    {
        $user = $request->user;

        if (!$user) {
            return ApiResponse::fail(ErrorCode::AuthTokenInvalid);
        }

        $revoked = TokenService::revokeAll((int) $user->id, 'logout_all');

        AuditLogger::record('auth.logout_all', [
            'actor_id' => (int) $user->id,
            'request' => $request,
            'metadata' => ['revoked' => $revoked],
        ]);

        return ApiResponse::success(
            ['revoked' => $revoked],
            'Semua sesi berhasil dicabut.',
        );
    }

    public function sessions(Request $request)
    {
        $user = $request->user;

        if (!$user) {
            return ApiResponse::fail(ErrorCode::AuthTokenInvalid);
        }

        $sessions = TokenService::sessionsFor((int) $user->id, (string) ($request->jwt['jti'] ?? ''));

        return ApiResponse::success($sessions, 'OK', 200, ['count' => count($sessions)]);
    }

    public function revokeSession(Request $request, string $id)
    {
        $user = $request->user;

        if (!$user) {
            return ApiResponse::fail(ErrorCode::AuthTokenInvalid);
        }

        if (!ctype_digit($id)) {
            return ApiResponse::fail(ErrorCode::AuthSessionNotFound);
        }

        if (!TokenService::revokeSession((int) $user->id, (int) $id)) {
            return ApiResponse::fail(ErrorCode::AuthSessionNotFound);
        }

        AuditLogger::record('auth.session_revoked', [
            'actor_id' => (int) $user->id,
            'request' => $request,
            'subject_type' => 'jwt_session',
            'subject_id' => $id,
        ]);

        return ApiResponse::success(['id' => (int) $id], 'Sesi dicabut.');
    }

    /**
     * @param array{token: string, expires_in: int, expires_at: int, jti: string} $issued
     * @return array<string,mixed>
     */
    private function tokenPayload(object $user, array $issued): array
    {
        return [
            'token' => $issued['token'],
            'token_type' => 'Bearer',
            'expires_in' => $issued['expires_in'],
            'expires_at' => $issued['expires_at'],
            'user' => UserPresenter::make($user),
        ];
    }

    /**
     * @return list<array{key: string, decay: int, allowed: bool, retry_after: int}>
     */
    private function loginLimits(string $login, Request $request): array
    {
        $maxAttempts = (int) config('security.login.max_attempts', 5);
        $decay = (int) config('security.login.decay_seconds', 900);
        $ipMaxAttempts = (int) config('security.login.ip_max_attempts', 30);
        $ip = (string) $request->getRealIp();

        $definitions = [
            ['key' => 'login:' . sha1(strtolower($login) . '|' . $ip), 'max' => $maxAttempts],
            ['key' => 'login-ip:' . sha1($ip), 'max' => $ipMaxAttempts],
        ];

        $limits = [];

        foreach ($definitions as $definition) {
            $state = RateLimiter::check($definition['key'], $definition['max'], $decay);
            $limits[] = [
                'key' => $definition['key'],
                'decay' => $decay,
                'allowed' => $state['allowed'],
                'retry_after' => $state['retry_after'],
            ];
        }

        return $limits;
    }
}
