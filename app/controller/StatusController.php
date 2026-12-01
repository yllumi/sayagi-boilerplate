<?php

declare(strict_types=1);

namespace app\controller;

use app\support\ErrorCode;
use app\support\ErrorPage;
use app\support\Feature;
use app\support\HealthChecks;
use app\support\Maintenance;
use support\Response;

/**
 * Public status page: dependency health, maintenance state, and support paths.
 */
final class StatusController
{
    public function index()
    {
        if (!Feature::enabled('status_page')) {
            return ErrorPage::response(ErrorCode::PageNotFound);
        }

        $health = HealthChecks::run(true);
        $appName = (string) config('app.name', 'Sayagi Svelte');
        $environment = (string) config('app.env', 'production');
        $version = (string) config('app.version', '0.0.0');
        $support = (array) config('ops.support', []);
        $maintenance = Maintenance::active();
        $checkedAt = date(DATE_ATOM);

        ob_start();
        include dirname(__DIR__, 2) . '/app/view/status.php';
        $html = (string) ob_get_clean();

        return new Response(200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'no-store',
        ], $html);
    }
}
