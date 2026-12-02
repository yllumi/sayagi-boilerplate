# Rekomendasi Package untuk Pengembangan

Dokumen ini mendaftar package yang **dipertimbangkan** untuk kebutuhan pengembangan
lanjutan. Tidak ada package di daftar ini yang ditambahkan ke `require` di
`composer.json`; daftar ini adalah panduan kapan dan bagaimana menambahkannya nanti.

Beberapa package sudah tersedia sebagai dependency transitif. Status itu **bukan**
jaminan API: dependency transitif bisa hilang saat `yllumi/sayagi` atau Carbon
di-upgrade. Jika kode aplikasi mulai memakainya secara langsung, jadikan dependency
eksplisit pada saat itu (bukan sekarang).

## 1. Ringkasan

| Package | Fungsi | Status di repo | Constraint yang disarankan | Kapan dipakai |
| --- | --- | --- | --- | --- |
| `webman/cache` | Cache PSR-16 + connection pool (file/redis/array) | Transitif via `yllumi/sayagi` (`v2.1.4`) | `^2.1` | Cache aplikasi langsung di luar fitur sayagi |
| `webman/limiter` | Rate limit deklaratif per route (`#[Limit]`, Redis/APCu/memory) | Belum terpasang | `^2.2` | Throttle endpoint publik/API per IP, user, atau session |
| `symfony/translation` | Translator di balik `support\Translation` dan `trans()` | Transitif via `nesbot/carbon` (`v7.4.24`) | `^7.4` | Pesan multi-bahasa di luar pesan validasi |
| `webman/captcha` | Generator CAPTCHA berbasis GD | Transitif via `yllumi/sayagi` (`v1.0.5`) | `^1.0` | Form publik yang rawan bot (registrasi, forgot password) |
| `webman/event` | Event dispatcher in-process | Belum terpasang | `^1.0` | Memisahkan side effect (audit, notifikasi, invalidasi cache) |
| `workerman/crontab` | Scheduler cron di dalam proses Workerman | Belum terpasang | `^1.0` | Tugas periodik ringan (prune token, laporan, sinkronisasi) |

Batasan PHP proyek tetap **8.2**. Jangan menaikkan constraint package ke versi yang
membutuhkan PHP lebih tinggi hanya untuk mendapatkan fitur baru.

## 2. Detail per package

### 2.1 `webman/cache`

**Fungsi.** Menyediakan `support\Cache` (PSR-16) dengan driver `file`, `redis`, dan
`array`, plus connection pool untuk Redis.

**Status.** Sudah terpasang transitif karena `yllumi/sayagi` membutuhkannya.
`config/cache.php` dan `app/service/RateLimiter.php` sudah memakai `support\Cache`,
jadi cache **sudah berjalan** meskipun package ini bukan `require` langsung.

**Kapan ditambahkan eksplisit.** Jika kode aplikasi memakai `support\Cache` untuk
fitur yang tidak related ke sayagi, atau jika sayagi berpotensi dihapus/diganti.
Tambahkan `webman/cache:^2.1` agar cache tidak hilang tanpa sengaja.

**Catatan integrasi.**

- Driver dipilih lewat `CACHE_STORE` (`file` default, `redis`, `array`).
- `CACHE_STORE=redis` memakai koneksi `default` di `config/redis.php`; siapkan
  Redis dan `ext-redis` sebelum mengaktifkannya.
- Jangan menyimpan data sensitif (token mentah, password, PII) di cache file.
- Untuk rate limit lintas proses, Redis lebih tepat daripada driver `file`.

**Jika nanti dipasang:**

```bash
# Belum dijalankan. Hanya contoh saat fitur benar-benar membutuhkan.
composer require webman/cache:^2.1
```

### 2.2 `webman/limiter`

**Fungsi.** Rate limiter fixed-window dengan atribut `#[Limit]` dan API
`support\limiter\Limiter::check()`. Driver: `apcu`, `memory`, `redis`, atau `auto`.

**Status.** Belum terpasang. Rate limit login saat ini memakai `app/service/RateLimiter`
(custom, berbasis `support\Cache`) dengan semantics account + IP yang sengaja dibuat
untuk mencegah enumerasi dan brute force.

**Kapan dipakai.** Untuk throttle per route yang tidak butuh logika login: endpoint
publik, pencarian, kirim OTP/email, upload, atau API mahal. Gunakan `key: Limit::UID`
atau `Limit::SID` jika throttle harus per user/session, bukan per IP.

**Catatan integrasi.**

- Konfigurasi plugin ada di `config/plugin/webman/limiter/app.php`.
- Driver default `auto` memilih APCu/memory. Ingat: **memory driver hanya berlaku
  per proses**. Webman menjalankan beberapa worker, jadi untuk limit yang benar-benar
  global set `driver => 'redis'` dan `stores.redis.connection => 'default'`.
