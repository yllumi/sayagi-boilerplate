<?php

namespace app\middleware;

use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

/**
 * The sayagi page router is a Route::fallback scoped to app/pages, so a missing
 * static asset would otherwise render the home page with HTTP 200. Browsers
 * then try to execute that HTML as JavaScript/CSS. Return a real 404 instead.
 */
final class AssetNotFoundMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        $path = trim($request->path(), '/');

        if ($path !== '' && str_contains($path, '..')) {
            return response('404 Not Found', 404, ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        if ($path !== '' && !$this->isApi($path) && $this->looksLikeFile($path) && !is_file(public_path($path))) {
            return response('404 Not Found', 404, ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        return $handler($request);
    }

    private function isApi(string $path): bool
    {
        return $path === 'api' || str_starts_with($path, 'api/');
    }

    private function looksLikeFile(string $path): bool
    {
        $segment = basename($path);

        return $segment !== '' && str_contains($segment, '.') && !str_starts_with($segment, '.');
    }
}
