<?php

use app\controller\Api\AuditLogController;
use app\controller\Api\AuthController;
use app\controller\Api\FeaturesController;
use app\controller\Api\HealthController as ApiHealthController;
use app\controller\Api\MeController;
use app\controller\Api\OpenApiController;
use app\controller\HealthController;
use app\controller\StatusController;
use app\middleware\ApiAuthMiddleware;
use app\support\ApiResponse;
use app\support\ErrorCode;
use Webman\Route;

// Uptime/readiness probes and the public status page. These bypass maintenance.
Route::get('/health', [HealthController::class, 'live']);
Route::get('/health/ready', [HealthController::class, 'ready']);
Route::get('/status', [StatusController::class, 'index']);

Route::get('/api/health', [ApiHealthController::class, 'index']);
Route::get('/api/features', [FeaturesController::class, 'index']);
Route::get('/api/openapi.json', [OpenApiController::class, 'show']);
Route::post('/api/auth/login', [AuthController::class, 'login']);

Route::group('/api', function () {
    Route::get('/auth/me', [MeController::class, 'show']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);
    Route::get('/auth/sessions', [AuthController::class, 'sessions']);
    Route::delete('/auth/sessions/{id}', [AuthController::class, 'revokeSession']);
    Route::get('/audit-logs', [AuditLogController::class, 'index']);
})->middleware([ApiAuthMiddleware::class]);

Route::any('/api', function () {
    return ApiResponse::fail(ErrorCode::ApiEndpointNotFound);
});

// Unknown /api/* paths are answered by ApiNotFoundMiddleware before sayagi's
// page fallback, so explicit and plugin API routes are never shadowed.

Route::get('/spa', function () {
    return redirect('/spa/');
});

Route::get('/spa/', function () {
    $file = public_path('spa/index.html');

    if (!is_file($file)) {
        return response(
            '<h1>Frontend belum dibuild</h1>'
            . '<p>Jalankan <code>npm --prefix frontend install</code> lalu <code>npm --prefix frontend run build</code>.</p>',
            503,
            ['Content-Type' => 'text/html; charset=utf-8'],
        );
    }

    return response((string) file_get_contents($file), 200, [
        'Content-Type' => 'text/html; charset=utf-8',
    ]);
});

// The bundled Framework7 example uses hash-style URLs (#!/dashboard/). Plain
// paths are redirected into that form so old links keep working. A daisyUI
// history-router variant must replace this redirect with an SPA shell fallback.
Route::get('/spa/{path:.+}', function (string $path) {
    $target = trim($path, '/');

    if ($target === '') {
        return redirect('/spa/');
    }

    return redirect('/spa/#!/' . $target . (str_contains($target, '.') ? '' : '/'));
});
