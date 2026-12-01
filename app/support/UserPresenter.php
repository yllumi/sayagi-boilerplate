<?php

namespace app\support;

final class UserPresenter
{
    /**
     * Only expose fields that are safe for the SPA.
     */
    public static function make(object $user): array
    {
        return [
            'id' => (int) $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_url' => $user->avatar ?: null,
            'role_id' => $user->role_id !== null ? (int) $user->role_id : null,
            'status' => $user->status,
            'last_login' => $user->last_login,
            'created_at' => $user->created_at,
        ];
    }
}
