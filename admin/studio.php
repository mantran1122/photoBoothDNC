<?php
session_start();
require_once '../lib/config.php';
require_once '../lib/security.php';
require_once '../lib/studio_db.php';

studioRequireAdminAuth($config, false);
studioSetSecurityHeaders();

$brandName = htmlspecialchars($config['ui']['branding'] ?? 'SeoulSnap Studio', ENT_QUOTES, 'UTF-8');
$accent = htmlspecialchars($config['studio']['accent_color'] ?? '#E86B85', ENT_QUOTES, 'UTF-8');
$ver = urlencode(($config['photobooth']['version'] ?? '4.5.1') . '-vn2');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Quản trị Studio — <?= $brandName ?></title>
    <link rel="icon" type="image/png" sizes="32x32" href="../resources/img/favicon-32x32.png" />
    <link rel="stylesheet" href="../node_modules/font-awesome/css/font-awesome.css" />
    <link rel="stylesheet" href="../resources/css/korean_admin_studio.css?v=<?= $ver ?>" />
    <style>:root { --accent: <?= $accent ?>; }</style>
</head>
<body>
    <aside class="adm-sidebar">
        <div class="adm-brand">
            <span class="adm-dot"></span>
            <div>
                <div class="adm-brand-title"><?= $brandName ?></div>
                <div class="adm-brand-sub">Quản trị thương mại</div>
            </div>
        </div>

        <nav class="adm-nav">
            <button type="button" class="adm-nav-btn active" data-tab="dashboard"><i class="fa fa-bar-chart"></i> Tổng quan &amp; Thống kê</button>
            <button type="button" class="adm-nav-btn" data-tab="branding"><i class="fa fa-paint-brush"></i> Thương hiệu &amp; Màu sắc</button>
            <button type="button" class="adm-nav-btn" data-tab="devices"><i class="fa fa-camera"></i> Camera &amp; Máy in</button>
            <button type="button" class="adm-nav-btn" data-tab="frames"><i class="fa fa-picture-o"></i> Quản lý khung ảnh</button>
            <button type="button" class="adm-nav-btn" data-tab="capture"><i class="fa fa-sliders"></i> Chụp ảnh &amp; Bộ lọc</button>
            <button type="button" class="adm-nav-btn" data-tab="pricing"><i class="fa fa-tags"></i> Giá &amp; Lưu trữ tự động</button>
            <button type="button" class="adm-nav-btn" data-tab="gallery"><i class="fa fa-th"></i> Thư viện ảnh</button>
            <button type="button" class="adm-nav-btn" data-tab="security"><i class="fa fa-lock"></i> Bảo mật &amp; Tài khoản</button>
        </nav>

        <div class="adm-sidebar-foot">
            <a href="../" class="adm-foot-link"><i class="fa fa-play-circle"></i> Mở màn hình chụp</a>
            <a href="index.php" class="adm-foot-link"><i class="fa fa-cogs"></i> Cài đặt nâng cao gốc</a>
            <a href="../login/logout.php" class="adm-foot-link adm-foot-link--danger"><i class="fa fa-sign-out"></i> Đăng xuất</a>
        </div>
    </aside>

    <main class="adm-main">
        <header class="adm-topbar">
            <div>
                <h1 id="admPageTitle">Tổng quan &amp; Thống kê</h1>
                <p id="admPageSub">Theo dõi số lượt chụp, doanh thu ước tính và trạng thái hệ thống</p>
            </div>
            <div class="adm-topbar-actions">
                <a href="../api/studio.php?action=admin_export_csv" class="adm-btn adm-btn--ghost" id="btnExportCsv">
                    <i class="fa fa-download"></i> Xuất CSV
                </a>
                <button type="button" class="adm-btn adm-btn--primary" id="btnSaveAll">
                    <i class="fa fa-check"></i> Lưu cấu hình
                </button>
            </div>
        </header>

        <!-- TAB 1: DASHBOARD -->
        <section class="adm-tab active" id="tab-dashboard">
            <div class="adm-health-strip" id="healthStrip">
                <span class="adm-health-pill"><i class="fa fa-server"></i> Đang kiểm tra hệ thống...</span>
            </div>
            <div class="adm-kpi-grid">
                <div class="adm-kpi">
                    <div class="adm-kpi-label">Lượt chụp hôm nay</div>
                    <div class="adm-kpi-val" id="kpiToday">0</div>
                </div>
                <div class="adm-kpi">
                    <div class="adm-kpi-label">Doanh thu hôm nay</div>
                    <div class="adm-kpi-val adm-kpi-val--accent" id="kpiTodayRev">0₫</div>
                </div>
                <div class="adm-kpi">
                    <div class="adm-kpi-label">Tổng lượt chụp</div>
                    <div class="adm-kpi-val" id="kpiTotal">0</div>
                </div>
                <div class="adm-kpi">
                    <div class="adm-kpi-label">Tổng bản in</div>
                    <div class="adm-kpi-val" id="kpiPrints">0</div>
                </div>
                <div class="adm-kpi">
                    <div class="adm-kpi-label">Tổng doanh thu ước tính</div>
                    <div class="adm-kpi-val adm-kpi-val--accent" id="kpiTotalRev">0₫</div>
                </div>
                <div class="adm-kpi">
                    <div class="adm-kpi-label">Ảnh đang lưu / Dung lượng</div>
                    <div class="adm-kpi-val" id="kpiDisk">0 / 0 MB</div>
                </div>
            </div>

            <div class="adm-grid-2">
                <div class="adm-card">
                    <h3>Lượt chụp 7 ngày gần đây</h3>
                    <div class="adm-chart" id="chart7Days"></div>
                </div>
                <div class="adm-card">
                    <h3>Thống kê theo bố cục</h3>
                    <div id="layoutBreakdown"></div>
                </div>
            </div>

            <div class="adm-card adm-mt">
                <h3>Nhật ký hoạt động gần đây</h3>
                <div class="adm-table-wrap">
                    <table class="adm-table">
                        <thead><tr><th>Thời gian</th><th>Nhóm</th><th>Mức</th><th>Nội dung</th></tr></thead>
                        <tbody id="recentEventsBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- TAB 2: BRANDING -->
        <section class="adm-tab" id="tab-branding">
            <div class="adm-card">
                <h3>Nhận diện thương hiệu &amp; Giao diện</h3>
                <div class="adm-form-grid">
                    <label class="adm-field">
                        <span>Tên thương hiệu</span>
                        <input type="text" id="bName" placeholder="Ví dụ: SeoulSnap Studio" />
                    </label>
                    <label class="adm-field">
                        <span>Phụ đề màn hình chào</span>
                        <input type="text" id="bSubtitle" placeholder="Tự động chụp · In lấy liền" />
                    </label>
                    <label class="adm-field adm-span-2">
                        <span>Dòng chữ chân ảnh in (khi không dùng khung PNG)</span>
                        <input type="text" id="bPrintFooter" placeholder="Kỷ niệm đẹp mỗi ngày" />
                    </label>
                </div>

                <div class="adm-divider"></div>
                <h4>Logo thương hiệu</h4>
                <div class="adm-logo-row">
                    <div class="adm-logo-preview" id="bLogoPreview"><span class="adm-muted">Chưa có logo</span></div>
                    <div class="adm-logo-actions">
                        <input type="file" id="bLogoFile" accept="image/png,image/jpeg,image/webp" />
                        <button type="button" class="adm-btn adm-btn--ghost" id="btnUploadLogo"><i class="fa fa-upload"></i> Tải logo lên</button>
                        <button type="button" class="adm-btn adm-btn--danger-soft" id="btnClearLogo">Xóa logo</button>
                    </div>
                </div>

                <div class="adm-divider"></div>
                <h4>Bảng màu giao diện</h4>
                <div class="adm-palettes">
                    <button type="button" class="adm-palette" data-accent="#E86B85" data-bg="#FAF7F2" data-card="#FFFFFF" data-text="#1E1E24">
                        <span style="background:#E86B85"></span><span style="background:#FAF7F2"></span> Hồng Kem
                    </button>
                    <button type="button" class="adm-palette" data-accent="#5B8C6E" data-bg="#F4F8F5" data-card="#FFFFFF" data-text="#1C2920">
                        <span style="background:#5B8C6E"></span><span style="background:#F4F8F5"></span> Xanh Sage
                    </button>
                    <button type="button" class="adm-palette" data-accent="#7C63C4" data-bg="#F7F5FC" data-card="#FFFFFF" data-text="#221C35">
                        <span style="background:#7C63C4"></span><span style="background:#F7F5FC"></span> Oải Hương
                    </button>
                    <button type="button" class="adm-palette" data-accent="#1E1E24" data-bg="#F5F5F7" data-card="#FFFFFF" data-text="#111114">
                        <span style="background:#1E1E24"></span><span style="background:#F5F5F7"></span> Đen Tối Giản
                    </button>
                    <button type="button" class="adm-palette" data-accent="#D97745" data-bg="#FCF7F1" data-card="#FFFFFF" data-text="#2B1D14">
                        <span style="background:#D97745"></span><span style="background:#FCF7F1"></span> Đào Ấm
                    </button>
                </div>
                <div class="adm-form-grid adm-mt">
                    <label class="adm-field"><span>Màu nhấn chính</span><input type="color" id="bAccent" /></label>
                    <label class="adm-field"><span>Màu nền</span><input type="color" id="bBg" /></label>
                    <label class="adm-field"><span>Màu thẻ</span><input type="color" id="bCard" /></label>
                    <label class="adm-field"><span>Màu chữ</span><input type="color" id="bText" /></label>
                </div>
            </div>
        </section>

        <!-- TAB 3: DEVICES -->
        <section class="adm-tab" id="tab-devices">
            <div class="adm-grid-2">
                <div class="adm-card">
                    <h3><i class="fa fa-video-camera"></i> Camera (USB Webcam / DSLR qua Cam Link)</h3>
                    <label class="adm-field">
                        <span>Chọn thiết bị camera</span>
                        <select id="dCameraSelect"><option value="">Tự động (mặc định)</option></select>
                    </label>
                    <div class="adm-btn-row adm-mt-sm">
                        <button type="button" class="adm-btn adm-btn--ghost" id="btnRefreshCameras"><i class="fa fa-refresh"></i> Quét lại camera</button>
                        <button type="button" class="adm-btn adm-btn--primary" id="btnTestCamera"><i class="fa fa-play"></i> Xem thử camera</button>
                    </div>
                    <div class="adm-cam-box adm-mt-sm">
                        <video id="adminTestVideo" autoplay playsinline muted></video>
                        <div class="adm-cam-placeholder" id="adminCamPlaceholder">Nhấn “Xem thử camera” để kiểm tra tín hiệu hình ảnh thực tế.</div>
                    </div>
                    <div class="adm-form-grid adm-mt">
                        <label class="adm-field">
                            <span>Chiều lật hình (gương)</span>
                            <select id="dFlip">
                                <option value="flip-horizontal">Lật ngang (như gương)</option>
                                <option value="off">Không lật</option>
                                <option value="flip-vertical">Lật dọc</option>
                            </select>
                        </label>
                        <label class="adm-field">
                            <span>Độ phân giải</span>
                            <select id="dRes">
                                <option value="1280x720">1280 × 720 (HD)</option>
                                <option value="1920x1080">1920 × 1080 (Full HD)</option>
                                <option value="2560x1440">2560 × 1440 (2K)</option>
                                <option value="3840x2160">3840 × 2160 (4K)</option>
                            </select>
                        </label>
                    </div>
                    <label class="adm-check adm-mt-sm">
                        <input type="checkbox" id="dDemoMode" />
                        <span>Bật chế độ Demo (dùng ảnh mẫu khi chưa cắm camera)</span>
                    </label>
                </div>

                <div class="adm-card">
                    <h3><i class="fa fa-print"></i> Máy in &amp; Kết nối mạng QR</h3>
                    <label class="adm-field">
                        <span>Máy in Windows</span>
                        <select id="dPrinterSelect"><option value="">-- Đang tải --</option></select>
                    </label>
                    <div id="printerStatusList" class="adm-printer-list adm-mt-sm"></div>
                    <div class="adm-btn-row adm-mt-sm">
                        <button type="button" class="adm-btn adm-btn--ghost" id="btnRefreshPrinters"><i class="fa fa-refresh"></i> Làm mới máy in</button>
                        <button type="button" class="adm-btn adm-btn--primary" id="btnTestPrint"><i class="fa fa-print"></i> In trang kiểm tra</button>
                    </div>
                    <div id="testPrintMsg" class="adm-msg adm-mt-sm" hidden></div>

                    <div class="adm-form-grid adm-mt">
                        <label class="adm-field">
                            <span>Khổ giấy in</span>
                            <select id="dPaperPreset">
                                <option value="4x6">4×6 inch (10×15 cm)</option>
                                <option value="2x6">2×6 inch (Strip cắt đôi)</option>
                                <option value="A4">A4 (Kiểm thử máy in văn phòng)</option>
                            </select>
                        </label>
                        <label class="adm-field">
                            <span>Số bản in tối đa/lượt</span>
                            <input type="number" id="dMaxCopies" min="1" max="10" value="5" />
                        </label>
                    </div>
                    <label class="adm-check adm-mt-sm"><input type="checkbox" id="dDryRun" /> <span>Chế độ mô phỏng in (Dry-Run — không tốn giấy khi test)</span></label>
                    <label class="adm-check adm-mt-sm"><input type="checkbox" id="dAutoPrint" /> <span>Tự động in ngay sau khi ghép ảnh</span></label>
                    <label class="adm-check adm-mt-sm"><input type="checkbox" id="dDoubleStrip" /> <span>Ghép 2 dải Strip 2×6" lên 1 tờ 4×6" kèm nét cắt</span></label>

                    <div class="adm-divider"></div>
                    <div class="adm-form-grid">
                        <label class="adm-field"><span>IP máy chủ cho QR (tự phát hiện: <strong id="dLanIp">-</strong>)</span><input type="text" id="dServerIp" placeholder="Để trống để tự lấy IP LAN" /></label>
                        <label class="adm-field"><span>Tên Wi-Fi (SSID)</span><input type="text" id="dWifiSsid" placeholder="Photobooth_WiFi" /></label>
                        <label class="adm-field adm-span-2"><span>Gợi ý mật khẩu Wi-Fi (hiện trên hộp thoại QR)</span><input type="text" id="dWifiPass" placeholder="Để trống nếu không muốn hiển thị" /></label>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 4: FRAMES -->
        <section class="adm-tab" id="tab-frames">
            <div class="adm-card">
                <h3>Tải lên khung ảnh PNG trong suốt mới</h3>
                <div class="adm-upload-bar">
                    <input type="text" id="fLabel" placeholder="Tên hiển thị (ví dụ: Xuân Pastel 2026)" />
                    <select id="fLayoutGroup">
                        <option value="strip-4">Strip 4 ảnh (2×6")</option>
                        <option value="strip-3">Strip 3 ảnh (2×6")</option>
                        <option value="strip-2">Strip 2 ảnh (2×6")</option>
                        <option value="4x6-4">Ảnh 4×6" — 4 ảnh</option>
                        <option value="4x6-6">Ảnh 4×6" — 6 ảnh</option>
                        <option value="4x6-3">Ảnh 4×6" — 3 ảnh</option>
                        <option value="4x6-2">Ảnh 4×6" — 2 ảnh</option>
                        <option value="all">Dùng chung mọi bố cục</option>
                    </select>
                    <input type="file" id="fFile" accept="image/png" />
                    <button type="button" class="adm-btn adm-btn--primary" id="btnUploadFrame"><i class="fa fa-upload"></i> Thêm khung PNG</button>
                </div>
            </div>

            <div class="adm-card adm-mt">
                <div class="adm-gallery-head">
                    <h3>Bộ khung hiện có (<span id="framesCount">0</span>)</h3>
                    <div class="adm-frame-filters" id="adminFrameFilters">
                        <button type="button" class="adm-filter-pill active" data-fg="all_items">Tất cả</button>
                        <button type="button" class="adm-filter-pill" data-fg="strip-4">Strip 4</button>
                        <button type="button" class="adm-filter-pill" data-fg="strip-3">Strip 3</button>
                        <button type="button" class="adm-filter-pill" data-fg="strip-2">Strip 2</button>
                        <button type="button" class="adm-filter-pill" data-fg="4x6-4">4×6 (4)</button>
                        <button type="button" class="adm-filter-pill" data-fg="4x6-6">4×6 (6)</button>
                        <button type="button" class="adm-filter-pill" data-fg="4x6-3">4×6 (3)</button>
                        <button type="button" class="adm-filter-pill" data-fg="4x6-2">4×6 (2)</button>
                    </div>
                </div>
                <div class="adm-frames-grid" id="adminFramesGrid"></div>
            </div>
        </section>

        <!-- TAB 5: CAPTURE & FILTERS -->
        <section class="adm-tab" id="tab-capture">
            <div class="adm-card">
                <h3>Thông số phiên chụp</h3>
                <div class="adm-form-grid">
                    <label class="adm-field"><span>Thời gian đếm ngược (giây)</span><input type="number" id="cCountdown" min="2" max="10" /></label>
                    <label class="adm-field"><span>Thời gian nghỉ giữa các ảnh (giây)</span><input type="number" id="cContinuous" min="1" max="10" /></label>
                    <label class="adm-field"><span>Tự động về màn hình chào (giây)</span><input type="number" id="cAutoReset" min="15" max="300" /></label>
                    <label class="adm-field"><span>Chất lượng ảnh xuất JPEG (60–100)</span><input type="number" id="cQuality" min="60" max="100" /></label>
                    <label class="adm-field"><span>Bố cục mặc định</span><select id="cDefaultLayout"></select></label>
                    <label class="adm-field"><span>Bộ lọc mặc định</span><select id="cDefaultFilter"></select></label>
                </div>
                <label class="adm-check adm-mt-sm"><input type="checkbox" id="cAllowRetake" /> <span>Cho phép khách chụp lại từng ảnh</span></label>
                <label class="adm-check adm-mt-sm"><input type="checkbox" id="cKioskMode" /> <span>Tự động vào chế độ toàn màn hình (Kiosk) khi bắt đầu</span></label>

                <div class="adm-divider"></div>
                <h4>Bật / tắt bố cục cho khách chọn</h4>
                <div class="adm-chip-checks" id="cEnabledLayouts"></div>

                <div class="adm-divider"></div>
                <h4>Bật / tắt bộ lọc màu hiển thị</h4>
                <div class="adm-chip-checks" id="cFiltersToggle"></div>
            </div>
        </section>

        <!-- TAB 6: PRICING & RETENTION -->
        <section class="adm-tab" id="tab-pricing">
            <div class="adm-grid-2">
                <div class="adm-card">
                    <h3>Cấu hình giá dịch vụ (VNĐ)</h3>
                    <label class="adm-check" style="margin-bottom:14px;font-weight:600;color:var(--accent)">
                        <input type="checkbox" id="pFreeMode" />
                        <span>Chế độ miễn phí (không tính tiền khách hàng)</span>
                    </label>
                    <div class="adm-form-grid">
                        <label class="adm-field"><span>Strip 2 ảnh (2×6")</span><input type="number" id="pStrip2" step="1000" min="0" /></label>
                        <label class="adm-field"><span>Strip 3 ảnh (2×6")</span><input type="number" id="pStrip3" step="1000" min="0" /></label>
                        <label class="adm-field"><span>Strip 4 ảnh (2×6")</span><input type="number" id="pStrip4" step="1000" min="0" /></label>
                        <label class="adm-field"><span>Khổ 4×6" — 2 ảnh</span><input type="number" id="p4x62" step="1000" min="0" /></label>
                        <label class="adm-field"><span>Khổ 4×6" — 3 ảnh</span><input type="number" id="p4x63" step="1000" min="0" /></label>
                        <label class="adm-field"><span>Khổ 4×6" — 4 ảnh</span><input type="number" id="p4x64" step="1000" min="0" /></label>
                        <label class="adm-field"><span>Khổ 4×6" — 6 ảnh</span><input type="number" id="p4x66" step="1000" min="0" /></label>
                        <label class="adm-field"><span>Phí mỗi bản in thêm</span><input type="number" id="pExtraPrint" step="1000" min="0" /></label>
                    </div>
                </div>

                <div class="adm-card">
                    <h3>Thời hạn lưu trữ &amp; Quyền riêng tư</h3>
                    <label class="adm-field">
                        <span>Tự động xóa ảnh khách sau (giờ) — đặt 0 để giữ mãi</span>
                        <input type="number" id="pRetention" min="0" max="8760" />
                    </label>
                    <label class="adm-field adm-mt-sm">
                        <span>Thông báo quyền riêng tư hiển thị cho khách</span>
                        <textarea id="pPrivacyNotice" rows="3"></textarea>
                    </label>
                    <label class="adm-check adm-mt-sm">
                        <input type="checkbox" id="pPublicGallery" />
                        <span>Cho phép công khai thư viện ảnh (mặc định TẮT để bảo vệ quyền riêng tư khách hàng)</span>
                    </label>
                    <div class="adm-btn-row adm-mt">
                        <button type="button" class="adm-btn adm-btn--danger-soft" id="btnPurgeNow">
                            <i class="fa fa-trash"></i> Dọn ảnh quá hạn ngay
                        </button>
                    </div>
                    <div id="purgeMsg" class="adm-msg adm-mt-sm" hidden></div>
                </div>
            </div>
        </section>

        <!-- TAB 7: GALLERY -->
        <section class="adm-tab" id="tab-gallery">
            <div class="adm-card">
                <div class="adm-gallery-head">
                    <h3>Thư viện ảnh khách đã chụp (<span id="galCount">0</span>)</h3>
                    <button type="button" class="adm-btn adm-btn--ghost" id="btnReloadGallery"><i class="fa fa-refresh"></i> Làm mới</button>
                </div>
                <div class="adm-gallery-grid" id="adminGalleryGrid"></div>
            </div>
        </section>

        <!-- TAB 8: SECURITY -->
        <section class="adm-tab" id="tab-security">
            <div class="adm-card">
                <h3>Bảo vệ trang quản trị</h3>
                <label class="adm-check">
                    <input type="checkbox" id="sLoginEnabled" />
                    <span>Bật xác thực đăng nhập cho trang quản trị</span>
                </label>
                <label class="adm-check adm-mt-sm">
                    <input type="checkbox" id="sProtectLocalhost" />
                    <span>Yêu cầu đăng nhập ngay cả khi truy cập từ máy quầy (localhost)</span>
                </label>
                <div class="adm-form-grid adm-mt">
                    <label class="adm-field"><span>Tên đăng nhập quản trị</span><input type="text" id="sUsername" /></label>
                    <label class="adm-field"><span>Mật khẩu mới (để trống nếu giữ nguyên)</span><input type="password" id="sNewPassword" placeholder="Tối thiểu 6 ký tự" /></label>
                </div>
                <div class="adm-divider"></div>
                <p class="adm-muted">
                    <strong>Bản quyền mã nguồn mở:</strong> Hệ thống được kế thừa và mở rộng từ
                    <code>PhotoboothProject/photobooth</code> (v4.5.1) theo giấy phép <strong>MIT License</strong> (Copyright © 2016 Andre Rinas &amp; Contributors).
                    Tệp <code>LICENSE</code> và <code>LICENSE_NOTICE</code> được giữ nguyên trong thư mục gốc.
                </p>
            </div>
        </section>
    </main>

    <!-- Admin QR / Preview Modal -->
    <div class="adm-modal" id="admModal" hidden>
        <div class="adm-modal-backdrop" id="admModalBackdrop"></div>
        <div class="adm-modal-card">
            <button type="button" class="adm-modal-close" id="admModalClose"><i class="fa fa-times"></i></button>
            <div id="admModalBody"></div>
        </div>
    </div>

    <div class="adm-toast" id="admToast" hidden></div>
    <script src="../resources/js/korean_admin_studio.js?v=<?= $ver ?>"></script>
</body>
</html>
