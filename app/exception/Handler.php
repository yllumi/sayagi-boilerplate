<?php

namespace app\exception;

use app\support\ApiResponse;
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

        if ($path === 'api' || str_starts_with($path, 'api/')) {
            $status = $exception instanceof BusinessException ? 400 : 500;
            $message = config('app.debug')
                ? $exception->getMessage()
                : 'Terjadi kesalahan pada server.';

            return ApiResponse::error($message, $status);
        }

        return parent::render($request, $exception);
    }
}
