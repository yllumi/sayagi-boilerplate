# Elemen Wajib di Dalam Aplikasi

Daftar hal yang **wajib ada** di setiap modul sebelum dianggap selesai (definition of done).
Status di bawah mencerminkan apa yang sudah disiapkan di starter project ini; item yang
masih bertanda `[ ]` adalah keputusan/operasi per proyek, bukan kekurangan kode.

**Legenda:** `[x]` tersedia di starter · `[ ]` perlu diisi/dijalankan saat proyek nyata.

---

**1. Dokumentasi & Troubleshooting**
- [x] Dokumen panduan pengguna (user guide) per modul, dengan daftar troubleshooting
	- Template: [docs/modules/README.md](./docs/modules/README.md); contoh nyata: [docs/modules/auth.md](./docs/modules/auth.md)
- [x] Mekanisme kodifikasi error message yang konsisten agar mudah ditelusuri
	- [x] Format kode terstruktur, mis. `SBZ-AUTH-001`, `SBZ-INV-014` (prefix aplikasi + domain/modul + nomor)
		→ [app/support/ErrorCode.php](./app/support/ErrorCode.php)
	- [x] Setiap kode error punya entri di katalog error: pesan user-friendly, penyebab, langkah troubleshooting, log level
		→ [docs/ERROR_CODES.md](./docs/ERROR_CODES.md) (digenerate)
	- [x] Kode error disimpan di satu sumber (enum/konstanta), dipakai baik oleh backend maupun frontend — jangan hardcode string pesan
		→ sumber: `ErrorCode.php`; frontend: `frontend/src/lib/error-catalog.generated.ts`; sinkronisasi dicek `php webman error:catalog --check`
	- [x] Kode error ikut dicatat di log dan ditampilkan ke user (dengan kode) agar support bisa langsung mencari panduannya
		→ `ApiResponse::fail()`, `AppLog`, `StateBlock.svelte`, halaman error
	- [x] Pesan internal teknis (stack trace, query, dsb.) **tidak** ditampilkan ke user, hanya di log
		→ `app/exception/Handler.php`
- [x] Changelog / release notes per versi
	→ [CHANGELOG.md](./CHANGELOG.md)

**2. Observability (Pemantauan & Logging)**
- [x] Structured logging (JSON) dengan `trace_id`/`request_id` yang konsisten lintas service/request
	→ `TraceMiddleware`, `TraceProcessor`, `config/log.php`, header `X-Request-Id`
- [x] Centralized error tracking (mis. Sentry/Grafana/Loki) — error otomatis terkirim ke dashboard
	→ `ErrorTracker` + `OPS_ERROR_WEBHOOK` (collector apa pun yang menerima JSON); log JSON siap dikirim Promtail/Vector
- [x] Health check endpoint (`/health`, `/health/ready`) untuk monitoring server & DB
	→ `app/controller/HealthController.php`; juga `/api/health?deep=1`
- [ ] Uptime monitoring & alerting (email/WA/Slack) saat aplikasi atau dependency down
	→ endpoint siap; panduan & contoh alert di [docs/OPERATIONS.md](./docs/OPERATIONS.md) §3. Isi kanal alert saat deploy.
- [x] Audit log untuk aksi sensitif (login, perubahan data keuangan, hapus data, ubah permission)
	→ `AuditLogger`, tabel `audit_logs`, `GET /api/audit-logs`; tambahkan `AuditLogger::record()` pada aksi bisnis baru
- [x] Pemrosesan background dengan retry & failed queue
	→ `webman/redis-queue`, `app/queue/redis/DemoJob.php`, `app/support/Queue.php`, `php webman queue:demo`, `php webman queue:stats`

**3. Keamanan**
- [x] Autentikasi & otorisasi konsisten (RBAC/permission per modul, bukan cek role manual di view)
	→ `Authorization::requirePrivilege()`, privilege sayagi, superadmin terdokumentasi (`SUPER_ROLE_ID`)
- [x] Validasi input di server (jangan hanya di frontend) + sanitasi output
	→ `webman/validation` (illuminate/validation): rule set `app/validation/AuthValidator.php`, attribute `#[Validate]`/`#[Param]`, `422` + `errors` per field; escaping template PHP & SPA
- [x] Proteksi terhadap common attack: SQL injection, XSS, CSRF, rate limiting login, brute-force lockout
	→ query builder/binding, escaping, CSRF panel sayagi, `RateLimiter` (5/15 menit per akun+IP, 30/15 menit per IP)
- [x] Manajemen secret di env/.env (tidak ada kredensial di repo), rotasi key
	→ `.env*` gitignored, `composer setup` membuat `APP_KEY`/`JWT_SECRET`; prosedur rotasi di OPERATIONS
