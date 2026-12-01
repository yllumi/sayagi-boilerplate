# Katalog Kode Error

> Dokumen ini **dihasilkan otomatis** dari [`app/support/ErrorCode.php`](../app/support/ErrorCode.php).
> Jangan edit manual. Setelah mengubah enum, jalankan:
>
> ```bash
> php webman error:catalog
> ```
>
> CI memverifikasi sinkronisasi dengan `php webman error:catalog --check`.

Kode error dipakai di tiga tempat sekaligus: respons API (`code`), log terstruktur
(`error_code`), dan halaman error. Formatnya `SBZ-<DOMAIN>-<NNN>`.

## Ringkasan

| Kode | HTTP | Level log | Judul | Pesan pengguna |
| --- | --- | --- | --- | --- |
| `SBZ-API-001` | 404 | `info` | Endpoint tidak ditemukan | Endpoint tidak ditemukan. |
| `SBZ-API-002` | 405 | `info` | Metode HTTP tidak didukung | Metode HTTP tidak didukung untuk endpoint ini. |
| `SBZ-API-003` | 404 | `info` | Data tidak ditemukan | Data yang diminta tidak ditemukan. |
| `SBZ-API-004` | 400 | `info` | Permintaan tidak valid | Permintaan tidak dapat diproses. |
| `SBZ-AUTH-001` | 401 | `warning` | Kredensial tidak valid | Username/email atau password salah. |
| `SBZ-AUTH-002` | 422 | `warning` | Kredensial belum lengkap | Username/email dan password wajib diisi. |
| `SBZ-AUTH-003` | 403 | `warning` | Akun tidak aktif | Akun tidak aktif. Hubungi administrator. |
| `SBZ-AUTH-004` | 401 | `warning` | Token akses tidak ada | Token akses tidak ditemukan. Silakan login ulang. |
| `SBZ-AUTH-005` | 401 | `warning` | Sesi tidak valid | Sesi tidak valid atau sudah kedaluwarsa. Silakan login ulang. |
| `SBZ-AUTH-006` | 401 | `warning` | Sesi dicabut | Sesi sudah dicabut. Silakan login ulang. |
| `SBZ-AUTH-007` | 429 | `warning` | Percobaan login berlebihan | Terlalu banyak percobaan login. Tunggu beberapa saat lalu coba lagi. |
| `SBZ-AUTH-008` | 503 | `error` | Konfigurasi keamanan belum lengkap | Konfigurasi keamanan server belum lengkap. Hubungi administrator. |
| `SBZ-AUTH-009` | 404 | `warning` | Sesi perangkat tidak ditemukan | Sesi perangkat tidak ditemukan. |
| `SBZ-AUTH-010` | 401 | `warning` | Sesi tidak dapat diperbarui | Sesi tidak dapat diperbarui. Silakan login ulang. |
| `SBZ-AUTHZ-001` | 403 | `warning` | Akses ditolak | Anda tidak memiliki izin untuk tindakan ini. |
| `SBZ-DB-001` | 503 | `error` | Database tidak tersedia | Database belum siap atau tidak dapat dihubungi. |
| `SBZ-HTTP-001` | 404 | `info` | Halaman tidak ditemukan | Halaman yang Anda cari tidak ditemukan. |
| `SBZ-OPS-001` | 503 | `info` | Pemeliharaan | Aplikasi sedang dalam pemeliharaan. Coba lagi nanti. |
| `SBZ-RATE-001` | 429 | `warning` | Permintaan terlalu sering | Terlalu banyak permintaan. Coba lagi nanti. |
| `SBZ-REDIS-001` | 503 | `error` | Redis tidak tersedia | Layanan cache (Redis) tidak dapat dihubungi. |
| `SBZ-SYS-001` | 500 | `error` | Kesalahan server | Terjadi kesalahan pada server. Silakan coba lagi. |
| `SBZ-SYS-002` | 503 | `error` | Layanan tidak tersedia | Layanan sedang tidak tersedia. Coba lagi nanti. |
| `SBZ-VALIDATION-001` | 422 | `info` | Validasi gagal | Data yang dikirim belum valid. |

