<?php

declare(strict_types=1);

namespace app\middleware;

use app\support\AppLog;
use app\support\TraceContext;
use Throwable;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

/**
 * Assigns/propagates the request correlation id and logs one structured line
 * per request. Keep this middleware first so every other layer is traced.
 */
final class TraceMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        $traceId = TraceContext::start((string) $request->header('x-request-id', ''));
        $startedAt = microtime(true);
        $path = '/' . trim((string) $request->path(), '/');

        try {
            $response = $handler($request);
        } catch (Throwable $exception) {
            AppLog::event('error', 'http.failed', [
                'method' => $request->method(),
                'path' => $path,
                'duration_ms' => self::duration($startedAt),
                'ip' => $request->getRealIp(),
                'exception' => $exception::class,
                'error_message' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        $duration = self::duration($startedAt);
        $status = $response->getStatusCode();

        try {
            $response = $response->withHeader('X-Request-Id', $traceId);
            $response = $response->withHeader('X-Response-Time', $duration . 'ms');
        } catch (Throwable) {
            // Headers are a convenience; never fail the response for them.
        }

        if (self::shouldLog($path)) {
            AppLog::event(
                $status >= 500 ? 'error' : ($status >= 400 ? 'warning' : 'info'),
                'http.request',
                [
                    'method' => $request->method(),
                    'path' => $path,
                    'status' => $status,
                    'duration_ms' => $duration,
                    'ip' => $request->getRealIp(),
                    'user_id' => $request->user->id ?? null,
                ],
            );
        }

        return $response;
    }

    private static function duration(float $startedAt): int
    {
        return (int) round((microtime(true) - $startedAt) * 1000);
    }

    private static function shouldLog(string $path): bool
    {
        if ($path === '/') {
            return true;
        }

        return preg_match(
            '/\.(?:js|mjs|css|map|png|jpe?g|gif|svg|webp|ico|woff2?|ttf|eot|txt|xml|webmanifest)$/i',
            $path,
        ) !== 1;
    }
}
