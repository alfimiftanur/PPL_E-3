# Perbandingan D-1 dan penolakan autentikasi

## Detail 202601 pada 29 Desember 2026

Kedua respons GET /api/v1/projects/01924b1e-7f32-7a81-9b12-45e8a1234567 memiliki status HTTP 200.

| Field | MSI, 14.29.50 WIB | Vercel, 14.29.42 WIB |
|---|---|---|
| CID permintaan | e3-m13-d1-3b5c652b34954d66 | e3-m13-d1-777ffa3c6932456c |
| clientName | PT Fikri Solusi Mandiri | PT Maju Jaya |
| clientId | PTFIKRI | CLI-001 |
| pmName | Haekal Khadafy | PM Uji |
| pmEmployeeId | 01929b4a-5f10-7a22-9d44-3c8f1b2e7a01 | 01929b4a-5f10-7a22-9d44-3c8f1b2e7a98 |
| amName | Fikri Lazuardi Fadilla | Account Manager |
| amEmployeeId | 01929b4a-6e2a-7b3f-8c71-0ab4e3d9f2a1 | 01929b4a-5f10-7a22-9d44-3c8f1b2e7a97 |
| startDate | 2026-03-01 | 2026-03-01 |
| targetEndDate | 2026-08-31 | 2026-08-31 |
| status / active | REGISTERED / true | REGISTERED / true |

Log Laravel D-1 GET list pada MSI memuat empat respons 404. Di Vercel, GET /api/v1/projects?limit=50 pada 16.20.37 menghasilkan 200 dengan 7 entri. Penambahan filter PM pada 16.20.38 menghasilkan 200 dengan 2 entri. Proyek 4567 ditemukan tepat sekali di tiap respons.

## Uji satu token, mulai 29 Desember 23.42.44 WIB

Login pm.uji ke https://ppl-f-13948.containers.snapdeploy.app/auth/login berhasil. Ketiga panggilan memakai satu token hasil login ini.

| Metode dan URL | HTTP | Durasi | CID permintaan | Hasil |
|---|---:|---:|---|---|
| POST https://ppl-f-13948.containers.snapdeploy.app/auth/verify-token | 200 | 0,601 dtk | e3-m13-auth-fe1c9231281d4a80 | valid, PM. CID balasan tidak terkonfirmasi sama |
| GET https://d1-project-intake.vercel.app/api/v1/projects/01924b1e-7f32-7a81-9b12-45e8a1234567 | 401 | 1,063 dtk | e3-m13-auth-28edc3f93b324d00 | TOKEN, CID cocok |
| GET https://ppl-f2-sdm.onrender.com/api/v1/referensi/sdm/01929b4a-5f10-7a22-9d44-3c8f1b2e7a98 | 401 | 0,110 dtk | e3-m13-auth-c934cabeae5d466a | TIDAK VALID, TOKEN, CID cocok |

Terminal menampilkan kategori galat dan jam mulai sesi saja. Pesan lengkap dan jam tiap permintaan tidak tercatat. Penyebab spesifik 401 F-2 belum dikonfirmasi.

## Sesi terpisah, 29 Desember

Pada 23.50.12 WIB, login baru pm.uji ke F-1 SnapDeploy menghasilkan HTTP 200 (e3-m13-04d5f570f9f94667). Pada 23.50.13, verify-token menghasilkan HTTP 200 (e3-m13-2911f1edb2e54b45). Pada 23.50.30, F1JwtVerifier::verify menerima JWT dengan parameter kedua. Hasil ini hanya membuktikan kecocokan kandidat untuk sesi tersebut.
