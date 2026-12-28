<?php
/**
 * Korean-style 2x6" strip & 4x6" print layouts (300 DPI).
 * Supports 2, 3, 4, and 6 shots cleanly with transparent PNG frame overlays.
 */

function studioGetLayouts(): array {
    return [
        'strip-2' => [
            'code' => 'strip-2',
            'name' => 'Strip 2 ảnh (2×6")',
            'short_name' => '2 ảnh · Dải dọc',
            'description' => 'Dải phim dọc tối giản 2 khung hình',
            'category' => 'strip',
            'paper' => '2x6',
            'shots' => 2,
            'canvas_w' => 600,
            'canvas_h' => 1800,
            'double_print' => true,
            'price_key' => 'price_strip_2',
            'default_price' => 30000,
            'preview_slots' => [[0.08, 0.05, 0.84, 0.37], [0.08, 0.45, 0.84, 0.37]],
            'slots' => [
                [48, 84, 504, 672],
                [48, 796, 504, 672],
            ],
            'brand_y' => 1565,
        ],
        'strip-3' => [
            'code' => 'strip-3',
            'name' => 'Strip 3 ảnh (2×6")',
            'short_name' => '3 ảnh · Dải dọc',
            'description' => 'Bố cục 3 khung dọc cân đối phong cách Hàn Quốc',
            'category' => 'strip',
            'paper' => '2x6',
            'shots' => 3,
            'canvas_w' => 600,
            'canvas_h' => 1800,
            'double_print' => true,
            'price_key' => 'price_strip_3',
            'default_price' => 35000,
            'preview_slots' => [[0.08, 0.04, 0.84, 0.25], [0.08, 0.31, 0.84, 0.25], [0.08, 0.58, 0.84, 0.25]],
            'slots' => [
                [48, 66, 504, 460],
                [48, 558, 504, 460],
                [48, 1050, 504, 460],
            ],
            'brand_y' => 1615,
        ],
        'strip-4' => [
            'code' => 'strip-4',
            'name' => 'Strip 4 ảnh (2×6")',
            'short_name' => '4 ảnh · Dải dọc',
            'description' => 'Bố cục 4 cắt cổ điển được yêu thích nhất',
            'category' => 'strip',
            'paper' => '2x6',
            'shots' => 4,
            'canvas_w' => 600,
            'canvas_h' => 1800,
            'double_print' => true,
            'price_key' => 'price_strip_4',
            'default_price' => 40000,
            'preview_slots' => [
                [0.08, 0.035, 0.84, 0.185],
                [0.08, 0.24, 0.84, 0.185],
                [0.08, 0.445, 0.84, 0.185],
                [0.08, 0.65, 0.84, 0.185],
            ],
            'slots' => [
                [48, 58, 504, 344],
                [48, 430, 504, 344],
                [48, 802, 504, 344],
                [48, 1174, 504, 344],
            ],
            'brand_y' => 1618,
        ],
        '4x6-2' => [
            'code' => '4x6-2',
            'name' => 'Ảnh 4×6" — 2 ảnh',
            'short_name' => '2 ảnh · Khổ 4×6"',
            'description' => '2 khung hình lớn sắc nét trên giấy 4×6 inch',
            'category' => '4x6',
            'paper' => '4x6',
            'shots' => 2,
            'canvas_w' => 1800,
            'canvas_h' => 1200,
            'double_print' => false,
            'price_key' => 'price_4x6_2',
            'default_price' => 50000,
            'preview_slots' => [[0.04, 0.08, 0.44, 0.72], [0.52, 0.08, 0.44, 0.72]],
            'slots' => [
                [72, 92, 792, 870],
                [936, 92, 792, 870],
            ],
            'brand_y' => 1068,
        ],
        '4x6-3' => [
            'code' => '4x6-3',
            'name' => 'Ảnh 4×6" — 3 ảnh',
            'short_name' => '3 ảnh · Khổ 4×6"',
            'description' => '1 ảnh nổi bật bên trái + 2 ảnh kỷ niệm bên phải',
            'category' => '4x6',
            'paper' => '4x6',
            'shots' => 3,
            'canvas_w' => 1800,
            'canvas_h' => 1200,
            'double_print' => false,
            'price_key' => 'price_4x6_3',
            'default_price' => 55000,
            'preview_slots' => [
                [0.04, 0.07, 0.54, 0.76],
                [0.61, 0.07, 0.35, 0.36],
                [0.61, 0.47, 0.35, 0.36],
            ],
            'slots' => [
                [72, 84, 960, 900],
                [1080, 84, 648, 426],
                [1080, 558, 648, 426],
            ],
            'brand_y' => 1085,
        ],
        '4x6-4' => [
            'code' => '4x6-4',
            'name' => 'Ảnh 4×6" — 4 ảnh (2×2)',
            'short_name' => '4 ảnh · Khổ 4×6"',
            'description' => 'Lưới 2×2 hiện đại cân đối trên giấy 4×6 inch',
            'category' => '4x6',
            'paper' => '4x6',
            'shots' => 4,
            'canvas_w' => 1200,
            'canvas_h' => 1800,
            'double_print' => false,
            'price_key' => 'price_4x6_4',
            'default_price' => 60000,
            'preview_slots' => [
                [0.05, 0.05, 0.43, 0.39],
                [0.52, 0.05, 0.43, 0.39],
                [0.05, 0.46, 0.43, 0.39],
                [0.52, 0.46, 0.43, 0.39],
            ],
            'slots' => [
                [60, 84, 516, 704],
                [624, 84, 516, 704],
                [60, 824, 516, 704],
                [624, 824, 516, 704],
            ],
            'brand_y' => 1650,
        ],
        '4x6-6' => [
            'code' => '4x6-6',
            'name' => 'Ảnh 4×6" — 6 ảnh (2×3)',
            'short_name' => '6 ảnh · Khổ 4×6"',
            'description' => 'Bộ sưu tập 6 khoảnh khắc trên khổ dọc 4×6 inch',
            'category' => '4x6',
            'paper' => '4x6',
            'shots' => 6,
            'canvas_w' => 1200,
            'canvas_h' => 1800,
            'double_print' => false,
            'price_key' => 'price_4x6_6',
            'default_price' => 70000,
            'preview_slots' => [
                [0.05, 0.04, 0.43, 0.255],
                [0.52, 0.04, 0.43, 0.255],
                [0.05, 0.315, 0.43, 0.255],
                [0.52, 0.315, 0.43, 0.255],
                [0.05, 0.59, 0.43, 0.255],
                [0.52, 0.59, 0.43, 0.255],
            ],
            'slots' => [
                [60, 68, 516, 466],
                [624, 68, 516, 466],
                [60, 566, 516, 466],
                [624, 566, 516, 466],
                [60, 1064, 516, 466],
                [624, 1064, 516, 466],
            ],
            'brand_y' => 1656,
        ],
    ];
}

