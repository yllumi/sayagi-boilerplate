<?php

namespace app\controller\Api;

use app\support\ApiResponse;
use support\Db;
use support\Redis;
use support\Request;
use Throwable;

final class HealthController
{
    public function index(Request $request)
    {
        $checks = ['app' => 'ok'];

        if ($request->get('deep') === '1') {
            try {
                Db::select('SELECT 1');
                $checks['database'] = 'ok';
            } catch (Throwable) {
                $checks['database'] = 'error';
            }

            try {
                Redis::ping();
                $checks['redis'] = 'ok';
            } catch (Throwable) {
                $checks['redis'] = 'error';
            }
        }

        $healthy = !in_array('error', $checks, true);

        return ApiResponse::success([
            'status' => $healthy ? 'ok' : 'degraded',
            'app' => config('app.name'),
            'env' => config('app.env'),
            'version' => config('app.version'),
            'time' => date(DATE_ATOM),
            'php' => PHP_VERSION,
            'checks' => $checks,
        ], $healthy ? 'OK' : 'Degraded', $healthy ? 200 : 503);
    }
}
