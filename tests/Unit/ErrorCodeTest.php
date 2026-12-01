<?php

declare(strict_types=1);

namespace Tests\Unit;

use app\support\ErrorCatalog;
use app\support\ErrorCode;
use PHPUnit\Framework\TestCase;

final class ErrorCodeTest extends TestCase
{
    public function testEveryCodeFollowsTheDocumentedFormat(): void
    {
        foreach (ErrorCode::cases() as $code) {
            self::assertMatchesRegularExpression(
                '/^SBZ-[A-Z]+-\d{3}$/',
                $code->value,
                'Kode tidak sesuai format SBZ-DOMAIN-NNN: ' . $code->value,
            );
        }
    }

    public function testEveryCodeHasClientSafeMetadata(): void
    {
        $levels = ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'];

        foreach (ErrorCode::cases() as $code) {
            self::assertGreaterThanOrEqual(400, $code->httpStatus());
            self::assertLessThanOrEqual(599, $code->httpStatus());
            self::assertNotSame('', $code->message());
            self::assertNotSame('', $code->cause());
            self::assertNotEmpty($code->troubleshooting());
            self::assertContains($code->logLevel(), $levels);

            foreach ($code->troubleshooting() as $step) {
                self::assertNotSame('', $step);
            }

            $array = $code->toArray();
            self::assertSame($code->value, $array['code']);
            self::assertSame($code->httpStatus(), $array['status']);
            self::assertArrayHasKey('troubleshooting', $array);
        }
    }

    public function testRetryableCodesExposeRetryAfter(): void
    {
        self::assertNotNull(ErrorCode::AuthTooManyAttempts->retryAfter());
        self::assertNotNull(ErrorCode::RateLimited->retryAfter());
        self::assertNull(ErrorCode::SystemError->retryAfter());
    }

    public function testGeneratedArtifactsAreInSync(): void
    {
        $basePath = dirname(__DIR__, 2);

        self::assertSame(
            [],
            ErrorCatalog::stale($basePath),
            'Jalankan `php webman error:catalog` dan commit docs/ERROR_CODES.md + error-catalog.generated.ts.',
        );
    }

    public function testCatalogContainsEveryCode(): void
    {
        $markdown = ErrorCatalog::markdown();
        $typescript = ErrorCatalog::typescript();

        foreach (ErrorCode::cases() as $code) {
            self::assertStringContainsString($code->value, $markdown);
            self::assertStringContainsString($code->value, $typescript);
        }
    }
}
