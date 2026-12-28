<?php
/**
 * Generates original minimalist Korean-style transparent PNG frames
 * matching exact slot coordinates in lib/studio_layouts.php.
 * Run once via CLI: php scripts/generate-frames.php
 */

require_once __DIR__ . '/../lib/studio_layouts.php';

$outDir = realpath(__DIR__ . '/../private') . DIRECTORY_SEPARATOR . 'frames';
if (!is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}

$fontBold = studioGetFontPath('Bold');
$fontReg = studioGetFontPath('Regular');

function drawRoundedRectAlpha($img, int $x1, int $y1, int $x2, int $y2, int $r, int $color): void {
    $w = $x2 - $x1;
    $h = $y2 - $y1;
    $r = min($r, intdiv($w, 2), intdiv($h, 2));
    imagefilledrectangle($img, $x1 + $r, $y1, $x2 - $r, $y2, $color);
    imagefilledrectangle($img, $x1, $y1 + $r, $x2, $y2 - $r, $color);
    imagefilledellipse($img, $x1 + $r, $y1 + $r, $r * 2, $r * 2, $color);
    imagefilledellipse($img, $x2 - $r, $y1 + $r, $r * 2, $r * 2, $color);
    imagefilledellipse($img, $x1 + $r, $y2 - $r, $r * 2, $r * 2, $color);
    imagefilledellipse($img, $x2 - $r, $y2 - $r, $r * 2, $r * 2, $color);
}

function drawFrameText($img, string $text, int $size, int $y, array $rgb, string $font): void {
    if (!$font || !file_exists($font)) return;
    $bbox = imagettfbbox($size, 0, $font, $text);
    $tw = abs($bbox[4] - $bbox[0]);
    $tx = intval((imagesx($img) - $tw) / 2);
    $c = imagecolorallocatealpha($img, $rgb[0], $rgb[1], $rgb[2], 0);
    imagettftext($img, $size, 0, $tx, $y, $c, $font, $text);
}

function drawCornerDots($img, int $cw, int $ch, array $rgb): void {
    $c = imagecolorallocatealpha($img, $rgb[0], $rgb[1], $rgb[2], 0);
    $pad = 22;
    imagefilledellipse($img, $pad, $pad, 7, 7, $c);
    imagefilledellipse($img, $cw - $pad, $pad, 7, 7, $c);
    imagefilledellipse($img, $pad, $ch - $pad, 7, 7, $c);
    imagefilledellipse($img, $cw - $pad, $ch - $pad, 7, 7, $c);
}

function makeFrame(string $layoutCode, string $fileName, array $bgRgb, array $borderRgb, array $textRgb, array $accentRgb, string $title, string $subtitle): void {
    global $outDir, $fontBold, $fontReg;
    $layout = studioGetLayoutByCode($layoutCode);
    if (!$layout) return;

    $cw = $layout['canvas_w'];
    $ch = $layout['canvas_h'];
    $img = imagecreatetruecolor($cw, $ch);
    imagealphablending($img, false);
    imagesavealpha($img, true);

    $bg = imagecolorallocatealpha($img, $bgRgb[0], $bgRgb[1], $bgRgb[2], 0);
    imagefill($img, 0, 0, $bg);

    // Thin minimalist inner hairline border
    $bc = imagecolorallocatealpha($img, $borderRgb[0], $borderRgb[1], $borderRgb[2], 0);
    imagerectangle($img, 14, 14, $cw - 15, $ch - 15, $bc);
    drawCornerDots($img, $cw, $ch, $accentRgb);

    // Punch transparent rounded photo windows
    $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
    $radius = ($layout['paper'] === '2x6') ? 10 : 14;
    foreach ($layout['slots'] as $slot) {
        list($dx, $dy, $dw, $dh) = $slot;
        drawRoundedRectAlpha($img, $dx, $dy, $dx + $dw, $dy + $dh, $radius, $transparent);
    }

    // Re-enable alpha blending for crisp anti-aliased text footer
    imagealphablending($img, true);
    $tSize = ($layout['paper'] === '2x6') ? 24 : 34;
    $sSize = ($layout['paper'] === '2x6') ? 15 : 21;
    $accentBarW = ($layout['paper'] === '2x6') ? 48 : 72;
    $ac = imagecolorallocatealpha($img, $accentRgb[0], $accentRgb[1], $accentRgb[2], 0);
    $barOffset = ($layout['paper'] === '2x6') ? 42 : 58;
    imagefilledrectangle($img, intval(($cw - $accentBarW) / 2), $layout['brand_y'] - $barOffset, intval(($cw + $accentBarW) / 2), $layout['brand_y'] - $barOffset + 4, $ac);

    drawFrameText($img, $title, $tSize, $layout['brand_y'], $textRgb, $fontBold);
    drawFrameText($img, $subtitle, $sSize, $layout['brand_y'] + (($layout['paper'] === '2x6') ? 34 : 42), $borderRgb, $fontReg);

    $path = $outDir . DIRECTORY_SEPARATOR . $fileName;
    imagepng($img, $path, 6);
    imagedestroy($img);
    echo "Generated: {$fileName} ({$cw}x{$ch})\n";
}

// Original minimal Korean-inspired palettes (no third-party branding)
$styles = [
    ['kem-toi-gian',   [250, 247, 242], [190, 180, 168], [38, 36, 36],   [228, 128, 148], 'SEOULSNAP STUDIO', 'Mùa khoảnh khắc · 2026'],
    ['hong-phan',      [252, 238, 241], [218, 178, 188], [92, 54, 64],   [232, 107, 133], 'BLOOM MOMENT',     'Tươi trẻ · Tối giản'],
    ['xanh-sage',      [234, 241, 236], [164, 186, 171], [44, 62, 50],   [108, 152, 122], 'SAGE DIARY',       'Nhẹ nhàng & Tự nhiên'],
    ['den-phim-noir',  [26, 26, 30],    [102, 102, 114], [244, 242, 238],[228, 184, 132], 'MONO FILM CLUB',   'Đen trắng nghệ thuật'],
    ['oai-huong',      [240, 236, 249], [182, 170, 208], [62, 52, 86],   [146, 120, 198], 'LAVENDER NOTE',    'Lưu giữ kỷ niệm'],
    ['trang-co-dien',  [255, 255, 255], [206, 206, 212], [28, 28, 34],   [28, 28, 34],    'STUDIO EDITION',   'Kỷ niệm đẹp mỗi ngày'],
];

// Generate strip-4, strip-3, strip-2, 4x6-4, 4x6-6, 4x6-3, 4x6-2 frames
foreach (['strip-4', 'strip-3', 'strip-2', '4x6-4', '4x6-6', '4x6-3', '4x6-2'] as $layoutCode) {
    $pick = ($layoutCode === 'strip-4' || $layoutCode === '4x6-4') ? $styles : array_slice($styles, 0, 3);
    foreach ($pick as $s) {
        makeFrame($layoutCode, "{$layoutCode}_{$s[0]}.png", $s[1], $s[2], $s[3], $s[4], $s[5], $s[6]);
    }
}
echo "All frames generated in {$outDir}\n";
