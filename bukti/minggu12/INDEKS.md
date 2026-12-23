# Indeks Bukti Pengujian Minggu 12 — E-3

Dokumen ini merupakan indeks bersama bukti pengujian internal dan uji penerimaan E-3 pada Minggu 12.

> **Aturan bukti:**
> - Jangan menyimpan token JWT, password, atau isi `.env` di folder ini. Periksa dengan `git grep -n "eyJ" bukti/minggu12` sebelum commit.
> - Bukti dikirim lewat branch `docs/...` dan Pull Request ke `dev`, bukan commit langsung ke `dev`.
> - Cacat yang ditemukan saat UAT dicatat sebagai tiket ISS lebih dulu dan diperbaiki lewat branch `fix/...` setelah jendela UAT.

## Ringkasan struktur folder

- `UAT-00/` — kondisi awal server dan kesepakatan dengan pasangan (Ananda, Alfi)
- `UAT-01/` — analisis awal dari data D-1 (Rafi; pemeriksa D-1)
- `UAT-02/` — baseline tiga matriks, persetujuan, revisi CR (Alfi)
- `UAT-03/` — tanggal rencana, project plan, cetak PDF (Aditya)
- `UAT-04/` — estimasi TL, resource matrix, RACI (Aufa)
- `UAT-05/` — agenda & MoM kickoff, kesiapan eksekusi ke E-4 (Alfi)
- `UAT-06/` — planning-references ke E-5 dan D-3 (Ananda)
- `UAT-07/` — kontrol akses lintas peran dan ponsel (Rafi)

Keputusan bisnis KB-01 s.d. KB-07 dicatat di issue GitHub #45–#51 (Aditya).

## Catatan kondisi awal

- Server E-3: `https://e3.tubes.my.id` (`GET /api/health` → `200 OK`, `{"status":"ok","service":"e3-project-baseline","version":"0.5.3"}`, SHA server saat itu `1a898f3`, `X-Correlation-Id: 01a298dc-8d7d-703b-bcd1-408b02ef3388`, 2026-12-21 20:48:40 WIB).
- Versi E-3 di server selama UAT, 21 Desember 2026: `1a898f3` sampai sekitar 21.33 WIB, `ffb9521` sejak sekitar 21.33 WIB, dan `32b06eb` sejak 23.39 WIB. Kode aplikasi ketiganya sama. Kolom SHA E-3 di tabel mengikuti waktu uji.
- Server D-1 (pembanding `UAT-01a`): D-1 server integrasi lokal (mode real), SHA `be00050155d95afa2d7533257d304f87bfcfb3c7` (`be00050`), diambil `2026-12-22 00:54:56 WIB`.
- Catatan perubahan data `...4567` oleh UAT-01: analisis awal `01924b1e-7f32-7a81-9b12-45e8a1234567` sebelumnya **`Belum dicatat`** (`UAT-01b`), lalu **diisi dan disimpan oleh UAT-01** (`2026-12-21T21:46:12+07:00`, `UAT-01c`).
- Catatan perubahan data `...4002` oleh UAT-01: analisis awal `01924b1e-7f32-7a81-9b12-45e8a1234002` (`UNDER_REVIEW`) sebelumnya **`Belum dicatat`**, lalu **diisi dan disimpan oleh UAT-01** (`2026-12-21T22:00:17+07:00`, `UAT-01g`).

## Tabel indeks bukti

