<?php
header('Content-Type: application/json; charset=utf-8');

require_once '../lib/config.php';
require_once '../lib/db.php';
require_once '../lib/resize.php';
require_once '../lib/applyFrame.php';
require_once '../lib/applyText.php';
require_once '../lib/log.php';
require_once '../lib/security.php';
studioSetSecurityHeaders();
require_once '../lib/printer.php';
require_once '../lib/studio_layouts.php';
require_once '../lib/studio_db.php';

function applyQR($sourceResource, $qrPath, $x, $y) {
    $qr = imagecreatefrompng($qrPath);
    imagecopy($sourceResource, $qr, $x, $y, 0, 0, imagesx($qr), imagesy($qr));
    imagedestroy($qr);
    return $sourceResource;
}

$rawFilename = $_GET['filename'] ?? ($_POST['filename'] ?? '');
$filename = studioSanitizeFilename((string)$rawFilename, ['jpg', 'jpeg']);
if ($filename === null) {
    studioSafeJson(['status' => 'error', 'error' => 'Tên tệp ảnh không hợp lệ.'], 400);
}

$copies = isset($_REQUEST['copies']) ? max(1, min(10, (int)$_REQUEST['copies'])) : 1;
$filename_source = studioResolveSafePath($config['foldersAbs']['images'], $filename, ['jpg', 'jpeg']);
$filename_print = studioResolveSafePath($config['foldersAbs']['print'], $filename, ['jpg', 'jpeg']);
$filename_codes = studioResolveSafePath($config['foldersAbs']['qrcodes'], $filename, ['jpg', 'jpeg', 'png']);
$quality = 100;

if ($filename_source === null || !file_exists($filename_source)) {
    studioSafeJson(['status' => 'error', 'error' => "Không tìm thấy tệp ảnh: {$filename}"], 404);
}

$imginfo = @getimagesize($filename_source);
$mimetype = $imginfo['mime'] ?? '';
if ($mimetype !== 'image/jpg' && $mimetype !== 'image/jpeg') {
    studioSafeJson(['status' => 'error', 'error' => 'Chỉ hỗ trợ tệp JPEG để in.'], 400);
}

// Create print-ready image if missing
if (!file_exists($filename_print)) {
    list($width, $height) = getimagesize($filename_source);
    $isStrip2x6 = ($height >= $width * 2.5);
    $doubleStrip = !empty($config['studio']['double_strip_print']);

    if ($isStrip2x6 && $doubleStrip && ($config['studio']['paper_preset'] ?? '4x6') === '4x6') {
        studioCreateDoubleStripPrintSheet($filename_source, $filename_print, $config['collage']['background_color'] ?? '#FFFFFF');
    } else {
        $image = imagecreatefromjpeg($filename_source);
        if ($width > $height || !empty($config['print']['no_rotate']) || $isStrip2x6) {
            imagejpeg($image, $filename_print, $quality);
            imagedestroy($image);
            $rotateQr = false;
        } else {
            $resultRotated = imagerotate($image, 90, 0);
            imagejpeg($resultRotated, $filename_print, $quality);
            imagedestroy($image);
            imagedestroy($resultRotated);
            $rotateQr = true;
        }

        if (!empty($config['print']['qrcode']) && file_exists('../vendor/phpqrcode/lib/full/qrlib.php')) {
            $source = imagecreatefromjpeg($filename_print);
            list($pw, $ph) = getimagesize($filename_print);
            if (!file_exists($filename_codes)) {
                $url = $config['qr']['append_filename'] ? ($config['qr']['url'] . rawurlencode($filename)) : $config['qr']['url'];
                include '../vendor/phpqrcode/lib/full/qrlib.php';
                QRcode::png($url, $filename_codes, QR_ECLEVEL_M, (int)$config['print']['qrSize'], (int)$config['print']['qrMargin']);
            }
            if (file_exists($filename_codes)) {
                list($qw, $qh) = getimagesize($filename_codes);
                $offset = is_numeric($config['print']['qrOffset']) ? (int)$config['print']['qrOffset'] : 16;
                $source = applyQR($source, $filename_codes, $pw - $qw - $offset, $ph - $qh - $offset);
                imagejpeg($source, $filename_print, $quality);
            }
            imagedestroy($source);
        }
    }
}

$result = studioExecutePrint($filename_print, $config, $copies);
if ($result['ok']) {
    studioMarkPrinted($config, $filename, $copies);
    studioLogEvent($config, 'print', "In {$copies} bản: {$filename} (" . ($result['printer'] ?? '') . ')', 'info', $result);
} else {
    studioLogEvent($config, 'print', "Lỗi in {$filename}: " . ($result['message'] ?? ''), 'error', $result);
}

$resp = [
    'status' => $result['ok'] ? 'ok' : 'error',
    'ok' => $result['ok'],
    'dry_run' => !empty($result['dry_run']),
    'code' => $result['code'] ?? ($result['ok'] ? 'OK' : 'ERROR'),
    'msg' => $result['message'] ?? '',
    'printer' => $result['printer'] ?? '',
    'copies' => $copies,
    'output' => $result['output'] ?? [],
    'php' => basename($_SERVER['PHP_SELF']),
];
echo json_encode($resp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
