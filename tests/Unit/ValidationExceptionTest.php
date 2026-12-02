<?php

declare(strict_types=1);

namespace Tests\Unit;

use app\exception\ValidationException;
use PHPUnit\Framework\TestCase;
use Webman\Http\Request;

final class ValidationExceptionTest extends TestCase
{
    public function testRendersTheApiErrorEnvelope(): void
    {
        $request = new Request(
            "POST /api/auth/login HTTP/1.1\r\n"
            . "Host: localhost\r\n"
            . "Content-Type: application/json\r\n"
            . "Accept: application/json\r\n\r\n"
            . '{}',
        );

        $response = (new ValidationException('Username/email wajib diisi.', 400))->render($request);

        self::assertNotNull($response);
        self::assertSame(422, $response->getStatusCode());

        $payload = json_decode($response->rawBody(), true);

        self::assertSame('SBZ-VALIDATION-001', $payload['code']);
        self::assertSame('Username/email wajib diisi.', $payload['message']);
        self::assertArrayHasKey('trace_id', $payload);
    }

    public function testFallsBackForHtmlPages(): void
    {
        $request = new Request("GET /dashboard HTTP/1.1\r\nHost: localhost\r\n\r\n");

        self::assertNull((new ValidationException('Invalid.'))->render($request));
    }
}
