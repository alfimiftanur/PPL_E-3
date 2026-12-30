# Skenario dan Panduan Eksekusi DEMO-03C — E-3

Pemilik skenario: **Rafi Asmaul Rizal (233040073)**  
Reviewer internal: **Alfi Mifta Nurhakim**  
Base URL E-3: `https://e3.tubes.my.id/api/v1`  
Login F-1 online: `POST https://ppl-f-13948.containers.snapdeploy.app/auth/login` (`{"emailOrUsername":"...","password":"..."}`)

> **Aturan wajib setiap kasus:**
> 1. Catat data **sebelum** (`GET /projects/{projectId}/overview` dengan akun `pm.uji`).
> 2. Kirim permintaan uji & catat respons (beserta `X-Correlation-Id`).
> 3. Catat data **sesudah** (`GET /projects/{projectId}/overview` dengan akun `pm.uji`) dan periksa bahwa data tidak berubah (untuk kasus penolakan).
> 4. Cek `GET /projects/{projectId}/audit-logs` untuk memastikan penolakan tercatat.
> 5. Jangan menyimpan token JWT atau password di repo, bukti, atau grup chat. Samarkan token di tangkapan layar.

---

## Data Uji Acuan

| Data Uji | Nilai |
|---|---|
| Proyek siap | `01924b1e-7f32-7a81-9b12-45e8a1234567` (`REGISTERED`, baseline v1 `APPROVED`) |
| Proyek belum siap | `01924b1e-7f32-7a81-9b12-45e8a1234002` (`UNDER_REVIEW`, `active: false`) |
| Akun ditolak | `dwi.saputra` (`EMPLOYEE`) |
| Akun berwenang | `pm.uji` (`PM`), `yuril.salsabila` (`COO`) |

---

## Kasus A — Akses dan Status Ditolak

| No. | Tindakan | Harapan |
|---|---|---|
| **A1** | `dwi.saputra`: `POST /projects/...4002/baselines/approve` | `403 FORBIDDEN`; status baseline `...4002` sebelum dan sesudah sama |
| **A2** | `pm.uji`: `POST /projects/...4002/initial-analysis` dengan isi lengkap | `422 PROJECT_NOT_READY_FOR_PLANNING`; analisis `...4002` tidak berubah |
| **A3** | *(Setelah PR #74 `BUG-02` masuk `dev`/server)* `yuril.salsabila`: approve baseline proyek yang statusnya bukan `REGISTERED` | `422 PROJECT_NOT_READY_FOR_PLANNING`; baseline tetap `DRAFT` |
| **A4** | `dwi.saputra`: `POST /projects/...4567/kickoff-agenda` | `403`; agenda kickoff tidak berubah |

Penamaan berkas bukti: awali dengan ID langkah, misalnya `A1_overview-sebelum.json`, `A1_employee-approve-403.json` / `A1_employee-approve-403.png`, `A1_overview-sesudah.json`, `A1_audit-logs.json`, dst.

---

## Kasus B — D-1 Tidak Bisa Dihubungi, Lalu Pulih (Di Lokal)

> **Catatan:** Simulasi D-1 mati cukup dijalankan di **lokal**, **jangan di server** bersama. D-1 milik kelompok lain tidak dimatikan; yang diubah hanya alamat D-1 pada `.env` E-3 lokal (`D1_BASE_URL`).

| No. | Tindakan | Harapan |
|---|---|---|
| **B1** | Ambil isi analisis awal `...4567` dari `overview` | Tercatat sebagai data sebelum |
| **B2** | Ananda mengaktifkan simulasi gangguan | — |
| **B3** | `pm.uji` menyimpan analisis awal `...4567` dengan satu kolom diubah | `503 D1_UNREACHABLE`; halaman menampilkan pesan yang jelas; analisis sama dengan `B1` |
| **B4** | Ananda memulihkan alamat D-1 | — |
| **B5** | `pm.uji` menyimpan ulang perubahan yang sama | `200`; perubahan tersimpan |
| **B6** | Cek `audit-logs` `...4567` | Penyimpanan berhasil tercatat sekali, bukan dua kali |

> **Penting:** Kembalikan isi analisis `...4567` ke data `B1` setelah Kasus B selesai agar `DEMO-03A` tidak terganggu.

---

## Kasus C — Data Kosong di Konsumen

| No. | Tindakan | Harapan |
|---|---|---|
| **C1** | `pm.uji`: `GET /projects/...4002/planning-references` | `200` dengan nilai baseline `null` (belum ada baseline `APPROVED`), bukan galat *(pastikan dulu `...4002` di server belum punya baseline `APPROVED`; jika sudah, pakai proyek lain)* |
| **C2** | Minta E-5 membuka proyek `...4002` di aplikasi mereka | E-5 menampilkan "belum ada baseline" atau sejenisnya, bukan pesan galat |
| **C3** | Minta E-4 memanggil `GET /projects/...4002/execution-readiness` (token F-1) dan membuka `...4002` di aplikasi E-4 | `HTTP 200` dengan `readyForExecution: false` dan `completedAt: null` (jika kickoff belum ada, `kickoffId`, `momId`, dan `status` juga `null`; tanpa daftar alasan); E-4 menampilkan status belum siap tanpa error dan **tidak membuat tugas** |

*(Jika E-5 menampilkan galat untuk data kosong, catat sebagai temuan di sisi konsumen pada kartu bug dengan E-5 sebagai pemilik perbaikan.)*
