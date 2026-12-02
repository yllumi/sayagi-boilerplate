# Operasional & Observability

Panduan operasional untuk aplikasi yang dibangun dari starter ini. Isi bagian
yang bertanda `TODO` saat proyek pertama kali di-deploy, lalu review setiap kuartal.

---

## 1. Environment

| Environment | Tujuan | Berkas env | `APP_DEBUG` | `LOG_LEVEL` | Data |
| --- | --- | --- | --- | --- | --- |
| `local` | Pengembangan | `.env` (dari `.env.example`) | `true` | `debug` | Dummy/seed |
| `staging` | UAT, mirip produksi | `.env` (dari `.env.staging.example`) | `false` | `info` | Salinan anonim dari produksi |
| `production` | Pengguna nyata | `.env` di server (tidak pernah di repo) | `false` | `info` | Produksi |

Aturan:

- Jangan pernah commit `.env`. Hanya `*.example` yang masuk repo.
- `APP_ENV` dipakai untuk memutuskan pengiriman error webhook (`OPS_ERROR_WEBHOOK_ENVIRONMENTS`).
- Staging wajib memakai database dan Redis terpisah. Jangan arahkan staging ke produksi.
- Rotasi `APP_KEY`/`JWT_SECRET` akan membatalkan semua token dan ciphertext
  `app\support\Encrypter`. Rotasi hanya lewat prosedur perubahan terkontrol.

Feature flag dibaca dari `config/features.php` (env `FEATURE_*`) dan diekspos ke
SPA lewat `GET /api/features`. Matikan fitur yang belum siap rilis dengan
menyetel flag ke `false`, bukan dengan menghapus route.

---

## 2. Structured logging & tracing

- Default log adalah **JSON lines** di `runtime/logs/webman-YYYY-MM-DD.log`.
  Set `LOG_JSON=false` hanya untuk debugging lokal.
- Setiap request mendapat `trace_id` (`sbz-` + 24 hex) dari `TraceMiddleware`.
  Nilai ini dikembalikan di header `X-Request-Id` dan di payload error
  (`trace_id`), serta otomatis menempel di setiap baris log (`extra.trace_id`).
- Log request berisi `method`, `path`, `status`, `duration_ms`, `ip`, `user_id`.
- Untuk mencari satu request:

```bash
jq -c 'select(.extra.trace_id == "sbz-0123456789abcdef01234567")' \
  runtime/logs/webman-*.log
```

Kirim file log ke collector (Promtail/Vector/Fluent Bit) dan buat query
`error_code` untuk alert. Contoh alert yang disarankan:

| Alert | Query/kondisi | Ambang |
| --- | --- | --- |
| Error rate naik | `level >= ERROR` per 5 menit | > 10 baris |
| Login brute force | `error_code = SBZ-AUTH-007` | > 5 per 10 menit |
| Database down | `error_code = SBZ-DB-001` | >= 1 |
| Latensi API | `event = http.request` `duration_ms` p95 | > 2000 ms |

`OPS_ERROR_WEBHOOK` (opsional) mengirim exception yang tidak tertangani sebagai
JSON ke collector apa pun (Loki push proxy, Grafana, Alertmanager, n8n, dsb).
Kosongkan untuk mematikan.

---

## 3. Health, status, dan monitoring uptime

| Endpoint | Fungsi | Autentikasi | Perilaku saat gagal |
| --- | --- | --- | --- |
| `GET /health` | Liveness (proses hidup) | Publik | Selalu `200` bila aplikasi merespons |
| `GET /health/ready` | Readiness (DB, Redis, storage, disk) | Publik | `503` + `status: degraded` |
| `GET /api/health?deep=1` | Health untuk klien API | Publik | `503` bila dependensi gagal |
| `GET /status` | Halaman status untuk pengguna | Publik | Menampilkan komponen bermasalah |

Probe siap pakai untuk cron/monitor:

```bash
scripts/healthcheck.sh https://<host>     # exit != 0 bila tidak siap
```

Konfigurasi uptime monitor (UptimeRobot/Better Stack/Prometheus):

1. Probe `https://<host>/health/ready` setiap 60 detik, alert setelah 3 kegagalan.
2. Probe `https://<host>/` setiap 5 menit untuk memastikan halaman publik hidup.
3. Kirim alert ke email/WA/Slack on-call. Isi kontak di bawah.

