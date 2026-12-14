# M11-09 — Hasil uji mandiri akses token konsumen

Penguji: Ananda Rizky Maulana (233040058). Tanggal: 14 Desember 2026, WIB. Uji baca pada server bersama https://e3.tubes.my.id, akun uji `pm.uji`.

## Konfigurasi teramati

- Tag image E-3: `f8c9081`; acuan kontrak OpenAPI v0.5.3 (PR #12). Metadata E3_VERSION masih 0.5.2; catat kepada Alfi, tidak diubah.
- F1_MODE, F2_MODE, D1_MODE: `real`.
- F1_BASE_URL: `https://desktop-vhkghcr.tail1e440b.ts.net:8443` (privat Tailscale).
- F1_JWT_SECRET: terkonfigurasi; fingerprint SHA-256 E-3 dan file secret lokal sama. Nilai secret dan fingerprint tidak disertakan.
- F-1 lokal: `079afeb`; F-2: `5930c61`; D-1: `64e3f7d`, berdasarkan dashboard launcher terakhir sebelum sesi ini (belum dicatat ulang pada saat permintaan API).
- Usulan cara B: token per sesi lewat pesan pribadi untuk penguji berwenang. Alasan: F-1 privat; tidak perlu membuka port publik atau membagikan secret. Menunggu konfirmasi Alfi.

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

## Kesimpulan dan tindak lanjut

Uji mandiri lulus; akses JWT F-1 terhadap kedua endpoint terbukti. Tiket masih dalam pengerjaan: konfirmasi metode B, kirim petunjuk ke E-4/E-5/D-3, uji ulang Alfi (HTTP 200 pada kedua endpoint), lalu keputusan review dan PR sesuai aturan ketua. Belum merupakan bukti dua sisi M11-02. Jangan mengubah baseline sampai jadwal CT-05/CT-10 disepakati.
