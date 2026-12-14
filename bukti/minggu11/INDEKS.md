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

Alfi telah memeriksa commit `8650041` dan menyetujui metode B pada 14 Desember 2026. Bukti mandiri HTTP 200/401, masa berlaku JWT sekitar 60 menit, dan konfigurasi mode real telah dinyatakan sesuai berdasarkan hasil review.

Uji ulang independen oleh Alfi menggunakan token akun `amaliyah.tl` pada 14 Desember 2026 telah dinyatakan lulus. Kedua endpoint menghasilkan HTTP 200 dengan baseline version 1 yang konsisten. Hasil pengujian ulang telah dicatat oleh Alfi pada review Pull Request.

### Hasil uji ulang independen

| Parameter | Hasil |
|---|---|
| Penguji | Alfi Mifta Nurhakim |
| Tanggal pengujian | 14 Desember 2026 |
| Akun uji | `amaliyah.tl` (TL) |
| Planning-references | HTTP 200 |
| Execution-readiness | HTTP 200 |
| Konsistensi baseline | Versi 1 |
| Hasil pengujian | LULUS |
| Sumber konfirmasi | Review Pull Request oleh ketua E-3 |

Jadwal pengujian bersama dikoordinasikan melalui Aditya. Layanan pemasok F-1, F-2, dan D-1 tidak tersedia 24/7 dan diaktifkan 15–30 menit sebelum pengujian. Pengujian tetap menggunakan mode real.

Status M11-09: pengujian mandiri dan uji ulang independen telah lulus. Menunggu finalisasi dan merge Pull Request serta distribusi petunjuk kepada E-4, E-5, dan D-3.

## Log pemberian token sesi M11-09

Isi satu baris setiap kali token benar-benar diberikan, termasuk penggantian token kedaluwarsa. Hanya catat metadata, bukan nilai JWT, password, atau secret.

Gunakan `amaliyah.tl` untuk uji baca E-4/D-3 dan uji ulang Alfi. Akun `pm.uji` hanya digunakan untuk uji revisi CR E-5 ketika dibagikan kepada mitra. Akun uji baca E-5 perlu dikonfirmasi dengan Alfi.

| ID | Penerima (nama/PIC dan kelompok) | Waktu pemberian (WIB) | Akun | Kedaluwarsa (WIB, jika diketahui) | Keperluan |
|---|---|---|---|---|---|
| M11-09-T01 | Alfi Mifta Nurhakim (E-3) | 14 Des 2026, ±23:05 WIB | `amaliyah.tl` | 15 Des 2026, 00:05:32 WIB | Uji ulang independen M11-09 |

Pemberian token sesi pertama kepada Alfi telah dilakukan melalui chat pribadi pada 14 Desember 2026 sekitar pukul 23:05 WIB. Uji ulang independen menggunakan token tersebut dinyatakan lulus oleh Alfi.

Pemberian token berikutnya kepada mitra dicatat setelah token benar-benar diberikan. Nilai JWT tidak dicantumkan dalam indeks maupun bukti pengujian.

## Log distribusi petunjuk token

| Kelompok/PIC | Waktu pengiriman (WIB) | Referensi petunjuk/bukti koordinasi | Status |
|---|---|---|---|
| E-4 | Belum | — | Menunggu merge PR dan distribusi |
| E-5 | Belum | — | Menunggu merge PR dan distribusi |
| D-3 | Belum | — | Menunggu merge PR dan distribusi |

Distribusi petunjuk dilakukan setelah finalisasi dokumentasi dan merge Pull Request. Pemberian token kepada mitra dilakukan melalui chat pribadi sesuai jadwal pengujian yang dikoordinasikan melalui Aditya.

## Bukti pengujian lainnya

Bukti CT-01 sampai CT-03 telah tersedia pada folder `kontrak/`. Pencatatan metadata pengujian pada indeks bersama menunggu pelengkapan PIC terkait.

Hasil uji ulang independen Alfi telah dicatat berdasarkan konfirmasi dan review Pull Request. Bukti pengujian bersama mitra serta metadata distribusi petunjuk dan pemberian token berikutnya ditambahkan setelah kegiatan tersebut dilaksanakan.
