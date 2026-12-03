# Arsitektur — Sayagi Svelte Boilerplate

Dokumen ini menjelaskan struktur, alur request, keputusan desain, dan resep ekstensi project. Untuk panduan penggunaan, lihat [README.md](./README.md); untuk spesifikasi fitur, lihat [docs/FEATURES.md](./docs/FEATURES.md). Untuk instruksi agen AI, lihat [AGENTS.md](./AGENTS.md).

## 1. Tujuan, ruang lingkup, dan peruntukan fitur

Starter ini dipakai berulang untuk project baru. Boilerplate menyediakan **tiga permukaan fitur**
yang setara dan dapat dipakai sendiri-sendiri atau bersamaan:

1. **Sayagi panel** — backoffice siap pakai (PHP + Bootstrap/Alpine) di `/panel`.
2. **Halaman sayagi** — halaman PHP/SSR yang dirender Webman.
3. **Svelte PWA** — aplikasi SPA/PWA yang installable. UI framework dipilih saat kickoff: Framework7 untuk aplikasi mobile, daisyUI + Tailwind untuk aplikasi web biasa.

Tidak ada peruntukan tetap seperti "panel hanya untuk admin", "halaman sayagi hanya untuk dashboard
web/desktop", atau "Svelte hanya untuk aplikasi mobile". Ketiganya adalah fitur yang disediakan
boilerplate; peruntukannya ditentukan oleh kebutuhan project.

### 1.1 Permukaan fitur (kontrak)

| Permukaan | Kemampuan | Siapa penggunanya | Teknologi | URL |
|---|---|---|---|---|
| **Sayagi panel** | Backoffice: CRUD, datatable, menu, privilege, setting, Redis, email | Ditentukan project (umumnya operator/admin) | sayagi (PHP + Bootstrap/Alpine), session | `/panel`, route plugin seperti `/app/<fitur>` |
| **Halaman sayagi** | Halaman publik, landing, dashboard, form, laporan, UI desktop | Ditentukan project | `app/pages/**` atau `plugin/*/app`, `PageRouter`, SSR PHP | path bebas (`/`, `/dashboard`, `/todo`) |
| **Svelte PWA** | SPA installable, app shell offline. UI framework dipilih: Framework7 untuk mobile app, daisyUI + Tailwind untuk web app biasa | Ditentukan project | Svelte 5 + Framework7 9 **atau** daisyUI + Tailwind, JWT | `/spa/` |

Aturan:

- Peruntukan fitur dipilih saat kickoff project (§1.2), bukan disimpulkan dari jenis permukaan.
- Setiap fitur baru disarankan dibuat sebagai app-plugin di `plugin/<nama>/` (§13.13); contoh lengkap
  ada di `plugin/todo/`.
- Satu fitur boleh muncul di lebih dari satu permukaan bila dibutuhkan; jangan menduplikasi tanpa
  alasan yang jelas.
- Mekanisme auth mengikuti permukaan dan kebutuhan: panel memakai session, API/SPA memakai JWT,
  halaman sayagi bisa memakai session atau dibuat publik.
- Fitur yang memiliki hak istimewa wajib dicek di server (`#[RequirePrivilege]` /
  `Authorization::requirePrivilege()`) di permukaan mana pun.
- Jangan membuka endpoint pengelolaan tanpa otorisasi hanya karena panel dan SPA berbagi tabel user.

### 1.2 Kickoff project: pilih permukaan fitur

Sebelum menulis kode, tanyakan ke pemilik project:

1. Permukaan mana yang dipakai: sayagi panel, halaman sayagi, Svelte, atau kombinasi?
2. Jika Svelte dipakai: targetnya **aplikasi mobile** (Framework7) atau **aplikasi web biasa** (daisyUI tanpa Framework7)?
3. Siapa pengguna setiap permukaan dan autentikasi apa yang dibutuhkan?
4. Apakah fitur harus tersedia di lebih dari satu permukaan?

Jawaban ini menjadi dasar penempatan fitur dan pemilihan route/controller. Jika project hanya memakai
satu permukaan, plugin tidak perlu mendaftarkan route untuk permukaan lain.

Prinsip yang dipegang:

- Satu sumber user untuk panel dan SPA (tabel `mein_users` sayagi, hash Phpass).
- Tidak ada template engine. Validasi server-side memakai `webman/validation` (illuminate/validation), bukan validator buatan sendiri.
- Frontend tidak boleh mengimpor kode PHP, dan backend tidak boleh mengimpor kode Svelte.
- Semua yang di-generate vendor (tema, aset) tidak di-commit; konfigurasi yang perlu diubah user di-commit.

## 2. Stack dan versi

| Layer | Teknologi |
|---|---|
| Runtime | PHP >= 8.2, Workerman 5, Webman 2.2 |
| Framework | `workerman/webman-framework` |
| CLI | `webman/console` (membuat launcher `webman`) |
| Database | `webman/database` + MySQL 8 / MariaDB |
| Cache/Redis | `webman/redis`, `webman/cache`, `ext-redis` |
| Admin | `yllumi/sayagi` 0.7.x (Composer plugin, termasuk headless CMS) |
| Auth API | `firebase/php-jwt` (HS256) |
| Validasi | `webman/validation` 2.2 (illuminate/validation, locale `id`) |
| Queue | `webman/redis-queue` 2.1 + `workerman/redis-queue` (Redis) |
| Migrasi | `robmorgan/phinx` (via sayagi) |
| Frontend | Svelte 5, Vite 8, TypeScript 5.9, PWA (manifest + service worker); UI dipilih: Framework7 9 atau daisyUI + Tailwind |
| Styling | Framework7 (iOS/Material) + `framework7-icons` untuk mobile; daisyUI + Tailwind untuk web biasa |
| Test | PHPUnit 11, Vitest 5 |
| Lint | Pint, ESLint 10, Prettier 3, `svelte-check` |
| Deploy | Docker Compose (dev), systemd/supervisor atau container (prod) |

Package pengembangan yang **dipertimbangkan tetapi belum masuk `require`** —
`webman/cache`, `webman/limiter`, `symfony/translation`, `webman/captcha`,
`webman/event`, dan `workerman/crontab` — didokumentasikan di
[docs/RECOMMENDED_PACKAGES.md](./docs/RECOMMENDED_PACKAGES.md), termasuk status
transitif, constraint PHP 8.2, dan kapan sebaiknya ditambahkan.

## 3. Topologi

### 3.1 Development

```text
┌──────────────┐        /api/* (proxy)        ┌──────────────────┐
│  Browser     │ ───────────────────────────> │  Vite  :5473     │
│              │                              │  (SPA, HMR)      │
└──────┬───────┘                              └────────┬─────────┘
       │                                               │
       │  /, /panel, /api (langsung)                    │ proxy
       v                                               v
┌──────────────────────────────────────────────────────────────┐
│                     Webman :8989                             │
│  /            → app/pages (sayagi PageRouter, SSR PHP)       │
│  /panel       → yllumi/sayagi (session)                       │
│  /api/*       → app/controller/Api (JWT)                      │
│  /spa/*       → public/spa (hasil build, untuk cek produksi)  │
└───────────────┬───────────────────────────────┬──────────────┘
                │                               │
          ┌─────v─────┐                   ┌─────v─────┐
          │  MySQL    │                   │  Redis    │
          └───────────┘                   └───────────┘
```

- `composer dev` menjalankan dua proses: `php start.php start` dan `npm --prefix frontend run dev`.
- Vite mem-proxy `/api` ke `http://127.0.0.1:8989`, sehingga browser melihat same-origin dan CORS tidak diperlukan saat dev.
- `frontend/vite.config.ts` memakai `base: '/'` saat dev dan `base: '/spa/'` saat build.
- Docker memakai `.env.docker` yang di-mount ke `/app/.env`. Ini perlu karena phpdotenv di Webman bersifat *mutable*: nilai `.env` menimpa environment container, sehingga override `environment:` di Compose tidak cukup.

### 3.2 Produksi (pilihan project ini)

```text
Browser ──> Webman :8989 ──┬── /            → app/pages (SSR PHP)
                           ├── /panel       → yllumi/sayagi (session)
                           ├── /api/*       → JSON API (JWT)
                           └── /spa/*       → public/spa (PWA statis; router mengikuti UI stack)
```

Build Svelte disalin ke `public/spa/`, lalu dilayani oleh Webman sebagai file statis. Varian Framework7 memakai **hash routing** (`#!/login`), sehingga tidak perlu rewrite server untuk deep link. Varian daisyUI/history-router memerlukan fallback server ke `index.html`.