`TODO`: isi kontak on-call dan kanal alert.

---

## 4. Audit log

Aksi sensitif ditulis ke tabel `audit_logs` oleh `app\service\AuditLogger`:

- `auth.login`, `auth.login_failed`, `auth.login_blocked`
- `auth.logout`, `auth.logout_all`, `auth.refresh`, `auth.session_revoked`
- `audit.viewed`

Baca lewat `GET /api/audit-logs` (butuh privilege `audit.read` atau role
superadmin). Filter: `action`, `status`, `actor_id`, `from`, `to`, `page`,
`per_page`.

Tambahkan `AuditLogger::record()` pada aksi baru yang mengubah data keuangan,
menghapus data, atau mengubah permission. Metadata **tidak boleh** berisi
password, token, atau isi request mentah.

Retensi default 180 hari (`AUDIT_RETENTION_DAYS`), dibersihkan oleh
`php webman app:prune` (jadwalkan harian).

---

## 5. Kebijakan sesi & autentikasi

| Kebijakan | Nilai default | Env |
| --- | --- | --- |
| Umur access token | 3600 detik | `JWT_TTL` |
| Rotasi token | `POST /api/auth/refresh` (token lama dicabut) | — |
| Logout perangkat | `POST /api/auth/logout` | — |
| Logout global | `POST /api/auth/logout-all` | — |
| Daftar perangkat | `GET /api/auth/sessions` | — |
| Cabut perangkat | `DELETE /api/auth/sessions/{id}` | — |
| Batas login per akun+IP | 5 percobaan / 900 detik | `LOGIN_MAX_ATTEMPTS`, `LOGIN_DECAY_SECONDS` |
| Batas login per IP | 30 percobaan / 900 detik | `LOGIN_IP_MAX_ATTEMPTS` |
| Retensi baris sesi | 30 hari setelah kedaluwarsa | `JWT_SESSION_RETENTION_DAYS` |

Semua sesi tercatat di `jwt_sessions` (kecuali migrasi belum dijalankan; token
tetap valid tetapi tidak bisa dicabut per perangkat).

Catatan rate limit di belakang reverse proxy: `getRealIp()` memakai header
`X-Forwarded-For`/`X-Real-IP` hanya bila koneksi berasal dari IP intranet.
Pastikan Nginx/Caddy/load balancer **menimpa** header tersebut (bukan meneruskan
nilai dari klien), dan blokir akses langsung ke port aplikasi.

---

## 6. Backup dan restore

### 6.1 Kebijakan

| Item | Nilai default | Catatan |
| --- | --- | --- |
| Frekuensi backup DB | Harian 02:00 WIB | `TODO`: cron/job runner |
| Retensi | 14 hari | `BACKUP_RETENTION_DAYS` |
| Backup upload | Setiap backup DB (jika `public/uploads` ada) | Tersimpan di arsip `uploads-*.tar.gz` |
| Lokasi | `backups/` | **Wajib disalin ke object storage off-site** |
| Uji restore | Mingguan | `scripts/verify-backup.sh` |
| RTO | `TODO` (contoh: 2 jam) | Waktu maksimal layanan kembali |
| RPO | `TODO` (contoh: 24 jam) | Kehilangan data maksimal |

### 6.2 Perintah

```bash
# Backup
scripts/backup.sh
BACKUP_DOCKER_SERVICE=mysql scripts/backup.sh   # bila MySQL di docker compose

# Uji restore ke database sementara (aman, tidak menyentuh data produksi)
scripts/verify-backup.sh backups/db-20261201-020000.sql.gz

# Restore sungguhan (minta konfirmasi nama database)
FORCE=0 scripts/restore.sh backups/db-20261201-020000.sql.gz
```

### 6.3 Checklist uji restore (wajib dicatat)

- [ ] Backup terbaru berhasil diunduh dan ukurannya wajar.
- [ ] `scripts/verify-backup.sh` selesai tanpa error.
- [ ] Jumlah tabel dan baris `ph_migrations` masuk akal.
- [ ] Aplikasi staging diarahkan ke hasil restore dan `/health/ready` = `ok`.
- [ ] Login, buka daftar data utama, dan satu aksi tulis berhasil.
- [ ] Hasil (tanggal, file, jumlah tabel, petugas) dicatat di tiket/runbook.

