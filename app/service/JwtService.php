<?php

namespace app\service;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;

final class JwtService
{
    public const ALGORITHM = 'HS256';

    public const MIN_SECRET_LENGTH = 32;

    /**
     * @return array{token: string, expires_in: int, expires_at: int, jti: string}
     */
    public static function issue(array $claims): array
    {
        $now = time();
        $ttl = self::ttl();

        $payload = array_merge([
            'iss' => (string) (getenv('APP_URL') ?: 'http://localhost:8989'),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'jti' => bin2hex(random_bytes(8)),
        ], $claims);

        return [
            'token' => JWT::encode($payload, self::secret(), self::ALGORITHM),
            'expires_in' => $ttl,
            'expires_at' => (int) $payload['exp'],
            'jti' => (string) $payload['jti'],
        ];
    }

    /**
     * @throws \Throwable when the signature, expiry or claims are invalid
     */
    public static function decode(string $token): array
    {
        return (array) JWT::decode($token, new Key(self::secret(), self::ALGORITHM));
    }

    public static function ttl(): int
    {
        $ttl = (int) (getenv('JWT_TTL') ?: 3600);

        return $ttl > 0 ? $ttl : 3600;
    }

    public static function secret(): string
    {
        $secret = (string) (getenv('JWT_SECRET') ?: getenv('APP_KEY') ?: '');

        if (strlen($secret) < self::MIN_SECRET_LENGTH) {
            throw new RuntimeException(
                'JWT_SECRET atau APP_KEY belum dikonfigurasi (minimal '
                . self::MIN_SECRET_LENGTH . ' karakter). Jalankan `composer setup`.',
            );
        }

        return $secret;
    }
}
