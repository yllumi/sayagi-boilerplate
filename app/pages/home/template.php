<section class="card">
    <span class="eyebrow">Starter project</span>
    <h1>Webman + Sayagi + Svelte</h1>
    <p>
        Tiga permukaan dengan peran yang jelas: panel admin untuk administrasi,
        halaman sayagi untuk dashboard pengguna di web, dan PWA Svelte untuk pengalaman mobile.
    </p>

    <div class="grid">
        <div class="tile">
            <strong>Administrasi</strong>
            <span><a href="/panel">/panel</a> — UI bawaan sayagi: user, role, privilege, setting, Redis.</span>
        </div>
        <div class="tile">
            <strong>Dashboard pengguna</strong>
            <span><a href="/dashboard">/dashboard</a> — halaman sayagi (PHP) untuk pengguna web.</span>
        </div>
        <div class="tile">
            <strong>Aplikasi mobile (PWA)</strong>
            <span><a href="/spa/">/spa/</a> — SPA Svelte 5 dengan JWT, dapat dipasang ke home screen.</span>
        </div>
    </div>

    <div class="actions">
        <a class="btn btn-primary" href="/spa/">Buka aplikasi mobile</a>
        <a class="btn" href="/dashboard">Dashboard pengguna</a>
        <a class="btn" href="/panel">Panel admin</a>
        <a class="btn" href="/api/health">Cek API</a>
    </div>
</section>
