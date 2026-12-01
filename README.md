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
- `webman/console`, `webman/database`, dan `webman/redis` terpasang; **tanpa** `webman/validation` dan **tanpa** template engine.
- Panel admin sayagi: user, role, privilege, dynamic entry, menu, settings, Redis browser, profil.
- JSON API dengan login JWT yang memverifikasi password lewat `Phpass` milik sayagi (satu sumber user dengan panel).
- Aplikasi mobile Svelte 5 + TypeScript + Vite + **Framework7 9** (`framework7-svelte`): page transition native-style, komponen mobile (navbar, list, card, FAB, pull-to-refresh), hash router `#!/`.
- Contoh halaman Svelte: beranda, login, dashboard (profil, privilege, JWT claims, health check DB/Redis), 404 — memakai komponen Framework7.
- Contoh halaman sayagi: beranda, dashboard pengguna (`/dashboard`, membaca session panel), 404.
- PWA: manifest, service worker (app shell + runtime cache terbatas, network-first untuk navigasi), ikon 192/512/maskable, theme-color light/dark.
- Mobile-first: viewport, safe-area, `theme: 'auto'` (iOS/Material), panel drawer, dan pull-to-refresh.
- PHPUnit, Vitest, Pint, ESLint, Prettier, `svelte-check`, GitHub Actions, dan Docker Compose.
- `composer dev` menjalankan Webman + Vite sekaligus.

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
| `CACHE_STORE` | `file` | `file` atau `redis` |
| `SESSION_DRIVER` | `file` | `file`, `redis`, `redis_cluster` |
| `APP_ENABLE_REGISTRATION` | `false` | Registrasi publik panel |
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
| `composer test` | PHPUnit + Vitest |
| `composer lint` | Pint + ESLint |
| `composer fix` | Pint + Prettier |
| `composer check` | Pint + `svelte-check` |

Perintah Webman yang sering dipakai:

```bash
php webman migrate -a                 # migrasi sayagi + plugin
php webman db:seed SayagiInitSeeder sayagi
php webman sayagi:user:create "Nama" "username" "email@example.com" "password-min-8" --role=1 --status=active
php webman make:migration CreateProductsTable
php webman route:list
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

Semua respons memakai envelope:

```json
{ "success": true, "message": "OK", "data": { } }
```

| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| `GET` | `/api/health` | — | Health check; `?deep=1` memeriksa DB & Redis |
| `POST` | `/api/auth/login` | — | Body: `{"username": "...", "password": "..."}` (atau `email`) |
| `GET` | `/api/auth/me` | Bearer | Profil, role, privilege, JWT claims |
| `POST` | `/api/auth/logout` | Bearer | Stateless; klien menghapus token |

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
├── controller/Api/        # endpoint JSON (Auth, Me, Health)
├── exception/Handler.php  # error JSON untuk /api/*
├── middleware/            # CORS, JWT, asset guard
├── pages/                 # halaman web: beranda + dashboard pengguna
├── service/JwtService.php
└── support/               # ApiResponse, RequestInput, UserPresenter
config/
├── plugin/panel/          # menu.yml, privileges.yml, settings/
├── plugin/yllumi/sayagi/  # config hasil publish sayagi
├── route.php              # /api/*, /spa/, dan redirect /spa/{path} → #!/
└── migration.php          # Phinx untuk migrasi aplikasi
database/migrations/       # migrasi aplikasi sendiri
frontend/                  # Svelte 5 + Vite + TypeScript + Framework7 (PWA mobile)
public/spa/                # hasil build SPA (gitignored)
```

Penjelasan lengkap: **[ARCHITECTURE.md](./ARCHITECTURE.md)**.

## Testing & kualitas

```bash
composer test          # PHPUnit (unit + smoke HTTP/PWA) + Vitest
composer test:php
composer test:js
composer lint          # Pint --test + ESLint
composer check         # Pint --test + svelte-check
```

Test smoke HTTP mencakup `/api/health`, endpoint terproteksi tanpa token, login + `/api/auth/me`,
halaman `/dashboard` (logged-out), 404, serta aset PWA (`manifest.json`, ikon, `sw.js`).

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
| Error Alpine di modal **New Key** Redis | Bug upstream sayagi 0.6.6; lihat [ARCHITECTURE.md](./ARCHITECTURE.md) bagian known issues. |

## Dokumentasi

- **[ARCHITECTURE.md](./ARCHITECTURE.md)** — arsitektur, alur request, keputusan desain, resep ekstensi (Bahasa Indonesia).
- **[AGENTS.md](./AGENTS.md)** — instruksi untuk Copilot, Cursor, Claude Code, dan OpenCode (English).
- **[CLAUDE.md](./CLAUDE.md)** — pointer untuk Claude Code.
- `.github/copilot-instructions.md` dan `.cursor/rules/project.mdc` — pointer kompatibilitas.

## Lisensi

MIT. Lihat [LICENSE](./LICENSE).
