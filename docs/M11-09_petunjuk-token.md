# Cara memperoleh token E-3 untuk uji kontrak (M11-09)

Status: uji mandiri dan uji ulang independen Alfi telah lulus pada 14 Desember 2026. Bukti uji mandiri pada commit `8650041` telah diperiksa Alfi dan metode B disetujui dengan ketentuan akses di bawah. Hasil uji ulang independen dan log pemberian token tercatat pada commit `b9dedb6` di branch `docs/bukti-minggu11`. Distribusi petunjuk kepada mitra menunggu finalisasi dan merge Pull Request.

Kontrak: OpenAPI E-3 v0.5.3, branch dev, repo alfimiftanur/PPL_E-3.

Server: https://e3.tubes.my.id.

## Metode B — token per sesi (disetujui 14 Desember 2026)

F-1 integrasi berada pada jaringan privat Tailscale. PIC E-3 (Ananda) memperoleh JWT F-1 melalui `POST http://127.0.0.1:4100/auth/login` pada komputer server integrasi. Penguji berwenang meminta JWT melalui chat pribadi saat sesi pengujian. Cara ini tidak membutuhkan pembukaan F-1 ke publik atau pembagian shared secret.

| Penguji | Akun uji | Ketentuan |
|---|---|---|
| E-4 dan D-3 | `amaliyah.tl` (TL) | Akses baca `plan.read`; tidak menggunakan akun PM |
| Alfi (uji ulang M11-09) | `amaliyah.tl` (TL) | Uji kedua endpoint GET secara mandiri; telah lulus |
| E-5 | `pm.uji` (PM) hanya untuk skenario revisi CR | Uji baca menggunakan akun dengan `plan.read` dan hak minimum; konfirmasikan akun uji baca E-5 kepada Alfi. Tidak memberikan token PM untuk sesi baca saja. |

Akun PM untuk pemeriksaan login saat gladi demo merupakan kebutuhan internal E-3, bukan izin membagikan token PM kepada konsumen baca.

Token berlaku sekitar satu jam berdasarkan uji mandiri 14 Desember 2026: waktu pengamatan 22:06:59 WIB, `exp` 23:06:58 WIB (tersisa 59 menit 59 detik). Masa berlaku setiap token mengikuti klaim `exp`; jika kedaluwarsa, minta token baru.

- JWT hanya dikirim melalui chat pribadi kepada penguji yang berwenang; tidak ke grup, repository, screenshot, laporan, atau log.
- Jangan membagikan password atau secret. Hapus JWT setelah sesi dan bersihkan clipboard bila digunakan.
- Catat setiap pemberian token di `bukti/minggu11/INDEKS.md`: penerima (nama/PIC dan kelompok), waktu WIB, akun yang digunakan, waktu kedaluwarsa jika diketahui, serta keperluan pengujian. Catat ulang jika JWT diterbitkan ulang. Jangan mencantumkan nilai JWT.
- Batasi penggunaan token pada data uji fiktif dan skenario yang disepakati.

## Ketersediaan layanan dan jadwal

- Azure menjalankan E-3, sedangkan F-1, F-2, dan D-1 berjalan pada server integrasi lokal yang tidak tersedia 24/7.
- Jadwal pengujian E-4, E-5, dan D-3 dikoordinasikan melalui Aditya. PIC server (Ananda) mengaktifkan serta memeriksa layanan pemasok 15–30 menit sebelum sesi; JWT diterbitkan dan diberikan sesuai kesiapan penguji pada jadwal tersebut.
- Pengujian tetap dalam mode `real`, bukan `mock`. Jika pemasok belum tersedia, koordinasikan ulang waktu pengujian dan catat kendala.
- Pada hari demo, layanan pemasok harus aktif sebelum demo dimulai. Login `pm.uji` diperiksa saat gladi. Alfi menyiapkan demo lokal mode `real` sebagai cadangan.
- E-4 dapat menggunakan E-3 lokal tanpa menunggu jadwal server bersama, selama layanan pemasok mode `real` yang diperlukan tersedia di lingkungan lokal mereka.

## Untuk penguji E-4, E-5, D-3 dan Alfi (Windows PowerShell)

