<?php

declare(strict_types=1);

namespace app\support;

use Throwable;

/**
 * Sends unhandled exceptions to a centralized error collector.
 *
 * Configure OPS_ERROR_WEBHOOK with any HTTP endpoint that accepts JSON
 * (Loki push proxy, Grafana, Alertmanager webhook, n8n, or a Sentry relay).
 * Empty value disables reporting; structured logs remain the primary trail.
 */
final class ErrorTracker
{
    public static function report(Throwable $exception, array $context = []): void
    {
        $webhook = function_exists('config') ? (string) config('ops.error_webhook', '') : '';

        if ($webhook === '') {
            return;
        }

        $environments = function_exists('config')
            ? (array) config('ops.error_webhook_environments', ['staging', 'production'])
            : ['staging', 'production'];

        $app = function_exists('config') ? (array) config('app', []) : [];

        if (!in_array((string) ($app['env'] ?? 'production'), $environments, true)) {
            return;
        }

        $payload = [
            'service' => (string) ($app['name'] ?? 'Sayagi Svelte'),
            'environment' => (string) ($app['env'] ?? 'production'),
            'version' => (string) ($app['version'] ?? '0.0.0'),
            'trace_id' => TraceContext::id(),
            'level' => 'error',
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => substr($exception->getTraceAsString(), 0, 4000),
            'occurred_at' => date(DATE_ATOM),
            'context' => $context,
        ];

        self::send($webhook, $payload);
    }

    /**
     * @param array<string,mixed> $payload
     */
    private static function send(string $webhook, array $payload): void
    {
        try {
            $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

            if ($body === false) {
                return;
            }

            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
                    'content' => $body,
                    'timeout' => 2,
                    'ignore_errors' => true,
                ],
            ]);

            @file_get_contents($webhook, false, $context);
        } catch (Throwable) {
            // Reporting must never break the response path.
        }
    }
}
