# KIẾN TRÚC TÙY CHỈNH & THÔNG BÁO BẢN QUYỀN

## 1. Giấy phép MIT (giữ nguyên)

Dự án kế thừa từ **[PhotoboothProject/photobooth](https://github.com/PhotoboothProject/photobooth) v4.5.1** theo **MIT License** (`Copyright (c) 2016 Andre Rinas`).

- Tệp `LICENSE` và `LICENSE_NOTICE` gốc được giữ nguyên vẹn.
- Font tiếng Việt **Be Vietnam Pro** nằm tại `resources/fonts/bevietnampro/` đi kèm tệp giấy phép `BeVietnamPro-OFL.txt` (SIL Open Font License 1.1).
- Các submodules giữ nguyên giấy phép gốc của từng thư viện (`PHPMailer`, `PhotoSwipe`, `Seriously.js`, `phpqrcode`).

## 2. Cấu trúc tệp bổ sung / tinh chỉnh chính

### Thư viện & API mới / nâng cấp
- `lib/security.php` — Xác thực quản trị, chống path traversal, kiểm tra tệp ảnh tải lên, phát hiện IP LAN, security headers.
- `lib/studio_layouts.php` — 7 bố cục 300 DPI (`strip-2`, `strip-3`, `strip-4`, `4x6-2`, `4x6-3`, `4x6-4`, `4x6-6`), ghép khung PNG trong suốt, tạo tờ in đôi `2×6"` lên `4×6"` kèm nét cắt.
- `lib/studio_db.php` — SQLite cục bộ (`data/studio.sqlite`) lưu lượt chụp, doanh thu, bản in, sự đồng ý quyền riêng tư, khung ảnh và nhật ký sự kiện.
- `lib/printer.php` & `scripts/print-windows.ps1` — Liệt kê máy in Windows, kiểm tra trạng thái thực tế và in qua `.NET PrintDocument`.
- `api/studio.php` — API thống nhất cho Kiosk và trang Quản trị Studio.
- Vá bảo mật trên: `api/download.php`, `api/qrcode.php`, `api/print.php`, `api/deletePhoto.php`, `api/admin.php`, `api/diskusage.php`, `api/rebuildImageDB.php`, `api/shellCommand.php`, `phpinfo.php`.
- Bổ sung 6 bộ lọc màu Hàn Quốc trong `lib/filter.php` và sửa bảo toàn alpha channel trong `lib/applyFrame.php`.

### Giao diện & Việt hóa
- `template/korean.template.php`, `resources/css/korean_studio.css`, `resources/js/korean_studio.js` — Giao diện Kiosk cảm ứng tối giản Hàn Quốc (100% tiếng Việt, offline).
- `admin/studio.php`, `resources/css/korean_admin_studio.css`, `resources/js/korean_admin_studio.js` — Trang quản trị thương mại đầy đủ.
- `resources/lang/vi.json` — Gói ngôn ngữ tiếng Việt (756 khóa, tương thích toàn bộ trang quản trị gốc).
- `private/frames/` — 27 khung PNG trong suốt thiết kế tối giản (không sao chép thương hiệu khác).

### Script cài đặt & vận hành
- `scripts/install-windows.ps1`
- `scripts/start-photobooth.bat`
- `scripts/start-kiosk.bat`
- `scripts/stop-photobooth.bat`
- `scripts/generate-frames.php`
- `scripts/build-vi-lang.php`
- `config/sample.my.config.inc.php`
