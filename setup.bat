@echo off
setlocal DisableDelayedExpansion
title Sach Hay
set "SACHHAY_SETUP=%~f0"
powershell.exe -NoProfile -Command "$src=[IO.File]::ReadAllText($env:SACHHAY_SETUP); & ([ScriptBlock]::Create($src.Substring($src.LastIndexOf('# BEGIN POWERSHELL')+18)))"
if errorlevel 1 pause
exit /b
# BEGIN POWERSHELL
$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
$base = Split-Path -Parent $env:SACHHAY_SETUP
$zipName = 'sach-hay-main.zip'
try {
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $root = $base
    if (!(Test-Path -LiteralPath (Join-Path $root 'php-mvc\dev-router.php'))) {
        $root = Join-Path $base 'sach-hay-main'
        if (!(Test-Path -LiteralPath (Join-Path $root 'php-mvc\dev-router.php'))) {
            $zip = @((Join-Path $base $zipName), (Join-Path $env:USERPROFILE "Downloads\$zipName")) |
                Where-Object { Test-Path -LiteralPath $_ -PathType Leaf } | Select-Object -First 1
            if (!$zip) { throw "Hay dat setup.bat canh $zipName roi mo lai." }
            Write-Host 'Dang giai nen Sach Hay...'
            [IO.Compression.ZipFile]::ExtractToDirectory($zip, $base)
        }
    }
    Set-Location -LiteralPath $root
    $envFile = Join-Path $root '.env'
    $envExample = Join-Path $root '.env.example'
    if (!(Test-Path -LiteralPath $envFile) -and (Test-Path -LiteralPath $envExample)) {
        Copy-Item -LiteralPath $envExample -Destination $envFile
    }
    $runtime = Join-Path $root '.php-runtime'
    $php = Join-Path $runtime 'php.exe'
    if (!(Test-Path -LiteralPath $php)) {
        $systemPhp = Get-Command php.exe -ErrorAction SilentlyContinue
        if ($systemPhp) {
            $modules = & $systemPhp.Source -m
            & $systemPhp.Source -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);'
            if ($LASTEXITCODE -eq 0 -and !(@('pdo_sqlite','mbstring','gd','session','curl','openssl') | Where-Object { $modules -notcontains $_ })) { $php = $systemPhp.Source }
        }
    }
    if (!(Test-Path -LiteralPath $php)) {
        Write-Host 'Dang tai PHP 8.3 tu php.net. Lan sau se dung ban da tai.'
        [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
        $url = 'https://downloads.php.net/~windows/releases'
        $arch = if ([Environment]::Is64BitOperatingSystem) { 'x64' } else { 'x86' }
        $package = (Invoke-RestMethod "$url/releases.json").'8.3'."nts-vs16-$arch".zip
        if (!$package.sha256) { throw 'Khong tim thay ban PHP 8.3 cho Windows.' }
        $temp = Join-Path $root ('.php-' + [guid]::NewGuid())
        $null = New-Item -ItemType Directory -Path $temp
        try {
            $archive = Join-Path $temp 'php.zip'
            Invoke-WebRequest -UseBasicParsing "$url/$($package.path)" -OutFile $archive
            $stream = [IO.File]::OpenRead($archive)
            $sha = [Security.Cryptography.SHA256]::Create()
            try { $hash = [BitConverter]::ToString($sha.ComputeHash($stream)).Replace('-','') }
            finally { $stream.Dispose(); $sha.Dispose() }
            if ($hash -ne $package.sha256) { throw 'Tep PHP tai ve bi loi. Hay mo lai setup.bat.' }
            $stage = Join-Path $temp 'runtime'
            [IO.Compression.ZipFile]::ExtractToDirectory($archive, $stage)
            $ini = @(('extension_dir="' + (Join-Path $runtime 'ext') + '"'), 'extension=pdo_sqlite','extension=mbstring','extension=gd','extension=fileinfo','extension=openssl','extension=curl')
            [IO.File]::WriteAllLines((Join-Path $stage 'php.ini'), [string[]]$ini, [Text.UTF8Encoding]::new($false))
            Move-Item -LiteralPath $stage -Destination $runtime
        } finally { Remove-Item -LiteralPath $temp -Force -Recurse }
    }
    $listener = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, 0)
    $listener.Start()
    try { $port = $listener.LocalEndpoint.Port } finally { $listener.Stop() }
    $address = "http://127.0.0.1:$port/"
    $server = Start-Process -FilePath $php -ArgumentList "-S 127.0.0.1:$port -t server/public php-mvc/dev-router.php" -WorkingDirectory $root -NoNewWindow -PassThru
    $ready = $false
    for ($i = 0; $i -lt 60 -and !$server.HasExited; $i++) {
        try { $request = [Net.HttpWebRequest]::Create($address)
            $request.Proxy = $null
            $request.Timeout = 5000
            $response = $request.GetResponse()
            try { $ready = [int]$response.StatusCode -eq 200 } finally { $response.Close() } } catch { }
        if ($ready) { break }
        Start-Sleep -Milliseconds 250
    }
    if (!$ready -or $server.HasExited) { throw 'Trang chu chua khoi dong duoc. Xem thong bao PHP o tren.' }
    Write-Host "Sach Hay: $address  -  Dong cua so nay de tat web."
    Start-Process $address
    $server.WaitForExit()
} catch {
    Write-Host $_.Exception.Message -ForegroundColor Red
    exit 1
} finally {
    if ($server -and !$server.HasExited) { $server.Kill() }
}