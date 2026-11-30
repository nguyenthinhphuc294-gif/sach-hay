@echo off
chcp 65001 >nul
setlocal DisableDelayedExpansion
title Sach Hay Online (127.0.0.1:8787 + Cloudflare Tunnel)
set "SACHHAY_START_BAT=%~f0"
set "SACHHAY_ARG1=%~1"
powershell.exe -NoProfile -ExecutionPolicy Bypass -Command "$s=[IO.File]::ReadAllText($env:SACHHAY_START_BAT,[Text.Encoding]::UTF8); & ([ScriptBlock]::Create($s.Substring($s.LastIndexOf('# BEGIN PS')+10)))"
set "EXIT_CODE=%ERRORLEVEL%"
if not "%SACHHAY_ARG1%"=="--background" if not "%SACHHAY_ARG1%"=="--daemon" (
    echo.
    pause
)
exit /b %EXIT_CODE%
# BEGIN PS
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $env:SACHHAY_START_BAT
$stateDir = Join-Path $root '.online-state'
$logDir = Join-Path $root 'php-mvc\storage\logs'
$null = New-Item -ItemType Directory -Force -Path $stateDir, $logDir

function Find-Cloudflared {
    $cmd = Get-Command cloudflared.exe -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }
    $candidates = @(
        "$env:ProgramFiles\cloudflared\cloudflared.exe",
        "${env:ProgramFiles(x86)}\cloudflared\cloudflared.exe",
        (Join-Path $root 'cloudflared.exe')
    )
    $wingetHits = Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\*cloudflared*\cloudflared.exe" -ErrorAction SilentlyContinue | Select-Object -ExpandProperty FullName
    if ($wingetHits) { $candidates += $wingetHits }
    foreach ($c in $candidates) {
        if ($c -and (Test-Path -LiteralPath $c)) { return $c }
    }
    return $null
}

Write-Host '================================================================' -ForegroundColor Cyan
Write-Host '        KHOI DONG WEBSITE SACH HAY LEN INTERNET (HTTPS)         ' -ForegroundColor Cyan
Write-Host '================================================================' -ForegroundColor Cyan

$phpExe = Join-Path $root '.php-runtime\php.exe'
if (!(Test-Path -LiteralPath $phpExe)) {
    $sysPhp = Get-Command php.exe -ErrorAction SilentlyContinue
    if ($sysPhp) { $phpExe = $sysPhp.Source } else {
        Write-Host '[LOI] Khong tim thay PHP runtime. Hay chay setup.bat truoc.' -ForegroundColor Red
        exit 1
    }
}

$cfExe = Find-Cloudflared
if (!$cfExe) {
    Write-Host '[LOI] Chua cai dat cloudflared tren may!' -ForegroundColor Red
    Write-Host 'Hay mo PowerShell va chay lenh sau de cai dat:' -ForegroundColor Yellow
    Write-Host '  winget install --id Cloudflare.cloudflared -e' -ForegroundColor White
    exit 1
}

$hashFile = Join-Path $root '.sachhay-admin.hash'
if (!(Test-Path -LiteralPath $hashFile)) {
    Write-Host '[CANH BAO] Chua dat mat khau quan tri (/admin)!' -ForegroundColor Yellow
    Write-Host 'Hay chay set-admin-password.bat de tao mat khau manh truoc.' -ForegroundColor Yellow
    exit 1
}

