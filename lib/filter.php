<?php

define('FILTER_PLAIN', 'plain');
define('FILTER_ANTIQUE', 'antique');
define('FILTER_AQUA', 'aqua');
define('FILTER_BLUE', 'blue');
define('FILTER_BLUR', 'blur');
define('FILTER_COLOR', 'color');
define('FILTER_COOL', 'cool');
define('FILTER_EDGE', 'edge');
define('FILTER_EMBOSS', 'emboss');
define('FILTER_EVERGLOW', 'everglow');
define('FILTER_GRAYSCALE', 'grayscale');
define('FILTER_GREEN', 'green');
define('FILTER_MEAN', 'mean');
define('FILTER_NEGATE', 'negate');
define('FILTER_PINK', 'pink');
define('FILTER_PIXELATE', 'pixelate');
define('FILTER_RED', 'red');
define('FILTER_RETRO', 'retro');
define('FILTER_SELECTIVE_BLUR', 'selective-blur');
define('FILTER_SEPIA_LIGHT', 'sepia-light');
define('FILTER_SEPIA_DARK', 'sepia-dark');
define('FILTER_SMOOTH', 'smooth');
define('FILTER_SUMMER', 'summer');
define('FILTER_VINTAGE', 'vintage');
define('FILTER_WASHED', 'washed');
define('FILTER_YELLOW', 'yellow');
define('FILTER_SOFT_CREAM', 'soft-cream');
define('FILTER_KOREAN_WARM', 'korean-warm');
define('FILTER_PEACH_GLOW', 'peach-glow');
define('FILTER_MONO_FILM', 'mono-film');
define('FILTER_COOL_MIST', 'cool-mist');
define('FILTER_VINTAGE_CAFE', 'vintage-cafe');

define('AVAILABLE_FILTERS', [
    FILTER_PLAIN => 'Gốc (Tự nhiên)',
    FILTER_SOFT_CREAM => 'Kem dịu',
    FILTER_KOREAN_WARM => 'Ấm Hàn Quốc',
    FILTER_PEACH_GLOW => 'Đào sáng mịn',
    FILTER_MONO_FILM => 'Đen trắng phim',
    FILTER_COOL_MIST => 'Sương lạnh',
    FILTER_VINTAGE_CAFE => 'Cà phê cổ điển',
    FILTER_ANTIQUE => 'Cổ kính',
    FILTER_AQUA => 'Xanh ngọc',
    FILTER_BLUE => 'Xanh dương',
    FILTER_BLUR => 'Làm mờ',
    FILTER_COLOR => 'Tương phản cao',
    FILTER_COOL => 'Sắc lạnh',
    FILTER_EDGE => 'Nét viền',
    FILTER_EMBOSS => 'Chạm nổi',
    FILTER_EVERGLOW => 'Rực nắng',
    FILTER_GRAYSCALE => 'Đen trắng',
    FILTER_GREEN => 'Xanh lá',
    FILTER_MEAN => 'Sắc nét mạnh',
    FILTER_NEGATE => 'Âm bản',
    FILTER_PINK => 'Hồng pastel',
    FILTER_PIXELATE => 'Pixel',
    FILTER_RED => 'Đỏ ấm',
    FILTER_RETRO => 'Retro',
    FILTER_SELECTIVE_BLUR => 'Mờ chọn lọc',
    FILTER_SEPIA_LIGHT => 'Sepia nhẹ',
    FILTER_SEPIA_DARK => 'Sepia đậm',
    FILTER_SMOOTH => 'Mịn da',
    FILTER_SUMMER => 'Mùa hè',
    FILTER_VINTAGE => 'Vintage',
    FILTER_WASHED => 'Phai màu phim',
    FILTER_YELLOW => 'Vàng nắng',
]);

