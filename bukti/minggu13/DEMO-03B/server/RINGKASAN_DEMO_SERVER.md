# Ringkasan Bukti DEMO-03B Server (`202604`)

Catatan: Seluruh berkas di folder ini berasal dari eksekusi DEMO-03B langsung pada server bersama (`https://e3.tubes.my.id`, v0.5.5) tanggal **30 Desember 2026**. Tidak ada token JWT, password, maupun cookie yang disimpan (`Authorization: Bearer <REDACTED>`).

## Identitas Proyek

- **canonicalCode**: `202604`
- **projectName**: `Implementasi Portal Integrasi Demo E2E M13`
- **projectId**: `01a2c114-6e16-75b5-aa9f-91065d29de55`
- **clientName**: `PT Maju Jaya`
- **status D-1**: `REGISTERED` (`active: true`)
- **serviceVersion**: `0.5.5`

## Catatan Penting Waktu Registrasi (Langkah 1)

Proyek `202604` sudah terdaftar otomatis di E-3 server pada **30 Desember 2026 pukul 11:28:41 WIB** saat pengecekan awal (`eventId`: `01a2c535-1a03-70e7-88b0-a8678ec84a33`, `correlationId`: `01a2c535-1712-711e-af0f-5b95c83bad84`, dicatat apa adanya). Eksekusi perencanaan DEMO-03B dilanjutkan mulai dari Analisis Awal pukul 15:05 WIB setelah backup Ananda selesai (14:54 WIB).

MoM adalah dokumen fiktif yang disiapkan sebelumnya. Jam 19.30 di dalamnya adalah jadwal awal, sedangkan kickoff diselesaikan di server pukul 15.10.41 WIB.

## Nilai Kunci Hasil Eksekusi

- **Analisis Awal tersimpan**: `2026-12-30T15:05:21+07:00` (`pm.uji`)
- **Baseline v1.0 tersimpan (3/3 matriks, 9 item)**: `2026-12-30T15:06:22+07:00` (`pm.uji`)
- **Baseline v1.0 disetujui (APPROVED)**: `2026-12-30T15:07:50+07:00` (`yuril.salsabila`, COO)
- **Tanggal Rencana PM**: `2027-01-15` (Tenggat H-1: `2027-01-14`, tersimpan `2026-12-30T15:08:30+07:00`)
- **Kickoff COMPLETED**: `2026-12-30T15:10:41+07:00` (`readyForExecution: true`, 4/4 persetujuan stakeholder)
- **baselineId (`execution-readiness` & `planning-references` cocok)**: `01a2c5fc-6626-7025-9de6-96a15bbe1f95`
- **kickoffId**: `01a2c5fe-da99-73fb-a85e-3ff6b1defd57`
- **momId**: `01a2c600-58bb-71cb-9d16-0ddd4459b0cc`
- **planId**: `01a2c5fe-59b2-71e1-a20e-603665589a88`

## Daftar Berkas Bukti

| No. | Berkas | Keterangan |
| --- | --- | --- |
| 1 | `01_pemilih-proyek-d1-server.png` | Dropdown pemilih proyek di header berlabel `D-1` menampilkan `202604` (`Implementasi Portal Integrasi Demo E2E M13`, `REGISTERED`) |
| 2 | `02_analisis-awal-tersimpan.png` | Halaman Analisis Awal dengan `SUMBER DATA: D-1 (MODE NYATA)`, kode `202604`, status `Tersimpan` |
| 3 | `03_baseline-v1-lengkap-3-matriks.png` | Baseline v1.0 tersimpan lengkap 3/3 matriks (3 Scope, 3 Deliverable, 3 Timeline) |
| 4 | `04_coo-approve-baseline.png` | Baseline v1.0 disetujui (`APPROVED`) oleh COO `Yuril Salsabila` |
| 5 | `05_planned-date-project-plan.png` | Tanggal Rencana (`2027-01-15`), Tenggat H-1 (`2027-01-14`), dan 4 tab Project Plan Detail `Siap` |
| 6 | `06_kickoff-agenda-10-materi.png` | Agenda Kickoff (5 baris) dan seluruh 10/10 poin materi `Terisi` |
| 7 | `07_mom-kickoff-completed.png` | PDF MoM terlampir, 4/4 persetujuan stakeholder, status `Kickoff selesai` / `Siap eksekusi (true)` |
| 8 | `08_audit-register-project.json` | Respons `GET /api/v1/projects/01a2c114-6e16-75b5-aa9f-91065d29de55/audit-logs?action=REGISTER_PROJECT` (tanpa token) |
| 9 | `09_execution-readiness.json` | Respons `GET /api/v1/projects/01a2c114-6e16-75b5-aa9f-91065d29de55/execution-readiness` (tanpa token) |
| 10 | `10_planning-references.json` | Respons `GET /api/v1/projects/01a2c114-6e16-75b5-aa9f-91065d29de55/planning-references` (tanpa token) |
| 11 | `11_audit-lengkap.json` | Audit lengkap proyek `202604` termasuk persetujuan COO (`APPROVE_BASELINE`) dan kickoff `COMPLETED` (tanpa token) |
| 12 | `MoM-Kickoff-202604-Portal-Integrasi-Demo-E2E-M13.pdf` | Berkas PDF MoM fiktif yang diunggah pada langkah MoM Kickoff (tidak diubah) |

Catatan lanjutan: Pembacaan readiness dari sisi **E-4** menyusul; cocokkan `baselineId` dari tangkapan layar E-4 dengan `01a2c5fc-6626-7025-9de6-96a15bbe1f95`.
