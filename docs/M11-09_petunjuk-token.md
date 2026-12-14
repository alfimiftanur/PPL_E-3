# Cara memperoleh token E-3 untuk uji kontrak (M11-09)

Status: uji mandiri berhasil pada 14 Desember 2026; bukti commit `8650041` telah diperiksa Alfi dan metode B disetujui dengan ketentuan akses di bawah. Uji ulang independen Alfi dan distribusi petunjuk kepada mitra masih menunggu. Kontrak: OpenAPI E-3 v0.5.3, branch dev, repo alfimiftanur/PPL_E-3. Server: https://e3.tubes.my.id.

## Metode B — token per sesi (disetujui 14 Desember 2026)

F-1 integrasi berada pada jaringan privat Tailscale. PIC E-3 (Ananda) memperoleh JWT F-1 melalui `POST http://127.0.0.1:4100/auth/login` pada komputer server integrasi. Penguji berwenang meminta JWT melalui chat pribadi saat sesi pengujian. Cara ini tidak membutuhkan pembukaan F-1 ke publik atau pembagian shared secret.

| Penguji | Akun uji | Ketentuan |
|---|---|---|
| E-4 dan D-3 | `amaliyah.tl` (TL) | Akses baca `plan.read`; tidak menggunakan akun PM |
| Alfi (uji ulang M11-09) | `amaliyah.tl` (TL) | Uji kedua endpoint GET secara mandiri |
| E-5 | `pm.uji` (PM) hanya untuk skenario revisi CR | Uji baca menggunakan akun dengan `plan.read` dan hak minimum; konfirmasikan akun uji baca E-5 kepada Alfi. Tidak memberikan token PM untuk sesi baca saja. |

Akun PM untuk pemeriksaan login saat gladi demo merupakan kebutuhan internal E-3, bukan izin membagikan token PM kepada konsumen baca.

Token berlaku sekitar satu jam berdasarkan uji mandiri 14 Desember 2026: waktu pengamatan 22:06:59 WIB, `exp` 23:06:58 WIB (tersisa 59 menit 59 detik). Masa berlaku setiap token mengikuti klaim `exp`; jika kedaluwarsa, minta token baru.

- JWT hanya dikirim melalui chat pribadi kepada penguji yang berwenang; tidak ke grup, repository, screenshot, laporan, atau log.
- Jangan membagikan password atau secret. Hapus JWT setelah sesi dan bersihkan clipboard bila digunakan.
- Catat setiap pemberian token di `bukti/minggu11/INDEKS.md`: penerima (nama/PIC dan kelompok), waktu WIB, akun yang digunakan, serta masa berlaku bila diketahui. Catat ulang jika JWT diterbitkan ulang. Jangan mencantumkan nilai JWT.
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
3. Untuk uji ulang M11-09, pastikan kedua endpoint mengembalikan HTTP 200. Untuk uji kontrak mitra, ikuti kasus yang menjadi tanggung jawab kelompok. Simpan bukti tanpa JWT, catat waktu WIB, SHA produsen dan konsumen, serta correlation ID.

```powershell
$secure = Read-Host 'JWT F-1 dari Ananda' -AsSecureString
$token = [System.Net.NetworkCredential]::new('', $secure).Password
$id = '01924b1e-7f32-7a81-9b12-45e8a1234567'
$base = "https://e3.tubes.my.id/api/v1/projects/$id"
foreach ($ep in @('planning-references','execution-readiness')) {
    $h = @{Authorization="Bearer $token"; 'X-Correlation-Id'="ananda-m11-09-$ep-$([guid]::NewGuid().ToString('N'))"; Accept='application/json'}
    $r = Invoke-WebRequest -UseBasicParsing -Uri "$base/$ep" -Headers $h -MaximumRedirection 0 -TimeoutSec 30
    "${ep}: HTTP $($r.StatusCode)"
    $r.Content
}
Remove-Variable token,secure,h -ErrorAction SilentlyContinue
```

HTTP 401: periksa kedaluwarsa atau minta token baru; HTTP 403: periksa izin `plan.read`; HTTP 503: hubungi Ananda untuk memeriksa pemasok. Jangan beralih ke mode mock.

## Penerimaan

Alfi telah memeriksa bukti uji mandiri pada commit `8650041` dan menyetujui metode B dengan pembatasan akun dan pencatatan distribusi. Alfi masih perlu melakukan uji ulang secara mandiri menggunakan JWT `amaliyah.tl`, dengan HTTP 200 pada kedua endpoint. Catat pemberian token dan hasil uji ulang. Setelah uji ulang, distribusikan petunjuk kepada E-4, E-5, dan D-3. Ajukan PR branch bukti ke `dev` untuk review; jangan merge sendiri. Tiket belum dinyatakan selesai sebelum uji ulang dan distribusi tercatat serta review akhir oleh ketua.