## Detail

### `SBZ-API-001` — Endpoint tidak ditemukan

- **HTTP status:** `404`
- **Level log:** `info`
- **Pesan ke pengguna:** Endpoint tidak ditemukan.
- **Penyebab:** Tidak ada route yang cocok untuk path yang diminta.
- **Langkah troubleshooting:**
  1. Periksa kembali URL dan versi API.
  2. Lihat daftar endpoint di docs/openapi.json.

### `SBZ-API-002` — Metode HTTP tidak didukung

- **HTTP status:** `405`
- **Level log:** `info`
- **Pesan ke pengguna:** Metode HTTP tidak didukung untuk endpoint ini.
- **Penyebab:** Route ada, tetapi tidak mendaftarkan metode HTTP yang dipakai.
- **Langkah troubleshooting:**
  1. Periksa metode HTTP (GET/POST/PUT/DELETE) yang didukung endpoint.

### `SBZ-API-003` — Data tidak ditemukan

- **HTTP status:** `404`
- **Level log:** `info`
- **Pesan ke pengguna:** Data yang diminta tidak ditemukan.
- **Penyebab:** Query tidak menemukan baris yang diminta.
- **Langkah troubleshooting:**
  1. Pastikan ID/data yang diminta masih ada.
  2. Muat ulang daftar sebelum melakukan aksi.

### `SBZ-API-004` — Permintaan tidak valid

- **HTTP status:** `400`
- **Level log:** `info`
- **Pesan ke pengguna:** Permintaan tidak dapat diproses.
- **Penyebab:** Permintaan ditolak oleh aturan bisnis (BusinessException).
- **Langkah troubleshooting:**
  1. Periksa kembali data yang dikirim.
  2. Hubungi support dengan menyertakan kode error dan trace_id.

### `SBZ-AUTH-001` — Kredensial tidak valid

- **HTTP status:** `401`
- **Level log:** `warning`
- **Pesan ke pengguna:** Username/email atau password salah.
- **Penyebab:** Username/email dan password tidak cocok dengan akun mana pun, atau akun belum memiliki password.
- **Langkah troubleshooting:**
  1. Periksa ejaan username/email dan password (huruf besar/kecil berpengaruh).
  2. Pastikan akun berstatus aktif di panel /panel.
  3. Jika baru mengganti password, gunakan password terbaru.
  4. Minta administrator mereset password jika masih gagal.

### `SBZ-AUTH-002` — Kredensial belum lengkap

- **HTTP status:** `422`
- **Level log:** `warning`
- **Pesan ke pengguna:** Username/email dan password wajib diisi.
- **Penyebab:** Body request tidak berisi username/email dan password.
- **Langkah troubleshooting:**
  1. Pastikan body request berisi field username (atau email) dan password.
  2. Pastikan Content-Type adalah application/json atau form-urlencoded.

### `SBZ-AUTH-003` — Akun tidak aktif

- **HTTP status:** `403`
- **Level log:** `warning`
- **Pesan ke pengguna:** Akun tidak aktif. Hubungi administrator.
- **Penyebab:** Akun ditemukan tetapi kolom status bukan "active".
- **Langkah troubleshooting:**
  1. Buka /panel lalu periksa status pengguna.
  2. Ubah status menjadi aktif atau hubungi administrator.

### `SBZ-AUTH-004` — Token akses tidak ada

- **HTTP status:** `401`
- **Level log:** `warning`
- **Pesan ke pengguna:** Token akses tidak ditemukan. Silakan login ulang.
- **Penyebab:** Header Authorization tidak berisi token Bearer.
- **Langkah troubleshooting:**
  1. Login ulang lewat SPA untuk mendapatkan token baru.
  2. Pastikan klien mengirim header Authorization: Bearer <token>.

### `SBZ-AUTH-005` — Sesi tidak valid

