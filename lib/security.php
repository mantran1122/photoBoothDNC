<?php
/**
 * Security & network helpers for Photobooth VN Korean Edition.
 * Preserves MIT License of PhotoboothProject/photobooth.
 */

function studioIsLocalhost(): bool {
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    return in_array($remote, ['127.0.0.1', '::1', 'localhost'], true)
        || ($remote !== '' && $remote === ($_SERVER['SERVER_ADDR'] ?? ''));
}

function studioIsAdminAuthenticated(array $config): bool {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    if (empty($config['login']['enabled'])) {
        return true;
    }
    if (empty($config['protect']['admin'])) {
        return true;
    }
    if (empty($config['protect']['localhost_admin']) && studioIsLocalhost()) {
        return true;
    }
    return isset($_SESSION['auth']) && $_SESSION['auth'] === true;
}

function studioRequireAdminAuth(array $config, bool $json = true): void {
    if (studioIsAdminAuthenticated($config)) {
        return;
    }
    http_response_code(401);
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Unauthorized: Vui lòng đăng nhập quản trị viên.']);
        exit();
    }
    header('Location: ../login/');
    exit();
}

function studioSanitizeFilename(?string $name, array $allowedExts = ['jpg', 'jpeg', 'png']): ?string {
    if ($name === null || $name === '') {
        return null;
    }
    // Reject null bytes, directory separators, and traversal sequences outright
    if (strpos($name, "\0") !== false || strpos($name, '/') !== false || strpos($name, '\\') !== false) {
        return null;
    }
    if ($name === '.' || $name === '..' || strpos($name, '..') !== false) {
        return null;
    }
    $extPattern = implode('|', array_map('preg_quote', $allowedExts));
    if (!preg_match('/^[a-zA-Z0-9._-]+\.(' . $extPattern . ')$/i', $name)) {
        return null;
    }
    return $name;
}

function studioResolveSafePath(string $baseDir, ?string $filename, array $allowedExts = ['jpg', 'jpeg', 'png']): ?string {
    $safeName = studioSanitizeFilename($filename, $allowedExts);
    if ($safeName === null) {
        return null;
    }
    $baseReal = realpath($baseDir);
    if ($baseReal === false) {
        return null;
    }
    $candidate = $baseReal . DIRECTORY_SEPARATOR . $safeName;
    if (file_exists($candidate)) {
        $real = realpath($candidate);
        if ($real === false) {
            return null;
        }
        $prefix = rtrim($baseReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strpos($real, $prefix) !== 0) {
            return null;
        }
        return $real;
    }
    // Even if file does not exist yet, ensure canonical join stays directly in baseDir
    return $candidate;
}

function studioValidateUploadedImage(array $file, array $allowedExts = ['png'], int $maxBytes = 15728640): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Tải tệp thất bại (mã lỗi ' . (int)($file['error'] ?? -1) . ').'];
    }
    if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'error' => 'Kích thước tệp vượt giới hạn cho phép (tối đa ' . round($maxBytes / 1048576) . 'MB).'];
    }
    $origName = $file['name'] ?? '';
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'Định dạng tệp không hợp lệ. Chỉ chấp nhận: ' . strtoupper(implode(', ', $allowedExts))];
    }
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || empty($info['mime'])) {
        return ['ok' => false, 'error' => 'Tệp không phải hình ảnh hợp lệ.'];
    }
    $allowedMimes = [];
    if (in_array('png', $allowedExts, true)) $allowedMimes[] = 'image/png';
    if (in_array('jpg', $allowedExts, true) || in_array('jpeg', $allowedExts, true)) $allowedMimes[] = 'image/jpeg';
    if (in_array('webp', $allowedExts, true)) $allowedMimes[] = 'image/webp';
    if (!in_array($info['mime'], $allowedMimes, true)) {
        return ['ok' => false, 'error' => 'MIME type không khớp định dạng ảnh cho phép.'];
    }
    return ['ok' => true, 'ext' => $ext, 'mime' => $info['mime'], 'width' => $info[0], 'height' => $info[1]];
}

