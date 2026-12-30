# Kartu Reproduksi Bug — Minggu 13 (E-3)

Disusun oleh: **Rafi Asmaul Rizal (233040073)**  
Reviewer internal: **Alfi Mifta Nurhakim**

Setiap temuan dari `DEMO-03A`, `DEMO-03B`, dan `DEMO-03C` dicatat dengan format 9 poin berikut agar siapa pun dapat mereproduksi bug hanya dari kartunya. Bug baru juga dibuatkan issue GitHub berlabel `minggu-13` oleh Alfi.

---

## BUG-01 — Pemilih proyek & pendaftaran otomatis dari D-1 (`ISS-07`)

1. **ID, judul, titik gagal:** `BUG-01` — Pemilih proyek di header dan pendaftaran proyek baru dari D-1 saat pertama dibuka (`GET /projects/initial-analysis` dan `GET /api/v1/projects/{id}/...`).
2. **Prasyarat:** SHA E-3 `9d1de8e` (0.5.4); `D1_MODE=real`; akun `pm.uji` (`PM`); proyek baru berstatus `REGISTERED` di D-1 dan belum ada di database E-3.
3. **Langkah:**
   1. Login ke E-3 sebagai `pm.uji`.
   2. Buka `/projects/initial-analysis` tanpa `?projectId=...` atau buka proyek D-1 yang belum di-seed di E-3.
   3. Periksa header navigasi dan pemuatan data proyek.