- **HTTP status:** `401`
- **Level log:** `warning`
- **Pesan ke pengguna:** Sesi tidak valid atau sudah kedaluwarsa. Silakan login ulang.
- **Penyebab:** Tanda tangan JWT tidak cocok, token kedaluwarsa, atau klaim wajib tidak lengkap.
- **Langkah troubleshooting:**
  1. Login ulang untuk mendapatkan token baru.
  2. Pastikan JWT_SECRET sama di semua instance aplikasi.
  3. Periksa selisih jam server (klaim exp/nbf).

### `SBZ-AUTH-006` — Sesi dicabut

- **HTTP status:** `401`
- **Level log:** `warning`
- **Pesan ke pengguna:** Sesi sudah dicabut. Silakan login ulang.
- **Penyebab:** Token sudah dicabut lewat logout, logout global, atau pencabutan perangkat.
- **Langkah troubleshooting:**
  1. Login ulang untuk membuat sesi baru.
  2. Periksa daftar sesi perangkat di SPA jika pencabutan tidak disengaja.

### `SBZ-AUTH-007` — Percobaan login berlebihan

- **HTTP status:** `429`
- **Level log:** `warning`
- **Pesan ke pengguna:** Terlalu banyak percobaan login. Tunggu beberapa saat lalu coba lagi.
- **Penyebab:** Batas percobaan login per akun/IP atau per IP terlampaui.
- **Langkah troubleshooting:**
  1. Tunggu periode lockout berakhir lalu coba lagi.
  2. Periksa audit_logs untuk melihat sumber percobaan (IP/user agent).
  3. Sesuaikan LOGIN_MAX_ATTEMPTS / LOGIN_DECAY_SECONDS bila perlu.

### `SBZ-AUTH-008` — Konfigurasi keamanan belum lengkap

- **HTTP status:** `503`
- **Level log:** `error`
- **Pesan ke pengguna:** Konfigurasi keamanan server belum lengkap. Hubungi administrator.
- **Penyebab:** JWT_SECRET/APP_KEY kosong atau kurang dari 32 karakter.
- **Langkah troubleshooting:**
  1. Jalankan ulang composer setup atau isi JWT_SECRET (minimal 32 karakter) di .env.
  2. Pastikan berkas .env terbaca oleh proses Webman.

### `SBZ-AUTH-009` — Sesi perangkat tidak ditemukan

- **HTTP status:** `404`
- **Level log:** `warning`
- **Pesan ke pengguna:** Sesi perangkat tidak ditemukan.
- **Penyebab:** ID sesi tidak ada, sudah dihapus, atau bukan milik pengguna yang sedang login.
- **Langkah troubleshooting:**
  1. Muat ulang daftar sesi di aplikasi.
  2. Pastikan ID sesi milik akun yang sedang login.

### `SBZ-AUTH-010` — Sesi tidak dapat diperbarui

- **HTTP status:** `401`
- **Level log:** `warning`
- **Pesan ke pengguna:** Sesi tidak dapat diperbarui. Silakan login ulang.
- **Penyebab:** Token tidak memiliki jti sehingga tidak dapat dirotasi.
- **Langkah troubleshooting:**
  1. Login ulang dari aplikasi.
  2. Pastikan token diterbitkan oleh versi aplikasi yang mendukung rotasi sesi.

### `SBZ-AUTHZ-001` — Akses ditolak

- **HTTP status:** `403`
- **Level log:** `warning`
- **Pesan ke pengguna:** Anda tidak memiliki izin untuk tindakan ini.
- **Penyebab:** Pengguna tidak memiliki privilege yang dibutuhkan dan bukan superadmin.
- **Langkah troubleshooting:**
  1. Periksa privilege role pada menu Pengaturan > Role di /panel.
  2. Pastikan role pengguna memiliki privilege yang diminta (contoh: product.read).

### `SBZ-DB-001` — Database tidak tersedia

