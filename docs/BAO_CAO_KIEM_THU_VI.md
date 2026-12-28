# BÁO CÁO KIỂM THỬ — PHOTOBOOTH VN (KOREAN EDITION)

- **Ngày kiểm thử**: 2026-12-28
- **Phiên bản gốc kế thừa**: `PhotoboothProject/photobooth` tag `v4.5.1` (nhánh `vn-korean-edition`)
- **Môi trường kiểm thử**: Microsoft Windows 11 Home 64-bit, PHP 8.3.38 (CLI ZTS + GD FreeType + SQLite3), Node.js v22.24.0 LTS (build assets `gulp`), Google Chrome Headless.
- **Lưu ý về skills**: Đã kiểm tra các thư mục skills cục bộ trên máy; chưa có bộ skills chuyên biệt UI/UX/testing/security cài ngoài built-in. Quá trình thiết kế, kiểm thử và rà soát bảo mật được thực hiện trực tiếp trên mã nguồn.

---

## 1. Kết quả kiểm thử phần mềm & API tự động

| Hạng mục | Kết quả | Chi tiết |
| --- | --- | --- |
| PHP Syntax Lint (26 tệp sửa/mới) | **PASS** | `0` lỗi cú pháp |
| Build baseline gốc (`gulp` CSS & JS) | **PASS** | 23 CSS + 21 JS build thành công trong 2.19s |
| Khởi động giao diện Kiosk (`GET /`) | **PASS** | HTTP 200, hiển thị chuẩn tiếng Việt, font `Be Vietnam Pro` offline, không có thanh cuộn thừa |
| Giao diện đăng nhập (`GET /login/`) | **PASS** | HTTP 200, phong cách Hàn Quốc đồng bộ, chuyển hướng về `/admin/studio.php` sau khi đăng nhập |
| Bootstrap API (`layouts`, `frames`, `filters`) | **PASS** | 7 bố cục (`strip-2/3/4`, `4x6-2/3/4/6`), 27 khung PNG trong suốt, 32 bộ lọc (gồm 6 bộ lọc Hàn Quốc mới) |
| Quy trình chụp & ghép `strip-4` (2×6", Demo) | **PASS** | `600×1800 px`, `492,734 bytes`, giá 2 bản: `55.000₫` |
| Quy trình chụp & ghép `strip-2` (2×6", Demo) | **PASS** | `600×1800 px`, `378,495 bytes`, giá 2 bản: `45.000₫` |
| Quy trình chụp & ghép `4x6-3` (4×6", Demo) | **PASS** | `1800×1200 px`, `770,128 bytes`, giá 2 bản: `70.000₫` |
| Quy trình chụp & ghép `4x6-6` (4×6", Demo) | **PASS** | `1200×1800 px`, `1,075,742 bytes`, giá 2 bản: `85.000₫` |
| Kiểm tra trực quan ảnh ghép & khung PNG | **PASS** | Đã xem trực tiếp bằng ảnh render; đã sửa vị trí thanh nhấn trên khổ `4×6"` để không chạm chữ tiêu đề |
| Tạo mã QR (`api/qrcode.php`) | **PASS** | HTTP 200, `image/png`, nhúng URL IP LAN (`192.168.1.217:8080`) |
| Tải ảnh về (`api/download.php`) | **PASS** | HTTP 200, đính kèm JPEG chuẩn |
| Đồng ý lưu thư viện (`consent`) | **PASS** | Ghi nhận đúng trong SQLite theo phiên khách |
| In mô phỏng Dry-Run (`api/print.php`) | **PASS** | Tự động tạo tờ in `1200×1800 px` ghép 2 dải Strip 2×6" kèm nét cắt giữa |
| Phát hiện máy in Windows (`Get-Printer`) | **PASS** | Phát hiện 3 máy in: `Canon LBP2900 [Sẵn sàng]`, `OneNote (Desktop)`, `Microsoft Print to PDF` |
| Tình huống lỗi máy in không tồn tại | **PASS** | Trả `ready=false`, thông báo tiếng Việt rõ ràng |
| Thống kê, thư viện quản trị & xuất CSV | **PASS** | `admin_stats`, `admin_gallery`, `admin_export_csv` (UTF-8 BOM) hoạt động đúng |
| Tự động dọn ảnh quá hạn (`admin_purge`) | **PASS** | API hoạt động, cấu hình mặc định `retention_hours = 72` |
| Bền vững dữ liệu khi khởi động lại máy chủ | **PASS** | Sau khi dừng và bật lại tiến trình PHP, số lượt chụp trong `data/studio.sqlite` giữ nguyên |

---

## 2. Kết quả kiểm thử bảo mật & quyền riêng tư

| Hạng mục | Kết quả | Chi tiết |
| --- | --- | --- |
| Truy cập `/admin/studio.php` chưa đăng nhập | **PASS** | `HTTP 302 -> /login/` (kể cả từ `localhost` vì `protect.localhost_admin = true`) |
| Truy cập `/gallery.php` chưa đăng nhập | **PASS** | `HTTP 302 -> /login/` (mặc định `public_gallery = false`) |
| Truy cập `/phpinfo.php` chưa đăng nhập | **PASS** | `HTTP 302 -> /login/` |
| POST `/api/admin.php` chưa đăng nhập | **PASS** | `HTTP 401 Unauthorized` |
| GET `/api/studio.php?action=admin_stats` chưa đăng nhập | **PASS** | `HTTP 401 Unauthorized` |
| POST `/api/diskusage.php` chưa đăng nhập | **PASS** | `HTTP 401 Unauthorized` |
| POST `/api/shellCommand.php` (`reboot`) chưa đăng nhập | **PASS** | `HTTP 401 Unauthorized` |
| Path traversal `api/download.php?image=../../config/my.config.inc.php` | **PASS** | `HTTP 400` (cả bản thường và URL-encoded) |
| Path traversal `api/qrcode.php` | **PASS** | `HTTP 400` |
| Path traversal `api/print.php` | **PASS** | `HTTP 400` |
| Path traversal `api/deletePhoto.php` | **PASS** | `HTTP 400` |
| Header bảo mật HTTP | **PASS** | `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: same-origin` |

---

## 3. Hạng mục PHẦN CỨNG CHƯA KIỂM THỬ THỰC TẾ (KHÔNG ĐÁNH DẤU PASS)

Theo đúng yêu cầu trung thực khi kiểm thử:

| Hạng mục | Trạng thái | Lý do / Cần kiểm thử thực tế tại quầy |
| --- | --- | --- |
| Chụp trực tiếp qua **Elgato Cam Link 4K / DSLR** | **CHƯA KIỂM THỬ THỰC TẾ** | Đã xác nhận thiết bị có mặt trên Windows PnP, nhưng chưa có tương tác mở `getUserMedia` trực tiếp trên màn hình người dùng |
| Tình huống rút cáp camera đột ngột khi đang đếm ngược | **CHƯA KIỂM THỬ THỰC TẾ** | Đã cài đặt listener `track.onended` và giao diện khôi phục tiếng Việt; cần thử rút cáp thật |
| In giấy thật trên **Canon LBP2900** | **CHƯA KIỂM THỬ THỰC TẾ** | Đã bật `printer_dry_run = true` để tránh hao giấy/mực; cần tắt Dry-Run khi bạn muốn in thử |
| In màu khổ **2×6" & 4×6" trên máy in nhiệt Dye-Sub** (DNP/HiTi/Mitsubishi) | **CHƯA KIỂM THỬ THỰC TẾ** | Không có máy in nhiệt chuyên dụng kết nối trên máy hiện tại |
| Tình huống **hết giấy / kẹt giấy** thật | **CHƯA KIỂM THỬ THỰC TẾ** | Đã kiểm thử nhánh máy in không tồn tại và kiểm tra trạng thái Windows Spooler trong `print-windows.ps1` |
| Quét mã QR bằng điện thoại thật qua **Wi-Fi LAN** | **CHƯA KIỂM THỬ THỰC TẾ** | Đã xác minh PNG QR hợp lệ và URL IP LAN `192.168.1.217:8080`; cần test trên điện thoại cùng mạng + kiểm tra Windows Firewall |
| Ngắt Internet vật lý dài hạn | **CHƯA KIỂM THỬ THỰC TẾ** | Toàn bộ font, CSS, JS, ảnh khung và QR đều đóng gói cục bộ (không gọi CDN ngoài); đã cài listener `navigator.onLine` |

---

## 4. Sự cố đã phát hiện và khắc phục trong quá trình test

1. **Lỗ hổng cấu hình gốc `api/admin.php`**: Khi `protect.localhost_admin = false`, request `POST /api/admin.php` rỗng từ localhost có thể ghi đè `config/my.config.inc.php`. Đã khắc phục bằng cách: (a) bật mặc định `protect.localhost_admin = true`, (b) thêm `studioRequireAdminAuth()`, và (c) từ chối payload rỗng (`count($data) <= 1`).
2. **Lỗi đường dẫn & injection gốc**: Vá path traversal trên `download.php`, `qrcode.php`, `print.php`, `deletePhoto.php`; khóa `diskusage.php`, `rebuildImageDB.php`, `shellCommand.php`, `phpinfo.php`; thêm `escapeshellarg()` cho lệnh in.
3. **Lỗi thanh nhấn đè chữ trên khung 4×6"**: Phát hiện qua kiểm tra ảnh render `sample_4x6_6.jpg`; đã tăng khoảng cách từ `42px` lên `58px` và tạo lại toàn bộ khung ảnh.
4. **Cập nhật quyền đồng ý (consent) nhiều ảnh trong 1 phiên**: Chuyển `$_SESSION['last_studio_file']` sang danh sách `$_SESSION['studio_files']` (giữ tối đa 20 ảnh của phiên hiện tại).
5. **Lỗi `npm install` gói `epoll` trên Windows**: Do `epoll` chỉ dành cho GPIO Linux/Raspberry Pi; xử lý sạch bằng `npm install --ignore-scripts` (Photobooth vốn tắt `remotebuzzer` trên Windows).
