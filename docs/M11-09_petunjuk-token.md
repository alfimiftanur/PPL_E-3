# Cara memperoleh token E-3 untuk uji kontrak (M11-09)

Status: uji mandiri berhasil pada 14 Desember 2026; menunggu persetujuan metode B, distribusi kepada mitra dan uji ulang Alfi. Kontrak: OpenAPI E-3 v0.5.3, branch dev, repo alfimiftanur/PPL_E-3. Server: https://e3.tubes.my.id.

## Cara akses yang diusulkan: B — token per sesi
F-1 integrasi berada pada jaringan privat Tailscale. Untuk pengujian Minggu 11, PIC E-3 (Ananda) memperoleh JWT F-1 dari `POST http://127.0.0.1:4100/auth/login` pada komputer server integrasi, menggunakan akun uji `pm.uji` (PM, sesuai kebutuhan pengujian revisi). Untuk uji baca gunakan akun dengan `plan.read` yang disetujui Alfi; jangan menggunakan akun administrator. Konsumen meminta token kepada Ananda lewat pesan pribadi saat sesi uji. Alasan: tidak perlu membuka akses F-1 ke internet, membagikan shared secret, atau mengubah konfigurasi Tailscale. Cara A dapat dipertimbangkan kemudian dengan persetujuan dan pembatasan akses jaringan.

Token berlaku sekitar satu jam berdasarkan uji mandiri 14 Desember 2026: waktu pengamatan 22:06:59 WIB, `exp` 23:06:58 WIB (tersisa 59 menit 59 detik). Waktu kedaluwarsa setiap token mengikuti klaim `exp`; contoh tersebut bukan token untuk sesi berikutnya. Jika kedaluwarsa, minta token baru. Password akun uji tidak dicantumkan di petunjuk. Jangan mengirim token ke grup, repo, laporan, screenshot, atau log; hapus setelah sesi. Jangan gunakan token PM di luar data fiktif dan skenario yang disepakati.

## Untuk penguji E-4, E-5, D-3 dan Alfi (Windows PowerShell)
1. Minta token sesi kepada Ananda secara pribadi. Pastikan waktu uji dan akun/role disepakati.
2. Dari root repository, jalankan `.\docs\Uji-M11-09.ps1 -Mode Token` menggunakan PowerShell (atau dari folder `docs`, jalankan `.\Uji-M11-09.ps1 -Mode Token`); masukkan token saat prompt tersembunyi. Atau jalankan contoh di bawah secara interaktif.
3. Pastikan kedua endpoint mengembalikan HTTP 200. Simpan bukti respons tanpa token; catat waktu WIB, SHA produsen dan konsumen, serta correlation ID.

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

HTTP 401: periksa kedaluwarsa atau minta token baru; HTTP 403: periksa izin `plan.read`; HTTP 503: hubungi Ananda untuk memeriksa pemasok. Jangan mengganti dengan mock tanpa mencatat lingkungan pengujian.

## Penerimaan
Alfi menjalankan petunjuk secara mandiri setelah memperoleh token sesi dan mendapatkan HTTP 200 pada kedua endpoint. Catat bukti `M11-09_uji-server-200.png` serta hasil uji ulang Alfi. Kirim petunjuk ke E-4, E-5, D-3. Uji mandiri Ananda berhasil (HTTP 200 pada kedua endpoint dan HTTP 401 tanpa JWT). Tiket belum selesai sebelum review Alfi dan distribusi petunjuk tercatat.
