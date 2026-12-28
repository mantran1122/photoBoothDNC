param(
    [Parameter(Mandatory = $true)][string]$ImagePath,
    [Parameter(Mandatory = $true)][string]$PrinterName,
    [int]$Copies = 1,
    [string]$PaperPreset = "4x6",
    [string]$OutputFile = ""
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path -LiteralPath $ImagePath)) {
    Write-Error "Khong tim thay tep anh: $ImagePath"
    exit 2
}

$printer = Get-Printer -Name $PrinterName -ErrorAction SilentlyContinue
if (-not $printer) {
    Write-Error "Khong tim thay may in: $PrinterName"
    exit 3
}

if ($printer.WorkOffline -eq $true) {
    Write-Error "May in dang ngoai tuyen (Offline): $PrinterName"
    exit 4
}

$statusStr = [string]$printer.PrinterStatus
$badStatuses = @("PaperOut", "OutOfPaper", "PaperJam", "Error", "NoToner", "DoorOpen", "NotAvailable", "Offline")
if ($badStatuses -contains $statusStr) {
    Write-Error "May in chua san sang ($statusStr): $PrinterName"
    exit 5
}

Add-Type -AssemblyName System.Drawing

$img = [System.Drawing.Image]::FromFile($ImagePath)
$pd = New-Object System.Drawing.Printing.PrintDocument
try {
    $pd.PrinterSettings.PrinterName = $PrinterName
    if (-not $pd.PrinterSettings.IsValid) {
        Write-Error "Cau hinh may in khong hop le: $PrinterName"
        exit 6
    }

    # Prevent blocking Windows GUI print dialog inside PHP exec()
    $pd.PrintController = New-Object System.Drawing.Printing.StandardPrintController

    $safeCopies = [int][Math]::Max(1, [Math]::Min(10, $Copies))
    $pd.PrinterSettings.Copies = $safeCopies
    $pd.DefaultPageSettings.Landscape = ($img.Width -gt $img.Height)
    $pd.DefaultPageSettings.Margins = New-Object System.Drawing.Printing.Margins(0, 0, 0, 0)
    $pd.DocumentName = "Photobooth_" + [System.IO.Path]::GetFileName($ImagePath)

    if ($OutputFile -ne "") {
        $pd.PrinterSettings.PrintToFile = $true
        $pd.PrinterSettings.PrintFileName = $OutputFile
    }

    # Try to match requested paper size when supported by the printer driver
    $patterns = @()
    switch ($PaperPreset) {
        "4x6" { $patterns = @("4x6", "4 x 6", "10x15", "100x148", "Postcard", "KG") }
        "2x6" { $patterns = @("2x6", "4x6", "4 x 6", "10x15") }
        "A4"  { $patterns = @("A4") }
    }
    if ($patterns.Count -gt 0) {
        foreach ($ps in $pd.PrinterSettings.PaperSizes) {
            $matched = $false
            foreach ($pat in $patterns) {
                if ($ps.PaperName -like "*$pat*") {
                    $pd.DefaultPageSettings.PaperSize = $ps
                    $matched = $true
                    break
                }
            }
            if ($matched) { break }
        }
    }

    $pd.add_PrintPage({
        param($sender, $e)
        $bounds = $e.PageBounds
        # Keep slight safe margin on office A4 laser printers so borders don't clip
        $pad = if ($PaperPreset -eq "A4") { 24 } else { 0 }
        $availW = [Math]::Max(100, $bounds.Width - ($pad * 2))
        $availH = [Math]::Max(100, $bounds.Height - ($pad * 2))

        $scale = [Math]::Min($availW / $img.Width, $availH / $img.Height)
        $drawW = [int][Math]::Round($img.Width * $scale)
        $drawH = [int][Math]::Round($img.Height * $scale)
        $x = [int][Math]::Round($bounds.X + ($bounds.Width - $drawW) / 2)
        $y = [int][Math]::Round($bounds.Y + ($bounds.Height - $drawH) / 2)

        $e.Graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
        $e.Graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
        $e.Graphics.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
        $e.Graphics.DrawImage($img, $x, $y, $drawW, $drawH)
        $e.HasMorePages = $false
    })

    $pd.Print()
    Write-Output "PRINTED_OK: $PrinterName x$safeCopies ($($pd.DefaultPageSettings.PaperSize.PaperName))"
    exit 0
} finally {
    $pd.Dispose()
    $img.Dispose()
}
