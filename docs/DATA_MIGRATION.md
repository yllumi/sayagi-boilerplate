# Migrasi Data & Kompatibilitas

Panduan memindahkan data dari aplikasi lama, menjaga kompatibilitas API/database,
dan menyiapkan seed master data. Salin dokumen ini menjadi
`docs/migration/<nama-modul>.md` untuk setiap migrasi nyata.

---

## 1. Prasyarat

- [ ] Backup terbaru lulus `scripts/verify-backup.sh`.
- [ ] Staging tersedia dan sudah direstore dari backup produksi.
- [ ] Skema tujuan sudah dimigrasi (`composer migrate`, `composer migrate:app`).
- [ ] Kontrak API tujuan sudah disepakati (lihat `docs/openapi.json`).
- [ ] Window migrasi disetujui dan diumumkan (maintenance mode bila perlu).
- [ ] Rollback plan ditulis dan sudah diuji di staging.

---

## 2. Peta field (mapping)

Isi tabel berikut sebelum menulis skrip. Catat transformasi, nilai default, dan
data legacy yang tidak lengkap.

| Sumber (tabel.kolom) | Tujuan (tabel.kolom) | Transformasi | Wajib? | Catatan |
| --- | --- | --- | --- | --- |
| `old_customers.name` | `mein_users.name` | trim, title case | Ya | Nama kosong → `"Tanpa Nama"` |
| `old_customers.email` | `mein_users.email` | lowercase; cek duplikat | Ya | Duplikat → simpan di tabel karantina |
| `old_customers.password_hash` | `mein_users.password` | verifikasi format phpass; bila tidak cocok → reset | Ya | Jangan pernah menyimpan password plaintext |
| `old_orders.total` | `orders.total` | desimal 2 angka, koreksi pembulatan | Ya | Rekonsiliasi total wajib |
| `old_orders.status` | `orders.status` | map LEGACY_STATUS → STATUS | Ya | Nilai tak dikenal → `pending_review` |

Aturan:

- Simpan data yang gagal dikonversi ke tabel/berkas karantina, jangan dibuang.
- Idempotensi: skrip harus aman dijalankan ulang (`upsert` berdasarkan kunci
  natural atau `legacy_id`).
- Jangan menulis password plaintext atau membalik hash.
- Enkripsi data sensitif dengan `app\support\Encrypter` bila kolomnya PII.

---

## 3. Langkah eksekusi

```bash
# 1. Bekukan penulisan (maintenance mode)
php webman maintenance:on --note="Migrasi data <modul>"

# 2. Backup
scripts/backup.sh

# 3. Migrasi skema
composer migrate
composer migrate:app

# 4. Seed master data
composer seed:app

# 5. Jalankan skrip migrasi data (buat command, jangan one-off di shell)
php webman migrate:data <modul> --dry-run
php webman migrate:data <modul>

# 6. Rekonsiliasi (bagian 4), lalu buka akses
php webman maintenance:off
```

Skrip migrasi sebaiknya command di `app/command/` agar:

- punya `--dry-run`,
- mencatat progress dan error ke log terstruktur,
- bisa dijalankan ulang tanpa duplikasi,
- meninggalkan jejak audit (`AuditLogger`).

---

## 4. Rekonsiliasi & verifikasi

Jalankan query ini sebelum dan sesudah migrasi. Ganti nama tabel sesuai modul.

```sql
-- Jumlah record sumber vs tujuan
SELECT 'sumber' AS asal, COUNT(*) FROM old_customers
UNION ALL
SELECT 'tujuan', COUNT(*) FROM mein_users;

-- Total nilai (contoh: transaksi)
SELECT SUM(total) FROM old_orders;   -- sumber
SELECT SUM(total) FROM orders;       -- tujuan

-- Duplikat yang tidak boleh ada
SELECT email, COUNT(*) c FROM mein_users GROUP BY email HAVING c > 1;

-- Baris yatim (foreign key)
SELECT o.id FROM orders o
LEFT JOIN mein_users u ON u.id = o.user_id
WHERE o.user_id IS NOT NULL AND u.id IS NULL;

-- Baris yang gagal dikonversi (karantina)
SELECT COUNT(*), reason FROM migration_quarantine GROUP BY reason;

-- Sampel manual (10–20 baris) dibandingkan berdampingan
SELECT id, name, email FROM old_customers ORDER BY id LIMIT 10;
SELECT id, name, email FROM mein_users WHERE legacy_id IS NOT NULL ORDER BY legacy_id LIMIT 10;
```

