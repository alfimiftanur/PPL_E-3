# M11-09 — Hasil uji mandiri akses token konsumen

Penguji: Ananda Rizky Maulana (233040058). Tanggal: 14 Desember 2026, WIB. Uji baca pada server bersama https://e3.tubes.my.id, akun uji `pm.uji`.

## Konfigurasi teramati

- Tag image E-3: `f8c9081`; acuan kontrak OpenAPI v0.5.3 (PR #12). Metadata E3_VERSION teramati 0.5.2; tidak diubah dalam uji ini. Alfi menyatakan temuan telah dicatat dalam review PR #12 dan diteruskan kepada Aufa.
- F1_MODE, F2_MODE, D1_MODE: `real`.
- F1_BASE_URL: `https://desktop-vhkghcr.tail1e440b.ts.net:8443` (privat Tailscale).
- F1_JWT_SECRET: terkonfigurasi; fingerprint SHA-256 E-3 dan file secret lokal sama. Nilai secret dan fingerprint tidak disertakan.
- F-1 lokal: `079afeb`; F-2: `5930c61`; D-1: `64e3f7d`, berdasarkan dashboard launcher terakhir sebelum sesi ini (belum dicatat ulang pada saat permintaan API).
- Pada saat uji mandiri, cara B diusulkan karena F-1 privat; tidak perlu membuka port publik atau membagikan secret. Persetujuan dan ketentuan setelah uji dicatat di bawah.

## Hasil aktual

| Kasus | Permintaan | Hasil | Status |
|---|---|---|---|
| M11-09-L | POST F-1 lokal `/auth/login`, akun pm.uji | accessToken diperoleh, nilai tidak ditampilkan | Lulus |
| M11-09-P | GET E-3 `/api/v1/projects/01924b1e-7f32-7a81-9b12-45e8a1234567/planning-references`, Bearer [disamarkan] | HTTP 200, baselineVersion 1, 4 baselineItems, 5 targetProgress | Lulus |
| M11-09-E | GET E-3 `/api/v1/projects/01924b1e-7f32-7a81-9b12-45e8a1234567/execution-readiness`, Bearer [disamarkan] | HTTP 200, COMPLETED, readyForExecution true, baselineVersion 1 | Lulus |
| M11-09-N | GET planning-references tanpa token | HTTP 401 UNAUTHENTICATED | Lulus |

Correlation ID dikirim untuk kedua GET ber-JWT: `ananda-m11-09`. Respons 401: X-Request-Id dan X-Correlation-Id `01a27514-122e-72a6-8a7e-1c32f21f6f8e`, Date 14 Desember 2026 15:02:59 UTC (22:02:59 WIB). Jam tepat kedua respons 200 tidak tercatat di salinan terminal; keduanya terjadi sebelum respons 401 dalam sesi yang sama.

## Uji mandiri ulang — screenshot aktual

- 14 Desember 2026 pukul 22:06:59 WIB: login F-1 berhasil; klaim `exp` menunjukkan 23:06:58 WIB. Masa berlaku tersisa saat pengamatan 59 menit 59 detik (sekitar 60 menit).
- Pada sesi tersebut, GET `planning-references` dan `execution-readiness` masing-masing HTTP 200, baselineId `01a25f30-5fa2-70b9-bb1b-dd4dba4de3a5`, baselineVersion 1. `readyForExecution` bernilai true pada execution-readiness; `approvedAt` pada planning-references adalah 2026-10-14T10:00:00+07:00.
- Correlation ID yang dikirim pada uji ulang planning-references: `ananda-m11-09-d11074ada9834e1dba151caca82b5e5a-planning-references`.
- Correlation ID yang dikirim pada uji ulang execution-readiness: `ananda-m11-09-d11074ada9834e1dba151caca82b5e5a-execution-readiness`.
- Uji ulang tanpa token, 14 Desember 2026 pukul 22:09:37 WIB: HTTP 401 `UNAUTHENTICATED`; X-Request-Id dan X-Correlation-Id `01a2751a-2606-7024-b0a7-bada4050d59c`.
- Jam tepat masing-masing GET 200 pada uji ulang tidak dicetak; keduanya dilakukan setelah waktu yang ditampilkan skrip dan sebelum uji ulang 401.

## Bukti

Tiga berkas JSON di folder ini adalah transkripsi respons dari keluaran terminal sesi awal, bukan hasil request baru. Empat screenshot asli berikut berasal dari pemeriksaan konfigurasi dan sesi uji ulang mandiri; bukan screenshot dari respons JSON sesi awal.

| Berkas | Keterangan |
|---|---|
| `M11-09a_login-dan-expired-token.png` | Login F-1 dan waktu kedaluwarsa JWT |
| `M11-09_uji-server-200.png` | Kedua GET HTTP 200 dan baseline yang konsisten |
| `M11-09b_uji-tanpa-token-401.png` | Penolakan tanpa JWT pada sesi ulang |
| `M11-09c_verifikasi-konfigurasi-server.png` | Konfigurasi runtime E-3, mode real dan secret terkonfigurasi; waktu tepat pemeriksaan tidak dicetak pada gambar |

Kesamaan secret didasarkan pada perbandingan fingerprint pada sesi pemeriksaan sebelumnya, bukan pada screenshot konfigurasi. Fingerprint dan nilai secret tidak disertakan. SHA E-3 diambil dari tag image yang diperiksa sebelum pengujian; SHA pemasok tidak dicatat ulang pada setiap request. Belum ada bukti dari aplikasi mitra atau pengujian ulang independen Alfi.

## Review ketua dan kesepakatan setelah uji mandiri — 14 Desember 2026

Alfi menyatakan telah memeriksa bukti commit `8650041`: screenshot HTTP 200/401, masa berlaku JWT sekitar 60 menit, konfigurasi mode real sesuai, dan tidak terlihat token atau secret. Metode B disetujui dengan ketentuan berikut.

| Penguji | Akun uji | Ketentuan |
|---|---|---|
| E-4 dan D-3 | `amaliyah.tl` (TL) | Akses baca `plan.read`; tidak menggunakan akun PM |
| Alfi (uji ulang M11-09) | `amaliyah.tl` (TL) | Uji kedua endpoint GET secara mandiri |
| E-5 | `pm.uji` (PM) hanya untuk skenario revisi CR | Uji baca menggunakan akun dengan `plan.read` dan hak minimum; konfirmasikan akun uji baca E-5 kepada Alfi. Tidak memberikan token PM untuk sesi baca saja. |

Akun PM untuk pemeriksaan login saat gladi demo merupakan kebutuhan internal E-3, bukan izin membagikan token PM kepada konsumen baca.

JWT hanya diberikan kepada penguji berwenang melalui chat pribadi, berlaku sekitar 60 menit, dan tidak dikirim ke grup, repository atau screenshot. Setiap pemberian JWT wajib dicatat dalam `bukti/minggu11/INDEKS.md` (penerima, waktu WIB, akun; tanpa nilai JWT).

### Ketersediaan layanan

- Azure menjalankan E-3, sedangkan F-1, F-2, dan D-1 berjalan pada server integrasi lokal yang tidak tersedia 24/7.
- Jadwal pengujian E-4, E-5, dan D-3 dikoordinasikan melalui Aditya. PIC server (Ananda) mengaktifkan serta memeriksa layanan pemasok 15–30 menit sebelum sesi; JWT diterbitkan dan diberikan sesuai kesiapan penguji pada jadwal tersebut.
- Pengujian tetap dalam mode `real`, bukan `mock`. Jika pemasok belum tersedia, koordinasikan ulang waktu pengujian dan catat kendala.
- Pada hari demo, layanan pemasok harus aktif sebelum demo dimulai. Login `pm.uji` diperiksa saat gladi. Alfi menyiapkan demo lokal mode `real` sebagai cadangan.
- E-4 dapat menggunakan E-3 lokal tanpa menunggu jadwal server bersama, selama layanan pemasok mode `real` yang diperlukan tersedia di lingkungan lokal mereka.

### Tindak lanjut review dokumen

- Buka PR `docs/bukti-minggu11` ke `dev`, tanpa merge langsung.
- Rapikan judul, underscore, dan baris kosong indeks. Pertahankan petunjuk token utama di `docs/M11-09_petunjuk-token.md`; hapus duplikat pada folder bukti sesuai arahan Alfi.
- Pengujian ulang Alfi menggunakan akun `amaliyah.tl` ketika pemasok aktif. Setelah uji ulang, distribusikan petunjuk kepada E-4, E-5, dan D-3. Catat pemberian JWT dan distribusi aktual di indeks.

## Kesimpulan dan tindak lanjut

Uji mandiri dengan akun `pm.uji` pada sesi awal lulus; akses JWT F-1 terhadap kedua endpoint terbukti. Hasil historis tersebut bukan bukti uji TL. Bukti uji mandiri telah diperiksa dan metode B disetujui, tetapi uji ulang independen Alfi, distribusi petunjuk kepada mitra, serta review akhir PR masih menunggu. Belum merupakan bukti dua sisi M11-02. Jangan mengubah baseline sampai jadwal CT-05/CT-10 disepakati.
