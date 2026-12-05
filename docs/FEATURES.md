# Spesifikasi Fitur

Dokumen ini merinci fitur yang disediakan boilerplate. Untuk mulai cepat, lihat
[README.md](../README.md). Untuk arsitektur, alur request, dan resep ekstensi, lihat
[ARCHITECTURE.md](../ARCHITECTURE.md).

## 1. Permukaan fitur

Boilerplate menyediakan tiga permukaan fitur yang setara. Ketiganya bisa dipakai sendiri-sendiri
atau bersamaan; bukan pembagian peran tetap seperti "panel hanya untuk admin" atau "Svelte hanya
untuk mobile".

| Permukaan | Kemampuan | Lokasi | URL | Autentikasi bawaan |
|---|---|---|---|---|
| **Sayagi panel** | Backoffice siap pakai: CRUD, datatable, headless CMS (schema builder + REST API), menu, privilege, setting, Redis, email | `vendor/yllumi/sayagi`, controller panel di `plugin/*/app/controller/admin/` | `/panel`, route plugin seperti `/app/<fitur>` | Session + Phpass |
| **Halaman sayagi** | Halaman PHP/SSR: publik, landing, dashboard, form, laporan, atau UI desktop | `app/pages/`, atau `plugin/*/app/` | path bebas, mis. `/`, `/dashboard`, `/todo` | Mengikuti kebutuhan (session panel atau publik) |
| **SvelteKit PWA** | Aplikasi SPA installable dengan app shell offline. SvelteKit (`adapter-static`, `ssr = false`) + daisyUI + Tailwind | `frontend/` → `public/spa/` | `/spa/` | Mengikuti kebutuhan (JWT atau publik) |

Aturan:

- Peruntukan fitur ditentukan saat kickoff project, bukan dari nama permukaannya.
- Fitur baru sebaiknya dibuat sebagai app-plugin di `plugin/<nama>/` (contoh: `plugin/todo/`).
- Satu fitur boleh muncul di lebih dari satu permukaan bila dibutuhkan; jangan menduplikasi tanpa
  alasan yang jelas.
- Fitur dengan hak istimewa wajib dicek di server (`#[RequirePrivilege]` atau
  `Authorization::requirePrivilege()`) di permukaan mana pun.
- Jangan membuka endpoint pengelolaan tanpa otorisasi hanya karena panel dan SPA berbagi tabel user.

## 2. Sayagi panel (`/panel`)

- Autentikasi session + Phpass: login, logout, lupa/reset password, registrasi opsional, CAPTCHA.
- Manajemen user dan role: CRUD, filter status/role, pencarian, sorting.
- Privilege berbasis YAML (`config/plugin/panel/privileges.yml`) dengan guard deklaratif
  `#[RequirePrivilege]`.
- Dynamic entry CRUD dari schema YAML (`plugin/{nama}/panel/entry/{slug}.yml`).
- Menu panel (`config/plugin/panel/menu.yml`) yang difilter berdasarkan privilege.
- Settings aplikasi/tema/emailer melalui UI dan file YAML.
- Redis browser (`/panel/redis`).
- Email sender (PHPMailer + template OTP).
- Profil user dan avatar (`/panel/profile`).
- Override template panel dari `app/view/overrides/yllumi/sayagi/`.

### Headless CMS (sayagi 0.7+)

- Schema builder di `/panel/cms`: collection, field, relasi, opsi, index, soft delete, timestamps,
  dan opsi tampil di sidebar.
- Entry CRUD di `/panel/entry/{slug}`: list, pencarian, pagination, tambah, edit, hapus, upload.
- API key per client di `/panel/cms/apikey`: scope `read`/`write`/`delete`, collection, expiry,
  regenerate, nonaktifkan.
- REST API otomatis di `/api/v1/{slug}`.
- OpenAPI publik di `/api/v1/openapi.json`; Swagger UI di `/panel/cms/apidoc`.
- Import/export schema YAML.
- Tabel metadata: `mein_cms_collections`, `mein_cms_fields`, `mein_cms_api_keys`.
- Tabel fisik collection memakai prefix `cms_`.
- Migrasi: `php webman migrate sayagi`.

## 3. Halaman sayagi (`app/pages/`)

- Halaman PHP/SSR yang dirender Webman melalui sayagi `PageRouter`.
- Layout bersama di `app/pages/_layouts/index.php`; setiap halaman punya `PageController.php` dan
  `template.php`.
- Halaman bisa publik, memakai session panel, atau memanggil API/service plugin.
- Contoh bawaan: beranda (`/`), dashboard pengguna (`/dashboard`), todo (`/todo`), 404
  (`/notfound`).
- Halaman baru dapat ditambahkan di `app/pages/{slug}/` atau sebagai view/controller plugin.
- Resep lengkap: [ARCHITECTURE.md §13.3](../ARCHITECTURE.md).

## 4. SvelteKit PWA (`/spa/`)

