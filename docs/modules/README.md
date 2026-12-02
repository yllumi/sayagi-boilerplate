# Panduan Modul

Setiap modul wajib punya satu dokumen di folder ini **sebelum** dianggap selesai.
Gunakan template di bawah. Tujuannya: pengguna bisa memakai modul tanpa bertanya,
dan support bisa menelusuri error hanya dari kode `SBZ-*` + `trace_id`.

Setiap modul baru disarankan dibuat sebagai app-plugin di `plugin/<nama>/` agar migration, route,
controller, model, service, dan view berada di satu tempat (contoh: [`plugin/todo/`](../../plugin/todo/)).
Permukaan yang dipakai (sayagi panel, halaman sayagi, dan/atau Svelte) ditentukan saat kickoff
project — lihat [ARCHITECTURE.md §1.2](../../ARCHITECTURE.md).

## Daftar modul

| Modul | Dokumen | Status |
| --- | --- | --- |
| Autentikasi & sesi | [auth.md](./auth.md) | Selesai |
| Headless CMS (sayagi 0.7) | [README yllumi/sayagi](https://github.com/yllumi/sayagi#headless-cms) | Vendor |
| `TODO: nama modul` | `TODO` | `TODO` |

---

## Template dokumen modul

```markdown
# Modul <Nama>

## 1. Ringkasan
Apa masalah yang diselesaikan modul ini, siapa penggunanya.

## 2. Role & privilege
| Role | Privilege | Aksi yang diizinkan |
| --- | --- | --- |
| admin | `<modul>.read` | melihat daftar/detail |
| admin | `<modul>.write` | membuat/mengubah |
| superadmin | — | semua (tercatat di audit log) |

## 3. Alur utama
1. Langkah 1 (halaman/tombol yang dipakai)
2. Langkah 2
3. Hasil yang diharapkan

## 4. Endpoint / halaman
| Metode | Path | Autentikasi | Keterangan |
| --- | --- | --- | --- |
| GET | `/api/<modul>` | JWT | Daftar data |

## 5. Data & aturan bisnis
- Tabel yang dipakai, aturan validasi, perhitungan penting.
- Batasan (maksimal upload, format, dsb).

## 6. Troubleshooting
| Kode error | Penyebab umum | Solusi |
| --- | --- | --- |
| `SBZ-...` | ... | ... |

Untuk error tak terduga, minta `trace_id` dari halaman error lalu cari di
`runtime/logs/webman-*.log`.

## 7. Pengujian
- Unit test: `tests/Unit/...`
- Feature test: `tests/Feature/...`
- Smoke test manual: langkah login → aksi utama → logout.

## 8. Catatan rilis
Sebutkan perubahan breaking dan migrasi data yang diperlukan.
```
