# API E-3 (Laravel) - Modul Analisis, Baseline, dan Perencanaan Proyek

Kelompok E-3, capstone ERP PT. Anaheim Nimbus Universal. Kontrak ada di `openapi.yaml` (OpenAPI 3.0.3, **v0.5.0**).
Implementasi menggunakan Laravel 13 (PHP 8.4) dengan basis data **MySQL** sebagai sumber utama state dan jejak audit. Seluruh data contoh bersifat fiktif.

## Operasi Utama & Alur Baseline

- `GET /api/health`: endpoint kesehatan publik (tanpa token) mengembalikan `{status, service, version}`.
- `GET /api/v1/projects/{projectId}/execution-readiness` (API-K-E3-01, FTR-K-E3-10): status kesiapan eksekusi (MoM kickoff `COMPLETED`) beserta `baselineId` dan `baselineVersion` versi `APPROVED` terbaru.
- `GET /api/v1/projects/{projectId}/planning-references` (API-K-E3-02, FTR-K-E3-04 & FTR-K-E3-05): ID baseline `APPROVED` terbaru, `baselineItems`, `planId`, dan `targetProgress` untuk modul E-5.
- `GET /api/v1/projects/{projectId}/overview`: ringkasan state perencanaan proyek langsung dari MySQL.
- `POST / DELETE /api/v1/projects/{projectId}/initial-analysis`: pencatatan dan pengosongan analisis awal proyek (ENT-K-E3-01).
- `POST /api/v1/projects/{projectId}/baselines`: simpan matriks baseline versi `DRAFT` aktif. Mengembalikan **409 `BASELINE_LOCKED`** bila versi terbaru sudah `APPROVED`.
- `POST /api/v1/projects/{projectId}/baselines/approve`: setujui baseline bila memenuhi BR-01 (ketiga matriks terisi minimal 1 baris dengan `module` tidak kosong). Mengembalikan **422 `BASELINE_INCOMPLETE`** bila belum lengkap, atau **409 `BASELINE_ALREADY_APPROVED`** bila sudah disetujui.
- `POST /api/v1/projects/{projectId}/baselines/revisions`: buat revisi versi `N+1` berstatus `DRAFT` dengan menyalin baris matriks dari versi `APPROVED` terbaru. Mengembalikan **409 `BASELINE_DRAFT_EXISTS`** bila masih ada draf aktif.
- `POST /api/v1/projects/{projectId}/planned-date`: simpan tanggal rencana dan hitung tenggat hari kerja H-1.
- `GET /api/v1/projects/{projectId}/audit-logs`: baca catatan jejak audit perubahan baseline (`action`, `result`, `from`, `to`, `limit`).

## Penyiapan Basis Data & Menjalankan

```powershell
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm install
npm run build
php artisan serve
```

> **Catatan Migrasi UUID v7:** Karena migration lama (`2026_11_09_*`) ikut diubah langsung ke skema UUID v7, basis data lokal lama **wajib** di-reset dengan `php artisan migrate:fresh --seed`.

Variabel `.env` penting:
- `E3_VERSION=0.5.0`: versi layanan yang dicatat pada kolom `service_version` di `audit_logs` dan dikembalikan oleh `GET /api/health`.
- `E3_JSON_FALLBACK=false`: secara bawaan nonaktif agar kegagalan koneksi MySQL langsung terlihat sebagai galat (HTTP 500). Bila diaktifkan (`true`) untuk demo darurat, respons menambahkan header `X-Data-Source: fallback-json`.
- `F1_MODE`, `D1_MODE`, `F2_MODE`: atur ke `mock` atau `real` sesuai kebutuhan integrasi lintas modul. **Demo dan presentasi memakai `F1_MODE=real`**; mode `mock` hanya untuk pengembangan lokal dan pengujian otomatis.
- `MOCK_ROLE=PM`: peran default yang digunakan pada mode `mock` untuk pemeriksaan matriks hak akses.

## Simulator Pengujian Dimatikan

Bar dan endpoint `baselines/simulator-mode` sudah dihapus karena sebelumnya memungkinkan status `APPROVED` tanpa memeriksa kelengkapan matriks (BR-01) dan penguncian versi (BR-02). Seluruh perubahan status kini melewati validasi nyata di backend terhadap tabel `baselines` dan `baseline_matrix_rows`.

## Tes & Lint Kontrak

Pastikan aset Vite sudah dibangun (`npm ci && npm run build`) sebelum menjalankan `php artisan test`, agar tes halaman Blade tidak gagal karena `ViteManifestNotFoundException`.

```powershell
npm run build
php artisan test
npx @redocly/cli lint openapi.yaml
```
