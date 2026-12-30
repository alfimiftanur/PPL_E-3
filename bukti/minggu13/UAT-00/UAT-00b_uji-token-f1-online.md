# B-01 · UAT-00 · Verifikasi satu token F-1 online

**Lulus pada 30 Desember 2026 pukul 11.16 WIB.** Dari VM Azure E-3, penguji menggunakan satu token dari login baru `pm.uji` di F-1 SnapDeploy untuk seluruh pemeriksaan dalam sesi ini.

| Waktu WIB | Pemeriksaan | Hasil |
|---|---|---|
| 11.16.38 | F-1 · login | HTTP 200 |
| 11.16.39 | F-1 · verifikasi token | HTTP 200, peran PM dan employeeId sesuai |
| 11.16.42 | D-1 Vercel · proyek 202601 (…4567) | HTTP 200, REGISTERED, aktif dan PM cocok |
| 11.16.45 | F-2 Render · referensi PM | HTTP 200, employeeId cocok |
| 11.16.45 | E-3 `76695c4` · F1JwtVerifier::verify | PASS dengan konfigurasi kandidat melalui parameter kedua |

Pada [uji 29 Desember pukul 23.42 WIB](UAT-00a_pramigrasi.md), F-1 menerima token, sedangkan D-1 dan F-2 mengembalikan HTTP 401. Tim menunda migrasi. [Log uji ulang](UAT-00b_satu-jwt.tsv) memuat URL, durasi, dan ID korelasi. Pemeriksaan E-3 pukul 11.16 berjalan secara lokal sebelum konfigurasi server berubah.

Setelah [migrasi](UAT-00c_migrasi.md), [dua sesi API E-3](UAT-00d_api.tsv) menghasilkan HTTP 200 untuk execution-readiness dan planning-references proyek 202601. Kedua respons identik dengan acuan 23 Desember. [Uji negatif pukul 11.47 WIB](UAT-00l_invalid-token-401.txt) menghasilkan HTTP 401 sesuai harapan.

[Ringkasan UAT-00 dan bukti tampilan](README.md)
