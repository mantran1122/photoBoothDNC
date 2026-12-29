<?php
header('Content-Type: application/json; charset=utf-8');

require_once '../lib/db.php';
require_once '../lib/config.php';
require_once '../lib/log.php';
require_once '../lib/security.php';
studioSetSecurityHeaders();
require_once '../lib/studio_db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}

if (empty($_POST['file'])) {
    studioSafeJson(['success' => false, 'error' => 'Không có tên tệp được cung cấp.'], 400);
}

$rawFile = (string)$_POST['file'];
$file = studioSanitizeFilename($rawFile, ['jpg', 'jpeg', 'png']);
if ($file === null) {
    studioSafeJson(['success' => false, 'error' => 'Tên tệp không hợp lệ.'], 400);
}

// Require admin auth UNLESS the guest is deleting their own current-session photo
$isCurrentSessionFile = (isset($_SESSION['last_studio_file']) && $_SESSION['last_studio_file'] === $file)
    || (isset($_SESSION['studio_files']) && is_array($_SESSION['studio_files']) && in_array($file, $_SESSION['studio_files'], true));
if (!$isCurrentSessionFile && !studioIsAdminAuthenticated($config)) {
    studioSafeJson(['success' => false, 'error' => 'Không có quyền xóa ảnh này.'], 401);
}

$unavailableImages = [];
$failedImages = [];
$success = true;
$targets = [
    studioResolveSafePath($config['foldersAbs']['images'], $file, ['jpg', 'jpeg', 'png']),
    studioResolveSafePath($config['foldersAbs']['thumbs'], $file, ['jpg', 'jpeg', 'png']),
    studioResolveSafePath($config['foldersAbs']['keying'], $file, ['jpg', 'jpeg', 'png']),
    studioResolveSafePath($config['foldersAbs']['print'], $file, ['jpg', 'jpeg', 'png']),
    studioResolveSafePath($config['foldersAbs']['qrcodes'], $file, ['jpg', 'jpeg', 'png']),
];
if (!$config['picture']['keep_original']) {
    $targets[] = studioResolveSafePath($config['foldersAbs']['tmp'], $file, ['jpg', 'jpeg', 'png']);
}

foreach ($targets as $image) {
    if ($image === null) {
        continue;
    }
    if (is_file($image)) {
        if (!@unlink($image)) {
            $errormsg = basename($_SERVER['PHP_SELF']) . ': Could not delete ' . $image;
            logError($errormsg);
            $success = false;
            $failedImages[] = basename($image);
        }
    } else {
        $unavailableImages[] = basename($image);
    }
}

if ($config['database']['enabled']) {
    deleteImageFromDB($file);
}
studioMarkDeleted($config, $file);

$LogData = [
    'success' => $success,
    'file' => $file,
    'unavailable' => $unavailableImages,
    'failed' => $failedImages,
];
if (!$success || $config['dev']['loglevel'] > 1) {
    logError($LogData);
}
echo json_encode($LogData);