- [x] Enkripsi data sensitif (password hash kuat, data PII/keuangan yang perlu dienkripsi)
	→ phpass untuk password; `Encrypter` AES-256-GCM + `blindIndex()` untuk PII
- [x] Kebijakan sesi: timeout, refresh token, logout global, revoke device
	→ `JWT_TTL`, `POST /api/auth/refresh`, `POST /api/auth/logout-all`, `GET/DELETE /api/auth/sessions`
- [x] Dependency security scan (composer audit / npm audit) terjadwal
	→ `.github/workflows/security-audit.yml` (mingguan) + `composer security:audit`
- [x] Persetujuan & dokumentasi untuk backdoor/superadmin — pastikan tidak jadi celah tak terdokumentasi
	→ OPERATIONS §11; superadmin = role `SUPER_ROLE_ID`, semua aksi diaudit

**4. Pengujian (Quality Gate)**
- [x] Unit test untuk logic bisnis inti (aturan hitung, validasi, permission)
	→ JWT, AuthValidator (webman/validation), ValidationException, Encrypter, TraceContext, ErrorCode
- [x] Integration/API test untuk endpoint utama per modul
	→ `tests/Feature/HttpSmokeTest.php` (health, auth, validasi, 404, PWA)
- [x] Minimal satu smoke test / E2E happy-path per modul (login → alur utama → logout)
	→ alur login + `/auth/me`; logout/rotasi sesi diuji manual (lihat docs/modules/auth.md §7)
- [x] CI wajib lulus test + static analysis (PHPStan/Psalm, ESLint) sebelum merge
	→ `.github/workflows/ci.yml`: PHPUnit, Pint, PHPStan level 5, error catalog check, svelte-check, ESLint, Prettier, Vitest, build
- [ ] Test data / seeder & factory agar environment bisa direplikasi
	→ seeder sayagi + `composer seed:app` tersedia; factory aplikasi belum ada. Panduan di [docs/DATA_MIGRATION.md](./docs/DATA_MIGRATION.md) §6.
- [ ] Definition of done modul: test coverage minimum yang disepakati
	→ tetapkan angka coverage per proyek (mis. 70% logic bisnis).

**5. Backup & Recovery**
- [x] Backup database otomatis terjadwal + retensi yang jelas
	→ `scripts/backup.sh` (retensi `BACKUP_RETENTION_DAYS`, default 14 hari); jadwalkan cron/systemd.
- [x] Backup file upload/storage (dokumen, lampiran, gambar)
	→ `scripts/backup.sh` ikut mengarsipkan `public/uploads/`.
- [x] **Uji restore** berkala — backup belum dianggap valid sebelum pernah dicoba restore
	→ `scripts/verify-backup.sh` + checklist di OPERATIONS §6.3.
- [x] Runbook pemulihan bencana (disaster recovery): siapa melakukan apa, estimasi RTO/RPO
	→ OPERATIONS §6 & §8; isi RTO/RPO dan kontak on-call saat deploy.

**6. Migrasi Data & Kompatibilitas**
- [ ] Skrip migrasi data dari aplikasi lama (mapping field, data legacy yang tidak lengkap)
	→ playbook + template mapping di [docs/DATA_MIGRATION.md](./docs/DATA_MIGRATION.md); skrip dibuat per migrasi.
- [x] Prosedur rekonsiliasi/verifikasi setelah migrasi (jumlah record, total nilai, sampel cek manual)
	→ DATA_MIGRATION §4 (query SQL siap pakai).
- [x] Rollback plan jika migrasi gagal di tengah jalan
	→ DATA_MIGRATION §5.
- [x] Seed data awal (master data: satuan, kategori, pajak, dsb.) yang wajib ada sebelum go-live
	→ `composer seed:app` + kebijakan seed idempoten di DATA_MIGRATION §6.
- [x] Kebijakan versi API & database migration (up/down)
	→ DATA_MIGRATION §7 (aditif vs breaking, header Deprecation/Sunset, migrasi reversibel).

**7. Konfigurasi & Environment**
- [x] Pemisahan jelas env: `local`, `staging`, `production` (config terpisah, tidak hardcode)
	→ `.env.example`, `.env.staging.example`, `.env.docker.example`; tabel environment di OPERATIONS §1.
- [ ] Staging environment dengan data mirip produksi untuk UAT
	→ template env tersedia; sediakan host + data anonim saat deploy.
- [x] Feature flag untuk fitur yang belum siap rilis
	→ `config/features.php`, `Feature::enabled()`, `GET /api/features`, helper frontend `features.ts`
- [x] Onboarding developer: README, cara setup lokal, standar coding
	→ README, AGENTS.md, ARCHITECTURE.md, docs/FEATURES.md
