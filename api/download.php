<?php
require_once '../lib/config.php';
require_once '../lib/security.php';
studioSetSecurityHeaders();

if (empty($config['download']['enabled'])) {
    http_response_code(403);
    exit('Download disabled.');
}

$rawImage = isset($_GET['image']) ? (string)$_GET['image'] : '';
$safeImage = studioSanitizeFilename($rawImage, ['jpg', 'jpeg', 'png']);
if ($safeImage === null) {
    http_response_code(400);
    exit('Invalid image filename.');
}

$downloadThumbs = !empty($config['download']['thumbs']);
$targetDir = $downloadThumbs ? $config['foldersAbs']['thumbs'] : $config['foldersAbs']['images'];
$fullPath = studioResolveSafePath($targetDir, $safeImage, ['jpg', 'jpeg', 'png']);

if ($fullPath === null || !is_file($fullPath)) {
    // Fallback to full-res if thumb missing
    $fullPath = studioResolveSafePath($config['foldersAbs']['images'], $safeImage, ['jpg', 'jpeg', 'png']);
    if ($fullPath === null || !is_file($fullPath)) {
        http_response_code(404);
        exit('Image not found.');
    }
}

$mime = (strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)) === 'png') ? 'image/png' : 'image/jpeg';
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: attachment; filename="photobooth-' . $safeImage . '"');
header('Cache-Control: private, no-store, max-age=0');
readfile($fullPath);
exit();