Backup **belum dianggap valid** sebelum checklist ini pernah lulus.

---

## 7. Maintenance window

1. Umumkan jadwal minimal `TODO: 24 jam` sebelumnya lewat `SUPPORT_URL`/email.
2. Aktifkan mode pemeliharaan:

```bash
php webman maintenance:on --note="Migrasi skema v0.3.0"
php webman maintenance:status
```

3. `/health`, `/health/ready`, dan `/status` tetap bisa diakses. IP allowlist
   lewat `MAINTENANCE_ALLOW_IPS`.
4. Setelah selesai, jalankan smoke test lalu:

```bash
php webman maintenance:off
```

`MAINTENANCE_MODE=true` di `.env` adalah saklar kedua; `maintenance:off` tidak
mematikannya. Jangan gunakan keduanya sekaligus tanpa alasan.

---

## 8. Insiden produksi (severity & SLA)

| Severity | Contoh | Respons awal | Update | Resolusi target |
| --- | --- | --- | --- | --- |
| SEV-1 | Aplikasi total down, data bocor, kehilangan data | 15 menit | tiap 30 menit | 4 jam |
| SEV-2 | Fitur utama gagal (login, pembayaran) | 30 menit | tiap 1 jam | 8 jam |
| SEV-3 | Fitur non-kritis terganggu, ada workaround | 4 jam | harian | 3 hari kerja |
| SEV-4 | Kosmetik/permintaan kecil | 1 hari kerja | — | sprint berikutnya |

Alur eskalasi:

1. On-call menerima alert, cek `/health/ready`, `/status`, dan log `trace_id`.
2. Tentukan severity, buka tiket insiden, beri tahu `TODO: kanal komunikasi`.
3. Mitigasi (rollback, maintenance mode, restart) sebelum perbaikan permanen.
4. Setelah pulih: tulis postmortem singkat (penyebab, dampak, aksi pencegahan).

`TODO`: isi nama/ kontak on-call, product owner, dan vendor pendukung.

---

## 9. Dukungan pengguna, ToS, dan privasi

- Halaman status: `/status` (isi `SUPPORT_EMAIL`, `SUPPORT_URL`, `TERMS_URL`,
  `PRIVACY_URL` di `.env`).
- Setiap halaman error menampilkan kode `SBZ-*` dan `trace_id`. Minta pengguna
  mengirimkan keduanya; dukungan bisa mencari panduan di
  [docs/ERROR_CODES.md](./ERROR_CODES.md).
- `TODO`: siapkan Terms of Service dan Privacy Policy bila aplikasi menangani
  data pribadi/subscriber. Tautkan lewat `TERMS_URL` dan `PRIVACY_URL`.
- `TODO`: tentukan retensi data pengguna dan prosedur penghapusan (right to erasure).

---

## 10. Biaya, kuota, dan dependency

- `TODO`: pantau kuota layanan berbayar (cloud, email, SMS/WA API) dan set alert
  budget.
- Jalankan pemindaian dependency terjadwal (lihat
  `.github/workflows/security-audit.yml`):

```bash
composer audit
npm --prefix frontend audit --omit=dev --audit-level=high
```

- Perbarui dependency minimal sebulan sekali dan setelah ada advisory kritis.

---

## 11. Superadmin (backdoor terdokumentasi)

Superadmin adalah role dengan id sesuai `SUPER_ROLE_ID` (default `1`).
Konsekuensinya:

- Melewati pemeriksaan privilege (`Authorization::isSuper`).
- Semua aksi sensitifnya wajib tercatat di `audit_logs`.
- Tidak boleh ada akun superadmin "rahasia"; daftar akun diambil dari tabel
  `mein_users` dengan `role_id = SUPER_ROLE_ID`.
- Audit akses superadmin secara berkala (`GET /api/audit-logs?action=auth.login`).

---

## 12. Retensi & housekeeping

```bash
php webman app:prune --dry-run   # lihat berapa baris akan dihapus
php webman app:prune             # hapus sesi kedaluwarsa + audit lama
```

