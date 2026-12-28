param(
    [Parameter(Mandatory = $true)][string]$ImagePath,
    [Parameter(Mandatory = $true)][string]$PrinterName,
    [int]$Copies = 1
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path -LiteralPath $ImagePath)) {
    Write-Error "Image file not found: $ImagePath"
    exit 2
}

$printer = Get-Printer -Name $PrinterName -ErrorAction SilentlyContinue
if (-not $printer) {
    Write-Error "Printer not found: $PrinterName"
    exit 3
}
if ($printer.WorkOffline -eq $true) {
    Write-Error "Printer is offline: $PrinterName"
    exit 4
}
if ($printer.PrinterStatus -in @("PaperOut", "OutOfPaper", "PaperJam", "Error", "NoToner", "DoorOpen")) {
    Write-Error "Printer not ready ($($printer.PrinterStatus)): $PrinterName"
    exit 5
}

Add-Type -AssemblyName System.Drawing

$img = [System.Drawing.Image]::FromFile($ImagePath)
try {
    $pd = New-Object System.Drawing.Printing.PrintDocument
    $pd.PrinterSettings.PrinterName = $PrinterName
    $pd.PrinterSettings.Copies = [int][Math]::Max(1, [Math]::Min(10, $Copies))
    $pd.DefaultPageSettings.Landscape = ($img.Width -gt $img.Height)
    $pd.DefaultPageSettings.Margins = New-Object System.Drawing.Printing.Margins(0, 0, 0, 0)
    $pd.DocumentName = "Photobooth_" + [System.IO.Path]::GetFileName($ImagePath)

    $pd.add_PrintPage({
        param($sender, $e)
        $bounds = $e.PageBounds
        $scale = [Math]::Min($bounds.Width / $img.Width, $bounds.Height / $img.Height)
        $drawW = [int]($img.Width * $scale)
        $drawH = [int]($img.Height * $scale)
        $x = [int]($bounds.X + ($bounds.Width - $drawW) / 2)
        $y = [int]($bounds.Y + ($bounds.Height - $drawH) / 2)
        $e.Graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
        $e.Graphics.DrawImage($img, $x, $y, $drawW, $drawH)
        $e.HasMorePages = $false
    })

    $pd.Print()
    Write-Output "PRINTED_OK: $PrinterName x$Copies"
} finally {
    $img.Dispose()
}
