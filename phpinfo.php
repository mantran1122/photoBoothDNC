<?php
require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/security.php';
studioRequireAdminAuth($config, false);
phpinfo();