- [x] Kickoff project: tanyakan permukaan fitur yang dipakai (sayagi panel, halaman sayagi, Svelte, atau kombinasi) sebelum menulis fitur
	→ ARCHITECTURE §1.2; README "Fitur yang disediakan & peruntukannya"
- [x] Fitur baru dibungkus app-plugin agar modular dan mudah dipakai lintas permukaan
	→ `plugin/<nama>/`, contoh `plugin/todo/`; ARCHITECTURE §13.13
- [x] Kontrak API (OpenAPI/schema) terdokumentasi & versi
	→ [docs/openapi.json](./docs/openapi.json), `GET /api/openapi.json`

**8. Operasional Bisnis**
- [x] Halaman/status status layanan & jalur kontak support
	→ `GET /status` + `SUPPORT_EMAIL`/`SUPPORT_URL`
- [x] Prosedur eskalasi bug produksi (severity level & SLA)
	→ OPERATIONS §8 (isi kontak & kanal).
- [ ] Term of service / privacy policy (jika aplikasi menangani data pengguna/subscriber)
	→ slot `TERMS_URL`/`PRIVACY_URL` tersedia; dokumen legalnya harus disiapkan per proyek.
- [ ] Monitoring biaya & kuota (jika pakai cloud/API berbayar)
	→ panduan singkat di OPERATIONS §10; set budget alert di provider.
- [x] Rencana maintenance window & komunikasi ke pengguna
	→ `php webman maintenance:on|off|status` + OPERATIONS §7.

**9. UX & Aksesibilitas Minimal**
- [x] Halaman error yang ramah (404, 500, maintenance) — tetap menampilkan kode error
	→ `ErrorPage`, template 404 sayagi, `StateBlock.svelte`
- [x] Empty state & loading state di tiap list/dashboard
	→ `frontend/src/lib/components/StateBlock.svelte`
- [x] Pesan validasi form yang jelas per field
	→ respons `errors` per field + `sayagi-field-error` di form login
- [x] Responsive/mobile-friendly untuk modul dengan kebutuhan lapangan
	→ UI sesuai kebutuhan: Framework7 untuk mobile app (safe-area, pull-to-refresh) atau daisyUI + Tailwind untuk web app; PWA tetap installable

---

> Prioritas awal: error code catalog (1), tracing/centralized logging (2), backup + uji restore (5), dan staging (7) sebaiknya dibangun **sebelum** modul pertama di-porting, karena menempelkannya belakangan jauh lebih mahal.

---

## Peta implementasi cepat

| Kebutuhan | Mulai dari |
| --- | --- |
| Menambah fitur baru | `plugin/<nama>/` (contoh: `plugin/todo/`) → `php webman migrate <nama>` |
| Membuat collection CMS + REST API | `/panel/cms` (Schema Builder) → aktifkan API → API key di `/panel/cms/apikey` → `/api/v1/{slug}` |
| Menambah kode error | `app/support/ErrorCode.php` → `php webman error:catalog` |
| Melihat pesan/troubleshooting kode | `docs/ERROR_CODES.md` atau `GET` pada respons error (`code` + `trace_id`) |
| Menelusuri satu request | `jq 'select(.extra.trace_id=="<id>")' runtime/logs/webman-*.log` |
| Health & readiness | `GET /health`, `GET /health/ready`, `GET /status` |
| Audit aksi sensitif | `AuditLogger::record()`, baca `GET /api/audit-logs` |
| Rate limit & validasi | `RateLimiter`, `app/validation/AuthValidator.php` (webman/validation, contoh di ARCHITECTURE.md §13.9) |
| Background job | `app/support/Queue.php`, `app/queue/redis/DemoJob.php`, `php webman queue:stats` |
| Sesi & perangkat | `TokenService`, `docs/modules/auth.md` |
| Backup & restore | `scripts/backup.sh`, `scripts/verify-backup.sh`, OPERATIONS §6 |
| Feature flag | `config/features.php`, `GET /api/features` |
| Maintenance | `php webman maintenance:on`, OPERATIONS §7 |
| Migrasi data | `docs/DATA_MIGRATION.md` |

## Yang masih perlu diisi per proyek

- Kanal alert uptime (email/WA/Slack) dan kontak on-call.
- RTO/RPO, jadwal backup di server, serta penyimpanan off-site.
- Dokumen Terms of Service & Privacy Policy (isi `TERMS_URL`/`PRIVACY_URL`).
- Data staging yang dianonimkan dan host staging.
- Target coverage minimum serta factory aplikasi.
- Skrip migrasi data legacy (mapping, karantina, rekonsiliasi).
- Budget/kuota alert untuk layanan berbayar.
- Alert untuk failed queue (`queue:stats`) dan backlog consumer.
