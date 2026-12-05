<?php

declare(strict_types=1);

namespace support;

/**
 * `composer dev` runner: Webman and the SvelteKit (Vite) dev server in one terminal.
 */
final class Dev
{
    public static function run($event = null): void
    {
        $root = dirname(__DIR__);
        $npm = PHP_OS_FAMILY === 'Windows' ? 'npm.cmd' : 'npm';

        if (!is_dir($root . '/frontend/node_modules')) {
            fwrite(STDERR, "[dev] frontend/node_modules belum ada; menjalankan npm install...\n");
            $exitCode = self::runForeground(
                [$npm, '--prefix', 'frontend', 'install', '--no-audit', '--no-fund'],
                $root,
            );

            if ($exitCode !== 0) {
                fwrite(STDERR, "[dev] npm install gagal.\n");
                exit($exitCode);
            }
        }

        $commands = [
            'webman' => [PHP_BINARY, 'start.php', 'start'],
            'vite' => [$npm, '--prefix', 'frontend', 'run', 'dev'],
        ];

        $processes = [];

        foreach ($commands as $name => $command) {
            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $process = proc_open($command, $descriptors, $pipes, $root);

            if (!is_resource($process)) {
                fwrite(STDERR, "[dev] gagal menjalankan {$name}.\n");
                continue;
            }

            fclose($pipes[0]);
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);

            $processes[$name] = ['process' => $process, 'pipes' => $pipes];
            echo '[dev] ' . $name . ': ' . implode(' ', $command) . PHP_EOL;
        }

        if ($processes === []) {
            exit(1);
        }

        if (function_exists('pcntl_async_signals')) {
            pcntl_async_signals(true);

            $stop = static function () use (&$processes): void {
                self::stopAll($processes);
                exit(130);
            };

            pcntl_signal(SIGINT, $stop);
            pcntl_signal(SIGTERM, $stop);
        }

        while (true) {
            $read = [];

            foreach ($processes as $data) {
                foreach ([1, 2] as $index) {
                    if (!feof($data['pipes'][$index])) {
                        $read[] = $data['pipes'][$index];
                    }
                }
            }

            if ($read !== []) {
                $write = null;
                $except = null;

                if (@stream_select($read, $write, $except, 0, 200_000) > 0) {
                    foreach ($read as $pipe) {
                        $chunk = fread($pipe, 8192);

                        if ($chunk === false || $chunk === '') {
                            continue;
                        }

                        [$name, $stream] = self::locatePipe($processes, $pipe);
                        fwrite($stream === 1 ? STDOUT : STDERR, self::prefix($name, $chunk));
                    }
                }
            }

            foreach ($processes as $name => $data) {
                $status = proc_get_status($data['process']);

                if ($status['running']) {
                    continue;
                }

                self::drain($name, $data['pipes']);
                proc_close($data['process']);
                unset($processes[$name]);

                echo PHP_EOL . '[dev] ' . $name . ' berhenti (exit ' . $status['exitcode'] . ').' . PHP_EOL;
                self::stopAll($processes);
                exit((int) $status['exitcode']);
            }
        }
    }

    /**
     * @param array<string, array{process: resource, pipes: array<int, resource>}> $processes
     * @return array{0: string, 1: int}
     */
    private static function locatePipe(array $processes, $pipe): array
    {
        foreach ($processes as $name => $data) {
            foreach ([1, 2] as $index) {
                if ($data['pipes'][$index] === $pipe) {
                    return [$name, $index];
                }
            }
        }

        return ['dev', 1];
    }

    private static function prefix(string $name, string $chunk): string
    {
        return preg_replace('/^(?=.)/m', '[' . $name . '] ', $chunk) ?? $chunk;
    }

    /**
     * @param array<int, resource> $pipes
     */
    private static function drain(string $name, array $pipes): void
    {
        foreach ([1, 2] as $index) {
            if (!isset($pipes[$index]) || !is_resource($pipes[$index])) {
                continue;
            }

            $chunk = stream_get_contents($pipes[$index]);

            if (is_string($chunk) && $chunk !== '') {
                fwrite($index === 1 ? STDOUT : STDERR, self::prefix($name, $chunk));
            }

            fclose($pipes[$index]);
        }
    }

    /**
     * @param array<string, array{process: resource, pipes: array<int, resource>}> $processes
     */
    private static function stopAll(array $processes): void
    {
        foreach ($processes as $data) {
            if (is_resource($data['process'])) {
                @proc_terminate($data['process'], 15);
            }
        }

        usleep(300_000);

        foreach ($processes as $data) {
            if (is_resource($data['process'])) {
                $status = proc_get_status($data['process']);

                if ($status['running']) {
                    @proc_terminate($data['process'], 9);
                }

                @proc_close($data['process']);
            }
        }
    }

    /**
     * @param list<string> $command
     */
    private static function runForeground(array $command, string $cwd): int
    {
        $process = proc_open($command, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $cwd);

        return is_resource($process) ? (int) proc_close($process) : 1;
    }
}
