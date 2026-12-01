<?php

/**
 * Friendly, dependency-free error page.
 *
 * @var \app\support\ErrorCode $errorCode
 * @var string $traceId
 * @var string|null $detail
 * @var string $appName
 * @var string $supportEmail
 * @var string $statusUrl
 */

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$status = $errorCode->httpStatus();
$statusUrl = $statusUrl !== '' ? $statusUrl : '/status';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= $e($status . ' — ' . $errorCode->title()) ?></title>
    <style>
        :root {
            color-scheme: light dark;
            --bg: #f7f7f5;
            --panel: #ffffff;
            --text: #171717;
            --muted: #6b7280;
            --line: #e5e7eb;
            --accent: #f97316;
            --accent-soft: #ffedd5;
            --code-bg: #f3f4f6;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #111111;
                --panel: #1b1b1b;
                --text: #f5f5f5;
                --muted: #a3a3a3;
                --line: #2e2e2e;
                --accent: #fb923c;
                --accent-soft: #2a1a0c;
                --code-bg: #141414;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: var(--bg);
            color: var(--text);
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            line-height: 1.6;
        }
        .card {
            width: min(520px, 100%);
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 32px;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .status {
            margin: 18px 0 0;
            font-size: 56px;
            line-height: 1;
            letter-spacing: -0.04em;
            font-weight: 800;
        }
        h1 {
            margin: 12px 0 8px;
            font-size: 20px;
            letter-spacing: -0.02em;
        }
        p { margin: 0 0 14px; color: var(--muted); }
        .meta {
            margin: 20px 0 0;
            padding: 14px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--code-bg);
            font-size: 13px;
        }
        .meta div + div { margin-top: 6px; }
        .meta code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            color: var(--accent);
            word-break: break-all;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            padding: 10px 18px;
            border-radius: 11px;
            border: 1px solid var(--line);
            color: inherit;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }
        .btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .btn:hover { opacity: 0.9; }
        footer { margin-top: 18px; font-size: 12px; color: var(--muted); }
    </style>
</head>
<body>
    <main class="card">
        <span class="badge"><?= $e($errorCode->value) ?></span>
        <div class="status"><?= $e((string) $status) ?></div>
        <h1><?= $e($errorCode->title()) ?></h1>
        <p><?= $e($errorCode->message()) ?></p>

        <?php if ($detail !== null && $detail !== ''): ?>
            <p><strong>Detail:</strong> <?= $e($detail) ?></p>
        <?php endif; ?>

        <div class="meta">
            <div>Kode error: <code><?= $e($errorCode->value) ?></code></div>
            <div>Trace ID: <code><?= $e($traceId) ?></code></div>
            <div>Waktu: <?= $e(date(DATE_ATOM)) ?></div>
        </div>

        <div class="actions">
            <a class="btn btn-primary" href="/">Beranda</a>
            <a class="btn" href="<?= $e($statusUrl) ?>">Status layanan</a>
            <a class="btn" href="">Coba lagi</a>
        </div>

        <footer>
            <?= $e($appName) ?> ·
            Sertakan kode error dan trace ID saat menghubungi support<?= $supportEmail !== '' ? ': ' . $e($supportEmail) : '.' ?>
        </footer>
    </main>
</body>
</html>
