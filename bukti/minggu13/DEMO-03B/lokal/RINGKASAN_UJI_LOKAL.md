# Ringkasan Bukti Uji Lokal DEMO-03B

Catatan: Uji lokal DEMO-03B, 29 Desember 2026. Tidak ada token JWT maupun password yang disimpan di folder ini (`Authorization: Bearer <REDACTED>`).

## Lingkungan Uji

- **E-3**: Branch `feat/iss-07-pemilih-proyek` commit `f862382` (`D1_MODE=real`, `F1_MODE=real`, MySQL lokal `127.0.0.1:3306`)
- **D-1**: Commit `40c2e88` (`ALLOW_DEMO_TOKENS=false`, Docker PostgreSQL `d1-postgres-m13` di `127.0.0.1:5434/d1_intake`)
- **F-1**: Demo lokal `v0.8.1` (`127.0.0.1:4100`)
- **Header autentikasi API**: `Authorization: Bearer <REDACTED>`

## Identitas Proyek Uji Lokal

- **projectId**: `01a2c0c3-30e0-7605-af21-c95ac4c5e2a4`
- **canonicalCode**: `202602`
- **projectName**: `Uji Integrasi DEMO-03B Lokal`
- **clientName**: `PT Maju Jaya`
- **status D-1**: `REGISTERED` (`active: true`)
- **baselineId**: `01a2c0c4-666c-7249-ba75-a2da6cbdaa57` (`baselineVersion: 1`, cocok antara `execution-readiness` dan `planning-references`)
- **Audit `REGISTER_PROJECT`**: `eventId` `01a2c0c3-7c04-7265-9fa2-71d83c64860b`, `correlationId` `01a2c0c3-7b1c-7367-a2c7-afe8b8f86585`

Catatan: Proyek uji ini hanya ada di database lokal Docker Postgres `d1_intake`. Untuk demo di server bersama (Rabu 30 Desember malam), proyek uji baru akan didaftarkan langsung di D-1 Vercel.

## Daftar Berkas Bukti

| No. | Berkas | Keterangan |
| --- | --- | --- |
| 1 | `01_pemilih-proyek-d1-real.png` | Dropdown pemilih proyek di header dengan badge `D-1` menampilkan proyek baru `Uji Integrasi DEMO-03B Lokal` (`REGISTERED`) |
| 2 | `02_analisis-awal-tersimpan.png` | Halaman Analisis Awal dengan `SUMBER DATA: D-1 (MODE NYATA)` dan status `Tersimpan` |
| 3 | `03_baseline-v1-lengkap-3-matriks.png` | Baseline v1.0 tersimpan lengkap 3/3 matriks (Scope, Deliverable, Timeline) |
| 4 | `04_coo-approve-baseline.png` | Persetujuan Baseline v1.0 (`APPROVED`) oleh COO `Yuril Salsabila` |
| 5 | `05_planned-date-project-plan.png` | Tanggal Rencana (`2027-01-15`) dan konfirmasi 4 bagian Project Plan Detail |
| 6 | `06_kickoff-agenda-10-materi.png` | Agenda Kickoff dan 10/10 poin materi SOP Level 1 |
| 7 | `07_mom-kickoff-completed.png` | Lampiran PDF MoM, 4/4 persetujuan stakeholder, status `COMPLETED` (`Siap eksekusi (true)`) |
| 8 | `08_audit-register-project.json` | Respons `GET /api/v1/projects/{projectId}/audit-logs?action=REGISTER_PROJECT` (tanpa token) |
| 9 | `09_execution-readiness.json` | Respons `GET /api/v1/projects/{projectId}/execution-readiness` (tanpa token) |
| 10 | `10_planning-references.json` | Respons `GET /api/v1/projects/{projectId}/planning-references` (tanpa token) |
