# Indeks Bukti Pengujian Minggu 13 — E-3

Dokumen ini berisi daftar seluruh bukti pengujian Minggu 13 (`UAT-00`, `DEMO-03A`, `DEMO-03B`, `DEMO-03C`, dan uji ulang bug) pada direktori `bukti/minggu13/`. (Penomoran ID `B-xx` di indeks ini digunakan untuk penelusuran berkas di repositori dan dapat berbeda dengan penomoran pada tabel laporan.)

> **Aturan bukti:**
> - Periksa setiap tautan bisa dibuka di GitHub sebelum menulis barisnya.
> - Jangan menyimpan token JWT, password, atau isi `.env` di folder ini. Periksa dengan `git grep -n "eyJ" bukti/minggu13` sebelum commit.
> - Tangkapan layar yang memperlihatkan token utuh tidak boleh dimasukkan; samarkan token terlebih dahulu.
> - Untuk bukti di luar repo (rekaman demo, bukti kelompok pasangan), tulis tautannya secara lengkap.
> - Semua bukti Minggu 13 dikumpulkan dan dikirim dalam **satu PR gabungan** setelah demo (batas kirim: **Rabu 30 Desember 2026 pukul 21.00 WIB**).

## Catatan versi uji lokal (29 Desember 2026)

- `BUG-02a` s.d. `BUG-02e` serta `ISS-11a`: diambil sebelum perbaikan masuk (`9d1de8e`, versi `0.5.4`).
- `BUG-02f`, `BUG-02g`, `BUG-03a`, `ISS-07b`, `ISS-10a`, `ISS-10b`: diambil pada `76695c4` (versi `0.5.5`).
- `DEMO-03B/lokal/`: diambil pada `f862382` (29 Desember 2026).

## Tabel Indeks Bukti

