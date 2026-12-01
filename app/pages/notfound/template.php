<section class="card">
    <span class="eyebrow">404 · <?= htmlspecialchars(\app\support\ErrorCode::PageNotFound->value) ?></span>
    <h1><?= htmlspecialchars(\app\support\ErrorCode::PageNotFound->title()) ?></h1>
    <p><?= htmlspecialchars(\app\support\ErrorCode::PageNotFound->message()) ?></p>
    <p style="font-size: 13px;">
        Sertakan kode error ini saat menghubungi support:
        <code><?= htmlspecialchars(\app\support\ErrorCode::PageNotFound->value) ?></code>
        <?php if (trace_id() !== null): ?>
            · trace <code><?= htmlspecialchars((string) trace_id()) ?></code>
        <?php endif; ?>
    </p>
    <div class="actions">
        <a class="btn btn-primary" href="/">Kembali ke beranda</a>
        <a class="btn" href="/status">Status layanan</a>
        <a class="btn" href="/dashboard">Dashboard pengguna</a>
    </div>
</section>
