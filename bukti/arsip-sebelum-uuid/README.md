# Arsip bukti sebelum migrasi UUID v7

Folder ini berisi bukti pengujian **versi historis** E-3, yaitu sebelum migrasi seluruh ID ke UUID v7 pada commit `154f512` (30 November 2026). Bukti di sini **bukan bukti lulus** untuk versi tugas Minggu 9 dan Minggu 10, karena kode, skema basis data, dan format ID sudah berubah.

| Folder | Periode | Isi |
|---|---|---|
| `berhasil/`, `gagal/` | Oktober 2026 | Uji fungsional awal (kasus berhasil dan ditolak) |
| `operasi-crud/`, `tampilan_overview/` | Oktober 2026 | Operasi data dan tampilan ringkasan versi awal |
| `curl/`, `tampilan-web/`, `ci-github-actions/` | Oktober 2026 | Uji API dengan curl, tampilan web awal, dan CI awal |
| `test/` | November 2026 | Hasil `php artisan test` sebelum merge MySQL |
| `integrasi/` | November 2026 | Uji integrasi I-01 s.d. I-16 dengan D-1, F-1, F-2 (E-3 `c1cc42e`) |
| `review/` | Oktober–November 2026 | Catatan review dan verifikasi skema (Dokumen 03 v0.3) |

Bukti versi tugas ada di:

- `bukti/minggu9/` (tag `v0.4.1-minggu9`, commit `1df6e72`)
- `bukti/minggu10/`

Tautan di dalam berkas arsip yang menyebut `bukti/<folder>/` mengacu ke lokasi lama, sebelum dipindah ke `bukti/arsip-sebelum-uuid/<folder>/`.
