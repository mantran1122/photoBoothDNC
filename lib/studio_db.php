<?php
/**
 * SQLite-backed store for sessions, revenue analytics, frame metadata,
 * printer/camera logs, and automatic retention cleanup.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/studio_layouts.php';

function studioDbPath(array $config): string {
    $dir = $config['foldersAbs']['data'] ?? (__DIR__ . '/../data');
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir . DIRECTORY_SEPARATOR . 'studio.sqlite';
}

function studioDb(array $config): ?PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    if (!extension_loaded('pdo_sqlite')) {
        return null;
    }
    $path = studioDbPath($config);
    try {
        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA busy_timeout = 3000;');
        studioDbMigrate($pdo);
        return $pdo;
    } catch (Throwable $e) {
        error_log('Studio DB error: ' . $e->getMessage());
        return null;
    }
}

function studioDbMigrate(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            filename TEXT UNIQUE NOT NULL,
            layout_code TEXT NOT NULL DEFAULT 'strip-4',
            layout_type TEXT NOT NULL DEFAULT 'strip',
            shot_count INTEGER NOT NULL DEFAULT 4,
            filter_name TEXT NOT NULL DEFAULT 'plain',
            frame_name TEXT NOT NULL DEFAULT '',
            copies INTEGER NOT NULL DEFAULT 1,
            unit_price INTEGER NOT NULL DEFAULT 0,
            total_price INTEGER NOT NULL DEFAULT 0,
            printed INTEGER NOT NULL DEFAULT 0,
            print_count INTEGER NOT NULL DEFAULT 0,
            consent_gallery INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            expires_at TEXT,
            deleted_at TEXT
        );
        CREATE TABLE IF NOT EXISTS frames (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            filename TEXT UNIQUE NOT NULL,
            label TEXT NOT NULL,
            layout_group TEXT NOT NULL DEFAULT 'all',
            enabled INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS app_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            level TEXT NOT NULL DEFAULT 'info',
            category TEXT NOT NULL DEFAULT 'system',
            message TEXT NOT NULL,
            context TEXT,
            created_at TEXT NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_sessions_created ON sessions(created_at);
        CREATE INDEX IF NOT EXISTS idx_sessions_expires ON sessions(expires_at);
    ");
}

function studioLogEvent(array $config, string $category, string $message, string $level = 'info', array $context = []): void {
    $pdo = studioDb($config);
    if (!$pdo) {
        return;
    }
    try {
        $stmt = $pdo->prepare('INSERT INTO app_events (level, category, message, context, created_at) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            $level,
            $category,
            $message,
            empty($context) ? null : json_encode($context, JSON_UNESCAPED_UNICODE),
            date('Y-m-d H:i:s'),
        ]);
    } catch (Throwable $e) {
        // Non-fatal
    }
}

function studioRecordSession(array $config, array $data): void {
    $pdo = studioDb($config);
    if (!$pdo || empty($data['filename'])) {
        return;
    }
    $layoutCode = (string)($data['layout_code'] ?? 'photo');
    $layoutInfo = studioGetLayoutByCode($layoutCode);
    $layoutType = $layoutInfo ? $layoutInfo['category'] : ($data['layout_type'] ?? 'single');
    $shotCount = $layoutInfo ? $layoutInfo['shots'] : (int)($data['shot_count'] ?? 1);
    $copies = max(1, (int)($data['copies'] ?? 1));
    $freeMode = !empty($config['studio']['free_mode']);
    $unitPrice = $freeMode ? 0 : (isset($data['unit_price']) ? (int)$data['unit_price'] : studioGetLayoutPrice($config, $layoutCode));
    $extraPrintPrice = $freeMode ? 0 : max(0, (int)($config['studio']['pricing']['extra_print'] ?? 0));
    $totalPrice = $freeMode ? 0 : ($unitPrice + max(0, $copies - 1) * $extraPrintPrice);

    $retentionHours = (int)($config['studio']['retention_hours'] ?? 72);
    $expiresAt = $retentionHours > 0 ? date('Y-m-d H:i:s', time() + $retentionHours * 3600) : null;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO sessions (filename, layout_code, layout_type, shot_count, filter_name, frame_name, copies, unit_price, total_price, consent_gallery, created_at, expires_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON CONFLICT(filename) DO UPDATE SET
                filter_name = excluded.filter_name,
                frame_name = excluded.frame_name,
                copies = excluded.copies,
                total_price = excluded.total_price,
                consent_gallery = excluded.consent_gallery
        ");
        $stmt->execute([
            basename((string)$data['filename']),
            $layoutCode,
            $layoutType,
            $shotCount,
            (string)($data['filter_name'] ?? 'plain'),
            (string)($data['frame_name'] ?? ''),
            $copies,
            $unitPrice,
            $totalPrice,
            !empty($data['consent_gallery']) ? 1 : 0,
            date('Y-m-d H:i:s'),
            $expiresAt,
        ]);
    } catch (Throwable $e) {
        error_log('studioRecordSession error: ' . $e->getMessage());
    }
}

function studioMarkPrinted(array $config, string $filename, int $copies = 1): void {
    $pdo = studioDb($config);
    if (!$pdo) {
        return;
    }
    try {
        $stmt = $pdo->prepare('UPDATE sessions SET printed = 1, print_count = print_count + ? WHERE filename = ?');
        $stmt->execute([max(1, $copies), basename($filename)]);
    } catch (Throwable $e) {
        // Non-fatal
    }
}

function studioMarkDeleted(array $config, string $filename): void {
    $pdo = studioDb($config);
    if (!$pdo) {
        return;
    }
    try {
        $stmt = $pdo->prepare('UPDATE sessions SET deleted_at = ? WHERE filename = ?');
        $stmt->execute([date('Y-m-d H:i:s'), basename($filename)]);
    } catch (Throwable $e) {
        // Non-fatal
    }
}

function studioUpdateConsent(array $config, string $filename, bool $consent): void {
    $pdo = studioDb($config);
    if (!$pdo) {
        return;
    }
    try {
        $stmt = $pdo->prepare('UPDATE sessions SET consent_gallery = ? WHERE filename = ?');
        $stmt->execute([$consent ? 1 : 0, basename($filename)]);
    } catch (Throwable $e) {
        // Non-fatal
    }
}

function studioGetFramesDir(array $config): string {
    $base = $config['foldersAbs']['private'] ?? (__DIR__ . '/../private');
    $dir = $base . DIRECTORY_SEPARATOR . 'frames';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function studioInferLayoutGroupFromName(string $filename): string {
    $lower = strtolower($filename);
    foreach (['strip-2', 'strip-3', 'strip-4', '4x6-2', '4x6-3', '4x6-4', '4x6-6'] as $code) {
        if (strpos($lower, $code) !== false) {
            return $code;
        }
    }
    if (strpos($lower, 'strip') !== false || strpos($lower, '2x6') !== false) {
        return 'strip-4';
    }
    return 'all';
}

function studioSyncFramesFromDisk(array $config): void {
    $pdo = studioDb($config);
    if (!$pdo) {
        return;
    }
    $dir = studioGetFramesDir($config);
    $files = glob($dir . DIRECTORY_SEPARATOR . '*.png') ?: [];
    $diskNames = [];
    foreach ($files as $path) {
        $name = basename($path);
        $diskNames[] = $name;
        $label = ucwords(str_replace(['-', '_', '.png'], [' ', ' ', ''], pathinfo($name, PATHINFO_FILENAME)));
        $group = studioInferLayoutGroupFromName($name);
        $stmt = $pdo->prepare('INSERT OR IGNORE INTO frames (filename, label, layout_group, enabled, sort_order, created_at) VALUES (?, ?, ?, 1, 10, ?)');
        $stmt->execute([$name, $label, $group, date('Y-m-d H:i:s')]);
    }
    // Remove DB rows for files deleted from disk (including when folder is emptied)
    $existing = $pdo->query('SELECT filename FROM frames')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($existing as $ex) {
        if (!in_array($ex, $diskNames, true)) {
            $del = $pdo->prepare('DELETE FROM frames WHERE filename = ?');
            $del->execute([$ex]);
        }
    }
}

function studioListFrames(array $config, ?string $layoutGroup = null, bool $onlyEnabled = false): array {
    studioSyncFramesFromDisk($config);
    $pdo = studioDb($config);
    if (!$pdo) {
        return [];
    }
    $sql = 'SELECT * FROM frames WHERE 1=1';
    $params = [];
    if ($onlyEnabled) {
        $sql .= ' AND enabled = 1';
    }
    if ($layoutGroup !== null && $layoutGroup !== '') {
        $sql .= ' AND (layout_group = ? OR layout_group = "all")';
        $params[] = $layoutGroup;
    }
    $sql .= ' ORDER BY sort_order ASC, id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['url'] = 'private/frames/' . rawurlencode($r['filename']);
        $r['enabled'] = (bool)$r['enabled'];
    }
    return $rows;
}

function studioPurgeExpired(array $config, bool $force = false): array {
    $retentionHours = (int)($config['studio']['retention_hours'] ?? 72);
    if ($retentionHours <= 0 && !$force) {
        return ['deleted' => 0, 'retention_hours' => $retentionHours];
    }
    $cutoff = time() - max(1, $retentionHours) * 3600;
    $deletedFiles = 0;

    $dirs = [
        $config['foldersAbs']['images'] ?? '',
        $config['foldersAbs']['thumbs'] ?? '',
        $config['foldersAbs']['print'] ?? '',
        $config['foldersAbs']['qrcodes'] ?? '',
        $config['foldersAbs']['keying'] ?? '',
        $config['foldersAbs']['tmp'] ?? '',
    ];

    $pdo = studioDb($config);
    $expiredDbNames = [];
    if ($pdo && $retentionHours > 0) {
        $stmt = $pdo->prepare("SELECT filename FROM sessions WHERE deleted_at IS NULL AND expires_at IS NOT NULL AND expires_at <= ?");
        $stmt->execute([date('Y-m-d H:i:s')]);
        $expiredDbNames = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    foreach ($expiredDbNames as $fn) {
        foreach ($dirs as $d) {
            if ($d && is_dir($d)) {
                $p = $d . DIRECTORY_SEPARATOR . basename($fn);
                if (is_file($p) && @unlink($p)) {
                    $deletedFiles++;
                }
            }
        }
        studioMarkDeleted($config, $fn);
    }

    // Also sweep orphaned image files older than retention cutoff
    if ($retentionHours > 0) {
        foreach ($dirs as $d) {
            if (!$d || !is_dir($d)) {
                continue;
            }
            $files = glob($d . DIRECTORY_SEPARATOR . '*.{jpg,jpeg,png}', GLOB_BRACE) ?: [];
            foreach ($files as $file) {
                if (is_file($file) && filemtime($file) < $cutoff) {
                    if (@unlink($file)) {
                        $deletedFiles++;
                        studioMarkDeleted($config, basename($file));
                    }
                }
            }
        }
    }

    if ($deletedFiles > 0) {
        studioLogEvent($config, 'retention', "Đã tự động xóa {$deletedFiles} tệp ảnh quá hạn (>{$retentionHours} giờ).");
    }

    return [
        'deleted' => $deletedFiles,
        'expired_sessions' => count($expiredDbNames),
        'retention_hours' => $retentionHours,
    ];
}

function studioGetStats(array $config): array {
    $pdo = studioDb($config);
    $imagesDir = $config['foldersAbs']['images'] ?? (__DIR__ . '/../data/images');
    $dataDir = $config['foldersAbs']['data'] ?? (__DIR__ . '/../data');

    $diskBytes = 0;
    if (is_dir($dataDir)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dataDir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) {
                $diskBytes += $f->getSize();
            }
        }
    }

    $diskPhotos = count(glob($imagesDir . DIRECTORY_SEPARATOR . '*.{jpg,jpeg,JPG,JPEG}', GLOB_BRACE) ?: []);

    if (!$pdo) {
        return [
            'total_sessions' => $diskPhotos,
            'today_sessions' => 0,
            'week_sessions' => 0,
            'month_sessions' => 0,
            'total_prints' => 0,
            'total_revenue' => 0,
            'today_revenue' => 0,
            'active_photos' => $diskPhotos,
            'disk_mb' => round($diskBytes / 1048576, 2),
            'by_layout' => [],
            'daily_last_7' => [],
            'recent_events' => [],
        ];
    }

    $today = date('Y-m-d');
    $weekAgo = date('Y-m-d 00:00:00', strtotime('-6 days'));
    $monthStart = date('Y-m-01 00:00:00');

    $totalsStmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_sessions,
            SUM(CASE WHEN substr(created_at,1,10) = :today THEN 1 ELSE 0 END) as today_sessions,
            SUM(CASE WHEN created_at >= :week_ago THEN 1 ELSE 0 END) as week_sessions,
            SUM(CASE WHEN created_at >= :month_start THEN 1 ELSE 0 END) as month_sessions,
            COALESCE(SUM(print_count), 0) as total_prints,
            COALESCE(SUM(total_price), 0) as total_revenue,
            COALESCE(SUM(CASE WHEN substr(created_at,1,10) = :today_rev THEN total_price ELSE 0 END), 0) as today_revenue
        FROM sessions
    ");
    $totalsStmt->execute([
        ':today' => $today,
        ':today_rev' => $today,
        ':week_ago' => $weekAgo,
        ':month_start' => $monthStart,
    ]);
    $totals = $totalsStmt->fetch();

    $byLayout = $pdo->query("
        SELECT layout_code, COUNT(*) as cnt, COALESCE(SUM(total_price), 0) as revenue
        FROM sessions
        GROUP BY layout_code
        ORDER BY cnt DESC
    ")->fetchAll();

    $dailyStmt = $pdo->prepare("
        SELECT substr(created_at,1,10) as day, COUNT(*) as cnt, COALESCE(SUM(total_price),0) as revenue
        FROM sessions
        WHERE created_at >= :week_ago
        GROUP BY substr(created_at,1,10)
        ORDER BY day ASC
    ");
    $dailyStmt->execute([':week_ago' => $weekAgo]);
    $dailyRows = $dailyStmt->fetchAll();

    $dailyMap = [];
    foreach ($dailyRows as $r) {
        $dailyMap[$r['day']] = $r;
    }
    $daily7 = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} days"));
        $daily7[] = [
            'day' => $d,
            'label' => date('d/m', strtotime($d)),
            'cnt' => (int)($dailyMap[$d]['cnt'] ?? 0),
            'revenue' => (int)($dailyMap[$d]['revenue'] ?? 0),
        ];
    }

    $events = $pdo->query('SELECT * FROM app_events ORDER BY id DESC LIMIT 20')->fetchAll();

    return [
        'total_sessions' => (int)($totals['total_sessions'] ?? 0),
        'today_sessions' => (int)($totals['today_sessions'] ?? 0),
        'week_sessions' => (int)($totals['week_sessions'] ?? 0),
        'month_sessions' => (int)($totals['month_sessions'] ?? 0),
        'total_prints' => (int)($totals['total_prints'] ?? 0),
        'total_revenue' => (int)($totals['total_revenue'] ?? 0),
        'today_revenue' => (int)($totals['today_revenue'] ?? 0),
        'active_photos' => $diskPhotos,
        'disk_mb' => round($diskBytes / 1048576, 2),
        'by_layout' => $byLayout,
        'daily_last_7' => $daily7,
        'recent_events' => $events,
    ];
}