1. Koordinasikan jadwal melalui Aditya untuk server bersama. Tunggu konfirmasi layanan aktif dan minta token sesi yang sesuai hak akses kepada Ananda melalui chat pribadi.
2. Dari root repository, jalankan `.\docs\Uji-M11-09.ps1 -Mode Token` (atau dari folder `docs`, jalankan `.\Uji-M11-09.ps1 -Mode Token`); masukkan token pada prompt tersembunyi. Atau jalankan contoh interaktif berikut. Untuk PIC yang menerbitkan JWT melalui `-Mode Login`, ketik akun yang sesuai secara eksplisit; jangan menekan Enter untuk menerima default `pm.uji` pada sesi baca.
3. Untuk pemeriksaan akses M11-09, pastikan kedua endpoint mengembalikan HTTP 200. Untuk uji kontrak mitra, ikuti kasus yang menjadi tanggung jawab kelompok. Simpan bukti tanpa JWT, catat waktu WIB, SHA produsen dan konsumen, serta correlation ID.

```powershell
$secure = Read-Host 'JWT F-1 dari Ananda' -AsSecureString
$token = [System.Net.NetworkCredential]::new('', $secure).Password
$id = '01924b1e-7f32-7a81-9b12-45e8a1234567'
$base = "https://e3.tubes.my.id/api/v1/projects/$id"

try {
    foreach ($ep in @('planning-references','execution-readiness')) {
        $h = @{
            Authorization = "Bearer $token"
            'X-Correlation-Id' = "m11-09-$ep-$([guid]::NewGuid().ToString('N'))"
            Accept = 'application/json'
        }

        $r = Invoke-WebRequest -UseBasicParsing `
            -Uri "$base/$ep" `
            -Headers $h `
            -MaximumRedirection 0 `
            -TimeoutSec 30

        "${ep}: HTTP $($r.StatusCode)"
        $r.Content
    }
}
finally {
    Remove-Variable token,secure,h -ErrorAction SilentlyContinue
}
```

### Penanganan kendala

| Kondisi | Tindakan |
|---|---|
| HTTP 401 | Periksa masa berlaku token atau minta token baru kepada Ananda. |
| HTTP 403 | Periksa kesesuaian akun dan izin `plan.read`. |
| HTTP 503 | Hubungi Ananda untuk memeriksa ketersediaan layanan pemasok. |
| Koneksi gagal atau timeout | Periksa koneksi internet dan konfirmasi ketersediaan server kepada Ananda. |

Jangan beralih ke mode mock untuk menggantikan pengujian integrasi mode real.

## Validasi metode akses

Metode B telah divalidasi melalui pengujian mandiri oleh Ananda menggunakan akun `pm.uji` dan pengujian ulang independen oleh Alfi menggunakan akun `amaliyah.tl`.

| Pemeriksaan | Uji mandiri Ananda | Uji ulang Alfi |
|---|---|---|
| Akun | `pm.uji` (PM) | `amaliyah.tl` (TL) |
| Planning-references | HTTP 200 | HTTP 200 |
| Execution-readiness | HTTP 200 | HTTP 200 |
| Baseline version | 1 | 1 |
| Hasil | Lulus | Lulus |

Pengujian tanpa token pada sesi mandiri menghasilkan HTTP 401 `UNAUTHENTICATED`.

Uji ulang independen oleh Alfi dilaksanakan pada 14 Desember 2026 menggunakan token TL yang diberikan melalui chat pribadi. Hasil uji ulang telah dikonfirmasi oleh Alfi dan dicatat pada review Pull Request.

Dokumentasi hasil pengujian dan metadata pemberian token tersedia pada:

- `bukti/minggu11/INDEKS.md`
- `bukti/minggu11/kontrak/M11-09_hasil-uji-mandiri.md`
- Commit bukti awal: `8650041`.
- Commit pencatatan hasil uji ulang dan pemberian token: `b9dedb6`.

## Penerimaan dan tindak lanjut

Alfi telah memeriksa bukti pengujian mandiri, menyetujui metode B dengan pembatasan akun TL/PM, serta menyatakan uji ulang independen M11-09 lulus dengan HTTP 200 pada kedua endpoint dan baseline version 1 yang konsisten.

Log pemberian token kepada Alfi telah dicatat pada INDEKS.md dengan ID `M11-09-T01`. Pull Request branch `docs/bukti-minggu11` ke `dev` telah diajukan dan menunggu finalisasi oleh ketua.

Setelah finalisasi dan merge Pull Request, petunjuk ini didistribusikan kepada E-4, E-5, dan D-3. Jadwal pengujian bersama dikoordinasikan melalui Aditya.

Setiap distribusi petunjuk dan pemberian token kepada mitra wajib dicatat berdasarkan pelaksanaan aktual pada INDEKS.md.

Status M11-09: pengujian teknis mandiri dan independen telah lulus. Penerimaan akhir menunggu finalisasi Pull Request, distribusi petunjuk kepada mitra, dan persetujuan akhir ketua E-3.
