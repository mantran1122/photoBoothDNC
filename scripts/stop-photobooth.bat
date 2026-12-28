@echo off
chcp 65001 >nul
echo Dang dung may chu Photobooth (port 8080)...
for /f "tokens=5" %%a in ('netstat -ano ^| findstr ":8080 " ^| findstr "LISTENING"') do (
    taskkill /F /PID %%a >nul 2>&1
)
echo Da dung may chu.
