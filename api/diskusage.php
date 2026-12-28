<?php
header('Content-Type: application/json; charset=utf-8');

require_once '../lib/config.php';
require_once '../lib/hzip.php';
require_once '../lib/security.php';

studioRequireAdminAuth($config, true);

$data = $_POST;
$file = date('Ymd-Hi') . '.zip';

if (!isset($data['type'])) {
    studioSafeJson(['error' => 'Missing type'], 400);
}

if ($data['type'] == 'zip') {
    $source = $config['foldersAbs']['images'];
    $zipOut = $config['foldersAbs']['archives'] . DIRECTORY_SEPARATOR . $file;

    HZip::zipDir($source, $zipOut);

    studioSafeJson([
        'success' => 'zip',
        'file' => $file,
    ]);
}
