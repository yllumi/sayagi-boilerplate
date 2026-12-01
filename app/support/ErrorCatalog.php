<?php

declare(strict_types=1);

namespace app\support;

/**
 * Renders the error catalog from ErrorCode into user-facing artifacts.
 *
 * The PHP enum is the only source of truth. Both files below are generated:
 * - docs/ERROR_CODES.md
 * - frontend/src/lib/error-catalog.generated.ts
 */
final class ErrorCatalog
{
    public const MARKDOWN_PATH = 'docs/ERROR_CODES.md';

    public const TYPESCRIPT_PATH = 'frontend/src/lib/error-catalog.generated.ts';

    /**
     * @return list<ErrorCode>
     */
    public static function codes(): array
    {
        $codes = ErrorCode::cases();
        usort($codes, static fn (ErrorCode $a, ErrorCode $b): int => strcmp($a->value, $b->value));

        return $codes;
    }

    /**
     * @return array<string, array<string,mixed>>
     */
    public static function entries(): array
    {
        $entries = [];

        foreach (self::codes() as $code) {
            $entries[$code->value] = $code->toArray();
        }

        return $entries;
    }

    public static function find(string $code): ?array
    {
        $error = ErrorCode::tryFromCode($code);

        return $error?->toArray();
    }

    public static function markdown(): string
    {
        $lines = [
            '# Katalog Kode Error',
            '',
            '> Dokumen ini **dihasilkan otomatis** dari [`app/support/ErrorCode.php`](../app/support/ErrorCode.php).',
            '> Jangan edit manual. Setelah mengubah enum, jalankan:',
            '>',
            '> ```bash',
            '> php webman error:catalog',
            '> ```',
            '>',
            '> CI memverifikasi sinkronisasi dengan `php webman error:catalog --check`.',
            '',
            'Kode error dipakai di tiga tempat sekaligus: respons API (`code`), log terstruktur',
            '(`error_code`), dan halaman error. Formatnya `SBZ-<DOMAIN>-<NNN>`.',
            '',
            '## Ringkasan',
            '',
            '| Kode | HTTP | Level log | Judul | Pesan pengguna |',
            '| --- | --- | --- | --- | --- |',
        ];

        foreach (self::codes() as $code) {
            $lines[] = sprintf(
                '| `%s` | %d | `%s` | %s | %s |',
                $code->value,
                $code->httpStatus(),
                $code->logLevel(),
                self::escape($code->title()),
                self::escape($code->message()),
            );
        }

        $lines[] = '';
        $lines[] = '## Detail';

        foreach (self::codes() as $code) {
            $lines[] = '';
            $lines[] = sprintf('### `%s` — %s', $code->value, $code->title());
            $lines[] = '';
            $lines[] = sprintf('- **HTTP status:** `%d`', $code->httpStatus());
            $lines[] = sprintf('- **Level log:** `%s`', $code->logLevel());
            $lines[] = sprintf('- **Pesan ke pengguna:** %s', $code->message());
            $lines[] = sprintf('- **Penyebab:** %s', $code->cause());
            $lines[] = '- **Langkah troubleshooting:**';

            foreach ($code->troubleshooting() as $index => $step) {
                $lines[] = sprintf('  %d. %s', $index + 1, $step);
            }
        }

        return implode("\n", $lines) . "\n";
    }

    public static function typescript(): string
    {
        $json = json_encode(
            self::entries(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        return <<<TS
        /**
         * AUTO-GENERATED FILE — do not edit.
         *
         * Source: app/support/ErrorCode.php
         * Regenerate: php webman error:catalog
         * Verify: php webman error:catalog --check
         */
        export interface ErrorCatalogEntry {
          code: string
          title: string
          status: number
          message: string
          cause: string
          troubleshooting: string[]
          log_level: string
        }

        export const ERROR_CATALOG: Record<string, ErrorCatalogEntry> = {$json}

        TS;
    }

    public static function write(string $basePath): void
    {
        self::writeFile($basePath . '/' . self::MARKDOWN_PATH, self::markdown());
        self::writeFile($basePath . '/' . self::TYPESCRIPT_PATH, self::typescript());
    }

    /**
     * @return list<string> relative paths that are out of date
     */
    public static function stale(string $basePath): array
    {
        $stale = [];

        foreach ([
            self::MARKDOWN_PATH => self::markdown(),
            self::TYPESCRIPT_PATH => self::typescript(),
        ] as $path => $expected) {
            $absolute = $basePath . '/' . $path;

            if (!is_file($absolute) || file_get_contents($absolute) !== $expected) {
                $stale[] = $path;
            }
        }

        return $stale;
    }

    private static function writeFile(string $path, string $contents): void
    {
        $directory = dirname($path);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($path, $contents);
    }

    private static function escape(string $value): string
    {
        return str_replace('|', '\|', $value);
    }
}
