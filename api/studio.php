<?php
/**
 * Unified API for Photobooth VN Korean Edition (public session + admin studio).
 * Preserves MIT license of PhotoboothProject/photobooth.
 */

require_once '../lib/config.php';
require_once '../lib/db.php';
require_once '../lib/filter.php';
require_once '../lib/resize.php';
require_once '../lib/security.php';
require_once '../lib/studio_layouts.php';
require_once '../lib/studio_db.php';
require_once '../lib/printer.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
studioSetSecurityHeaders();

$action = (string)($_REQUEST['action'] ?? '');

function studioSaveMyConfig(array $overrides, string $myConfigFile, array $defaultConfig): bool {
    $current = [];
    if (file_exists($myConfigFile)) {
        $config = [];
        include $myConfigFile;
        if (is_array($config)) {
            $current = $config;
        }
    }
    $merged = array_deep_merge($current, $overrides);
    $content = "<?php\n\$config = " . var_export($merged, true) . ";\n";
    $ok = @file_put_contents($myConfigFile, $content) !== false;
    if ($ok && function_exists('opcache_invalidate')) {
        @opcache_invalidate($myConfigFile, true);
    }
    return $ok;
}

switch ($action) {
    /* ============ PUBLIC KIOSK ENDPOINTS ============ */
    case 'bootstrap':
        studioMaybeAutoPurge($config, 'studioPurgeExpired');
        $allLayouts = studioGetLayouts();
        $enabledCodes = $config['studio']['enabled_layouts'] ?? array_keys($allLayouts);
        $layouts = [];
        $freeMode = !empty($config['studio']['free_mode']);
        foreach ($allLayouts as $code => $l) {
            if (in_array($code, $enabledCodes, true)) {
                $l['price'] = $freeMode ? 0 : studioGetLayoutPrice($config, $code);
                $l['price_formatted'] = ($freeMode || $l['price'] === 0) ? 'Miễn phí' : studioFormatVnd($l['price']);
                $layouts[] = $l;
            }
        }
        $disabledFilters = is_array($config['filters']['disabled'] ?? null) ? $config['filters']['disabled'] : [];
        $filters = [];
        foreach (AVAILABLE_FILTERS as $fk => $fLabel) {
            if (!in_array($fk, $disabledFilters, true)) {
                $filters[] = ['id' => $fk, 'label' => $fLabel];
            }
        }
        $frames = studioListFrames($config, null, true);

        $demoFolder = __DIR__ . '/../resources/img/demo/';
        $demoImages = [];
        if (is_dir($demoFolder)) {
            $found = array_values(array_filter(scandir($demoFolder) ?: [], function ($f) {
                return (bool)preg_match('/\.(jpe?g|png)$/i', $f);
            }));
            sort($found);
            foreach ($found as $df) {
                $demoImages[] = 'resources/img/demo/' . rawurlencode($df);
            }
        }

        studioSafeJson([
            'ok' => true,
            'version' => '4.5.1-vn.2',
            'branding' => [
                'name' => $config['ui']['branding'] ?? 'SeoulSnap Studio',
                'subtitle' => $config['studio']['brand_subtitle'] ?? 'Tự động chụp · In lấy liền',
                'logo_path' => $config['studio']['logo_path'] ?? '',
                'accent_color' => $config['studio']['accent_color'] ?? '#E86B85',
                'bg_color' => $config['studio']['bg_color'] ?? '#FAF7F2',
                'card_color' => $config['studio']['card_color'] ?? '#FFFFFF',
                'text_color' => $config['studio']['text_color'] ?? '#1E1E24',
                'print_footer' => $config['studio']['print_footer'] ?? 'Kỷ niệm đẹp mỗi ngày',
            ],
            'settings' => [
                'default_layout' => $config['studio']['default_layout'] ?? 'strip-4',
                'default_filter' => $config['filters']['defaults'] ?? 'plain',
                'countdown_seconds' => max(2, (int)($config['collage']['cntdwn_time'] ?? 3)),
                'continuous_time' => max(1, (int)($config['collage']['continuous_time'] ?? 2)),
                'allow_retake' => !empty($config['studio']['allow_retake']),
                'auto_print' => !empty($config['print']['auto']),
                'auto_print_delay' => (int)($config['print']['auto_delay'] ?? 1000),
                'max_copies' => max(1, (int)($config['studio']['max_copies'] ?? 5)),
                'free_mode' => !empty($config['studio']['free_mode']),
                'extra_print_price' => !empty($config['studio']['free_mode']) ? 0 : (int)($config['studio']['pricing']['extra_print'] ?? 0),
                'kiosk_mode' => !empty($config['studio']['kiosk_mode']),
                'auto_reset_seconds' => max(15, (int)($config['studio']['auto_reset_seconds'] ?? 60)),
                'public_gallery' => !empty($config['studio']['public_gallery']),
                'retention_hours' => (int)($config['studio']['retention_hours'] ?? 72),
                'privacy_notice' => $config['studio']['privacy_notice'] ?? '',
                'wifi_ssid' => $config['webserver']['ssid'] ?? '',
                'wifi_password_hint' => $config['studio']['wifi_password_hint'] ?? '',
                'camera_device_id' => $config['studio']['camera_device_id'] ?? '',
                'flip' => $config['preview']['flip'] ?? 'flip-horizontal',
                'demo_mode' => !empty($config['dev']['demo_images']),
                'qr_enabled' => !empty($config['qr']['enabled']),
                'qr_base_url' => $config['qr']['url'],
                'printer_name' => $config['studio']['printer_name'] ?? '',
                'printer_dry_run' => !empty($config['studio']['printer_dry_run']),
                'video_width' => (int)($config['preview']['videoWidth'] ?? 1280),
                'video_height' => (int)($config['preview']['videoHeight'] ?? 720),
            ],
            'layouts' => $layouts,
            'frames' => $frames,
            'filters' => $filters,
            'demo_images' => $demoImages,
            'lan_ip' => studioGetLanIp(),
            'is_admin' => studioIsAdminAuthenticated($config),
        ]);
        break;

    case 'upload_shot':
        $sessionId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['session_id'] ?? ''));
        $shotIndex = (int)($_POST['shot_index'] ?? -1);
        if ($sessionId === '' || strlen($sessionId) > 64 || $shotIndex < 0 || $shotIndex > 10) {
            studioSafeJson(['ok' => false, 'error' => 'Tham số phiên chụp không hợp lệ.'], 400);
        }

        $tmpDir = $config['foldersAbs']['tmp'];
        $destPath = $tmpDir . DIRECTORY_SEPARATOR . 'ses_' . $sessionId . '_' . $shotIndex . '.jpg';

        if (!empty($_POST['demo_mode']) && $_POST['demo_mode'] === '1') {
            $demoFolder = __DIR__ . '/../resources/img/demo/';
            $demoFiles = array_values(array_filter(scandir($demoFolder) ?: [], function ($f) {
                return (bool)preg_match('/\.(jpe?g|png)$/i', $f);
            }));
            sort($demoFiles);
            if (empty($demoFiles)) {
                studioSafeJson(['ok' => false, 'error' => 'Không tìm thấy ảnh mẫu demo.'], 500);
            }
            copy($demoFolder . $demoFiles[$shotIndex % count($demoFiles)], $destPath);
        } else {
            $imgData = (string)($_POST['image_data'] ?? '');
            if (!preg_match('/^data:image\/(jpeg|jpg|png);base64,/', $imgData)) {
                studioSafeJson(['ok' => false, 'error' => 'Dữ liệu ảnh chụp không hợp lệ.'], 400);
            }
            $raw = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $imgData), true);
            if ($raw === false || strlen($raw) < 1000 || strlen($raw) > 12582912) {
                studioSafeJson(['ok' => false, 'error' => 'Kích thước hoặc dữ liệu ảnh chụp không hợp lệ.'], 400);
            }
            $info = @getimagesizefromstring($raw);
            if ($info === false || !in_array($info['mime'] ?? '', ['image/jpeg', 'image/png'], true)) {
                studioSafeJson(['ok' => false, 'error' => 'Nội dung tệp không phải hình ảnh hợp lệ.'], 400);
            }
            file_put_contents($destPath, $raw);
        }

        studioSafeJson([
            'ok' => true,
            'session_id' => $sessionId,
            'shot_index' => $shotIndex,
            'tmp_file' => basename($destPath),
        ]);
        break;

    case 'cleanup_session':
        $sessionId = (string)($_POST['session_id'] ?? '');
        $removed = studioCleanupSessionTmp($config, $sessionId);
        studioSafeJson(['ok' => true, 'removed' => $removed]);
        break;

    case 'compose':
        $sessionId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['session_id'] ?? ''));
        $layoutCode = (string)($_POST['layout_code'] ?? 'strip-4');
        $filter = (string)($_POST['filter'] ?? 'plain');
        $frameName = (string)($_POST['frame'] ?? '');
        $copies = max(1, min(10, (int)($_POST['copies'] ?? 1)));
        $existingOut = studioSanitizeFilename((string)($_POST['existing_file'] ?? ''), ['jpg', 'jpeg']);

        $layout = studioGetLayoutByCode($layoutCode);
        if (!$layout) {
            studioSafeJson(['ok' => false, 'error' => 'Bố cục không hợp lệ.'], 400);
        }
        if (!array_key_exists($filter, AVAILABLE_FILTERS)) {
            $filter = 'plain';
        }

        $tmpDir = $config['foldersAbs']['tmp'];
        $shots = [];
        for ($i = 0; $i < $layout['shots']; $i++) {
            $p = $tmpDir . DIRECTORY_SEPARATOR . 'ses_' . $sessionId . '_' . $i . '.jpg';
            if (!file_exists($p)) {
                studioSafeJson(['ok' => false, 'error' => 'Thiếu ảnh chụp số ' . ($i + 1) . ' trong phiên.'], 400);
            }
            $shots[] = $p;
        }

        $framePath = '';
        if ($frameName !== '') {
            $safeFrame = studioSanitizeFilename($frameName, ['png']);
            if ($safeFrame !== null) {
                $candidate = studioGetFramesDir($config) . DIRECTORY_SEPARATOR . $safeFrame;
                if (is_file($candidate)) {
                    $framePath = $candidate;
                }
            }
        }

        $outFilename = $existingOut ?: ('SN_' . date('Ymd_His') . '_' . substr(md5($sessionId . microtime()), 0, 6) . '.jpg');
        $outPath = $config['foldersAbs']['images'] . DIRECTORY_SEPARATOR . $outFilename;
        $thumbPath = $config['foldersAbs']['thumbs'] . DIRECTORY_SEPARATOR . $outFilename;
        $printPath = $config['foldersAbs']['print'] . DIRECTORY_SEPARATOR . $outFilename;

        // If re-filtering/re-framing, invalidate cached print sheet
        if (is_file($printPath)) {
            @unlink($printPath);
        }

        $composeCfg = $config;
        // Browser already mirrored canvas if needed; avoid double-flipping unless explicitly set for DSLR
        $composeCfg['picture']['flip'] = 'off';

        $ok = studioCreateComposition($shots, $outPath, $layoutCode, $filter, $framePath, $composeCfg);
        if (!$ok || !is_file($outPath)) {
            studioSafeJson(['ok' => false, 'error' => 'Không thể ghép ảnh. Vui lòng thử lại.'], 500);
        }

        // Thumbnail
        $res = @imagecreatefromjpeg($outPath);
        if ($res) {
            $thumbSize = max(360, (int)substr((string)($config['picture']['thumb_size'] ?? '540px'), 0, -2));
            $thumb = resizeImage($res, $thumbSize, $thumbSize);
            imagejpeg($thumb, $thumbPath, (int)($config['jpeg_quality']['thumb'] ?? 75));
            imagedestroy($thumb);
            imagedestroy($res);
        }

        // Keep DB compatible with original Photobooth gallery
        if (!empty($config['database']['enabled'])) {
            appendImageToDB($outFilename);
        }

        studioRecordSession($config, [
            'filename' => $outFilename,
            'layout_code' => $layoutCode,
            'filter_name' => $filter,
            'frame_name' => $framePath ? basename($framePath) : '',
            'copies' => $copies,
            'consent_gallery' => 0,
        ]);

        $_SESSION['last_studio_file'] = $outFilename;
        if (!isset($_SESSION['studio_files']) || !is_array($_SESSION['studio_files'])) {
            $_SESSION['studio_files'] = [];
        }
        $_SESSION['studio_files'][] = $outFilename;
        $_SESSION['studio_files'] = array_slice(array_unique($_SESSION['studio_files']), -20);

        $downloadUrl = $config['qr']['url'] . rawurlencode($outFilename);
        studioSafeJson([
            'ok' => true,
            'filename' => $outFilename,
            'image_url' => 'data/images/' . rawurlencode($outFilename) . '?t=' . time(),
            'thumb_url' => 'data/thumbs/' . rawurlencode($outFilename) . '?t=' . time(),
            'qr_url' => 'api/qrcode.php?filename=' . rawurlencode($outFilename),
            'download_url' => $downloadUrl,
            'layout' => $layoutCode,
            'filter' => $filter,
            'frame' => $framePath ? basename($framePath) : '',
            'copies' => $copies,
            'total_price' => !empty($config['studio']['free_mode']) ? 0 : (studioGetLayoutPrice($config, $layoutCode) + max(0, $copies - 1) * (int)($config['studio']['pricing']['extra_print'] ?? 0)),
        ]);
        break;

    case 'consent':
        $filename = studioSanitizeFilename((string)($_POST['filename'] ?? ''), ['jpg', 'jpeg']);
        $consent = !empty($_POST['consent']) && $_POST['consent'] !== '0' && $_POST['consent'] !== 'false';
        if ($filename === null) {
            studioSafeJson(['ok' => false, 'error' => 'Tên tệp không hợp lệ.'], 400);
        }
        $isOwner = (isset($_SESSION['last_studio_file']) && $_SESSION['last_studio_file'] === $filename)
            || (isset($_SESSION['studio_files']) && is_array($_SESSION['studio_files']) && in_array($filename, $_SESSION['studio_files'], true));
        if (!$isOwner && !studioIsAdminAuthenticated($config)) {
            studioSafeJson(['ok' => false, 'error' => 'Không có quyền cập nhật.'], 401);
        }
        studioUpdateConsent($config, $filename, $consent);
        studioSafeJson(['ok' => true, 'filename' => $filename, 'consent' => $consent]);
        break;

    case 'printer_status':
        $name = trim((string)($_GET['printer'] ?? ($config['studio']['printer_name'] ?? '')));
        if ($name === '') {
            studioSafeJson(['ok' => true, 'status' => 'NotConfigured', 'status_vi' => 'Chưa cấu hình máy in', 'ready' => false, 'dry_run' => !empty($config['studio']['printer_dry_run'])]);
        }
        $st = studioGetPrinterStatus($name);
        $st['ok'] = true;
        $st['dry_run'] = !empty($config['studio']['printer_dry_run']);
        studioSafeJson($st);
        break;

    case 'log_event':
        $category = preg_replace('/[^a-z0-9_-]/i', '', (string)($_POST['category'] ?? 'client'));
        $level = in_array($_POST['level'] ?? 'info', ['info', 'warn', 'error'], true) ? $_POST['level'] : 'info';
        $message = mb_substr((string)($_POST['message'] ?? ''), 0, 500, 'UTF-8');
        if ($message !== '') {
            studioLogEvent($config, $category, $message, $level);
        }
        studioSafeJson(['ok' => true]);
        break;

    /* ============ ADMIN-PROTECTED ENDPOINTS ============ */
    case 'admin_stats':
        studioRequireAdminAuth($config, true);
        studioMaybeAutoPurge($config, 'studioPurgeExpired');
        $lastPurgeFile = ($config['foldersAbs']['data'] ?? '') . DIRECTORY_SEPARATOR . '.last_purge';
        $lastPurge = is_file($lastPurgeFile) ? date('d/m/Y H:i', (int)filemtime($lastPurgeFile)) : 'Chưa chạy';
        $printerName = trim((string)($config['studio']['printer_name'] ?? ''));
        $printerHealth = $printerName !== '' ? studioGetPrinterStatus($printerName) : ['status_vi' => 'Chưa chọn', 'ready' => false];
        $health = [
            'php_version' => PHP_VERSION,
            'gd_ok' => extension_loaded('gd') && function_exists('imagettftext'),
            'sqlite_ok' => extension_loaded('pdo_sqlite'),
            'lan_ip' => studioGetLanIp(),
            'last_purge' => $lastPurge,
            'retention_hours' => (int)($config['studio']['retention_hours'] ?? 72),
            'printer_name' => $printerName,
            'printer_dry_run' => !empty($config['studio']['printer_dry_run']),
            'printer_status_vi' => $printerHealth['status_vi'] ?? 'Không rõ',
            'printer_ready' => !empty($printerHealth['ready']),
            'demo_mode' => !empty($config['dev']['demo_images']),
        ];
        studioSafeJson(['ok' => true, 'stats' => studioGetStats($config), 'health' => $health]);
        break;

    case 'admin_printers':
        studioRequireAdminAuth($config, true);
        studioSafeJson(['ok' => true, 'printers' => studioListPrinters(), 'selected' => $config['studio']['printer_name'] ?? '']);
        break;

    case 'admin_test_print':
        studioRequireAdminAuth($config, true);
        $printerName = trim((string)($_POST['printer_name'] ?? ($config['studio']['printer_name'] ?? '')));
        $dryRun = !empty($_POST['dry_run']) && $_POST['dry_run'] === '1';

        // Generate a crisp Vietnamese test page image
        $testPath = $config['foldersAbs']['tmp'] . DIRECTORY_SEPARATOR . 'test_print_page.jpg';
        $img = imagecreatetruecolor(1200, 1800);
        $bg = imagecolorallocate($img, 250, 247, 242);
        imagefill($img, 0, 0, $bg);
        $border = imagecolorallocate($img, 232, 107, 133);
        imagerectangle($img, 40, 40, 1160, 1760, $border);
        imagerectangle($img, 50, 50, 1150, 1750, $border);
        studioDrawCenteredText($img, 'KIỂM TRA MÁY IN PHOTOBOOTH', 44, 620, [30, 30, 36], 'Bold');
        studioDrawCenteredText($img, (string)($config['ui']['branding'] ?? 'SEOULSNAP STUDIO'), 34, 720, [232, 107, 133], 'SemiBold');
        studioDrawCenteredText($img, 'Máy in: ' . ($printerName ?: 'Chưa chọn'), 26, 860, [80, 80, 92], 'Regular');
        studioDrawCenteredText($img, 'Thời gian: ' . date('d/m/Y H:i:s'), 26, 920, [80, 80, 92], 'Regular');
        studioDrawCenteredText($img, 'Nếu bạn nhìn thấy trang này, kết nối in đã hoạt động tốt.', 24, 1040, [60, 60, 72], 'Regular');
        imagejpeg($img, $testPath, 92);
        imagedestroy($img);

        $tmpCfg = $config;
        $tmpCfg['studio']['printer_name'] = $printerName;
        $tmpCfg['studio']['printer_dry_run'] = $dryRun;
        $res = studioExecutePrint($testPath, $tmpCfg, 1);
        studioLogEvent($config, 'print', 'In thử nghiệm: ' . ($res['message'] ?? ''), $res['ok'] ? 'info' : 'error', $res);
        studioSafeJson($res);
        break;

    case 'admin_frames':
        studioRequireAdminAuth($config, true);
        studioSafeJson(['ok' => true, 'frames' => studioListFrames($config, null, false)]);
        break;

    case 'admin_upload_frame':
        studioRequireAdminAuth($config, true);
        if (empty($_FILES['frame_file'])) {
            studioSafeJson(['ok' => false, 'error' => 'Vui lòng chọn tệp PNG trong suốt.'], 400);
        }
        $val = studioValidateUploadedImage($_FILES['frame_file'], ['png'], 15728640);
        if (!$val['ok']) {
            studioSafeJson(['ok' => false, 'error' => $val['error']], 400);
        }
        $layoutGroup = (string)($_POST['layout_group'] ?? 'strip-4');
        $allowedGroups = array_merge(['all'], array_keys(studioGetLayouts()));
        if (!in_array($layoutGroup, $allowedGroups, true)) {
            $layoutGroup = 'all';
        }
        $label = trim((string)($_POST['label'] ?? ''));
        if ($label === '') {
            $label = pathinfo($_FILES['frame_file']['name'], PATHINFO_FILENAME);
        }
        $slug = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower(pathinfo($_FILES['frame_file']['name'], PATHINFO_FILENAME)));
        $slug = trim($slug, '_') ?: 'frame';
        $saveName = $layoutGroup . '_' . $slug . '_' . substr(md5((string)microtime(true)), 0, 5) . '.png';
        $dest = studioGetFramesDir($config) . DIRECTORY_SEPARATOR . $saveName;
        if (!move_uploaded_file($_FILES['frame_file']['tmp_name'], $dest)) {
            studioSafeJson(['ok' => false, 'error' => 'Không thể lưu tệp khung ảnh.'], 500);
        }
        $pdo = studioDb($config);
        if ($pdo) {
            $stmt = $pdo->prepare('INSERT OR REPLACE INTO frames (filename, label, layout_group, enabled, sort_order, created_at) VALUES (?, ?, ?, 1, 5, ?)');
            $stmt->execute([$saveName, $label, $layoutGroup, date('Y-m-d H:i:s')]);
        }
        studioSafeJson(['ok' => true, 'filename' => $saveName, 'label' => $label, 'layout_group' => $layoutGroup]);
        break;

    case 'admin_toggle_frame':
        studioRequireAdminAuth($config, true);
        $safeFrame = studioSanitizeFilename((string)($_POST['filename'] ?? ''), ['png']);
        $enabled = !empty($_POST['enabled']) && $_POST['enabled'] !== '0' && $_POST['enabled'] !== 'false';
        if ($safeFrame === null) {
            studioSafeJson(['ok' => false, 'error' => 'Tên khung không hợp lệ.'], 400);
        }
        $pdo = studioDb($config);
        if ($pdo) {
            $stmt = $pdo->prepare('UPDATE frames SET enabled = ? WHERE filename = ?');
            $stmt->execute([$enabled ? 1 : 0, $safeFrame]);
        }
        studioSafeJson(['ok' => true]);
        break;

    case 'admin_delete_frame':
        studioRequireAdminAuth($config, true);
        $safeFrame = studioSanitizeFilename((string)($_POST['filename'] ?? ''), ['png']);
        if ($safeFrame === null) {
            studioSafeJson(['ok' => false, 'error' => 'Tên khung không hợp lệ.'], 400);
        }
        $path = studioResolveSafePath(studioGetFramesDir($config), $safeFrame, ['png']);
        if ($path && is_file($path)) {
            @unlink($path);
        }
        $pdo = studioDb($config);
        if ($pdo) {
            $stmt = $pdo->prepare('DELETE FROM frames WHERE filename = ?');
            $stmt->execute([$safeFrame]);
        }
        studioSafeJson(['ok' => true]);
        break;

    case 'admin_upload_logo':
        studioRequireAdminAuth($config, true);
        if (empty($_FILES['logo_file'])) {
            studioSafeJson(['ok' => false, 'error' => 'Vui lòng chọn tệp logo.'], 400);
        }
        $val = studioValidateUploadedImage($_FILES['logo_file'], ['png', 'jpg', 'jpeg', 'webp'], 5242880);
        if (!$val['ok']) {
            studioSafeJson(['ok' => false, 'error' => $val['error']], 400);
        }
        $brandDir = $config['foldersAbs']['private'] . DIRECTORY_SEPARATOR . 'branding';
        if (!is_dir($brandDir)) {
            @mkdir($brandDir, 0755, true);
        }
        $saveName = 'logo_' . date('Ymd_His') . '.' . $val['ext'];
        $dest = $brandDir . DIRECTORY_SEPARATOR . $saveName;
        if (!move_uploaded_file($_FILES['logo_file']['tmp_name'], $dest)) {
            studioSafeJson(['ok' => false, 'error' => 'Không thể lưu logo.'], 500);
        }
        $relPath = 'private/branding/' . $saveName;
        studioSaveMyConfig(['studio' => ['logo_path' => $relPath]], $my_config_file, $defaultConfig);
        studioSafeJson(['ok' => true, 'logo_path' => $relPath]);
        break;

    case 'admin_save_settings':
        studioRequireAdminAuth($config, true);
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw ?: '{}', true);
        if (!is_array($payload)) {
            studioSafeJson(['ok' => false, 'error' => 'Dữ liệu cấu hình không hợp lệ.'], 400);
        }

        $overrides = [];
        if (isset($payload['branding']) && is_array($payload['branding'])) {
            $b = $payload['branding'];
            $overrides['ui']['branding'] = mb_substr(trim((string)($b['name'] ?? 'SeoulSnap Studio')), 0, 80, 'UTF-8');
            $overrides['start_screen']['title'] = $overrides['ui']['branding'];
            $overrides['studio']['brand_subtitle'] = mb_substr(trim((string)($b['subtitle'] ?? '')), 0, 140, 'UTF-8');
            $overrides['start_screen']['subtitle'] = $overrides['studio']['brand_subtitle'];
            $overrides['studio']['print_footer'] = mb_substr(trim((string)($b['print_footer'] ?? '')), 0, 100, 'UTF-8');
            foreach (['accent_color', 'bg_color', 'card_color', 'text_color'] as $ck) {
                if (isset($b[$ck]) && preg_match('/^#[0-9a-fA-F]{6}$/', (string)$b[$ck])) {
                    $overrides['studio'][$ck] = $b[$ck];
                }
            }
            if (array_key_exists('logo_path', $b) && ($b['logo_path'] === '' || preg_match('#^private/branding/[a-zA-Z0-9._-]+$#', (string)$b['logo_path']))) {
                $overrides['studio']['logo_path'] = (string)$b['logo_path'];
            }
        }
        if (isset($payload['devices']) && is_array($payload['devices'])) {
            $d = $payload['devices'];
            $overrides['studio']['camera_device_id'] = (string)($d['camera_device_id'] ?? '');
            $overrides['preview']['flip'] = in_array($d['flip'] ?? '', ['off', 'flip-horizontal', 'flip-vertical'], true) ? $d['flip'] : 'flip-horizontal';
            $overrides['preview']['videoWidth'] = (string)max(640, min(3840, (int)($d['video_width'] ?? 1280)));
            $overrides['preview']['videoHeight'] = (string)max(480, min(2160, (int)($d['video_height'] ?? 720)));
            $overrides['dev']['demo_images'] = !empty($d['demo_mode']);
            $overrides['studio']['printer_name'] = trim((string)($d['printer_name'] ?? ''));
            $overrides['studio']['printer_dry_run'] = !empty($d['printer_dry_run']);
            $overrides['print']['auto'] = !empty($d['auto_print']);
            $overrides['print']['from_result'] = true;
            $overrides['studio']['paper_preset'] = in_array($d['paper_preset'] ?? '4x6', ['2x6', '4x6', 'A4'], true) ? $d['paper_preset'] : '4x6';
            $overrides['studio']['double_strip_print'] = !empty($d['double_strip_print']);
            $overrides['studio']['max_copies'] = max(1, min(10, (int)($d['max_copies'] ?? 5)));
            if (isset($d['webserver_ip'])) {
                $overrides['webserver']['ip'] = trim((string)$d['webserver_ip']);
            }
            if (isset($d['wifi_ssid'])) {
                $overrides['webserver']['ssid'] = trim((string)$d['wifi_ssid']);
            }
            if (isset($d['wifi_password_hint'])) {
                $overrides['studio']['wifi_password_hint'] = trim((string)$d['wifi_password_hint']);
            }
        }
        if (isset($payload['capture']) && is_array($payload['capture'])) {
            $c = $payload['capture'];
            $cnt = max(2, min(10, (int)($c['countdown_seconds'] ?? 3)));
            $overrides['collage']['cntdwn_time'] = (string)$cnt;
            $overrides['picture']['cntdwn_time'] = (string)$cnt;
            $overrides['collage']['continuous_time'] = (string)max(1, min(10, (int)($c['continuous_time'] ?? 2)));
            $overrides['studio']['allow_retake'] = !empty($c['allow_retake']);
            $overrides['studio']['kiosk_mode'] = !empty($c['kiosk_mode']);
            $overrides['studio']['auto_reset_seconds'] = max(15, min(300, (int)($c['auto_reset_seconds'] ?? 60)));
            $overrides['jpeg_quality']['image'] = max(60, min(100, (int)($c['jpeg_quality'] ?? 96)));
            if (isset($c['default_layout']) && studioGetLayoutByCode((string)$c['default_layout'])) {
                $overrides['studio']['default_layout'] = (string)$c['default_layout'];
            }
            if (isset($c['enabled_layouts']) && is_array($c['enabled_layouts'])) {
                $valid = array_values(array_intersect(array_keys(studioGetLayouts()), $c['enabled_layouts']));
                if (!empty($valid)) {
                    $overrides['studio']['enabled_layouts'] = $valid;
                }
            }
            if (isset($c['default_filter']) && array_key_exists((string)$c['default_filter'], AVAILABLE_FILTERS)) {
                $overrides['filters']['defaults'] = (string)$c['default_filter'];
            }
            if (isset($c['disabled_filters']) && is_array($c['disabled_filters'])) {
                $overrides['filters']['disabled'] = array_values(array_intersect(array_keys(AVAILABLE_FILTERS), $c['disabled_filters']));
            }
        }
        if (isset($payload['pricing']) && is_array($payload['pricing'])) {
            $p = $payload['pricing'];
            $overrides['studio']['free_mode'] = !empty($p['free_mode']);
            foreach (['price_strip_2', 'price_strip_3', 'price_strip_4', 'price_4x6_2', 'price_4x6_3', 'price_4x6_4', 'price_4x6_6', 'extra_print'] as $pk) {
                if (isset($p[$pk])) {
                    $overrides['studio']['pricing'][$pk] = max(0, (int)$p[$pk]);
                }
            }
            if (isset($p['retention_hours'])) {
                $overrides['studio']['retention_hours'] = max(0, min(8760, (int)$p['retention_hours']));
            }
            if (isset($p['privacy_notice'])) {
                $overrides['studio']['privacy_notice'] = mb_substr(trim((string)$p['privacy_notice']), 0, 400, 'UTF-8');
            }
            $overrides['studio']['public_gallery'] = !empty($p['public_gallery']);
            $overrides['gallery']['enabled'] = !empty($p['public_gallery']);
        }
        if (isset($payload['security']) && is_array($payload['security'])) {
            $s = $payload['security'];
            $loginEnabled = !empty($s['login_enabled']);
            $username = trim((string)($s['username'] ?? ($config['login']['username'] ?? 'admin')));
            $newPass = (string)($s['new_password'] ?? '');
            if ($loginEnabled) {
                if ($newPass !== '') {
                    if (strlen($newPass) < 6) {
                        studioSafeJson(['ok' => false, 'error' => 'Mật khẩu quản trị phải có tối thiểu 6 ký tự.'], 400);
                    }
                    $overrides['login']['password'] = password_hash($newPass, PASSWORD_DEFAULT);
                } elseif (empty($config['login']['password'])) {
                    studioSafeJson(['ok' => false, 'error' => 'Vui lòng đặt mật khẩu khi bật xác thực quản trị.'], 400);
                }
                $overrides['login']['enabled'] = true;
                $overrides['login']['username'] = $username ?: 'admin';
                $overrides['protect']['admin'] = true;
                $overrides['protect']['localhost_admin'] = !empty($s['protect_localhost_admin']);
            } else {
                $overrides['login']['enabled'] = false;
            }
        }

        if (studioSaveMyConfig($overrides, $my_config_file, $defaultConfig)) {
            studioLogEvent($config, 'config', 'Quản trị viên đã cập nhật cấu hình Studio.');
            studioSafeJson(['ok' => true, 'message' => 'Đã lưu cấu hình thành công.']);
        }
        studioSafeJson(['ok' => false, 'error' => 'Không thể ghi tệp cấu hình config/my.config.inc.php.'], 500);
        break;

    case 'admin_gallery':
        studioRequireAdminAuth($config, true);
        $pdo = studioDb($config);
        $imagesDir = $config['foldersAbs']['images'];
        $files = glob($imagesDir . DIRECTORY_SEPARATOR . '*.{jpg,jpeg,JPG,JPEG}', GLOB_BRACE) ?: [];
        usort($files, function ($a, $b) {
            return filemtime($b) <=> filemtime($a);
        });
        $metaMap = [];
        if ($pdo) {
            $rows = $pdo->query('SELECT * FROM sessions')->fetchAll();
            foreach ($rows as $r) {
                $metaMap[$r['filename']] = $r;
            }
        }
        $items = [];
        foreach ($files as $path) {
            $name = basename($path);
            $meta = $metaMap[$name] ?? null;
            $items[] = [
                'filename' => $name,
                'url' => '../data/images/' . rawurlencode($name),
                'thumb_url' => is_file($config['foldersAbs']['thumbs'] . DIRECTORY_SEPARATOR . $name)
                    ? '../data/thumbs/' . rawurlencode($name)
                    : '../data/images/' . rawurlencode($name),
                'qr_url' => '../api/qrcode.php?filename=' . rawurlencode($name),
                'download_url' => '../api/download.php?image=' . rawurlencode($name),
                'size_kb' => round(filesize($path) / 1024, 1),
                'created_at' => $meta['created_at'] ?? date('Y-m-d H:i:s', filemtime($path)),
                'expires_at' => $meta['expires_at'] ?? null,
                'layout_code' => $meta['layout_code'] ?? 'photo',
                'filter_name' => $meta['filter_name'] ?? 'plain',
                'printed' => !empty($meta['printed']),
                'print_count' => (int)($meta['print_count'] ?? 0),
                'total_price' => (int)($meta['total_price'] ?? 0),
                'consent_gallery' => !empty($meta['consent_gallery']),
            ];
        }
        studioSafeJson(['ok' => true, 'items' => $items]);
        break;

    case 'admin_purge':
        studioRequireAdminAuth($config, true);
        $res = studioPurgeExpired($config, false);
        studioSafeJson(array_merge(['ok' => true], $res));
        break;

    case 'admin_export_csv':
        studioRequireAdminAuth($config, false);
        $pdo = studioDb($config);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="photobooth-stats-' . date('Ymd-Hi') . '.csv"');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel Vietnamese
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'TenFile', 'BoCuc', 'SoAnh', 'BoLoc', 'Khung', 'SoBanIn', 'DonGiaVND', 'TongTienVND', 'DaIn', 'DongYThuVien', 'NgayTao', 'HetHan']);
        if ($pdo) {
            $rows = $pdo->query('SELECT id, filename, layout_code, shot_count, filter_name, frame_name, print_count, unit_price, total_price, printed, consent_gallery, created_at, expires_at FROM sessions ORDER BY id DESC')->fetchAll(PDO::FETCH_NUM);
            foreach ($rows as $r) {
                fputcsv($out, $r);
            }
        }
        fclose($out);
        exit();

    case 'admin_get_config':
        studioRequireAdminAuth($config, true);
        $safeCfg = $config;
        $safeCfg['login']['password'] = !empty($config['login']['password']) ? '***SET***' : '';
        $safeCfg['mail']['password'] = '';
        studioSafeJson([
            'ok' => true,
            'config' => [
                'branding' => [
                    'name' => $config['ui']['branding'] ?? 'SeoulSnap Studio',
                    'subtitle' => $config['studio']['brand_subtitle'] ?? '',
                    'logo_path' => $config['studio']['logo_path'] ?? '',
                    'accent_color' => $config['studio']['accent_color'] ?? '#E86B85',
                    'bg_color' => $config['studio']['bg_color'] ?? '#FAF7F2',
                    'card_color' => $config['studio']['card_color'] ?? '#FFFFFF',
                    'text_color' => $config['studio']['text_color'] ?? '#1E1E24',
                    'print_footer' => $config['studio']['print_footer'] ?? '',
                ],
                'devices' => [
                    'camera_device_id' => $config['studio']['camera_device_id'] ?? '',
                    'flip' => $config['preview']['flip'] ?? 'flip-horizontal',
                    'video_width' => (int)($config['preview']['videoWidth'] ?? 1280),
                    'video_height' => (int)($config['preview']['videoHeight'] ?? 720),
                    'demo_mode' => !empty($config['dev']['demo_images']),
                    'printer_name' => $config['studio']['printer_name'] ?? '',
                    'printer_dry_run' => !empty($config['studio']['printer_dry_run']),
                    'auto_print' => !empty($config['print']['auto']),
                    'paper_preset' => $config['studio']['paper_preset'] ?? '4x6',
                    'double_strip_print' => !empty($config['studio']['double_strip_print']),
                    'max_copies' => (int)($config['studio']['max_copies'] ?? 5),
                    'webserver_ip' => $config['webserver']['ip'] ?? '',
                    'lan_ip' => studioGetLanIp(),
                    'wifi_ssid' => $config['webserver']['ssid'] ?? '',
                    'wifi_password_hint' => $config['studio']['wifi_password_hint'] ?? '',
                ],
                'capture' => [
                    'countdown_seconds' => (int)($config['collage']['cntdwn_time'] ?? 3),
                    'continuous_time' => (int)($config['collage']['continuous_time'] ?? 2),
                    'allow_retake' => !empty($config['studio']['allow_retake']),
                    'kiosk_mode' => !empty($config['studio']['kiosk_mode']),
                    'auto_reset_seconds' => (int)($config['studio']['auto_reset_seconds'] ?? 60),
                    'jpeg_quality' => (int)($config['jpeg_quality']['image'] ?? 96),
                    'default_layout' => $config['studio']['default_layout'] ?? 'strip-4',
                    'enabled_layouts' => $config['studio']['enabled_layouts'] ?? array_keys(studioGetLayouts()),
                    'default_filter' => $config['filters']['defaults'] ?? 'plain',
                    'disabled_filters' => $config['filters']['disabled'] ?? [],
                ],
                'pricing' => array_merge($config['studio']['pricing'] ?? [], [
                    'free_mode' => !empty($config['studio']['free_mode']),
                    'retention_hours' => (int)($config['studio']['retention_hours'] ?? 72),
                    'privacy_notice' => $config['studio']['privacy_notice'] ?? '',
                    'public_gallery' => !empty($config['studio']['public_gallery']),
                ]),
                'security' => [
                    'login_enabled' => !empty($config['login']['enabled']),
                    'username' => $config['login']['username'] ?? 'admin',
                    'has_password' => !empty($config['login']['password']),
                    'protect_localhost_admin' => !empty($config['protect']['localhost_admin']),
                ],
            ],
            'layouts' => array_values(studioGetLayouts()),
            'all_filters' => AVAILABLE_FILTERS,
        ]);
        break;

    default:
        studioSafeJson(['ok' => false, 'error' => 'Hành động API không hợp lệ.'], 400);
}
