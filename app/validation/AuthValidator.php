<?php

declare(strict_types=1);

namespace app\validation;

use support\validation\Validator;

/**
 * Reusable validation rule set for the authentication endpoints.
 *
 * Rules and messages are merged by webman/validation (illuminate/validation).
 * Use AuthValidator::make($data)->withScene('login') for manual validation or
 * #[Validate(validator: AuthValidator::class, scene: 'login')] for attributes.
 */
final class AuthValidator extends Validator
{
    protected array $rules = [
        'username' => 'required_without:email|string|max:255',
        'email' => 'nullable|email|max:255',
        'password' => 'required|string|max:255',
    ];

    protected array $messages = [
        'username.required_without' => 'Username/email wajib diisi.',
        'username.string' => 'Username/email harus berupa teks.',
        'username.max' => 'Username/email maksimal 255 karakter.',
        'email.email' => 'Email harus berupa alamat email yang valid.',
        'email.max' => 'Email maksimal 255 karakter.',
        'password.required' => 'Password wajib diisi.',
        'password.string' => 'Password harus berupa teks.',
        'password.max' => 'Password maksimal 255 karakter.',
    ];

    protected array $attributes = [
        'username' => 'Username/email',
        'email' => 'Email',
        'password' => 'Password',
    ];

    protected array $scenes = [
        'login' => ['username', 'email', 'password'],
    ];
}
