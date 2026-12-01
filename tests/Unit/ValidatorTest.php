<?php

declare(strict_types=1);

namespace Tests\Unit;

use app\support\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testValidInputIsReturnedWithCasts(): void
    {
        $result = Validator::check([
            'username' => 'admin',
            'age' => '42',
            'score' => '9.5',
            'active' => 'false',
            'email' => 'admin@example.com',
        ], [
            'username' => 'required|string|max:255',
            'age' => 'integer',
            'score' => 'numeric',
            'active' => 'boolean',
            'email' => 'email',
        ]);

        self::assertSame([], $result['errors']);
        self::assertSame('admin', $result['data']['username']);
        self::assertSame(42, $result['data']['age']);
        self::assertSame(9.5, $result['data']['score']);
        self::assertFalse($result['data']['active']);
        self::assertSame('admin@example.com', $result['data']['email']);
    }

    public function testRequiredAndFormatErrorsUseFieldKeys(): void
    {
        $result = Validator::check([
            'email' => 'not-an-email',
        ], [
            'username' => 'required|string',
            'email' => 'email',
        ], ['username' => 'Username']);

        self::assertArrayHasKey('username', $result['errors']);
        self::assertSame('Username wajib diisi.', $result['errors']['username'][0]);
        self::assertArrayHasKey('email', $result['errors']);
        self::assertStringContainsString('email', $result['errors']['email'][0]);
        self::assertArrayNotHasKey('username', $result['data']);
    }

    public function testLengthInAndConfirmationRules(): void
    {
        $result = Validator::check([
            'password' => 'short',
            'password_confirmation' => 'different',
            'role' => 'owner',
        ], [
            'password' => 'min:8|confirmed',
            'role' => 'in:admin,staff',
        ]);

        self::assertArrayHasKey('password', $result['errors']);
        self::assertArrayHasKey('role', $result['errors']);
        self::assertStringContainsString('minimal 8', $result['errors']['password'][0]);
    }

    public function testMaxUsesLengthForStringRulesAndValueForNumericRules(): void
    {
        self::assertArrayHasKey(
            'username',
            Validator::check(['username' => '123456789'], ['username' => 'string|max:5'])['errors'],
        );

        self::assertSame(
            [],
            Validator::check(['username' => '12345'], ['username' => 'string|max:5'])['errors'],
        );

        self::assertArrayHasKey(
            'age',
            Validator::check(['age' => '200'], ['age' => 'integer|max:150'])['errors'],
        );
    }

    public function testEmptyOptionalFieldsAreSkipped(): void
    {
        $result = Validator::check(['nickname' => ''], ['nickname' => 'string|max:10']);

        self::assertSame([], $result['errors']);
        self::assertArrayNotHasKey('nickname', $result['data']);
    }
}
