<?php

declare(strict_types=1);

namespace app\support;

use Throwable;

/**
 * Thin wrapper around support\Log for structured application events.
 *
 * Every record carries the current trace_id (also injected globally by
 * TraceProcessor) plus an explicit event name. Never log secrets or raw
 * request bodies here.
 */
final class AppLog
{
    public static function event(string $level, string $event, array $context = []): void
    {
        if (!function_exists('config')) {
            return;
        }

        try {
            $logConfig = config('log', []);

            if (!is_array($logConfig) || !isset($logConfig['default'])) {
                return;
            }
        } catch (Throwable) {
            return;
        }

        try {
            $context['event'] = $event;
            $context['trace_id'] = TraceContext::id();

            \support\Log::log($level, $event, $context);
        } catch (Throwable) {
            // Logging must never break a request.
        }
    }

    public static function errorCode(ErrorCode $code, array $context = []): void
    {
        self::event($code->logLevel(), 'error.response', [
            'error_code' => $code->value,
            'http_status' => $code->httpStatus(),
            'error_title' => $code->title(),
        ] + $context);
    }

    public static function exception(Throwable $exception, array $context = []): void
    {
        self::event('error', 'exception.unhandled', [
            'exception' => $exception::class,
            'error_message' => $exception->getMessage(),
            'error_file' => $exception->getFile(),
            'error_line' => $exception->getLine(),
        ] + $context);
    }

    /**
     * Fields required by TraceProcessor. Kept public so tests can assert the
     * shared shape without duplicating it.
     *
     * @return array<string,mixed>
     */
    public static function baseContext(): array
    {
        $app = function_exists('config') ? (array) config('app', []) : [];

        return [
            'trace_id' => TraceContext::peek(),
            'app' => (string) ($app['name'] ?? 'Sayagi Svelte'),
            'env' => (string) ($app['env'] ?? 'production'),
            'version' => (string) ($app['version'] ?? '0.0.0'),
        ];
    }
}
