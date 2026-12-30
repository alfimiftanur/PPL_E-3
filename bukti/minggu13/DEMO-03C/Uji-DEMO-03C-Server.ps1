param(
    [string]$E3Base = 'https://e3.tubes.my.id/api/v1',
    [string]$F1Base = 'https://ppl-f-13948.containers.snapdeploy.app',
    [string]$Project4567 = '01924b1e-7f32-7a81-9b12-45e8a1234567',
    [string]$Project4002 = '01924b1e-7f32-7a81-9b12-45e8a1234002'
)

$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$OutDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$CidPrefix = 'srv-demo03c-' + [guid]::NewGuid().ToString('N').Substring(0, 8)

function Get-F1Token {
    param([string]$Account)
    $mode = Read-Host "Untuk [$Account]: Enter = login F-1 online, atau ketik 'T' = tempel JWT"
    if ($mode -eq 'T' -or $mode -eq 't') {
        $sec = Read-Host "Tempel JWT [$Account]" -AsSecureString
        $tok = [System.Net.NetworkCredential]::new('', $sec).Password
        Remove-Variable sec -ErrorAction SilentlyContinue
        if ([string]::IsNullOrWhiteSpace($tok)) { throw "JWT [$Account] kosong." }
        return $tok.Trim()
    }

    $secPwd = Read-Host "Password F-1 [$Account]" -AsSecureString
    $plain = [System.Net.NetworkCredential]::new('', $secPwd).Password
    Remove-Variable secPwd -ErrorAction SilentlyContinue
    if ([string]::IsNullOrWhiteSpace($plain)) { throw "Password [$Account] kosong." }

    try {
        $body = @{ emailOrUsername = $Account; password = $plain } | ConvertTo-Json -Compress
        $resp = Invoke-RestMethod -Uri "$F1Base/auth/login" -Method Post -ContentType 'application/json' -Body $body -TimeoutSec 60
        if (-not $resp.accessToken) { throw "Login F-1 [$Account] tidak mengembalikan accessToken." }
        Write-Host "Login F-1 [$Account] berhasil (token disembunyikan)." -ForegroundColor Green
        return $resp.accessToken
    } finally {
        Remove-Variable plain, body -ErrorAction SilentlyContinue
    }
}

function Invoke-ApiRaw {
    param(
        [string]$Method = 'GET',
        [string]$Url,
        [string]$Token,
        [string]$CorrelationId,
        [string]$Body = $null
    )
    $headers = @{
        Accept             = 'application/json'
        Authorization      = "Bearer $Token"
        'X-Correlation-Id' = $CorrelationId
    }
    $params = @{
        Uri                = $Url
        Method             = $Method
        Headers            = $headers
        MaximumRedirection = 0
        TimeoutSec         = 60
        UseBasicParsing    = $true
    }
    if ($Body) {
        $params['ContentType'] = 'application/json'
        $params['Body'] = $Body
    }
    try {
        $resp = Invoke-WebRequest @params
        return [pscustomobject]@{
            StatusCode    = [int]$resp.StatusCode
            CorrelationId = $resp.Headers['X-Correlation-Id']
            Body          = $resp.Content
        }
    } catch {
        $exResp = $_.Exception.Response
        if (-not $exResp) { throw "Koneksi ke $Url gagal: $($_.Exception.Message)" }
        $reader = [System.IO.StreamReader]::new($exResp.GetResponseStream())
        $errBody = $reader.ReadToEnd()
        $reader.Dispose()
        return [pscustomobject]@{
            StatusCode    = [int]$exResp.StatusCode
            CorrelationId = $exResp.Headers['X-Correlation-Id']
            Body          = $errBody
        }
    }
}

Write-Host '=== Uji Server DEMO-03C ===' -ForegroundColor Cyan
Write-Host "Membangunkan F-1 ($F1Base)..."
try {
    $null = Invoke-WebRequest -UseBasicParsing -Uri $F1Base -TimeoutSec 45
    Write-Host 'F-1 merespons.' -ForegroundColor Green
} catch {
    Write-Host "Peringatan F-1 ping: $($_.Exception.Message) (lanjut ke login)" -ForegroundColor Yellow
}

$health = Invoke-RestMethod -Uri 'https://e3.tubes.my.id/api/health' -TimeoutSec 15
Write-Host "E-3 Health: $($health.status) | $($health.service) | v$($health.version)" -ForegroundColor Green

$pmToken  = Get-F1Token -Account 'pm.uji'
$empToken = Get-F1Token -Account 'dwi.saputra'

