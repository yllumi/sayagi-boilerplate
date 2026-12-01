<?php

declare(strict_types=1);

namespace app\controller;

use app\support\ApiResponse;
use app\support\HealthChecks;
use support\Request;

/**
 * Public liveness (/health) and readiness (/health/ready) probes for uptime
 * monitors, load balancers, and Kubernetes.
 */
final class HealthController
{
    public function live(Request $request)
    {
        return ApiResponse::success(self::payload(false), 'OK', 200, [], ['Cache-Control' => 'no-store']);
    }

    public function ready(Request $request)
    {
        $health = HealthChecks::run(true);

        return ApiResponse::success(
            self::payload(true),
            $health['status'] === 'ok' ? 'OK' : 'Degraded',
            $health['status'] === 'ok' ? 200 : 503,
            [],
            ['Cache-Control' => 'no-store'],
        );
    }

    /**
     * @return array<string,mixed>
     */
    private static function payload(bool $deep): array
    {
        $health = HealthChecks::run($deep);

        return [
            'status' => $health['status'],
            'app' => config('app.name'),
            'env' => config('app.env'),
            'version' => config('app.version'),
            'time' => date(DATE_ATOM),
            'php' => PHP_VERSION,
            'checks' => $health['checks'],
        ];
    }
}
