# Modul Autentikasi & Sesi

## 1. Ringkasan

Login SPA memakai JWT (Bearer) yang diterbitkan dari tabel pengguna sayagi.
Panel `/panel` tetap memakai sesi cookie; keduanya berbagi tabel pengguna tetapi
tidak berbagi sesi. Modul ini juga menangani rate limit login, pencatatan sesi
per perangkat, rotasi token, dan logout global.

## 2. Role & privilege

| Role | Privilege | Aksi |
| --- | --- | --- |
| Semua pengguna aktif | — | login, refresh, logout, daftar/cabut sesi sendiri |
| Role dengan `audit.read` | `audit.read` | membaca audit log |
| Superadmin (`SUPER_ROLE_ID`, default 1) | — | semua, tercatat di `audit_logs` |

## 3. Alur utama

### Login

1. Pengguna membuka `/spa/#!/login/` dan mengisi username/email + password.
2. `POST /api/auth/login` memvalidasi input dengan `app/validation/AuthValidator.php`
   (webman/validation), mengecek rate limit, status akun, dan password (phpass).
3. Server menerbitkan JWT (`jti` unik), mencatat baris `jwt_sessions`, mengisi
   `last_login`, dan menulis `audit_logs` (`auth.login`).
4. Klien menyimpan token di `localStorage` lewat `frontend/src/lib/storage.ts`
   dan memuat profil `GET /api/auth/me`.

### Rotasi token

`POST /api/auth/refresh` (Bearer token aktif) mencabut token lama
(`revoked_reason = rotated`) dan menerbitkan token baru. Gunakan sebelum token
kedaluwarsa agar aksi pengguna tidak terputus.

### Logout & cabut perangkat

| Aksi | Endpoint | Efek |
| --- | --- | --- |
| Logout perangkat ini | `POST /api/auth/logout` | `jti` aktif dicabut |
| Logout semua perangkat | `POST /api/auth/logout-all` | semua sesi pengguna dicabut |
| Daftar sesi | `GET /api/auth/sessions` | max 50 sesi terakhir |
| Cabut satu sesi | `DELETE /api/auth/sessions/{id}` | sesi milik pengguna saja |

## 4. Endpoint

| Metode | Path | Autentikasi | Keterangan |
| --- | --- | --- | --- |
| POST | `/api/auth/login` | Publik | `{ username atau email, password }` |
| POST | `/api/auth/refresh` | Bearer | Rotasi token |
| POST | `/api/auth/logout` | Bearer | Cabut token aktif |
| POST | `/api/auth/logout-all` | Bearer | Cabut semua sesi |
| GET | `/api/auth/me` | Bearer | Profil + role + privilege |
| GET | `/api/auth/sessions` | Bearer | Daftar perangkat |
| DELETE | `/api/auth/sessions/{id}` | Bearer | Cabut perangkat |

### Validasi login

- Rule set: `app/validation/AuthValidator.php` (`username` wajib jika `email`
  kosong, `email` opsional tapi harus valid, `password` wajib).
- Pesan memakai locale `id` dari package dan override di rule set.
- Kegagalan mengembalikan `422` `SBZ-VALIDATION-001` dengan `errors` per field.
- Attribute validation (`#[Validate]`/`#[Param]`) memakai exception
  `app\exception\ValidationException`; package hanya membawa pesan pertama,
  jadi login memakai validasi manual agar error per field lengkap.

## 5. Aturan & konfigurasi

| Aturan | Default | Env |
| --- | --- | --- |
| Umur token | 3600 detik | `JWT_TTL` |
| Rahasia JWT | minimal 32 karakter | `JWT_SECRET` (fallback `APP_KEY`) |
| Percobaan login per akun+IP | 5 / 900 detik | `LOGIN_MAX_ATTEMPTS`, `LOGIN_DECAY_SECONDS` |
| Percobaan login per IP | 30 / 900 detik | `LOGIN_IP_MAX_ATTEMPTS` |
| Superadmin role | 1 | `SUPER_ROLE_ID` |

Catatan keamanan:

- Pesan gagal login selalu generik (`Username/email atau password salah.`).
- Pengecekan password tetap dijalankan walau user tidak ada (anti user enumeration
  lewat timing).
- Password disimpan dengan phpass (kompatibel sayagi); jangan menulis hash baru
  dengan algoritma lain tanpa migrasi.
- JWT tidak memuat password, privilege, atau rahasia. Hanya `sub`, `name`,
  `username`, `email`, `role_id`.

## 6. Troubleshooting

| Kode | HTTP | Penyebab umum | Solusi |
| --- | --- | --- | --- |
| `SBZ-AUTH-001` | 401 | Password salah / akun belum punya password | Cek ejaan, reset password lewat panel |
| `SBZ-AUTH-002` | 422 | Body tanpa username/email atau password | Kirim kedua field |
| `SBZ-AUTH-003` | 403 | Status akun bukan `active` | Aktifkan di `/panel` |
| `SBZ-AUTH-004` | 401 | Header `Authorization` tidak ada | Login ulang, kirim `Bearer <token>` |
| `SBZ-AUTH-005` | 401 | Token kedaluwarsa/rusak, `JWT_SECRET` berbeda antar instance | Login ulang, samakan secret |
| `SBZ-AUTH-006` | 401 | Token sudah dicabut (logout/rotasi/global logout) | Login ulang |
| `SBZ-AUTH-007` | 429 | Rate limit login | Tunggu `Retry-After`, cek audit log |
| `SBZ-AUTH-008` | 503 | `JWT_SECRET` kosong/< 32 karakter | `composer setup` atau isi `.env` |
| `SBZ-AUTH-009` | 404 | ID sesi bukan milik pengguna/tidak ada | Muat ulang daftar sesi |
| `SBZ-AUTH-010` | 401 | Token tidak punya `jti` untuk rotasi | Login ulang |
| `SBZ-VALIDATION-001` | 422 | Input tidak lolos aturan validasi | Periksa `errors` per field; lihat `app/validation/AuthValidator.php` |

Untuk error lain, minta `trace_id` lalu cari:

```bash
jq -c 'select(.extra.trace_id == "<trace_id>")' runtime/logs/webman-*.log
```

## 7. Pengujian

- `tests/Unit/JwtServiceTest.php` — issue/decode, secret minimum, fallback APP_KEY.
- `tests/Unit/AuthValidatorTest.php` — aturan login (identifier, email, password).
- `tests/Unit/ValidationExceptionTest.php` — envelope `SBZ-VALIDATION-001`.
- `tests/Feature/HttpSmokeTest.php` — login 422, token hilang 401 + kode error,
  alur login + `/auth/me` (bila kredensial test diset).
- Manual: login → dashboard → refresh → logout-all → login lagi.

## 8. Catatan rilis

- `0.2.0`: menambah rotasi token, daftar/cabut sesi, logout global, rate limit,
  dan audit log.
- Migrasi baru: `jwt_sessions`, `audit_logs` (`composer migrate:app`).