| ID | Berkas (relatif terhadap `bukti/minggu12`) | Skenario dan langkah | SHA E-3 | SHA pasangan | Waktu (WIB) | Penguji | Pemeriksa pasangan | Catatan |
|---|---|---|---|---|---|---|---|---|
| UAT-00a–f | `UAT-00/` (6 respons JSON dan `rekap.tsv` di PR #57) | Kondisi acuan server: health, execution-readiness `...4567`, `...4569`, `...4002`, dan planning-references `...4567`, `...4002` | 1a898f3 | - | 2026-12-21 21:20:23–21:20:30 | Ananda | - | **Tercatat dari PR #57 (belum di-merge):** keenam respons `HTTP 200`, correlationId kirim dan balasan sama. |
| UAT-01a | `UAT-01/UAT-01a_d1-4567.json` | UAT-01 pra-uji (`GET /api/v1/projects/...4567` langsung dari D-1) | - | D-1 `be00050` | 2026-12-22 00:54:56 | Ananda (bantuan GET D-1) | Menunggu (D-1) | **Lulus:** `HTTP 200 OK`; data D-1 (`202601`, `Implementasi Sistem ERP Cloud Phase 1`, `PT Fikri Solusi Mandiri`, AM `Fikri Lazuardi Fadilla`, `REGISTERED`, `2026-03-01`) **cocok 100%** dengan `UAT-01b`. |
| UAT-01b | `UAT-01/UAT-01b_kartu-d1.png` | UAT-01 langkah 1 (`pm.uji`, `/projects/initial-analysis`, proyek `...4567`) | ffb9521 | D-1 `be00050` | 2026-12-21 21:43 | Rafi | Menunggu (D-1) | **Lulus:** seluruh field kartu D-1 (nama `Implementasi Sistem ERP Cloud Phase 1`, kode `202601`, klien `PT Fikri Solusi Mandiri`, AM `Fikri Lazuardi Fadilla`, status `REGISTERED`, tgl mulai `2026-03-01`) **cocok 100%** dengan `UAT-01a_d1-4567.json`; analisis awal awal `Belum dicatat`. |
| UAT-01c | `UAT-01/UAT-01c_simpan.jpg` | UAT-01 langkah 2 (`pm.uji`, simpan analisis awal `...4567`) | ffb9521 | D-1 `be00050` | 2026-12-21 21:46 | Rafi | Menunggu (D-1) | **Lulus:** muncul modal **BERHASIL — Analisis Awal Tersimpan** (`2026-12-21T21:46:12+07:00`). Data `...4567` berubah dari `Belum dicatat` menjadi tersimpan. |
| UAT-01d | `UAT-01/UAT-01d_audit.png` | UAT-01 langkah 3 (`pm.uji`, `/projects/audit-log` proyek `...4567`) | ffb9521 | D-1 `be00050` | 2026-12-21 21:55 | Rafi | Menunggu (D-1) | **Lulus:** entri teratas menampilkan `21-12-2026 21:46:12 WIB`, pelaku `PM 01929b4a`, aksi `Simpan analisis awal`, objek `Analisis awal`, hasil `Berhasil` pada proyek `Implementasi Sistem ERP Cloud Phase 1` (`202601`). |
| UAT-01e | `UAT-01/UAT-01e_employee.png` | UAT-01 langkah 4 (`dwi.saputra`, `/projects/initial-analysis?projectId=...4567`) | ffb9521 | D-1 `be00050` | 2026-12-21 22:06 | Rafi | Menunggu (D-1) | **Lulus:** ditolak `403` (`Peran EMPLOYEE tidak memiliki akses ke halaman ini.`). |
| UAT-01f | `UAT-01/UAT-01f_404.png` | UAT-01 langkah 5 (`pm.uji`, `?projectId=01924b1e-7f32-7a81-9b12-45e8a1234568`) | ffb9521 | D-1 `be00050` | 2026-12-21 21:57 | Rafi | Menunggu (D-1) | **Gagal / Cacat ditemukan (`ISS-12`, P2):** label `Proyek Tidak Ditemukan` dan `SUMBER DATA: FALLBACK E-3 (PROJECT_NOT_FOUND)` memang muncul, **tetapi `Formulir Analisis Awal` masih tampil** (seharusnya tidak ada form). Jangan diperbaiki di tengah UAT. |
| UAT-01g | `UAT-01/UAT-01g_4002.jpg` | UAT-01 langkah 6 (`pm.uji`, `?projectId=01924b1e-7f32-7a81-9b12-45e8a1234002`, status `UNDER_REVIEW`) | ffb9521 | D-1 `be00050` | 2026-12-21 22:00 | Rafi | Menunggu (D-1) | **Menunggu keputusan (rujuk KB-04 & ISS-01):** E-3 tetap mengizinkan simpan (`BERHASIL — Analisis Awal Tersimpan`, `2026-12-21T22:00:17+07:00`) meskipun status D-1 `UNDER_REVIEW`. Dicatat apa adanya tanpa menyimpulkan lulus/gagal. |
| UAT-02a–e2 | `UAT-02/` (8 gambar di PR #58) | UAT-02 bagian A, proyek `...4002`, lokal: draf matriks, persetujuan, dan penguncian baseline | ffb9521 | - | 2026-12-21 23:01–23:20 | Alfi | Menunggu | **Sebagian, dari PR #58 (belum di-merge):** temuan ISS-10 dan ISS-11; KB-07 menunggu keputusan. Bagian B bersama E-5 belum diuji. |
| UAT-03a–f | `UAT-03/` (5 gambar dan 1 PDF, sudah di `dev`) | UAT-03, proyek `...4567`, server: tanggal rencana, project plan, dan PDF | 1a898f3 | - | 2026-12-21 20:28–20:40 | Aditya | Menunggu | **Gagal** pada tanggal lewat (ISS-08) dan nama pengesah (ISS-11); langkah lain sesuai. |
| UAT-04a–k | `UAT-04/` (12 berkas di PR #65 `docs/bukti-minggu12`: `UAT-04a_tl-8jam.png` s.d. `UAT-04e_tinjau-baseline.png`, `UAT-04e2_scope-belum-dinilai.png`, `UAT-04f_pm-403.json`, `UAT-04g_resource-tersimpan.png` s.d. `UAT-04j_raci-employee.png`, `UAT-04k_api-kompleksitas.json`) | UAT-04 (estimasi TL, kompleksitas, scope belum dinilai, penolakan PM 403, resource matrix, RACI, API `overview` `deliverable[0]` `HIGH`; proyek `...4567`, lokal) | 32b06eb | - | 2026-12-22 00:23 s.d. 01:07 | Aufa | Menunggu (E-4) | **Tercatat dari PR #65 (belum di-merge):** 10 PNG (1024×615) + 2 JSON (token disamarkan). Diuji di lokal. Menunggu pemeriksaan E-4. |
| UAT-05a–g2 | `UAT-05/` (8 gambar di PR #58) | UAT-05 bagian A, proyek `...4569`, lokal: agenda, MoM, penutupan kickoff, dan execution-readiness | ffb9521 | - | 2026-12-21 22:25–22:31 | Alfi | Menunggu (E-4) | **Sebagian, dari PR #58 (belum di-merge):** temuan ISS-09. Bagian B bersama E-4 belum diuji. |
| UAT-06 | Belum ada | planning-references dibaca E-5 dan D-3 | - | Menunggu | Belum diuji | Ananda | Menunggu (E-5, D-3) | Respons pembanding dari sisi E-3 ada di UAT-00e dan UAT-00f. |
| UAT-07a | `UAT-07/UAT-07a_menu-employee.png` | UAT-07 langkah 1 (`dwi.saputra`, `/projects/raci-matrix`, lihat sidebar) | 1a898f3 | - | 2026-12-21 21:01 | Rafi | Menunggu (E-4) | **Lulus:** akun Dwi Saputra (`EMPLOYEE`), sidebar hanya menampilkan **Matriks RACI** dan **Agenda Kickoff**. Matriks RACI tampil tetap sesuai SOP (baca saja; mendukung FM-08). |
| UAT-07b | `UAT-07/UAT-07b_403-baseline-setup.png` | UAT-07 langkah 2 (`dwi.saputra`, akses langsung `/projects/baseline-setup`) | 1a898f3 | - | 2026-12-21 21:05 | Rafi | Menunggu (E-4) | **Lulus:** `403` (`Peran EMPLOYEE tidak memiliki akses ke halaman ini.`). |
| UAT-07c | `UAT-07/UAT-07c_403-audit-log.png` | UAT-07 langkah 2 (`dwi.saputra`, akses langsung `/projects/audit-log`) | 1a898f3 | - | 2026-12-21 21:05 | Rafi | Menunggu (E-4) | **Lulus:** `403` (`Peran EMPLOYEE tidak memiliki akses ke halaman ini.`). |
| UAT-07d | `UAT-07/UAT-07d_403-initial-analysis.png` | UAT-07 langkah 2 (`dwi.saputra`, akses langsung `/projects/initial-analysis`) | 1a898f3 | - | 2026-12-21 21:05 | Rafi | Menunggu (E-4) | **Lulus:** `403` (`Peran EMPLOYEE tidak memiliki akses ke halaman ini.`). |
| UAT-07e | `UAT-07/UAT-07e_kickoff-employee.png` | UAT-07 langkah 3 (`dwi.saputra`, `/projects/kickoff-agenda`) | 1a898f3 | - | 2026-12-21 21:07 | Rafi | Menunggu (E-4) | **Lulus:** tampil badge **Mode baca saja**, tanpa kolom/tombol **Hapus**, **+ Tambah agenda**, **Simpan**, maupun checkbox materi (mendukung FM-09). |
| UAT-07f | `UAT-07/UAT-07f_sebelum.json` | UAT-07 langkah 4 (`GET /api/v1/projects/...4567/overview` sebelum, token `pm.uji`) | 32b06eb | - | 2026-12-22 00:17 | Rafi | Menunggu (E-4) | **Lulus:** `HTTP 200 OK`, menyimpan state baseline & kickoff sebelum percobaan tulis `EMPLOYEE`. |
| UAT-07g | `UAT-07/UAT-07g_403.json` | UAT-07 langkah 4 (`POST /api/v1/projects/...4567/kickoff-agenda`, token `dwi.saputra`) | 32b06eb | - | 2026-12-22 00:17 | Rafi | Menunggu (E-4) | **Lulus:** `HTTP 403 FORBIDDEN` (`Peran EMPLOYEE tidak memiliki izin kickoff.write.`). |
| UAT-07h | `UAT-07/UAT-07h_sesudah.json` | UAT-07 langkah 4 (`GET /api/v1/projects/...4567/overview` sesudah, token `pm.uji`) | 32b06eb | - | 2026-12-22 00:17 | Rafi | Menunggu (E-4) | **Lulus:** `HTTP 200 OK`; hasil `Compare-Object` terhadap `UAT-07f_sebelum.json` **IDENTIK (tidak ada perbedaan)** — data terbukti tidak berubah. |
| UAT-07i | `UAT-07/UAT-07i_coo-kickoff-agenda.png` | UAT-07 langkah 5 (`yuril.salsabila`, `/projects/kickoff-agenda`) | 1a898f3 | - | 2026-12-21 21:26 | Rafi | Menunggu (E-4) | **Lulus:** akun Yuril Salsabila (`COO`) bisa membaca agenda & materi, tampil badge **Mode baca saja**, tanpa tombol Hapus/Tambah/Simpan (mendukung FM-09). |
| UAT-07j | `UAT-07/UAT-07j_coo-technical-plan.png` | UAT-07 langkah 5 (`yuril.salsabila`, `/projects/technical-plan`) | 1a898f3 | - | 2026-12-21 21:26 | Rafi | Menunggu (E-4) | **Lulus:** akun Yuril Salsabila (`COO`) bisa membaca 5 deliverable & status `Baseline v1 disetujui`, tampil badge **Mode baca saja**, tanpa tombol Simpan. |
| UAT-07k | `UAT-07/UAT-07k_400-invalid-project-id.txt` | UAT-07 langkah 6 (`GET /api/v1/projects/123/execution-readiness`, tanpa akun/token) | 1a898f3 | - | 2026-12-21 20:49:05 | Rafi | Menunggu (E-4) | **Selisih terhadap tabel skenario:** tanpa token dikembalikan `401 UNAUTHENTICATED` (`X-Correlation-Id: 01a298dc-ef9f-712e-9a90-2337c9ba7805`) karena middleware `mock.token` berjalan sebelum validasi format `projectId`. |
| UAT-07k-ulang | `UAT-07/UAT-07k_ulang-dengan-token-400.txt` | UAT-07 langkah 6 ulang (`GET /api/v1/projects/123/execution-readiness`, token valid `pm.uji`) | 32b06eb | - | 2026-12-22 00:17 | Rafi | Menunggu (E-4) | **Lulus:** `HTTP 400 INVALID_PROJECT_ID_FORMAT` (`projectId harus berformat UUID v7`), `X-Correlation-Id: 01a2999b-7561-7318-ab1f-d8e1e466f6ef`. |
| UAT-07l | `UAT-07/UAT-07l_401-unauthenticated.txt` | UAT-07 langkah 7 (`GET /api/v1/projects/01924b1e-7f32-7a81-9b12-45e8a1234567/execution-readiness`, token rusak) | 1a898f3 | - | 2026-12-21 20:49:16 | Rafi | Menunggu (E-4) | **Lulus:** `401 UNAUTHENTICATED` (`Token JWT F-1 tidak valid atau telah kedaluwarsa.`), `X-Correlation-Id: 01a298dd-17e8-704a-988c-78a8f5fd9204`. |
| UAT-07m | `UAT-07/UAT-07m_raci-375x812.jpg` | UAT-07 langkah 8 (`dwi.saputra`, Matriks RACI, `375×812`) | 1a898f3 / ffb9521 (saat pergantian versi) | - | 2026-12-21 21:33 | Rafi | Menunggu (E-4) | **Lulus:** header, banner SOP baca saja, dan aktivitas tampil rapi; tombol tulis tersembunyi; kolom peran pada tabel dapat digeser horizontal (`overflow-x-auto`). |
| UAT-07n | `UAT-07/UAT-07n_kickoff-375x812.jpg` | UAT-07 langkah 8 (`dwi.saputra`, Agenda Kickoff, `375×812`) | 1a898f3 / ffb9521 (saat pergantian versi) | - | 2026-12-21 21:33 | Rafi | Menunggu (E-4) | **Lulus:** seluruh topik dan penyaji tampil utuh tanpa terpotong; materi tampil rapi; tombol tulis (Hapus/Tambah/Simpan) tetap tersembunyi. |
| UAT-07o | `UAT-07/UAT-07o_raci-412x915.jpg` | UAT-07 langkah 8 (`dwi.saputra`, Matriks RACI, `412×915`) | 1a898f3 / ffb9521 (saat pergantian versi) | - | 2026-12-21 21:33 | Rafi | Menunggu (E-4) | **Lulus:** header, banner SOP baca saja, dan aktivitas tampil rapi; tombol tulis tersembunyi; scrollbar horizontal tabel terlihat normal. |
| UAT-07p | `UAT-07/UAT-07p_kickoff-412x915.jpg` | UAT-07 langkah 8 (`dwi.saputra`, Agenda Kickoff, `412×915`) | 1a898f3 / ffb9521 (saat pergantian versi) | - | 2026-12-21 21:33 | Rafi | Menunggu (E-4) | **Lulus:** seluruh topik dan penyaji tampil utuh tanpa terpotong; materi poin 1–7 terlihat rapi; tombol tulis tetap tersembunyi. |

## Bukti / data yang masih ditunggu

- Nama dan kelompok pemeriksa pasangan: D-1 untuk UAT-01, serta E-4 untuk UAT-04, UAT-05, dan UAT-07.
- Hasil uji bersama UAT-02 bagian B (E-5), UAT-05 bagian B (E-4), dan UAT-06 (E-5 dan D-3).
- Nomor tiket ISS-12 di GitHub.
