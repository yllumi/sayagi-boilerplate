<?php

use app\controller\Api\AuthController;
use app\controller\Api\HealthController;
use app\controller\Api\MeController;
use app\middleware\ApiAuthMiddleware;
use app\support\ApiResponse;
use Webman\Route;

Route::get('/api/health', [HealthController::class, 'index']);
Route::post('/api/auth/login', [AuthController::class, 'login']);

Route::group('/api', function () {
    Route::get('/auth/me', [MeController::class, 'show']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
})->middleware([ApiAuthMiddleware::class]);

Route::any('/api/{path:.+}', function () {
    return ApiResponse::error('Endpoint tidak ditemukan.', 404);
});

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

// Framework7 router uses hash-style URLs (#!/dashboard/). Plain paths are
// redirected into that form so old links keep working.
Route::get('/spa/{path:.+}', function (string $path) {
    $target = trim($path, '/');

    if ($target === '') {
        return redirect('/spa/');
    }

    return redirect('/spa/#!/' . $target . (str_contains($target, '.') ? '' : '/'));
});
