# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan
[Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

### Added

- `docs/FEATURES.md`: spesifikasi fitur dipindahkan dari README. README kini
  menjadi panduan penggunaan (quick start, konfigurasi, perintah, deployment,
  troubleshooting).
- Upgrade `yllumi/sayagi` ke `^0.7.2`: headless CMS (schema builder, entry CRUD,
  API key per client, REST API `/api/v1`, OpenAPI, Swagger UI), command
  `sayagi:install-admin` dan `sayagi:publish-template`, serta migrasi CMS.
- Route CMS, menu **Collections**, dan privilege `cms.schema` / `cms.apikey`
  disinkronkan ke `config/plugin/yllumi/sayagi/route.php` dan
  `config/plugin/panel/*`.
- `ApiNotFoundMiddleware` mengembalikan JSON `SBZ-API-001` (404) atau
  `SBZ-API-002` (405) untuk path `/api/*` yang tidak dikenal, menggantikan
  catch-all route yang menutupi route plugin/CMS.
- Integrasi `webman/redis-queue` 2.1: producer `app\support\Queue.php`
  (sinkron `push()` + async `pushAsync()`), consumer contoh
  `app/queue/redis/DemoJob.php`, retry/failed queue, dan delayed job.
- Command `queue:demo` (kirim job) dan `queue:stats` (waiting/delayed/failed),
  serta generator consumer `php webman redis-queue:consumer`.
- Check `queue` pada `/health/ready` dan log JSON terpisah untuk queue di
  `runtime/logs/redis-queue/queue.log`.
- Konfigurasi `REDIS_QUEUE_*` di `.env.example`, `.env.docker.example`, dan
  `.env.staging.example`.

- Integrasi `webman/validation` 2.2 (illuminate/validation): rule set reusable
  `app/validation/AuthValidator.php`, attribute `#[Validate]`/`#[Param]`, locale
  `id` bawaan, dan exception `app\exception\ValidationException` yang memetakan
  kegagalan ke `SBZ-VALIDATION-001`.

### Changed

- Frontend Svelte dimigrasikan ke **SvelteKit 2 + `@sveltejs/adapter-static`** dalam mode SPA
  (`ssr = false`, `prerender = false`, fallback `index.html`). UI diganti dari Framework7 ke
  **daisyUI 5 + Tailwind CSS 4**. Route `/spa/` kini memakai history route (`/spa/login`,
  `/spa/dashboard`); tautan lama `#!/...` dialihkan oleh `src/hooks.client.ts`.
- `/spa/*` dilayani `app\controller\SpaController` dengan fallback `public/spa/index.html`;
  `AssetNotFoundMiddleware` tetap menolak aset file-like yang hilang. `frontend/static/`
  menggantikan `frontend/public/` untuk manifest, service worker, dan ikon.
- Strategi peruntukan fitur: sayagi panel, halaman sayagi, dan Svelte kini diposisikan
  sebagai tiga permukaan fitur yang setara dan dipilih saat kickoff project, bukan
  peran tetap ("panel = admin", "pages = dashboard web", "Svelte = mobile"). Setiap
  fitur baru direkomendasikan dibungkus sebagai app-plugin `plugin/<nama>/`, mengikuti
  contoh `plugin/todo/`.
- Validasi login memakai `webman/validation` (`fails()` + `errors()->toArray()`),
  sehingga `422` tetap membawa error per field.
- `Webman\Validation\Middleware` didaftarkan di `config/middleware.php` setelah
  Trace/CORS agar respons validasi tetap punya header CORS dan `trace_id`.
- Aturan AGENTS/ARCHITECTURE diperbarui: `webman/validation` kini diizinkan dan
  menjadi standar validasi server-side.
- Dokumentasi rekomendasi package pengembangan di
  `docs/RECOMMENDED_PACKAGES.md`: `webman/cache`, `webman/limiter`,
  `symfony/translation`, `webman/captcha`, `webman/event`, dan
  `workerman/crontab` — belum ditambahkan ke `require` `composer.json`.
- Kebijakan UI Svelte tidak lagi dikunci ke Framework7: Framework7 dipakai untuk
  aplikasi mobile, sedangkan daisyUI + Tailwind tanpa Framework7 dipakai untuk
  aplikasi web biasa. Stack dipilih saat kickoff project.
- Konfigurasi `tables.cms_*` dan `cms` ditambahkan ke
  `config/plugin/yllumi/sayagi/app.php`.
- `config/exception.php` mendaftarkan handler pada key `'@'` agar exception di
  route plugin (mis. `plugin/todo`) memakai `app\exception\Handler` dan tetap
  menghasilkan JSON untuk `/api/*`, bukan stack trace HTML.

### Removed

- Dependensi `framework7`, `framework7-svelte`, dan `framework7-icons`; frontend sekarang memakai
  SvelteKit + daisyUI + Tailwind.
- `app/support/Validator.php` dan `tests/Unit/ValidatorTest.php` (validator kustom).
- Shim `public/panel_theme/static/js/initTheme.js` dan pengecualian `.gitignore`-nya;
  layout sayagi 0.7 tidak lagi mereferensikan file tersebut.

## [0.2.0] - 2026-12-01

### Added

- Katalog kode error terpusat (`app/support/ErrorCode.php`) dengan kode
  `SBZ-<DOMAIN>-<NNN>`, pesan pengguna, penyebab, langkah troubleshooting, dan
  level log. Artefak dihasilkan otomatis: `docs/ERROR_CODES.md` dan
  `frontend/src/lib/error-catalog.generated.ts`.
- Command `error:catalog` (`--check` untuk CI) dan halaman error mandiri yang
  menampilkan kode error + `trace_id`.
- Structured JSON logging dengan `trace_id` per request (`TraceMiddleware`,
  `TraceProcessor`), header `X-Request-Id`, serta `OPS_ERROR_WEBHOOK` opsional
  untuk error tracking terpusat.
- Endpoint `GET /health` (liveness), `GET /health/ready` (readiness DB/Redis/
  storage/disk), dan halaman publik `GET /status`.
- Audit log (`audit_logs`) untuk login, logout, rotasi sesi, pencabutan
  perangkat, dan pembacaan audit; endpoint `GET /api/audit-logs`.
- Sesi JWT per perangkat (`jwt_sessions`): rotasi token
  (`POST /api/auth/refresh`), daftar sesi, cabut perangkat, dan logout global
  (`POST /api/auth/logout-all`).
- Rate limiting login per akun+IP dan per IP dengan lockout sementara
  (`SBZ-AUTH-007`).
- Validator server-side (`app/support/Validator.php`) dan pesan validasi per
  field pada respons `422`.
- Helper otorisasi API (`app/support/Authorization.php`) berbasis privilege
  sayagi dengan superadmin terdokumentasi (`SUPER_ROLE_ID`).
- Feature flags (`config/features.php`, `GET /api/features`).
- Encrypter AES-256-GCM untuk data sensitif (`app/support/Encrypter.php`).
- Mode pemeliharaan (`maintenance:on|off|status`) dan bypass health/status.
- Command retensi `app:prune` untuk sesi kedaluwarsa dan audit lama.
- Skrip backup/restore/uji-restore (`scripts/`), runbook operasional, panduan
  migrasi data, panduan modul autentikasi, dan kontrak OpenAPI
  (`docs/openapi.json`, `GET /api/openapi.json`).
- State UI loading/empty/error yang konsisten di SPA (`StateBlock.svelte`),
  lengkap dengan kode error dan trace id.

### Changed

- Semua error API kini memakai `ApiResponse::fail(ErrorCode)` dan menyertakan
  `code` + `trace_id`. `ApiResponse::error()` dihapus.
- Log default berformat JSON (`LOG_JSON=true`); set `false` untuk log baris.
- `ApiAuthMiddleware` memeriksa pencabutan sesi dan mengembalikan kode error
  yang spesifik.
- `.env.example` dan `.env.docker.example` memuat variabel observability,
  operasional, feature flag, dan keamanan baru. Ditambah `.env.staging.example`.
- Versi aplikasi dinaikkan ke `0.2.0`.

### Security

- Login memakai perbandingan timing yang seragam untuk akun yang tidak ada.
- Token dapat dicabut (logout, rotasi, logout global, cabut perangkat).
- Audit trail untuk aksi sensitif; superadmin didokumentasikan dan diaudit.
- Pemindaian dependency terjadwal (`composer audit`, `npm audit`) di CI.
