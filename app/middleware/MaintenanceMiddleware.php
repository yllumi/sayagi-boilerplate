<?php

declare(strict_types=1);

namespace app\middleware;

use app\support\ApiResponse;
use app\support\AppLog;
use app\support\ErrorCode;
use app\support\ErrorPage;
use app\support\Maintenance;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

/**
 * Blocks traffic while maintenance is active, except health checks, the status
 * page, and allow-listed IPs.
 */
final class MaintenanceMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        if (!Maintenance::active() || Maintenance::bypasses($request)) {
            return $handler($request);
        }

        $path = trim($request->path(), '/');

        AppLog::event('notice', 'maintenance.blocked', [
            'path' => '/' . $path,
            'ip' => $request->getRealIp(),
            'reason' => Maintenance::reason(),
        ]);

        if ($path === 'api' || str_starts_with($path, 'api/')) {
            return ApiResponse::fail(ErrorCode::Maintenance);
        }

        return ErrorPage::response(ErrorCode::Maintenance);
    }
}
