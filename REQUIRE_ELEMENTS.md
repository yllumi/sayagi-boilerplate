# Elemen Wajib di Dalam Aplikasi

Daftar hal yang **wajib ada** di setiap modul sebelum dianggap selesai (definition of done). Beberapa elemen perlu disiapkan di tingkat pondasi (starter project) agar tidak diulang di tiap modul.

**1. Dokumentasi & Troubleshooting**
- [ ] Dokumen panduan pengguna (user guide) per modul, dengan daftar troubleshooting
- [ ] Mekanisme kodifikasi error message yang konsisten agar mudah ditelusuri
	- [ ] Format kode terstruktur, mis. `SBZ-AUTH-001`, `SBZ-INV-014` (prefix aplikasi + domain/modul + nomor)
	- [ ] Setiap kode error punya entri di katalog error: pesan user-friendly, penyebab, langkah troubleshooting, log level
	- [ ] Kode error disimpan di satu sumber (enum/konstanta), dipakai baik oleh backend maupun frontend — jangan hardcode string pesan
	- [ ] Kode error ikut dicatat di log dan ditampilkan ke user (dengan kode) agar support bisa langsung mencari panduannya
	- [ ] Pesan internal teknis (stack trace, query, dsb.) **tidak** ditampilkan ke user, hanya di log
- [ ] Changelog / release notes per versi

**2. Observability (Pemantauan & Logging)**
- [ ] Structured logging (JSON) dengan `trace_id`/`request_id` yang konsisten lintas service/request
- [ ] Centralized error tracking (mis. Sentry/Grafana/Loki) — error otomatis terkirim ke dashboard
- [ ] Health check endpoint (`/health`, `/health/ready`) untuk monitoring server & DB
- [ ] Uptime monitoring & alerting (email/WA/Slack) saat aplikasi atau dependency down
- [ ] Audit log untuk aksi sensitif (login, perubahan data keuangan, hapus data, ubah permission)

**3. Keamanan**
- [ ] Autentikasi & otorisasi konsisten (RBAC/permission per modul, bukan cek role manual di view)
- [ ] Validasi input di server (jangan hanya di frontend) + sanitasi output
- [ ] Proteksi terhadap common attack: SQL injection, XSS, CSRF, rate limiting login, brute-force lockout
- [ ] Manajemen secret di env/.env (tidak ada kredensial di repo), rotasi key
- [ ] Enkripsi data sensitif (password hash kuat, data PII/keuangan yang perlu dienkripsi)
- [ ] Kebijakan sesi: timeout, refresh token, logout global, revoke device
- [ ] Dependency security scan (composer audit / npm audit) terjadwal
- [ ] Persetujuan & dokumentasi untuk backdoor/superadmin — pastikan tidak jadi celah tak terdokumentasi

**4. Pengujian (Quality Gate)**
- [ ] Unit test untuk logic bisnis inti (aturan hitung, validasi, permission)
- [ ] Integration/API test untuk endpoint utama per modul
- [ ] Minimal satu smoke test / E2E happy-path per modul (login → alur utama → logout)
- [ ] CI wajib lulus test + static analysis (PHPStan/Psalm, ESLint) sebelum merge
- [ ] Test data / seeder & factory agar environment bisa direplikasi
- [ ] Definition of done modul: test coverage minimum yang disepakati

**5. Backup & Recovery**
- [ ] Backup database otomatis terjadwal + retensi yang jelas
- [ ] Backup file upload/storage (dokumen, lampiran, gambar)
- [ ] **Uji restore** berkala — backup belum dianggap valid sebelum pernah dicoba restore
- [ ] Runbook pemulihan bencana (disaster recovery): siapa melakukan apa, estimasi RTO/RPO

**6. Migrasi Data & Kompatibilitas**
- [ ] Skrip migrasi data dari aplikasi lama (mapping field, data legacy yang tidak lengkap)
- [ ] Prosedur rekonsiliasi/verifikasi setelah migrasi (jumlah record, total nilai, sampel cek manual)
- [ ] Rollback plan jika migrasi gagal di tengah jalan
- [ ] Seed data awal (master data: satuan, kategori, pajak, dsb.) yang wajib ada sebelum go-live
- [ ] Kebijakan versi API & database migration (up/down)

**7. Konfigurasi & Environment**
- [ ] Pemisahan jelas env: `local`, `staging`, `production` (config terpisah, tidak hardcode)
- [ ] Staging environment dengan data mirip produksi untuk UAT
- [ ] Feature flag untuk fitur yang belum siap rilis
- [ ] Onboarding developer: README, cara setup lokal, standar coding
- [ ] Kontrak API (OpenAPI/schema) terdokumentasi & versi

**8. Operasional Bisnis**
- [ ] Halaman/status status layanan & jalur kontak support
- [ ] Prosedur eskalasi bug produksi (severity level & SLA)
- [ ] Term of service / privacy policy (jika aplikasi menangani data pengguna/subscriber)
- [ ] Monitoring biaya & kuota (jika pakai cloud/API berbayar)
- [ ] Rencana maintenance window & komunikasi ke pengguna

**9. UX & Aksesibilitas Minimal**
- [ ] Halaman error yang ramah (404, 500, maintenance) — tetap menampilkan kode error
- [ ] Empty state & loading state di tiap list/dashboard
- [ ] Pesan validasi form yang jelas per field
- [ ] Responsive/mobile-friendly untuk modul dengan kebutuhan lapangan

> Prioritas awal: error code catalog (1), tracing/centralized logging (2), backup + uji restore (5), dan staging (7) sebaiknya dibangun **sebelum** modul pertama di-porting, karena menempelkannya belakangan jauh lebih mahal.