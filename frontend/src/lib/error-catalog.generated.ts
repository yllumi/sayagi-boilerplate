/**
 * AUTO-GENERATED FILE — do not edit.
 *
 * Source: app/support/ErrorCode.php
 * Regenerate: php webman error:catalog
 * Verify: php webman error:catalog --check
 */
export interface ErrorCatalogEntry {
  code: string
  title: string
  status: number
  message: string
  cause: string
  troubleshooting: string[]
  log_level: string
}

export const ERROR_CATALOG: Record<string, ErrorCatalogEntry> = {
    "SBZ-API-001": {
        "code": "SBZ-API-001",
        "title": "Endpoint tidak ditemukan",
        "status": 404,
        "message": "Endpoint tidak ditemukan.",
        "cause": "Tidak ada route yang cocok untuk path yang diminta.",
        "troubleshooting": [
            "Periksa kembali URL dan versi API.",
            "Lihat daftar endpoint di docs/openapi.json."
        ],
        "log_level": "info"
    },
    "SBZ-API-002": {
        "code": "SBZ-API-002",
        "title": "Metode HTTP tidak didukung",
        "status": 405,
        "message": "Metode HTTP tidak didukung untuk endpoint ini.",
        "cause": "Route ada, tetapi tidak mendaftarkan metode HTTP yang dipakai.",
        "troubleshooting": [
            "Periksa metode HTTP (GET/POST/PUT/DELETE) yang didukung endpoint."
        ],
        "log_level": "info"
    },
    "SBZ-API-003": {
        "code": "SBZ-API-003",
        "title": "Data tidak ditemukan",
        "status": 404,
        "message": "Data yang diminta tidak ditemukan.",
        "cause": "Query tidak menemukan baris yang diminta.",
        "troubleshooting": [
            "Pastikan ID/data yang diminta masih ada.",
            "Muat ulang daftar sebelum melakukan aksi."
        ],
        "log_level": "info"
    },
    "SBZ-API-004": {
        "code": "SBZ-API-004",
        "title": "Permintaan tidak valid",
        "status": 400,
        "message": "Permintaan tidak dapat diproses.",
        "cause": "Permintaan ditolak oleh aturan bisnis (BusinessException).",
        "troubleshooting": [
            "Periksa kembali data yang dikirim.",
            "Hubungi support dengan menyertakan kode error dan trace_id."
        ],
        "log_level": "info"
    },
    "SBZ-AUTH-001": {
        "code": "SBZ-AUTH-001",
        "title": "Kredensial tidak valid",
        "status": 401,
        "message": "Username/email atau password salah.",
        "cause": "Username/email dan password tidak cocok dengan akun mana pun, atau akun belum memiliki password.",
        "troubleshooting": [
            "Periksa ejaan username/email dan password (huruf besar/kecil berpengaruh).",
            "Pastikan akun berstatus aktif di panel /panel.",
            "Jika baru mengganti password, gunakan password terbaru.",
            "Minta administrator mereset password jika masih gagal."
        ],
        "log_level": "warning"
    },
    "SBZ-AUTH-002": {
        "code": "SBZ-AUTH-002",
        "title": "Kredensial belum lengkap",
        "status": 422,
        "message": "Username/email dan password wajib diisi.",
        "cause": "Body request tidak berisi username/email dan password.",
        "troubleshooting": [
            "Pastikan body request berisi field username (atau email) dan password.",
            "Pastikan Content-Type adalah application/json atau form-urlencoded."
        ],
        "log_level": "warning"
    },
    "SBZ-AUTH-003": {
        "code": "SBZ-AUTH-003",
        "title": "Akun tidak aktif",
        "status": 403,
        "message": "Akun tidak aktif. Hubungi administrator.",
        "cause": "Akun ditemukan tetapi kolom status bukan \"active\".",
        "troubleshooting": [
            "Buka /panel lalu periksa status pengguna.",
            "Ubah status menjadi aktif atau hubungi administrator."
        ],
        "log_level": "warning"
    },
    "SBZ-AUTH-004": {
        "code": "SBZ-AUTH-004",
        "title": "Token akses tidak ada",
        "status": 401,
        "message": "Token akses tidak ditemukan. Silakan login ulang.",
        "cause": "Header Authorization tidak berisi token Bearer.",
        "troubleshooting": [
            "Login ulang lewat SPA untuk mendapatkan token baru.",
            "Pastikan klien mengirim header Authorization: Bearer <token>."
        ],
        "log_level": "warning"
    },
    "SBZ-AUTH-005": {
        "code": "SBZ-AUTH-005",
        "title": "Sesi tidak valid",
        "status": 401,
        "message": "Sesi tidak valid atau sudah kedaluwarsa. Silakan login ulang.",
        "cause": "Tanda tangan JWT tidak cocok, token kedaluwarsa, atau klaim wajib tidak lengkap.",
        "troubleshooting": [
            "Login ulang untuk mendapatkan token baru.",
            "Pastikan JWT_SECRET sama di semua instance aplikasi.",
            "Periksa selisih jam server (klaim exp/nbf)."
        ],
        "log_level": "warning"
    },
    "SBZ-AUTH-006": {
        "code": "SBZ-AUTH-006",
        "title": "Sesi dicabut",
        "status": 401,
        "message": "Sesi sudah dicabut. Silakan login ulang.",
        "cause": "Token sudah dicabut lewat logout, logout global, atau pencabutan perangkat.",
        "troubleshooting": [
            "Login ulang untuk membuat sesi baru.",
            "Periksa daftar sesi perangkat di SPA jika pencabutan tidak disengaja."
        ],
        "log_level": "warning"
    },
    "SBZ-AUTH-007": {
        "code": "SBZ-AUTH-007",
        "title": "Percobaan login berlebihan",
        "status": 429,
        "message": "Terlalu banyak percobaan login. Tunggu beberapa saat lalu coba lagi.",
        "cause": "Batas percobaan login per akun/IP atau per IP terlampaui.",
        "troubleshooting": [
            "Tunggu periode lockout berakhir lalu coba lagi.",
            "Periksa audit_logs untuk melihat sumber percobaan (IP/user agent).",
            "Sesuaikan LOGIN_MAX_ATTEMPTS / LOGIN_DECAY_SECONDS bila perlu."
        ],
        "log_level": "warning"
    },
    "SBZ-AUTH-008": {
        "code": "SBZ-AUTH-008",
        "title": "Konfigurasi keamanan belum lengkap",
        "status": 503,
        "message": "Konfigurasi keamanan server belum lengkap. Hubungi administrator.",
        "cause": "JWT_SECRET/APP_KEY kosong atau kurang dari 32 karakter.",
        "troubleshooting": [
            "Jalankan ulang composer setup atau isi JWT_SECRET (minimal 32 karakter) di .env.",
            "Pastikan berkas .env terbaca oleh proses Webman."
        ],
        "log_level": "error"
    },
    "SBZ-AUTH-009": {
        "code": "SBZ-AUTH-009",
        "title": "Sesi perangkat tidak ditemukan",
        "status": 404,
        "message": "Sesi perangkat tidak ditemukan.",
        "cause": "ID sesi tidak ada, sudah dihapus, atau bukan milik pengguna yang sedang login.",
        "troubleshooting": [
            "Muat ulang daftar sesi di aplikasi.",
            "Pastikan ID sesi milik akun yang sedang login."
        ],
        "log_level": "warning"
    },
    "SBZ-AUTH-010": {
        "code": "SBZ-AUTH-010",
        "title": "Sesi tidak dapat diperbarui",
        "status": 401,
        "message": "Sesi tidak dapat diperbarui. Silakan login ulang.",
        "cause": "Token tidak memiliki jti sehingga tidak dapat dirotasi.",
        "troubleshooting": [
            "Login ulang dari aplikasi.",
            "Pastikan token diterbitkan oleh versi aplikasi yang mendukung rotasi sesi."
        ],
        "log_level": "warning"
    },
    "SBZ-AUTHZ-001": {
        "code": "SBZ-AUTHZ-001",
        "title": "Akses ditolak",
        "status": 403,
        "message": "Anda tidak memiliki izin untuk tindakan ini.",
        "cause": "Pengguna tidak memiliki privilege yang dibutuhkan dan bukan superadmin.",
        "troubleshooting": [
            "Periksa privilege role pada menu Pengaturan > Role di /panel.",
            "Pastikan role pengguna memiliki privilege yang diminta (contoh: product.read)."
        ],
        "log_level": "warning"
    },
    "SBZ-DB-001": {
        "code": "SBZ-DB-001",
        "title": "Database tidak tersedia",
        "status": 503,
        "message": "Database belum siap atau tidak dapat dihubungi.",
        "cause": "Koneksi MySQL gagal, database belum dimigrasi, atau server database mati.",
        "troubleshooting": [
            "Periksa kredensial DB_* di .env.",
            "Pastikan server MySQL berjalan dan database sudah dimigrasi.",
            "Jalankan composer migrate dan composer migrate:app."
        ],
        "log_level": "error"
    },
    "SBZ-HTTP-001": {
        "code": "SBZ-HTTP-001",
        "title": "Halaman tidak ditemukan",
        "status": 404,
        "message": "Halaman yang Anda cari tidak ditemukan.",
        "cause": "Path tidak cocok dengan route halaman mana pun.",
        "troubleshooting": [
            "Periksa kembali URL yang dibuka.",
            "Gunakan menu navigasi atau kembali ke beranda."
        ],
        "log_level": "info"
    },
    "SBZ-OPS-001": {
        "code": "SBZ-OPS-001",
        "title": "Pemeliharaan",
        "status": 503,
        "message": "Aplikasi sedang dalam pemeliharaan. Coba lagi nanti.",
        "cause": "Mode pemeliharaan aktif lewat MAINTENANCE_MODE atau berkas runtime/maintenance.json.",
        "troubleshooting": [
            "Tunggu hingga pemeliharaan selesai.",
            "Pantau /status untuk melihat kesiapan layanan.",
            "Jalankan php webman maintenance:off untuk menonaktifkan mode pemeliharaan."
        ],
        "log_level": "info"
    },
    "SBZ-RATE-001": {
        "code": "SBZ-RATE-001",
        "title": "Permintaan terlalu sering",
        "status": 429,
        "message": "Terlalu banyak permintaan. Coba lagi nanti.",
        "cause": "Batas laju permintaan untuk endpoint ini terlampaui.",
        "troubleshooting": [
            "Kurangi frekuensi permintaan atau gunakan backoff.",
            "Periksa header Retry-After pada respons."
        ],
        "log_level": "warning"
    },
    "SBZ-REDIS-001": {
        "code": "SBZ-REDIS-001",
        "title": "Redis tidak tersedia",
        "status": 503,
        "message": "Layanan cache (Redis) tidak dapat dihubungi.",
        "cause": "Koneksi Redis gagal atau ekstensi PHP redis tidak terpasang.",
        "troubleshooting": [
            "Pastikan server Redis berjalan dan REDIS_HOST/REDIS_PORT benar.",
            "Pastikan ekstensi PHP redis terpasang: php -m | grep redis."
        ],
        "log_level": "error"
    },
    "SBZ-SYS-001": {
        "code": "SBZ-SYS-001",
        "title": "Kesalahan server",
        "status": 500,
        "message": "Terjadi kesalahan pada server. Silakan coba lagi.",
        "cause": "Exception yang tidak tertangani terjadi saat memproses request.",
        "troubleshooting": [
            "Cari trace_id pada runtime/logs/webman-*.log.",
            "Periksa pesan exception lengkap di log (tidak dikirim ke pengguna).",
            "Jika berulang, laporkan ke tim teknis dengan kode error dan trace_id."
        ],
        "log_level": "error"
    },
    "SBZ-SYS-002": {
        "code": "SBZ-SYS-002",
        "title": "Layanan tidak tersedia",
        "status": 503,
        "message": "Layanan sedang tidak tersedia. Coba lagi nanti.",
        "cause": "Dependency wajib sedang tidak bisa melayani permintaan.",
        "troubleshooting": [
            "Periksa status dependency pada /health/ready.",
            "Coba lagi beberapa saat lagi."
        ],
        "log_level": "error"
    },
    "SBZ-VALIDATION-001": {
        "code": "SBZ-VALIDATION-001",
        "title": "Validasi gagal",
        "status": 422,
        "message": "Data yang dikirim belum valid.",
        "cause": "Satu atau lebih field gagal aturan validasi server.",
        "troubleshooting": [
            "Perbaiki field yang ditandai pada respons errors.",
            "Pastikan tipe data sesuai (angka, email, boolean, array)."
        ],
        "log_level": "info"
    }
}
