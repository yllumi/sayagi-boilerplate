<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars((string) config('app.name', 'Sayagi Svelte')) ?></title>
    <meta name="description" content="Webman + yllumi/sayagi + Svelte starter project.">
    <link rel="icon" href="/favicon.ico">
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
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--bg);
            color: var(--text);
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            line-height: 1.6;
        }
        a { color: inherit; }
        .shell { width: min(960px, calc(100% - 40px)); margin: 0 auto; }
        header { border-bottom: 1px solid var(--line); background: var(--panel); }
        header .shell { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 18px 0; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; text-decoration: none; letter-spacing: -0.02em; }
        .brand-mark { display: grid; place-items: center; width: 32px; height: 32px; border-radius: 10px; background: var(--accent); color: #fff; font-size: 15px; }
        nav { display: flex; gap: 16px; font-size: 14px; color: var(--muted); }
        nav a { text-decoration: none; }
        nav a:hover { color: var(--accent); }
        main { flex: 1; padding: 56px 0; }
        .card { background: var(--panel); border: 1px solid var(--line); border-radius: 18px; padding: 32px; }
        .eyebrow { display: inline-block; margin-bottom: 14px; padding: 5px 10px; border-radius: 999px; background: var(--accent-soft); color: var(--accent); font-size: 12px; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; }
        h1 { margin: 0 0 12px; font-size: clamp(28px, 5vw, 44px); line-height: 1.1; letter-spacing: -0.04em; }
        p { margin: 0 0 16px; color: var(--muted); }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 26px; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 11px 20px; border-radius: 11px; border: 1px solid var(--line); text-decoration: none; font-size: 14px; font-weight: 600; }
        .btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .btn:hover { opacity: 0.9; }
        code { padding: 2px 6px; border-radius: 6px; background: var(--accent-soft); color: var(--accent); font-size: 0.9em; }
        .grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-top: 28px; }
        .user { display: flex; align-items: center; gap: 16px; margin-bottom: 8px; }
        .avatar { width: 56px; height: 56px; border-radius: 50%; object-fit: cover; background: var(--accent-soft); }
        .avatar-fallback { display: grid; place-items: center; color: var(--accent); font-weight: 700; font-size: 20px; }
        .meta { margin: 0; font-size: 14px; }
        .tile { padding: 18px; border: 1px solid var(--line); border-radius: 13px; background: var(--bg); }
        .tile strong { display: block; margin-bottom: 4px; }
        .tile span { color: var(--muted); font-size: 14px; }
        footer { border-top: 1px solid var(--line); padding: 18px 0; color: var(--muted); font-size: 13px; }
    </style>
</head>
<body>
    <header>
        <div class="shell">
            <a class="brand" href="/">
                <span class="brand-mark">S</span>
                <?= htmlspecialchars((string) config('app.name', 'Sayagi Svelte')) ?>
            </a>
            <nav>
                <a href="/">Beranda</a>
                <a href="/dashboard">Dashboard Pengguna</a>
                <a href="/spa/">Aplikasi Svelte</a>
                <a href="/panel">Panel Admin</a>
            </nav>
        </div>
    </header>

    <main>
        <div class="shell">
            <?= $ssr_content ?>
        </div>
    </main>

    <footer>
        <div class="shell">
            Webman 2 · yllumi/sayagi · Svelte 5 · <?= date('Y') ?>
        </div>
    </footer>
</body>
</html>
