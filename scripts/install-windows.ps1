<#
.SYNOPSIS
    Script cài đặt tự động Photobooth VN (Korean Edition) trên Windows 10/11
    Không yêu cầu quyền Administrator cho PHP/Node portable.
#>
$ErrorActionPreference = "Stop"
$ProjectRoot = Split-Path -Parent $PSScriptRoot
Write-Host "=== CAI DAT PHOTOBOOTH VN (KOREAN EDITION) ===" -ForegroundColor Magenta
Write-Host "Thu muc du an: $ProjectRoot"

# 1. Check PHP
$phpExe = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $phpExe) {
    $phpExe = (Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet" -Recurse -Filter "php.exe" -ErrorAction SilentlyContinue | Select-Object -First 1).FullName
}
if (-not $phpExe) {
    Write-Host "Chua tim thay PHP 8.3. Dang cai dat qua winget (scope user)..." -ForegroundColor Yellow
    winget install --id PHP.PHP.8.3 --exact --scope user --silent --accept-package-agreements --accept-source-agreements
    $phpExe = (Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet" -Recurse -Filter "php.exe" -ErrorAction SilentlyContinue | Select-Object -First 1).FullName
}
if (-not $phpExe) {
    throw "Khong the cai dat PHP 8.3. Vui long cai dat thu cong."
}
Write-Host "[OK] PHP: $phpExe" -ForegroundColor Green

# 2. Ensure php.ini enables required extensions
$phpDir = Split-Path $phpExe -Parent
$iniPath = Join-Path $phpDir "php.ini"
if (-not (Test-Path $iniPath) -and (Test-Path (Join-Path $phpDir "php.ini-production"))) {
    $ini = Get-Content (Join-Path $phpDir "php.ini-production") -Raw
    $ini = $ini -replace ';extension_dir = "ext"', 'extension_dir = "ext"'
    foreach ($ext in @("curl", "exif", "fileinfo", "gd", "intl", "mbstring", "openssl", "pdo_sqlite", "sqlite3", "zip")) {
        $ini = $ini -replace ";extension=$ext", "extension=$ext"
    }
    $ini = $ini -replace 'memory_limit = 128M', 'memory_limit = 512M'
    $ini = $ini -replace 'upload_max_filesize = 2M', 'upload_max_filesize = 50M'
    $ini = $ini -replace 'post_max_size = 8M', 'post_max_size = 64M'
    $ini = $ini -replace ';date\.timezone =', 'date.timezone = Asia/Ho_Chi_Minh'
    $ini = $ini -replace 'expose_php = On', 'expose_php = Off'
    Set-Content -Path $iniPath -Value $ini -Encoding UTF8
    Write-Host "[OK] Da cau hinh php.ini voi GD, SQLite, MBString, OpenSSL, Zip." -ForegroundColor Green
}

# 3. Ensure directories exist
foreach ($d in @("data\images", "data\thumbs", "data\print", "data\qrcodes", "data\keying", "data\tmp", "private\frames", "private\branding", "archives")) {
    New-Item -ItemType Directory -Force -Path (Join-Path $ProjectRoot $d) | Out-Null
}

# 4. Generate default config if missing
$myCfg = Join-Path $ProjectRoot "config\my.config.inc.php"
$sampleCfg = Join-Path $ProjectRoot "config\sample.my.config.inc.php"
if (-not (Test-Path $myCfg) -and (Test-Path $sampleCfg)) {
    Copy-Item $sampleCfg $myCfg
    Write-Host "[OK] Da tao config/my.config.inc.php tu file mau." -ForegroundColor Green
}

# 5. Generate Korean minimalist PNG frames if missing
$frames = Get-ChildItem (Join-Path $ProjectRoot "private\frames") -Filter "*.png" -ErrorAction SilentlyContinue
if (-not $frames -or $frames.Count -eq 0) {
    & $phpExe (Join-Path $ProjectRoot "scripts\generate-frames.php")
}

# 6. Check cameras & printers
Write-Host "`n=== KIEM TRA PHAN CUNG ===" -ForegroundColor Cyan
Get-PnpDevice -Class Camera, Image -Status OK -ErrorAction SilentlyContinue | ForEach-Object {
    Write-Host "  [CAMERA] $($_.FriendlyName)" -ForegroundColor Green
}
Get-Printer -ErrorAction SilentlyContinue | ForEach-Object {
    Write-Host "  [PRINTER] $($_.Name) - $($_.PrinterStatus)" -ForegroundColor Green
}

Write-Host "`n=== HOAN TAT CAI DAT ===" -ForegroundColor Magenta
Write-Host "Chay 'scripts\start-photobooth.bat' de khoi dong may chu."
Write-Host "Chay 'scripts\start-kiosk.bat' de mo giao dien Kiosk toan man hinh."
