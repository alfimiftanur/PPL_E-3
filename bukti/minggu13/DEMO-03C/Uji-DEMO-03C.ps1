<#
.SYNOPSIS
    Skrip bantu eksekusi API DEMO-03C (Kasus A & C1) sesuai panduan Minggu 13, lengkap dengan snapshot overview sebelum/sesudah dan audit-logs.
.EXAMPLE
    .\bukti\minggu13\DEMO-03C\Uji-DEMO-03C.ps1
    .\bukti\minggu13\DEMO-03C\Uji-DEMO-03C.ps1 -IncludeA3
#>
param(
    [string]$BaseUrl = 'https://e3.tubes.my.id/api/v1',
    [string]$F1LoginUrl = 'https://ppl-f-13948.containers.snapdeploy.app/auth/login',
    [string]$ProjectSiap = '01924b1e-7f32-7a81-9b12-45e8a1234567',
    [string]$ProjectBelumSiap = '01924b1e-7f32-7a81-9b12-45e8a1234002',
    [switch]$IncludeA3
)

$ErrorActionPreference = 'Stop'
$BaseUrl = $BaseUrl.TrimEnd('/')
$OutDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$CidPrefix = 'demo-03c-' + [guid]::NewGuid().ToString('N').Substring(0, 8)

function Get-F1Token {
    param([string]$Account)
    $mode = Read-Host "Untuk akun [$Account]: tekan Enter untuk login via F-1 online, atau ketik 'T' untuk tempel JWT"
    if ($mode -eq 'T' -or $mode -eq 't') {
        $sec = Read-Host "Tempel JWT [$Account] (Enter untuk lewati)" -AsSecureString
        $tok = [System.Net.NetworkCredential]::new('', $sec).Password
        Remove-Variable sec -ErrorAction SilentlyContinue
        if ([string]::IsNullOrWhiteSpace($tok)) { return $null }
        return $tok.Trim()
    }

    $secPwd = Read-Host "Password akun F-1 [$Account] (Enter untuk lewati)" -AsSecureString
    $plain = [System.Net.NetworkCredential]::new('', $secPwd).Password
    Remove-Variable secPwd -ErrorAction SilentlyContinue
    if ([string]::IsNullOrWhiteSpace($plain)) { return $null }

    try {
        $loginBody = @{ emailOrUsername = $Account; password = $plain } | ConvertTo-Json -Compress
        $resp = Invoke-RestMethod -Uri $F1LoginUrl -Method Post -ContentType 'application/json' -Body $loginBody -TimeoutSec 20
        if (-not $resp.accessToken) { throw 'Respons login F-1 tidak mengandung accessToken.' }
        Write-Host "Login F-1 [$Account] berhasil (token disembunyikan)." -ForegroundColor Green
        return $resp.accessToken
    } finally {
        Remove-Variable plain, loginBody -ErrorAction SilentlyContinue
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
        TimeoutSec         = 30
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

function Invoke-CaseWithBeforeAfter {
    param(
        [string]$CaseId,
        [string]$ActionSlug,
        [string]$ProjectId,
        [string]$ActorToken,
        [string]$PmToken,
        [string]$Method,
        [string]$PathSuffix,
        [string]$BodyJson = '{}'
    )

    $cidBefore = "$CidPrefix-$CaseId-before"
    $cidAction = "$CidPrefix-$CaseId-action"
    $cidAfter  = "$CidPrefix-$CaseId-after"
    $cidAudit  = "$CidPrefix-$CaseId-audit"

    $before = Invoke-ApiRaw -Method 'GET' -Url "$BaseUrl/projects/$ProjectId/overview" -Token $PmToken -CorrelationId $cidBefore
    Set-Content -Path (Join-Path $OutDir "${CaseId}_overview-sebelum.json") -Value $before.Body -Encoding UTF8

    $action = Invoke-ApiRaw -Method $Method -Url "$BaseUrl/projects/$ProjectId/$PathSuffix" -Token $ActorToken -CorrelationId $cidAction -Body $BodyJson
    $actionMeta = "HTTP $($action.StatusCode)`r`nX-Correlation-Id: $($action.CorrelationId)`r`n`r`n$($action.Body)"
    Set-Content -Path (Join-Path $OutDir "${CaseId}_${ActionSlug}.txt") -Value $actionMeta -Encoding UTF8

    $after = Invoke-ApiRaw -Method 'GET' -Url "$BaseUrl/projects/$ProjectId/overview" -Token $PmToken -CorrelationId $cidAfter
    Set-Content -Path (Join-Path $OutDir "${CaseId}_overview-sesudah.json") -Value $after.Body -Encoding UTF8

    $audit = Invoke-ApiRaw -Method 'GET' -Url "$BaseUrl/projects/$ProjectId/audit-logs?per_page=10" -Token $PmToken -CorrelationId $cidAudit
    Set-Content -Path (Join-Path $OutDir "${CaseId}_audit-logs.json") -Value $audit.Body -Encoding UTF8

    $unchanged = ($before.Body -eq $after.Body)
    Write-Host "[$CaseId] HTTP $($action.StatusCode) | Data tidak berubah: $unchanged | CID: $($action.CorrelationId)" -ForegroundColor Cyan
}

Write-Host "=== Eksekusi DEMO-03C ($BaseUrl) ===" -ForegroundColor Cyan
Write-Host ('Waktu: ' + (Get-Date -Format 'yyyy-MM-dd HH:mm:ss zzz'))

$pmToken  = Get-F1Token -Account 'pm.uji'
$empToken = Get-F1Token -Account 'dwi.saputra'
$cooToken = if ($IncludeA3) { Get-F1Token -Account 'yuril.salsabila' } else { $null }

try {
    if (-not $pmToken) {
        Write-Host 'Token pm.uji wajib tersedia untuk mengambil data sebelum/sesudah (overview & audit-logs) serta C1.' -ForegroundColor Red
        exit 1
    }

    if ($empToken) {
        # A1: dwi.saputra POST /projects/...4002/baselines/approve -> 403
        Invoke-CaseWithBeforeAfter -CaseId 'A1' -ActionSlug 'employee-approve-403' -ProjectId $ProjectBelumSiap `
            -ActorToken $empToken -PmToken $pmToken -Method 'POST' -PathSuffix 'baselines/approve'
    } else {
        Write-Host '[A1] Dilewati (token dwi.saputra tidak diisi).' -ForegroundColor Yellow
    }

    # A2: pm.uji POST /projects/...4002/initial-analysis dengan isi lengkap -> 422 PROJECT_NOT_READY_FOR_PLANNING
    $a2Body = @{
        initialNeed      = 'Kebutuhan uji penolakan status intake UNDER_REVIEW pada DEMO-03C A2.'
        initialCondition = 'Kondisi awal uji penolakan status intake UNDER_REVIEW pada DEMO-03C A2.'
    } | ConvertTo-Json -Compress
    Invoke-CaseWithBeforeAfter -CaseId 'A2' -ActionSlug 'pm-initial-analysis-422' -ProjectId $ProjectBelumSiap `
        -ActorToken $pmToken -PmToken $pmToken -Method 'POST' -PathSuffix 'initial-analysis' -BodyJson $a2Body

    if ($IncludeA3 -and $cooToken) {
        # A3: yuril.salsabila approve baseline proyek non-REGISTERED -> 422 PROJECT_NOT_READY_FOR_PLANNING
        Invoke-CaseWithBeforeAfter -CaseId 'A3' -ActionSlug 'coo-approve-non-registered-422' -ProjectId $ProjectBelumSiap `
            -ActorToken $cooToken -PmToken $pmToken -Method 'POST' -PathSuffix 'baselines/approve'
    }

    if ($empToken) {
        # A4: dwi.saputra POST /projects/...4567/kickoff-agenda -> 403
        $a4Body = @{
            agendaItems = @(@{ topic = 'Uji akses DEMO-03C A4'; presenter = 'Dwi' })
        } | ConvertTo-Json -Compress
        Invoke-CaseWithBeforeAfter -CaseId 'A4' -ActionSlug 'employee-kickoff-403' -ProjectId $ProjectSiap `
            -ActorToken $empToken -PmToken $pmToken -Method 'POST' -PathSuffix 'kickoff-agenda' -BodyJson $a4Body
    } else {
        Write-Host '[A4] Dilewati (token dwi.saputra tidak diisi).' -ForegroundColor Yellow
    }

    # C1: pm.uji GET /projects/...4002/planning-references -> 200 dengan nilai baseline null
    $c1 = Invoke-ApiRaw -Method 'GET' -Url "$BaseUrl/projects/$ProjectBelumSiap/planning-references" -Token $pmToken -CorrelationId "$CidPrefix-C1"
    Set-Content -Path (Join-Path $OutDir 'C1_planning-references-kosong.json') -Value $c1.Body -Encoding UTF8
    Write-Host "[C1] HTTP $($c1.StatusCode) | planning-references kosong disimpan | CID: $($c1.CorrelationId)" -ForegroundColor Cyan
} finally {
    Remove-Variable pmToken, empToken, cooToken -ErrorAction SilentlyContinue
}
