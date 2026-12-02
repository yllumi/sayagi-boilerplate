<?php

namespace app\middleware;

use support\Env;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

final class CorsMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        $path = trim($request->path(), '/');

        if ($path !== 'api' && !str_starts_with($path, 'api/')) {
            return $handler($request);
        }

        // The sayagi CMS API manages its own CORS/preflight and API-key headers.
        if ($path === 'api/v1' || str_starts_with($path, 'api/v1/')) {
            return $handler($request);
        }

        $origin = (string) $request->header('origin', '');
        $allowed = array_values(array_filter(array_map(
            'trim',
            explode(',', Env::string('CORS_ALLOWED_ORIGINS', 'http://localhost:5473')),
        )));

        $headers = [
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => 'Accept, Authorization, Content-Type, X-Requested-With, X-Request-Id',
            'Access-Control-Max-Age' => '86400',
        ];

        $allowAll = in_array('*', $allowed, true);

        if ($origin !== '' && ($allowAll || in_array($origin, $allowed, true))) {
            $headers['Access-Control-Allow-Origin'] = $origin;
            $headers['Vary'] = 'Origin';

            if (!$allowAll) {
                $headers['Access-Control-Allow-Credentials'] = 'true';
            }
        }

        if ($request->method() === 'OPTIONS') {
            return response('', 204)->withHeaders($headers);
        }

        return $handler($request)->withHeaders($headers);
    }
}
