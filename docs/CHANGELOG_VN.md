# NHẬT KÝ NÂNG CẤP — PHOTOBOOTH VN (KOREAN EDITION)

## Bản nâng cấp `v4.5.1-vn.2` (2026-12-29)

Vòng nâng cấp tập trung vào **đóng gói đầy đủ mã nguồn để bàn giao qua GitHub**, **vá bảo mật**, **tự động dọn dẹp dữ liệu** và **nâng trải nghiệm Kiosk / Quản trị**.

### 1. Sửa lỗi đóng gói repository (`.gitignore`)
- Trước đó các tệp giao diện và tài nguyên tùy chỉnh bị `.gitignore` gốc bỏ qua khi commit.
- Đã bổ sung ngoại lệ để theo dõi đầy đủ trên Git:
  - `resources/css/korean_studio.css`, `resources/css/korean_admin_studio.css`
  - `resources/js/korean_studio.js`, `resources/js/korean_admin_studio.js`
  - `config/sample.my.config.inc.php`
  - `private/frames/*.png` (27 khung PNG trong suốt)
- Vẫn giữ nguyên chế độ bỏ qua cho `config/my.config.inc.php` (chứa mật khẩu cục bộ), `data/`, `node_modules/`, `archives/` và `private/branding/`.

### 2. Bảo mật & ổn định backend
- **`lib/security.php`**:
  - Siết chặt `studioSanitizeFilename()` để từ chối thẳng mọi ký tự `/` hoặc `\`, tránh tình huống đường dẫn chứa `../` bị rút gọn thay vì trả lỗi `400`.
  - Bổ sung `studioSetSecurityHeaders()` (chống clickjacking/MIME sniffing) và gọi trên toàn bộ entry point (`template/korean.template.php`, `admin/studio.php`, `login/index.php`, `api/studio.php`, `api/print.php`, `api/download.php`, `api/qrcode.php`, `api/deletePhoto.php`).
  - Thêm `studioMaybeAutoPurge()` để tự động dọn ảnh quá hạn tối đa 1 lần/giờ (dựa trên dấu thời gian `data/.last_purge`) thay vì chỉ chạy thủ công.
  - Thêm `studioCleanupSessionTmp()` để xóa ảnh tạm `data/tmp/ses_*` khi kết thúc phiên chụp.
- **`api/studio.php`**:
  - Giới hạn độ dài `session_id`, kiểm tra dung lượng tối đa 12 MB và xác thực nội dung ảnh thực sự bằng `getimagesizefromstring()` trong `upload_shot`.
  - Trả danh sách `demo_images` động từ `resources/img/demo/` trong `bootstrap` (bỏ hardcode tên tệp ở frontend).
  - Bổ sung endpoint `cleanup_session` và thông tin `health` (PHP, GD/FreeType, SQLite, LAN IP, máy in, lần dọn ảnh cuối) trong `admin_stats`.
- **`lib/studio_db.php`**:
  - Chuyển truy vấn thống kê ngày/tuần/tháng sang **prepared statements**.
  - Sửa `studioSyncFramesFromDisk()` để xóa hết bản ghi khung cũ khi thư mục `private/frames/` rỗng.
- **Chống XSS**: Bổ sung hàm escape HTML (`escapeHtml()` / `esc()`) cho toàn bộ dữ liệu động render qua `innerHTML` trên cả Kiosk (`korean_studio.js`) và Trang quản trị (`korean_admin_studio.js`).

### 3. Nâng cấp trải nghiệm Kiosk (`template/korean.template.php`, `korean_studio.js/css`)
- **Âm thanh đếm ngược & tiếng màn trập offline** (Web Audio API, nút bật/tắt trên thanh trên cùng, lưu trạng thái `localStorage`).
- **Chế độ tự động chụp liên tục** (nút `Tự chụp: Bật/Tắt`, tự động chuyển sang ảnh tiếp theo theo `continuous_time`).
- **Phím tắt tiện lợi**: `Space`/`Enter` để bắt đầu/chụp/tiếp tục, `R` chụp lại tấm hiện tại, `Esc` đóng QR hoặc hủy chụp (hỗ trợ bàn đạp chân USB).
- **Chỉnh số bản in ngay tại màn hình Kết quả** (`− / +`) trước khi bấm in.
- **Tạm dừng đồng hồ tự về trang chủ khi đang mở hộp thoại QR** và thêm nút **Sao chép liên kết tải ảnh**.
- Chống bấm đúp khi ghép ảnh (`state.composing`).
- Tự động gọi `cleanup_session` để dọn ảnh tạm khi về màn hình chào.

### 4. Nâng cấp Trang quản trị (`admin/studio.php`, `korean_admin_studio.js/css`)
- Thêm **thanh trạng thái sức khỏe hệ thống** ngay đầu Dashboard (PHP, GD/FreeType, SQLite, IP LAN, trạng thái máy in, lịch sử dọn ảnh tự động).
- Thêm **bộ lọc theo bố cục** ở tab Quản lý khung ảnh.
- Đồng bộ lại `currentCfg` ngay sau khi bấm `Lưu cấu hình` (không cần tải lại trang).

### 5. Hạng mục cần tiếp tục / kiểm thử thực tế
- Kiểm thử chụp trực tiếp với **DSLR / Elgato Cam Link 4K** và tình huống rút cáp đột ngột.
- Kiểm thử in thực tế trên **Canon LBP2900** hoặc máy in nhiệt **Dye-Sub 2×6"/4×6"**.
- Kiểm thử quét QR bằng điện thoại thật qua Wi-Fi LAN (cân nhắc mở port `8080` trên Windows Firewall nếu bị chặn).
- Nếu phát triển tiếp tính năng thanh toán (VietQR / tiền xu), tích hợp vào bước trước `compose` / `print` và dùng cấu hình `pricing` đã có sẵn.
- Đổi mật khẩu quản trị ngay sau khi triển khai thực tế (`config/my.config.inc.php`).