- `127.0.0.1` ada di `ip_whitelist` default (hanya berlaku untuk `Limit::IP`).
  Jangan biarkan whitelist longgar di production; sesuaikan dengan reverse
  proxy/load balancer dan pastikan `X-Forwarded-For` diteruskan dengan benar.
- `Limit::UID` dan `Limit::SID` memakai **session** (`session('user.id')` /
  `session_id`), bukan JWT. Untuk endpoint `/api/*`, gunakan key callback statis
  yang membaca `$request->user->id`, atau panggil `Limiter::check()` langsung
  setelah `ApiAuthMiddleware`.
- `RateLimitException` harus dipetakan ke `SBZ-RATE-001` (HTTP 429) di
  `app/exception/Handler.php`. Tanpa mapping, exception bisa jatuh ke 500/400;
  tambahkan juga header `Retry-After` sesuai `ttl` bila klien perlu backoff.
- Jangan mengganti rate limit login dengan limiter ini tanpa mempertahankan
  pembatasan per akun **dan** per IP.

**Jika nanti dipasang:**

```bash
# Belum dijalankan.
composer require webman/limiter:^2.2
```

Contoh pemakaian:

```php
use support\limiter\annotation\Limit;

#[Limit(limit: 30, ttl: 60)]
public function index(): string
{
    return 'Maksimal 30 request per IP per menit.';
}
```

### 2.3 `symfony/translation`

**Fungsi.** Komponen translator yang dipakai `support\Translation` dan helper
`trans()` di Webman. Pesan diambil dari `resource/translations/{locale}/{domain}.php`.

**Status.** Sudah terpasang transitif lewat `nesbot/carbon` (`v7.4.24`), tetapi
**belum** menjadi `require` langsung. `config/translation.php` sudah menyetel locale
`id` dengan fallback `id`, `en`.

**Kapan ditambahkan eksplisit.** Saat aplikasi mulai memanggil `trans()` atau
`support\Translation` secara langsung dan pesan tidak lagi hanya berasal dari
`webman/validation`/sayagi. Ini membuat dependency yang selama ini tersembunyi
menjadi jelas.

**Batasan versi.** Rilis stabil terbaru `symfony/translation` v8 membutuhkan
**PHP 8.4+** (v8.2 mensyaratkan >= 8.4.1), sedangkan proyek ini mendukung PHP 8.2. Gunakan `^7.4` dan jangan
menaikkan platform PHP hanya untuk translation.

**Catatan integrasi.**

- Taruh file di `resource/translations/id/messages.php` dan
  `resource/translations/en/messages.php`; domain default `messages`.
- `webman/validation` sudah membawa pesan Indonesia sendiri. Jangan menduplikasi
  pesan validasi di translation aplikasi.
- Translation dimuat per proses Webman; restart/reload setelah menambah file baru.
- Jangan memakai translation untuk menyusun query atau logika bisnis.

**Jika nanti dipasang:**

```bash
# Belum dijalankan. ^7.4 agar tetap kompatibel dengan PHP 8.2.
composer require symfony/translation:^7.4
```

### 2.4 `webman/captcha`

**Fungsi.** Generator CAPTCHA (fork Gregwar/Captcha) berbasis `ext-gd`. Bisa
menghasilkan JPEG, menyimpan phrase di session, dan memverifikasi input.

**Status.** Sudah terpasang transitif lewat `yllumi/sayagi` (`v1.0.5`) dan dipakai
panel. `ext-gd` sudah ada di `require` proyek.

**Kapan dipakai.** Form publik tanpa login yang rawan bot: registrasi, forgot
password, formulir kontak, atau login setelah percobaan gagal berulang. CAPTCHA
bukan pengganti rate limit; pasang keduanya.

**Catatan integrasi.**

- Gunakan `Webman\Captcha\CaptchaBuilder` untuk membuat gambar dan menyimpan phrase
  di session; jangan pernah mengirim phrase ke klien.
- Endpoint gambar harus `Cache-Control: no-store`, tidak di-cache CDN, dan dibatasi
  rate limit-nya.
- Phrase harus sekali pakai dan kedaluwarsa; regenerate setelah verifikasi gagal.
- Sediakan alternatif aksesibel (misalnya verifikasi email/OTP) dan jangan jadikan
  CAPTCHA satu-satunya kontrol keamanan.
- Jangan mencampur session CAPTCHA panel sayagi dengan session SPA; SPA memakai JWT.

**Jika nanti dipasang:**

```bash
# Belum dijalankan.
composer require webman/captcha:^1.0
```

### 2.5 `webman/event`

**Fungsi.** Event dispatcher in-process: listener didaftarkan di `config/event.php`,
dipanggil dengan `Event::dispatch()` atau `Event::emit()`.

**Status.** Belum terpasang.

**Kapan dipakai.** Saat satu aksi memicu beberapa side effect yang tidak boleh
membuat controller membengkak: kirim email, tulis audit tambahan, invalidasi cache,
atau memberi extension point ke modul lain.

**Catatan integrasi.**

