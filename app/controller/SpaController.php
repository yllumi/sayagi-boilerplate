<?php

declare(strict_types=1);

namespace app\controller;

use support\Request;
use support\Response;

/**
 * Serves the SvelteKit static build (adapter-static) from public/spa.
 *
 * The frontend uses SvelteKit's history router, so every client-side path must
 * receive the same app shell. Missing files are rejected earlier by
 * AssetNotFoundMiddleware; the check here keeps file-like paths out of the
 * shell when the middleware is bypassed.
 */
final class SpaController
{
    public function index(Request $request): Response
    {
        return $this->shell();
    }

    public function fallback(Request $request, string $path = ''): Response
    {
        if ($path !== '' && str_contains(basename($path), '.')) {
            return response('404 Not Found', 404, ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        return $this->shell();
    }

    private function shell(): Response
    {
        $file = public_path('spa/index.html');

        if (!is_file($file)) {
            return response(
                '<h1>Frontend belum dibuild</h1>'
                . '<p>Jalankan <code>npm --prefix frontend install</code> lalu '
                . '<code>npm --prefix frontend run build</code>.</p>',
                503,
                ['Content-Type' => 'text/html; charset=utf-8'],
            );
        }

        return response((string) file_get_contents($file), 200, [
            'Content-Type' => 'text/html; charset=utf-8',
        ]);
    }
}
