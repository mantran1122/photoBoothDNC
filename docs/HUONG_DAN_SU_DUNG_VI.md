# HƯỚNG DẪN SỬ DỤNG — PHOTOBOOTH VN (KOREAN EDITION)

Phiên bản được xây dựng trên nền tảng mã nguồn mở **[PhotoboothProject/photobooth v4.5.1](https://github.com/PhotoboothProject/photobooth)** (giấy phép MIT), giữ nguyên toàn bộ nhân ổn định và thiết kế lại giao diện cảm ứng phong cách Hàn Quốc tối giản, Việt hóa đầy đủ và bổ sung trang quản trị thương mại.

---

## 1. Yêu cầu hệ thống

- **Hệ điều hành khuyên dùng**: Windows 10/11 64-bit (hoạt động ngoại tuyến, không yêu cầu GPU chuyên dụng, không dùng API trả phí).
- **PHP**: PHP 8.3 (bật `gd`, `mbstring`, `exif`, `fileinfo`, `curl`, `openssl`, `zip`, `intl`, `pdo_sqlite`, `sqlite3`).
- **Trình duyệt**: Google Chrome hoặc Microsoft Edge (khuyên dùng chế độ Kiosk toàn màn hình).
- **Không gian đĩa**: Tối thiểu 2 GB trống để lưu ảnh, khung PNG và dữ liệu tạm.

---

## 2. Cài đặt nhanh (Windows)

Mở PowerShell tại thư mục dự án và chạy:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\install-windows.ps1
```

Script sẽ tự động:
1. Kiểm tra / cài đặt **PHP 8.3** (user scope, không yêu cầu Administrator).
2. Cấu hình `php.ini` với đầy đủ extension xử lý ảnh & SQLite.
3. Tạo các thư mục lưu trữ `data/`, `private/frames/`, `private/branding/`, `archives/`.
4. Khởi tạo `config/my.config.inc.php` từ file mẫu `config/sample.my.config.inc.php`.
5. Tạo sẵn 27 khung ảnh PNG trong suốt tối giản (dải 2×6" và khổ 4×6").
6. Liệt kê camera và máy in Windows đang kết nối.

---

## 3. Khởi động & Dừng hệ thống

- **Chạy máy chủ web cục bộ (cổng 8080)**: Nhấp đúp `scripts\start-photobooth.bat`.
  - Màn hình chụp Kiosk: `http://localhost:8080`
  - Trang quản trị Studio: `http://localhost:8080/admin/studio.php`
  - Cài đặt nâng cao gốc: `http://localhost:8080/admin/index.php`
  - Tải ảnh qua Wi-Fi/LAN: `http://<IP-LAN>:8080/api/download.php?image=...`
- **Mở giao diện Kiosk toàn màn hình**: Nhấp đúp `scripts\start-kiosk.bat` (tự bật máy chủ nếu chưa chạy và mở Chrome/Edge ở chế độ `--kiosk`).
- **Dừng máy chủ**: Nhấp đúp `scripts\stop-photobooth.bat`.

---

## 4. Quy trình sử dụng dành cho khách hàng

1. **Màn hình chào**: Chạm **BẮT ĐẦU CHỤP** (hệ thống có thể tự bật chế độ toàn màn hình Kiosk).
2. **Chọn bố cục & khung ảnh**:
   - Lọc theo **Tất cả / Strip 2×6" / Khổ 4×6"**.
   - Chọn số ảnh mỗi lượt: **2, 3, 4 hoặc 6 ảnh**.
   - Chọn **khung ảnh PNG trong suốt** (hoặc **Mặc định** tối giản kèm tên thương hiệu).
   - Chọn **bộ lọc màu Hàn Quốc** (Kem dịu, Ấm Hàn Quốc, Đào sáng mịn, Đen trắng phim, Sương lạnh, Cà phê cổ điển, cùng toàn bộ bộ lọc gốc).
   - Chọn **số bản in** (tổng giá VNĐ tự cập nhật).
3. **Chụp ảnh**:
   - Xem trước trực tiếp từ camera (hỗ trợ lật ngang như gương và xem trước bộ lọc).
   - Đếm ngược trước mỗi tấm, chớp flash màn hình, cho phép **Chụp lại tấm này**.
   - Nếu camera mất kết nối, màn hình hiện thông báo hướng dẫn kiểm tra cáp và nút **Thử kết nối lại** hoặc **Chạy thử chế độ Demo**.
4. **Xem trước & Hoàn tất**:
   - Có thể đổi nhanh bộ lọc màu hoặc khung ảnh PNG ngay trên ảnh kết quả mà không cần chụp lại.
   - Nhấn **In ảnh** để gửi lệnh in (hoặc tự động in nếu được bật).
   - Nhấn **Mã QR tải ảnh** để khách dùng điện thoại cùng Wi-Fi quét tải ảnh về máy.
   - Tùy chọn **Đồng ý lưu ảnh vào thư viện nội bộ** (mặc định **TẮT** để bảo vệ quyền riêng tư).
   - Nhấn **Kết thúc phiên** (hoặc hệ thống tự về trang chủ sau số giây đã cấu hình).

---

## 5. Tài khoản & Trang quản trị Studio

Truy cập: `http://localhost:8080/admin/studio.php` (hoặc biểu tượng bánh răng góc phải trên màn hình chụp).

- **Tài khoản mặc định** (khi dùng cấu hình khởi tạo sẵn):
  - Tên đăng nhập: `admin`
  - Mật khẩu: `admin123`
  - **QUAN TRỌNG**: Vào mục **Bảo mật & Tài khoản** để đổi mật khẩu ngay trước khi triển khai thương mại!

Các mục trong **Quản trị Studio**:
1. **Tổng quan & Thống kê**: Lượt chụp hôm nay / tổng, bản in, doanh thu ước tính (VNĐ), dung lượng đĩa, biểu đồ 7 ngày, phân bổ theo bố cục, xuất file **CSV** (UTF-8 BOM mở chuẩn trên Excel).
2. **Thương hiệu & Màu sắc**: Tải logo riêng, sửa tên thương hiệu, phụ đề, dòng chữ chân ảnh in, chọn nhanh 5 bảng màu Hàn Quốc hoặc tùy chỉnh mã màu.
3. **Camera & Máy in**: Chọn đúng camera (`deviceId`), xem thử hình trực tiếp, chỉnh lật ngang/dọc & độ phân giải, chọn máy in Windows, xem trạng thái sẵn sàng/lỗi, bật **Dry-Run** (in thử không tốn giấy), **Tự động in**, **Ghép 2 dải 2×6" trên 1 tờ 4×6"**, cấu hình IP LAN & Wi-Fi cho mã QR.
4. **Quản lý khung ảnh**: Tải lên khung PNG trong suốt mới, gán theo bố cục (`strip-2`, `strip-3`, `strip-4`, `4x6-2`, `4x6-3`, `4x6-4`, `4x6-6`, `all`), bật/tắt hoặc xóa.
5. **Chụp ảnh & Bộ lọc**: Thời gian đếm ngược, thời gian nghỉ, tự về trang chủ, chất lượng JPEG, bật/tắt bố cục & bộ lọc màu, đặt mặc định.
6. **Giá & Lưu trữ tự động**: Đặt giá VNĐ cho từng bố cục và bản in thêm; cấu hình thời hạn lưu trữ (giờ) để tự xóa ảnh hết hạn; nút **Dọn ảnh quá hạn ngay**; bật/tắt công khai thư viện ảnh.
7. **Thư viện ảnh**: Xem toàn bộ ảnh nội bộ (được khóa sau đăng nhập quản trị), xem QR, in lại, tải xuống hoặc xóa.
8. **Bảo mật & Tài khoản**: Bật/tắt xác thực, khóa quản trị ngay cả trên localhost, đổi mật khẩu (lưu bằng bcrypt `password_hash`).
