<?php

declare(strict_types=1);

namespace app\exception;

use app\support\ApiResponse;
use app\support\AppLog;
use app\support\ErrorCode;
use app\support\ErrorPage;
use app\support\ErrorTracker;
use app\support\TraceContext;
use support\exception\Handler as BaseHandler;
use Throwable;
use Webman\Exception\BusinessException;
use Webman\Http\Request;
use Webman\Http\Response;

final class Handler extends BaseHandler
{
    public function render(Request $request, Throwable $exception): Response
    {
        $path = trim($request->path(), '/');
        $isApi = $path === 'api' || str_starts_with($path, 'api/');
        $traceId = TraceContext::id();

        AppLog::exception($exception, [
            'method' => $request->method(),
            'path' => '/' . $path,
            'ip' => $request->getRealIp(),
        ]);

        ErrorTracker::report($exception, [
            'method' => $request->method(),
            'path' => '/' . $path,
        ]);

        if ($isApi) {
            // Business exceptions keep the 400 status but never leak technical
            // details; use ApiResponse::fail($code, $userSafeMessage) instead.
            return ApiResponse::fail(
                $exception instanceof BusinessException
                    ? ErrorCode::ApiBadRequest
                    : ErrorCode::SystemError,
            )->withHeader('X-Request-Id', $traceId);
        }

        if ((bool) config('app.debug', false)) {
            return parent::render($request, $exception)->withHeader('X-Request-Id', $traceId);
        }

        return ErrorPage::response(ErrorCode::SystemError, $traceId);
    }
}
