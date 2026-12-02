<?php

declare(strict_types=1);

namespace Tests\Unit;

use app\middleware\CorsMiddleware;
use PHPUnit\Framework\TestCase;
use Webman\Http\Request;
use Webman\Http\Response;

final class CorsMiddlewareTest extends TestCase
{
    private string|false $previousOrigins;

    protected function setUp(): void
    {
        $this->previousOrigins = getenv('CORS_ALLOWED_ORIGINS');
        putenv('CORS_ALLOWED_ORIGINS=http://localhost:5473');
    }

    protected function tearDown(): void
    {
        if ($this->previousOrigins === false) {
            putenv('CORS_ALLOWED_ORIGINS');
        } else {
            putenv('CORS_ALLOWED_ORIGINS=' . $this->previousOrigins);
        }
    }

    public function testLeavesCmsApiCorsToCmsMiddleware(): void
    {
        $request = new Request(
            "GET /api/v1/articles HTTP/1.1\r\n"
            . "Host: localhost\r\n"
            . "Origin: http://localhost:5473\r\n\r\n",
        );

        $response = (new CorsMiddleware())->process($request, static fn () => new Response(200, [], 'ok'));

        self::assertSame('ok', $response->rawBody());
        self::assertNull($response->getHeader('Access-Control-Allow-Origin'));
    }

    public function testPassesCmsPreflightToTheInnerHandler(): void
    {
        $request = new Request(
            "OPTIONS /api/v1/articles HTTP/1.1\r\n"
            . "Host: localhost\r\n"
            . "Origin: http://localhost:5473\r\n"
            . "Access-Control-Request-Headers: x-api-key\r\n\r\n",
        );

        $response = (new CorsMiddleware())->process(
            $request,
            static fn () => (new Response(200, [], ''))->withHeaders(['X-Cms-Preflight' => '1']),
        );

        self::assertSame('1', $response->getHeader('X-Cms-Preflight'));
        self::assertNull($response->getHeader('Access-Control-Allow-Origin'));
    }

    public function testAddsAllowlistedCorsHeadersForRegularApiRoutes(): void
    {
        $request = new Request(
            "GET /api/auth/me HTTP/1.1\r\n"
            . "Host: localhost\r\n"
            . "Origin: http://localhost:5473\r\n\r\n",
        );

        $response = (new CorsMiddleware())->process($request, static fn () => new Response(200, [], 'ok'));

        self::assertSame('http://localhost:5473', $response->getHeader('Access-Control-Allow-Origin'));
        self::assertSame('true', $response->getHeader('Access-Control-Allow-Credentials'));
        self::assertSame('Origin', $response->getHeader('Vary'));
    }
}
