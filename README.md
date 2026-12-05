# Sayagi Svelte Boilerplate

Starter project untuk membuat aplikasi baru dengan **Webman 2**, **[yllumi/sayagi](https://github.com/yllumi/sayagi) 0.7**, dan **SvelteKit 2** (Svelte 5).

Boilerplate ini menyediakan tiga permukaan fitur yang bisa dipakai sendiri-sendiri atau bersamaan:

- **Sayagi panel** — backoffice di `/panel`.
- **Halaman sayagi** — halaman PHP/SSR di `app/pages/`.
- **SvelteKit PWA** — SPA installable di `/spa/` (SvelteKit `adapter-static`, `ssr = false`, daisyUI + Tailwind).

Fitur baru sebaiknya dibuat sebagai app-plugin di `plugin/<nama>/` (contoh: [`plugin/todo/`](./plugin/todo/)).

> **Spesifikasi fitur lengkap:** [docs/FEATURES.md](./docs/FEATURES.md)
>
> **Arsitektur & resep ekstensi:** [ARCHITECTURE.md](./ARCHITECTURE.md)

---

## Mulai cepat

### 1. Prasyarat

- PHP **>= 8.2** dengan ekstensi `gd`, `pdo_mysql`, `mbstring`, `openssl`, dan `redis` (`ext-redis`)
- Composer 2
- MySQL 8+ atau MariaDB
- Node.js 22+ dan npm
- Redis (disarankan; dipakai Redis browser dan bisa dipakai cache/session)

### 2. Buat database

```sql
CREATE DATABASE sayagi_svelte CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
```

Docker membuat database ini otomatis.

### 3. Buat dan jalankan project

```bash
composer create-project yllumi/sayagi-svelte-boilerplate nama-app
cd nama-app

# Menyalin .env, membuat APP_KEY/JWT_SECRET, npm install,
# migrasi + seeder, dan admin pertama.
composer setup

# Webman :8989 + Vite/SvelteKit :5473
composer dev
```

Jika semua langkah `composer setup` dilewati, jalankan lagi perintah yang sama kapan saja.

### 4. Buka aplikasi

| URL | Keterangan |
|---|---|
| <http://localhost:5473/> | SvelteKit dev server (Vite, proxy `/api`) |
| <http://localhost:8989/dashboard> | Halaman sayagi (PHP/SSR) |
| <http://localhost:8989/panel> | Panel admin + CMS |
| <http://localhost:8989/spa/> | Build PWA |
| <http://localhost:8989/health> | Liveness probe |

### 5. Login

- **Panel:** `/panel` — gunakan admin yang dibuat `composer setup`.
- **SPA:** `/spa/` — akun yang sama, login JWT. Route: `/spa/login`, `/spa/dashboard`.
- **Dashboard PHP:** `/dashboard` — memakai session panel.

Akun yang sama bisa dipakai di panel dan SPA.

---

## Tentukan arah project

Sebelum menulis fitur, jawab pertanyaan ini:

1. Permukaan mana yang dipakai: **sayagi panel**, **halaman sayagi**, **SvelteKit**, atau kombinasi?
2. Apakah permukaan Svelte dipakai? Frontend bawaan memakai SvelteKit (`adapter-static`, `ssr = false`) + daisyUI + Tailwind.
3. Siapa pengguna tiap permukaan dan autentikasi apa yang dibutuhkan?
4. Apakah fitur perlu muncul di lebih dari satu permukaan?

Setelah itu:

- Buat fitur baru sebagai plugin di `plugin/<nama>/`.
- Untuk CRUD koleksi sederhana, pertimbangkan sayagi CMS di `/panel/cms` yang otomatis membuat tabel
  dan REST API.
- Pertahankan router SvelteKit dan fallback `/spa/` di `config/route.php`; jangan menambahkan router kedua
  (mis. router hash) di frontend yang sama.

Bacaan lanjutan:

- [docs/FEATURES.md](./docs/FEATURES.md) — spesifikasi tiap permukaan, API, dan fitur operasional.
- [ARCHITECTURE.md §13](./ARCHITECTURE.md#13-resep-ekstensi) — resep menambah fitur/plugin.
- [plugin/todo/](./plugin/todo/) — contoh plugin lengkap dengan panel, API, dan halaman sayagi.

---

## Instalasi

### Dari checkout repo

```bash
composer install
cp .env.example .env
composer setup
```

`composer install` otomatis mem-publish konfigurasi & aset sayagi lewat Composer plugin-nya, dan
membuat launcher `webman`.

### Jika paket belum ada di Packagist

Daftarkan repository GitHub ke Packagist, lalu beri tag rilis (mis. `v0.3.0`). Alternatif tanpa
Packagist:

```bash
composer create-project \
  --repository='{"type":"vcs","url":"https://github.com/yllumi/sayagi-svelte-boilerplate"}' \
  yllumi/sayagi-svelte-boilerplate nama-app
```

### Upgrade sayagi 0.6 → 0.7

Rilis sayagi 0.7 menambahkan **headless CMS**. Untuk project lama:

```bash
composer update yllumi/sayagi --with-all-dependencies

# Route CMS tidak ditimpa otomatis. Merge blok CMS dari:
# vendor/yllumi/sayagi/src/config/route.php
# ke config/plugin/yllumi/sayagi/route.php
# Menu & privilege CMS ada di vendor/yllumi/sayagi/src/menu.yml + privileges.yml.

php webman migrate sayagi
```

Catatan:

- `/api/v1/*` dipakai REST API CMS. Unknown `/api/*` ditangani `ApiNotFoundMiddleware`; jangan
  menambahkan catch-all route `/api/{path}`.
- Tambahkan konfigurasi `tables.cms_*` dan `cms` di `config/plugin/yllumi/sayagi/app.php`.
- `sayagi:update` menimpa seluruh config sayagi dan settings; backup dulu bila ada kustomisasi.

---

## Konfigurasi penting

Semua konfigurasi runtime ada di `.env`. Nilai yang paling sering diubah:

| Variabel | Default | Keterangan |
|---|---|---|
| `APP_NAME` | `Sayagi Svelte` | Nama aplikasi (halaman & panel) |
| `APP_ENV` | `local` | `local`, `staging`, `production` |
| `APP_DEBUG` | `true` | **Set `false` di produksi** |
| `APP_URL` | `http://localhost:8989` | URL publik Webman |
| `APP_PORT` | `8989` | Port HTTP Webman |
| `APP_KEY` | — | Digenerate `composer setup` |
| `JWT_SECRET` | — | Digenerate `composer setup` (fallback: `APP_KEY`) |
| `JWT_TTL` | `3600` | Umur token JWT (detik) |
| `CORS_ALLOWED_ORIGINS` | `http://localhost:5473` | Origin yang boleh memanggil `/api/*` dari browser |
| `DB_*` | MySQL lokal | Koneksi database |
| `REDIS_*` | `127.0.0.1:6379` | Koneksi Redis |
| `CACHE_STORE` | `file` | `file` atau `redis` |
| `SESSION_DRIVER` | `file` | `file`, `redis`, `redis_cluster` |
| `APP_ENABLE_REGISTRATION` | `false` | Registrasi publik panel |
| `LOG_JSON` | `true` | Log JSON terstruktur; `false` untuk log baris |
| `LOG_LEVEL` | `debug` | Level minimum log (`debug`…`error`) |
| `MAINTENANCE_MODE` | `false` | Saklar maintenance berbasis environment |
| `FEATURE_*` | lihat `.env.example` | Feature flag (`AUDIT_LOG`, `STATUS_PAGE`, `API_DOCS`, `REGISTRATION`) |
| `SUPER_ROLE_ID` | `1` | Role superadmin (terdokumentasi & diaudit) |
| `REDIS_QUEUE_*` | lihat `.env.example` | Koneksi, prefix, retry, dan jumlah consumer queue |

Daftar lengkap ada di [.env.example](./.env.example); detail operasional di
[docs/OPERATIONS.md](./docs/OPERATIONS.md).

Frontend Svelte punya `.env` sendiri (`frontend/.env`, opsional):

| Variabel | Default | Keterangan |
|---|---|---|
| `VITE_API_BASE_URL` | `/api` | Base URL API dari browser |
| `VITE_APP_NAME` | `Sayagi Svelte` | Nama di UI |
| `VITE_WEB_ORIGIN` | kosong | Origin halaman PHP (`/panel`, `/dashboard`); dev default `http://127.0.0.1:8989` |
| `API_PROXY_TARGET` | `http://127.0.0.1:8989` | Target proxy Vite saat dev |

Judul situs, logo, dan identitas panel dapat diubah dari `/panel/setting` atau default-nya di
`config/plugin/panel/settings/site.yml`.

---

## Perintah

| Perintah | Keterangan |
|---|---|
| `composer setup` | Env, secret, `npm install`, migrasi + seeder, admin pertama (dengan konfirmasi) |
| `composer dev` | Webman `:8989` + SvelteKit/Vite `:5473` dalam satu terminal |
| `composer serve` | Webman saja (`php start.php start`) |
| `composer build` | Build SvelteKit ke `public/spa/` |
| `composer migrate` | Migrasi sayagi + semua plugin (`php webman migrate -a`) |
| `composer seed` | Seeder role sayagi (`SayagiInitSeeder`) |
| `composer migrate:app` | Migrasi project di `database/migrations/` (Phinx) |
| `composer seed:app` | Seeder project di `database/seeds/` (Phinx) |
| `composer admin` | Buat user panel (`php webman sayagi:user:create`) |
| `php webman sayagi:install-admin` | sayagi 0.7+: migrasi + seeder + admin pertama sekaligus |
| `php webman sayagi:publish-template [basic\|mobile]` | Publish starter page sayagi ke `app/pages/` (`--force` menimpa) |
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
php webman migrate sayagi             # migrasi sayagi saja (termasuk CMS)
php webman sayagi:install-admin       # migrasi + seeder + admin pertama
php webman sayagi:user:create "Nama" "username" "email@example.com" "password-min-8" --role=1 --status=active
php webman make:migration CreateProductsTable
php webman route:list
php webman maintenance:on|off|status
php webman app:prune --dry-run
php webman queue:demo "Halo"
php webman queue:stats demo
scripts/healthcheck.sh                # probe readiness untuk monitor/cron
```

> `php webman migrate` hanya menangani sayagi dan `plugin/*`. Migrasi aplikasi sendiri ada di
> `database/migrations/` dan dijalankan dengan `composer migrate:app`.

---

## Akun admin

`composer setup` menanyakan nama, username, email, dan password admin pertama (role `Super`).

Untuk membuat user tambahan:

```bash
php webman sayagi:user:create "Budi" "budi" "budi@example.com" "secret123" \
  --role=2 --phone="081234567890" --status=active
```

---

## Akses API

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
  "trace_id": "sbz-0123456789abcdef01234567"
}
```

Contoh cepat:

```bash
curl -s http://localhost:8989/api/health?deep=1

curl -s -X POST http://localhost:8989/api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"admin","password":"Admin123!"}'
```

Tabel endpoint inti, API CMS `/api/v1/*`, dan detail autentikasi ada di
[docs/FEATURES.md](./docs/FEATURES.md#5-api). Kontrak mesin: `GET /api/openapi.json`
(sumber: [docs/openapi.json](./docs/openapi.json)).

---

## Struktur penting

```text
app/          controller, service, middleware, halaman sayagi, queue
config/       konfigurasi Webman + sayagi/panel
database/     migrasi aplikasi + seeder
docs/         FEATURES, ERROR_CODES, OPERATIONS, DATA_MIGRATION, modules, OpenAPI
frontend/     SvelteKit 2 + Svelte 5 + daisyUI + Tailwind (PWA)
plugin/       app-plugin per fitur (contoh: plugin/todo)
public/spa/   hasil build SPA (gitignored)
scripts/      backup, restore, verify-backup, healthcheck
```

Penjelasan lengkap ada di [ARCHITECTURE.md §4](./ARCHITECTURE.md#4-struktur-direktori).

---

## Testing & kualitas

```bash
composer test          # PHPUnit (unit + smoke HTTP/PWA) + Vitest
composer test:php
composer test:js
composer lint          # Pint --test + ESLint
composer stan          # PHPStan level 5
composer check         # Pint --test + PHPStan + svelte-check
composer errors:check  # katalog error sinkron dengan ErrorCode
```

Test smoke HTTP memanggil server di `http://127.0.0.1:8989`; jika server tidak berjalan, test
tersebut di-skip. Untuk menguji login:

```bash
TEST_ADMIN_USERNAME=admin TEST_ADMIN_PASSWORD='Admin123!' php vendor/bin/phpunit
```

## Custom agent VS Code Copilot

Pilih agent dari dropdown **Agent** di VS Code Copilot Chat:

- **Orchestrator** mengatur pekerjaan, dan dapat mendelegasikan implementasi serta review.
- **Builder** mengimplementasikan perubahan dan menjalankan verifikasi yang relevan.
- **Reviewer** meninjau perubahan secara read-only; agent ini tidak mengedit file atau menjalankan test.

Definisi workspace agent ada di `.github/agents/`. Untuk tugas besar, pilih **Orchestrator**;
untuk implementasi atau review langsung, pilih **Builder** atau **Reviewer**.

---

## Docker

Docker memakai file environment terpisah agar tidak bertabrakan dengan `.env` host:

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

---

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

---

## Troubleshooting

| Gejala | Penyebab / solusi |
|---|---|
| `/spa/` mengembalikan 503 | Belum di-build. Jalankan `composer build`. |
| Login API 503 | Database belum siap. Jalankan `composer migrate` + `composer seed`. |
| `JWT_SECRET ... belum dikonfigurasi` | Jalankan `composer setup` atau isi `JWT_SECRET` min. 32 karakter. |
| Panel 500 | Cek koneksi MySQL dan jalankan migrasi sayagi. |
| Aset `/panel_theme/...` 404 | Jalankan `composer install` agar plugin sayagi mem-publish tema. |
| CORS gagal di dev | Pastikan `CORS_ALLOWED_ORIGINS` memuat origin Vite, atau gunakan proxy Vite (default). |
| Deep link SPA 404 | Pastikan `composer build` menghasilkan `public/spa/index.html` dan fallback `SpaController` terdaftar di `config/route.php`. |
| Tautan lama `#!/dashboard/` tidak berpindah | `src/hooks.client.ts` mengalihkan hash lama ke route SvelteKit; pastikan build terbaru dipakai dan `BASE_PATH` benar (`/spa` di produksi). |
| Halaman SPA kosong / aset 404 | SvelteKit memakai `paths.base: '/spa'` saat build. Pastikan build dijalankan lewat `composer build` dan file disajikan dari `public/spa/`. |
| `Class "Redis" not found` | Ekstensi PHP `redis` belum terpasang. Di Docker sudah termasuk; di host pasang `php-redis`. |
| Docker memakai DB host, bukan service `mysql` | Pastikan memakai `.env.docker` (bukan `.env`) dan volume `./.env.docker:/app/.env`. |
| Muncul kode `SBZ-*` di UI | Cari kode di [docs/ERROR_CODES.md](./docs/ERROR_CODES.md), lalu telusuri `trace_id` di `runtime/logs/webman-*.log`. |
| Log sulit dibaca | Set `LOG_JSON=false` sementara, atau olah dengan `jq`. |
| `/health/ready` 503 | Cek `checks` pada respons; biasanya DB/Redis/storage. |
| `422` dengan `SBZ-VALIDATION-001` | Periksa `errors` per field; aturan ada di `app/validation/`. |
| Job queue tidak diproses | Pastikan `php start.php start` (atau `composer dev`) berjalan; consumer hanya hidup bersama Webman. |
| Sesi tidak bisa dicabut | Jalankan `composer migrate:app` agar tabel `jwt_sessions` ada. |
| Aplikasi terkunci maintenance | `php webman maintenance:status` lalu `maintenance:off`; cek juga `MAINTENANCE_MODE`. |
| `/api/v1/*` 404 atau route CMS tidak muncul | Merge route sayagi 0.7 ke `config/plugin/yllumi/sayagi/route.php`; pastikan `ApiNotFoundMiddleware` terdaftar. |
| Tabel CMS belum ada | Jalankan `php webman migrate sayagi` lalu cek menu **Collections** di `/panel`. |

---

## Dokumentasi

- **[docs/FEATURES.md](./docs/FEATURES.md)** — spesifikasi fitur, permukaan, API inti, dan API CMS.
- **[ARCHITECTURE.md](./ARCHITECTURE.md)** — arsitektur, alur request, keputusan desain, resep ekstensi.
- **[docs/ERROR_CODES.md](./docs/ERROR_CODES.md)** — katalog kode error (digenerate).
- **[docs/OPERATIONS.md](./docs/OPERATIONS.md)** — environment, logging, backup/restore, insiden, maintenance.
- **[docs/DATA_MIGRATION.md](./docs/DATA_MIGRATION.md)** — playbook migrasi data & kebijakan versi.
- **[docs/RECOMMENDED_PACKAGES.md](./docs/RECOMMENDED_PACKAGES.md)** — package pengembangan yang dipertimbangkan.
- **[docs/modules/](./docs/modules/)** — panduan per modul (mulai dari `auth.md`).
- **[docs/openapi.json](./docs/openapi.json)** — kontrak API.
- **[CHANGELOG.md](./CHANGELOG.md)** — riwayat rilis.
- **[AGENTS.md](./AGENTS.md)** — instruksi untuk agen AI.
- **[CLAUDE.md](./CLAUDE.md)** — pointer untuk Claude Code.
- `.github/copilot-instructions.md` dan `.cursor/rules/project.mdc` — pointer kompatibilitas.

## Lisensi

MIT. Lihat [LICENSE](./LICENSE).
