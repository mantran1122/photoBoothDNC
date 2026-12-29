<?php
/**
 * Cấu hình mẫu cho Photobooth VN — Phiên bản Korean Minimalist
 * Sao chép tệp này thành config/my.config.inc.php và điều chỉnh theo cửa hàng.
 * Lưu ý: Để đảm bảo an toàn khi đưa lên Git, trường 'password' bên dưới để trống.
 * Hãy tạo mật khẩu bằng lệnh: php -r "echo password_hash('mat_khau_cua_ban', PASSWORD_DEFAULT);"
 * hoặc đặt trực tiếp trong trang Quản trị → Bảo mật & Tài khoản.
 */
$config = array (
  'ui' => array (
    'language' => 'vi',
    'branding' => 'SeoulSnap Studio',
    'style' => 'korean',
    'skip_welcome' => true,
    'show_fork' => false,
  ),
  'start_screen' => array (
    'title' => 'SeoulSnap Studio',
    'subtitle' => 'Tự động chụp · In lấy liền',
  ),
  'dev' => array (
    'loglevel' => '1',
    'demo_images' => false,
  ),
  'preview' => array (
    'mode' => 'device_cam',
    'camTakesPic' => true,
    'flip' => 'flip-horizontal',
    'videoWidth' => '1280',
    'videoHeight' => '720',
  ),
  'collage' => array (
    'enabled' => true,
    'cntdwn_time' => '3',
    'continuous_time' => '2',
    'resolution' => '300dpi',
    'background_color' => '#FFFFFF',
  ),
  'picture' => array (
    'cntdwn_time' => '3',
    'keep_original' => true,
  ),
  'filters' => array (
    'enabled' => true,
    'defaults' => 'soft-cream',
    'disabled' => array (),
  ),
  'print' => array (
    'from_result' => true,
    'from_gallery' => true,
    'auto' => false,
    'auto_delay' => '1000',
  ),
  'qr' => array (
    'enabled' => true,
    'ecLevel' => 'QR_ECLEVEL_M',
    'append_filename' => true,
  ),
  'gallery' => array (
    'enabled' => false,
    'newest_first' => true,
  ),
  'login' => array (
    'enabled' => true,
    'username' => 'admin',
    // Dán kết quả password_hash() vào đây trước khi bật bảo mật công khai
    'password' => '',
  ),
  'protect' => array (
    'admin' => true,
    'localhost_admin' => true,
    'index' => false,
    'localhost_index' => false,
  ),
  'webserver' => array (
    'ip' => '',
    'ssid' => 'Photobooth_WiFi',
  ),
  'studio' => array (
    'enabled' => true,
    'brand_subtitle' => 'Tự động chụp · In lấy liền',
    'accent_color' => '#E86B85',
    'bg_color' => '#FAF7F2',
    'card_color' => '#FFFFFF',
    'text_color' => '#1E1E24',
    'default_layout' => 'strip-4',
    'enabled_layouts' => array ('strip-2', 'strip-3', 'strip-4', '4x6-2', '4x6-3', '4x6-4', '4x6-6'),
    'print_footer' => 'Kỷ niệm đẹp mỗi ngày',
    'printer_name' => '',
    'printer_dry_run' => false,
    'free_mode' => true,
    'paper_preset' => '4x6',
    'double_strip_print' => true,
    'max_copies' => 5,
    'kiosk_mode' => true,
    'allow_retake' => true,
    'auto_reset_seconds' => 60,
    'public_gallery' => false,
    'retention_hours' => 72,
    'pricing' => array (
      'price_strip_2' => 0,
      'price_strip_3' => 0,
      'price_strip_4' => 0,
      'price_4x6_2' => 0,
      'price_4x6_3' => 0,
      'price_4x6_4' => 0,
      'price_4x6_6' => 0,
      'extra_print' => 0,
    ),
  ),
);
