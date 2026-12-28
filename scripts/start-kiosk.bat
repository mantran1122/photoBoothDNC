@echo off
chcp 65001 >nul
setlocal
set "PORT=8080"
set "URL=http://localhost:%PORT%"

rem Khoi dong may chu nen neu chua chay
netstat -ano | findstr ":%PORT% " >nul 2>&1
if errorlevel 1 (
    start "Photobooth Server" /MIN "%~dp0start-photobooth.bat"
    timeout /t 2 /nobreak >nul
)

rem Mo Chrome hoac Edge o che do Kiosk toan man hinh
if exist "C:\Program Files\Google\Chrome\Application\chrome.exe" (
    start "" "C:\Program Files\Google\Chrome\Application\chrome.exe" --kiosk --app=%URL% --autoplay-policy=no-user-gesture-required --disable-infobars --no-first-run
    exit /b 0
)
if exist "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe" (
    start "" "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe" --kiosk %URL% --edge-kiosk-type=fullscreen --no-first-run
    exit /b 0
)
start "" "%URL%"
