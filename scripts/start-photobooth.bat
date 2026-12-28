@echo off
chcp 65001 >nul
setlocal
set "ROOT=%~dp0.."
set "PORT=8080"

rem Tim PHP 8.3
set "PHP_EXE="
for /f "delims=" %%i in ('where php 2^>nul') do if not defined PHP_EXE set "PHP_EXE=%%i"
if not defined PHP_EXE (
    for /f "delims=" %%i in ('dir /b /s "%LOCALAPPDATA%\Microsoft\WinGet\php.exe" 2^>nul') do if not defined PHP_EXE set "PHP_EXE=%%i"
)
if not defined PHP_EXE (
    echo [LOI] Khong tim thay PHP 8.3. Hay chay scripts\install-windows.ps1 truoc!
    pause
    exit /b 1
)

rem Lay IP LAN de hien thi cho QR Code
for /f "usebackq delims=" %%a in (`powershell -NoProfile -Command "(Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -notlike '127.*' -and $_.IPAddress -notlike '169.254.*' } | Select-Object -First 1 -ExpandProperty IPAddress)"`) do set "LAN_IP=%%a"
if not defined LAN_IP set "LAN_IP=127.0.0.1"

echo ========================================================
echo   PHOTOBOOTH VN — KOREAN EDITION
echo ========================================================
echo   May chu dang chay tai:
echo     - Kiosk (may quay):  http://localhost:%PORT%
echo     - Quan tri Studio:   http://localhost:%PORT%/admin/studio.php
echo     - Tai anh qua LAN:   http://%LAN_IP%:%PORT%/api/download.php?image=...
echo.
echo   Nhan Ctrl+C de dung may chu.
echo ========================================================

"%PHP_EXE%" -S 0.0.0.0:%PORT% -t "%ROOT%"
