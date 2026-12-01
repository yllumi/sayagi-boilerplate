<?php

namespace app\middleware;

use app\service\JwtService;
use app\support\ApiResponse;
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
            return ApiResponse::error('Token Bearer tidak ditemukan.', 401);
        }

        try {
            $claims = JwtService::decode(trim($matches[1]));
        } catch (Throwable) {
            return ApiResponse::error('Token tidak valid atau kedaluwarsa.', 401);
        }

        $userId = (int) ($claims['sub'] ?? 0);

        if ($userId <= 0) {
            return ApiResponse::error('Token tidak valid.', 401);
        }

        try {
            $user = Db::table(panelTable('users'))->where('id', $userId)->first();
        } catch (Throwable) {
            return ApiResponse::error('Database belum siap.', 503);
        }

        if (!$user || (string) ($user->status ?? '') !== 'active') {
            return ApiResponse::error('Akun tidak ditemukan atau tidak aktif.', 401);
        }

        $request->user = $user;
        $request->jwt = $claims;

        return $handler($request);
    }
}