Jadwalkan harian setelah backup. Environment variable:
`AUDIT_RETENTION_DAYS`, `JWT_SESSION_RETENTION_DAYS`.

---

## 13. Queue (Redis)

Aplikasi memakai `webman/redis-queue` untuk background job. Redis sudah menjadi
dependency wajib, jadi tidak ada infrastruktur tambahan.

### 13.1 Komponen

| Komponen | Lokasi | Catatan |
| --- | --- | --- |
| Producer | `app/support/Queue.php` | `push()` sinkron (mengembalikan bool), `pushAsync()` fire-and-forget |
| Consumer | `app/queue/redis/*.php` | Implementasi `Webman\RedisQueue\Consumer` (`DemoJob`) |
| Proses consumer | `config/plugin/webman/redis-queue/process.php` | Jumlah proses: `REDIS_QUEUE_CONSUMER_COUNT` (default 2) |
| Koneksi | `config/plugin/webman/redis-queue/redis.php` | `REDIS_QUEUE_DB` (default 2), prefix `sbz-queue-` |
| Log queue | `runtime/logs/redis-queue/queue.log` | JSON, termasuk `trace_id` |
| Log job | `runtime/logs/webman-*.log` | Event `queue.demo.consumed` / `queue.demo.failed` |

Consumer hanya berjalan bersama Webman (`php start.php start`, `composer dev`,
atau container). Command `queue:demo` hanya mengirim pesan.

### 13.2 Perintah operasional

```bash
php webman queue:demo "Pesan uji"          # kirim job demo
php webman queue:demo "Tertunda" --delay=60 # delayed 60 detik
php webman queue:stats demo                # waiting/delayed/failed
php webman redis-queue:consumer SendInvoice # buat consumer baru
```

### 13.3 Retry & failed queue

- Exception di `consume()` memicu retry otomatis.
- `REDIS_QUEUE_MAX_ATTEMPTS` (default 5) dan `REDIS_QUEUE_RETRY_SECONDS`
  (default 5) mengatur jumlah/interval; interval bertambah 1x, 2x, 3x, …
- Setelah habis, pesan masuk failed queue global `{redis-queue}-failed`
  (dengan prefix `sbz-queue-`).
- `onConsumeFailure()` pada consumer mencatat detail ke log terstruktur.
- Job **wajib idempoten**: retry dapat terjadi setelah efek samping pertama.
- Jangan menaruh password/token/PII di payload; kirim ID lalu baca ulang dari DB.

Inspeksi manual (contoh memakai default `REDIS_QUEUE_DB=2` dan prefix
`sbz-queue-`; sesuaikan bila env diubah):

```bash
redis-cli -n 2 --scan --pattern 'sbz-queue-*'
redis-cli -n 2 LLEN 'sbz-queue-{redis-queue}-failed'
redis-cli -n 2 LLEN 'sbz-queue-{redis-queue}-waitingdemo'
```

### 13.4 Monitoring yang disarankan

| Sinyal | Sumber | Ambang |
| --- | --- | --- |
| Failed queue > 0 | `php webman queue:stats` / Redis | >= 1, alert |
| Backlog waiting naik | `queue:stats` | > 100 atau tren naik 15 menit |
| Consumer mati | proses `redis_consumer` / supervisor | alert saat restart |
| Job lambat | log `queue.demo.consumed` + durasi | p95 > 30 detik |

`/health/ready` memeriksa koneksi queue (ping Redis DB queue). Readiness tidak
memastikan consumer hidup; gunakan process supervisor (systemd/Docker restart
policy) untuk itu.

### 13.5 Runbook singkat

1. `php webman queue:stats <queue>` — cek waiting/delayed/failed.
2. Jika failed > 0: baca `runtime/logs/redis-queue/queue.log` dan
   `runtime/logs/webman-*.log` (event `*.failed`), perbaiki penyebab, lalu
   kirim ulang job secara eksplisit dengan `Queue::push()` (jangan mengandalkan
   retry otomatis yang sudah habis).
3. Jika backlog naik: tambah `REDIS_QUEUE_CONSUMER_COUNT`, restart/reload Webman.
4. Jika consumer tidak berjalan: pastikan `php start.php start`/`composer dev`
   aktif (di Windows `php windows.php`), lalu cek `runtime/logs/workerman.log`.
