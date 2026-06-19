<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
if (is_logged_in()) logout_user();
header('Location: ' . SITE_URL . '/index.php?loggedout=1');
exit;
