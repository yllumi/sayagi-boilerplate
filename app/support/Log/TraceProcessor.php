<?php

declare(strict_types=1);

namespace app\support\Log;

use app\support\TraceContext;

/**
 * Monolog processor that stamps every record with correlation metadata.
 *
 * Configured in config/log.php. It runs for framework logs too, so errors
 * raised deep inside Webman/Sayagi still carry the same trace_id.
 */
final class TraceProcessor
{
    public function __invoke(array $record): array
    {
        $app = function_exists('config') ? (array) config('app', []) : [];

        $timezone = (string) ($app['default_timezone'] ?? date_default_timezone_get());

        $record['datetime'] = $record['datetime']->setTimezone(new \DateTimeZone($timezone));
        $record['extra']['trace_id'] = TraceContext::peek();
        $record['extra']['app'] = (string) ($app['name'] ?? 'Sayagi Svelte');
        $record['extra']['env'] = (string) ($app['env'] ?? 'production');
        $record['extra']['version'] = (string) ($app['version'] ?? '0.0.0');

        return $record;
    }
}
