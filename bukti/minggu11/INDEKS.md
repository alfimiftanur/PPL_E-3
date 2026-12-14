# \# Indeks Bukti Pengujian Minggu 11 — E-3

Dokumen ini merupakan indeks bersama bukti pengujian E-3 pada Minggu 11.



Bukti M11-09 — Akses Token Konsumen



Entri berikut merupakan hasil pengujian mandiri oleh Ananda Rizky Maulana pada 14 Desember 2026. SHA E-3 mengacu pada tag image deployment yang teramati sebelum pengujian. SHA F-1 berdasarkan dashboard launcher sebelumnya, sedangkan SHA konsumen belum tersedia.



Berkas JSON merupakan transkripsi respons pengujian awal, sedangkan screenshot merupakan bukti aktual pemeriksaan konfigurasi dan pengujian ulang mandiri. Waktu tepat masing-masing GET 200 tidak tercatat.

|ID|Berkas (relatif terhadap bukti/minggu11)|Kasus|SHA E-3|SHA pemasok/mitra|Waktu WIB|
|-|-|-|-|-|-|
|M11-09-P|kontrak/M11-09\_planning-references-200.json|Uji mandiri awal GET 200|f8c9081|F-1 079afeb (dashboard sebelumnya)|14 Des 2026, sebelum 22:02:59|
|M11-09-E|kontrak/M11-09\_execution-readiness-200.json|Uji mandiri awal GET 200|f8c9081|F-1 079afeb (dashboard sebelumnya)|14 Des 2026, sebelum 22:02:59|
|M11-09-N|kontrak/M11-09\_planning-references-401.json|Uji mandiri awal tanpa JWT 401|f8c9081|Tidak ada mitra|14 Des 2026 22:02:59|
|M11-09-L|kontrak/M11-09a\_login-dan-expired-token.png|Login F-1 dan exp JWT|f8c9081|F-1 079afeb (dashboard sebelumnya)|14 Des 2026 22:06:59|
|M11-09-U|kontrak/M11-09\_uji-server-200.png|Uji ulang mandiri kedua GET 200|f8c9081|F-1 079afeb (dashboard sebelumnya); belum ada uji mitra|14 Des 2026, sesi 22:06:59–22:09:37|
|M11-09-N2|kontrak/M11-09b\_uji-tanpa-token-401.png|Uji ulang tanpa JWT 401|f8c9081|Tidak ada mitra|14 Des 2026 22:09:37|
|M11-09-C|kontrak/M11-09c\_verifikasi-konfigurasi-server.png|Pemeriksaan konfigurasi runtime|f8c9081|Tidak ada uji mitra|14 Des 2026, sebelum uji awal|
|M11-09-R|kontrak/M11-09\_hasil-uji-mandiri.md|Ringkasan hasil dan konfigurasi|f8c9081|Belum ada uji mitra|14 Des 2026|
|M11-09-G|kontrak/M11-09\_petunjuk-token.md|Petunjuk token, menunggu review|f8c9081|Belum ada uji mitra|14 Des 2026|

Tambahkan bukti distribusi dan uji ulang independen Alfi setelah tersedia.



\## Bukti pengujian lainnya



Bukti CT-01 sampai CT-03 telah tersedia pada folder

kontrak. Pencatatan metadata pengujian pada indeks

bersama menunggu pelengkapan oleh PIC terkait.
