# Indeks Bukti Pengujian Minggu 13 — E-3

Dokumen ini berisi daftar seluruh bukti pengujian Minggu 13 (`UAT-00`, `DEMO-03A`, `DEMO-03B`, `DEMO-03C`, dan uji ulang bug) dengan ID yang sama seperti tabel **Indeks bukti** pada laporan.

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
| B-38 | `ISS-09/ISS-09_step1_kickoff-completed.json` | Uji ulang `ISS-09` | Kondisi awal MoM kickoff berstatus `COMPLETED` (`c47cb23`, di lokal) | Aditya |
| B-39 | `ISS-09/ISS-09_step2_ubah-mom-ditolak-409.json` | Uji ulang `ISS-09` | Percobaan ubah MoM setelah `COMPLETED` ditolak `409` (`c47cb23`, di lokal) | Aditya |
| B-40 | `ISS-09/ISS-09_step3_mom-tetap.json` | Uji ulang `ISS-09` | Data MoM kickoff sesudah percobaan tetap tidak berubah (`c47cb23`, di lokal) | Aditya |
| B-41 | `ISS-09/ISS-09_step4_audit-log.json` | Uji ulang `ISS-09` | *(Menunggu pembaruan audit log yang diperbaiki)* Jejak audit penolakan perubahan MoM `COMPLETED` | Aditya |
| B-42 | `diagram/Diagram_Integrasi_Alur3_E3_M13.png` | Dokumentasi Alur 3 | Diagram integrasi Alur 3 (`D-1 -> E-3 -> E-4 -> E-5`) Minggu 13 | Aditya |

## Bukti yang menyusul

- Bukti `#52` dan `#53` (Aditya — `ISS-09_step4_audit-log.json` menunggu audit log yang diperbaiki)
- `DEMO-03A` (Alfi)
- `DEMO-03B` di server (Aufa)
- `DEMO-03C` hasil eksekusi di server & `C2`/`C3` (Rafi)
