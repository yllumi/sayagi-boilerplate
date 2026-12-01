<?php

declare(strict_types=1);

namespace app\support;

/**
 * Single source of truth for every error the application can return.
 *
 * Format: SBZ-<DOMAIN>-<3 digit sequence>. The same code is returned to the
 * client, written to the log, and documented in docs/ERROR_CODES.md.
 *
 * Never introduce a new user-facing error message without adding a case here.
 */
enum ErrorCode: string
{
    case AuthInvalidCredentials = 'SBZ-AUTH-001';
    case AuthMissingCredentials = 'SBZ-AUTH-002';
    case AuthInactiveAccount = 'SBZ-AUTH-003';
    case AuthTokenMissing = 'SBZ-AUTH-004';
    case AuthTokenInvalid = 'SBZ-AUTH-005';
    case AuthTokenRevoked = 'SBZ-AUTH-006';
    case AuthTooManyAttempts = 'SBZ-AUTH-007';
    case AuthJwtNotConfigured = 'SBZ-AUTH-008';
    case AuthSessionNotFound = 'SBZ-AUTH-009';
    case AuthRefreshNotAllowed = 'SBZ-AUTH-010';
    case AuthzForbidden = 'SBZ-AUTHZ-001';
    case ValidationFailed = 'SBZ-VALIDATION-001';
    case ApiEndpointNotFound = 'SBZ-API-001';
    case ApiMethodNotAllowed = 'SBZ-API-002';
    case ApiResourceNotFound = 'SBZ-API-003';
    case ApiBadRequest = 'SBZ-API-004';
    case RateLimited = 'SBZ-RATE-001';
    case DatabaseUnavailable = 'SBZ-DB-001';
    case RedisUnavailable = 'SBZ-REDIS-001';
    case SystemError = 'SBZ-SYS-001';
    case ServiceUnavailable = 'SBZ-SYS-002';
    case Maintenance = 'SBZ-OPS-001';
    case PageNotFound = 'SBZ-HTTP-001';

    public function httpStatus(): int
    {
        return match ($this) {
            self::AuthMissingCredentials,
            self::ValidationFailed => 422,
            self::AuthInactiveAccount,
            self::AuthzForbidden => 403,
            self::AuthInvalidCredentials,
            self::AuthTokenMissing,
            self::AuthTokenInvalid,
            self::AuthTokenRevoked,
            self::AuthRefreshNotAllowed => 401,
            self::AuthTooManyAttempts,
            self::RateLimited => 429,
            self::AuthSessionNotFound,
            self::ApiEndpointNotFound,
            self::ApiResourceNotFound,
            self::PageNotFound => 404,
            self::ApiMethodNotAllowed => 405,
            self::ApiBadRequest => 400,
            self::AuthJwtNotConfigured,
            self::DatabaseUnavailable,
            self::RedisUnavailable,
            self::ServiceUnavailable,
            self::Maintenance => 503,
            self::SystemError => 500,
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::AuthInvalidCredentials => 'Kredensial tidak valid',
            self::AuthMissingCredentials => 'Kredensial belum lengkap',
            self::AuthInactiveAccount => 'Akun tidak aktif',
            self::AuthTokenMissing => 'Token akses tidak ada',
            self::AuthTokenInvalid => 'Sesi tidak valid',
            self::AuthTokenRevoked => 'Sesi dicabut',
            self::AuthTooManyAttempts => 'Percobaan login berlebihan',
            self::AuthJwtNotConfigured => 'Konfigurasi keamanan belum lengkap',
            self::AuthSessionNotFound => 'Sesi perangkat tidak ditemukan',
            self::AuthRefreshNotAllowed => 'Sesi tidak dapat diperbarui',
            self::AuthzForbidden => 'Akses ditolak',
            self::ValidationFailed => 'Validasi gagal',
            self::ApiEndpointNotFound => 'Endpoint tidak ditemukan',
            self::ApiMethodNotAllowed => 'Metode HTTP tidak didukung',
            self::ApiResourceNotFound => 'Data tidak ditemukan',
            self::ApiBadRequest => 'Permintaan tidak valid',
            self::RateLimited => 'Permintaan terlalu sering',
            self::DatabaseUnavailable => 'Database tidak tersedia',
            self::RedisUnavailable => 'Redis tidak tersedia',
            self::SystemError => 'Kesalahan server',
            self::ServiceUnavailable => 'Layanan tidak tersedia',
            self::Maintenance => 'Pemeliharaan',
            self::PageNotFound => 'Halaman tidak ditemukan',
        };
    }