function applyFilter($imgfilter, $sourceResource) {
    switch ($imgfilter) {
        case 'antique':
            imagefilter($sourceResource, IMG_FILTER_BRIGHTNESS, 0);
            imagefilter($sourceResource, IMG_FILTER_CONTRAST, -30);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 75, 50, 25);
            break;
        case 'aqua':
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 0, 70, 0, 30);
            break;
        case 'blue':
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 0, 0, 100);
            break;
        case 'blur':
            $blur = 5;
            for ($i = 0; $i < $blur; $i++) {
                // each 5th time apply '_FILTER_SMOOTH' with 'level of smoothness' set to -7
                if ($i % 5 == 0) {
                    imagefilter($sourceResource, IMG_FILTER_SMOOTH, -7);
                }
                imagefilter($sourceResource, IMG_FILTER_GAUSSIAN_BLUR);
            }
            break;
        case 'color':
            imagefilter($sourceResource, IMG_FILTER_CONTRAST, -40);
            break;
        case 'cool':
            imagefilter($sourceResource, IMG_FILTER_MEAN_REMOVAL);
            imagefilter($sourceResource, IMG_FILTER_CONTRAST, -50);
            break;
        case 'edge':
            $emboss = [[1, 1, 1], [1, -7, 1], [1, 1, 1]];
            imageconvolution($sourceResource, $emboss, 1, 0);
            break;
        case 'emboss':
            $emboss = [[-2, -1, 0], [-1, 1, 1], [0, 1, 2]];
            imageconvolution($sourceResource, $emboss, 1, 0);
            break;
        case 'everglow':
            imagefilter($sourceResource, IMG_FILTER_BRIGHTNESS, -30);
            imagefilter($sourceResource, IMG_FILTER_CONTRAST, -5);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 30, 30, 0);
            break;
        case 'grayscale':
            imagefilter($sourceResource, IMG_FILTER_GRAYSCALE);
            break;
        case 'green':
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 0, 100, 0);
            break;
        case 'mean':
            imagefilter($sourceResource, IMG_FILTER_MEAN_REMOVAL);
            break;
        case 'negate':
            imagefilter($sourceResource, IMG_FILTER_NEGATE);
            break;
        case 'pink':
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 50, -50, 50);
            break;
        case 'pixelate':
            imagefilter($sourceResource, IMG_FILTER_PIXELATE, 20);
            break;
        case 'red':
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 100, 0, 0);
            break;
        case 'retro':
            imagefilter($sourceResource, IMG_FILTER_GRAYSCALE);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 100, 25, 25, 50);
            break;
        case 'selective-blur':
            $blur = 5;
            for ($i = 0; $i <= $blur; $i++) {
                imagefilter($sourceResource, IMG_FILTER_SELECTIVE_BLUR);
            }
            break;
        case 'sepia-dark':
            imagefilter($sourceResource, IMG_FILTER_GRAYSCALE);
            imagefilter($sourceResource, IMG_FILTER_BRIGHTNESS, -30);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 90, 55, 30);
            break;
        case 'sepia-light':
            imagefilter($sourceResource, IMG_FILTER_GRAYSCALE);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 90, 60, 40);
            break;
        case 'smooth':
            imagefilter($sourceResource, IMG_FILTER_SMOOTH, 2);
            break;
        case 'summer':
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 0, 150, 0, 50);
            imagefilter($sourceResource, IMG_FILTER_NEGATE);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 25, 50, 0, 50);
            imagefilter($sourceResource, IMG_FILTER_NEGATE);
            break;
        case 'vintage':
            imagefilter($sourceResource, IMG_FILTER_BRIGHTNESS, 10);
            imagefilter($sourceResource, IMG_FILTER_GRAYSCALE);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 40, 10, -15);
            break;
        case 'washed':
            imagefilter($sourceResource, IMG_FILTER_BRIGHTNESS, 30);
            imagefilter($sourceResource, IMG_FILTER_NEGATE);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, -50, 0, 20, 50);
            imagefilter($sourceResource, IMG_FILTER_NEGATE);
            imagefilter($sourceResource, IMG_FILTER_BRIGHTNESS, 10);
            break;
        case 'yellow':
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 100, 100, -100);
            break;
        case 'soft-cream':
            imagefilter($sourceResource, IMG_FILTER_BRIGHTNESS, 10);
            imagefilter($sourceResource, IMG_FILTER_CONTRAST, -6);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 24, 18, 10, 108);
            break;
        case 'korean-warm':
            imagefilter($sourceResource, IMG_FILTER_BRIGHTNESS, 8);
            imagefilter($sourceResource, IMG_FILTER_CONTRAST, -8);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 38, 22, 0, 108);
            break;
        case 'peach-glow':
            imagefilter($sourceResource, IMG_FILTER_BRIGHTNESS, 12);
            imagefilter($sourceResource, IMG_FILTER_CONTRAST, -5);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 48, 20, 24, 106);
            break;
        case 'mono-film':
            imagefilter($sourceResource, IMG_FILTER_GRAYSCALE);
            imagefilter($sourceResource, IMG_FILTER_CONTRAST, -18);
            imagefilter($sourceResource, IMG_FILTER_BRIGHTNESS, 6);
            break;
        case 'cool-mist':
            imagefilter($sourceResource, IMG_FILTER_BRIGHTNESS, 8);
            imagefilter($sourceResource, IMG_FILTER_CONTRAST, -4);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 0, 14, 42, 108);
            break;
        case 'vintage-cafe':
            imagefilter($sourceResource, IMG_FILTER_BRIGHTNESS, 4);
            imagefilter($sourceResource, IMG_FILTER_CONTRAST, -10);
            imagefilter($sourceResource, IMG_FILTER_COLORIZE, 55, 34, 8, 102);
            break;
        default:
            break;
    }
}