Jika nanti SPA dipisah ke origin/port lain (mis. `app.example.com`), cukup:

1. Serve `public/spa/` dari web server statis.
2. Set `VITE_API_BASE_URL=https://api.example.com/api` saat build.
3. Tambahkan origin SPA ke `CORS_ALLOWED_ORIGINS`.

> **Jangan memakai `/app/` sebagai base SPA.** Webman memakai prefix `/app/{plugin}` untuk public directory app-plugin. `/app/assets/...` akan dianggap milik plugin `assets`, bukan file SPA. Base yang dipakai: `/spa/`.

## 4. Struktur direktori

```text
.
├── app/
│   ├── command/                 # error:catalog, maintenance:*, app:prune
│   ├── controller/
│   │   ├── HealthController.php # /health, /health/ready
│   │   ├── StatusController.php # /status
│   │   └── Api/                 # Auth, Me, Health, Features, Audit, OpenAPI
│   ├── exception/
│   │   ├── Handler.php          # JSON untuk /api/* + halaman error ramah
│   │   └── ValidationException.php # webman/validation -> SBZ-VALIDATION-001
│   ├── middleware/
│   │   ├── TraceMiddleware.php       # trace_id + log request
│   │   ├── MaintenanceMiddleware.php # blokir saat maintenance
│   │   ├── ApiAuthMiddleware.php     # Bearer + sesi
│   │   ├── ApiNotFoundMiddleware.php # JSON 404/405 untuk /api/* tak dikenal
│   │   ├── AssetNotFoundMiddleware.php # 404 untuk file statis yang hilang
│   │   ├── CorsMiddleware.php        # header CORS untuk /api/* (kecuali /api/v1)
│   │   └── StaticFile.php            # middleware statis bawaan webman
│   ├── pages/                   # halaman sayagi (publik/dashboard, sesuai kebutuhan)
│   │   ├── BaseController.php
│   │   ├── _layouts/index.php
│   │   ├── home/
│   │   ├── dashboard/           # membaca session panel
│   │   └── notfound/
│   ├── process/                 # process HTTP + file monitor
│   ├── service/
│   │   ├── JwtService.php       # issue/decode JWT HS256
│   │   ├── TokenService.php     # sesi perangkat, rotasi, revoke
│   │   ├── AuditLogger.php      # audit_logs
│   │   └── RateLimiter.php      # batas login/API via cache
│   ├── queue/redis/             # consumer webman/redis-queue (DemoJob)
│   ├── validation/              # rule set webman/validation (AuthValidator)
│   ├── support/
│   │   ├── ApiResponse.php      # envelope + fail(ErrorCode)
│   │   ├── ErrorCode.php        # SATU sumber kode error SBZ-*
│   │   ├── ErrorCatalog.php     # generator docs + TS
│   │   ├── TraceContext.php     # trace_id per request
│   │   ├── AppLog.php           # log terstruktur
│   │   ├── Authorization.php    # privilege + superadmin
│   │   ├── ErrorPage.php        # halaman error mandiri
│   │   ├── ErrorTracker.php     # webhook exception
│   │   ├── HealthChecks.php     # probe dependensi
│   │   ├── Maintenance.php      # flag maintenance
│   │   ├── Feature.php          # feature flag
│   │   ├── Encrypter.php        # AES-256-GCM
│   │   ├── Queue.php            # producer webman/redis-queue
│   │   ├── RequestInput.php     # form + JSON body
│   │   ├── UserPresenter.php    # whitelist field user
│   │   └── Log/TraceProcessor.php # metadata Monolog
│   └── view/                    # template error & status (tanpa DB)
├── config/
│   ├── app.php                  # nama, URL, timezone Asia/Jakarta, versi
│   ├── cache.php                # file/redis/array
│   ├── database.php             # koneksi MySQL utama
│   ├── exception.php            # handler error
│   ├── features.php             # feature flag
│   ├── log.php                  # JSON log + TraceProcessor
│   ├── middleware.php           # Trace, CORS, Maintenance, asset guard
│   ├── migration.php            # Phinx untuk migrasi aplikasi
│   ├── ops.php                  # support, maintenance, webhook, retensi
│   ├── process.php              # listen :8989, worker count
│   ├── redis.php                # koneksi redis default + cache
│   ├── route.php                # /health, /status, /api/*, /spa/*
│   ├── security.php             # batas login + superadmin role
│   ├── session.php              # file/redis, cookie settings
│   ├── translation.php          # locale id
│   ├── view.php                 # handler Raw (wajib untuk sayagi)
│   └── plugin/
│       ├── panel/               # menu.yml, privileges.yml, settings/
│       ├── webman/redis-queue/  # koneksi, consumer process, log JSON
│       ├── webman/validation/   # exception kustom, middleware didaftarkan di config/middleware.php
│       └── yllumi/sayagi/       # config hasil publish sayagi (tables + CMS)
├── database/
│   ├── migrations/              # audit_logs, jwt_sessions (Phinx)
│   └── seeds/                   # seeder aplikasi
├── docs/                        # FEATURES, ERROR_CODES, OPERATIONS, DATA_MIGRATION, modules, openapi
├── frontend/
│   ├── public/                  # manifest.json, sw.js, ikon
│   ├── src/
│   │   ├── App.svelte           # shell + routes map (contoh Framework7)
│   │   ├── lib/
│   │   │   ├── api.ts           # fetch wrapper + ApiError (code, traceId, errors)
│   │   │   ├── auth.svelte.ts   # runes store (token, user, privileges, lastError)
│   │   │   ├── errors.ts        # describeError + katalog error
│   │   │   ├── error-catalog.generated.ts # DIGENERATE dari ErrorCode.php
│   │   │   ├── features.ts      # helper feature flag
│   │   │   ├── components/StateBlock.svelte # loading/empty/error
│   │   │   ├── pwa.ts           # registrasi service worker (production)
│   │   │   ├── storage.ts       # localStorage token
│   │   │   ├── config.ts
│   │   │   └── types.ts
│   │   └── routes/              # Home, Login, Dashboard, NotFound
│   ├── tests/                   # Vitest
│   ├── vite.config.ts
│   └── package.json
├── plugin/                      # app-plugin per fitur (contoh: plugin/todo)
│   └── todo/
│       ├── app/                 # controller admin/api, model, service, view
│       ├── config/              # app.php, route.php, middleware.php
│       └── database/migrations/ # migrasi Phinx plugin
├── public/
│   ├── spa/                     # hasil `composer build` (gitignored)
│   ├── panel_theme/             # publish sayagi (gitignored)
│   ├── page_theme/              # publish sayagi (gitignored)
│   └── uploads/                 # avatar & upload user (gitignored)
├── runtime/                     # log, session, cache (gitignored)
├── scripts/                     # backup.sh, restore.sh, verify-backup.sh
├── support/
│   ├── Dev.php                  # runner `composer dev`
│   ├── Env.php                  # typed getenv
│   ├── Setup.php                # post-create + `composer setup`
│   ├── Request.php              # properti user/jwt bertipe
│   └── bootstrap.php            # bootstrap framework
├── tests/
│   ├── Unit/                    # JWT, AuthValidator, ValidationException, Encrypter, TraceContext, ErrorCode
│   └── Feature/HttpSmokeTest.php
├── .github/workflows/           # ci.yml + security-audit.yml
├── CHANGELOG.md
├── docker/                      # Dockerfile + entrypoint
├── docker-compose.yml
├── phpstan.neon
├── phpunit.xml
├── pint.json
└── composer.json
```

## 5. Alur request

### 5.1 Halaman sayagi (`/`, `/dashboard`, `/todo`, `/notfound`)

1. Webman memuat `config/route.php` root, lalu route plugin sayagi (`config/plugin/yllumi/sayagi/route.php`).
2. Sayagi memanggil `PageRouter::init()` yang mendaftarkan `Route::fallback`.
3. Fallback memindai `app/pages/{path}/PageController.php`.
4. `BaseController::getIndex()` merender `template.php` menjadi string (`pageView()`), lalu membungkusnya dengan `app/pages/_layouts/index.php` lewat handler Raw (`view('/app/pages/_layouts/index', ...)`).
5. Tidak ada template engine: `config/view.php` memakai `support\view\Raw`.

Halaman sayagi adalah permukaan **PHP/SSR** yang dapat dipakai untuk halaman publik, landing,
dashboard, form, laporan, atau UI desktop — sesuai permukaan yang dipilih saat kickoff project.
`/dashboard` membaca `session('user')` yang di-set sayagi saat login panel, sehingga pengguna yang
sudah masuk di `/panel` langsung dikenali. Halaman baru ditambahkan sebagai folder di `app/pages/`
atau sebagai view/controller di dalam plugin fitur.

