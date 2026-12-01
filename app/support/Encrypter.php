<?php

declare(strict_types=1);

namespace app\support;

use RuntimeException;

/**
 * AES-256-GCM helper for data that must be encrypted at rest (PII, tokens
 * stored in app tables, etc.). The key is derived from APP_KEY, so rotating
 * APP_KEY invalidates existing ciphertexts — decrypt/re-encrypt before rotating.
 */
final class Encrypter
{
    private const CIPHER = 'aes-256-gcm';

    private const VERSION = 'v1';

    public static function encrypt(string $plaintext): string
    {
        $ivLength = openssl_cipher_iv_length(self::CIPHER);
        $iv = random_bytes($ivLength);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Enkripsi gagal.');
        }

        return self::VERSION . ':' . base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(string $payload): string
    {
        $parts = explode(':', $payload, 2);

        if (count($parts) !== 2 || $parts[0] !== self::VERSION) {
            throw new RuntimeException('Format ciphertext tidak dikenali.');
        }

        $raw = base64_decode($parts[1], true);

        if ($raw === false) {
            throw new RuntimeException('Ciphertext tidak valid.');
        }

        $ivLength = openssl_cipher_iv_length(self::CIPHER);
        $tagLength = 16;

        if (strlen($raw) <= $ivLength + $tagLength) {
            throw new RuntimeException('Ciphertext terlalu pendek.');
        }

        $iv = substr($raw, 0, $ivLength);
        $tag = substr($raw, $ivLength, $tagLength);
        $ciphertext = substr($raw, $ivLength + $tagLength);

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );

        if ($plaintext === false) {
            throw new RuntimeException('Dekripsi gagal: ciphertext rusak atau APP_KEY berbeda.');
        }

        return $plaintext;
    }

    /**
     * Deterministic hash for lookups on encrypted columns (blind index).
     */
    public static function blindIndex(string $value): string
    {
        return hash_hmac('sha256', $value, self::key());
    }

    private static function key(): string
    {
        return hash('sha256', self::secret(), true);
    }

    private static function secret(): string
    {
        $secret = (string) (getenv('APP_KEY') ?: getenv('JWT_SECRET') ?: '');

        if (strlen($secret) < 32) {
            throw new RuntimeException(
                'APP_KEY belum dikonfigurasi (minimal 32 karakter). Jalankan `composer setup`.',
            );
        }

        return $secret;
    }
}
