<?php

declare(strict_types=1);

namespace app\middleware;

use app\support\ApiResponse;
use app\support\ErrorCode;
use FastRoute\Dispatcher;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;
use Webman\Route;

/**
 * Returns JSON for unknown /api/* paths instead of letting sayagi's page
 * fallback render an HTML 404. Also normalizes method-not-allowed responses.
 */
final class ApiNotFoundMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        $path = trim($request->path(), '/');

        if ($path !== 'api' && !str_starts_with($path, 'api/')) {
            return $handler($request);
        }

        $result = Route::dispatch($request->method(), '/' . $path);

        if ($result[0] === Dispatcher::NOT_FOUND) {
            return ApiResponse::fail(ErrorCode::ApiEndpointNotFound);
        }

        if ($result[0] === Dispatcher::METHOD_NOT_ALLOWED) {
            return ApiResponse::fail(ErrorCode::ApiMethodNotAllowed)
                ->withHeader('Allow', implode(', ', $result[1]));
        }

        return $handler($request);
    }
}