- SvelteKit 2 + Svelte 5 + TypeScript, build statis dengan `@sveltejs/adapter-static` ke `public/spa/`.
- Mode SPA: `ssr = false`, `prerender = false`, dan `fallback: 'index.html'`. Base produksi `/spa/`,
  sedangkan dev server tetap di `/`.
- Routing memakai history route SvelteKit: `/spa/`, `/spa/login`, `/spa/dashboard`. Deep link
  dilayani `app\controller\SpaController` yang mengembalikan `public/spa/index.html`; tautan lama
  `#!/dashboard/` dialihkan ke route baru oleh `src/hooks.client.ts`.
- UI memakai Tailwind CSS 4 + daisyUI 5 (`frontend/src/app.css`). Shell dan navigasi berada di
  `src/routes/+layout.svelte`.
- Installable sebagai PWA: `frontend/static/manifest.json` + `frontend/static/sw.js`. Root layout
  mendaftarkan service worker hanya pada build produksi.
- Service worker: app shell, runtime cache terbatas, navigasi network-first, dan tidak pernah
  menyimpan respons `/api/*`.
- Auth memakai JWT (`/api/auth/*`) dengan `src/lib/auth.svelte.ts`; HTTP client di
  `src/lib/api.ts`; error user-facing di `src/lib/errors.ts`.
- State UI loading/empty/error memakai `src/lib/components/StateBlock.svelte`.
- Contoh route: beranda, login, dashboard, dan halaman error.
- `config/route.php` mendelegasikan `/spa/` dan `/spa/{path}` ke `SpaController`;
  `AssetNotFoundMiddleware` menolak aset file-like yang hilang.

## 5. API

### Envelope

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

Semua kode error, penyebab, dan langkah troubleshooting ada di
[ERROR_CODES.md](./ERROR_CODES.md). Kontrak lengkap: `GET /api/openapi.json`
(sumber: [openapi.json](./openapi.json)).

### Endpoint inti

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

### API CMS

Collection yang API-nya diaktifkan di `/panel/cms` otomatis punya endpoint REST. Autentikasi memakai
API key per client: header `X-API-Key: <key>`, `Authorization: Bearer <key>`, atau `?api_key=<key>`.

| Method | Endpoint | Keterangan |
|---|---|---|
| `GET` | `/api/v1/openapi.json` | OpenAPI 3.0 untuk semua collection (publik) |
| `GET` | `/api/v1/{slug}` | List + pagination, `q`, `sort`, `filter`, `fields`, `expand` |
| `GET` | `/api/v1/{slug}/{id}` | Detail entry |
| `POST` | `/api/v1/{slug}` | Tambah entry |
| `PUT`/`PATCH` | `/api/v1/{slug}/{id}` | Ubah entry |
| `DELETE` | `/api/v1/{slug}/{id}` | Hapus entry (soft delete; `force=1` permanen) |
| `POST` | `/api/v1/uploads` | Upload media (multipart, field `file`) |

Unknown `/api/*` ditangani `ApiNotFoundMiddleware` dan tetap mengembalikan JSON, bukan halaman HTML.

## 6. Validasi, keamanan, dan operasional

- Validasi server-side dengan `webman/validation` (illuminate/validation): rule set reusable di
  `app/validation/`, attribute `#[Validate]`/`#[Param]`, pesan Indonesia, dan error per field.
- JWT HS256 dengan `jwt_sessions`: rotasi token, daftar sesi, cabut perangkat, logout global.
- Rate limit login per akun+IP dan per IP, dengan respons `429` + `Retry-After`.
- Audit log untuk login, logout, perubahan sesi, perubahan data sensitif, dan pembacaan audit.
- Enkripsi PII dengan `app\support\Encrypter` (AES-256-GCM + `blindIndex()`).
- Katalog kode error `SBZ-*` sebagai satu sumber (`app/support/ErrorCode.php`), digenerate ke
  `docs/ERROR_CODES.md` dan `frontend/src/lib/error-catalog.generated.ts`.
- Structured JSON logging dengan `trace_id` dan header `X-Request-Id`.
- Health/readiness probe, halaman `/status`, feature flag, dan maintenance mode.
- Background job dengan `webman/redis-queue`: producer sinkron/async, delayed job, retry, failed
  queue, consumer process, dan command `queue:demo`/`queue:stats`.
- Backup/restore: `scripts/backup.sh`, `scripts/restore.sh`, `scripts/verify-backup.sh`.

## 7. Tooling dan kualitas

- PHPUnit untuk unit + smoke HTTP/PWA.
- Vitest untuk logic frontend.
- Pint, PHPStan level 5, ESLint, Prettier, dan `svelte-check`.
- GitHub Actions untuk CI dan audit dependency.
- Docker Compose untuk development.

## 8. Package pengembangan

Package yang dipertimbangkan tetapi belum masuk `require` didokumentasikan di
[RECOMMENDED_PACKAGES.md](./RECOMMENDED_PACKAGES.md): `webman/cache`, `webman/limiter`,
`symfony/translation`, `webman/captcha`, `webman/event`, dan `workerman/crontab`.
