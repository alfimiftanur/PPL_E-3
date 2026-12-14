param([ValidateSet('Login','Token')][string]$Mode = 'Login')
$ErrorActionPreference = 'Stop'
$base = 'https://e3.tubes.my.id'
$id = '01924b1e-7f32-7a81-9b12-45e8a1234567'
$cid = 'ananda-m11-09-' + [guid]::NewGuid().ToString('N')
try {
    if ($Mode -eq 'Login') {
        $account = Read-Host 'Akun uji F-1 (Enter = pm.uji)'
        if (-not $account) { $account = 'pm.uji' }
        $sec = Read-Host 'Password akun uji F-1' -AsSecureString
        $plain = [System.Net.NetworkCredential]::new('', $sec).Password
        try {
            $body = @{emailOrUsername=$account; password=$plain} | ConvertTo-Json -Compress
            $login = Invoke-RestMethod -Uri 'http://127.0.0.1:4100/auth/login' -Method Post -ContentType 'application/json' -Body $body -MaximumRedirection 0 -TimeoutSec 20
            $token = $login.accessToken
        } catch { throw 'Login F-1 gagal. Periksa akun dan layanan port 4100 secara lokal.' }
        finally { Remove-Variable plain,sec,body,login -ErrorAction SilentlyContinue }
    } else {
        $sec = Read-Host 'JWT sesi dari Ananda' -AsSecureString
        $token = [System.Net.NetworkCredential]::new('', $sec).Password
        Remove-Variable sec -ErrorAction SilentlyContinue
    }
    if (-not $token -or $token -notmatch '^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$') { throw 'JWT tidak tersedia atau format tidak valid.' }
    Write-Host 'Token tersedia (nilai disembunyikan).'
    $payload = $token.Split('.')[1].Replace('-','+').Replace('_','/')
    $payload += '=' * ((4 - $payload.Length % 4) % 4)
    $claims = [Text.Encoding]::UTF8.GetString([Convert]::FromBase64String($payload)) | ConvertFrom-Json
    if ($claims.exp) { Write-Host ('Exp lokal: ' + [DateTimeOffset]::FromUnixTimeSeconds([long]$claims.exp).ToLocalTime().ToString('yyyy-MM-dd HH:mm:ss zzz')) }
    Write-Host ('Waktu: ' + (Get-Date -Format 'yyyy-MM-dd HH:mm:ss zzz'))
    $results = @()
    foreach ($ep in @('planning-references','execution-readiness')) {
        $h = @{Authorization="Bearer $token"; 'X-Correlation-Id'="$cid-$ep"; Accept='application/json'}
        $status = 0; $data = $null
        try {
            $r = Invoke-WebRequest -UseBasicParsing -Uri "$base/api/v1/projects/$id/$ep" -Headers $h -MaximumRedirection 0 -TimeoutSec 30
            $status = [int]$r.StatusCode
            try { $data = $r.Content | ConvertFrom-Json } catch {}
        } catch { if ($_.Exception.Response) { $status = [int]$_.Exception.Response.StatusCode } }
        $summary = [ordered]@{endpoint=$ep; http=$status; correlationId="$cid-$ep"; projectId=$null; baselineId=$null; baselineVersion=$null; readyForExecution=$null; approvedAt=$null}
        if ($data) { foreach ($k in @('projectId','baselineId','baselineVersion','readyForExecution','approvedAt')) { $summary[$k] = $data.$k } }
        [pscustomobject]$summary | Format-List | Out-Host
        $results += $status
    }
    if (@($results | Where-Object { $_ -ne 200 }).Count -eq 0) { Write-Host 'HTTP 200 pada kedua endpoint. Lanjutkan review dan pemeriksaan kontrak.' } else { Write-Host 'Belum lulus: ada respons selain 200 (0 = koneksi/timeout).' }
    if ($Mode -eq 'Login') {
        $copy = Read-Host 'Salin JWT ke clipboard untuk penguji yang berwenang via pesan pribadi? (y/N)'
        if ($copy -eq 'y') { Set-Clipboard -Value $token; Write-Host 'JWT disalin. Kirim pribadi, lalu bersihkan clipboard dengan Set-Clipboard -Value " ". Jangan screenshot token.' }
    }
} finally { Remove-Variable token,h,claims,payload,r,data -ErrorAction SilentlyContinue }