### 5.2 Panel admin (`/panel`)

1. Route eksplisit sayagi (`AuthController`, `DashboardController`, dst.).
2. `PanelAuthMiddleware` memeriksa session; user yang belum login diarahkan ke `/panel/auth/login`.
3. Password diverifikasi dengan `Yllumi\Sayagi\libraries\Phpass` terhadap `mein_users.password`.
4. Session disimpan di file (`runtime/sessions`) atau Redis (`SESSION_DRIVER=redis`).
5. Privilege dicek dengan `isAllow()` / atribut `#[RequirePrivilege]`, memakai `rolePrivileges()` yang di-cache via `support\Cache`.

### 5.3 JSON API (`/api/*`)

1. `TraceMiddleware` (global, terluar) membuat/meneruskan `trace_id`; `CorsMiddleware` menambahkan header CORS untuk `api`/`api/*` kecuali `api/v1/*` (CMS mengelola CORS sendiri); preflight `OPTIONS` API biasa dijawab `204`.
2. `MaintenanceMiddleware` mengembalikan `503` (`SBZ-OPS-001`) untuk semua path kecuali health/status/IP allowlist.
3. `config/route.php` mendaftarkan route eksplisit dan group `/api` dengan `ApiAuthMiddleware`.
4. Endpoint login memvalidasi input dengan `app\validation\AuthValidator` (webman/validation), mengecek rate limit, memverifikasi user + Phpass, menerbitkan JWT, dan mencatat `jwt_sessions` + `audit_logs`.
5. Endpoint terproteksi mengirim `Authorization: Bearer <token>`.
6. `ApiAuthMiddleware` men-decode JWT, memeriksa `jwt_sessions` (revoked/expired), memuat ulang user dari DB, memastikan `status = active`, lalu mengisi `$request->user` dan `$request->jwt`.
7. `app\exception\Handler` mengubah exception di `/api/*` menjadi JSON dengan `code` + `trace_id`; detail teknis hanya masuk log.
8. `ApiNotFoundMiddleware` memeriksa `Route::dispatch()`; path `/api/*` yang tidak dikenal dijawab JSON 404 (`SBZ-API-001`) dan metode yang salah dijawab `405` (`SBZ-API-002`), sehingga fallback halaman sayagi tidak menangkap request API. `/api/v1/*` ditangani route CMS.

Envelope sukses:

```json
{ "success": true, "message": "OK", "data": { } }
```

Envelope error (semua lewat `ApiResponse::fail(ErrorCode)`):

```json
{
  "success": false,
  "code": "SBZ-AUTH-001",
  "message": "Username/email atau password salah.",
  "trace_id": "sbz-0123456789abcdef01234567",
  "errors": { "field": ["Pesan validasi."] }
}
```

Header `X-Request-Id` selalu sama dengan `trace_id`.

### 5.4 Aplikasi Svelte / PWA (`/spa/`)

Permukaan ini installable dan tidak dikunci ke satu UI framework. Project memilih **Framework7**
untuk aplikasi mobile atau **daisyUI + Tailwind tanpa Framework7** untuk aplikasi web biasa. Contoh
bawaan di repo ini memakai Framework7.

1. `Route::get('/spa/')` mengembalikan `public/spa/index.html` dengan status 200.
2. Aset `/spa/assets/*`, `/spa/icons/*`, `/spa/manifest.json`, dan `/spa/sw.js` dilayani langsung
   oleh static file handler Webman (tanpa melewati global middleware).
3. Pada varian Framework7, router membaca `location.hash` (`#!/dashboard/`); route terdaftar di `f7params.routes`: `/`, `/login/`, `/dashboard/`, dan catch-all `(.*)`. Varian daisyUI memakai router Svelte/history dan menyesuaikan `config/route.php`.
4. `auth.svelte.ts` memulihkan token dari `localStorage`, memanggil `/api/auth/me`, dan mengisi user/role/privilege.
5. `api.ts` menambahkan header Bearer dan membuka envelope `data`.
6. Pada varian Framework7, `/spa/{path}` (tanpa hash) di-redirect ke `/spa/#{path}` untuk kompatibilitas tautan lama. Varian daisyUI/history-router perlu mengganti redirect ini.
7. `src/lib/pwa.ts` mendaftarkan `sw.js` hanya pada build produksi (`import.meta.env.PROD`).
8. Service worker memakai scope `/spa/`: navigasi network-first dengan fallback app shell,
   aset same-origin stale-while-revalidate, dan tidak pernah menyimpan respons `/api/*`.

### 5.5 Observability dan penanganan error

1. `TraceMiddleware` membuat `trace_id` (`sbz-` + 24 hex) atau memakai header `X-Request-Id` yang valid.
2. `TraceContext` menyimpan id untuk request tersebut; `TraceProcessor` Monolog menempelkannya ke `extra.trace_id` di setiap baris log.
3. Log default berformat **JSON** (`config/log.php`, `LOG_JSON=true`); satu baris per request berisi method/path/status/duration/ip/user_id.
4. Semua error API memakai `ApiResponse::fail(ErrorCode)` sehingga respons memuat `code`, `message`, `trace_id`, dan `X-Request-Id`. Kode error juga otomatis dicatat ke log dengan level sesuai katalog.
5. `app\exception\Handler` menangani exception yang tidak tertangkap: API mendapat `SBZ-SYS-001` (detail hanya di log), halaman non-API mendapat halaman error ramah dengan kode + trace id (kecuali `APP_DEBUG=true`).
6. Exception dikirim ke `OPS_ERROR_WEBHOOK` bila dikonfigurasi (`ErrorTracker`), untuk collector seperti Loki/Grafana/Alertmanager.
7. `app/support/ErrorCode.php` adalah **satu-satunya** sumber pesan error. `php webman error:catalog` menghasilkan `docs/ERROR_CODES.md` dan `frontend/src/lib/error-catalog.generated.ts`; CI memeriksa sinkronisasinya.
8. `config/exception.php` mendaftarkan handler global pada key `''` dan `'@'`. Key `'@'` dipakai plugin yang tidak membawa `config/exception.php` sendiri, sehingga exception di route plugin tetap JSON untuk `/api/*`.

### 5.6 Health, status, dan maintenance

1. `GET /health` (liveness) hanya memastikan proses merespons.
2. `GET /health/ready` memeriksa DB, Redis, storage, dan kapasitas disk; `200` bila semua `ok`, `503` + `degraded` bila ada yang gagal.
3. `GET /api/health?deep=1` mempertahankan bentuk respons lama untuk klien API/SPA.
4. `GET /status` merender halaman HTML mandiri (tanpa DB) berisi status komponen, kontak support, dan tautan kebijakan.
5. `MaintenanceMiddleware` memblokir semua path saat `MAINTENANCE_MODE=true` atau `runtime/maintenance.json` ada, kecuali `/health`, `/health/ready`, `/status`, dan `MAINTENANCE_ALLOW_IPS`.
6. `php webman maintenance:on|off|status` mengelola flag berkas; `php webman app:prune` membersihkan sesi/audit lama.

### 5.7 Redis queue (`webman/redis-queue`)

1. Producer memanggil `app\support\Queue::push($queue, $payload, $delay)` (sinkron, mengembalikan bool) atau `pushAsync()` (fire-and-forget, hanya di runtime Workerman).
2. Pesan disimpan di Redis DB `REDIS_QUEUE_DB` (default `2`) dengan prefix `REDIS_QUEUE_PREFIX` (default `sbz-queue-`).
3. Proses `redis_consumer` (`Webman\RedisQueue\Process\Consumer`) memindai `app/queue/redis/` dan berlangganan queue sesuai properti `$queue`/`$connection` pada class consumer.
4. Consumer (`DemoJob`) memanggil `consume($data)`; exception memicu retry otomatis (`max_attempts`, `retry_seconds`) dan setelah habis masuk failed queue `{redis-queue}-failed`.
5. `onConsumeFailure()` mencatat kegagalan ke log terstruktur.
6. `/health/ready` menambahkan check `queue` (ping koneksi queue) selain `redis`.
7. `php webman queue:demo` dan `queue:stats` tersedia untuk smoke test/operasional.

### 5.8 Headless CMS (sayagi 0.7+)

1. Schema collection/field disimpan di `mein_cms_collections` dan `mein_cms_fields`; definisi lewat
   `/panel/cms` (schema builder).
