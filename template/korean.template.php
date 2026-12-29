<?php
/**
 * Modern Korean-style Minimalist Kiosk UI (Vietnamese)
 * Extends PhotoboothProject/photobooth (MIT License preserved).
 */
if (function_exists('studioSetSecurityHeaders')) {
    studioSetSecurityHeaders();
}
$brandName = htmlspecialchars($config['ui']['branding'] ?? 'SeoulSnap Studio', ENT_QUOTES, 'UTF-8');
$brandSub = htmlspecialchars($config['studio']['brand_subtitle'] ?? 'Tự động chụp · In lấy liền', ENT_QUOTES, 'UTF-8');
$accent = htmlspecialchars($config['studio']['accent_color'] ?? '#E86B85', ENT_QUOTES, 'UTF-8');
$bgColor = htmlspecialchars($config['studio']['bg_color'] ?? '#FAF7F2', ENT_QUOTES, 'UTF-8');
$cardColor = htmlspecialchars($config['studio']['card_color'] ?? '#FFFFFF', ENT_QUOTES, 'UTF-8');
$textColor = htmlspecialchars($config['studio']['text_color'] ?? '#1E1E24', ENT_QUOTES, 'UTF-8');
$logoPath = trim((string)($config['studio']['logo_path'] ?? ''));
$hasLogo = ($logoPath !== '' && is_file(__DIR__ . '/../' . $logoPath));
$ver = urlencode(($config['photobooth']['version'] ?? '4.5.1') . '-vn2');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <meta name="theme-color" content="<?= $accent ?>" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <title><?= $brandName ?> — Photobooth</title>
    <link rel="icon" type="image/png" sizes="32x32" href="resources/img/favicon-32x32.png" />
    <link rel="stylesheet" href="node_modules/font-awesome/css/font-awesome.css" />
    <link rel="stylesheet" href="resources/css/korean_studio.css?v=<?= $ver ?>" />
    <style>
        :root {
            --accent: <?= $accent ?>;
            --bg: <?= $bgColor ?>;
            --card: <?= $cardColor ?>;
            --text: <?= $textColor ?>;
        }
    </style>
