<?php
/**
 * Cross-platform printer detection, status checks, and reliable printing helper.
 * Native Windows uses Get-Printer + scripts/print-windows.ps1 (.NET PrintDocument).
 */

require_once __DIR__ . '/security.php';

function studioListPrinters(): array {
    if (defined('SERVER_OS') && SERVER_OS === 'windows') {
        $cmd = 'powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -Command '
            . '"Get-Printer -ErrorAction SilentlyContinue | Select-Object Name,DriverName,PortName,PrinterStatus,WorkOffline | ConvertTo-Json -Compress"';
        $out = [];
        @exec($cmd . ' 2>NUL', $out, $code);
        $raw = trim(implode("\n", $out));
        if ($raw === '') {
            return [];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return [];
        }
        if (isset($data['Name'])) {
            $data = [$data];
        }
        $printers = [];
        foreach ($data as $p) {
            $status = (string)($p['PrinterStatus'] ?? 'Unknown');
            $offline = !empty($p['WorkOffline']);
            $printers[] = [
                'name' => (string)($p['Name'] ?? ''),
                'driver' => (string)($p['DriverName'] ?? ''),
                'port' => (string)($p['PortName'] ?? ''),
                'status' => $offline ? 'Offline' : $status,
                'status_vi' => studioTranslatePrinterStatus($offline ? 'Offline' : $status),
                'ready' => !$offline && in_array($status, ['Normal', 'Idle', '0', '3', 'Printing'], true),
            ];
        }
        return $printers;
    }

    // Linux CUPS fallback
    $out = [];
    @exec('lpstat -p -d 2>/dev/null', $out);
    $printers = [];
    foreach ($out as $line) {
        if (preg_match('/^printer\s+(\S+)\s+(.*)$/', $line, $m)) {
            $ready = stripos($m[2], 'idle') !== false || stripos($m[2], 'printing') !== false;
            $printers[] = [
                'name' => $m[1],
                'driver' => 'CUPS',
                'port' => 'CUPS',
                'status' => $ready ? 'Normal' : trim($m[2]),
                'status_vi' => $ready ? 'Sẵn sàng' : trim($m[2]),
                'ready' => $ready,
            ];
        }
    }
    return $printers;
}

function studioTranslatePrinterStatus(string $status): string {
    $map = [
        'Normal' => 'Sẵn sàng',
        'Idle' => 'Sẵn sàng',
        '0' => 'Sẵn sàng',
        '3' => 'Sẵn sàng',
        'Printing' => 'Đang in',
        'Offline' => 'Ngoại tuyến (mất kết nối)',
        'PaperOut' => 'Hết giấy in',
        'OutOfPaper' => 'Hết giấy in',
        'PaperJam' => 'Kẹt giấy in',
        'TonerLow' => 'Sắp hết mực',
        'NoToner' => 'Hết mực',
        'Error' => 'Lỗi máy in',
        'Paused' => 'Đang tạm dừng',
        'DoorOpen' => 'Nắp máy in đang mở',
        'UserIntervention' => 'Cần kiểm tra máy in',
    ];
    return $map[$status] ?? $status;
}

function studioGetPrinterStatus(string $printerName): array {
    $printers = studioListPrinters();
    foreach ($printers as $p) {
        if (strcasecmp($p['name'], $printerName) === 0) {
            return $p;
        }
    }
    return [
        'name' => $printerName,
        'status' => 'NotFound',
        'status_vi' => $printerName === '' ? 'Chưa cấu hình máy in' : 'Không tìm thấy máy in: ' . $printerName,
        'ready' => false,
    ];
}