2. Saat collection disimpan, `TableSynchronizer` membuat/mengubah tabel fisik ber-prefix `cms_`
   (CREATE/ALTER/DROP kolom). Hanya tabel ber-prefix itu yang disentuh.
3. Entry dikelola di `/panel/entry/{slug}`: list, pencarian, pagination, tambah/edit/hapus, upload.
4. REST API otomatis di `/api/v1/{slug}` dengan `CmsApiMiddleware`: API key per client
   (`X-API-Key`/Bearer/`?api_key`), scope `read|write|delete`, collection, dan expiry.
5. `/api/v1/openapi.json` publik; Swagger UI di `/panel/cms/apidoc`.
6. Konfigurasi ada di `config/plugin/yllumi/sayagi/app.php` → `tables.cms_*` dan `cms`
   (`table_prefix`, `api_prefix`, `cors_origin`, `upload_max_bytes`).
7. Migrasi CMS dijalankan dengan `php webman migrate sayagi`.
8. Route CMS berada di `/api/v1`; unknown `/api/*` ditangani `ApiNotFoundMiddleware` sebelum fallback
   halaman sayagi. Jangan menambahkan catch-all `/api/{path}` karena akan menutupi route CMS/plugin.

Catatan keamanan:

- Batasi `cms.cors_origin` ke origin tepercaya di produksi (default vendor `*`).
- API key disimpan sebagai hash SHA-256; plaintext hanya ditampilkan sekali saat generate.
- Upload CMS divalidasi MIME sebenarnya dan disimpan di `public/uploads/cms/`.

## 6. Autentikasi dan otorisasi

### 6.1 Dua mekanisme, satu sumber user

| Konteks | Mekanisme | Cookie/token | Dipakai oleh |
|---|---|---|---|
| Panel `/panel` | Session + Phpass | `PHPSID` (HttpOnly, SameSite=Lax) | Sayagi panel dan halaman sayagi yang memakai session |
| API `/api` | JWT HS256 + Phpass + `jwt_sessions` | `Authorization: Bearer` | Svelte PWA atau klien API lain |
| CMS API `/api/v1` | API key per client (SHA-256 + scope/collection/expiry) | `X-API-Key`, Bearer, atau `?api_key` | Klien eksternal (Svelte, integrasi) |

Panel dan API membaca tabel yang sama (`panelTable('users')`). CMS API memakai API key per client,
bukan user session/JWT. Logout panel menghapus session. Logout API mencabut baris `jwt_sessions`
untuk `jti` aktif; token tetap stateless, tetapi token yang sudah dicabut ditolak
`ApiAuthMiddleware`. Token yang tidak punya baris sesi (mis. diterbitkan sebelum migrasi) tetap valid
agar rollout tidak memutus semua pengguna.

### 6.2 JWT

Payload yang diterbitkan `JwtService::issue()`:

```json
{
  "iss": "http://localhost:8989",
  "iat": 1796125116,
  "nbf": 1796125116,
  "exp": 1796128716,
  "jti": "…",
  "sub": "1",
  "name": "Administrator",
  "username": "admin",
  "email": "admin@example.com",
  "role_id": 1
}
```

- Algoritma: `HS256`.
- Secret: `JWT_SECRET`, fallback `APP_KEY`; minimal 32 karakter; digenerate `composer setup`.
- TTL: `JWT_TTL` (default 3600 detik).
- `ApiAuthMiddleware` selalu memuat ulang user dari DB; perubahan status/role langsung berlaku tanpa menunggu token kedaluwarsa.
- `POST /api/auth/refresh` merotasi token: `jti` lama dicabut (`revoked_reason = rotated`), token baru dicatat.
- `GET /api/auth/sessions` menampilkan maksimal 50 sesi terakhir; `DELETE /api/auth/sessions/{id}` mencabut satu perangkat; `POST /api/auth/logout-all` mencabut semua sesi pengguna.
- Rate limit login: 5 percobaan/15 menit per akun+IP dan 30/15 menit per IP (`config/security.php`), dibalas `429` + `Retry-After`.

### 6.3 Privilege

- `GET /api/auth/me` mengembalikan `privileges` dari `rolePrivileges($roleId)` (format `{feature: [action, ...]}`) dan `is_super`.
- Role superadmin (`SUPER_ROLE_ID`, default `1`) melewati semua pengecekan; SPA mengecek `auth.isSuper` lebih dulu, lalu `auth.can('feature.action')`.
- Superadmin adalah konsep **terdokumentasi dan diaudit**: tidak ada akun backdoor tersembunyi; semua aksinya tercatat di `audit_logs`.
- Untuk endpoint API baru yang butuh privilege, gunakan `Authorization::requirePrivilege($request->user, 'modul.aksi')`. `isAllow()` milik sayagi berbasis session sehingga tidak dipakai di API.

## 7. Data dan migrasi

- Database default: MySQL. Konfigurasi root ada di `config/database.php`; koneksi plugin sayagi ada di `config/plugin/yllumi/sayagi/database.php` (keduanya membaca env yang sama).
- Nama tabel panel dapat diubah di `config/plugin/yllumi/sayagi/app.php` → `tables`. Selalu gunakan helper `panelTable('users'|'user_profile'|'roles'|'role_privileges'|'cms_collections'|'cms_fields'|'cms_api_keys')`, jangan hardcode `mein_*`.
- Migrasi & seeder sayagi:

  ```bash
  php webman migrate -a
  php webman migrate sayagi        # termasuk tabel CMS (sayagi 0.7+)
  php webman db:seed SayagiInitSeeder sayagi
  ```

- CMS menyimpan schema di `mein_cms_collections` / `mein_cms_fields`, API key di `mein_cms_api_keys`, dan tabel collection fisik ber-prefix `cms_`. Ketiganya dibuat oleh migrasi sayagi (bukan `composer migrate:app`).

- Migrasi aplikasi:

  ```bash
  php webman make:migration CreateProductsTable   # membuat file di database/migrations
  composer migrate:app                            # menjalankan Phinx dengan config/migration.php
  composer seed:app                               # menjalankan seeder aplikasi
  ```

- `config/migration.php` adalah konfigurasi Phinx untuk aplikasi. `php webman migrate` hanya menangani sayagi + `plugin/*`, bukan `database/migrations/`.
- Tabel aplikasi dari starter ini:
  - `audit_logs` — jejak aksi sensitif (login/logout/sesi/baca audit), metadata JSON, `trace_id`.
  - `jwt_sessions` — sesi per perangkat (jti unik, IP, user agent, expiry, revoked_at).
- Retensi: `php webman app:prune` menghapus sesi kedaluwarsa (`JWT_SESSION_RETENTION_DAYS`) dan audit lama (`AUDIT_RETENTION_DAYS`).
- Queue memakai Redis DB terpisah (`REDIS_QUEUE_DB`, default `2`) dengan prefix `REDIS_QUEUE_PREFIX`; data queue tidak disimpan di MySQL.
- Backup/restore: `scripts/backup.sh`, `scripts/restore.sh`, `scripts/verify-backup.sh`; kebijakan lengkap di [docs/OPERATIONS.md](./docs/OPERATIONS.md).
- Cache default `file` (`CACHE_STORE=file`) agar panel tetap berfungsi tanpa Redis. Ubah ke `redis` untuk produksi multi-node.
- Session default `file`; ubah `SESSION_DRIVER=redis` untuk deployment multi-node.

## 8. Konfigurasi dan environment

`.env` dimuat oleh framework (`support/bootstrap.php` memakai `vlucas/phpdotenv`) sebelum config dievaluasi. `support\Env` menyediakan pembacaan bertipe (`Env::string`, `Env::int`, `Env::bool`).

Kelompok variabel:

