<?php

declare(strict_types=1);

namespace support;

/**
 * Project setup used by Composer's post-create-project-cmd and `composer setup`.
 *
 * The Webman installer wizard is intentionally not used: this starter always
 * targets Bahasa Indonesia, Asia/Jakarta, webman/console, webman/database and
 * webman/redis, with no validation package and no template engine.
 */
final class Setup
{
    public static function postCreate($event = null): void
    {
        self::execute($event, true);
    }

    public static function run($event = null): void
    {
        self::execute($event, false);
    }

    private static function execute($event, bool $isCreateProject): void
    {
        $root = dirname(__DIR__);
        $io = $event !== null && method_exists($event, 'getIO') ? $event->getIO() : null;

        self::ensureEnvFile($root, $io);
        self::ensureSecrets($root, $io);
        self::ensureRuntimeDirectories($root);

        if ($io === null || !$io->isInteractive()) {
            self::write($io, '<comment>Mode non-interaktif: langkah npm/migrasi/admin dilewati.</comment>');
            self::printNextSteps($root, $io);

            return;
        }

        self::write($io, '');
        self::write($io, '<info>Sayagi Svelte setup</info>');
        self::write($io, 'Lokasi: ' . $root);

        if (!is_dir($root . '/frontend/node_modules')) {
            if ($io->askConfirmation('Install dependency frontend (npm install) sekarang? [Y/n] ', true)) {
                self::runCommand([self::npm(), '--prefix', 'frontend', 'install', '--no-audit', '--no-fund'], $root, $io);
            }
        } elseif (!$isCreateProject) {
            if ($io->askConfirmation('Jalankan ulang npm install? [y/N] ', false)) {
                self::runCommand([self::npm(), '--prefix', 'frontend', 'install', '--no-audit', '--no-fund'], $root, $io);
            }
        }

        $runDatabase = $isCreateProject
            ? $io->askConfirmation('Jalankan migrasi + seeder database sekarang? [y/N] ', false)
            : $io->askConfirmation('Jalankan migrasi + seeder database sekarang? [Y/n] ', true);

        if ($runDatabase) {
            if (!self::hasWebmanCli($root)) {
                self::write($io, '<error>Launcher `webman` belum ada. Jalankan `composer install` lalu ulangi.</error>');
            } else {
                $migrate = self::runCommand([PHP_BINARY, 'webman', 'migrate', '-a'], $root, $io);
                $appMigrate = self::runCommand([
                    PHP_BINARY,
                    'vendor/bin/phinx',
                    'migrate',
                    '--configuration=config/migration.php',
                ], $root, $io);
                $seed = self::runCommand([PHP_BINARY, 'webman', 'db:seed', 'SayagiInitSeeder', 'sayagi'], $root, $io);

                if ($migrate === 0 && $appMigrate === 0 && $seed === 0) {
                    self::maybeCreateAdmin($root, $io, true);
                } else {
                    self::write($io, '<comment>Migrasi/seeder gagal; admin tidak dibuat.</comment>');
                }
            }
        } elseif (!$isCreateProject) {
            self::maybeCreateAdmin($root, $io, false);
        }

        self::printNextSteps($root, $io);
    }

    private static function ensureEnvFile(string $root, $io): void
    {
        $env = $root . '/.env';

        if (is_file($env)) {
            self::write($io, '<info>[setup]</info> .env sudah ada, tidak ditimpa.');
            return;
        }

        $example = $root . '/.env.example';

        if (!is_file($example)) {
            self::write($io, '<error>[setup]</error> .env.example tidak ditemukan.');
            return;
        }

        copy($example, $env);
        self::write($io, '<info>[setup]</info> Dibuat: .env dari .env.example');
    }

    private static function ensureSecrets(string $root, $io): void
    {
        $env = $root . '/.env';

        if (!is_file($env)) {
            return;
        }

        $contents = (string) file_get_contents($env);
        $changed = false;

        foreach (['APP_KEY', 'JWT_SECRET'] as $key) {
            $value = self::readEnvValue($contents, $key);

            if ($value !== null && strlen($value) >= 32) {
                continue;
            }

            $contents = self::writeEnvValue($contents, $key, bin2hex(random_bytes(32)));
            $changed = true;
            self::write($io, '<info>[setup]</info> ' . $key . ' dibuat.');
        }

        if ($changed) {
            file_put_contents($env, $contents);
        }
    }

    private static function ensureRuntimeDirectories(string $root): void
    {
        foreach ([
            'runtime',
            'runtime/logs',
            'runtime/sessions',
            'runtime/cache',
            'public/spa',
        ] as $directory) {
            $path = $root . '/' . $directory;

            if (!is_dir($path)) {
                mkdir($path, 0755, true);
            }
        }
    }

