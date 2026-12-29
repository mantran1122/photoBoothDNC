<?php
session_start();

require_once('../lib/config.php');
if (function_exists('studioSetSecurityHeaders')) {
    studioSetSecurityHeaders();
}

// LOGIN
$username = $config['login']['username'];
$hashed_password = $config['login']['password'];
$error = false;

if (isset($_POST['submit'])) {
    if (isset($_POST['username']) && hash_equals((string)$username, (string)$_POST['username']) && isset($_POST['password']) && !empty($hashed_password) && password_verify($_POST["password"], $hashed_password)) {
        //IF USERNAME AND PASSWORD ARE CORRECT SET THE LOG-IN SESSION
        session_regenerate_id(true);
        $_SESSION['auth'] = true;
        if (($config['ui']['style'] ?? '') === 'korean') {
            header('Location: ../admin/studio.php');
            exit();
        }
    } else {
        // DISPLAY FORM WITH ERROR
        $error = true;
    }
}
// END LOGIN

if (($config['ui']['style'] ?? '') === 'korean' && !(isset($_SESSION['auth']) && $_SESSION['auth'] === true)) {
    $brandName = htmlspecialchars($config['ui']['branding'] ?? 'SeoulSnap Studio', ENT_QUOTES, 'UTF-8');
    $accent = htmlspecialchars($config['studio']['accent_color'] ?? '#E86B85', ENT_QUOTES, 'UTF-8');
    $bgColor = htmlspecialchars($config['studio']['bg_color'] ?? '#FAF7F2', ENT_QUOTES, 'UTF-8');
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $brandName ?> — Đăng nhập quản trị</title>
    <link rel="stylesheet" href="../node_modules/font-awesome/css/font-awesome.css" />
    <style>
        @font-face { font-family:'Be Vietnam Pro'; src:url('../resources/fonts/bevietnampro/BeVietnamPro-Regular.ttf') format('truetype'); font-weight:400; }
        @font-face { font-family:'Be Vietnam Pro'; src:url('../resources/fonts/bevietnampro/BeVietnamPro-SemiBold.ttf') format('truetype'); font-weight:600; }
        @font-face { font-family:'Be Vietnam Pro'; src:url('../resources/fonts/bevietnampro/BeVietnamPro-Bold.ttf') format('truetype'); font-weight:700; }
        * { box-sizing:border-box; }
        body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:24px; background:<?= $bgColor ?>; font-family:'Be Vietnam Pro','Segoe UI',sans-serif; color:#1E1E24; }
        .card { width:100%; max-width:420px; background:#fff; border-radius:28px; padding:38px 34px; box-shadow:0 22px 60px rgba(30,30,36,0.09); border:1px solid rgba(30,30,36,0.07); }
        .badge { display:inline-block; padding:6px 14px; border-radius:999px; background:color-mix(in srgb, <?= $accent ?> 14%, transparent); color:<?= $accent ?>; font-size:11px; font-weight:700; letter-spacing:0.12em; margin-bottom:14px; }
        h1 { margin:0 0 6px; font-size:24px; }
        .sub { margin:0 0 24px; font-size:13px; color:#6C6C78; }
        label { display:block; font-size:13px; font-weight:600; margin-bottom:6px; }
        input[type=text], input[type=password] { width:100%; padding:12px 14px; border:1px solid rgba(30,30,36,0.16); border-radius:12px; font-family:inherit; font-size:14px; margin-bottom:14px; }
        button { width:100%; border:none; border-radius:999px; padding:13px 20px; background:<?= $accent ?>; color:#fff; font-family:inherit; font-size:15px; font-weight:700; cursor:pointer; margin-top:4px; }
        button:hover { filter:brightness(1.05); }
        .err { background:#FEF2F2; color:#B91C1C; padding:10px 14px; border-radius:12px; font-size:13px; font-weight:600; margin-bottom:14px; }
        .back { display:block; text-align:center; margin-top:18px; color:#6C6C78; text-decoration:none; font-size:13px; font-weight:600; }
        .back:hover { color:#1E1E24; }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">QUẢN TRỊ VIÊN</span>
        <h1><?= $brandName ?></h1>
        <p class="sub">Đăng nhập để quản lý camera, máy in, khung ảnh và doanh thu</p>
        <?php if ($error !== false): ?>
            <div class="err"><i class="fa fa-exclamation-circle"></i> Tên đăng nhập hoặc mật khẩu không đúng!</div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <label for="username">Tên đăng nhập</label>
            <input type="text" name="username" id="username" required autofocus />
            <label for="password">Mật khẩu</label>
            <input type="password" name="password" id="password" required />
            <button type="submit" name="submit" value="Login"><i class="fa fa-sign-in"></i> Đăng nhập</button>
        </form>
        <a href="../" class="back"><i class="fa fa-arrow-left"></i> Quay lại màn hình chụp</a>
    </div>
</body>
</html>
    <?php
    exit();
}

$btnClass = 'btn btn--login shape--' . $config['ui']['button'];
$uiShape = 'shape--' . $config['ui']['style'];
?>
<!DOCTYPE html>
<html>

<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0 user-scalable=no">
	<meta name="msapplication-TileColor" content="<?=$config['colors']['primary']?>">
	<meta name="theme-color" content="<?=$config['colors']['primary']?>">

	<title><?=$config['ui']['branding']?> — Đăng nhập</title>

	<!-- Favicon + Android/iPhone Icons -->
	<link rel="apple-touch-icon" sizes="180x180" href="../resources/img/apple-touch-icon.png">
	<link rel="icon" type="image/png" sizes="32x32" href="../resources/img/favicon-32x32.png">
	<link rel="icon" type="image/png" sizes="16x16" href="../resources/img/favicon-16x16.png">
	<link rel="manifest" href="../resources/img/site.webmanifest">
	<link rel="mask-icon" href="../resources/img/safari-pinned-tab.svg" color="#5bbad5">

	<!-- Fullscreen Mode on old iOS-Devices when starting photobooth from homescreen -->
	<meta name="apple-mobile-web-app-capable" content="yes" />
	<meta name="apple-mobile-web-app-status-bar-style" content="black" />

	<link rel="stylesheet" href="../node_modules/normalize.css/normalize.css" />
	<link rel="stylesheet" href="../node_modules/font-awesome/css/font-awesome.css" />
	<link rel="stylesheet" href="../node_modules/material-icons/iconfont/material-icons.css">
	<link rel="stylesheet" href="../node_modules/material-icons/css/material-icons.css">
	<link rel="stylesheet" href="../resources/css/login.css?v=<?php echo $config['photobooth']['version']; ?>" />
	<?php if (is_file("../private/overrides.css")): ?>
	<link rel="stylesheet" href="../private/overrides.css?v=<?php echo $config['photobooth']['version']; ?>" />
	<?php endif; ?>
</head>

<body class="loginbody">
	<div class="login-panel <?php echo $uiShape; ?>">
		<h2><?=$config['ui']['branding']?> — Đăng nhập</h2>
		<hr>
		<?php if($config['login']['enabled'] && !(isset($_SESSION['auth']) && $_SESSION['auth'] === true)): ?>
		<form method='post' class="login">
			<label for="username"><span data-i18n="login_username"></span></label>
			<input type="text" name="username" id="username" autocomplete="on" required>
			<label for="password"><span data-i18n="login_password"></span></label>
			</br>
			<input type="password" name="password" id="password" autocomplete="on" required>
			<span toggle="#password" class="password-toggle <?php echo $config['icons']['password_visibility']; ?>"></span>
			<p><input type="submit" name="submit" value="Đăng nhập" class="btn btn--tiny btn--flex <?php echo $uiShape; ?>"></p>
			<?php if ($error !== false) {
				echo '<p style="color: red;"><span data-i18n="login_invalid"></span></p>';
			} ?>
		</form>
		<hr>
		<?php endif; ?>
		<?php if(!$config['protect']['admin'] || (!$config['protect']['localhost_admin'] && studioIsLocalhost()) || !$config['login']['enabled'] || (isset($_SESSION['auth']) && $_SESSION['auth'] === true)): ?>
		<p><a href="../admin/studio.php" class="<?php echo $btnClass; ?>"><i class="fa fa-tachometer"></i> <span>Quản trị Studio (Tiếng Việt)</span></a></p>
		<p><a href="../admin" class="<?php echo $btnClass; ?>"><i class="<?php echo $config['icons']['admin']; ?>"></i> <span data-i18n="admin_panel"></span></a></p>
		<?php endif; ?>
		<p><a href="../gallery.php" class="<?php echo $btnClass; ?>"><i class="<?php echo $config['icons']['gallery']; ?>"></i> <span data-i18n="gallery"></span></a></p>
		<p><a href="../slideshow" class="<?php echo $btnClass; ?>"><i class="<?php echo $config['icons']['slideshow']; ?>"></i> <span data-i18n="slideshow"></span></a></p>
		<?php if(!$config['protect']['index'] || (!$config['protect']['localhost_index'] && $_SERVER['REMOTE_ADDR'] === $_SERVER['SERVER_ADDR']) || !$config['login']['enabled'] || (isset($_SESSION['auth']) && $_SESSION['auth'] === true)): ?>
		<p><a href="../livechroma.php" class="<?php echo $btnClass; ?>"><i class="<?php echo $config['icons']['livechroma']; ?>"></i> <span data-i18n="livechroma"></span></a></p>
		<?php endif; ?>
		<?php if(!$config['protect']['manual'] || (!$config['protect']['localhost_manual'] && $_SERVER['REMOTE_ADDR'] === $_SERVER['SERVER_ADDR']) || !$config['login']['enabled'] || (isset($_SESSION['auth']) && $_SESSION['auth'] === true)): ?>
		<p><a href="../manual/faq.php" class="<?php echo $btnClass; ?>" title="FAQ" target="newwin"><i class="<?php echo $config['icons']['faq']; ?>"></i> <span data-i18n="show_faq"></span></a></p>
		<p><a href="../manual" class="<?php echo $btnClass; ?>" title="Manual" target="newwin"><i class="<?php echo $config['icons']['manual']; ?>"></i> <span data-i18n="show_manual"></span></a></p>
		<p><a href="https://t.me/PhotoboothGroup" class="<?php echo $btnClass; ?>" title="Telegram" target="newwin"><i class="<?php echo $config['icons']['telegram']; ?>"></i> <span data-i18n="telegram"></span></a></p>
		<?php endif; ?>
		<p><a href="./" class="<?php echo $btnClass; ?>"><i class="<?php echo $config['icons']['refresh']; ?>"></i> <span data-i18n="reload"></span></a></p>
		<?php if(!$config['protect']['index'] || (!$config['protect']['localhost_index'] && $_SERVER['REMOTE_ADDR'] === $_SERVER['SERVER_ADDR']) || !$config['login']['enabled'] || (isset($_SESSION['auth']) && $_SESSION['auth'] === true)): ?>
		<p><a href="../" class="<?php echo $btnClass; ?>" ><i class="<?php echo $config['icons']['close']; ?>"></i> <span data-i18n="close"></span></a></p>
		<?php endif; ?>
		<?php if(isset($_SESSION['auth']) && $_SESSION['auth'] === true): ?>
		<p><a href="logout.php" class="<?php echo $btnClass; ?>"><i class="<?php echo $config['icons']['logout']; ?>"></i> <span data-i18n="logout"></span></a></p>
		<?php endif; ?>
	</div>

	<div id="adminsettings">
		<div style="position:absolute; bottom:0; right:0;">
			<img src="../resources/img/spacer.png" alt="adminsettings" ondblclick="adminsettings()" />
		</div>
	</div>

	<script src="../node_modules/whatwg-fetch/dist/fetch.umd.js"></script>
	<script type="text/javascript" src="../api/config.php?v=<?php echo $config['photobooth']['version']; ?>"></script>
	<script type="text/javascript" src="../node_modules/jquery/dist/jquery.min.js"></script>
	<script type="text/javascript" src="../resources/js/adminshortcut.js?v=<?php echo $config['photobooth']['version']; ?>"></script>
	<script type="text/javascript" src="../resources/js/login.js?v=<?php echo $config['photobooth']['version']; ?>"></script>
	<script type="text/javascript" src="../resources/js/theme.js?v=<?php echo $config['photobooth']['version']; ?>"></script>
	<script src="../node_modules/@andreasremdt/simple-translator/dist/umd/translator.min.js"></script>
	<script type="text/javascript" src="../resources/js/i18n.js?v=<?php echo $config['photobooth']['version']; ?>"></script>
</body>
</html>
