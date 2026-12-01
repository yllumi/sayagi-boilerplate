<?php

declare(strict_types=1);

namespace app\support;

/**
 * Renders a standalone HTML error page.
 *
 * It deliberately does not depend on Sayagi views or the database so it keeps
 * working when the panel itself is unavailable.
 */
final class ErrorPage
{
    public static function render(ErrorCode $code, ?string $traceId = null, ?string $detail = null): string
    {
        $errorCode = $code;
        $traceId = $traceId ?? TraceContext::id();
        $detail = $detail;
        $appName = function_exists('config')
            ? (string) config('app.name', 'Sayagi Svelte')
            : 'Sayagi Svelte';
        $support = function_exists('config') ? (array) config('ops.support', []) : [];
        $supportEmail = (string) ($support['email'] ?? '');
        $statusUrl = (string) ($support['status_url'] ?? '/status');

        ob_start();
        include dirname(__DIR__, 2) . '/app/view/errors/http.php';

        return (string) ob_get_clean();
    }

    public static function response(
        ErrorCode $code,
        ?string $traceId = null,
        ?string $detail = null,
        array $headers = [],
    ): \support\Response {
        return new \support\Response(
            $code->httpStatus(),
            [
                'Content-Type' => 'text/html; charset=utf-8',
                'Cache-Control' => 'no-store',
                'X-Request-Id' => $traceId ?? TraceContext::id(),
            ] + $headers,
            self::render($code, $traceId, $detail),
        );
    }
}