4. **Harapan:** Header menyediakan pemilih proyek dari D-1, dan proyek valid dari D-1 otomatis terdaftar di E-3 saat pertama dibuka.
5. **Aktual dan dampak:** *(Sebelum PR #64)* E-3 menampilkan `PROJECT_NOT_FOUND`, padahal D-1 mengembalikan `200` untuk `projectId` yang sama. Baseline, kickoff, dan readiness tidak bisa dibuat, sehingga E-4 dan E-5 tidak punya data.
6. **Bukti:** Sebelum perbaikan dipastikan dari kode, tidak ada tangkapan layar. Sesudah perbaikan: `ISS-07/ISS-07b_pemilih-proyek-d1-lokal.png`, `DEMO-03B/lokal/`, `DEMO-03B/server/`.
7. **Dugaan akar masalah:** **Terkonfirmasi** — endpoint/komponen pemilih proyek D-1 belum tersedia sebelum PR #64.
8. **Perbaikan:** Pemilik: **Aufa Ramadhan** | Issue: `ISS-07` | PR: `#64` (`feat/iss-07-pemilih-proyek`).
9. **Uji ulang:** Tanggal: **29 Desember 2026** (lokal) dan **30 Desember 2026** (server) | SHA: `f862382` dan `76695c4` (lokal), `76695c4` (server) | Hasil: **Lulus**. Di server, `202604` terdaftar otomatis dan selesai sampai `readyForExecution: true` | Bukti: `DEMO-03B/lokal/01` s.d. `10`, `DEMO-03B/server/01` s.d. `11`; `X-Correlation-Id` `01a2c535-1712-711e-af0f-5b95c83bad84`.

---

## BUG-02 — Approve dan revisi baseline tidak memeriksa status intake D-1 (`Sisa ISS-01`)

1. **ID, judul, titik gagal:** `BUG-02` — Approve dan revisi baseline tidak memeriksa status intake D-1 (`POST /api/v1/projects/{projectId}/baselines/approve`, `POST /api/v1/projects/{projectId}/baselines/revisions`).
2. **Prasyarat:** SHA E-3 `9d1de8e` (0.5.4) di lokal, D-1 `40c2e88`; akun `pm.uji` (`PM`) dan `yuril.salsabila` (`COO`); `projectId` `01924b1e-7f32-7a81-9b12-45e8a1234002` (`UNDER_REVIEW`, `active: false`) yang sudah punya baseline `APPROVED` v2 di E-3.
3. **Langkah:**
   1. Pastikan `...4002` di D-1 berstatus `UNDER_REVIEW` dan `active: false`.
   2. Login sebagai `pm.uji`, kirim `POST /api/v1/projects/...4002/baselines/revisions`.
   3. Login sebagai `yuril.salsabila`, kirim `POST /api/v1/projects/...4002/baselines/approve`.
4. **Harapan:** Revisi dan approve ditolak `422 PROJECT_NOT_READY_FOR_PLANNING`, sama dengan simpan analisis dan baseline (KB-04).
5. **Aktual dan dampak:** *(Sebelum PR #74)* Revisi oleh PM diterima (`201`, draf v3), lalu approve oleh COO diterima (`200`, `APPROVED`). Data perencanaan bisa disahkan untuk proyek yang belum sah.
6. **Bukti:** `BUG-02/BUG-02a` s.d. `BUG-02d`.
7. **Dugaan akar masalah:** **Terkonfirmasi** — pengecekan status hanya dipasang pada simpan analisis dan baseline, belum pada approve dan revisi.
8. **Perbaikan:** Pemilik: **Aufa Ramadhan** | Issue: `#73` (sisa ISS-01) | PR: `#74` (`4ed39b7`).
9. **Uji ulang:** Tanggal: **29 Desember 2026** | SHA: `76695c4` (lokal) | Hasil: **Lulus**. Approve dan revisi ditolak `422`, v4 tetap `DRAFT`, tidak ada v5 | Bukti: `BUG-02/BUG-02f_approve-ditolak-422.png`, `BUG-02/BUG-02g_revisi-ditolak-422.png`.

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
6. **Bukti:** `bukti/minggu12/UAT-01/UAT-01f_404.png`.
7. **Dugaan akar masalah:** **Terkonfirmasi** — view `resources/views/projects/initial-analysis.blade.php` belum menyembunyikan section `INITIAL ANALYSIS FORM CARD` ketika `code === 'PROJECT_NOT_FOUND'`.
8. **Perbaikan:** Pemilik: **Aufa Ramadhan** | Issue: `ISS-12` (`#68`) | PR: `#75` (masuk `dev` `76695c4`).
9. **Uji ulang:** Tanggal: **29 Desember 2026** | SHA: `76695c4` (lokal, versi `0.5.5`) | Hasil: **Lulus** (formulir analisis awal tidak tampil saat proyek tidak ada) | Bukti: `BUG-03/BUG-03a_proyek-tidak-ada-tanpa-formulir.png`.

---

## BUG-04 — Tanda "Proyek Saya" tidak muncul di pemilih proyek

1. **ID, judul, titik gagal:** `BUG-04` — Tanda "Proyek Saya" tidak muncul di pemilih proyek (header E-3).
2. **Prasyarat:** E-3 `76695c4` (0.5.5) di lokal, D-1 `40c2e88`, F-1 `1ef3383`; akun `pm.uji` (`PM`); proyek `...4567` dengan PM Uji sebagai PM di D-1.
3. **Langkah:**
   1. Login ke E-3 sebagai `pm.uji`.
   2. Klik nama proyek di header.
   3. Lihat proyek `...4567` di daftar.
4. **Harapan:** Proyek `...4567` diberi tanda "Proyek Saya".
5. **Aktual dan dampak:** Tanda tidak muncul. PM harus mengenali proyeknya sendiri, tetapi pemilihan proyek tetap berfungsi.
6. **Bukti:** `ISS-07/ISS-07b_pemilih-proyek-d1-lokal.png`.
7. **Dugaan akar masalah:** **Terkonfirmasi** — E-3 mencocokkan `employeeId` akun dengan `pmEmployeeId` dari D-1, sedangkan JWT F-1 tidak memuat `employeeId`.
8. **Perbaikan:** Pemilik: **Aufa Ramadhan** | Issue: dikerjakan bersama ISS-04 (`#41`), Minggu 14 | PR: belum ada.
9. **Uji ulang:** Belum diperbaiki, dijadwalkan Minggu 14.

---

## BUG-05 — E-4 ditolak 401 saat membaca kesiapan proyek dari E-3

1. **ID, judul, titik gagal:** `BUG-05` — E-4 ditolak `401` oleh E-3 (`GET /api/v1/projects/{projectId}/execution-readiness`).
2. **Prasyarat:** E-3 `76695c4` (0.5.5) memakai F-1 SnapDeploy sejak 30 Desember 2026, 11.21 WIB; E-4 di `https://e4.anaheim.my.id` (`3016772`); akun `pm.uji`; proyek `...4567`.
3. **Langkah:**
   1. Login ke E-4 sebagai `pm.uji`.
   2. Buka dasbor proyek `202601` (`...4567`).
   3. Lihat respons `execution-readiness`.
4. **Harapan:** `200`, `readyForExecution: true`, `baselineId` `01a27f1a-2f55-70d4-a4a9-a0410cc7f631`.
5. **Aktual dan dampak:** `401`, E-4 menampilkan `E3_UNVERIFIED` (14.23, 15.22, dan 15.39 WIB), sehingga kesiapan proyek tidak bisa dipastikan. Modul `...4567` di E-4 juga merujuk `baselineId` lama `01a27a44-5c6f-7230-8f78-b93b58b44e70`.
6. **Bukti:** `DEMO-03A/DEMO-03A4_e4-ditolak-401-4567.png`.
7. **Dugaan akar masalah:** **Terkonfirmasi oleh E-4** — E-4 memakai F-1 dan JWT secret yang berbeda dari E-3.
8. **Perbaikan:** Pemilik: **E-4** | E-4 mengarahkan F-1 ke SnapDeploy, menyamakan secret, dan mengambil ulang 4 modul dari baseline E-3 | Tidak ada perubahan kode di E-3.
9. **Uji ulang:** Tanggal: **30 Desember 2026, 19.50 WIB** | SHA: E-3 `76695c4`, E-4 `3016772` ditambah hotfix server | Hasil: **Lulus**. Token E-4 diterima E-3 (`200`), `baselineId` `...4567` dan `202604` sama | Bukti: `DEMO-03A/DEMO-03A5`, `DEMO-03A/DEMO-03A6`, `DEMO-03B/server/14`.

---

## BUG-06 — targetProgress kosong untuk proyek baru

1. **ID, judul, titik gagal:** `BUG-06` — `targetProgress` kosong untuk proyek yang direncanakan lewat aplikasi (`GET /api/v1/projects/{projectId}/planning-references`).
2. **Prasyarat:** E-3 `76695c4` (0.5.5) di server; akun `pm.uji`; proyek `01a2c114-6e16-75b5-aa9f-91065d29de55` (`202604`), baseline v1 `APPROVED`, kickoff selesai.
3. **Langkah:**
   1. Rencanakan proyek baru lewat aplikasi sampai kickoff selesai.
   2. Panggil `planning-references` untuk proyek itu.
   3. Bandingkan dengan `...4567`.
4. **Harapan:** `targetProgress` berisi titik target, seperti `...4567` (15 sampai 100).
5. **Aktual dan dampak:** `targetProgress` berisi larik kosong. Di E-5, target `202604` tampil "belum tersedia", sehingga keterlambatan proyek baru tidak bisa dinilai.
6. **Bukti:** `DEMO-03B/server/10_planning-references.json`, pembanding `DEMO-03A/DEMO-03A3`, tampilan E-5 `DEMO-03A/DEMO-03A9`.
7. **Dugaan akar masalah:** **Terkonfirmasi dari kode** — kolom `target_progress` hanya diisi `DatabaseSeeder`; belum ada form atau API yang mengisinya.
8. **Perbaikan:** Pemilik: **Aufa Ramadhan** | Issue: belum dibuat | Minggu 14, cara pengisian target disepakati dengan E-5.
9. **Uji ulang:** Belum diperbaiki, dijadwalkan Minggu 14.
