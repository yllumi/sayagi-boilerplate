<?php

declare(strict_types=1);

namespace app\controller\Api;

use app\support\ApiResponse;
use app\support\HealthChecks;
use support\Request;

final class HealthController
{
    public function index(Request $request)
    {
        $health = HealthChecks::run($request->get('deep') === '1');
        $healthy = $health['status'] === 'ok';

        return ApiResponse::success([
            'status' => $health['status'],
            'app' => config('app.name'),
            'env' => config('app.env'),
            'version' => config('app.version'),
            'time' => date(DATE_ATOM),
            'php' => PHP_VERSION,
            'checks' => $health['checks'],
        ], $healthy ? 'OK' : 'Degraded', $healthy ? 200 : 503);
    }
}
