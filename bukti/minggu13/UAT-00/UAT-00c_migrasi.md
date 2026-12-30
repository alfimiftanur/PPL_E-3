# Aktivasi pemasok pada 30 Desember 2026

Semua waktu menggunakan WIB. Pemeriksaan awal pukul 11.19.12 menunjukkan E-3 0.5.5 memakai MSI. Konfigurasi sesuai cadangan sebelumnya.

## Cadangan pukul 11.19.17

- Database: `ppl_e3_pre-reset_20261230-041917.sql.gz`, 23.824 byte, 15 tabel, uji gzip lulus.
- SHA-256 arsip: `bf8cc0419c1f819179a0daf04392bc92c4c39ec17039170d6c01686ef0e5c87e`.
- Salinan konfigurasi identik. Pemulihan database dari arsip ini belum diuji.

## Pelaksanaan

| WIB | Bukti terminal |
|---|---|
| 11.21.06 | Mulai. PHP 8a12b0ab584c dan web cce4e9e4d19c. |
| 11.21.13 | F-1 dan F-2 merespons HTTP 401 tanpa autentikasi. |
| 11.21.36 | Verifier PM lulus. F-2 PM HTTP 200 dan ID cocok. |
| 11.21.48 | Health 0.5.5 OK. PHP 2fa5dfde43b6, web tetap cce4e9e4d19c. |
| 11.21.49 | Verifier PM lulus setelah aktivasi. Durasi 43 detik. |
| 11.40.44 | Konfigurasi Laravel memuat F-1 SnapDeploy, F-2 Render dan D-1 Vercel. PHP dan web 76695c4 running, restart 0. Health HTTP 200, versi 0.5.5. |

Prosedur hanya membuat ulang PHP. Tidak ada perintah migrasi skema atau seed dalam prosedur ini.