</head>
<body class="kiosk-body" data-has-logo="<?= $hasLogo ? '1' : '0' ?>">

    <!-- Floating Minimal Top Header -->
    <header class="k-topbar">
        <div class="k-brand-mini" id="btnBrandHome" role="button" tabindex="0" aria-label="Về màn hình chính">
            <?php if ($hasLogo): ?>
                <img src="<?= htmlspecialchars($logoPath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= $brandName ?>" class="k-logo-sm" />
            <?php else: ?>
                <span class="k-logo-dot"></span>
            <?php endif; ?>
            <span class="k-brand-mini-name" id="topBrandName"><?= $brandName ?></span>
        </div>

        <div class="k-topbar-actions">
            <span class="k-status-pill" id="offlineBadge" hidden>
                <i class="fa fa-wifi"></i> Chế độ ngoại tuyến
            </span>
            <span class="k-status-pill k-status-pill--cam" id="camStatusBadge" hidden>
                <i class="fa fa-camera"></i> <span id="camStatusText">Sẵn sàng</span>
            </span>
            <span class="k-status-pill k-status-pill--demo" id="demoBadge" hidden>
                <i class="fa fa-flask"></i> Chế độ Demo
            </span>
            <button type="button" class="k-icon-btn" id="btnSoundToggle" title="Bật/tắt âm thanh đếm ngược" aria-label="Âm thanh">
                <i class="fa fa-volume-up" id="soundIcon"></i>
            </button>
            <button type="button" class="k-icon-btn" id="btnFullscreen" title="Toàn màn hình Kiosk" aria-label="Toàn màn hình">
                <i class="fa fa-expand"></i>
            </button>
            <button type="button" class="k-icon-btn" id="btnAdminEntry" title="Quản trị (chạm 2 lần hoặc nhấn)" aria-label="Quản trị">
                <i class="fa fa-cog"></i>
            </button>
        </div>
    </header>

    <!-- Main Stage Container -->
    <main class="k-stages">

        <!-- STAGE 1: WELCOME / START SCREEN -->
        <section class="k-stage k-stage--active" id="stageWelcome">
            <div class="k-hero">
                <div class="k-hero-decor k-hero-decor--1"></div>
                <div class="k-hero-decor k-hero-decor--2"></div>

                <div class="k-hero-card">
                    <div class="k-hero-left">
                        <?php if ($hasLogo): ?>
                            <img src="<?= htmlspecialchars($logoPath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= $brandName ?>" class="k-hero-logo" />
                        <?php else: ?>
                            <div class="k-hero-badge">STUDIO BOOTH</div>
                        <?php endif; ?>
                        <h1 class="k-hero-title" id="heroBrandName"><?= $brandName ?></h1>
                        <p class="k-hero-sub" id="heroBrandSub"><?= $brandSub ?></p>

                        <div class="k-hero-chips">
                            <span class="k-chip"><i class="fa fa-th-large"></i> Strip 2×6" &amp; 4×6"</span>
                            <span class="k-chip"><i class="fa fa-magic"></i> Bộ lọc Hàn Quốc</span>
                            <span class="k-chip"><i class="fa fa-qrcode"></i> Tải ảnh bằng QR</span>
                        </div>

                        <div class="k-hero-cta-row">
                            <button type="button" class="k-btn k-btn--primary k-btn--xl" id="btnStartSession">
                                <span>BẮT ĐẦU CHỤP</span>
                                <i class="fa fa-arrow-right"></i>
                            </button>
                            <div class="k-price-hint" id="heroPriceHint">Miễn phí · Chụp &amp; in lấy liền</div>
                        </div>

                        <p class="k-privacy-line" id="heroPrivacyLine">
                            <i class="fa fa-shield"></i> Ảnh chỉ lưu cục bộ và tự động xóa định kỳ để bảo vệ quyền riêng tư.
                        </p>
                    </div>

                    <div class="k-hero-right" aria-hidden="true">
                        <div class="k-mock-strip k-mock-strip--back">
                            <div class="k-mock-frame"></div>
                            <div class="k-mock-frame"></div>
                            <div class="k-mock-frame"></div>
                            <div class="k-mock-frame"></div>
                            <div class="k-mock-footer">MOMENT</div>
                        </div>
                        <div class="k-mock-strip k-mock-strip--front">
                            <div class="k-mock-frame k-mock-frame--tone1"></div>
                            <div class="k-mock-frame k-mock-frame--tone2"></div>
                            <div class="k-mock-frame k-mock-frame--tone3"></div>
                            <div class="k-mock-frame k-mock-frame--tone4"></div>
                            <div class="k-mock-footer" id="mockBrandFooter"><?= $brandName ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- STAGE 2: LAYOUT, FRAME & FILTER PICKER -->
        <section class="k-stage" id="stageSetup">
            <div class="k-setup-wrap">
                <div class="k-stage-header">
                    <button type="button" class="k-btn k-btn--ghost" id="btnBackToWelcome">
                        <i class="fa fa-chevron-left"></i> Quay lại
                    </button>
                    <div>
                        <h2 class="k-stage-title">Chọn bố cục &amp; khung ảnh</h2>
                        <p class="k-stage-desc">Chạm vào mẫu yêu thích để bắt đầu phiên chụp của bạn</p>
                    </div>
                    <div class="k-total-pill">
                        <span>Chi phí</span>
                        <strong id="setupTotalPrice">Miễn phí</strong>
                    </div>
                </div>

                <div class="k-setup-grid">
                    <!-- Left: Layouts -->
                    <div class="k-panel">
                        <div class="k-panel-head">
                            <h3><span class="k-step-num">1</span> Chọn bố cục</h3>
                            <div class="k-seg-tabs" id="layoutFilterTabs">
                                <button type="button" class="k-seg-tab active" data-cat="all">Tất cả</button>
                                <button type="button" class="k-seg-tab" data-cat="strip">Strip 2×6"</button>
                                <button type="button" class="k-seg-tab" data-cat="4x6">Khổ 4×6"</button>
                            </div>
                        </div>
                        <div class="k-layout-grid" id="layoutGrid"></div>
                    </div>

                    <!-- Right: Live Frame Preview + Swatches + Filter + Copies -->
                    <div class="k-panel k-panel--side">
                        <div class="k-panel-head">
                            <h3><span class="k-step-num">2</span> Khung ảnh PNG</h3>
                        </div>
                        <div class="k-frame-strip" id="frameStrip"></div>

                        <div class="k-panel-head k-mt-16">
                            <h3><span class="k-step-num">3</span> Bộ lọc màu</h3>
                        </div>
                        <div class="k-filter-chips" id="setupFilterChips"></div>

                        <div class="k-copies-row">
                            <div>
                                <div class="k-copies-label">Số bản in</div>
                                <div class="k-copies-sub" id="copiesPriceHint">Chọn số bản muốn in</div>
                            </div>
                            <div class="k-stepper">
                                <button type="button" class="k-step-btn" id="btnCopiesMinus" aria-label="Giảm số bản">−</button>
                                <span class="k-step-val" id="copiesValue">1</span>
                                <button type="button" class="k-step-btn" id="btnCopiesPlus" aria-label="Tăng số bản">+</button>
                            </div>
                        </div>

                        <button type="button" class="k-btn k-btn--primary k-btn--lg k-w-full" id="btnGoCapture">
                            <i class="fa fa-camera"></i>
                            <span>CHỤP NGAY (<span id="btnCaptureShotCount">4</span> ẢNH)</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- STAGE 3: LIVE CAMERA CAPTURE -->
        <section class="k-stage" id="stageCapture">
            <div class="k-capture-wrap">
                <div class="k-capture-top">
                    <button type="button" class="k-btn k-btn--ghost" id="btnCancelCapture">
                        <i class="fa fa-times"></i> Hủy phiên
                    </button>
                    <div class="k-shot-progress" id="shotProgressPill">Ảnh 1 / 4</div>
                    <div class="k-shot-dots" id="shotDots"></div>
                </div>

                <div class="k-camera-stage">
                    <video id="kVideo" class="k-video" autoplay playsinline muted></video>
                    <canvas id="kCanvas" hidden></canvas>
                    <div class="k-demo-preview" id="kDemoPreview" hidden>
                        <img id="kDemoImg" alt="Xem trước demo" />
                        <span class="k-demo-tag">CHẾ ĐỘ DEMO · KHÔNG DÙNG CAMERA</span>
                    </div>

                    <!-- Countdown Overlay -->
                    <div class="k-countdown-overlay" id="kCountdownOverlay" hidden>
                        <div class="k-countdown-ring">
                            <span id="kCountdownNum">3</span>
                        </div>
                        <div class="k-countdown-hint" id="kCountdownHint">Giữ nguyên nụ cười nhé!</div>
                    </div>

                    <!-- Captured Flash Preview -->
                    <div class="k-shot-flash-preview" id="kShotPreview" hidden>
                        <img id="kShotPreviewImg" alt="Ảnh vừa chụp" />
                        <div class="k-shot-preview-actions">
                            <button type="button" class="k-btn k-btn--secondary" id="btnRetakeSingle">
                                <i class="fa fa-refresh"></i> Chụp lại tấm này
                            </button>
                            <button type="button" class="k-btn k-btn--primary" id="btnAcceptShot">
                                <span id="btnAcceptShotText">Tiếp tục</span> <i class="fa fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Camera Error Recovery Banner -->
                    <div class="k-cam-error" id="kCamError" hidden>
                        <div class="k-cam-error-card">
                            <i class="fa fa-exclamation-triangle k-cam-error-icon"></i>
                            <h3>Không kết nối được camera</h3>
                            <p id="kCamErrorMsg">Vui lòng kiểm tra cáp USB / HDMI (ví dụ: Cam Link 4K) và cấp quyền truy cập camera cho trình duyệt.</p>
                            <div class="k-cam-error-btns">
                                <button type="button" class="k-btn k-btn--primary" id="btnRetryCamera">
                                    <i class="fa fa-refresh"></i> Thử kết nối lại
                                </button>
                                <button type="button" class="k-btn k-btn--secondary" id="btnSwitchDemo">
                                    <i class="fa fa-flask"></i> Chạy thử chế độ Demo
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Shutter White Flash -->
                    <div class="k-flash" id="kFlash"></div>
                </div>

                <!-- Bottom Captured Strip & Trigger -->
                <div class="k-capture-bottom">
                    <div class="k-thumb-rail" id="kThumbRail"></div>
                    <button type="button" class="k-shutter-btn" id="btnStartCountdownShot" aria-label="Bắt đầu đếm ngược chụp">
                        <span class="k-shutter-inner"></span>
                    </button>
                    <div class="k-capture-filter-info">
                        <button type="button" class="k-toggle-pill" id="btnAutoShootToggle" title="Tự động chuyển sang ảnh tiếp theo">
                            <i class="fa fa-bolt"></i> <span id="autoShootLabel">Tự chụp: Bật</span>
                        </button>
                        <span class="k-badge-soft" id="activeFilterLabel">Gốc (Tự nhiên)</span>
                        <span class="k-badge-soft" id="activeLayoutLabel">Strip 4 ảnh</span>
                    </div>
                </div>
                <div class="k-kbd-hint">Mẹo: Nhấn <strong>Space</strong> để chụp · <strong>R</strong> chụp lại · <strong>Esc</strong> hủy</div>
            </div>
        </section>

        <!-- STAGE 4: COMPOSING LOADER -->
        <section class="k-stage" id="stageProcessing">
            <div class="k-loader-box">
                <div class="k-spinner"></div>
                <h2>Đang hoàn thiện bức ảnh của bạn...</h2>
                <p>Hệ thống đang áp dụng bộ lọc và khung ảnh độ phân giải cao</p>
            </div>
        </section>

        <!-- STAGE 5: RESULT PREVIEW, PRINT & QR -->
        <section class="k-stage" id="stageResult">
            <div class="k-result-wrap">
                <div class="k-stage-header">
                    <button type="button" class="k-btn k-btn--ghost" id="btnRetakeAll">
                        <i class="fa fa-refresh"></i> Chụp lại từ đầu
                    </button>
                    <div>
                        <h2 class="k-stage-title">Tuyệt vời! Ảnh của bạn đã sẵn sàng</h2>
                        <p class="k-stage-desc">Đổi bộ lọc, khung ảnh, in ngay hoặc quét mã QR để tải về</p>
                    </div>
                    <div class="k-auto-reset" id="autoResetBadge">Tự về trang chủ sau <strong id="autoResetSec">60</strong>s</div>
                </div>

                <div class="k-result-grid">
                    <!-- Left: High-res Preview -->
                    <div class="k-result-preview-card">
                        <div class="k-result-img-wrap" id="resultImgWrap">
                            <img id="resultImg" alt="Ảnh photobooth hoàn chỉnh" />
                            <div class="k-recompose-overlay" id="recomposeOverlay" hidden>
                                <div class="k-spinner k-spinner--sm"></div>
                                <span>Đang cập nhật...</span>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Controls & Output -->
                    <div class="k-result-controls">
                        <div class="k-panel-card">
                            <h4><i class="fa fa-magic"></i> Đổi nhanh bộ lọc màu</h4>
                            <div class="k-filter-chips k-filter-chips--compact" id="resultFilterChips"></div>
                        </div>

                        <div class="k-panel-card">
                            <h4><i class="fa fa-picture-o"></i> Đổi khung ảnh PNG</h4>
                            <div class="k-frame-strip k-frame-strip--compact" id="resultFrameStrip"></div>
                        </div>

                        <div class="k-panel-card k-copies-inline-card">
                            <div class="k-copies-label">Số bản muốn in</div>
                            <div class="k-stepper">
                                <button type="button" class="k-step-btn" id="btnResultCopiesMinus" aria-label="Giảm số bản">−</button>
                                <span class="k-step-val" id="resultCopiesVal">1</span>
                                <button type="button" class="k-step-btn" id="btnResultCopiesPlus" aria-label="Tăng số bản">+</button>
                            </div>
                        </div>

                        <div class="k-panel-card k-privacy-card">
                            <label class="k-check-label">
                                <input type="checkbox" id="chkConsentGallery" />
                                <span>Tôi đồng ý cho cửa hàng lưu ảnh này vào thư viện nội bộ (không tự động công khai).</span>
                            </label>
                        </div>

                        <div class="k-result-actions">
                            <button type="button" class="k-btn k-btn--primary k-btn--lg" id="btnPrintNow">
                                <i class="fa fa-print"></i>
                                <span id="btnPrintLabel">In ảnh (<span id="resultCopiesLabel">1</span> bản)</span>
                            </button>
                            <button type="button" class="k-btn k-btn--secondary k-btn--lg" id="btnShowQr">
                                <i class="fa fa-qrcode"></i>
                                <span>Mã QR tải ảnh</span>
                            </button>
                            <a class="k-btn k-btn--outline k-btn--lg" id="btnDownloadDirect" href="#" download>
                                <i class="fa fa-download"></i>
                                <span>Tải tệp gốc</span>
                            </a>
                            <button type="button" class="k-btn k-btn--dark k-btn--lg" id="btnFinishSession">
                                <i class="fa fa-check-circle"></i>
                                <span>Kết thúc phiên</span>
                            </button>
                        </div>

                        <div class="k-print-feedback" id="printFeedback" hidden></div>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- QR MODAL -->
    <div class="k-modal" id="qrModal" hidden>
        <div class="k-modal-backdrop" id="qrModalBackdrop"></div>
        <div class="k-modal-card">
            <button type="button" class="k-modal-close" id="btnCloseQrModal" aria-label="Đóng">
                <i class="fa fa-times"></i>
            </button>
            <h3>Quét mã QR để tải ảnh</h3>
            <p class="k-modal-sub">Kết nối cùng mạng Wi-Fi với quầy Photobooth rồi mở camera điện thoại để quét</p>
            <div class="k-qr-box">
                <img id="qrModalImg" alt="Mã QR tải ảnh" />
            </div>
            <div class="k-qr-wifi" id="qrWifiInfo"></div>
            <div class="k-qr-link-box" id="qrLinkText"></div>
            <button type="button" class="k-btn k-btn--outline k-copy-btn" id="btnCopyQrLink">
                <i class="fa fa-copy"></i> <span>Sao chép liên kết tải ảnh</span>
            </button>
            <p class="k-modal-privacy" id="qrPrivacyNote"></p>
        </div>
    </div>

    <!-- TOAST -->
    <div class="k-toast" id="kToast" hidden></div>

    <script src="resources/js/korean_studio.js?v=<?= $ver ?>"></script>
</body>
</html>