- **App**: `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_PORT`, `WEBMAN_WORKERS`, `APP_KEY`.
- **JWT**: `JWT_SECRET`, `JWT_TTL`.
- **CORS**: `CORS_ALLOWED_ORIGINS` (comma-separated, boleh `*`).
- **Database**: `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_POOL_MIN`, `DB_POOL_MAX`.
- **Redis**: `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`, `REDIS_DB`, `REDIS_CACHE_DB` (butuh ekstensi PHP `redis`).
- **Cache/session**: `CACHE_STORE`, `SESSION_DRIVER`, `SESSION_NAME`, `SESSION_SECURE`, `SESSION_DOMAIN`.
- **Sayagi**: `APP_ENABLE_REGISTRATION`.
- **Observability**: `LOG_JSON`, `LOG_LEVEL`, `LOG_MAX_FILES`, `OPS_ERROR_WEBHOOK`, `OPS_ERROR_WEBHOOK_ENVIRONMENTS`.
- **Operasional**: `SUPPORT_EMAIL`, `SUPPORT_URL`, `STATUS_URL`, `TERMS_URL`, `PRIVACY_URL`, `MAINTENANCE_MODE`, `MAINTENANCE_ALLOW_IPS`, `HEALTH_DISK_THRESHOLD`.
- **Feature flag**: `FEATURE_REGISTRATION`, `FEATURE_AUDIT_LOG`, `FEATURE_STATUS_PAGE`, `FEATURE_API_DOCS`.
- **Keamanan**: `SUPER_ROLE_ID`, `LOGIN_MAX_ATTEMPTS`, `LOGIN_DECAY_SECONDS`, `LOGIN_IP_MAX_ATTEMPTS`.
- **Retensi**: `AUDIT_RETENTION_DAYS`, `JWT_SESSION_RETENTION_DAYS`.
- **Queue**: `REDIS_QUEUE_DB`, `REDIS_QUEUE_PREFIX`, `REDIS_QUEUE_CONSUMER_COUNT`, `REDIS_QUEUE_MAX_ATTEMPTS`, `REDIS_QUEUE_RETRY_SECONDS`, `REDIS_QUEUE_POOL_MAX`, `REDIS_QUEUE_POOL_MIN`.
- **Setup admin**: `ADMIN_NAME`, `ADMIN_USERNAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`.

Environment staging memakai `.env.staging.example`. Pemisahan local/staging/production
dan prosedur rotasi secret ada di [docs/OPERATIONS.md](./docs/OPERATIONS.md).

Frontend hanya membaca variabel ber-prefix `VITE_` (`frontend/.env`), plus `API_PROXY_TARGET` untuk target proxy Vite.

## 9. Frontend

### 9.1 Build dan base path

- Dev: `base: '/'`, Vite di `:5473`, proxy `/api` → `:8989`.
- Prod: `base: '/spa/'`, `build.outDir: '../public/spa'`, `emptyOutDir: true`.
- Pada varian Framework7, router memakai `browserHistory: true`, `browserHistorySeparator: '#!'`, dan
  `browserHistoryRoot: BASE_PATH`; URL berbentuk `/spa/#!/dashboard/` sehingga tidak butuh rewrite
  server. Varian daisyUI memakai router Svelte/history dan memerlukan fallback shell server.
- `frontend/public/` (manifest, service worker, ikon) disalin Vite ke `public/spa/`.

### 9.2 PWA

- `frontend/public/manifest.json` memakai path relatif (`start_url: "./"`, `scope: "./"`), sehingga
  tetap benar di dev (`/`) maupun produksi (`/spa/`).
