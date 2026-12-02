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
use support\validation\ValidationException as BaseValidationException;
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

        $isValidation = $exception instanceof BaseValidationException;

        if (!$isValidation) {
            AppLog::exception($exception, [
                'method' => $request->method(),
                'path' => '/' . $path,
                'ip' => $request->getRealIp(),
            ]);

            ErrorTracker::report($exception, [
                'method' => $request->method(),
                'path' => '/' . $path,
            ]);
        }

        if ($isApi) {
            if ($isValidation) {
                return ApiResponse::fail(ErrorCode::ValidationFailed, $exception->getMessage())
                    ->withHeader('X-Request-Id', $traceId);
            }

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

        if ($isValidation) {
            AppLog::errorCode(ErrorCode::ValidationFailed, [
                'method' => $request->method(),
                'path' => '/' . $path,
                'error_message' => $exception->getMessage(),
            ]);

            return ErrorPage::response(
                ErrorCode::ValidationFailed,
                $traceId,
                $exception->getMessage(),
            );
        }

        return ErrorPage::response(ErrorCode::SystemError, $traceId);
    }
}
