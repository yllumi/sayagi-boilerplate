<?php

declare(strict_types=1);

namespace app\support;

use support\Response;

/**
 * API authorization helper.
 *
 * Superadmin is a documented, audited concept: the role id configured in
 * config/security.php (default 1). Everything else goes through the sayagi
 * privilege map (`rolePrivileges()`), never a manual role comparison in views.
 */
final class Authorization
{
    /** @var array<int,array<string,list<string>>> */
    private static array $privilegeCache = [];

    public static function isSuper(?object $user): bool
    {
        if ($user === null || !isset($user->role_id)) {
            return false;
        }

        $superRoleId = function_exists('config')
            ? (int) config('security.super_role_id', 1)
            : 1;

        return (int) $user->role_id === $superRoleId;
    }

    /**
     * @return array<string,list<string>>
     */
    public static function privileges(?object $user): array
    {
        if ($user === null || !isset($user->role_id)) {
            return [];
        }

        $roleId = (int) $user->role_id;

        if (!isset(self::$privilegeCache[$roleId])) {
            self::$privilegeCache[$roleId] = function_exists('rolePrivileges')
                ? (array) rolePrivileges($roleId)
                : [];
        }

        return self::$privilegeCache[$roleId];
    }

    public static function allows(?object $user, string $privilege): bool
    {
        if ($user === null) {
            return false;
        }

        if (self::isSuper($user)) {
            return true;
        }

        $privileges = self::privileges($user);

        if (str_contains($privilege, '.')) {
            [$feature, $action] = explode('.', $privilege, 2);

            return in_array($action, $privileges[$feature] ?? [], true);
        }

        foreach ($privileges as $actions) {
            if (in_array($privilege, $actions, true)) {
                return true;
            }
        }

        return false;
    }

    public static function forbid(): Response
    {
        return ApiResponse::fail(ErrorCode::AuthzForbidden);
    }

    /**
     * Returns an error response when the privilege is missing, null otherwise.
     */
    public static function requirePrivilege(?object $user, string $privilege): ?Response
    {
        if (self::allows($user, $privilege)) {
            return null;
        }

        return self::forbid();
    }
}