function studioExecutePrint(string $imagePath, array $config, int $copies = 1): array {
    if (!file_exists($imagePath)) {
        return ['ok' => false, 'code' => 'FILE_NOT_FOUND', 'message' => 'Không tìm thấy tệp ảnh để in.'];
    }
    $copies = max(1, min(10, $copies));
    $printerName = trim((string)($config['studio']['printer_name'] ?? ''));
    $customCmd = trim((string)($config['print']['cmd'] ?? ''));
    $dryRun = !empty($config['studio']['printer_dry_run']);
    $paperPreset = in_array($config['studio']['paper_preset'] ?? '4x6', ['2x6', '4x6', 'A4'], true)
        ? $config['studio']['paper_preset']
        : '4x6';

    if ($dryRun) {
        return [
            'ok' => true,
            'dry_run' => true,
            'printer' => $printerName ?: 'Chế độ mô phỏng (Dry-Run)',
            'copies' => $copies,
            'message' => "Đã mô phỏng gửi lệnh in {$copies} bản (chế độ test không tốn giấy).",
        ];
    }

    if (defined('SERVER_OS') && SERVER_OS === 'windows') {
        if ($printerName !== '') {
            $status = studioGetPrinterStatus($printerName);
            if (!$status['ready']) {
                return [
                    'ok' => false,
                    'code' => strtoupper($status['status']),
                    'printer' => $printerName,
                    'message' => 'Máy in chưa sẵn sàng: ' . $status['status_vi'] . '. Vui lòng kiểm tra giấy và kết nối USB.',
                ];
            }
            $script = realpath(__DIR__ . '/../scripts/print-windows.ps1');
            if ($script && file_exists($script)) {
                $cmd = 'powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -File '
                    . escapeshellarg($script)
                    . ' -ImagePath ' . escapeshellarg($imagePath)
                    . ' -PrinterName ' . escapeshellarg($printerName)
                    . ' -Copies ' . (int)$copies
                    . ' -PaperPreset ' . escapeshellarg($paperPreset)
                    . ' 2>&1';
                $output = [];
                $ret = 0;
                @exec($cmd, $output, $ret);
                if ($ret === 0) {
                    return [
                        'ok' => true,
                        'printer' => $printerName,
                        'copies' => $copies,
                        'output' => $output,
                        'message' => "Đã gửi lệnh in {$copies} bản tới {$printerName}.",
                    ];
                }
                return [
                    'ok' => false,
                    'code' => 'PRINT_FAILED',
                    'printer' => $printerName,
                    'output' => $output,
                    'message' => 'In thất bại: ' . trim(implode(' ', $output)),
                ];
            }
        }

        // Fallback to custom command with strict escaping
        if ($customCmd !== '' && strpos($customCmd, 'Printer_Name') === false) {
            $escaped = escapeshellarg($imagePath);
            $cmd = (strpos($customCmd, '%s') !== false)
                ? sprintf($customCmd, $escaped)
                : ($customCmd . ' ' . $escaped);
            $output = [];
            $ret = 0;
            @exec($cmd . ' 2>&1', $output, $ret);
            return [
                'ok' => $ret === 0,
                'code' => $ret === 0 ? 'OK' : 'CMD_FAILED',
                'output' => $output,
                'message' => $ret === 0 ? 'Đã gửi lệnh in thành công.' : ('Lệnh in trả mã lỗi ' . $ret),
            ];
        }

        return [
            'ok' => false,
            'code' => 'NO_PRINTER',
            'message' => 'Chưa chọn máy in trong Trang Quản Trị → Camera & Máy in.',
        ];
    }

    // Linux CUPS
    $cmd = 'lp';
    if ($printerName !== '') {
        $cmd .= ' -d ' . escapeshellarg($printerName);
    }
    $cmd .= ' -n ' . (int)$copies . ' -o fit-to-page ' . escapeshellarg($imagePath) . ' 2>&1';
    $output = [];
    $ret = 0;
    @exec($cmd, $output, $ret);
    return [
        'ok' => $ret === 0,
        'code' => $ret === 0 ? 'OK' : 'CUPS_FAILED',
        'output' => $output,
        'message' => $ret === 0 ? "Đã gửi lệnh in {$copies} bản qua CUPS." : ('Lỗi in CUPS: ' . implode(' ', $output)),
    ];
}
