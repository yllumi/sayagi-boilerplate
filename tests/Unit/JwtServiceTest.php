<?php

declare(strict_types=1);

namespace Tests\Unit;

use app\service\JwtService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class JwtServiceTest extends TestCase
{
    private string $previousSecret;

    protected function setUp(): void
    {
        $this->previousSecret = (string) (getenv('JWT_SECRET') ?: '');
        putenv('JWT_SECRET=' . str_repeat('a', 64));
    }

    protected function tearDown(): void
    {
        putenv($this->previousSecret === '' ? 'JWT_SECRET' : 'JWT_SECRET=' . $this->previousSecret);
    }

    public function testIssuesAndDecodesToken(): void
    {
        $result = JwtService::issue([
            'sub' => '42',
            'username' => 'admin',
        ]);

        self::assertArrayHasKey('token', $result);
        self::assertSame(JwtService::ttl(), $result['expires_in']);
        self::assertIsInt($result['expires_at']);

        $claims = JwtService::decode($result['token']);

        self::assertSame('42', $claims['sub']);
        self::assertSame('admin', $claims['username']);
        self::assertArrayHasKey('jti', $claims);
        self::assertArrayHasKey('iat', $claims);
        self::assertArrayHasKey('exp', $claims);
    }

    public function testRejectsTokenWithDifferentSecret(): void
    {
        $token = JwtService::issue(['sub' => '1'])['token'];

        putenv('JWT_SECRET=' . str_repeat('b', 64));

        $this->expectException(\Throwable::class);

        JwtService::decode($token);
    }

    public function testRejectsShortSecret(): void
    {
        putenv('JWT_SECRET=too-short');
        putenv('APP_KEY');

        $this->expectException(RuntimeException::class);

        JwtService::secret();
    }

    public function testUsesAppKeyWhenJwtSecretIsEmpty(): void
    {
        putenv('JWT_SECRET');
        putenv('APP_KEY=' . str_repeat('c', 64));

        self::assertSame(str_repeat('c', 64), JwtService::secret());

        putenv('APP_KEY');
    }
}
