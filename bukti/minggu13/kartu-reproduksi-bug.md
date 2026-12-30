# Kartu Reproduksi Bug — Minggu 13 (E-3)

Disusun oleh: **Rafi Asmaul Rizal (233040073)**  
Reviewer internal: **Alfi Mifta Nurhakim**

Setiap temuan dari `DEMO-03A`, `DEMO-03B`, dan `DEMO-03C` dicatat dengan format 9 poin berikut agar siapa pun dapat mereproduksi bug hanya dari kartunya. Bug baru juga dibuatkan issue GitHub berlabel `minggu-13` oleh Alfi.

---

## BUG-01 — Pemilih proyek & pendaftaran otomatis dari D-1 (`ISS-07`)

1. **ID, judul, titik gagal:** `BUG-01` — Pemilih proyek di header dan pendaftaran proyek baru dari D-1 saat pertama dibuka (`GET /projects/initial-analysis` dan `GET /api/v1/projects/{id}/...`).
2. **Prasyarat:** SHA E-3: *(lengkapi setelah uji)*; layanan D-1 aktif (`D1_MODE=real`); akun `pm.uji` (`PM`); `projectId` proyek baru di D-1 yang belum ada di seed lokal E-3.
3. **Langkah:**
   1. Login ke E-3 sebagai `pm.uji`.
   2. Buka `/projects/initial-analysis` tanpa `?projectId=...` atau buka proyek D-1 yang belum di-seed di E-3.
   3. Periksa header navigasi dan pemuatan data proyek.
