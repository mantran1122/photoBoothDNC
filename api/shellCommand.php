<?php
header('Content-Type: application/json; charset=utf-8');

require_once '../lib/config.php';
require_once '../lib/log.php';
require_once '../lib/security.php';

$mode = (string)($_POST['mode'] ?? '');

if (in_array($mode, ['reboot', 'shutdown'], true)) {
    studioRequireAdminAuth($config, true);
}

$safeFile = isset($_POST['filename']) ? (studioSanitizeFilename((string)$_POST['filename'], ['jpg', 'jpeg', 'png']) ?? '') : '';

switch ($mode) {
    case 'pre-command':
        $rawCmd = trim((string)($config['pre_photo']['cmd'] ?? ''));
        if ($rawCmd === '') {
            studioSafeJson(['success' => true, 'skipped' => true]);
        }
        $cmd = $rawCmd;
        break;
    case 'post-command':
        $rawCmd = trim((string)($config['post_photo']['cmd'] ?? ''));
        if ($rawCmd === '') {
            studioSafeJson(['success' => true, 'skipped' => true]);
        }
        $cmd = strpos($rawCmd, '%s') !== false ? sprintf($rawCmd, escapeshellarg($safeFile)) : $rawCmd;
        break;
    case 'reboot':
        $rawCmd = trim((string)($config['reboot']['cmd'] ?? ''));
        if ($rawCmd === '') {
            studioSafeJson(['success' => false, 'error' => 'Lệnh khởi động lại chưa được cấu hình.'], 400);
        }
        $cmd = (defined('SERVER_OS') && SERVER_OS === 'windows') ? $rawCmd : ('sudo ' . $rawCmd);
        break;
    case 'shutdown':
        $rawCmd = trim((string)($config['shutdown']['cmd'] ?? ''));
        if ($rawCmd === '') {
            studioSafeJson(['success' => false, 'error' => 'Lệnh tắt máy chưa được cấu hình.'], 400);
        }
        $cmd = (defined('SERVER_OS') && SERVER_OS === 'windows') ? $rawCmd : ('sudo ' . $rawCmd);
        break;
    default:
        studioSafeJson(['success' => false, 'error' => 'Chế độ lệnh không hợp lệ.'], 400);
}

$output = [];
$retval = 0;
@exec($cmd . ' 2>&1', $output, $retval);

$LogData = [
    'success' => ($retval === 0),
    'output' => $output,
    'retval' => $retval,
    'php' => basename($_SERVER['PHP_SELF']),
];
if ($config['dev']['loglevel'] > 1) {
    logError($LogData);
}
studioSafeJson($LogData);