- Listener di `app/event/`; daftarkan di `config/event.php`.
- `Event::dispatch()` meneruskan exception dan menghentikan listener berikutnya;
  `Event::emit()` menangkap exception dan melanjutkan listener lain. Pilih sesuai
  tingkat kepentingan side effect, dan tetap log error di dalam listener.
- Event bersifat sinkron dan in-process, **bukan** durable queue. Pekerjaan yang
  harus tahan restart/retry harus dikirim ke `Queue::push()` (`webman/redis-queue`).
- Hindari event rekursif atau listener yang memanggil event yang sama.
- Event tidak otomatis masuk audit log; panggil `AuditLogger::record()` bila aksi
  tersebut sensitif.

**Jika nanti dipasang:**

```bash
# Belum dijalankan.
composer require webman/event:^1.0
```

### 2.6 `workerman/crontab`

**Fungsi.** Scheduler mirip cron di dalam proses Workerman, mendukung presisi detik
(`sec min hour day month weekday`).

**Status.** Belum terpasang.

**Kapan dipakai.** Tugas periodik ringan yang cukup berjalan di dalam aplikasi:
membersihkan token/session kedaluwarsa, merapikan file sementara, laporan harian,
atau sinkronisasi kecil. Untuk pekerjaan berat, jadwalkan lalu kirim job ke
`Queue::push()` agar tidak memblokir proses.

**Catatan integrasi.**

- Buat `app/process/Task.php` dengan `onWorkerStart()` dan daftarkan di
  `config/process.php` dengan `'count' => 1`.
- `count` default bisa lebih dari satu; tanpa `count => 1`, jadwal yang sama dapat
  berjalan ganda di beberapa worker.
- Zona waktu mengikuti `config/app.php` (`Asia/Jakarta`). Pastikan jadwal ditulis
  dengan asumsi zona waktu tersebut.
- Scheduler berjalan di **setiap instance** aplikasi. Jika deploy multi-container/
  multi-server, gunakan distributed lock (`Cache::add()`), leader election, atau
  scheduler eksternal agar job singleton tidak dobel.
- Tidak ada replay untuk jadwal yang terlewat dan tidak ada overlap protection.
  Gunakan lock/idempotensi untuk job yang tidak boleh berjalan bersamaan.
- Jangan mengganti cron OS untuk backup database, rotasi log, atau tugas yang harus
  tetap jalan saat Webman mati.
- Catat hasil job ke log terstruktur dan siapkan alert bila job gagal berulang.

**Jika nanti dipasang:**

```bash
# Belum dijalankan.
composer require workerman/crontab:^1.0
```

Contoh proses:

```php
namespace app\process;

use Workerman\Crontab\Crontab;

final class Task
{
    public function onWorkerStart(): void
    {
        new Crontab('0 2 * * *', function (): void {
            // Pekerjaan ringan; kirim job berat ke Queue::push().
        });
    }
}
```

```php
// config/process.php
return [
    'task' => [
        'handler' => app\process\Task::class,
        'count' => 1,
    ],
];
```

## 3. Aturan menambahkan package

1. **Butuh fitur nyata.** Jangan menambah package hanya karena "mungkin nanti
   dipakai". Jelaskan use case dan alternatif yang sudah ada.
2. **Cek kompatibilitas PHP 8.2.** Jalankan `composer require` dengan constraint
   yang tidak menaikkan platform; verifikasi dengan `composer check-platform-reqs`.
3. **Jangan mengubah `config.platform.php`.** Platform tetap `8.2.0`; kalau package
   memaksa versi lebih tinggi, pilih versi lain atau tunda.
4. **Konfigurasi plugin di repo.** Untuk plugin Webman, commit
   `config/plugin/<vendor>/<plugin>/*` dan jangan mengandalkan file yang hanya ada
   di `vendor/`.
5. **Update dokumentasi.** Perbarui `README.md`, `ARCHITECTURE.md`, `AGENTS.md`,
   `CHANGELOG.md`, dan dokumen operasional bila package menambah env/proses/error.
6. **Mapping error & observability.** Exception baru harus dipetakan ke `ErrorCode`
   yang sesuai (mis. `SBZ-RATE-001` untuk 429) dan tercatat di log terstruktur.
7. **Jalankan gate.** `composer check`, `composer test`, dan pemeriksaan frontend
   bila relevan.

## 4. Yang tidak boleh dilakukan

- Menambahkan keenam package ini ke `composer.json` sekaligus tanpa fitur yang
  membutuhkannya.
- Memakai `webman/limiter` dengan driver `memory` untuk rate limit yang harus
  berlaku lintas worker/proses.
- Memakai `webman/event` atau `workerman/crontab` sebagai pengganti queue durable.
- Menaikkan `symfony/translation` ke v8 selama platform PHP masih 8.2.
- Mengandalkan `webman/cache`/`webman/captcha` sebagai dependency transitif
  sayagi untuk kode aplikasi jangka panjang tanpa menjadikannya `require` eksplisit.
