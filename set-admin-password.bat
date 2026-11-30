@echo off
chcp 65001 >nul
setlocal DisableDelayedExpansion
title Doi Mat Khau Quan Tri - Sach Hay
set "SACHHAY_PW_BAT=%~f0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -Command "$s=[IO.File]::ReadAllText($env:SACHHAY_PW_BAT,[Text.Encoding]::UTF8); & ([ScriptBlock]::Create($s.Substring($s.LastIndexOf('# BEGIN PS')+10)))"
if errorlevel 1 (
    echo.
    pause
    exit /b 1
)
echo.
pause
exit /b 0
# BEGIN PS
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $env:SACHHAY_PW_BAT
$php = Join-Path $root '.php-runtime\php.exe'
if (!(Test-Path -LiteralPath $php)) {
    $sys = Get-Command php.exe -ErrorAction SilentlyContinue
    if ($sys) { $php = $sys.Source } else { throw 'Khong tim thay php.exe.' }
}

Write-Host '========================================================' -ForegroundColor Cyan
Write-Host '   DOI MAT KHAU TAI KHOAN ADMIN - SACH HAY (/admin)     ' -ForegroundColor Cyan
Write-Host '========================================================' -ForegroundColor Cyan
Write-Host 'Yeu cau mat khau manh:'
Write-Host ' - Tu 12 den 72 ky tu'
Write-Host ' - Co chu HOA, chu thuong, chu so va ky tu dac biet'
Write-Host ' - Mat khau go vao se duoc AN, chi luu ban bam bcrypt (.sachhay-admin.hash)'
Write-Host ''

$sec1 = Read-Host 'Nhap mat khau admin moi' -AsSecureString
$sec2 = Read-Host 'Nhap lai mat khau de xac nhan' -AsSecureString

$bstr1 = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec1)
$bstr2 = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec2)
try {
    $plain1 = [Runtime.InteropServices.Marshal]::PtrToStringUni($bstr1)
    $plain2 = [Runtime.InteropServices.Marshal]::PtrToStringUni($bstr2)
    if ($plain1 -cne $plain2) {
        Write-Host 'Loi: Hai lan nhap mat khau khong khop!' -ForegroundColor Red
        exit 1
    }
    $psi = [Diagnostics.ProcessStartInfo]::new()
    $psi.FileName = $php
    $psi.Arguments = '"' + (Join-Path $root 'scripts\set-admin-password.php') + '"'
    $psi.WorkingDirectory = $root
    $psi.RedirectStandardInput = $true
    $psi.RedirectStandardOutput = $true
    $psi.RedirectStandardError = $true
    $psi.UseShellExecute = $false
    $proc = [Diagnostics.Process]::Start($psi)
    $proc.StandardInput.WriteLine($plain1)
    $proc.StandardInput.Close()
    $out = $proc.StandardOutput.ReadToEnd()
    $err = $proc.StandardError.ReadToEnd()
    $proc.WaitForExit()
    if ($proc.ExitCode -ne 0) {
        Write-Host $err.Trim() -ForegroundColor Red
        exit 1
    }
    Write-Host ''
    Write-Host ('[OK] ' + $out.Trim()) -ForegroundColor Green
    Write-Host 'Tai khoan dang nhap tai /admin la: admin' -ForegroundColor Yellow
} finally {
    if ($bstr1 -ne [IntPtr]::Zero) { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr1) }
    if ($bstr2 -ne [IntPtr]::Zero) { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr2) }
    $plain1 = $null
    $plain2 = $null
}