- Ikon: `icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, `apple-touch-icon.png` di
  `frontend/public/icons/`, disalin Vite ke `public/spa/icons/`.
- Service worker `frontend/public/sw.js` memakai dua cache:
  - `sayagi-spa-shell-v1` — app shell (`./`, `./index.html`, `./manifest.json`) di-precache saat
    `install`; setiap navigasi sukses menulis ulang `index.html` agar shell tidak basi.
  - `sayagi-spa-runtime-v1` — aset same-origin (JS/CSS/font/ikon) dengan strategi
    stale-while-revalidate, dibatasi 40 entri agar artefak build lama tidak menumpuk.
  - `activate` menghapus cache lain lalu `clients.claim()`; `/api/*` dan request cross-origin tidak
    pernah disentuh.
- Registrasi hanya di produksi; dev tidak memakai service worker agar HMR tidak tersangkut cache.
- Pada varian Framework7, navigasi memakai `pushState` dengan hash, jadi service worker hanya
  menangani satu dokumen (`/spa/`). Varian daisyUI/history-router harus memastikan server menyajikan
  shell `/spa/` untuk deep link non-hash.
- Jika mengubah strategi cache, naikkan `CACHE` di `sw.js` agar cache lama dibersihkan.
- Manifest memakai ekstensi `.json` (bukan `.webmanifest`) karena MIME map Workerman tidak memuat
  `webmanifest`, sehingga browser bisa menolak manifest bila disajikan `application/octet-stream`.

### 9.3 Framework7 (bila dipilih untuk mobile app)

- Pada varian Framework7, `main.ts` wajib memanggil `Framework7.use(Framework7Svelte)` sebelum
  `mount()`; tanpa itu muncul `Framework7 is not a constructor`.
- `App.svelte` menampung `<App {...f7params}>`, `<Panel left>`, dan `<View main>`; `f7params.routes`
  memetakan path ke komponen `Page`.
- Setiap halaman adalah komponen yang root-nya `<Page>` dan menyertakan `<Navbar>`.
- Slot `Navbar` memakai snippet: `{#snippet left()}` / `{#snippet right()}`. Menaruh `<NavLeft>`
  sebagai child menempatkan konten di luar `.navbar-inner`.
- Navigasi internal memakai `href="/dashboard/"` pada `Link`/`ListItem`/`Button`, atau
  `f7router.navigate('/dashboard/', { replaceState: true })` dari props halaman.
- Tautan ke halaman PHP (`/dashboard`, `/panel`) wajib `external` agar tidak ditangani router F7.
- Jangan set `url` pada `<View main>`; nilai itu menimpa hash dan membuat deep link selalu jatuh ke
  beranda.
- Transisi halaman, swipe-back iOS, pull-to-refresh (`<Page ptr onPtrRefresh>`), dan FAB disediakan
  Framework7. Halaman yang memakai FAB perlu padding bawah (`.sayagi-has-fab` di `src/app.css`).
- `ListInput` tidak mendukung `bind:value`; gunakan `onInput={(e) => (state = e.target.value)}`.

### 9.3b daisyUI (bila dipilih untuk web app biasa)

- Tambahkan Tailwind CSS + daisyUI ke `frontend/`; jangan mengimpor Framework7 CSS/JS atau
  `framework7-svelte`.
- Gunakan kelas/komponen daisyUI di atas utility Tailwind untuk layout web biasa (navbar, sidebar,
  card, table, form, modal).
- Navigasi memakai router Svelte/history; sesuaikan `config/route.php` dan fallback `/spa/` karena
  tidak lagi memakai hash `#!/`.
- Pertahankan `frontend/public/manifest.json`, `sw.js`, base `/spa/`, dan larangan cache `/api/*`.
- Aplikasi tetap boleh installable sebagai PWA; UI framework tidak memengaruhi manifest/service
  worker.

### 9.4 State dan API

- `src/lib/storage.ts` — satu-satunya tempat menyentuh `localStorage` (`sayagi.token`).
- `src/lib/api.ts` — `fetch` wrapper; menambahkan `Authorization`, membuka envelope, melempar
  `ApiError` (status + message + errors).
- `src/lib/auth.svelte.ts` — class dengan runes `$state`; `login`, `refresh`, `restore`, `logout`,
  `can(privilege)`.
- `src/App.svelte` — shell aplikasi dan daftar route. Contoh bawaan memakai shell Framework7
  (App/View/Panel); varian daisyUI memakai layout web biasa.
- `src/routes/*` — halaman Svelte. Pada contoh Framework7, halaman adalah komponen `Page`;
  `Dashboard` memakai `$effect` untuk redirect ke login saat token hilang.
- `src/lib/pwa.ts` — registrasi service worker (production only).

### 9.5 Styling

Pilih salah satu stack sesuai kebutuhan project; jangan mencampur keduanya.

**Framework7 (mobile app):**

- Framework7 CSS diimpor di `src/app.css` lewat `@import 'framework7/css/bundle'` dan
  `@import 'framework7-icons/css/framework7-icons.css'`.
- Tema mengikuti platform (`theme: 'auto'`): iOS di perangkat Apple, Material di Android/desktop.
- Dark mode mengikuti `prefers-color-scheme` dan ditangani Framework7 (tidak ada toggle manual).
- Warna brand diset lewat `--f7-theme-color` (oranye) di `src/app.css`.

**daisyUI (web app biasa):**

- Tailwind CSS + daisyUI diimpor di `src/app.css`; jangan mengimpor Framework7 CSS.
- Gunakan komponen/kelas daisyUI dan utility Tailwind untuk layout web.
- Dark mode mengikuti `prefers-color-scheme` atau toggle tema project.
- Jangan menambahkan framework CSS lain di luar stack yang dipilih.

## 10. Routing dan aset statis — hal yang mudah salah

1. **`/app` reserved.** Webman menganggap `/app/{plugin}/...` sebagai public directory app-plugin. SPA memakai `/spa`.
2. **Fallback sayagi mengembalikan HTML 200 untuk path tak dikenal.** Tanpa penjagaan, permintaan `.js`/`.css` yang hilang akan menerima halaman home (HTML) dengan status 200, lalu browser mengeksekusinya sebagai JavaScript/CSS. `AssetNotFoundMiddleware` mengembalikan 404 untuk path yang terlihat seperti file dan tidak ada di `public/`.
3. **Unknown `/api/*` vs CMS `/api/v1`.** Route CMS sayagi 0.7 berada di `/api/v1/*`. `ApiNotFoundMiddleware` memanggil `Route::dispatch()` dan mengembalikan JSON 404 untuk path yang tidak dikenal, sehingga fallback halaman sayagi tidak menangkapnya. Jangan membuat catch-all `/api/{path}` karena route variabel itu akan menutupi route statis plugin/CMS dan memicu `BadRouteException`.
4. **Static file dilayani sebelum route.** File yang ada di `public/` tidak melewati global middleware; middleware hanya melihat request yang tidak menemukan file.
5. **Panel & SPA berbagi cookie domain.** Session panel memakai `SameSite=Lax`; jangan ubah ke `None` tanpa HTTPS + `Secure`.

## 11. Build dan deployment

### 11.1 Build

```bash
composer build                  # npm --prefix frontend run build
```

Hasil: `public/spa/index.html`, `public/spa/assets/*`, `public/spa/favicon.svg`.

### 11.2 Proses produksi

```bash
php start.php start             # foreground
php start.php start -d          # daemon
php start.php reload            # reload kode tanpa downtime
php start.php stop
```

- Worker: `WEBMAN_WORKERS` (default 4).
- File monitor aktif saat `php start.php start` tanpa `-d`; matikan di produksi (mode daemon) atau lewat `-d`.
- `runtime/` harus writable (log, session, cache).
- `public/uploads/` harus writable (avatar).

### 11.3 Reverse proxy

Webman adalah HTTP server mandiri. Nginx cukup mem-proxy seluruh request:

```nginx
location / {
    proxy_pass http://127.0.0.1:8989;
    proxy_http_version 1.1;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
}
```

Untuk performa, aset statis (`/spa/`, `/panel_theme/`, `/page_theme/`, `/uploads/`) boleh dilayani langsung oleh Nginx dari folder `public/`.

### 11.4 Checklist produksi

- `APP_ENV=production`, `APP_DEBUG=false`.
- `APP_KEY` dan `JWT_SECRET` unik, >= 32 karakter, tidak di-commit.
- HTTPS + `SESSION_SECURE=true`.
- `CORS_ALLOWED_ORIGINS` hanya origin yang benar.
- `CACHE_STORE=redis`, `SESSION_DRIVER=redis` untuk multi-node.
- Pastikan ekstensi PHP `redis` terpasang (`ext-redis`).
- Backup database sebelum `php webman sayagi:update` (perintah itu menimpa config sayagi).

## 12. Testing dan quality gates

| Gate | Perintah | Cakupan |
|---|---|---|
| PHP unit | `php vendor/bin/phpunit --testsuite Unit` | `JwtService`, `AuthValidator`, `ValidationException`, `Queue`, `DemoJob`, `Encrypter`, `TraceContext`, katalog `ErrorCode` |
| PHP smoke | `php vendor/bin/phpunit --testsuite Feature` | `/api/health`, `/health`, `/health/ready`, `/status`, kode error 401/404/422, login + `/api/auth/me`, `/dashboard`, PWA assets (butuh server) |
| JS unit | `npm --prefix frontend run test` | `api.ts`, `errors.ts`, `storage.ts`, `pwa.ts`, `features.ts` |
| Tipe | `npm --prefix frontend run check` | `svelte-check` |
| Static analysis | `composer stan` | PHPStan level 5 (`app`, `support`, `config`) |
| Lint | `composer lint` | Pint + ESLint |
| Format | `npm --prefix frontend run format:check` | Prettier |
| Katalog error | `composer errors:check` | `docs/ERROR_CODES.md` + TS generated sinkron |
| Build | `composer build` | Vite production build |
| Keamanan dependency | `.github/workflows/security-audit.yml` | `composer audit` + `npm audit` mingguan |
| CI | `.github/workflows/ci.yml` | dua job: backend (termasuk PHPStan + katalog) dan frontend |

Feature test otomatis skip jika `http://127.0.0.1:8989` tidak dapat dihubungi, dan test PWA skip bila `public/spa/` belum dibuild. Di CI, server dijalankan lebih dulu dan kredensial admin diberikan lewat `TEST_ADMIN_*`.

## 13. Resep ekstensi

### 13.0 Menentukan permukaan fitur

Peruntukan fitur ditentukan saat kickoff project (§1.2), bukan dari nama permukaan. Tanyakan dulu
permukaan yang dipakai, lalu petakan kebutuhan fitur:

| Kebutuhan fitur | Permukaan yang bisa dipakai | Lokasi |
|---|---|---|
| Collection/CRUD sederhana + API | Sayagi CMS (jika panel dipilih) | `/panel/cms` (schema builder) → `/api/v1/{slug}` |
| Backoffice/CRUD/datatable | Sayagi panel (jika dipilih) | `plugin/<nama>/app/controller/admin/` + view; `#[RequirePrivilege]` |
| Halaman publik, landing, form, laporan, UI desktop | Halaman sayagi (jika dipilih) | `app/pages/{slug}/` atau `plugin/<nama>/app/` |
| Alur SPA/mobile/offline/UI interaktif | Svelte (jika dipilih) | `frontend/src/routes/` (Framework7 untuk mobile, daisyUI untuk web) |
| Data untuk Svelte atau klien lain | API JSON | `app/controller/Api/` atau `plugin/<nama>/app/controller/api/` |

Satu fitur boleh memakai beberapa permukaan sekaligus. Jangan menduplikasi fitur yang sama tanpa
alasan kuat (mis. versi ringkas untuk mobile). Implementasi dimulai dari plugin fitur (§13.13).

### 13.1 Menambah endpoint API

1. Buat `app/controller/Api/ProductController.php`:

   ```php
   final class ProductController
   {
       public function index(Request $request)
       {
           $rows = Db::table('products')->get();
           return ApiResponse::success($rows);
       }
   }
   ```

2. Daftarkan di `config/route.php`:

   ```php
   Route::get('/api/products', [ProductController::class, 'index']);
   ```

   Untuk endpoint terproteksi, masukkan ke group `/api` yang sudah memakai `ApiAuthMiddleware`.

3. Validasi input dengan `webman/validation` (`app\validation\*Validator` atau `#[Validate]`); jangan pernah mengembalikan `password`, `token`, `otp`, atau `session_id`.

### 13.2 Menambah halaman Svelte (Framework7 atau daisyUI)

Pilih varian sesuai UI stack yang disepakati saat kickoff.

**Framework7 (mobile app).**

1. Buat `frontend/src/routes/Products.svelte` dengan root `<Page>` + `<Navbar>`:

   ```svelte
   <script lang="ts">
     import { Page, Navbar, List, ListItem } from 'framework7-svelte'
   </script>

   <Page name="products">
     <Navbar title="Produk">
       {#snippet left()}
         <Link panelOpen="left" iconF7="bars" />
       {/snippet}
     </Navbar>
     <List inset strong>
       <ListItem title="Contoh" />
     </List>
   </Page>
   ```

2. Daftarkan di `frontend/src/App.svelte`:

   ```ts
   const routes = [
     { path: '/', component: HomePage },
     { path: '/login/', component: LoginPage },
     { path: '/dashboard/', component: DashboardPage },
     { path: '/products/', component: ProductsPage },
     { path: '(.*)', component: NotFoundPage },
   ]
   ```

3. Navigasi dengan `href="/products/"` pada komponen F7, atau `f7router.navigate('/products/')`.
4. Jalankan `npm --prefix frontend run check`.

**daisyUI (web app biasa).**

1. Buat komponen Svelte biasa tanpa Framework7:

   ```svelte
   <script lang="ts">
     let products = $state<{ id: number; name: string }[]>([])
   </script>

   <div class="p-4 space-y-4">
     <h1 class="text-2xl font-bold">Produk</h1>
     <div class="card bg-base-100 shadow">
       <div class="card-body">
         {#each products as product (product.id)}
           <div class="flex items-center justify-between">
             <span>{product.name}</span>
             <button class="btn btn-primary btn-sm" type="button">Detail</button>
           </div>
         {/each}
       </div>
     </div>
   </div>
   ```

2. Daftarkan komponen di router Svelte/history yang dipilih project.
3. Sesuaikan `config/route.php` dan fallback `/spa/` jika tidak lagi memakai hash `#!/`.
4. Jangan mengimpor Framework7 CSS/JS; jalankan `npm --prefix frontend run check`.

### 13.3 Menambah halaman publik Webman

1. Buat folder `app/pages/products/`.
2. Tambah `PageController.php`:

   ```php
   namespace app\pages\products;

   use app\pages\BaseController;

   class PageController extends BaseController
   {
       public function getData(Request $request): void
       {
           $this->data['items'] = Db::table('products')->get();
       }
   }
   ```

3. Tambah `template.php`; variabel `$items` tersedia karena `getData()` diekstrak oleh `pageView()`.
4. Layout otomatis memakai `app/pages/_layouts/index.php`.

### 13.4 Menambah migrasi aplikasi

```bash
php webman make:migration CreateProductsTable
# edit database/migrations/*_create_products_table.php
composer migrate:app
```

### 13.5 Menambah privilege panel

1. Tambahkan definisi di `config/plugin/panel/privileges.yml` (format `feature.action`).
2. Gunakan di controller panel:

   ```php
   #[RequirePrivilege('product.read')]
   public function index(Request $request) { /* ... */ }
   ```

3. Untuk API, cek `is_super`/`rolePrivileges` di controller atau buat middleware khusus.

### 13.6 Menambah menu panel

Edit `config/plugin/panel/menu.yml`; setiap item bisa punya `privilege` yang memfilter tampilannya.

### 13.7 Override view sayagi

Salin file dari `vendor/yllumi/sayagi/src/app/view/...` ke:

```text
app/view/overrides/yllumi/sayagi/<path-yang-sama>.php
```

Helper `cell()`/`render()` milik sayagi akan memprioritaskan folder override ini.

### 13.8 Menambah kode error baru

1. Tambahkan case di `app/support/ErrorCode.php` dengan format `SBZ-<DOMAIN>-<NNN>`.
2. Isi `httpStatus()`, `title()`, `message()`, `cause()`, `troubleshooting()`, dan `logLevel()`.
3. Jalankan `php webman error:catalog` (menulis docs + TS) dan commit hasilnya.
4. Gunakan `ApiResponse::fail(ErrorCode::CaseBaru)` — jangan menulis pesan error manual.
5. Jalankan `composer errors:check` dan `composer stan`.

### 13.9 Endpoint dengan rate limit, validasi, audit, dan privilege

```php
public function store(Request $request)
{
    $denied = Authorization::requirePrivilege($request->user, 'product.write');
    if ($denied !== null) {
        return $denied;
    }

    $limit = RateLimiter::check('product-write:' . $request->user->id, 60, 60);
    if (!$limit['allowed']) {
        return ApiResponse::fail(ErrorCode::RateLimited)
            ->withHeader('Retry-After', (string) $limit['retry_after']);
    }

    $validator = ProductValidator::make(RequestInput::all($request));

    if ($validator->fails()) {
        return ApiResponse::fail(
            ErrorCode::ValidationFailed,
            null,
            $validator->errors()->toArray(),
        );
    }

    $validated = $validator->validated();

    // ... simpan data

    AuditLogger::record('product.created', [
        'actor_id' => $request->user->id,
        'request' => $request,
        'subject_type' => 'product',
        'subject_id' => $id,
    ]);

    return ApiResponse::success($data, 'Produk dibuat.', 201);
}
```

### 13.10 Menyimpan data PII terenkripsi

```php
use app\support\Encrypter;