    private static function maybeCreateAdmin(string $root, $io, bool $databaseWasPrepared): void
    {
        $env = self::envValues($root);
        $password = (string) ($env['ADMIN_PASSWORD'] ?? '');

        if ($password === '') {
            if (!$io->askConfirmation('Buat user admin pertama sekarang? [y/N] ', false)) {
                return;
            }

            $password = (string) $io->askAndHideAnswer('Password admin (minimal 8 karakter): ');

            if (strlen($password) < 8) {
                self::write($io, '<error>Password minimal 8 karakter. Admin tidak dibuat.</error>');
                return;
            }
        }

        if (!$databaseWasPrepared) {
            if (!$io->askConfirmation('Database sudah dimigrasi dan diseed? [y/N] ', false)) {
                self::write($io, '<comment>Lewati pembuatan admin. Jalankan `composer setup` setelah database siap.</comment>');
                return;
            }
        }

        $name = trim((string) ($env['ADMIN_NAME'] ?? 'Administrator')) ?: 'Administrator';
        $username = trim((string) ($env['ADMIN_USERNAME'] ?? 'admin')) ?: 'admin';
        $email = trim((string) ($env['ADMIN_EMAIL'] ?? 'admin@example.com')) ?: 'admin@example.com';

        $exitCode = self::runCommand([
            PHP_BINARY,
            'webman',
            'sayagi:user:create',
            $name,
            $username,
            $email,
            $password,
            '--role=1',
            '--status=active',
        ], $root, $io);

        if ($exitCode === 0) {
            self::write($io, '<info>[setup]</info> Admin dibuat: ' . $username . ' (' . $email . ')');
        }
    }

    private static function printNextSteps(string $root, $io): void
    {
        $appUrl = self::envValues($root)['APP_URL'] ?? 'http://localhost:8989';

        self::write($io, '');
        self::write($io, '<info>Langkah berikutnya</info>');
        self::write($io, '  1. composer setup        # env, npm install, migrasi, admin');
        self::write($io, '  2. composer dev          # webman :8989 + sveltekit :5473');
        self::write($io, '  3. composer build        # build SvelteKit ke public/spa');
        self::write($io, '  4. Buka ' . $appUrl . '/spa/ (SPA) dan ' . $appUrl . '/panel (admin)');
        self::write($io, '');
    }

    private static function readEnvValue(string $contents, string $key): ?string
    {
        if (preg_match('/^' . preg_quote($key, '/') . '=(.*)$/m', $contents, $matches)) {
            return trim($matches[1], " \t\n\r\0\x0B\"'");
        }

        return null;
    }

    private static function writeEnvValue(string $contents, string $key, string $value): string
    {
        $line = $key . '=' . $value;

        if (preg_match('/^' . preg_quote($key, '/') . '=.*$/m', $contents)) {
            return (string) preg_replace('/^' . preg_quote($key, '/') . '=.*$/m', $line, $contents, 1);
        }

        return rtrim($contents, "\n") . "\n" . $line . "\n";
    }

    /**
     * @return array<string,string>
     */
    private static function envValues(string $root): array
    {
        $env = $root . '/.env';

        if (!is_file($env)) {
            return [];
        }

        $values = [];

        foreach (file($env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $values[trim($key)] = trim($value, " \t\n\r\0\x0B\"'");
        }

        return $values;
    }

    private static function hasWebmanCli(string $root): bool
    {
        return is_file($root . '/webman');
    }

    private static function npm(): string
    {
        return PHP_OS_FAMILY === 'Windows' ? 'npm.cmd' : 'npm';
    }

    /**
     * Run a command while streaming its output to the Composer IO.
     *
     * @param list<string> $command
     */
    private static function runCommand(array $command, string $cwd, $io): int
    {
        self::write($io, '<comment>$ ' . implode(' ', $command) . '</comment>');

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptors, $pipes, $cwd);

        if (!is_resource($process)) {
            self::write($io, '<error>Gagal menjalankan perintah.</error>');
            return 1;
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $exitCode = 1;

        while (true) {
            $status = proc_get_status($process);

            foreach ([1, 2] as $index) {
                $chunk = stream_get_contents($pipes[$index]);

                if (is_string($chunk) && $chunk !== '') {
                    fwrite($index === 1 ? STDOUT : STDERR, $chunk);
                }
            }

            if (!$status['running']) {
                $exitCode = (int) $status['exitcode'];
                break;
            }

            usleep(50_000);
        }

        foreach ([1, 2] as $index) {
            $chunk = stream_get_contents($pipes[$index]);

            if (is_string($chunk) && $chunk !== '') {
                fwrite($index === 1 ? STDOUT : STDERR, $chunk);
            }

            fclose($pipes[$index]);
        }

        proc_close($process);

        return $exitCode;
    }

    private static function write($io, string $message): void
    {
        if ($io !== null && method_exists($io, 'write')) {
            $io->write($message);
            return;
        }

        echo preg_replace('/<[^>]+>/', '', $message) . PHP_EOL;
    }
}
