@echo off
setlocal
set "PORT=8080"
set "URL=http://localhost:%PORT%"

rem Start background PHP server if port 8080 is not yet listening
powershell -NoProfile -Command "if (-not (Get-NetTCPConnection -LocalPort %PORT% -State Listen -ErrorAction SilentlyContinue)) { Start-Process -FilePath '%~dp0start-photobooth.bat' -WindowStyle Minimized; Start-Sleep -Seconds 2 }"

rem Open Chrome or Edge in Kiosk/App window
if exist "C:\Program Files\Google\Chrome\Application\chrome.exe" (
    start "" "C:\Program Files\Google\Chrome\Application\chrome.exe" --app=%URL% --start-fullscreen --autoplay-policy=no-user-gesture-required --no-first-run
    exit /b 0
)
if exist "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe" (
    start "" "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe" --app=%URL% --start-fullscreen --no-first-run
    exit /b 0
)
start "" "%URL%"
