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

### Uji kontrak sisi E-3

Penguji: Alfi. Uji di lokal; belum ada bukti dari sisi E-4.

| ID | Berkas (relatif terhadap bukti/minggu11) | Kasus | SHA E-3 | SHA pemasok/mitra | Waktu WIB |
|---|---|---|---|---|---|
| CT-01 | kontrak/CT-01_respons.json | execution-readiness 200 | f8c9081 | F-1 4b7c6eb lokal | 14 Des 2026 21:48 |
| CT-02a, CT-02b | kontrak/CT-02a_respons.json, CT-02b_respons.json | Proyek tidak ada 404; format projectId salah 400 | f8c9081 | F-1 4b7c6eb lokal | 14 Des 2026 21:48 |
| CT-03a s.d. CT-03c | kontrak/CT-03a_respons.json s.d. CT-03c_respons.json | Tanpa token 401; token tidak valid 401; EMPLOYEE 403 | f8c9081 | F-1 4b7c6eb lokal | 14 Des 2026 21:48 |
| CT-06 | kontrak/CT-06_planning-references-404.png | planning-references untuk proyek yang tidak ada: PROJECT_NOT_FOUND (sesi web PM) | 4bbcf2f (kode sama dengan 015dd8e) | F-1 4b7c6eb lokal | 16 Des 2026 05:19 |
| API-05 | kontrak/API-05_uji-ulang-D1-minggu-11-demo.txt | Uji ulang D-1; satu kasus gagal: JWT tanpa exp diterima D-1 | 015dd8e | D-1 2b2a0b6; F-1 4b7c6eb lokal | 16 Des 2026 04:07 |

### Pemeriksaan server setelah PR #36

Pemeriksa: Ananda. Server bersama https://e3.tubes.my.id, SHA E-3 12a23c0 (kode aplikasi sama dengan 5a5b424), versi 0.5.3.

| ID | Berkas (relatif terhadap bukti/minggu11) | Hasil | Waktu WIB |
|---|---|---|---|
| DEP-02 | kontrak/DEP-02_log-reset-database-pr36.jpg | Deploy PR #36 menjalankan migrate:fresh --seed pukul 20:45:45 dan selesai 20:46:02; cadangan sebelum reset tersedia dan utuh | 16 Des 2026 22:19 |
| M11-09-V | kontrak/M11-09_verifikasi-data-4567.jpg | Proyek 4567: empat nama baselineItems baru, baselineVersion 1, readyForExecution true | 16 Des 2026 22:20 |
| M11-09-S1 | kontrak/M11-09_uji-ulang-server-pm-200.jpg | pm.uji: planning-references dan execution-readiness 200 | 16 Des 2026 22:21:01 |
| M11-09-S2 | kontrak/M11-09_uji-ulang-server-tl-200.jpg | amaliyah.tl: planning-references dan execution-readiness 200 | 16 Des 2026 22:21:46 |

### Bukti awal dari aplikasi E-4

Penguji: Tubagus Muhammad Wildan (E-4), 16 Desember 2026 pukul 20:52 WIB, E-4 46628ee. Instans E-3 yang dibaca E-4 belum dipastikan, jadi bukti ini belum menggantikan uji bersama CT-01 s.d. CT-03.

| ID | Berkas (relatif terhadap bukti/minggu11) | Kasus | Catatan |
|---|---|---|---|
| E4-01 | kontrak/E4-01_dashboard-siap-eksekusi.pdf | Dashboard E-4 menampilkan siap eksekusi dan baseline versi 1 | baselineId berbeda dengan server E-3 pada 14 Des 2026 dan setelah reset 16 Des 2026 |
| E4-02 | kontrak/E4-02_proyek-read-only.pdf | Proyek non-REGISTERED tidak dapat dipilih | Bukan uji proyek tidak ada (CT-02) |
| E4-03 | kontrak/E4-03_ringkasan-uji-e4.md | Ringkasan E-4 dan respons 401 | 401 berasal dari API E-4, bukan E-3 |

### Jalur demo

