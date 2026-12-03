<?php
/** @var array<string,mixed>|null $currentUser */
/** @var string|null $roleName */
$initial = strtoupper(substr((string) ($currentUser['name'] ?? 'U'), 0, 1));
?>
<section class="card">
    <span class="eyebrow">Dashboard pengguna</span>

    <?php if ($currentUser !== null): ?>
        <div class="user">
            <?php if (!empty($currentUser['avatar'])): ?>
                <img class="avatar" src="<?= htmlspecialchars((string) $currentUser['avatar'], ENT_QUOTES) ?>" alt="">
            <?php else: ?>
                <span class="avatar avatar-fallback"><?= htmlspecialchars($initial, ENT_QUOTES) ?></span>
            <?php endif; ?>

            <div>
                <h1><?= htmlspecialchars((string) ($currentUser['name'] ?? 'Pengguna'), ENT_QUOTES) ?></h1>
                <p class="meta">
                    <?= htmlspecialchars((string) ($currentUser['username'] ?? ''), ENT_QUOTES) ?>
                    <?php if (!empty($currentUser['email'])): ?>
                        · <?= htmlspecialchars((string) $currentUser['email'], ENT_QUOTES) ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <div class="grid">
            <div class="tile">
                <strong>Role</strong>
                <span><?= htmlspecialchars((string) ($roleName ?? 'Tanpa role'), ENT_QUOTES) ?></span>
            </div>
            <div class="tile">
                <strong>Panel admin</strong>
                <span>Buka <a href="/panel">/panel</a> untuk administrasi.</span>
            </div>
            <div class="tile">
                <strong>Aplikasi Svelte</strong>
                <span><a href="/spa/">Buka PWA</a> — UI Framework7 untuk mobile atau daisyUI untuk web.</span>
            </div>
        </div>

        <div class="actions">
            <a class="btn btn-primary" href="/spa/">Buka aplikasi Svelte</a>
            <a class="btn" href="/panel">Panel admin</a>
            <a class="btn" href="/panel/auth/logout">Keluar</a>
        </div>
    <?php else: ?>
        <h1>Dashboard pengguna</h1>
        <p>
            Halaman ini memakai session panel sayagi. Masuk lewat panel terlebih dahulu,
            lalu kembali ke halaman ini — atau gunakan aplikasi Svelte yang memakai JWT.
        </p>

        <div class="grid">
            <div class="tile">
                <strong>Web</strong>
                <span>Halaman sayagi untuk dashboard pengguna (halaman ini).</span>
            </div>
            <div class="tile">
                <strong>Svelte PWA</strong>
                <span><a href="/spa/">PWA Svelte</a> dengan login JWT; Framework7 untuk mobile atau daisyUI untuk web.</span>
            </div>
            <div class="tile">
                <strong>Administrasi</strong>
                <span><a href="/panel">Panel admin</a> untuk user, role, dan setting.</span>
            </div>
        </div>

        <div class="actions">
            <a class="btn btn-primary" href="/panel/auth/login">Masuk</a>
            <a class="btn" href="/spa/">Buka aplikasi Svelte</a>
        </div>
    <?php endif; ?>
</section>
