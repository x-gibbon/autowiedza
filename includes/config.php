<?php
define('DB_HOST',    'localhost');
define('DB_NAME',    'autowiedza');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');
define('SITE_NAME',  'AutoWiedza');

if (!defined('SITE_URL')) {
	$__scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
	$__host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
	$__proj    = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: dirname(dirname(__FILE__)));
	$__docroot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
	if ($__docroot !== '' && strpos($__proj, $__docroot) === 0) {
		$__sub = substr($__proj, strlen($__docroot));
	} else {
		$__script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
		$__dir    = dirname($__script);
		$__sub    = in_array(basename($__dir), ['pages','ajax','includes','assets']) ? dirname($__dir) : $__dir;
		$__sub    = $__sub === '/' ? '' : $__sub;
	}
	define('SITE_URL', $__scheme . '://' . $__host . rtrim($__sub, '/'));
}

define('UPLOAD_DIR',        rtrim(str_replace('\\', '/', realpath(__DIR__ . '/../uploads') ?: dirname(__DIR__) . '/uploads'), '/') . '/');
define('UPLOAD_URL',        SITE_URL . '/uploads');
define('MAX_FILE_SIZE',     5 * 1024 * 1024);
define('ALLOWED_IMG_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('SESSION_LIFETIME',  3600 * 2);

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!headers_sent()) {
	header('X-Content-Type-Options: nosniff');
	header('X-Frame-Options: SAMEORIGIN');
	header('X-XSS-Protection: 1; mode=block');
	header('Referrer-Policy: strict-origin-when-cross-origin');
}