# Don dep phien cu neu dang chay de tranh xung dot cong 8787
$stopBat = Join-Path $root 'stop-online.bat'
if (Test-Path -LiteralPath $stopBat) {
    & cmd.exe /c "`"$stopBat`" --quiet" | Out-Null
}

# 1. Khoi dong cum Server (Node.js Gateway + 4 PHP 8.3 Workers hoac PHP Production Router)
$nodeCmd = Get-Command node.exe -ErrorAction SilentlyContinue
$serverLog = Join-Path $logDir 'gateway.log'
$serverErrLog = Join-Path $logDir 'gateway-error.log'

if ($nodeCmd) {
    Write-Host '[1/2] Dang khoi dong Node.js Gateway + 4 PHP 8.3 Workers tai 127.0.0.1:8787...' -ForegroundColor Gray
    $srvProc = Start-Process -FilePath $nodeCmd.Source `
        -ArgumentList '"scripts\prod-server.mjs"' `
        -WorkingDirectory $root `
        -WindowStyle Hidden `
        -PassThru
} else {
    Write-Host '[1/2] Dang khoi dong PHP 8.3 Production Router tai 127.0.0.1:8787...' -ForegroundColor Gray
    $phpIni = Join-Path $root '.php-runtime\php.ini'
    $srvProc = Start-Process -FilePath $phpExe `
        -ArgumentList ('-c "' + $phpIni + '" -d display_errors=0 -d expose_php=0 -S 127.0.0.1:8787 -t server/public php-mvc/prod-router.php') `
        -WorkingDirectory $root `
        -WindowStyle Hidden `
        -PassThru
}

# Cho may chu 127.0.0.1:8787 san sang
$ready = $false
for ($i = 0; $i -lt 40; $i++) {
    if ($srvProc.HasExited) { break }
    try {
        $resp = Invoke-WebRequest -Uri 'http://127.0.0.1:8787/' -Method Head -UseBasicParsing -TimeoutSec 2
        if ($resp.StatusCode -eq 200) { $ready = $true; break }
    } catch {}
    Start-Sleep -Milliseconds 250
}
if (!$ready) {
    Write-Host '[LOI] May chu 127.0.0.1:8787 khong khoi dong duoc. Kiem tra php-mvc\storage\logs\gateway-error.log' -ForegroundColor Red
    exit 1
}
Write-Host '  -> May chu cuc bo da san sang: http://127.0.0.1:8787' -ForegroundColor Green

# 2. Khoi dong Cloudflare Tunnel
$namedConfig = Join-Path $root 'cloudflared-config.yml'
$cfLog = Join-Path $logDir 'cloudflared.log'
if (Test-Path -LiteralPath $cfLog) { Remove-Item -LiteralPath $cfLog -Force -ErrorAction SilentlyContinue }

$isNamedTunnel = Test-Path -LiteralPath $namedConfig
if ($isNamedTunnel) {
    Write-Host '[2/2] Dang ket noi Cloudflare Named Tunnel (che do ten mien co dinh)...' -ForegroundColor Gray
    $cfArgString = 'tunnel --config "' + $namedConfig + '" --no-autoupdate --logfile "' + $cfLog + '" run'
} else {
    Write-Host '[2/2] Dang mo Cloudflare Quick Tunnel (che do thu nhanh mien phi)...' -ForegroundColor Gray
    $cfArgString = 'tunnel --url http://127.0.0.1:8787 --no-autoupdate --logfile "' + $cfLog + '"'
}

$cfProc = Start-Process -FilePath $cfExe `
    -ArgumentList $cfArgString `
    -WorkingDirectory $root `
    -WindowStyle Hidden `
    -PassThru

$pidsPayload = @{
    serverPid = $srvProc.Id
    cloudflaredPid = $cfProc.Id
    startedAt = (Get-Date).ToString('o')
    mode = if ($isNamedTunnel) { 'named' } else { 'quick' }
} | ConvertTo-Json
[IO.File]::WriteAllText((Join-Path $stateDir 'pids.json'), $pidsPayload, [Text.UTF8Encoding]::new($false))

$publicUrl = ''
if ($isNamedTunnel) {
    $cfgText = Get-Content -LiteralPath $namedConfig -Raw
    if ($cfgText -match 'hostname:\s*([a-zA-Z0-9.-]+)') {
        $publicUrl = 'https://' + $Matches[1]
    }
    Start-Sleep -Seconds 3
} else {
    for ($i = 0; $i -lt 60; $i++) {
        if ($cfProc.HasExited) { break }
        if (Test-Path -LiteralPath $cfLog) {
            $content = Get-Content -LiteralPath $cfLog -Raw -ErrorAction SilentlyContinue
            if ($content -match '(https://[a-z0-9-]+\.trycloudflare\.com)') {
                $publicUrl = $Matches[1]
                break
            }
        }
        Start-Sleep -Milliseconds 500
    }
}

if ($cfProc.HasExited -or (!$isNamedTunnel -and !$publicUrl)) {
    Write-Host '[LOI] Khong lay duoc duong dan Cloudflare Tunnel. Xem log tai: php-mvc\storage\logs\cloudflared.log' -ForegroundColor Red
    exit 1
}

if ($publicUrl) {
    [IO.File]::WriteAllText((Join-Path $stateDir 'current-url.txt'), $publicUrl, [Text.UTF8Encoding]::new($false))
}

Write-Host ''
Write-Host '================================================================' -ForegroundColor Green
Write-Host '  SACH HAY DA LEN INTERNET THANH CONG!                          ' -ForegroundColor Green
Write-Host '================================================================' -ForegroundColor Green
Write-Host ('  Link cong khai (HTTPS) : ' + $publicUrl) -ForegroundColor Yellow
Write-Host ('  Trang quan tri         : ' + $publicUrl + '/admin') -ForegroundColor Cyan
Write-Host '  Link cuc bo            : http://127.0.0.1:8787' -ForegroundColor Gray
Write-Host '----------------------------------------------------------------' -ForegroundColor DarkGray
if (!$isNamedTunnel) {
    Write-Host '  LUU Y QUAN TRONG (Quick Tunnel):' -ForegroundColor Magenta
    Write-Host '  - Link *.trycloudflare.com se DOI MOI moi lan chay lai va chi nen dung de thu.' -ForegroundColor Magenta
}
Write-Host '  - Cac tien trinh dang chay ngam: ban co the dong cua so nay ma web van hoat dong.' -ForegroundColor White
Write-Host '  - De TAT website & ngat ket noi Internet: chay file stop-online.bat' -ForegroundColor White
Write-Host '  - De DOI mat khau admin an toan         : chay file set-admin-password.bat' -ForegroundColor White
Write-Host '================================================================' -ForegroundColor Green
if ($env:SACHHAY_ARG1 -eq '--daemon') {
    $cfProc.WaitForExit()
}