- **HTTP status:** `503`
- **Level log:** `error`
- **Pesan ke pengguna:** Database belum siap atau tidak dapat dihubungi.
- **Penyebab:** Koneksi MySQL gagal, database belum dimigrasi, atau server database mati.
- **Langkah troubleshooting:**
  1. Periksa kredensial DB_* di .env.
  2. Pastikan server MySQL berjalan dan database sudah dimigrasi.
  3. Jalankan composer migrate dan composer migrate:app.

### `SBZ-HTTP-001` — Halaman tidak ditemukan

- **HTTP status:** `404`
- **Level log:** `info`
- **Pesan ke pengguna:** Halaman yang Anda cari tidak ditemukan.
- **Penyebab:** Path tidak cocok dengan route halaman mana pun.
- **Langkah troubleshooting:**
  1. Periksa kembali URL yang dibuka.
  2. Gunakan menu navigasi atau kembali ke beranda.

### `SBZ-OPS-001` — Pemeliharaan

- **HTTP status:** `503`
- **Level log:** `info`
- **Pesan ke pengguna:** Aplikasi sedang dalam pemeliharaan. Coba lagi nanti.
- **Penyebab:** Mode pemeliharaan aktif lewat MAINTENANCE_MODE atau berkas runtime/maintenance.json.
- **Langkah troubleshooting:**
  1. Tunggu hingga pemeliharaan selesai.
  2. Pantau /status untuk melihat kesiapan layanan.
  3. Jalankan php webman maintenance:off untuk menonaktifkan mode pemeliharaan.

### `SBZ-RATE-001` — Permintaan terlalu sering

- **HTTP status:** `429`
- **Level log:** `warning`
- **Pesan ke pengguna:** Terlalu banyak permintaan. Coba lagi nanti.
- **Penyebab:** Batas laju permintaan untuk endpoint ini terlampaui.
- **Langkah troubleshooting:**
  1. Kurangi frekuensi permintaan atau gunakan backoff.
  2. Periksa header Retry-After pada respons.

### `SBZ-REDIS-001` — Redis tidak tersedia

- **HTTP status:** `503`
- **Level log:** `error`
- **Pesan ke pengguna:** Layanan cache (Redis) tidak dapat dihubungi.
- **Penyebab:** Koneksi Redis gagal atau ekstensi PHP redis tidak terpasang.
- **Langkah troubleshooting:**
  1. Pastikan server Redis berjalan dan REDIS_HOST/REDIS_PORT benar.
  2. Pastikan ekstensi PHP redis terpasang: php -m | grep redis.

### `SBZ-SYS-001` — Kesalahan server

- **HTTP status:** `500`
- **Level log:** `error`
- **Pesan ke pengguna:** Terjadi kesalahan pada server. Silakan coba lagi.
- **Penyebab:** Exception yang tidak tertangani terjadi saat memproses request.
- **Langkah troubleshooting:**
  1. Cari trace_id pada runtime/logs/webman-*.log.
  2. Periksa pesan exception lengkap di log (tidak dikirim ke pengguna).
  3. Jika berulang, laporkan ke tim teknis dengan kode error dan trace_id.

### `SBZ-SYS-002` — Layanan tidak tersedia

- **HTTP status:** `503`
- **Level log:** `error`
- **Pesan ke pengguna:** Layanan sedang tidak tersedia. Coba lagi nanti.
- **Penyebab:** Dependency wajib sedang tidak bisa melayani permintaan.
- **Langkah troubleshooting:**
  1. Periksa status dependency pada /health/ready.
  2. Coba lagi beberapa saat lagi.

### `SBZ-VALIDATION-001` — Validasi gagal

- **HTTP status:** `422`
- **Level log:** `info`
- **Pesan ke pengguna:** Data yang dikirim belum valid.
- **Penyebab:** Satu atau lebih field gagal aturan validasi server.
- **Langkah troubleshooting:**
  1. Perbaiki field yang ditandai pada respons errors.
  2. Pastikan tipe data sesuai (angka, email, boolean, array).
