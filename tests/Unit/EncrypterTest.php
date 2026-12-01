<?php

declare(strict_types=1);

namespace Tests\Unit;

use app\support\Encrypter;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class EncrypterTest extends TestCase
{
    private string $previousKey;

    protected function setUp(): void
    {
        $this->previousKey = (string) (getenv('APP_KEY') ?: '');
        putenv('APP_KEY=' . str_repeat('k', 64));
    }

    protected function tearDown(): void
    {
        putenv($this->previousKey === '' ? 'APP_KEY' : 'APP_KEY=' . $this->previousKey);
    }

    public function testRoundTrip(): void
    {
        $plaintext = '081234567890 — data PII rahasia';
        $ciphertext = Encrypter::encrypt($plaintext);

        self::assertStringStartsWith('v1:', $ciphertext);
        self::assertStringNotContainsString($plaintext, $ciphertext);
        self::assertSame($plaintext, Encrypter::decrypt($ciphertext));
    }

    public function testCiphertextsAreNotDeterministic(): void
    {
        self::assertNotSame(Encrypter::encrypt('same'), Encrypter::encrypt('same'));
    }

    public function testTamperedCiphertextFails(): void
    {
        $ciphertext = Encrypter::encrypt('payload');
        $tampered = substr($ciphertext, 0, -2) . (str_ends_with($ciphertext, 'A') ? 'B' : 'A');

        $this->expectException(RuntimeException::class);

        Encrypter::decrypt($tampered);
    }

    public function testBlindIndexIsStableAndKeyed(): void
    {
        $first = Encrypter::blindIndex('081234567890');
        $second = Encrypter::blindIndex('081234567890');

        self::assertSame($first, $second);
        self::assertNotSame($first, Encrypter::blindIndex('081234567891'));
        self::assertSame(64, strlen($first));
    }

    public function testRejectsMissingKey(): void
    {
        putenv('APP_KEY');
        putenv('JWT_SECRET');

        $this->expectException(RuntimeException::class);

        Encrypter::encrypt('payload');
    }
}