    public function message(): string
    {
        return match ($this) {
            self::AuthInvalidCredentials => 'Username/email atau password salah.',
            self::AuthMissingCredentials => 'Username/email dan password wajib diisi.',
            self::AuthInactiveAccount => 'Akun tidak aktif. Hubungi administrator.',
            self::AuthTokenMissing => 'Token akses tidak ditemukan. Silakan login ulang.',
            self::AuthTokenInvalid => 'Sesi tidak valid atau sudah kedaluwarsa. Silakan login ulang.',
            self::AuthTokenRevoked => 'Sesi sudah dicabut. Silakan login ulang.',
            self::AuthTooManyAttempts => 'Terlalu banyak percobaan login. Tunggu beberapa saat lalu coba lagi.',
            self::AuthJwtNotConfigured => 'Konfigurasi keamanan server belum lengkap. Hubungi administrator.',
            self::AuthSessionNotFound => 'Sesi perangkat tidak ditemukan.',
            self::AuthRefreshNotAllowed => 'Sesi tidak dapat diperbarui. Silakan login ulang.',
            self::AuthzForbidden => 'Anda tidak memiliki izin untuk tindakan ini.',
            self::ValidationFailed => 'Data yang dikirim belum valid.',
            self::ApiEndpointNotFound => 'Endpoint tidak ditemukan.',
            self::ApiMethodNotAllowed => 'Metode HTTP tidak didukung untuk endpoint ini.',
            self::ApiResourceNotFound => 'Data yang diminta tidak ditemukan.',
            self::ApiBadRequest => 'Permintaan tidak dapat diproses.',
            self::RateLimited => 'Terlalu banyak permintaan. Coba lagi nanti.',
            self::DatabaseUnavailable => 'Database belum siap atau tidak dapat dihubungi.',
            self::RedisUnavailable => 'Layanan cache (Redis) tidak dapat dihubungi.',
            self::SystemError => 'Terjadi kesalahan pada server. Silakan coba lagi.',
            self::ServiceUnavailable => 'Layanan sedang tidak tersedia. Coba lagi nanti.',
            self::Maintenance => 'Aplikasi sedang dalam pemeliharaan. Coba lagi nanti.',
            self::PageNotFound => 'Halaman yang Anda cari tidak ditemukan.',
        };
    }