// tulis
Db::table('customers')->insert([
    'nik_encrypted' => Encrypter::encrypt($nik),
    'nik_index' => Encrypter::blindIndex($nik), // untuk pencarian exact
]);

// baca
$nik = Encrypter::decrypt($row->nik_encrypted);
```

- Jangan mengenkripsi kolom yang butuh `LIKE`/range query; simpan blind index terpisah.
- Rotasi `APP_KEY` harus diikuti dekripsi + enkripsi ulang seluruh data.
- Jangan pernah menaruh ciphertext di log atau respons API.

### 13.11 Validasi attribute (`#[Validate]` / `#[Param]`)

```php
use support\validation\annotation\Validate;

#[Validate(
    rules: ['name' => 'required|string|max:255'],
    attributes: ['name' => 'Nama'],
)]
public function store(Request $request)
{
    // data sudah divalidasi oleh Webman\Validation\Middleware
}
```

- Middleware didaftarkan terakhir di `config/middleware.php` (setelah Trace/CORS).
- Kegagalan melempar `app\exception\ValidationException` → `SBZ-VALIDATION-001`.
- Exception hanya membawa pesan pertama; untuk `errors` per field gunakan validasi manual dengan `fails()`/`errors()->toArray()`.

### 13.12 Menambah job queue

```bash
php webman redis-queue:consumer SendInvoice
# menghasilkan app/queue/redis/SendInvoice.php
```

```php
final class SendInvoice implements Consumer
{
    public string $queue = 'send-invoice';
    public string $connection = 'default';

    public function consume($data): void
    {
        // idempoten: aman dijalankan ulang
    }
}
```

Producer dari controller/service:

```php
use app\support\Queue;

Queue::push('send-invoice', ['invoice_id' => $id], 30); // delay 30 detik
```

- Jangan menaruh password/token/PII mentah di payload; kirim ID dan baca ulang dari DB.
- Job harus idempoten karena retry bisa terjadi.
- Naikkan `REDIS_QUEUE_CONSUMER_COUNT` bila backlog; pantau `php webman queue:stats`.

### 13.13 Membuat plugin fitur baru (disarankan)

Setiap fitur baru sebaiknya dibungkus sebagai app-plugin di `plugin/<nama>/`. Contoh lengkap ada di
`plugin/todo/`, yang mendemonstrasikan satu fitur dengan panel, API JSON, dan halaman sayagi.

1. Buat struktur dasar:

   ```text
   plugin/<nama>/
   ├── config/app.php           # enable + versi
   ├── config/route.php         # route panel/API/page
   ├── config/middleware.php    # kosongkan bila plugin juga punya route publik
   ├── app/controller/admin/    # controller panel (extends AdminController)
   ├── app/controller/api/      # controller JSON
   ├── app/model/
   ├── app/service/             # logika bisnis bersama admin + API
   ├── app/view/admin/<nama>/   # view panel
   └── database/migrations/     # migrasi Phinx plugin
   ```

2. Daftarkan route di `plugin/<nama>/config/route.php` hanya untuk permukaan yang dipakai project —
   mis. `/app/<nama>` untuk panel dan `/api/<nama>` untuk JSON API.

3. Jalankan migrasi plugin dengan `php webman migrate <nama>`, atau `composer migrate`
   (`php webman migrate -a`) untuk semua plugin.

4. Letakkan logika bisnis di `app/service/`; controller panel dan API cukup memanggil service yang
   sama. Lihat `plugin/todo/app/service/TodoService.php`.

5. Amankan controller panel dengan `#[RequirePrivilege]` (atau warisi `AdminController` seperti
   contoh) dan API dengan `Authorization::requirePrivilege()` atau `ApiAuthMiddleware` sesuai
   kebutuhan.

6. Jika fitur juga tampil sebagai halaman sayagi, buat `app/pages/<nama>/` yang memanggil API atau
   service plugin (contoh: `app/pages/todo/`).

7. Jika fitur juga tampil di Svelte, tambahkan route di `frontend/src/routes/` dan konsumsi endpoint
   plugin lewat `src/lib/api.ts`.

Verifikasi: `php webman route:list` menampilkan route plugin, `composer migrate` menjalankan migrasi
plugin, dan route yang dipilih merespons sesuai harapan.

## 14. Keputusan arsitektur (ringkas)

