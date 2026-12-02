<?php

declare(strict_types=1);

namespace app\support;

use support\Db;
use support\Redis;
use Throwable;
use Webman\RedisQueue\Redis as RedisQueue;

/**
 * Dependency probes shared by /health, /health/ready, /api/health and /status.
 *
 * Liveness never touches dependencies; readiness checks everything the app
 * needs to serve traffic.
 */
final class HealthChecks
{
    /**
     * @return array{status: string, checks: array<string,string>}
     */
    public static function run(bool $deep = true): array
    {
        $checks = ['app' => 'ok'];

        if ($deep) {
            $checks['database'] = self::database();
            $checks['redis'] = self::redis();
            $checks['queue'] = self::queue();
            $checks['storage'] = self::storage();

            if (function_exists('config') && (bool) config('ops.health_disk_threshold', true)) {
                $checks['disk'] = self::disk();
            }
        }

        $healthy = !in_array('error', $checks, true);

        return [
            'status' => $healthy ? 'ok' : 'degraded',
            'checks' => $checks,
        ];
    }

    public static function database(): string
    {
        try {
            Db::select('SELECT 1');

            return 'ok';
        } catch (Throwable) {
            return 'error';
        }
    }

    public static function redis(): string
    {
        try {
            Redis::connection()->client()->ping();

            return 'ok';
        } catch (Throwable) {
            return 'error';
        }
    }

    public static function queue(): string
    {
        try {
            RedisQueue::connection()->ping();

            return 'ok';
        } catch (Throwable) {
            return 'error';
        }
    }

    public static function storage(): string
    {
        try {
            return is_writable(runtime_path())
                && is_writable(runtime_path('logs'))
                ? 'ok'
                : 'error';
        } catch (Throwable) {
            return 'error';
        }
    }

    public static function disk(): string
    {
        try {
            $free = @disk_free_space(runtime_path());

            if ($free === false) {
                return 'unknown';
            }

            return $free > 512 * 1024 * 1024 ? 'ok' : 'warning';
        } catch (Throwable) {
            return 'unknown';
        }
    }
}
