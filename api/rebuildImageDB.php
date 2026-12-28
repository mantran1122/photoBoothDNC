<?php
header('Content-Type: application/json; charset=utf-8');

require_once '../lib/config.php';
require_once '../lib/db.php';
require_once '../lib/security.php';

studioRequireAdminAuth($config, true);

rebuildPictureDB();
