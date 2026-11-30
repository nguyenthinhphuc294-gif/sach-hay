@echo off
chcp 65001 >nul
setlocal DisableDelayedExpansion
title Tat Sach Hay Online
set "SACHHAY_STOP_BAT=%~f0"
set "SACHHAY_STOP_ARG=%~1"
powershell.exe -NoProfile -ExecutionPolicy Bypass -Command "$s=[IO.File]::ReadAllText($env:SACHHAY_STOP_BAT,[Text.Encoding]::UTF8); & ([ScriptBlock]::Create($s.Substring($s.LastIndexOf('# BEGIN PS')+10)))"
if not "%SACHHAY_STOP_ARG%"=="--quiet" (
    echo.
    pause
)
exit /b 0
# BEGIN PS
$ErrorActionPreference = 'SilentlyContinue'
$quiet = ($env:SACHHAY_STOP_ARG -eq '--quiet')
$root = Split-Path -Parent $env:SACHHAY_STOP_BAT
$stateDir = Join-Path $root '.online-state'
$pidFile = Join-Path $stateDir 'pids.json'
$urlFile = Join-Path $stateDir 'current-url.txt'

if (!$quiet) {
    Write-Host 'Dang tat may chu Sach Hay (127.0.0.1:8787) va Cloudflare Tunnel...' -ForegroundColor Cyan
}

# 1. Dung theo PID da luu
if (Test-Path -LiteralPath $pidFile) {
    $info = Get-Content -LiteralPath $pidFile -Raw | ConvertFrom-Json
    foreach ($p in @($info.cloudflaredPid, $info.serverPid)) {
        if ($p) {
            Stop-Process -Id ([int]$p) -Force -ErrorAction SilentlyContinue
        }
    }
    Remove-Item -LiteralPath $pidFile -Force -ErrorAction SilentlyContinue
}

# 2. Don sach cac tien trinh con / mo coi thuoc du an sach-hay (8787, 18781..18789, cloudflared 8787)
Get-CimInstance Win32_Process | Where-Object {
    $cmd = [string]$_.CommandLine
    ($_.Name -eq 'cloudflared.exe' -and ($cmd -match '127\.0\.0\.1:8787' -or $cmd -match 'cloudflared-config\.yml')) -or
    ($_.Name -eq 'node.exe' -and $cmd -match 'prod-server\.mjs') -or
    ($_.Name -eq 'php.exe' -and ($cmd -match '127\.0\.0\.1:8787' -or $cmd -match '127\.0\.0\.1:1878\d' -or $cmd -match 'sach-hay')) -or
    ($_.Name -eq 'powershell.exe' -and $cmd -match 'dev-router\.php' -and $_.ProcessId -ne $PID)
} | ForEach-Object {
    Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue
}

if (Test-Path -LiteralPath $urlFile) {
    Remove-Item -LiteralPath $urlFile -Force -ErrorAction SilentlyContinue
}

Start-Sleep -Milliseconds 400
if (!$quiet) {
    Write-Host '[OK] Da dung toan bo server PHP/Gateway va Cloudflare Tunnel cua Sach Hay.' -ForegroundColor Green
}
