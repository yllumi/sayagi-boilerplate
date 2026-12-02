<?php

declare(strict_types=1);

namespace Tests\Unit;

use app\validation\AuthValidator;
use PHPUnit\Framework\TestCase;

final class AuthValidatorTest extends TestCase
{
    public function testRequiresIdentifierAndPassword(): void
    {
        $validator = AuthValidator::make([])->withScene('login');

        self::assertTrue($validator->fails());

        $errors = $validator->errors()->toArray();

        self::assertArrayHasKey('username', $errors);
        self::assertArrayHasKey('password', $errors);
        self::assertSame('Username/email wajib diisi.', $errors['username'][0]);
        self::assertSame('Password wajib diisi.', $errors['password'][0]);
    }

    public function testAcceptsUsernameIdentifier(): void
    {
        $validator = AuthValidator::make([
            'username' => 'admin',
            'password' => 'secret',
        ])->withScene('login');

        self::assertFalse($validator->fails());
        self::assertSame('admin', $validator->validated()['username']);
    }

    public function testAcceptsEmailIdentifier(): void
    {
        $validator = AuthValidator::make([
            'email' => 'admin@example.com',
            'password' => 'secret',
        ])->withScene('login');

        self::assertFalse($validator->fails());
    }

    public function testRejectsInvalidEmail(): void
    {
        $validator = AuthValidator::make([
            'email' => 'not-an-email',
            'password' => 'secret',
        ])->withScene('login');

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('email', $validator->errors()->toArray());
    }

    public function testRejectsOverlongPassword(): void
    {
        $validator = AuthValidator::make([
            'username' => 'admin',
            'password' => str_repeat('a', 256),
        ])->withScene('login');

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('password', $validator->errors()->toArray());
    }
}