    public function cause(): string
    {
        return match ($this) {
            self::AuthInvalidCredentials => 'Username/email dan password tidak cocok dengan akun mana pun, atau akun belum memiliki password.',
            self::AuthMissingCredentials => 'Body request tidak berisi username/email dan password.',
            self::AuthInactiveAccount => 'Akun ditemukan tetapi kolom status bukan "active".',
            self::AuthTokenMissing => 'Header Authorization tidak berisi token Bearer.',
            self::AuthTokenInvalid => 'Tanda tangan JWT tidak cocok, token kedaluwarsa, atau klaim wajib tidak lengkap.',
            self::AuthTokenRevoked => 'Token sudah dicabut lewat logout, logout global, atau pencabutan perangkat.',
            self::AuthTooManyAttempts => 'Batas percobaan login per akun/IP atau per IP terlampaui.',
            self::AuthJwtNotConfigured => 'JWT_SECRET/APP_KEY kosong atau kurang dari 32 karakter.',
            self::AuthSessionNotFound => 'ID sesi tidak ada, sudah dihapus, atau bukan milik pengguna yang sedang login.',
            self::AuthRefreshNotAllowed => 'Token tidak memiliki jti sehingga tidak dapat dirotasi.',
            self::AuthzForbidden => 'Pengguna tidak memiliki privilege yang dibutuhkan dan bukan superadmin.',
            self::ValidationFailed => 'Satu atau lebih field gagal aturan validasi server.',
            self::ApiEndpointNotFound => 'Tidak ada route yang cocok untuk path yang diminta.',
            self::ApiMethodNotAllowed => 'Route ada, tetapi tidak mendaftarkan metode HTTP yang dipakai.',
            self::ApiResourceNotFound => 'Query tidak menemukan baris yang diminta.',
            self::ApiBadRequest => 'Permintaan ditolak oleh aturan bisnis (BusinessException).',
            self::RateLimited => 'Batas laju permintaan untuk endpoint ini terlampaui.',
            self::DatabaseUnavailable => 'Koneksi MySQL gagal, database belum dimigrasi, atau server database mati.',
            self::RedisUnavailable => 'Koneksi Redis gagal atau ekstensi PHP redis tidak terpasang.',
            self::SystemError => 'Exception yang tidak tertangani terjadi saat memproses request.',
            self::ServiceUnavailable => 'Dependency wajib sedang tidak bisa melayani permintaan.',
            self::Maintenance => 'Mode pemeliharaan aktif lewat MAINTENANCE_MODE atau berkas runtime/maintenance.json.',
            self::PageNotFound => 'Path tidak cocok dengan route halaman mana pun.',
        };
    }

    /**
     * @return list<string>
     */
    public function troubleshooting(): array
    {
        return match ($this) {
            self::AuthInvalidCredentials => [
                'Periksa ejaan username/email dan password (huruf besar/kecil berpengaruh).',
                'Pastikan akun berstatus aktif di panel /panel.',
                'Jika baru mengganti password, gunakan password terbaru.',
                'Minta administrator mereset password jika masih gagal.',
            ],
            self::AuthMissingCredentials => [
                'Pastikan body request berisi field username (atau email) dan password.',
                'Pastikan Content-Type adalah application/json atau form-urlencoded.',
            ],
            self::AuthInactiveAccount => [
                'Buka /panel lalu periksa status pengguna.',
                'Ubah status menjadi aktif atau hubungi administrator.',
            ],
            self::AuthTokenMissing => [
                'Login ulang lewat SPA untuk mendapatkan token baru.',
                'Pastikan klien mengirim header Authorization: Bearer <token>.',
            ],
            self::AuthTokenInvalid => [
                'Login ulang untuk mendapatkan token baru.',
                'Pastikan JWT_SECRET sama di semua instance aplikasi.',
                'Periksa selisih jam server (klaim exp/nbf).',
            ],
            self::AuthTokenRevoked => [
                'Login ulang untuk membuat sesi baru.',
                'Periksa daftar sesi perangkat di SPA jika pencabutan tidak disengaja.',
            ],
            self::AuthTooManyAttempts => [
                'Tunggu periode lockout berakhir lalu coba lagi.',
                'Periksa audit_logs untuk melihat sumber percobaan (IP/user agent).',
                'Sesuaikan LOGIN_MAX_ATTEMPTS / LOGIN_DECAY_SECONDS bila perlu.',
            ],
            self::AuthJwtNotConfigured => [
                'Jalankan ulang composer setup atau isi JWT_SECRET (minimal 32 karakter) di .env.',
                'Pastikan berkas .env terbaca oleh proses Webman.',
            ],
            self::AuthSessionNotFound => [
                'Muat ulang daftar sesi di aplikasi.',
                'Pastikan ID sesi milik akun yang sedang login.',
            ],
            self::AuthRefreshNotAllowed => [
                'Login ulang dari aplikasi.',
                'Pastikan token diterbitkan oleh versi aplikasi yang mendukung rotasi sesi.',
            ],
            self::AuthzForbidden => [
                'Periksa privilege role pada menu Pengaturan > Role di /panel.',
                'Pastikan role pengguna memiliki privilege yang diminta (contoh: product.read).',
            ],
            self::ValidationFailed => [
                'Perbaiki field yang ditandai pada respons errors.',
                'Pastikan tipe data sesuai (angka, email, boolean, array).',
            ],
            self::ApiEndpointNotFound => [
                'Periksa kembali URL dan versi API.',
                'Lihat daftar endpoint di docs/openapi.json.',
            ],
            self::ApiMethodNotAllowed => [
                'Periksa metode HTTP (GET/POST/PUT/DELETE) yang didukung endpoint.',
            ],
            self::ApiResourceNotFound => [
                'Pastikan ID/data yang diminta masih ada.',
                'Muat ulang daftar sebelum melakukan aksi.',
            ],
            self::ApiBadRequest => [
                'Periksa kembali data yang dikirim.',
                'Hubungi support dengan menyertakan kode error dan trace_id.',
            ],
            self::RateLimited => [
                'Kurangi frekuensi permintaan atau gunakan backoff.',
                'Periksa header Retry-After pada respons.',
            ],
            self::DatabaseUnavailable => [
                'Periksa kredensial DB_* di .env.',
                'Pastikan server MySQL berjalan dan database sudah dimigrasi.',
                'Jalankan composer migrate dan composer migrate:app.',
            ],
            self::RedisUnavailable => [
                'Pastikan server Redis berjalan dan REDIS_HOST/REDIS_PORT benar.',
                'Pastikan ekstensi PHP redis terpasang: php -m | grep redis.',
            ],
            self::SystemError => [
                'Cari trace_id pada runtime/logs/webman-*.log.',
                'Periksa pesan exception lengkap di log (tidak dikirim ke pengguna).',
                'Jika berulang, laporkan ke tim teknis dengan kode error dan trace_id.',
            ],
            self::ServiceUnavailable => [
                'Periksa status dependency pada /health/ready.',
                'Coba lagi beberapa saat lagi.',
            ],
            self::Maintenance => [
                'Tunggu hingga pemeliharaan selesai.',
                'Pantau /status untuk melihat kesiapan layanan.',
                'Jalankan php webman maintenance:off untuk menonaktifkan mode pemeliharaan.',
            ],
            self::PageNotFound => [
                'Periksa kembali URL yang dibuka.',
                'Gunakan menu navigasi atau kembali ke beranda.',
            ],
        };
    }