function studioGetLanIp(): string {
    if (defined('SERVER_OS') && SERVER_OS === 'windows') {
        $ip = gethostbyname(gethostname());
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && strpos($ip, '127.') !== 0) {
            return $ip;
        }
        // Fallback via PowerShell (safe, read-only)
        $out = [];
        @exec('powershell -NoProfile -NonInteractive -Command "(Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -notlike \"127.*\" -and $_.IPAddress -notlike \"169.254.*\" -and $_.PrefixOrigin -ne \"WellKnown\" } | Select-Object -First 1 -ExpandProperty IPAddress)"', $out);
        $candidate = trim($out[0] ?? '');
        if (filter_var($candidate, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $candidate;
        }
    } else {
        $out = trim((string)@shell_exec('hostname -I 2>/dev/null'));
        $parts = preg_split('/\s+/', $out);
        if (!empty($parts[0]) && filter_var($parts[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $parts[0];
        }
    }
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    return preg_replace('/:\d+$/', '', $host);
}

function studioGetPort(): string {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (preg_match('/:(\d+)$/', $host, $m)) {
        return $m[1];
    }
    return (string)($_SERVER['SERVER_PORT'] ?? '80');
}

function studioGetQrBaseUrl(array $config): string {
    $configuredIp = trim((string)($config['webserver']['ip'] ?? ''));
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $port = studioGetPort();
    $defaultPort = ($scheme === 'https') ? '443' : '80';

    if ($configuredIp !== '' && !in_array($configuredIp, ['localhost', '127.0.0.1', '::1'], true) && !preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/i', $configuredIp)) {
        if (preg_match('#^https?://#i', $configuredIp)) {
            return rtrim($configuredIp, '/') . '/api/download.php?image=';
        }
        $hostPart = $configuredIp;
        if (!preg_match('/:\d+$/', $hostPart) && $port !== $defaultPort) {
            $hostPart .= ':' . $port;
        }
        return $scheme . '://' . rtrim($hostPart, '/') . '/api/download.php?image=';
    }

    $lanIp = studioGetLanIp();
    $hostPart = ($port !== $defaultPort) ? ($lanIp . ':' . $port) : $lanIp;
    return $scheme . '://' . $hostPart . '/api/download.php?image=';
}

function studioSafeJson(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

function studioFormatVnd(int $amount): string {
    return number_format($amount, 0, ',', '.') . '₫';
}

function studioCanUseGalleryPublic(array $config): bool {
    return !empty($config['gallery']['enabled']) && !empty($config['studio']['public_gallery']);
}

function studioSetSecurityHeaders(): void {
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
}

function studioMaybeAutoPurge(array $config, callable $purgeFn): void {
    $retentionHours = (int)($config['studio']['retention_hours'] ?? 72);
    if ($retentionHours <= 0) {
        return;
    }
    $dataDir = $config['foldersAbs']['data'] ?? (__DIR__ . '/../data');
    if (!is_dir($dataDir)) {
        return;
    }
    $stampFile = $dataDir . DIRECTORY_SEPARATOR . '.last_purge';
    $lastRun = is_file($stampFile) ? (int)@filemtime($stampFile) : 0;
    // Run at most once per hour to avoid disk overhead on every kiosk load
    if ((time() - $lastRun) < 3600) {
        return;
    }
    @touch($stampFile);
    $purgeFn($config, false);
}

function studioCleanupSessionTmp(array $config, string $sessionId): int {
    $cleanId = preg_replace('/[^a-zA-Z0-9_-]/', '', $sessionId);
    if ($cleanId === '' || strlen($cleanId) < 4) {
        return 0;
    }
    $tmpDir = $config['foldersAbs']['tmp'] ?? '';
    if ($tmpDir === '' || !is_dir($tmpDir)) {
        return 0;
    }
    $files = glob($tmpDir . DIRECTORY_SEPARATOR . 'ses_' . $cleanId . '_*.jpg') ?: [];
    $deleted = 0;
    foreach ($files as $f) {
        if (is_file($f) && @unlink($f)) {
            $deleted++;
        }
    }
    return $deleted;
}