4. **Harapan:** Header menyediakan pemilih proyek dari D-1, dan proyek valid dari D-1 otomatis terdaftar di E-3 saat pertama dibuka.
5. **Aktual dan dampak:** *(Sebelum PR #64)* Pemilih proyek tidak tersedia dan proyek baru D-1 belum terdaftar otomatis; berdampak pada PM yang kesulitan berpindah proyek saat demo. *(Lengkapi hasil uji server setelah PR #64.)*
6. **Bukti:** *(Isi nama berkas di `bukti/minggu13/` dan `correlationId` setelah uji)*
7. **Dugaan akar masalah:** **Terkonfirmasi** — endpoint/komponen pemilih proyek D-1 belum tersedia sebelum PR #64.
8. **Perbaikan:** Pemilik: **Aufa Ramadhan** | Issue: `ISS-07` | PR: `#64` (`feat/iss-07-pemilih-proyek`).
9. **Uji ulang:** Tanggal: *(menunggu)* | SHA: *(menunggu)* | Hasil: *(menunggu)* | Bukti: *(menunggu)*.

---

## BUG-02 — Penolakan perencanaan untuk status intake non-`REGISTERED` (`Sisa ISS-01`)

1. **ID, judul, titik gagal:** `BUG-02` — Penolakan approve baseline / simpan perencanaan untuk proyek berstatus selain `REGISTERED` (`POST /api/v1/projects/{id}/baselines/approve`, `POST /api/v1/projects/{id}/initial-analysis`).
2. **Prasyarat:** SHA E-3: *(lengkapi setelah uji)*; `D1_MODE=real`; akun `pm.uji` (`PM`) & `yuril.salsabila` (`COO`); `projectId`: `01924b1e-7f32-7a81-9b12-45e8a1234002` (`UNDER_REVIEW`, `active: false`).
3. **Langkah:**
   1. Ambil `GET /api/v1/projects/01924b1e-7f32-7a81-9b12-45e8a1234002/overview` sebagai kondisi awal.
   2. Kirim `POST /api/v1/projects/01924b1e-7f32-7a81-9b12-45e8a1234002/initial-analysis` (sebagai `pm.uji`) atau `POST .../baselines/approve` (sebagai `yuril.salsabila`).
   3. Periksa kode status HTTP, pesan error, dan `overview` sesudah permintaan.
4. **Harapan:** API mengembalikan `422 PROJECT_NOT_READY_FOR_PLANNING` dan data analisis / status baseline tetap tidak berubah (`DRAFT`).
5. **Aktual dan dampak:** *(Sebelum perbaikan penuh)* Analisis/approve pada proyek non-`REGISTERED` berisiko lolos atau tidak seragam antar-endpoint; berdampak pada integritas data antara D-1, E-3, E-4, dan E-5. *(Lengkapi hasil uji aktual `A2`/`A3` di server.)*
6. **Bukti:** Bukti awal Minggu 12: `bukti/minggu12/UAT-01/UAT-01g_4002.jpg`; bukti Minggu 13: *(isi `A2_...` / `A3_...` dan `correlationId` setelah uji)*.
7. **Dugaan akar masalah:** **Terkonfirmasi** pada `initial-analysis` & `baselines` (PR #63); untuk `baselines/approve` (*kasus A3*), konfirmasi ke Aufa setelah PR perbaikan.
8. **Perbaikan:** Pemilik: **Aufa Ramadhan** | Issue: `ISS-01` | PR: `#63` + `#74` (lanjutan Minggu 13).
9. **Uji ulang:** Tanggal: *(menunggu)* | SHA: *(menunggu)* | Hasil: *(menunggu)* | Bukti: *(menunggu)*.

---

## BUG-03 — Formulir Analisis Awal masih tampil saat proyek tidak ditemukan (`ISS-12`)

1. **ID, judul, titik gagal:** `BUG-03` — `Formulir Analisis Awal` tetap dirender saat `PROJECT_NOT_FOUND` (`GET /projects/initial-analysis?projectId=01924b1e-7f32-7a81-9b12-45e8a1234568`).
2. **Prasyarat:** `D1_MODE=real`; akun `pm.uji` (`PM`); `projectId`: `01924b1e-7f32-7a81-9b12-45e8a1234568` (tidak ada di D-1 maupun E-3).
3. **Langkah:**
   1. Login ke Web UI E-3 sebagai `pm.uji`.
   2. Akses `/projects/initial-analysis?projectId=01924b1e-7f32-7a81-9b12-45e8a1234568`.
   3. Amati kartu data proyek dan area di bawahnya.
4. **Harapan:** Halaman menampilkan status proyek tidak ditemukan tanpa merender `Formulir Analisis Awal`.
5. **Aktual dan dampak:** Label `Proyek Tidak Ditemukan` dan `SUMBER DATA: FALLBACK E-3 (PROJECT_NOT_FOUND)` muncul, tetapi `<form id="analysisForm">` tetap tampil sehingga pengguna bisa mencoba mengisi form untuk proyek yang tidak ada.
6. **Bukti:** `bukti/minggu12/UAT-01/UAT-01f_404.png` *(tambahkan bukti Minggu 13 jika diuji ulang)*.
7. **Dugaan akar masalah:** **Terkonfirmasi** — view `resources/views/projects/initial-analysis.blade.php` belum menyembunyikan section `INITIAL ANALYSIS FORM CARD` ketika `code === 'PROJECT_NOT_FOUND'`.
8. **Perbaikan:** Pemilik: **Aufa Ramadhan** | Issue: `ISS-12` (`#68`) | PR: `#75` (masuk `dev` `76695c4`).
9. **Uji ulang:** Tanggal: **29 Desember 2026** | SHA: `76695c4` (lokal, versi `0.5.5`) | Hasil: **Lulus** (formulir analisis awal tidak tampil saat proyek tidak ada) | Bukti: `BUG-03/BUG-03a_proyek-tidak-ada-tanpa-formulir.png`.

---

## BUG-04 — *(Lengkapi judul bug)*

1. **ID, judul, titik gagal:** `BUG-04` — *(gejala singkat, method dan path)*
2. **Prasyarat:** *(SHA E-3 & layanan lain, akun, `projectId`, kondisi data awal)*
3. **Langkah:** *(1, 2, 3...)*
4. **Harapan:** *(respons atau tampilan sesuai OpenAPI / KB)*
5. **Aktual dan dampak:** *(respons aktual, perubahan data, dampak ke E-4/E-5/pengguna)*
6. **Bukti:** *(nama berkas di `bukti/minggu13/` dan `correlationId`)*
7. **Dugaan akar masalah:** *(dugaan / terkonfirmasi)*
8. **Perbaikan:** Pemilik: *(nama)* | Issue: *(nomor issue)* | PR: *(nomor PR)*
9. **Uji ulang:** Tanggal: *(menunggu)* | SHA: *(menunggu)* | Hasil: *(menunggu)* | Bukti: *(menunggu)*

---

## BUG-05 — *(Lengkapi judul bug)*

1. **ID, judul, titik gagal:** `BUG-05` — *(gejala singkat, method dan path)*
2. **Prasyarat:** *(SHA E-3 & layanan lain, akun, `projectId`, kondisi data awal)*
3. **Langkah:** *(1, 2, 3...)*
4. **Harapan:** *(respons atau tampilan sesuai OpenAPI / KB)*
5. **Aktual dan dampak:** *(respons aktual, perubahan data, dampak ke E-4/E-5/pengguna)*
6. **Bukti:** *(nama berkas di `bukti/minggu13/` dan `correlationId`)*
7. **Dugaan akar masalah:** *(dugaan / terkonfirmasi)*
8. **Perbaikan:** Pemilik: *(nama)* | Issue: *(nomor issue)* | PR: *(nomor PR)*
9. **Uji ulang:** Tanggal: *(menunggu)* | SHA: *(menunggu)* | Hasil: *(menunggu)* | Bukti: *(menunggu)*

---

## BUG-06 — *(Lengkapi judul bug)*

1. **ID, judul, titik gagal:** `BUG-06` — *(gejala singkat, method dan path)*
2. **Prasyarat:** *(SHA E-3 & layanan lain, akun, `projectId`, kondisi data awal)*
3. **Langkah:** *(1, 2, 3...)*
4. **Harapan:** *(respons atau tampilan sesuai OpenAPI / KB)*
5. **Aktual dan dampak:** *(respons aktual, perubahan data, dampak ke E-4/E-5/pengguna)*
6. **Bukti:** *(nama berkas di `bukti/minggu13/` dan `correlationId`)*
7. **Dugaan akar masalah:** *(dugaan / terkonfirmasi)*
8. **Perbaikan:** Pemilik: *(nama)* | Issue: *(nomor issue)* | PR: *(nomor PR)*
9. **Uji ulang:** Tanggal: *(menunggu)* | SHA: *(menunggu)* | Hasil: *(menunggu)* | Bukti: *(menunggu)*
