# Sayagi Svelte Boilerplate

Starter project untuk memulai aplikasi baru dengan **Webman 2**, **[yllumi/sayagi](https://github.com/yllumi/sayagi)**, dan **Svelte 5**.

## Peruntukan fitur

Setiap permukaan punya peran yang tegas dan tidak saling tumpang tindih:

| Permukaan | Peruntukan | Lokasi | URL | Autentikasi |
|---|---|---|---|---|
| **Panel admin** | Administrasi: user, role, privilege, menu, setting, Redis, email | `vendor/yllumi/sayagi` | `/panel` | Session + Phpass |
| **Halaman sayagi** | Dashboard pengguna versi web (PHP, SSR) | `app/pages/` | `/`, `/dashboard` | Session panel |
| **Svelte** | Aplikasi mobile (PWA), installable, dipakai di HP | `frontend/` → `public/spa/` | `/spa/` | JWT |

Aturan singkat:

- Fitur **administratif** (mengelola data orang lain) → panel `/panel`.
- Fitur **pengguna versi web/desktop** (dashboard, profil, laporan) → halaman di `app/pages/`.
- Fitur **pengguna versi mobile/offline** → SPA Svelte + Framework7 di `frontend/`, disajikan sebagai PWA.
- Halaman baru di SPA dibuat sebagai komponen `Page` Framework7 dan didaftarkan di `src/App.svelte`.

Jangan menaruh fitur administrasi di SPA, dan jangan menaruh alur mobile-first di `app/pages/`.

## Fitur

- Webman 2 dengan locale `id` dan zona waktu `Asia/Jakarta` (tanpa wizard interaktif).
- `webman/console`, `webman/database`, `webman/redis`, dan `webman/validation` terpasang; **tanpa** template engine.
- Panel admin sayagi: user, role, privilege, dynamic entry, menu, settings, Redis browser, profil.
- JSON API dengan login JWT yang memverifikasi password lewat `Phpass` milik sayagi (satu sumber user dengan panel).
- Aplikasi mobile Svelte 5 + TypeScript + Vite + **Framework7 9** (`framework7-svelte`): page transition native-style, komponen mobile (navbar, list, card, FAB, pull-to-refresh), hash router `#!/`.
- Contoh halaman Svelte: beranda, login, dashboard (profil, privilege, JWT claims, health check DB/Redis), 404 — memakai komponen Framework7.
- Contoh halaman sayagi: beranda, dashboard pengguna (`/dashboard`, membaca session panel), 404.
- PWA: manifest, service worker (app shell + runtime cache terbatas, network-first untuk navigasi), ikon 192/512/maskable, theme-color light/dark.
- Mobile-first: viewport, safe-area, `theme: 'auto'` (iOS/Material), panel drawer, dan pull-to-refresh.
- Validasi server-side dengan **`webman/validation`** (illuminate/validation): rule set reusable di `app/validation/`, attribute `#[Validate]`/`#[Param]`, pesan Indonesia, dan error per field pada envelope API.
- Background job dengan **`webman/redis-queue`**: producer sinkron/async, delayed job, retry otomatis, failed queue, consumer process, dan command demo (`queue:demo`) + statistik (`queue:stats`).
- Pondasi produksi: katalog kode error `SBZ-*` (dokumen + tipe TypeScript digenerate), structured JSON logging dengan `trace_id`, health/readiness probe, halaman `/status`, audit log, rate limit login, rotasi & pencabutan sesi, feature flag, maintenance mode, dan skrip backup/uji restore.
- PHPUnit, Vitest, Pint, PHPStan, ESLint, Prettier, `svelte-check`, GitHub Actions, dan Docker Compose.
- `composer dev` menjalankan Webman + Vite sekaligus.

## Rekomendasi package

Package berikut dipertimbangkan untuk kebutuhan pengembangan dan **belum** masuk
`require` `composer.json`: `webman/cache`, `webman/limiter`,
`symfony/translation`, `webman/captcha`, `webman/event`, dan
`workerman/crontab`. Status dependency transitif, constraint PHP 8.2, dan kapan
sebaiknya dipakai dijelaskan di
[docs/RECOMMENDED_PACKAGES.md](./docs/RECOMMENDED_PACKAGES.md).

## Persyaratan

- PHP **>= 8.2** dengan ekstensi `gd`, `pdo_mysql`, `mbstring`, `openssl`, dan `redis` (`ext-redis`)
- Composer 2
- MySQL 8+ atau MariaDB (sayagi memakai SQL yang spesifik MySQL)
- Node.js 22+ dan npm
- Redis (disarankan; dipakai Redis browser dan bisa dipakai cache/session)

Buat database MySQL terlebih dahulu (Docker membuatnya otomatis):

```sql
CREATE DATABASE sayagi_svelte CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
```

## Membuat project baru

```bash
composer create-project yllumi/sayagi-svelte-boilerplate nama-app
cd nama-app

# post-create-project-cmd menawarkan npm install, migrasi, dan admin pertama.
# Jika semua ditolak/dilewati, jalankan setup lengkap:
composer setup

composer dev
```

`composer create-project` menjalankan `post-create-project-cmd` yang:

1. menyalin `.env.example` → `.env`,
2. membuat `APP_KEY` dan `JWT_SECRET`,
3. membuat direktori `runtime/` dan `public/spa/`.

Dalam mode interaktif, langkah `npm install`, migrasi, dan pembuatan admin ditawarkan; semuanya bisa dijawab **tidak** dan dijalankan nanti lewat `composer setup`. Database harus sudah dibuat sebelum migrasi.

Setelah `composer dev`:

- Aplikasi mobile (Vite + Framework7): <http://localhost:5473/> (proxy `/api` ke Webman)
- Dashboard pengguna (sayagi): <http://localhost:8989/dashboard>
- Panel admin: <http://localhost:8989/panel>
- Build PWA: <http://localhost:8989/spa/>

### Jika paket belum ada di Packagist

Daftarkan repository GitHub ke Packagist, lalu beri tag rilis (mis. `v0.1.0`). Alternatif tanpa Packagist:

```bash
composer create-project \
  --repository='{"type":"vcs","url":"https://github.com/yllumi/sayagi-svelte-boilerplate"}' \
  yllumi/sayagi-svelte-boilerplate nama-app
```

## Instalasi manual (dari checkout repo ini)

```bash
composer install
cp .env.example .env
composer setup
```

`composer install` otomatis mem-publish konfigurasi & aset sayagi lewat Composer plugin-nya, dan membuat launcher `webman`.

## Konfigurasi

Semua konfigurasi runtime ada di `.env`. Nilai penting:

| Variabel | Default | Keterangan |
|---|---|---|
| `APP_NAME` | `Sayagi Svelte` | Nama aplikasi (halaman & panel) |
| `APP_ENV` | `local` | `local`, `staging`, `production` |
| `APP_DEBUG` | `true` | **Set `false` di produksi** |
| `APP_URL` | `http://localhost:8989` | URL publik Webman |
| `APP_PORT` | `8989` | Port HTTP Webman |
| `WEBMAN_WORKERS` | `4` | Jumlah worker HTTP |
| `APP_KEY` | — | Digenerate `composer setup` |
| `JWT_SECRET` | — | Digenerate `composer setup` (fallback: `APP_KEY`) |
| `JWT_TTL` | `3600` | Umur token JWT (detik) |
| `CORS_ALLOWED_ORIGINS` | `http://localhost:5473` | Origin yang boleh memanggil `/api/*` dari browser |
| `DB_*` | MySQL lokal | Koneksi database |
| `REDIS_*` | `127.0.0.1:6379` | Koneksi Redis |
| `REDIS_QUEUE_DB` | `2` | Database Redis untuk queue (terpisah dari cache/session) |
| `REDIS_QUEUE_PREFIX` | `sbz-queue-` | Prefix key queue |
| `REDIS_QUEUE_CONSUMER_COUNT` | `2` | Jumlah proses consumer |
| `REDIS_QUEUE_MAX_ATTEMPTS` | `5` | Percobaan konsumsi sebelum masuk failed queue |
| `REDIS_QUEUE_RETRY_SECONDS` | `5` | Basis interval retry (1x, 2x, … detik) |
| `CACHE_STORE` | `file` | `file` atau `redis` |
| `SESSION_DRIVER` | `file` | `file`, `redis`, `redis_cluster` |
| `APP_ENABLE_REGISTRATION` | `false` | Registrasi publik panel |
| `LOG_JSON` | `true` | Log JSON terstruktur; `false` untuk log baris |
| `LOG_LEVEL` | `debug` | Level minimum log (`debug`…`error`) |
| `OPS_ERROR_WEBHOOK` | — | URL collector exception (Loki/Grafana/webhook); kosong = mati |
| `SUPPORT_EMAIL`, `SUPPORT_URL` | — | Kontak support di halaman error/status |
| `MAINTENANCE_MODE` | `false` | Saklar maintenance berbasis environment |
| `MAINTENANCE_ALLOW_IPS` | — | IP yang tetap boleh akses saat maintenance |
| `FEATURE_*` | lihat `.env.example` | Feature flag (`AUDIT_LOG`, `STATUS_PAGE`, `API_DOCS`, `REGISTRATION`) |
| `LOGIN_MAX_ATTEMPTS`, `LOGIN_DECAY_SECONDS` | `5`, `900` | Rate limit login per akun+IP |
| `LOGIN_IP_MAX_ATTEMPTS` | `30` | Rate limit login per IP |
| `SUPER_ROLE_ID` | `1` | Role superadmin (terdokumentasi & diaudit) |
| `AUDIT_RETENTION_DAYS` | `180` | Retensi audit log (`app:prune`) |
| `JWT_SESSION_RETENTION_DAYS` | `30` | Retensi sesi kedaluwarsa (`app:prune`) |
| `ADMIN_*` | — | Dipakai `composer setup` untuk admin pertama |

Judul situs, logo, dan identitas panel dapat diubah dari `/panel/setting` atau default-nya di `config/plugin/panel/settings/site.yml`.

Frontend (Framework7) punya `.env` sendiri (`frontend/.env`, opsional):

| Variabel | Default | Keterangan |
|---|---|---|
| `VITE_API_BASE_URL` | `/api` | Base URL API dari browser |
| `VITE_APP_NAME` | `Sayagi Svelte` | Nama di UI |
| `API_PROXY_TARGET` | `http://127.0.0.1:8989` | Target proxy Vite saat dev |

## Perintah

| Perintah | Keterangan |
|---|---|
| `composer setup` | Env, secret, `npm install`, migrasi + seeder, admin pertama (dengan konfirmasi) |
| `composer dev` | Webman `:8989` + Vite `:5473` dalam satu terminal |
| `composer serve` | Webman saja (`php start.php start`) |
| `composer build` | Build SPA ke `public/spa/` |
| `composer migrate` | Migrasi sayagi + semua plugin (`php webman migrate -a`) |
| `composer seed` | Seeder role sayagi (`SayagiInitSeeder`) |
| `composer migrate:app` | Migrasi project di `database/migrations/` (Phinx) |
| `composer seed:app` | Seeder project di `database/seeds/` (Phinx) |
| `composer admin` | Buat user panel (`php webman sayagi:user:create`) |
| `composer errors:generate` | Regenerate `docs/ERROR_CODES.md` + katalog error TypeScript |
| `composer errors:check` | Verifikasi katalog error sinkron (dipakai CI) |
| `composer prune` | Hapus sesi kedaluwarsa + audit lama |
| `composer stan` | PHPStan (level 5) |
| `composer test` | PHPUnit + Vitest |
| `composer lint` | Pint + ESLint |
| `composer fix` | Pint + Prettier |
| `composer check` | Pint + PHPStan + `svelte-check` |
| `composer security:audit` | `composer audit` + `npm audit` |

Perintah Webman yang sering dipakai:

```bash
php webman migrate -a                 # migrasi sayagi + plugin
php webman db:seed SayagiInitSeeder sayagi
php webman sayagi:user:create "Nama" "username" "email@example.com" "password-min-8" --role=1 --status=active
php webman make:migration CreateProductsTable
php webman route:list
php webman error:catalog              # regenerate katalog error
php webman maintenance:on|off|status  # mode pemeliharaan
php webman app:prune --dry-run        # retensi sesi & audit
php webman make:validator ProductValidator   # rule set validasi baru
php webman redis-queue:consumer MyJob        # generate consumer di app/queue/redis
php webman queue:demo "Halo"                 # kirim job demo ke Redis queue
php webman queue:stats demo                  # waiting/delayed/failed counters
scripts/healthcheck.sh                # probe readiness untuk monitor/cron
```

> Migrasi bawaan `php webman migrate` hanya menangani sayagi dan `plugin/*`.
> Migrasi aplikasi sendiri ada di `database/migrations/` dan dijalankan dengan
> `composer migrate:app` (memakai `config/migration.php`).

## Akun admin

`composer setup` menanyakan nama, username, email, dan password admin pertama (role `Super`). Untuk membuat user tambahan:

```bash
php webman sayagi:user:create "Budi" "budi" "budi@example.com" "secret123" \
  --role=2 --phone="081234567890" --status=active
```

Akun yang sama bisa login ke panel (`/panel`) dan ke SPA (`/spa/#/login`).

## API

Sukses:

```json
{ "success": true, "message": "OK", "data": { } }
```

Gagal (selalu ada `code` dan `trace_id`):

```json
{
  "success": false,
  "code": "SBZ-AUTH-001",
  "message": "Username/email atau password salah.",
  "trace_id": "sbz-0123456789abcdef01234567",
  "errors": { "field": ["Pesan validasi."] }
}
```

Semua kode error beserta penyebab dan langkah troubleshooting ada di
[docs/ERROR_CODES.md](./docs/ERROR_CODES.md). Kontrak lengkap: `GET /api/openapi.json`
(sumber: [docs/openapi.json](./docs/openapi.json)).

| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| `GET` | `/health` | — | Liveness probe |
| `GET` | `/health/ready` | — | Readiness (DB, Redis, storage, disk) |
| `GET` | `/status` | — | Halaman status layanan (HTML) |
| `GET` | `/api/health` | — | Health JSON; `?deep=1` memeriksa DB & Redis |
| `GET` | `/api/features` | — | Feature flag aktif |
| `GET` | `/api/openapi.json` | — | Kontrak OpenAPI |
| `POST` | `/api/auth/login` | — | Body: `{"username": "...", "password": "..."}` (atau `email`) |
| `POST` | `/api/auth/refresh` | Token | Rotasi token (token lama dicabut) |
| `GET` | `/api/auth/me` | Token | Profil, role, privilege, JWT claims |
| `POST` | `/api/auth/logout` | Token | Cabut token aktif |
| `POST` | `/api/auth/logout-all` | Token | Cabut semua sesi |
| `GET` | `/api/auth/sessions` | Token | Daftar sesi/perangkat |
| `DELETE` | `/api/auth/sessions/{id}` | Token | Cabut satu sesi |
| `GET` | `/api/audit-logs` | Token + `audit.read` | Audit log (superadmin selalu boleh) |

Contoh:

```bash
curl -s http://localhost:8989/api/health?deep=1
curl -s -X POST http://localhost:8989/api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"admin","password":"Admin123!"}'
```

## Struktur singkat

```text
app/
├── command/               # error:catalog, maintenance:*, app:prune
├── validation/            # rule set webman/validation (AuthValidator, ...)
├── controller/Api/        # endpoint JSON (Auth, Me, Health, Features, Audit, OpenAPI)
├── exception/Handler.php  # error JSON + halaman error ramah
├── middleware/            # Trace, CORS, Maintenance, JWT, asset guard
├── pages/                 # halaman web: beranda + dashboard pengguna
├── service/               # JwtService, TokenService, AuditLogger, RateLimiter
├── queue/redis/           # consumer webman/redis-queue (DemoJob)
├── support/               # ErrorCode, TraceContext, Authorization, Encrypter, Queue
└── view/                  # template error & status (mandiri, tanpa DB)
config/
├── features.php           # feature flag
├── ops.php                # support, maintenance, error webhook, retensi
├── security.php           # batas login & superadmin role
├── plugin/panel/          # menu.yml, privileges.yml, settings/
├── plugin/webman/         # validation + redis-queue config
├── plugin/yllumi/sayagi/  # config hasil publish sayagi
├── route.php              # /health, /status, /api/*, /spa/
└── migration.php          # Phinx untuk migrasi aplikasi
database/migrations/       # migrasi aplikasi (audit_logs, jwt_sessions)
docs/                      # ERROR_CODES, OPERATIONS, DATA_MIGRATION, modul, OpenAPI
frontend/                  # Svelte 5 + Vite + TypeScript + Framework7 (PWA mobile)
public/spa/                # hasil build SPA (gitignored)
scripts/                   # backup.sh, restore.sh, verify-backup.sh, healthcheck.sh
```

Penjelasan lengkap: **[ARCHITECTURE.md](./ARCHITECTURE.md)**.

## Testing & kualitas

```bash
composer test          # PHPUnit (unit + smoke HTTP/PWA) + Vitest
composer test:php
composer test:js
composer lint          # Pint --test + ESLint
composer stan          # PHPStan level 5 (app, support, config)
composer check         # Pint --test + PHPStan + svelte-check
composer errors:check  # katalog error sinkron dengan ErrorCode
# Validasi: tests/Unit/AuthValidatorTest.php + tests/Unit/ValidationExceptionTest.php
# Queue: tests/Unit/QueueTest.php + tests/Unit/DemoJobTest.php
```

Test smoke HTTP mencakup `/api/health`, `/health`, `/health/ready`, `/status`,
endpoint terproteksi tanpa token (kode `SBZ-AUTH-004` + `trace_id`), validasi login,
login + `/api/auth/me`, halaman `/dashboard` (logged-out), 404, serta aset PWA
(`manifest.json`, ikon, `sw.js`).

Test fitur PHPUnit memanggil server yang sedang berjalan di `http://127.0.0.1:8989`; jika tidak ada, test tersebut di-skip. Untuk menguji login:

```bash
TEST_ADMIN_USERNAME=admin TEST_ADMIN_PASSWORD='Admin123!' php vendor/bin/phpunit
```

## Docker

Docker memakai file environment terpisah agar tidak bertabrakan dengan `.env` host
(phpdotenv Webman menimpa environment container):

```bash
cp .env.docker.example .env.docker
docker compose up -d --build
```

- App: <http://localhost:8989>
- MySQL: `127.0.0.1:3311` (user `sayagi` / password `secret`)
- Redis: `127.0.0.1:6380`

Jalankan SPA dev server di dalam Compose:

```bash
docker compose --profile frontend up -d
```

Jalankan migrasi saat container start:

```bash
RUN_MIGRATIONS=1 docker compose up -d
```

Setelah stack hidup, buat admin pertama:

```bash
docker compose exec app php webman sayagi:user:create \
  "Administrator" "admin" "admin@example.com" "Admin123!" --role=1 --status=active
```

## Deployment

1. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`.
2. Pastikan `APP_KEY` dan `JWT_SECRET` kuat (>= 32 karakter) dan berbeda per environment.
3. `composer install --no-dev --optimize-autoloader`
4. `composer build` (butuh Node saat build; hasilnya statis di `public/spa/`).
5. Jalankan `php start.php start` di bawah systemd/supervisor, atau gunakan Docker.
6. Arahkan reverse proxy (Nginx/Caddy) ke `127.0.0.1:8989`.
7. Batasi `CORS_ALLOWED_ORIGINS` ke domain SPA jika SPA di-host terpisah.
8. Pastikan `runtime/` dan `public/uploads/` writable oleh user proses.
9. Set `OPS_ERROR_WEBHOOK` dan kirim log JSON ke collector; buat alert di `/health/ready`.
10. Jadwalkan `scripts/backup.sh` harian dan `scripts/verify-backup.sh` mingguan.
11. Jalankan migrasi aplikasi: `composer migrate:app`.

Environment staging tersedia di `.env.staging.example`; lihat
[docs/OPERATIONS.md](./docs/OPERATIONS.md) untuk backup, insiden, maintenance, dan SLA.

## Troubleshooting

| Gejala | Penyebab / solusi |
|---|---|
| `/spa/` mengembalikan 503 | Belum di-build. Jalankan `composer build`. |
| Login API 503 | Database belum siap. Jalankan `composer migrate` + `composer seed`. |
| `JWT_SECRET ... belum dikonfigurasi` | Jalankan `composer setup` atau isi `JWT_SECRET` min. 32 karakter. |
| Panel 500 | Cek koneksi MySQL dan jalankan migrasi sayagi. |
| Aset `/panel_theme/...` 404 | Jalankan `composer install` agar plugin sayagi mem-publish tema. |
| CORS gagal di dev | Pastikan `CORS_ALLOWED_ORIGINS` memuat origin Vite, atau gunakan proxy Vite (default). |
| Deep link SPA membuka beranda | Gunakan format Framework7 `#!/dashboard/` (bukan `#/dashboard`), dan jangan set `url` pada `<View>` saat inisialisasi. |
| Chunk JS besar (~1 MB) | Framework7 bundle memang besar (≈265 KB gzip). Jika perlu, code-split route dengan `asyncComponent`. |
| `Class "Redis" not found` | Ekstensi PHP `redis` belum terpasang. Di Docker sudah termasuk; di host pasang `php-redis`. |
| Docker memakai DB host, bukan service `mysql` | Pastikan memakai `.env.docker` (bukan `.env`) dan volume `./.env.docker:/app/.env`. |
| Muncul kode `SBZ-*` di UI | Cari kode di [docs/ERROR_CODES.md](./docs/ERROR_CODES.md), lalu telusuri `trace_id` di `runtime/logs/webman-*.log`. |
| Log sulit dibaca | Set `LOG_JSON=false` sementara, atau olah dengan `jq`. |
| `/health/ready` 503 | Cek `checks` pada respons; biasanya DB/Redis/storage. |
| `422` dengan `SBZ-VALIDATION-001` | Periksa `errors` per field; aturan ada di `app/validation/`. Pesan attribute validation hanya memuat error pertama. |
| Job queue tidak diproses | Pastikan `php start.php start` (atau `composer dev`) berjalan; consumer hanya hidup bersama Webman. Di Windows jalankan `php windows.php`. Cek `php webman queue:stats`. |
| Queue gagal terus / failed queue naik | Lihat `runtime/logs/redis-queue/queue.log` dan `runtime/logs/webman-*.log` (`queue.demo.failed`); periksa Redis DB `REDIS_QUEUE_DB`. |
| Sesi tidak bisa dicabut | Jalankan `composer migrate:app` agar tabel `jwt_sessions` ada. |
| Aplikasi terkunci maintenance | `php webman maintenance:status` lalu `maintenance:off`; cek juga `MAINTENANCE_MODE`. |
| Error Alpine di modal **New Key** Redis | Bug upstream sayagi 0.6.6; lihat [ARCHITECTURE.md](./ARCHITECTURE.md) bagian known issues. |

## Dokumentasi

- **[ARCHITECTURE.md](./ARCHITECTURE.md)** — arsitektur, alur request, keputusan desain, resep ekstensi (Bahasa Indonesia).
- **[docs/ERROR_CODES.md](./docs/ERROR_CODES.md)** — katalog kode error (digenerate).
- **[docs/OPERATIONS.md](./docs/OPERATIONS.md)** — environment, logging, backup/restore, insiden, maintenance.
- **[docs/DATA_MIGRATION.md](./docs/DATA_MIGRATION.md)** — playbook migrasi data & kebijakan versi.
- **[docs/RECOMMENDED_PACKAGES.md](./docs/RECOMMENDED_PACKAGES.md)** — package pengembangan yang dipertimbangkan (belum masuk `require`).
- **[docs/modules/](./docs/modules/)** — panduan per modul (mulai dari `auth.md`).
- **[docs/openapi.json](./docs/openapi.json)** — kontrak API.
- **[CHANGELOG.md](./CHANGELOG.md)** — riwayat rilis.
- **[AGENTS.md](./AGENTS.md)** — instruksi untuk Copilot, Cursor, Claude Code, dan OpenCode (English).
- **[CLAUDE.md](./CLAUDE.md)** — pointer untuk Claude Code.
- `.github/copilot-instructions.md` dan `.cursor/rules/project.mdc` — pointer kompatibilitas.

## Lisensi

MIT. Lihat [LICENSE](./LICENSE).
