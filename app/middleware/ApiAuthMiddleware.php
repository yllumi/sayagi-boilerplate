<?php

namespace app\middleware;

use app\service\JwtService;
use app\service\TokenService;
use app\support\ApiResponse;
use app\support\ErrorCode;
use support\Db;
use Throwable;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

final class ApiAuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        if ($request->method() === 'OPTIONS') {
            return response('', 204);
        }

        $header = (string) $request->header('authorization', '');

        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return ApiResponse::fail(ErrorCode::AuthTokenMissing);
        }

        try {
            $claims = JwtService::decode(trim($matches[1]));
        } catch (Throwable) {
            return ApiResponse::fail(ErrorCode::AuthTokenInvalid);
        }

        $userId = (int) ($claims['sub'] ?? 0);

        if ($userId <= 0) {
            return ApiResponse::fail(ErrorCode::AuthTokenInvalid);
        }

        $sessionError = TokenService::assertActive($claims);

        if ($sessionError !== null) {
            return ApiResponse::fail($sessionError);
        }

        try {
            $user = Db::table(panelTable('users'))->where('id', $userId)->first();
        } catch (Throwable) {
            return ApiResponse::fail(ErrorCode::DatabaseUnavailable);
        }

        if (!$user) {
            return ApiResponse::fail(ErrorCode::AuthTokenInvalid);
        }

        if ((string) ($user->status ?? '') !== 'active') {
            return ApiResponse::fail(ErrorCode::AuthInactiveAccount);
        }

        if ($request instanceof \support\Request) {
            $request->user = $user;
            $request->jwt = $claims;
        }

        return $handler($request);
    }
}