function studioGetLayoutByCode(string $code): ?array {
    $layouts = studioGetLayouts();
    return $layouts[$code] ?? null;
}

function studioGetLayoutPrice(array $config, string $layoutCode): int {
    $layout = studioGetLayoutByCode($layoutCode);
    if (!$layout) {
        return 40000;
    }
    $pricing = $config['studio']['pricing'] ?? [];
    $key = $layout['price_key'];
    return isset($pricing[$key]) ? max(0, (int)$pricing[$key]) : (int)$layout['default_price'];
}

function studioGetFontPath(string $weight = 'Regular'): string {
    $base = __DIR__ . '/../resources/fonts/bevietnampro/';
    $map = [
        'Regular' => 'BeVietnamPro-Regular.ttf',
        'Medium' => 'BeVietnamPro-Medium.ttf',
        'SemiBold' => 'BeVietnamPro-SemiBold.ttf',
        'Bold' => 'BeVietnamPro-Bold.ttf',
    ];
    $candidate = $base . ($map[$weight] ?? $map['Regular']);
    if (file_exists($candidate)) {
        return realpath($candidate);
    }
    $fallback = __DIR__ . '/../resources/fonts/GreatVibes-Regular.ttf';
    return file_exists($fallback) ? realpath($fallback) : '';
}

