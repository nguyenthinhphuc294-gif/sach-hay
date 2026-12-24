@echo off
setlocal DisableDelayedExpansion
cd /d "%~dp0"
set "URL=http://127.0.0.1:8799/"
call :ready
if not errorlevel 1 goto open
if not exist ".php-runtime\php.exe" goto missing
start "Sach Hay Local" /min ".php-runtime\php.exe" -n -d "extension_dir=%CD%\.php-runtime\ext" -d extension=pdo_sqlite -d extension=mbstring -d extension=gd -d extension=fileinfo -d extension=openssl -d extension=curl -d expose_php=0 -S 127.0.0.1:8799 -t server/public php-mvc/dev-router.php
for /L %%i in (1,1,12) do (
    call :ready
    if not errorlevel 1 goto open
    ping.exe -n 2 127.0.0.1 >nul
)
echo Khong the mo Sach Hay. Kiem tra cong 8799 va thu lai.
pause
exit /b 1
:missing
echo Thieu thu muc .php-runtime. Hay chay setup.bat.
pause
exit /b 1
:ready
curl.exe --noproxy "*" -fs --connect-timeout 1 --max-time 4 "%URL%" | findstr.exe /i /c:"Hay</title>" >nul
exit /b %errorlevel%
:open
start "" "%URL%"
exit /b 0