try {
    # 1. Simpan data ...4002 dan ...4567 SEBELUM uji
    $b4002 = Invoke-ApiRaw -Url "$E3Base/projects/$Project4002/overview" -Token $pmToken -CorrelationId "$CidPrefix-before-4002"
    Set-Content (Join-Path $OutDir 'server_4002-overview-sebelum.json') $b4002.Body -Encoding UTF8

    $b4567 = Invoke-ApiRaw -Url "$E3Base/projects/$Project4567/overview" -Token $pmToken -CorrelationId "$CidPrefix-before-4567"
    Set-Content (Join-Path $OutDir 'server_4567-overview-sebelum.json') $b4567.Body -Encoding UTF8
    Write-Host "[1] Overview sebelum disimpan: 4002=$($b4002.StatusCode), 4567=$($b4567.StatusCode)"

    # 2. dwi.saputra: POST baselines/approve ...4002 -> harus 403
    $rA1 = Invoke-ApiRaw -Method 'POST' -Url "$E3Base/projects/$Project4002/baselines/approve" -Token $empToken -CorrelationId "$CidPrefix-a1" -Body '{}'
    Set-Content (Join-Path $OutDir 'server_A1_employee-approve-403.txt') ("HTTP $($rA1.StatusCode)`r`nX-Correlation-Id: $($rA1.CorrelationId)`r`n`r`n$($rA1.Body)") -Encoding UTF8
    Write-Host "[2] dwi.saputra approve 4002 -> HTTP $($rA1.StatusCode) (CID: $($rA1.CorrelationId))"

    # 3. dwi.saputra: POST kickoff-agenda ...4567 -> harus 403
    $a4Body = @{ agendaItems = @(@{ topic = 'Uji akses server DEMO-03C'; presenter = 'Dwi' }) } | ConvertTo-Json -Compress
    $rA4 = Invoke-ApiRaw -Method 'POST' -Url "$E3Base/projects/$Project4567/kickoff-agenda" -Token $empToken -CorrelationId "$CidPrefix-a4" -Body $a4Body
    Set-Content (Join-Path $OutDir 'server_A4_employee-kickoff-403.txt') ("HTTP $($rA4.StatusCode)`r`nX-Correlation-Id: $($rA4.CorrelationId)`r`n`r`n$($rA4.Body)") -Encoding UTF8
    Write-Host "[3] dwi.saputra kickoff 4567 -> HTTP $($rA4.StatusCode) (CID: $($rA4.CorrelationId))"

    # 4. pm.uji: simpan analisis ...4002 -> harus 422 PROJECT_NOT_READY_FOR_PLANNING
    $a2Body = @{
        projectNeed      = 'Uji penolakan status UNDER_REVIEW server DEMO-03C.'
        projectCondition = 'Uji penolakan status UNDER_REVIEW server DEMO-03C.'
    } | ConvertTo-Json -Compress
    $rA2 = Invoke-ApiRaw -Method 'POST' -Url "$E3Base/projects/$Project4002/initial-analysis" -Token $pmToken -CorrelationId "$CidPrefix-a2" -Body $a2Body
    Set-Content (Join-Path $OutDir 'server_A2_pm-initial-analysis-422.txt') ("HTTP $($rA2.StatusCode)`r`nX-Correlation-Id: $($rA2.CorrelationId)`r`n`r`n$($rA2.Body)") -Encoding UTF8
    Write-Host "[4] pm.uji analisis 4002 -> HTTP $($rA2.StatusCode) (CID: $($rA2.CorrelationId))"

    # 5. pm.uji: GET planning-references dan execution-readiness ...4002 -> harus 200 (null & readyForExecution: false)
    $rC1 = Invoke-ApiRaw -Url "$E3Base/projects/$Project4002/planning-references" -Token $pmToken -CorrelationId "$CidPrefix-c1"
    Set-Content (Join-Path $OutDir 'server_C1_planning-references-4002.json') $rC1.Body -Encoding UTF8
    Write-Host "[5a] planning-references 4002 -> HTTP $($rC1.StatusCode) (CID: $($rC1.CorrelationId))"

    $rC3 = Invoke-ApiRaw -Url "$E3Base/projects/$Project4002/execution-readiness" -Token $pmToken -CorrelationId "$CidPrefix-c3"
    Set-Content (Join-Path $OutDir 'server_C3_execution-readiness-4002.json') $rC3.Body -Encoding UTF8
    Write-Host "[5b] execution-readiness 4002 -> HTTP $($rC3.StatusCode) (CID: $($rC3.CorrelationId))"

    # 6. Simpan data SESUDAH uji, bandingkan, dan ambil audit-logs
    $a4002 = Invoke-ApiRaw -Url "$E3Base/projects/$Project4002/overview" -Token $pmToken -CorrelationId "$CidPrefix-after-4002"
    Set-Content (Join-Path $OutDir 'server_4002-overview-sesudah.json') $a4002.Body -Encoding UTF8

    $a4567 = Invoke-ApiRaw -Url "$E3Base/projects/$Project4567/overview" -Token $pmToken -CorrelationId "$CidPrefix-after-4567"
    Set-Content (Join-Path $OutDir 'server_4567-overview-sesudah.json') $a4567.Body -Encoding UTF8

    $same4002 = ($b4002.Body -eq $a4002.Body)
    $same4567 = ($b4567.Body -eq $a4567.Body)
    Write-Host "[6] Data identik: 4002=$same4002, 4567=$same4567" -ForegroundColor Cyan

    $aud4002 = Invoke-ApiRaw -Url "$E3Base/projects/$Project4002/audit-logs?per_page=15" -Token $pmToken -CorrelationId "$CidPrefix-audit-4002"
    Set-Content (Join-Path $OutDir 'server_4002-audit-logs.json') $aud4002.Body -Encoding UTF8

    $aud4567 = Invoke-ApiRaw -Url "$E3Base/projects/$Project4567/audit-logs?per_page=15" -Token $pmToken -CorrelationId "$CidPrefix-audit-4567"
    Set-Content (Join-Path $OutDir 'server_4567-audit-logs.json') $aud4567.Body -Encoding UTF8
    Write-Host "[7] Audit logs disimpan: 4002=$($aud4002.StatusCode), 4567=$($aud4567.StatusCode)" -ForegroundColor Green
} finally {
    Remove-Variable pmToken, empToken -ErrorAction SilentlyContinue
}
