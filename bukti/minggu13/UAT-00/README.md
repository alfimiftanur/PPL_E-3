# UAT-00 · Migrasi pemasok E-3, Minggu 13

Ananda Rizky Maulana · 233040058 · 29–30 Desember 2026 · WIB (UTC+7)

**Hasil API proyek 202601 lulus.** Kedua respons proyek identik dengan acuan 23 Desember pada dua sesi. E-3 menolak token tidak valid dengan HTTP 401. Pemilih proyek menampilkan sumber D-1 dan Ringkasan Data menampilkan PM Uji. Ada dua catatan terkait tampilan PDF dan akses proyek demo.

## Lingkup dan versi

Server [E-3](https://e3.tubes.my.id) memakai branch `dev`, commit `76695c4d37daba4e342cab2a5497add08fa4cc6e`, aplikasi dan OpenAPI 0.5.5. Proyek uji `01924b1e-7f32-7a81-9b12-45e8a1234567` menggunakan baseline `01a27f1a-2f55-70d4-a4a9-a0410cc7f631`, versi 1.

| Layanan | Alamat aktif pada 30 Desember 11.40.44 | Timeout | Versi yang dilaporkan tim pemasok |
|---|---|---:|---|
| F-1 | https://ppl-f-13948.containers.snapdeploy.app | 15 dtk | 1ef3383aa55d1cdd53eeb702894d0013fe76ae6b, aplikasi 0.9.2, OpenAPI 0.9.0 |
| F-2 | https://ppl-f2-sdm.onrender.com/api/v1 | 10 dtk | eaa67b07717890540cb1b2c78c448be25618bdae, OpenAPI 1.3.0 |
| D-1 | https://d1-project-intake.vercel.app/api/v1 | 10 dtk | 40c2e88 saat pembandingan, 0ce11d0 pada pemberitahuan proyek demo. OpenAPI 0.3.0 dilaporkan untuk 40c2e88 |

Ketiga layanan menggunakan mode real. SHA pemasok mengacu pada konfirmasi tim masing-masing. Pemeriksaan Laravel menunjukkan alamat dan timeout aktif. Status layanan lokal MSI selama uji ulang tidak tercatat.

## Kronologi

| Waktu WIB | Peristiwa |
|---|---|
| 29 Des 23.42.44 | Satu token hasil login baru diterima F-1, ditolak D-1 dan F-2. Perpindahan ditahan. |
| 29 Des 23.50.30 dan 30 Des 00.40.56 | Verifier lokal E-3 menerima token hasil login baru pada masing-masing sesi. |
| 30 Des 11.16.00–11.16.45 | Setelah D-1 mengonfirmasi penyesuaian dan redeploy, satu token baru diterima F-1, D-1, F-2 dan verifier E-3. |
| 11.19.17 | Cadangan database dan konfigurasi terverifikasi. |
| 11.21.06–11.21.49 | Perpindahan tiga pemasok. Hanya container PHP dibuat ulang. |
| 11.22.52 dan 11.44.09 | Kedua sesi pengujian API lulus. |
| 11.47.38 | Uji negatif lulus. HTTP 401 sesuai harapan. |

## Bukti dan catatan

- [Perbandingan D-1 dan hasil autentikasi](UAT-00a_pramigrasi.md) · [Uji satu JWT](UAT-00b_satu-jwt.tsv) · [Aktivasi server](UAT-00c_migrasi.md)
- [Dua sesi UAT](UAT-00d_api.tsv) · [Acuan 23 Desember](../../minggu12/UAT-00/ulang-pasca-PR63/) · [Uji token tidak valid](UAT-00l_invalid-token-401.txt)
- [Pemilih proyek D-1](UAT-00g_pemilih-proyek-D1.png) menampilkan proyek 202604 dengan sumber D-1. Berdasarkan pemeriksaan log audit, tiga proyek tercatat otomatis di E-3 selama pemeriksaan pemilih proyek pada 30 Desember 2026. Pencatatan tersebut merupakan perilaku normal aplikasi. Halaman Analisis Awal proyek 202604 sempat terbuka dan masih menunjukkan status “Belum dicatat”.

  | Kode proyek | Waktu pencatatan (WIB) | Aksi audit | Hasil |
  |---|---|---|---|
  | 202602 | 11.27.42 | `REGISTER_PROJECT` | BERHASIL |
  | 202603 | 11.27.51 | `REGISTER_PROJECT` | BERHASIL |
  | 202604 | 11.28.41 | `REGISTER_PROJECT` | BERHASIL |

  Hasil perbandingan backup database pukul 11.19 dan 14.54 WIB menunjukkan jumlah baris tabel `projects` bertambah dari 5 menjadi 8, sesuai dengan tiga pencatatan otomatis tersebut.
- [Analisis Awal 4567](UAT-00h_analisis-awal-4567.png) menunjukkan PT Maju Jaya, Account Manager dan REGISTERED. [Ringkasan Data](UAT-00i_ringkasan-data-4567.png) menunjukkan PM Uji (Project Manager) dan sumber F-2. [Uji ulang tampilan](UAT-00k_uji-ulang-4567.png).
- [Tampilan cetak](UAT-00j_project-plan-4567.png) dan [PDF asli](UAT-00j_project-plan-4567.pdf) memuat PT Maju Jaya dan baseline v1.0. Kolom “Disahkan Oleh” memuat jabatan Project Manager. Nama PM Uji tidak tercetak. Peran pengesah dan identitas PM proyek perlu dibedakan saat menilai temuan ini.

Rekap teks dan tabel disusun dari keluaran terminal. Gambar dikonversi ke PNG dengan bagian taskbar dipangkas. File cadangan, konfigurasi, kredensial dan skrip operasional tidak disertakan.

## Backup dan verifikasi prademo 30 Desember 2026

### Backup database pukul 19.00 WIB

Backup otomatis dilakukan sebelum pelaksanaan demo untuk menyediakan
cadangan data E-3 apabila diperlukan pemulihan.

| Pemeriksaan | Hasil |
|---|---|
| Waktu | 30 Desember 2026, 19.00.00 WIB |
| Nama arsip | `ppl_e3_pre-reset_20261230-120000.sql.gz` |
| Ukuran | 24.120 byte |
| Jumlah tabel | 15/15 |
| Integritas gzip | LULUS |
| Pengujian restore | Belum dilakukan |

SHA-256 arsip:

`4f97424cd9922b41ae8a0e15b3cc266dc9019dddc2efd955a93cf771e9f8d7bd`

Arsip disimpan secara privat pada VM Azure dan tidak disertakan
dalam repository karena mengandung data sesi pengguna.

### Verifikasi layanan pukul 19.32 WIB

Pemeriksaan konektivitas dilakukan dari VM Azure E-3.

| Layanan | HTTP | Waktu respons | Hasil |
|---|---:|---:|---|
| E-3 Azure | 200 | 0,081 detik | LULUS |
| F-1 SnapDeploy | 401 | 0,520 detik | LULUS |
| F-2 Render | 401 | 0,129 detik | LULUS |
| D-1 Vercel | 200 | 3,521 detik | LULUS |

Respons HTTP 401 pada F-1 dan F-2 sesuai dengan hasil yang
diharapkan untuk akses endpoint terproteksi tanpa autentikasi.

Login akun uji `pm.uji` melalui F-1 SnapDeploy berhasil
pada pukul 19.32.53 WIB.

| Endpoint E-3 | HTTP | Correlation ID | Hasil |
|---|---:|---|---|
| `/api/health` | 200 | `e3-m13-09ecc99f4f697280be5c` | Versi 0.5.5 |
| `execution-readiness` | 200 | `e3-m13-0cd35603fb2b48770197` | JSON identik |
| `planning-references` | 200 | `e3-m13-386167e19f0ba8c780ff` | JSON identik |

Seluruh correlation ID permintaan dan balasan E-3 sesuai.
Kedua respons proyek 202601 (...4567) identik dengan acuan
23 Desember 2026. Baseline tetap menggunakan versi 1.

### Kondisi server setelah deployment PR #76

PR #76 yang memuat bukti pengujian Minggu 13 telah digabungkan
ke branch `dev` dan berhasil melalui deployment otomatis.

| Pemeriksaan | Hasil |
|---|---|
| Commit sebelumnya | `76695c4` |
| Commit deployment | `9493aeeda179c4ef25b9a6e8d10e291f891273f5` |
| Deployment berhasil | 30 Desember 2026, 21.50.29 WIB |
| Deployment selesai | 30 Desember 2026, 21.50.30 WIB |
| Perubahan di luar folder bukti | Tidak ada |
| Image PHP | `ppl-e3-php:9493aee` |
| Image Web | `ppl-e3-web:9493aee` |
| Status PHP dan Web | Running, restart 0 |
| Health | HTTP 200 |
| Versi aplikasi | 0.5.5 |

Pemeriksaan lanjutan dilakukan pada 31 Desember 2026
pukul 00.36.35 WIB. Repository server berada pada commit
yang sama dengan `origin/dev`.

Jurnal deployment mencatat pemeriksaan `php artisan migrate:status`,
`Deployment successful`, `Deployment check completed`, dan
`Deactivated successfully`. Tidak ditemukan perintah eksekusi
migrasi maupun seeding dalam hasil penyaringan jurnal deployment.

Respons health saat pemeriksaan lanjutan:

```json
{"status":"ok","service":"e3-project-baseline","version":"0.5.5"}
```