| Keputusan | Alasan | Konsekuensi |
|---|---|---|
| Tiga permukaan fitur yang setara | Project memilih permukaan sesuai kebutuhan, bukan peran bawaan | Peruntukan ditentukan saat kickoff (§1.2) |
| Sayagi panel untuk backoffice | Semua modul admin sudah ada; menulis ulang mahal | Session auth; route plugin di `/app/<fitur>` |
| Halaman sayagi untuk PHP/SSR | Cocok untuk halaman publik, dashboard, form, laporan, UI desktop | Halaman baru ditambah di `app/pages/` atau plugin |
| Svelte untuk SPA/PWA | Installable, app shell offline, HMR cepat; UI dipilih sesuai target | Butuh JWT + CORS bila origin terpisah |
| Fitur baru sebagai plugin | Batas modul jelas; migration/route/controller/view di satu tempat | Perlu struktur plugin; contoh `plugin/todo/` |
| Headless CMS sayagi 0.7 | Schema builder + REST API otomatis tanpa controller per collection | Route CMS di `/api/v1`; unknown `/api/*` ditangani `ApiNotFoundMiddleware` |
| Framework7 untuk mobile app | Transisi native-style, page stack, pull-to-refresh, hash `#!/` | URL berisi `#!/`; SEO terbatas; bundle lebih besar |
| daisyUI + Tailwind untuk web app | Komponen web biasa tanpa Framework7, styling utility-first | Perlu router history + penyesuaian fallback server |
| Base `/spa/`, bukan `/app/` | `/app/{plugin}` reserved Webman | Sedikit tidak lazim, tetapi aman |
| JWT + Phpass + `jwt_sessions` | Satu sumber user dengan panel; token bisa dicabut per perangkat | Setiap request terautentikasi membaca tabel sesi (murah, terindeks `jti`) |
| Kode error terpusat + katalog digenerate | Pesan konsisten, support bisa menelusuri `SBZ-*`, frontend/backend tidak drift | Wajib menjalankan `error:catalog` setiap menambah kode |
| `webman/redis-queue` untuk background job | Retry/failed queue/delayed job tanpa infrastruktur tambahan; Redis sudah wajib | Job tidak boleh mengandalkan exactly-once; consumer harus idempoten |
| `webman/validation` + rule set reusable | Aturan validasi standar (illuminate), pesan `id` bawaan, attribute `#[Validate]`/`#[Param]` | Exception attribute hanya membawa error pertama; validasi manual dipakai untuk error per field |
| Log JSON + `trace_id` | Korelasi lintas layer dan siap dikirim ke collector | Log mentah kurang ramah dibaca manusia (`LOG_JSON=false` untuk lokal) |
| `CACHE_STORE=file` default | Panel tetap jalan tanpa Redis | Cache tidak dibagi antar node |
| `app/pages` sengaja minimal | Cukup untuk beranda, dashboard, dan contoh todo; menambah halaman itu mudah | Halaman kaya ditambah manual atau lewat plugin |
| Halaman statis Svelte dilayani Webman | Satu origin di produksi, CORS tidak wajib | Build harus dijalankan sebelum deploy |
| Manifest PWA berekstensi `.json` | MIME map Workerman tidak memuat `webmanifest` | Nama file kurang konvensional, tetapi MIME benar |

## 15. Batasan dan known issues

1. **MySQL/MariaDB saja.** Migrasi sayagi memakai `engine`, `charset`, dan `ON DUPLICATE KEY UPDATE` yang spesifik MySQL. SQLite tidak didukung.
2. **`sayagi:install` tidak dipanggil otomatis.** Boilerplate sudah membawa `app/pages` minimal dan `config/view.php` Raw. Menjalankan `sayagi:install` akan menawarkan template `basic`/`mobile` dan me-rename `IndexController` (tidak ada di project ini). Tidak diperlukan.
3. **`sayagi:update` menimpa config.** Perintah itu menyalin ulang `config/plugin/yllumi/sayagi/*.php` dan `config/plugin/panel/settings/*.yml`. Commit/backup dulu.
4. **Redis New Key modal (sayagi 0.7.2).** Ada ekspresi Alpine dengan escaping salah di `src/app/view/redis/index.php` yang memunculkan error `Invalid or unexpected token`. Bisa diperbaiki dengan override di `app/view/overrides/yllumi/sayagi/redis/index.php` bila diperlukan.
5. **Route CMS tidak ikut ter-publish saat upgrade.** `composer update` tidak menimpa `config/plugin/yllumi/sayagi/route.php`; merge blok CMS dari `vendor/yllumi/sayagi/src/config/route.php`, lalu jalankan `php webman migrate sayagi`.
6. **Migrasi CMS butuh `php webman migrate sayagi`.** Tanpa itu, menu Collections dan API `/api/v1` tidak berfungsi.
7. **CORS CMS default `*`.** `config/plugin/yllumi/sayagi/app.php` → `cms.cors_origin` membuka semua origin; batasi ke origin tepercaya di produksi.
8. **Revokasi JWT berbasis tabel.** Token dicabut lewat `jwt_sessions` (logout, rotasi, logout global, cabut perangkat). Token lama yang tidak punya baris sesi tetap valid; hapus/rotasi `JWT_SECRET` untuk membatalkan semuanya.
9. **Tidak ada SSR untuk SPA.** Halaman web yang SEO-friendly harus memakai `app/pages` (PHP) atau menambahkan prerender.
10. **Jangan campur design system.** Panel sayagi (Bootstrap/Alpine) dan SPA (Framework7 atau daisyUI) punya komponen berbeda. Jangan mencampur Framework7 dan daisyUI/Tailwind dalam satu frontend.
11. **Kompatibilitas versi.** Svelte 5 + Vite 8 + Vitest 5 + ESLint 10 membutuhkan Node 22+.
12. **Ukuran bundle Framework7 (varian Framework7).** `framework7/bundle` menambah ±265 KB gzip JS dan ±74 KB gzip CSS. Untuk mengecilkan, impor komponen F7 satu per satu atau code-split route dengan `asyncComponent`.
13. **`View` tanpa `url` (varian Framework7).** Jangan set `url="/"` saat inisialisasi `<View main>`; itu menimpa hash sehingga deep link `#!/dashboard/` selalu jatuh ke beranda.
14. **`ListInput` tidak memakai `bind:value` (varian Framework7).** Gunakan `onInput={(e) => (state = e.target.value)}` (prop `value` hanya satu arah).
15. **Slot Navbar berupa snippet (varian Framework7).** `NavLeft`/`NavRight` adalah komponen; isi slot navbar sebaiknya memakai `{#snippet left()}` / `{#snippet right()}` agar berada di dalam `.navbar-inner`.
16. **Service worker dan cache.** Setelah deploy, pengguna bisa memakai app shell lama sampai SW baru aktif. Naikkan versi `CACHE` di `sw.js` bila strategi berubah.
17. **PWA butuh HTTPS.** Selain `localhost`, service worker hanya aktif pada secure context.
18. **Dashboard pengguna memakai session panel.** `/dashboard` mengenali user dari `session('user')` yang di-set saat login `/panel`. Jika nanti dashboard web butuh auth terpisah, tambahkan guard sendiri, bukan membaca session panel dari SPA.
19. **Middleware validasi harus berada setelah Trace/CORS.** Plugin mendaftarkannya lewat key `'@'` yang berjalan paling luar; karena itu `config/plugin/webman/validation/middleware.php` dikosongkan dan `Webman\Validation\Middleware` didaftarkan terakhir di `config/middleware.php`. Jangan mengembalikannya ke config plugin.
20. **Attribute validation hanya membawa error pertama.** `support\validation\ValidationException` dibuat dengan satu pesan; untuk respons `errors` per field gunakan `AuthValidator::make(...)->fails()` + `errors()->toArray()` (lihat `AuthController::login`).
21. **`trace_id` disimpan statis per proses.** Workerman memproses satu request per proses, jadi aman untuk deployment standar. Jika nanti memakai coroutine/paralel dalam satu proses, pindahkan ke `support\Context`.
22. **Maintenance punya dua saklar.** `MAINTENANCE_MODE` (env) dan `runtime/maintenance.json` (command). `maintenance:off` hanya menghapus berkas; periksa `maintenance:status`.
23. **Tabel baru butuh migrasi aplikasi.** `audit_logs` dan `jwt_sessions` dibuat oleh `composer migrate:app`, bukan `php webman migrate -a`. Tanpa tabel itu aplikasi tetap jalan (fail-open) tetapi audit/revokasi tidak aktif.
24. **Katalog error digenerate.** Jangan edit `docs/ERROR_CODES.md` atau `frontend/src/lib/error-catalog.generated.ts` manual; ubah `ErrorCode.php` lalu regenerate.
25. **Consumer hanya berjalan bersama Webman.** `php start.php start` / `composer dev` / Docker entrypoint menjalankan proses `redis_consumer`; CLI satu-off (`queue:demo`) hanya mengirim pesan. Di Windows gunakan `php windows.php`.
26. **Gunakan `Queue::push()` untuk job penting.** `pushAsync()` memakai `Client::send()` (fire-and-forget) dan bisa kehilangan pesan bila proses restart sebelum tersinkron ke Redis.
27. **Failed queue bersifat global.** Key `{redis-queue}-failed` (dengan prefix) menampung semua queue; retry otomatis mengikuti `max_attempts`/`retry_seconds`. Job yang terus gagal harus diperbaiki dulu sebelum di-requeue manual.