Checklist lulus:

- [ ] Selisih jumlah record = jumlah baris karantina (tidak ada yang hilang diam-diam).
- [ ] Total nilai keuangan sama sampai 2 desimal.
- [ ] Tidak ada duplikat pada kunci unik.
- [ ] Tidak ada FK yatim.
- [ ] Sampel manual cocok.
- [ ] Login pengguna lama diuji di staging (minimal 3 akun per role).
- [ ] Hasil dicatat di tiket migrasi.

---

## 5. Rollback plan

Urutan rollback bila migrasi gagal di tengah jalan:

1. Stop skrip migrasi, jangan lanjutkan paksa.
2. Aktifkan maintenance mode (bila belum).
3. Restore database dari backup pra-migrasi:
   `FORCE=0 scripts/restore.sh backups/db-....sql.gz`
4. Rollback migrasi aplikasi bila skema berubah:
   `composer migrate:rollback:app` (atau `php webman migrate -a rollback` untuk sayagi).
5. Verifikasi `/health/ready` dan login.
6. Catat penyebab kegagalan dan perbaiki skrip sebelum mencoba lagi.

Migrasi Phinx wajib punya `up()` dan `down()` (atau `change()` yang reversibel).
Jangan mengubah migrasi yang sudah jalan di produksi; buat migrasi baru.

---

## 6. Seed master data

Master data wajib ada sebelum go-live. Letakkan seeder di `database/seeds/` dan
buat idempoten (`insertOrIgnore` / cek sebelum insert).

Contoh master data yang biasanya wajib:

- role dan privilege panel,
- satuan, kategori, pajak,
- status dan tipe transaksi,
- konfigurasi aplikasi default.

Jalankan `composer seed:app` pada environment baru. Dokumentasikan daftar seed
di README modul.

Starter ini menyediakan seeder awal, tetapi belum menyediakan factory aplikasi.
Tambahkan factory sesuai kebutuhan proyek bila pengujian membutuhkan data contoh
yang dapat direproduksi.

---

## 7. Kebijakan versi API & database

### 7.1 API

- Perubahan **aditif** (field/endpoint baru) tidak menaikkan versi.
- Perubahan **breaking** (hapus/rename field, ubah tipe, ubah arti nilai) wajib
  versi baru (`/api/v2`) atau periode deprecation.
- Endpoint yang deprecated:
  - tetap berfungsi minimal `TODO: 90 hari`,
  - diberi header `Deprecation: true` dan `Sunset: <tanggal>`,
  - dicatat di `CHANGELOG.md` dan `docs/openapi.json`.
- Kontrak API adalah `docs/openapi.json`; perbarui setiap menambah endpoint.

### 7.2 Database

- Semua perubahan skema lewat migrasi (`database/migrations/`).
- Migrasi harus reversibel; uji `migrate` dan `rollback` di staging.
- Jangan menambah kolom `NOT NULL` tanpa default pada tabel besar; lakukan
  dua tahap (tambah nullable → backfill → jadikan NOT NULL).
- Perubahan destruktif (drop kolom/tabel) menunggu satu rilis setelah data
  tidak lagi dipakai kode.

---

## 8. Template laporan migrasi

```text
Modul        : <nama>
Tanggal      : <YYYY-MM-DD HH:MM WIB>
Sumber       : <aplikasi/versi/dump>
Tujuan       : <env, versi aplikasi>
Record       : sumber=<n>, tujuan=<n>, karantina=<n>
Total nilai  : sumber=<x>, tujuan=<x>
Sampel      : <n> baris dicek, <n> cocok
Rollback     : <file backup>, diuji pada <tanggal>
Pelaksana    : <nama>
Catatan      : <isu/pengecualian>
```
