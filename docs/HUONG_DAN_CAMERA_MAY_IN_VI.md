# HƯỚNG DẪN KẾT NỐI CAMERA & MÁY IN (WINDOWS)

## 1. Đánh giá phương án nền tảng

Sau khi khảo sát phần cứng máy trạm hiện tại:
- Hệ điều hành: **Microsoft Windows 11 Home 64-bit**
- Thiết bị thu hình phát hiện sẵn: **Elgato Cam Link 4K** (`USB\VID_0FD9&PID_00A2&MI_00...`, chuẩn UVC)
- Máy in phát hiện sẵn: **Canon LBP2900** (USB001, laser trắng đen A4)
- WSL2 và Docker: Chưa cài đặt.

**Kết luận kiến trúc**: Chọn **Windows native + PHP 8.3 + Chrome/Edge Kiosk**.
- Camera USB/UVC và Cam Link 4K hoạt động trực tiếp qua `getUserMedia` trong trình duyệt mà không cần cấu hình USB passthrough (`usbipd-win`) như WSL2/Docker.
- Máy in Windows truy cập trực tiếp qua spooler hệ thống (`Get-Printer` + `System.Drawing.Printing.PrintDocument`).

---

## 2. Kết nối Camera

### Trường hợp A: Webcam USB (Logitech C920/Brio, webcam UVC bất kỳ)
1. Cắm trực tiếp vào cổng USB 3.0 trên máy tính (tránh hub USB yếu nguồn).
2. Mở **Quản trị Studio → Camera & Máy in**.
3. Nhấn **Xem thử camera** và chấp nhận quyền truy cập camera của Chrome/Edge.
4. Chọn đúng thiết bị trong danh sách, chỉnh **Độ phân giải** (`1280×720` hoặc `1920×1080`) và **Lật ngang (như gương)**.
5. Nhấn **Lưu cấu hình**.

### Trường hợp B: Máy ảnh DSLR / Mirrorless qua HDMI Capture (Elgato Cam Link 4K — khuyến nghị cho thương mại)
1. Cấp nguồn liên tục cho máy ảnh bằng **Dummy Battery / AC Adapter** (không dùng pin thường khi vận hành cả ngày).
2. Cắm cáp **Micro/Mini HDMI → HDMI** từ máy ảnh vào **Cam Link 4K**, cắm Cam Link 4K vào **cổng USB 3.0 màu xanh** trên máy tính.
3. Trong menu máy ảnh:
   - Bật **Clean HDMI Output** (ẩn chữ/icon trên màn hình Live View).
   - Tắt **Auto Power Off** / **Sleep**.
   - Đặt chế độ **AF-S / Face-Eye AF**, cân bằng trắng cố định (Manual WB) khớp ánh sáng đèn studio.
4. Mở **Quản trị Studio → Camera & Máy in**, chọn **Cam Link 4K**, nhấn **Xem thử camera**.
5. Đặt độ phân giải **1920×1080** hoặc **1280×720** để tốc độ xử lý mượt và ảnh sắc nét.

### Trường hợp C: DSLR kết nối USB tethered (digiCamControl — tùy chọn nâng cao)
- Hệ thống vẫn giữ nguyên cơ chế gốc `take_picture.cmd` trong `admin/index.php` để gọi `digiCamControl\CameraControlCmd.exe /capture /filename %s` nếu muốn lấy file JPEG độ phân giải gốc từ thẻ/máy ảnh.

### Lưu ý khi mất kết nối camera
- Khi cáp USB/HDMI lỏng hoặc ứng dụng khác (OBS, Zoom, Windows Camera) chiếm camera, màn hình chụp sẽ tự hiện cảnh báo tiếng Việt cùng nút **Thử kết nối lại** và **Chạy thử chế độ Demo**.
- Đóng hết các phần mềm đang dùng camera trước khi vận hành Kiosk.

---

## 3. Kết nối Máy in

### Dùng máy in ảnh nhiệt chuyên nghiệp (Dye-Sub 2×6" & 4×6" — khuyến nghị thương mại)
Các dòng phổ biến tại Việt Nam: **DNP DS-RX1HS / DS620A**, **HiTi P525L**, **Mitsubishi CP-D70DW**, **Citizen CY-02**.
1. Cài driver chính hãng Windows cho máy in.
2. Trong Windows **Settings → Printers & scanners → Printing preferences**, thiết lập mặc định khổ giấy:
   - `4×6 inch (10×15 cm)` (hoặc bật chế độ cắt đôi **2-inch cut** nếu in dải `2×6"` từ khổ `4×6"`).
3. Trong **Quản trị Studio → Camera & Máy in**:
   - Nhấn **Làm mới máy in** và chọn đúng tên máy in nhiệt.
   - Bật **Ghép 2 dải Strip 2×6" lên 1 tờ 4×6" kèm nét cắt** (tự động ghép 2 dải `600×1800px` thành `1200×1800px` chuẩn 300 DPI kèm nét đứt cắt giữa).
   - **TẮT** mục **Chế độ mô phỏng in (Dry-Run)** khi sẵn sàng in thật.
   - Nhấn **In trang kiểm tra** để xác nhận lề và màu sắc.

### Kiểm thử bằng máy in văn phòng hiện có (Canon LBP2900)
- `Canon LBP2900` hiện được hệ thống phát hiện ở trạng thái **Sẵn sàng** (trắng đen A4).
- Có thể dùng để kiểm thử luồng gửi lệnh in Windows, nhưng **KHÔNG dùng để đánh giá màu sắc ảnh hay khổ in nhiệt 2×6"/4×6"**.
- Trong cấu hình mặc định, **`printer_dry_run = true`** được bật sẵn để tránh hao giấy/mực trong lúc thử nghiệm phần mềm.

### Xử lý lỗi máy in
Trước mỗi lệnh in, `scripts/print-windows.ps1` kiểm tra trạng thái thực tế từ Windows Spooler (`WorkOffline`, `PaperOut`, `OutOfPaper`, `PaperJam`, `Error`, `NoToner`, `DoorOpen`). Nếu có lỗi, hệ thống sẽ báo rõ bằng tiếng Việt và gợi ý khách **quét mã QR tải ảnh** thay vì treo màn hình.

---

## 4. Cấu hình mạng LAN & Mã QR tải ảnh ngoại tuyến

- Không cần Internet! Chỉ cần **máy tính Photobooth** và **điện thoại khách hàng** kết nối cùng 1 bộ phát Wi-Fi / LAN cục bộ.
- Hệ thống tự phát hiện IP LAN (trên máy hiện tại: `192.168.1.217`) để tạo mã QR dạng `http://192.168.1.217:8080/api/download.php?image=...`.
- Nếu Windows Firewall chặn cổng `8080`, mở cho mạng **Private** để điện thoại có thể tải ảnh:
  ```powershell
  New-NetFirewallRule -DisplayName "Photobooth LAN 8080" -Direction Inbound -Protocol TCP -LocalPort 8080 -Action Allow -Profile Private
  ```
- Đặt **IP tĩnh (Static IP / DHCP Reservation)** trên router Wi-Fi cửa hàng để địa chỉ QR không bị thay đổi khi khởi động lại máy.