| ID | Berkas | Skenario | Isi | Pengunggah |
| --- | --- | --- | --- | --- |
| B-01 | [`UAT-00/UAT-00b_uji-token-f1-online.md`](UAT-00/UAT-00b_uji-token-f1-online.md) | UAT-00 | Satu token F-1 online diterima D-1, F-2 dan verifier lokal E-3. API E-3 lulus setelah migrasi. | Ananda |
| B-02 | `DEMO-03C/skenario-demo-03c.md` | DEMO-03C | Panduan skenario & daftar data uji Kasus A, B, C | Rafi |
| B-03 | `kartu-reproduksi-bug.md` | Bug M13 | Kartu reproduksi `BUG-01`, `BUG-02`, `BUG-03` (template 9 poin) | Rafi |
| B-04 | `BUG-02/BUG-02a_4002-under-review.png` | Uji lokal `BUG-02` | Kondisi awal `...4002` status `UNDER_REVIEW` (`9d1de8e`, `0.5.4`) | Aufa / Alfi |
| B-05 | `BUG-02/BUG-02b_revisi-diterima.png` | Uji lokal `BUG-02` | Sebelum perbaikan: revisi pada `...4002` masih diterima (`9d1de8e`, `0.5.4`) | Aufa / Alfi |
| B-06 | `BUG-02/BUG-02c_approve-diterima.png` | Uji lokal `BUG-02` | Sebelum perbaikan: approve pada `...4002` masih diterima (`9d1de8e`, `0.5.4`) | Aufa / Alfi |
| B-07 | `BUG-02/BUG-02d_audit.png` | Uji lokal `BUG-02` | Sebelum perbaikan: jejak audit approve/revisi (`9d1de8e`, `0.5.4`) | Aufa / Alfi |
| B-08 | `BUG-02/BUG-02e_v4-draf-sebelum-perbaikan.png` | Uji lokal `BUG-02` | Sebelum perbaikan: draf v4 sebelum perbaikan (`9d1de8e`, `0.5.4`) | Aufa / Alfi |
| B-09 | `BUG-02/BUG-02f_approve-ditolak-422.png` | Uji lokal `BUG-02` | Sesudah perbaikan: approve `...4002` ditolak `422` (`76695c4`, `0.5.5`) | Aufa / Alfi |
| B-10 | `BUG-02/BUG-02g_revisi-ditolak-422.png` | Uji lokal `BUG-02` | Sesudah perbaikan: revisi `...4002` ditolak `422` (`76695c4`, `0.5.5`) | Aufa / Alfi |
| B-11 | `BUG-03/BUG-03a_proyek-tidak-ada-tanpa-formulir.png` | Uji lokal `BUG-03` | Proyek tidak ada, formulir analisis awal tidak tampil (`76695c4`, `0.5.5`) | Alfi / Aufa |
| B-12 | `ISS-07/ISS-07_pemilih-proyek.png` | Uji lokal `ISS-07` | Pemilih proyek dalam mode mock (dari PR `#64`, sudah di `dev`) | Aufa |
| B-13 | `ISS-07/ISS-07b_pemilih-proyek-d1-lokal.png` | Uji lokal `ISS-07` | Pemilih proyek dengan data asli dari D-1 (`76695c4`, `0.5.5`) | Alfi / Aufa |
| B-14 | `ISS-10/ISS-10a_deliverable-baris-baru.png` | Uji lokal `ISS-10` | Tambah baris Deliverable (`76695c4`, `0.5.5`) | Alfi / Aufa |
| B-15 | `ISS-10/ISS-10b_timeline-baris-baru.png` | Uji lokal `ISS-10` | Tambah baris Timeline (`76695c4`, `0.5.5`) | Alfi / Aufa |
| B-16 | `ISS-11/ISS-11a_pdf-disahkan-yuril.png` | Uji lokal `ISS-11` | Nama pengesah di PDF (`9d1de8e`, `0.5.4`) | Alfi / Aufa |
| B-17 | `DEMO-03B/lokal/01_pemilih-proyek-d1-real.png` | DEMO-03B (lokal) | Pemilih proyek D-1 real (`f862382`, 29 Des 2026) | Aufa |
| B-18 | `DEMO-03B/lokal/02_analisis-awal-tersimpan.png` | DEMO-03B (lokal) | Analisis awal tersimpan (`f862382`, 29 Des 2026) | Aufa |
| B-19 | `DEMO-03B/lokal/03_baseline-v1-lengkap-3-matriks.png` | DEMO-03B (lokal) | Baseline v1 lengkap 3 matriks (`f862382`, 29 Des 2026) | Aufa |
| B-20 | `DEMO-03B/lokal/04_coo-approve-baseline.png` | DEMO-03B (lokal) | COO approve baseline (`f862382`, 29 Des 2026) | Aufa |
| B-21 | `DEMO-03B/lokal/05_planned-date-project-plan.png` | DEMO-03B (lokal) | Planned date & project plan (`f862382`, 29 Des 2026) | Aufa |
| B-22 | `DEMO-03B/lokal/06_kickoff-agenda-10-materi.png` | DEMO-03B (lokal) | Kickoff agenda 10 materi (`f862382`, 29 Des 2026) | Aufa |
| B-23 | `DEMO-03B/lokal/07_mom-kickoff-completed.png` | DEMO-03B (lokal) | MoM kickoff completed (`f862382`, 29 Des 2026) | Aufa |
| B-24 | `DEMO-03B/lokal/08_audit-register-project.json` | DEMO-03B (lokal) | Audit register project (`f862382`, 29 Des 2026) | Aufa |
| B-25 | `DEMO-03B/lokal/09_execution-readiness.json` | DEMO-03B (lokal) | Respons `execution-readiness` (`f862382`, 29 Des 2026) | Aufa |
| B-26 | `DEMO-03B/lokal/10_planning-references.json` | DEMO-03B (lokal) | Respons `planning-references` (`f862382`, 29 Des 2026) | Aufa |
| B-27 | `DEMO-03B/lokal/RINGKASAN_UJI_LOKAL.md` | DEMO-03B (lokal) | Ringkasan uji lokal DEMO-03B (`f862382`, 29 Des 2026) | Aufa |
| B-28 | `DEMO-03C/A1_lokal-employee-approve-403.txt` | DEMO-03C (lokal) | Penolakan `EMPLOYEE` approve baseline `...4002` (`403 FORBIDDEN`, `76695c4`, 29 Des 2026; dilengkapi `overview` sebelum/sesudah identik & `audit-logs`) | Rafi |
| B-29 | `DEMO-03C/A4_lokal-employee-kickoff-403.txt` | DEMO-03C (lokal) | Penolakan `EMPLOYEE` menulis `kickoff-agenda` `...4567` (`403 FORBIDDEN`, `76695c4`, 29 Des 2026) | Rafi |
| B-30 | `DEMO-03C/B3_lokal-simpan-d1-mati-503.txt` | DEMO-03C (lokal) | Simulasi D-1 mati (`D1_BASE_URL` port mati): simpan analisis `...4567` ditolak `503 D1_UNREACHABLE` (`76695c4`, 29 Des 2026; dilengkapi `B1` & `B3` `overview` identik) | Rafi |
| B-31 | `DEMO-03C/C1_lokal-planning-references-kosong.json` | DEMO-03C (lokal) | `GET planning-references` `...4002` (`200 OK`, `baselineId: null`, `76695c4`, 29 Des 2026) | Rafi |
| B-32 | `DEMO-03C/A2_lokal-pm-initial-analysis-422.txt` | DEMO-03C (lokal) | `PM` simpan analisis `...4002` (`UNDER_REVIEW`) ditolak `422 PROJECT_NOT_READY_FOR_PLANNING` (`76695c4`, 29 Des 2026; dilengkapi `overview` sebelum/sesudah identik & `audit-logs`) | Rafi |
| B-33 | `DEMO-03C/B5_lokal-simpan-d1-pulih-200.txt` | DEMO-03C (lokal) | D-1 hidup kembali: simpan ulang analisis `...4567` berhasil `200 OK` (`76695c4`, 29 Des 2026) | Rafi |
| B-34 | `DEMO-03C/B6_lokal-audit-logs.json` | DEMO-03C (lokal) | Jejak audit `...4567`: `SAVE_INITIAL_ANALYSIS` `BERHASIL` tercatat 1 kali (`lokal-bbd7d803-b5`) setelah penolakan `D1_UNREACHABLE` (`76695c4`, 29 Des 2026) | Rafi |
| B-35 | `ISS-08/ISS-08_step1_cek-tanggal-awal.json` | Uji ulang `ISS-08` | Kondisi awal tanggal rencana proyek (`845e986`, di server) | Aditya |
| B-36 | `ISS-08/ISS-08_step2_tanggal-kemarin-422.json` | Uji ulang `ISS-08` | Simpan tanggal rencana lewat (kemarin) ditolak `422` (`845e986`, di server) | Aditya |
| B-37 | `ISS-08/ISS-08_step3_tanggal-tetap.json` | Uji ulang `ISS-08` | Tanggal rencana sesudah percobaan tetap tidak berubah (`845e986`, di server) | Aditya |
| B-38 | `ISS-09/ISS-09_step1_kickoff-completed.json` | Uji ulang `ISS-09` | Kondisi awal MoM kickoff berstatus `COMPLETED` (`d71f103`, 30 Des 2026, `0.5.5` lokal) | Aditya |
| B-39 | `ISS-09/ISS-09_step2_ubah-mom-ditolak-409.json` | Uji ulang `ISS-09` | Percobaan ubah MoM setelah `COMPLETED` ditolak `409` (`d71f103`, 30 Des 2026, `0.5.5` lokal) | Aditya |
| B-40 | `ISS-09/ISS-09_step3_mom-tetap.json` | Uji ulang `ISS-09` | Data MoM kickoff sesudah percobaan tetap tidak berubah (`d71f103`, 30 Des 2026, `0.5.5` lokal) | Aditya |
| B-41 | `ISS-09/ISS-09_step4_audit-log.json` | Uji ulang `ISS-09` | Jejak audit penolakan perubahan MoM `COMPLETED` (`KICKOFF_ALREADY_COMPLETED`, `d71f103`, 30 Des 2026, `0.5.5` lokal) | Aditya |
| B-42 | `diagram/Diagram_Integrasi_Alur3_E3_M13.png` | Dokumentasi Alur 3 | Diagram integrasi Alur 3 (`D-1 -> E-3 -> E-4 -> E-5`) Minggu 13 | Aditya |
| B-43 | [`UAT-00/README.md`](UAT-00/README.md) | UAT-00 | Ringkasan migrasi pemasok E-3 Minggu 13 (`76695c4`, `0.5.5`), versi layanan, dan kronologi | Ananda |
| B-44 | [`UAT-00/UAT-00a_pramigrasi.md`](UAT-00/UAT-00a_pramigrasi.md) | UAT-00 | Perbandingan D-1 dan hasil autentikasi pramigrasi | Ananda |
| B-45 | [`UAT-00/UAT-00b_satu-jwt.tsv`](UAT-00/UAT-00b_satu-jwt.tsv) | UAT-00 | Log uji satu JWT F-1 online ke F-1, D-1, F-2, dan E-3 | Ananda |
| B-46 | [`UAT-00/UAT-00c_migrasi.md`](UAT-00/UAT-00c_migrasi.md) | UAT-00 | Catatan aktivasi dan migrasi server E-3 ke D-1 Vercel, F-1 SnapDeploy, F-2 Render | Ananda |
| B-47 | [`UAT-00/UAT-00d_api.tsv`](UAT-00/UAT-00d_api.tsv) | UAT-00 | Log dua sesi UAT API proyek `...4567` pascamigrasi | Ananda |
| B-48 | [`UAT-00/UAT-00g_pemilih-proyek-D1.png`](UAT-00/UAT-00g_pemilih-proyek-D1.png) | UAT-00 | Pemilih proyek menampilkan data D-1 (`202604`) | Ananda |
| B-49 | [`UAT-00/UAT-00h_analisis-awal-4567.png`](UAT-00/UAT-00h_analisis-awal-4567.png) | UAT-00 | Halaman Analisis Awal `...4567` (PT Maju Jaya, AM, `REGISTERED`) | Ananda |
| B-50 | [`UAT-00/UAT-00i_ringkasan-data-4567.png`](UAT-00/UAT-00i_ringkasan-data-4567.png) | UAT-00 | Halaman Ringkasan Data `...4567` (PM Uji & sumber F-2) | Ananda |
| B-51 | [`UAT-00/UAT-00j_project-plan-4567.png`](UAT-00/UAT-00j_project-plan-4567.png) | UAT-00 | Tampilan cetak Project Plan `...4567` | Ananda |
| B-52 | [`UAT-00/UAT-00j_project-plan-4567.pdf`](UAT-00/UAT-00j_project-plan-4567.pdf) | UAT-00 | Berkas PDF Project Plan `...4567` (baseline v1.0) | Ananda |
| B-53 | [`UAT-00/UAT-00k_uji-ulang-4567.png`](UAT-00/UAT-00k_uji-ulang-4567.png) | UAT-00 | Uji ulang tampilan `...4567` pascamigrasi | Ananda |
| B-54 | [`UAT-00/UAT-00l_invalid-token-401.txt`](UAT-00/UAT-00l_invalid-token-401.txt) | UAT-00 | Uji negatif token tidak valid (`HTTP 401`) | Ananda |
| B-55 | `DEMO-03C/server_4002-overview-sebelum.json` | DEMO-03C (server) | Snapshot `overview` `...4002` sebelum uji (`v0.5.5`, 30 Des 2026) | Rafi |
| B-56 | `DEMO-03C/server_4567-overview-sebelum.json` | DEMO-03C (server) | Snapshot `overview` `...4567` sebelum uji (`v0.5.5`, 30 Des 2026) | Rafi |
| B-57 | `DEMO-03C/server_A1_employee-approve-403.txt` | DEMO-03C (server) | `dwi.saputra` (`EMPLOYEE`) `POST baselines/approve` `...4002` ditolak `403` (`srv-demo03c-1ae12cd4-a1`) | Rafi |
| B-58 | `DEMO-03C/server_A4_employee-kickoff-403.txt` | DEMO-03C (server) | `dwi.saputra` (`EMPLOYEE`) `POST kickoff-agenda` `...4567` ditolak `403` (`srv-demo03c-1ae12cd4-a4`) | Rafi |
| B-59 | `DEMO-03C/server_A2_pm-initial-analysis-422.txt` | DEMO-03C (server) | `pm.uji` (`PM`) simpan analisis `...4002` ditolak `422 PROJECT_NOT_READY_FOR_PLANNING` (`srv-demo03c-1ae12cd4-a2`) | Rafi |
| B-60 | `DEMO-03C/server_C1_planning-references-4002.json` | DEMO-03C (server) | `pm.uji` `GET planning-references` `...4002` (`200 OK`, semua nilai baseline `null`, `srv-demo03c-1ae12cd4-c1`) | Rafi |
| B-61 | `DEMO-03C/server_C3_execution-readiness-4002.json` | DEMO-03C (server) | `pm.uji` `GET execution-readiness` `...4002` (`200 OK`, `readyForExecution: false`, `completedAt: null`, `srv-demo03c-1ae12cd4-c3`) | Rafi |
| B-62 | `DEMO-03C/server_4002-overview-sesudah.json` | DEMO-03C (server) | Snapshot `overview` `...4002` sesudah uji (identik dengan sebelum) | Rafi |
| B-63 | `DEMO-03C/server_4567-overview-sesudah.json` | DEMO-03C (server) | Snapshot `overview` `...4567` sesudah uji (identik dengan sebelum) | Rafi |
| B-64 | `DEMO-03C/server_4002-audit-logs.json` | DEMO-03C (server) | Jejak audit penolakan pada proyek `...4002` | Rafi |
| B-65 | `DEMO-03C/server_4567-audit-logs.json` | DEMO-03C (server) | Jejak audit penolakan pada proyek `...4567` | Rafi |
| B-66 | `DEMO-03A/DEMO-03A1_analisis-awal-4567.png` | DEMO-03A (server) | Langkah 1: Analisis awal proyek `...4567` di server (`099d2cf`) | Alfi |
| B-67 | `DEMO-03A/DEMO-03A2_e3-execution-readiness-4567.png` | DEMO-03A (server) | Langkah 2: Respons E-3 `execution-readiness` `...4567` untuk E-4 (`ce3ae1c`) | Alfi |
| B-68 | `DEMO-03A/DEMO-03A3_e3-planning-references-4567.png` | DEMO-03A (server) | Langkah 3: Respons E-3 `planning-references` `...4567` untuk E-5 (`ce3ae1c`) | Alfi |
| B-69 | `DEMO-03A/DEMO-03A4_e4-ditolak-401-4567.png` | DEMO-03A (server) | Langkah 4: E-4 ditolak `401` oleh E-3 (`...4567`, `dbc7156`) | Alfi |
| B-70 | `DEMO-03A/DEMO-03A5_e4-dasbor-siap-4567.jpeg` | DEMO-03A (server) | Langkah 5: Dasbor E-4 siap eksekusi proyek `...4567` (`3762989`) | Alfi |
| B-71 | `DEMO-03A/DEMO-03A6_e4-daftar-tugas-4567.jpeg` | DEMO-03A (server) | Langkah 6: Daftar tugas E-4 proyek `...4567` (`3762989`; catatan: kode modul masih memakai ID baseline lama, tetapi `baseline_id` di API E-4 sudah baru `01a27f1a...`, v1) | Alfi |
| B-72 | `DEMO-03B/server/01_pemilih-proyek-d1-server.png` | DEMO-03B (server) | Pemilih proyek `202604` dari D-1 di server (`0ebb811`, 30 Des 2026) | Aufa |
| B-73 | `DEMO-03B/server/02_analisis-awal-tersimpan.png` | DEMO-03B (server) | Analisis awal `202604` tersimpan di server (`0ebb811`, 30 Des 2026) | Aufa |
| B-74 | `DEMO-03B/server/03_baseline-v1-lengkap-3-matriks.png` | DEMO-03B (server) | Baseline v1 lengkap 3 matriks `202604` di server (`0ebb811`, 30 Des 2026) | Aufa |
| B-75 | `DEMO-03B/server/04_coo-approve-baseline.png` | DEMO-03B (server) | COO approve baseline `202604` di server (`0ebb811`, 30 Des 2026) | Aufa |
| B-76 | `DEMO-03B/server/05_planned-date-project-plan.png` | DEMO-03B (server) | Planned date & project plan `202604` di server (`0ebb811`, 30 Des 2026) | Aufa |
| B-77 | `DEMO-03B/server/06_kickoff-agenda-10-materi.png` | DEMO-03B (server) | Kickoff agenda 10 materi `202604` di server (`0ebb811`, 30 Des 2026) | Aufa |
| B-78 | `DEMO-03B/server/07_mom-kickoff-completed.png` | DEMO-03B (server) | MoM kickoff `COMPLETED` `202604` di server (`0ebb811`, 30 Des 2026) | Aufa |
| B-79 | `DEMO-03B/server/08_audit-register-project.json` | DEMO-03B (server) | Jejak audit `REGISTER_PROJECT` `202604` di server (`0ebb811`, 30 Des 2026) | Aufa |
| B-80 | `DEMO-03B/server/09_execution-readiness.json` | DEMO-03B (server) | Respons `execution-readiness` `202604` di server (`0ebb811`, 30 Des 2026) | Aufa |
| B-81 | `DEMO-03B/server/10_planning-references.json` | DEMO-03B (server) | Respons `planning-references` `202604` di server (`0ebb811`, 30 Des 2026) | Aufa |
| B-82 | `DEMO-03B/server/11_audit-lengkap.json` | DEMO-03B (server) | Jejak audit lengkap `202604` di server (`0ebb811`, 30 Des 2026) | Aufa |
| B-83 | `DEMO-03B/server/MoM-Kickoff-202604-Portal-Integrasi-Demo-E2E-M13.pdf` | DEMO-03B (server) | PDF MoM Kickoff `202604` (`0ebb811`, 30 Des 2026) | Aufa |
| B-84 | `DEMO-03B/server/RINGKASAN_DEMO_SERVER.md` | DEMO-03B (server) | Ringkasan eksekusi `DEMO-03B` proyek `202604` di server (`0ebb811`, 30 Des 2026) | Aufa |
| B-85 | `DEMO-03B/server/14_e4-dasbor-siap-202604.jpeg` | DEMO-03B (server) | Dasbor E-4 siap eksekusi proyek `202604` di server (`3762989`, 30 Des 2026) | Alfi |
| B-86 | `DEMO-03C/server_C4_e4-proyek-4002-read-only.jpeg` | DEMO-03C (server) | Tampilan E-4 proyek `...4002` status `UNDER_REVIEW` dan mode *Read-Only* (`4881f30`, 30 Des 2026) | Alfi |
| B-87 | `DEMO-03A/DEMO-03A7_d3-ct07-planning-references-4567.jpg` | DEMO-03A (server) | Uji manual D-3 lewat `curl` (bukan dari aplikasi D-3): `CT-07` `planning-references` `...4567` berisi baseline v1, 4 item, 5 target (`D3-CT07-005`, `15f51d5`) | Alfi |
| B-88 | `DEMO-03A/DEMO-03A8_d3-ct08-proyek-4568-404.jpg` | DEMO-03A (server) | Uji manual D-3 lewat `curl` (bukan dari aplikasi D-3): `CT-08` proyek `...4568` ditolak `404` (`D3-CT08-002`, `15f51d5`) | Alfi |
| B-89 | `DEMO-03A/DEMO-03A9_e5-indikator-pm-semua-live.jpeg` | DEMO-03A & DEMO-03C (server) | Indikator E-5 akun `PM`, semua layanan *live* (`e8d2282`); dipakai juga untuk `DEMO-03C` langkah 3 | Alfi |
| B-90 | `DEMO-03A/DEMO-03A10_e5-tampilan-tl-tanpa-indikator.jpeg` | DEMO-03A (server) | Tampilan E-5 akun `TL`, tanpa indikator (`e8d2282`) | Alfi |
