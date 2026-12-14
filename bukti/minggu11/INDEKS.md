# Indeks Bukti Pengujian Minggu 11 — E-3

Dokumen ini merupakan indeks bersama bukti pengujian E-3 pada Minggu 11.

## Bukti M11-09 — Akses token konsumen

Entri berikut merupakan hasil pengujian mandiri Ananda Rizky Maulana pada 14 Desember 2026. SHA E-3 merupakan tag image yang teramati sebelum pengujian. SHA F-1 berdasarkan dashboard launcher sebelumnya; SHA konsumen belum tersedia. JSON merupakan transkripsi respons awal, sedangkan screenshot merupakan bukti aktual pemeriksaan konfigurasi dan uji ulang mandiri. Jam tepat masing-masing GET 200 tidak tercatat.

| ID | Berkas (relatif terhadap bukti/minggu11) | Kasus | SHA E-3 | SHA pemasok/mitra | Waktu WIB |
|---|---|---|---|---|---|
| M11-09-P | kontrak/M11-09_planning-references-200.json | Uji mandiri awal GET 200 | f8c9081 | F-1 079afeb (dashboard sebelumnya) | 14 Des 2026, sebelum 22:02:59 |
| M11-09-E | kontrak/M11-09_execution-readiness-200.json | Uji mandiri awal GET 200 | f8c9081 | F-1 079afeb (dashboard sebelumnya) | 14 Des 2026, sebelum 22:02:59 |
| M11-09-N | kontrak/M11-09_planning-references-401.json | Uji mandiri awal tanpa JWT 401 | f8c9081 | Tidak ada mitra | 14 Des 2026 22:02:59 |
| M11-09-L | kontrak/M11-09a_login-dan-expired-token.png | Login F-1 dan exp JWT | f8c9081 | F-1 079afeb (dashboard sebelumnya) | 14 Des 2026 22:06:59 |
| M11-09-U | kontrak/M11-09_uji-server-200.png | Uji ulang mandiri kedua GET 200 | f8c9081 | F-1 079afeb (dashboard sebelumnya); belum ada uji mitra | 14 Des 2026, sesi 22:06:59–22:09:37 |
| M11-09-N2 | kontrak/M11-09b_uji-tanpa-token-401.png | Uji ulang tanpa JWT 401 | f8c9081 | Tidak ada mitra | 14 Des 2026 22:09:37 |
| M11-09-C | kontrak/M11-09c_verifikasi-konfigurasi-server.png | Pemeriksaan konfigurasi runtime | f8c9081 | Tidak ada uji mitra | 14 Des 2026, sebelum uji awal |
| M11-09-R | kontrak/M11-09_hasil-uji-mandiri.md | Ringkasan hasil dan konfigurasi | f8c9081 | Belum ada uji mitra | 14 Des 2026 |

Petunjuk token utama: `docs/M11-09_petunjuk-token.md` pada branch `docs/m11-09-akses-token` dan selanjutnya `dev` setelah PR digabung. Duplikat di `bukti/minggu11/kontrak/` dihapus sesuai review ketua; tidak ada bukti pengujian aktual yang dihapus.

## Review ketua dan status M11-09

Alfi telah memeriksa commit `8650041` dan menyetujui metode B pada 14 Desember 2026. Bukti mandiri HTTP 200/401, masa berlaku JWT sekitar 60 menit dan konfigurasi real sesuai review. Uji ulang independen menggunakan `amaliyah.tl` serta distribusi petunjuk kepada mitra masih menunggu. Jadwal bersama melalui Aditya; pemasok tidak tersedia 24/7 dan diaktifkan 15–30 menit sebelum pengujian. Pengujian tetap mode real.

## Log pemberian token sesi M11-09

Isi satu baris setiap kali token benar-benar diberikan, termasuk penggantian token kedaluwarsa. Hanya catat metadata, bukan nilai JWT, password, atau secret. Gunakan `amaliyah.tl` untuk uji baca E-4/D-3 dan uji ulang Alfi; `pm.uji` hanya untuk uji revisi CR E-5 ketika dibagikan ke mitra. Akun uji baca E-5 perlu dikonfirmasi dengan Alfi.

| ID | Penerima (nama/PIC dan kelompok) | Waktu pemberian (WIB) | Akun | Kedaluwarsa (WIB, jika diketahui) | Keperluan |
|---|---|---|---|---|---|

Belum ada pemberian token sesi eksternal yang tercatat dalam bukti yang tersedia saat revisi ini. Tambahkan baris aktual setelah pengiriman melalui chat pribadi.

## Log distribusi petunjuk token

| Kelompok/PIC | Waktu pengiriman (WIB) | Referensi petunjuk/bukti koordinasi | Status |
|---|---|---|---|
| E-4 | Belum | — | Menunggu uji ulang Alfi |
| E-5 | Belum | — | Menunggu uji ulang Alfi |
| D-3 | Belum | — | Menunggu uji ulang Alfi |

## Bukti pengujian lainnya

Bukti CT-01 sampai CT-03 telah tersedia pada folder `kontrak/`. Pencatatan metadata pengujian pada indeks bersama menunggu pelengkapan PIC terkait. Tambahkan bukti uji ulang independen Alfi dan bukti mitra setelah tersedia.