    public function logLevel(): string
    {
        return match ($this) {
            self::ValidationFailed,
            self::ApiEndpointNotFound,
            self::ApiResourceNotFound,
            self::ApiMethodNotAllowed,
            self::ApiBadRequest,
            self::PageNotFound,
            self::Maintenance => 'info',
            self::AuthInvalidCredentials,
            self::AuthMissingCredentials,
            self::AuthInactiveAccount,
            self::AuthTokenMissing,
            self::AuthTokenInvalid,
            self::AuthTokenRevoked,
            self::AuthTooManyAttempts,
            self::AuthSessionNotFound,
            self::AuthRefreshNotAllowed,
            self::AuthzForbidden,
            self::RateLimited => 'warning',
            self::AuthJwtNotConfigured,
            self::DatabaseUnavailable,
            self::RedisUnavailable,
            self::SystemError,
            self::ServiceUnavailable => 'error',
        };
    }

    public function retryAfter(): ?int
    {
        return match ($this) {
            self::AuthTooManyAttempts => 900,
            self::RateLimited => 60,
            default => null,
        };
    }

    public function isClientError(): bool
    {
        return $this->httpStatus() >= 400 && $this->httpStatus() < 500;
    }

    public function isServerError(): bool
    {
        return $this->httpStatus() >= 500;
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'code' => $this->value,
            'title' => $this->title(),
            'status' => $this->httpStatus(),
            'message' => $this->message(),
            'cause' => $this->cause(),
            'troubleshooting' => $this->troubleshooting(),
            'log_level' => $this->logLevel(),
        ];
    }

    public static function tryFromCode(?string $code): ?self
    {
        if ($code === null || $code === '') {
            return null;
        }

        return self::tryFrom($code);
    }
}
