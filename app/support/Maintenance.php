<?php

declare(strict_types=1);

namespace app\support;

use support\Env;
use Webman\Http\Request;

/**
 * Maintenance mode shared by the middleware and the maintenance:* commands.
 *
 * Two switches are supported:
 * - MAINTENANCE_MODE=true in the environment (survives deploys)
 * - runtime/maintenance.json written by `php webman maintenance:on`
 */
final class Maintenance
{
    public const FLAG_FILE = 'maintenance.json';

    public static function active(): bool
    {
        if (Env::bool('MAINTENANCE_MODE', false)) {
            return true;
        }

        return is_file(self::flagPath());
    }

    public static function reason(): ?string
    {
        if (Env::bool('MAINTENANCE_MODE', false)) {
            return 'MAINTENANCE_MODE=true';
        }

        $flag = self::flagPath();

        if (!is_file($flag)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($flag), true);

        return is_array($data) && isset($data['started_at'])
            ? 'maintenance.json (' . $data['started_at'] . ')'
            : 'maintenance.json';
    }

    public static function enable(?string $note = null): void
    {
        $flag = self::flagPath();
        $directory = dirname($flag);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($flag, json_encode([
            'started_at' => date(DATE_ATOM),
            'started_by' => self::currentUser(),
            'note' => $note,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    }

    public static function disable(): void
    {
        $flag = self::flagPath();

        if (is_file($flag)) {
            unlink($flag);
        }
    }

    /**
     * Requests that must keep working while maintenance is active.
     */
    public static function bypasses(Request $request): bool
    {
        $path = trim($request->path(), '/');

        if ($path === 'health' || $path === 'health/ready' || $path === 'status') {
            return true;
        }

        $allowIps = function_exists('config') ? (array) config('ops.maintenance_allow_ips', []) : [];

        return $allowIps !== [] && in_array((string) $request->getRealIp(), $allowIps, true);
    }

    public static function flagPath(): string
    {
        return function_exists('runtime_path')
            ? runtime_path(self::FLAG_FILE)
            : dirname(__DIR__, 2) . '/runtime/' . self::FLAG_FILE;
    }

    private static function currentUser(): string
    {
        $user = getenv('USER') ?: getenv('USERNAME') ?: 'system';

        return (string) $user;
    }
}