function studioHexToRgb(string $hex, array $fallback = [255, 255, 255]): array {
    $hex = ltrim(trim($hex), '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return $fallback;
    }
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

function studioDrawRoundedImageCopy($canvas, $src, int $dx, int $dy, int $dw, int $dh, int $radius = 0): void {
    if ($radius <= 0) {
        imagecopy($canvas, $src, $dx, $dy, 0, 0, $dw, $dh);
        return;
    }
    // High-speed rounded corner mask using GD
    $r = min($radius, intdiv($dw, 2), intdiv($dh, 2));
    $mask = imagecreatetruecolor($dw, $dh);
    imagesavealpha($mask, true);
    imagealphablending($mask, false);
    $trans = imagecolorallocatealpha($mask, 0, 0, 0, 127);
    imagefill($mask, 0, 0, $trans);
    $solid = imagecolorallocatealpha($mask, 255, 255, 255, 0);
    imagefilledrectangle($mask, $r, 0, $dw - $r, $dh, $solid);
    imagefilledrectangle($mask, 0, $r, $dw, $dh - $r, $solid);
    imagefilledellipse($mask, $r, $r, $r * 2, $r * 2, $solid);
    imagefilledellipse($mask, $dw - $r, $r, $r * 2, $r * 2, $solid);
    imagefilledellipse($mask, $r, $dh - $r, $r * 2, $r * 2, $solid);
    imagefilledellipse($mask, $dw - $r, $dh - $r, $r * 2, $r * 2, $solid);

    // Copy only opaque pixels
    for ($y = 0; $y < $dh; $y++) {
        for ($x = 0; $x < $dw; $x++) {
            $m = imagecolorat($mask, $x, $y);
            $alpha = ($m >> 24) & 0x7F;
            if ($alpha < 127) {
                if ($x >= $r && $x < $dw - $r && $y >= $r && $y < $dh - $r) {
                    // Skip inner box pixels after loop
                    break;
                }
                $c = imagecolorat($src, $x, $y);
                imagesetpixel($canvas, $dx + $x, $dy + $y, $c);
            }
        }
        // Fast copy inner horizontal span & right corners
        if ($y >= $r && $y < $dh - $r) {
            imagecopy($canvas, $src, $dx, $dy + $y, 0, $y, $dw, 1);
        } else {
            imagecopy($canvas, $src, $dx + $r, $dy + $y, $r, $y, $dw - ($r * 2), 1);
            for ($x = $dw - $r; $x < $dw; $x++) {
                $m = imagecolorat($mask, $x, $y);
                if ((($m >> 24) & 0x7F) < 127) {
                    imagesetpixel($canvas, $dx + $x, $dy + $y, imagecolorat($src, $x, $y));
                }
            }
        }
    }
    imagedestroy($mask);
}

function studioApplyPngOverlay($canvas, string $framePath): void {
    if (!file_exists($framePath)) {
        return;
    }
    $frame = @imagecreatefrompng($framePath);
    if (!$frame) {
        return;
    }
    $cw = imagesx($canvas);
    $ch = imagesy($canvas);
    $fw = imagesx($frame);
    $fh = imagesy($frame);

    imagealphablending($canvas, true);
    imagesavealpha($frame, true);
    imagecopyresampled($canvas, $frame, 0, 0, 0, 0, $cw, $ch, $fw, $fh);
    imagedestroy($frame);
}

function studioDrawCenteredText($canvas, string $text, int $fontSize, int $centerY, array $rgb, string $fontWeight = 'SemiBold'): void {
    $font = studioGetFontPath($fontWeight);
    if (!$font || $text === '') {
        return;
    }
    $bbox = imagettfbbox($fontSize, 0, $font, $text);
    if (!$bbox) {
        return;
    }
    $tw = abs($bbox[4] - $bbox[0]);
    $tx = intval((imagesx($canvas) - $tw) / 2);
    $color = imagecolorallocate($canvas, $rgb[0], $rgb[1], $rgb[2]);
    imagettftext($canvas, $fontSize, 0, $tx, $centerY, $color, $font, $text);
}

/**
 * Compose a Korean-style 2x6" strip or 4x6" print using high-quality GD resampling.
 */
function studioCreateComposition(
    array $srcImagePaths,
    string $destImagePath,
    string $layoutCode,
    string $filter = 'plain',
    string $framePath = '',
    array $config = []
): bool {
    $layout = studioGetLayoutByCode($layoutCode);
    if (!$layout) {
        return false;
    }
    if (count($srcImagePaths) !== $layout['shots']) {
        return false;
    }

    $cw = $layout['canvas_w'];
    $ch = $layout['canvas_h'];
    $canvas = imagecreatetruecolor($cw, $ch);

    $bgHex = $config['collage']['background_color'] ?? '#FFFFFF';
    $bgRgb = studioHexToRgb($bgHex, [255, 255, 255]);
    $bgColor = imagecolorallocate($canvas, $bgRgb[0], $bgRgb[1], $bgRgb[2]);
    imagefill($canvas, 0, 0, $bgColor);

    $flipMode = $config['picture']['flip'] ?? 'off';
    $cornerRadius = ($layout['paper'] === '2x6') ? 10 : 14;

    foreach ($layout['slots'] as $idx => $slot) {
        list($dx, $dy, $dw, $dh) = $slot;
        $srcPath = $srcImagePaths[$idx];
        if (!file_exists($srcPath)) {
            imagedestroy($canvas);
            return false;
        }
        $src = @imagecreatefromjpeg($srcPath);
        if (!$src) {
            imagedestroy($canvas);
            return false;
        }
        if ($flipMode === 'horizontal') {
            imageflip($src, IMG_FLIP_HORIZONTAL);
        } elseif ($flipMode === 'vertical') {
            imageflip($src, IMG_FLIP_VERTICAL);
        } elseif ($flipMode === 'both') {
            imageflip($src, IMG_FLIP_BOTH);
        }
        if (!empty($filter) && $filter !== 'plain') {
            applyFilter($filter, $src);
        }

        $cropped = resizeCropImage($dw, $dh, $src);
        imagedestroy($src);
        studioDrawRoundedImageCopy($canvas, $cropped, $dx, $dy, $dw, $dh, $cornerRadius);
        imagedestroy($cropped);
    }

    // Apply transparent PNG frame overlay on top (if selected)
    $hasCustomFrame = ($framePath !== '' && file_exists($framePath));
    if ($hasCustomFrame) {
        studioApplyPngOverlay($canvas, $framePath);
    } else {
        // Minimal Korean editorial footer branding + date stamp when no custom frame covers footer
        $brandName = trim((string)($config['ui']['branding'] ?? 'SEOULSNAP STUDIO'));
        $footerSub = trim((string)($config['studio']['print_footer'] ?? date('Y . m . d')));
        if ($footerSub === '') {
            $footerSub = date('Y . m . d');
        }
        $luminance = (0.299 * $bgRgb[0] + 0.587 * $bgRgb[1] + 0.114 * $bgRgb[2]);
        $textRgb = ($luminance > 140) ? [34, 34, 42] : [245, 245, 248];
        $subRgb = ($luminance > 140) ? [125, 125, 138] : [195, 195, 206];
        $titleSize = ($layout['paper'] === '2x6') ? 26 : 36;
        $subSize = ($layout['paper'] === '2x6') ? 16 : 22;
        studioDrawCenteredText($canvas, mb_strtoupper($brandName, 'UTF-8'), $titleSize, $layout['brand_y'], $textRgb, 'Bold');
        studioDrawCenteredText($canvas, $footerSub . '  ·  ' . date('d/m/Y'), $subSize, $layout['brand_y'] + (($layout['paper'] === '2x6') ? 38 : 44), $subRgb, 'Regular');
    }

    $quality = (int)($config['jpeg_quality']['image'] ?? 96);
    if ($quality < 60 || $quality > 100) {
        $quality = 96;
    }
    $ok = imagejpeg($canvas, $destImagePath, $quality);
    imagedestroy($canvas);
    return $ok;
}

/**
 * Create a 4x6" double-strip printable sheet (two 2x6" strips side-by-side with dashed cut line)
 * so standard 4x6" dye-sub printers can print & cut into 2 customer strips.
 */
function studioCreateDoubleStripPrintSheet(string $stripPath, string $destPath, string $bgHex = '#FFFFFF'): bool {
    if (!file_exists($stripPath)) {
        return false;
    }
    $strip = @imagecreatefromjpeg($stripPath);
    if (!$strip) {
        return false;
    }
    $sheet = imagecreatetruecolor(1200, 1800);
    $bgRgb = studioHexToRgb($bgHex, [255, 255, 255]);
    $bg = imagecolorallocate($sheet, $bgRgb[0], $bgRgb[1], $bgRgb[2]);
    imagefill($sheet, 0, 0, $bg);

    imagecopyresampled($sheet, $strip, 0, 0, 0, 0, 600, 1800, imagesx($strip), imagesy($strip));
    imagecopyresampled($sheet, $strip, 600, 0, 0, 0, 600, 1800, imagesx($strip), imagesy($strip));
    imagedestroy($strip);

    $dashColor = imagecolorallocate($sheet, 190, 190, 195);
    $style = [$dashColor, $dashColor, $dashColor, $dashColor, IMG_COLOR_TRANSPARENT, IMG_COLOR_TRANSPARENT, IMG_COLOR_TRANSPARENT, IMG_COLOR_TRANSPARENT];
    imagesetstyle($sheet, $style);
    imageline($sheet, 600, 24, 600, 1776, IMG_COLOR_STYLED);

    $ok = imagejpeg($sheet, $destPath, 98);
    imagedestroy($sheet);
    return $ok;
}
