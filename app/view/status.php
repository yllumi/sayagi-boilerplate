<?php

/**
 * Public status page.
 *
 * @var string $appName
 * @var string $environment
 * @var string $version
 * @var array{status: string, checks: array<string,string>} $health
 * @var array<string,string> $support
 * @var bool $maintenance
 * @var string $checkedAt
 */

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$ok = $health['status'] === 'ok' && !$maintenance;
$label = $maintenance ? 'Pemeliharaan' : ($ok ? 'Operasional' : 'Terganggu');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Status layanan — <?= $e($appName) ?></title>
    <style>
        :root {
            color-scheme: light dark;
            --bg: #f7f7f5;
            --panel: #ffffff;
            --text: #171717;
            --muted: #6b7280;
            --line: #e5e7eb;
            --ok: #16a34a;
            --warn: #d97706;
            --bad: #dc2626;
            --accent: #f97316;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #111111;
                --panel: #1b1b1b;
                --text: #f5f5f5;
                --muted: #a3a3a3;
                --line: #2e2e2e;
                --accent: #fb923c;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg);
            color: var(--text);
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            line-height: 1.6;
        }
        .shell { width: min(720px, calc(100% - 32px)); margin: 48px auto; }
        .card { background: var(--panel); border: 1px solid var(--line); border-radius: 18px; padding: 28px; }
        h1 { margin: 0 0 4px; font-size: 22px; letter-spacing: -0.02em; }
        .sub { margin: 0; color: var(--muted); font-size: 14px; }
        .pill { display: inline-flex; align-items: center; gap: 8px; margin: 18px 0 6px; padding: 6px 12px; border-radius: 999px; font-size: 13px; font-weight: 700; }
        .pill.ok { background: color-mix(in srgb, var(--ok) 14%, transparent); color: var(--ok); }
        .pill.bad { background: color-mix(in srgb, var(--bad) 14%, transparent); color: var(--bad); }
        .pill.maintenance { background: color-mix(in srgb, var(--warn) 16%, transparent); color: var(--warn); }
        .dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; font-size: 14px; }
        th, td { text-align: left; padding: 10px 0; border-top: 1px solid var(--line); }
        th { color: var(--muted); font-weight: 600; font-size: 12px; text-transform: uppercase; letter-spacing: 0.04em; }
        td:last-child { text-align: right; font-weight: 600; }
        .state-ok { color: var(--ok); }
        .state-error { color: var(--bad); }
        .state-warning, .state-unknown { color: var(--warn); }
        .meta { margin-top: 18px; color: var(--muted); font-size: 13px; }
        .meta a { color: var(--accent); }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
        .btn { display: inline-flex; padding: 9px 16px; border: 1px solid var(--line); border-radius: 10px; color: inherit; text-decoration: none; font-size: 14px; font-weight: 600; }
        .btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
    </style>
</head>
<body>
    <main class="shell">
        <div class="card">
            <h1>Status layanan</h1>
            <p class="sub"><?= $e($appName) ?> · <?= $e($environment) ?> · v<?= $e($version) ?></p>

            <?php if ($maintenance): ?>
                <div class="pill maintenance"><span class="dot"></span><?= $e($label) ?></div>
            <?php else: ?>
                <div class="pill <?= $ok ? 'ok' : 'bad' ?>"><span class="dot"></span><?= $e($label) ?></div>
            <?php endif; ?>

            <table>
                <thead>
                    <tr><th>Komponen</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php foreach ($health['checks'] as $name => $value): ?>
                    <tr>
                        <td><?= $e(ucfirst((string) $name)) ?></td>
                        <td class="state-<?= $e((string) $value) ?>"><?= $e((string) $value) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <p class="meta">
                Dicek pada <code><?= $e($checkedAt) ?></code>.
                Kode error dan trace ID pada halaman error bisa dicari di katalog error internal.
            </p>

            <?php if (!empty($support['email']) || !empty($support['url'])): ?>
                <p class="meta">
                    Butuh bantuan?
                    <?php if (!empty($support['email'])): ?>
                        Email <a href="mailto:<?= $e($support['email']) ?>"><?= $e($support['email']) ?></a>
                    <?php endif; ?>
                    <?php if (!empty($support['url'])): ?>
                        · <a href="<?= $e($support['url']) ?>">Pusat bantuan</a>
                    <?php endif; ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($support['terms_url']) || !empty($support['privacy_url'])): ?>
                <p class="meta">
                    <?php if (!empty($support['terms_url'])): ?>
                        <a href="<?= $e($support['terms_url']) ?>">Ketentuan layanan</a>
                    <?php endif; ?>
                    <?php if (!empty($support['privacy_url'])): ?>
                        · <a href="<?= $e($support['privacy_url']) ?>">Kebijakan privasi</a>
                    <?php endif; ?>
                </p>
            <?php endif; ?>

            <div class="actions">
                <a class="btn btn-primary" href="/">Beranda</a>
                <a class="btn" href="/spa/">Aplikasi</a>
                <a class="btn" href="/panel">Panel admin</a>
            </div>
        </div>
    </main>
</body>
</html>
