# API & Web E-3 (Laravel) - Modul Analisis, Baseline, dan Perencanaan Proyek

Kelompok E-3, capstone ERP PT. Anaheim Nimbus Universal. Kontrak API ada di `openapi.yaml` (OpenAPI 3.0.3, **v0.5.4**).
Implementasi menggunakan Laravel 13 (PHP 8.4) dengan basis data **MySQL** sebagai sumber utama state dan jejak audit, serta **Tailwind CSS v4 + Vite 7** untuk antarmuka web. Seluruh data contoh bersifat fiktif.

- **Server bersama (staging/demo)**: `https://e3.tubes.my.id` (automatic deployment ke Azure melalui GitHub Actions setiap merge/push ke branch `dev` yang lulus CI).
- **Lokal**: `http://localhost:8000` (`php artisan serve`).

## Operasi Utama & Alur API

Seluruh endpoint di bawah `/api/v1/projects/{projectId}/...` dilindungi autentikasi Bearer JWT F-1 (atau sesi login web dengan `X-CSRF-TOKEN` pada `F1_MODE=real`, serta `MOCK_TOKEN` pada `F1_MODE=mock`), pemeriksaan hak akses peran, dan pelacakan korelasi melalui header `X-Request-Id` maupun `X-Correlation-Id`.

- `GET /api/health`: endpoint kesehatan publik (tanpa token) mengembalikan `{status, service, version}`.
- `GET /api/v1/projects/{projectId}/execution-readiness` (API-K-E3-01, FTR-K-E3-10): status kesiapan eksekusi (MoM kickoff `COMPLETED`) beserta `baselineId` dan `baselineVersion` versi `APPROVED` terbaru untuk modul **E-4**.
- `GET /api/v1/projects/{projectId}/planning-references` (API-K-E3-02, FTR-K-E3-04 & FTR-K-E3-05): ID baseline `APPROVED` terbaru, `baselineItems`, `planId`, dan `targetProgress` untuk modul **E-5** dan **D-3**.
- `GET /api/v1/projects/{projectId}/overview`: ringkasan state perencanaan proyek langsung dari MySQL.
- `POST / DELETE /api/v1/projects/{projectId}/initial-analysis`: pencatatan dan pengosongan analisis awal proyek (`ENT-K-E3-01`).
- `POST /api/v1/projects/{projectId}/baselines`: simpan matriks baseline versi `DRAFT` aktif. Mengembalikan **409 `BASELINE_LOCKED`** bila versi terbaru sudah `APPROVED`. Input `complexity` dari PM diabaikan sejak `v0.5.3`.
- `POST /api/v1/projects/{projectId}/baselines/approve`: setujui baseline bila memenuhi BR-01 (ketiga matriks terisi minimal 1 baris dengan `module` tidak kosong). Mengembalikan **422 `BASELINE_INCOMPLETE`** bila belum lengkap, atau **409 `BASELINE_ALREADY_APPROVED`** bila sudah disetujui.
- `POST /api/v1/projects/{projectId}/baselines/revisions`: buat revisi versi `N+1` berstatus `DRAFT` dengan menyalin baris matriks dari versi `APPROVED` terbaru; mendukung body opsional `{changeRequestId, reason}` untuk revisi Change Request **E-5** (`reason` wajib bila `changeRequestId` diisi). Mengembalikan **409 `BASELINE_DRAFT_EXISTS`** bila masih ada draf aktif.
- `POST /api/v1/projects/{projectId}/planned-date`: simpan tanggal rencana dan hitung tenggat hari kerja H-1.
- `POST /api/v1/projects/{projectId}/project-plan-detail`: simpan 4 bagian Project Plan (Scope, Deliverable, Timeline, Roadmap) setelah baseline `APPROVED`.
- `POST /api/v1/projects/{projectId}/technical-plan`: simpan estimasi jam kerja oleh TL (`estimate.write`) pada deliverable baseline `APPROVED`. Kompleksitas diturunkan otomatis dari estimasi jam (1 hari kerja = 8 jam: `<= 8` `LOW`, `<= 24` `MEDIUM`, `<= 40` `MEDIUM_HIGH`, `> 40` `HIGH`, `null` = Belum dinilai).
- `POST /api/v1/projects/{projectId}/resource-matrix`: simpan alokasi peran proyek dengan data dummy sesuai keputusan mitra (Q-01).
- `POST /api/v1/projects/{projectId}/kickoff-agenda`: simpan agenda dan materi kickoff proyek.
- `POST /api/v1/projects/{projectId}/mom-kickoff`: simpan progres MoM, persetujuan stakeholder, dan penetapan selesai. Menolak **422 `MOM_INCOMPLETE`** bila persetujuan belum lengkap, serta mengunci kickoff selesai dengan **409 `KICKOFF_ALREADY_COMPLETED`**.
- `GET /api/v1/projects/{projectId}/audit-logs`: baca catatan jejak audit kekal (`action`, `result`, `from`, `to`, `limit`).

## Halaman Web & Hak Akses

Antarmuka web tersedia di `/login` dan 11 halaman di bawah `/projects/*`:
- `initial-analysis`, `baseline-setup`, `planned-date`, `baseline-review`, `overview` (`plan.read` / `plan.write` PM)
- `technical-plan` (`estimate.read` / `estimate.write` khusus TL)
- `resource-matrix` (`resource.read` / `resource.write` PM dan TL)
- `raci-matrix` (`raci.read`, tetap sesuai SOP dan read-only)
- `kickoff-agenda`, `mom-kickoff` (`kickoff.*` / `mom.*`; `EMPLOYEE` hanya dapat membaca RACI dan Agenda Kickoff)
- `audit-log` (`audit.read`: PM, ADMIN, COO, CTO)

Navigasi menu mempertahankan parameter `?projectId=` aktif dan menampilkan identitas proyek aktif di header.

## Data Proyek Fiktif (Seeder)

- `01924b1e-7f32-7a81-9b12-45e8a1234567`: proyek bawaan dengan baseline `APPROVED` dan kickoff `COMPLETED` (`readyForExecution: true`).
- `01924b1e-7f32-7a81-9b12-45e8a1234002`: proyek kedua (selaras dengan D-1) dengan baseline `DRAFT`.
- `01924b1e-7f32-7a81-9b12-45e8a1234568`: ID tidak terdaftar untuk skenario uji `404 PROJECT_NOT_FOUND`.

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

> **Catatan Migrasi UUID v7:** Karena migration awal (`2026_11_09_*`) memakai skema UUID v7, basis data lokal lama **wajib** di-reset dengan `php artisan migrate:fresh --seed`.

Variabel `.env` penting:
- `E3_VERSION=0.5.4`: versi layanan yang dicatat pada kolom `service_version` di `audit_logs` dan dikembalikan oleh `GET /api/health`.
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
