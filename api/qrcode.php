<?php
require_once '../lib/config.php';
require_once '../lib/helper.php';
require_once '../lib/security.php';
studioSetSecurityHeaders();

$rawFilename = isset($_GET['filename']) ? (string)$_GET['filename'] : '';
$filename = studioSanitizeFilename($rawFilename, ['jpg', 'jpeg', 'png']);
if ($config['qr']['append_filename'] && $filename === null) {
    http_response_code(400);
    exit('Invalid filename.');
}

$baseUrl = $config['qr']['url'];
if ($config['qr']['append_filename']) {
    $url = $baseUrl . rawurlencode($filename);
} else {
    $url = $baseUrl;
}

include '../vendor/phpqrcode/lib/full/qrlib.php';
switch ($config['qr']['ecLevel']) {
    case 'QR_ECLEVEL_L':
        $ecLevel = QR_ECLEVEL_L;
        break;
    case 'QR_ECLEVEL_M':
        $ecLevel = QR_ECLEVEL_M;
        break;
    case 'QR_ECLEVEL_Q':
        $ecLevel = QR_ECLEVEL_Q;
        break;
    case 'QR_ECLEVEL_H':
        $ecLevel = QR_ECLEVEL_H;
        break;
    default:
        $ecLevel = QR_ECLEVEL_M;
        break;
}

header('Content-Type: image/png');
header('Cache-Control: private, no-store, max-age=0');
QRcode::png($url, false, $ecLevel, 8, 2);