| ID | Berkas (relatif terhadap bukti/minggu11) | Kasus | SHA E-3 | SHA pemasok/mitra | Waktu WIB |
|---|---|---|---|---|---|
| DEMO-01a s.d. 01j | demo/DEMO-01*.png | Analisis awal, baseline v1, revisi, persetujuan v2 (Alfi) | 015dd8e | D-1 2b2a0b6; F-1 4b7c6eb lokal | 16 Des 2026 04:45-04:49 |
| DEMO-02b s.d. 02d | demo/adit/DEMO-02b* s.d. DEMO-02d* | Tanggal rencana dan project plan (Aditya) | Sebelum PR #21 digabung | Tidak dicatat | 15 Des 2026 sekitar 00:07-00:13 |
| DEMO-02a, DEMO-02e | demo/adit/DEMO-02a_tenggat-h1.png, DEMO-02e_project-plan.pdf | Halaman cetak dan PDF setelah perbaikan M11-05 (Aditya) | Sebelum PR #37 digabung | Tidak dicatat | 16 Des 2026, PDF dicetak 11:46 |
| DEMO-03b, DEMO-03d, DEMO-03e | demo/adit/DEMO-03b*, DEMO-03d*, DEMO-03e* | Kompleksitas, resource matrix, RACI (Aditya) | Tidak dicatat | Tidak dicatat | Tidak dicatat |
| DEMO-03a, DEMO-03c | demo/adit/DEMO-03a_tl-simpan-estimasi.png, DEMO-03c_pm-ditolak-403-api.png | TL menyimpan estimasi; PM ditolak 403 FORBIDDEN estimate.write (Aditya) | Tidak dicatat | Tidak dicatat | 16 Des 2026, sebelum 12:57 |
| DEMO-04a s.d. 04e | demo/DEMO-04*.png | Agenda, MoM, kickoff selesai, proyek 4569 (Alfi) | 015dd8e | F-1 4b7c6eb lokal | 16 Des 2026 04:34-04:36 |
| DEMO-05a s.d. 05d | demo/DEMO-05*.png | Hak akses EMPLOYEE dan data proyek D-1 (Alfi) | 015dd8e | D-1 2b2a0b6; F-1 4b7c6eb lokal | 16 Des 2026 mulai 04:38 |

### Uji ulang tiket

| ID | Berkas (relatif terhadap bukti/minggu11) | Kasus | SHA E-3 | SHA pemasok/mitra | Waktu WIB |
|---|---|---|---|---|---|
| M11-03 | uji-ulang/M11-03_uji-ulang-1 s.d. 4 | projectId terbawa di menu: lulus | 015dd8e | D-1 2b2a0b6 | 16 Des 2026, simpan 04:20 |
| M11-04 | demo/M11-04_uji-ulang-1 s.d. 4b | Kompleksitas dari estimasi jam: lulus | f8c9081 | Tidak ada mitra | 14 Des 2026, simpan 21:58 |
| M11-05 | uji-ulang/M11-05_sebelum-perbaikan.png | Cetak project plan: perlu revisi | 015dd8e | Tidak dicatat | 16 Des 2026 04:27 |
| M11-05 | uji-ulang/M11-05_uji-ulang-1.png | Cetak project plan setelah PR #37: kode dan klien D-1, versi v2.0, nama PM: lulus | 5a5b424 | D-1 2b2a0b6; F-1 4b7c6eb lokal | 16 Des 2026 21:41 |
| M11-06 | demo/M11-06_sebelum-perbaikan.png; uji-ulang/M11-06_uji-ulang-1 s.d. 4 | Baris baru kosong dan baris tanpa modul ditolak: lulus | 015dd8e | Tidak ada mitra | 16 Des 2026 04:23 |
| M11-07 | demo/rafi/M11-07_*.png | Tampilan 375 px dan 412 px setelah perbaikan (Rafi) | Sebelum PR #34 digabung | Tidak dicatat | 16 Des 2026, sebelum 07:05 |
| M11-07 | uji-ulang/M11-07_uji-ulang-1.png | Agenda Kickoff 375 px, EMPLOYEE, setelah PR #34: topik utuh, tanpa tombol Hapus dan Tambah: lulus | 5a5b424 | F-1 4b7c6eb lokal | 16 Des 2026 21:43 |
| M11-09 | kontrak/M11-09_uji-ulang-alfi-200.png | Uji ulang Alfi di server, akun TL: planning-references dan execution-readiness 200 | Tidak dicatat | Tidak dicatat | 14 Des 2026 23:06 |
| Temuan | uji-ulang/TEMUAN_analisis-awal-4568-status-diterima-PM.png | Status muncul untuk proyek yang tidak ada | 015dd8e | D-1 2b2a0b6 | 16 Des 2026 |
| Temuan, uji ulang | uji-ulang/DEMO-05_uji-ulang-1.png | Proyek yang tidak ada menampilkan status "-" setelah PR #36: lulus | 5a5b424 | D-1 2b2a0b6; F-1 4b7c6eb lokal | 16 Des 2026 21:42 |
| DEMO-01, uji ulang | uji-ulang/DEMO-01_uji-ulang-1.png | Penyetuju baseline tampil sebagai nama, bukan UUID, setelah PR #36: lulus | 5a5b424 | F-1 4b7c6eb lokal | 16 Des 2026 21:42 |
| Uji otomatis | uji-ulang/php-artisan-test-103-passed-015dd8e.png | 103 lulus, 1.168 pemeriksaan | 015dd8e | Tidak ada mitra | 15 Des 2026 23:24 |
| Uji otomatis, final | uji-ulang/php-artisan-test-112-passed-5a5b424.png | 112 lulus, 1.213 pemeriksaan | 5a5b424 | Tidak ada mitra | 16 Des 2026 21:45 |

Hasil uji ulang independen Alfi telah dicatat berdasarkan konfirmasi dan review Pull Request. Bukti pengujian bersama mitra serta metadata distribusi petunjuk dan pemberian token berikutnya ditambahkan setelah kegiatan tersebut dilaksanakan.
