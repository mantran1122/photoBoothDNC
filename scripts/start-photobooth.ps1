$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $PSScriptRoot
$Port = 8080

$phpExe = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $phpExe) {
    $phpExe = (Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet" -Recurse -Filter "php.exe" -ErrorAction SilentlyContinue | Select-Object -First 1).FullName
}
if (-not $phpExe) {
    Write-Host "[LOI] Khong tim thay PHP 8.3. Hay chay scripts\install-windows.ps1 truoc!" -ForegroundColor Red
    Read-Host "Nhan Enter de dong"
    exit 1
}

$lanIp = (Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue | Where-Object { $_.IPAddress -notlike "127.*" -and $_.IPAddress -notlike "169.254.*" } | Select-Object -First 1 -ExpandProperty IPAddress)
if (-not $lanIp) { $lanIp = "127.0.0.1" }

Write-Host "========================================================" -ForegroundColor Magenta
Write-Host "  PHOTOBOOTH VN - KOREAN EDITION" -ForegroundColor White
Write-Host "========================================================" -ForegroundColor Magenta
Write-Host "  PHP:      $phpExe"
Write-Host "  Kiosk:    http://localhost:$Port" -ForegroundColor Green
Write-Host "  Quan tri: http://localhost:$Port/admin/studio.php" -ForegroundColor Cyan
Write-Host "  QR LAN:   http://${lanIp}:$Port/api/download.php?image=..." -ForegroundColor Yellow
Write-Host ""
Write-Host "  Dong cua so nay hoac nhan Ctrl+C de dung may chu."
Write-Host "========================================================" -ForegroundColor Magenta

& $phpExe -S "0.0.0.0:$Port" -t $Root
