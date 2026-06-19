<?php
if (!defined('SITE_NAME')) {
	require_once __DIR__ . '/config.php';
}
if (!function_exists('upload_url')) {
	require_once __DIR__ . '/upload.php';
}
if (!function_exists('is_logged_in')) {
	require_once __DIR__ . '/db.php';
	require_once __DIR__ . '/auth.php';
}
?><!DOCTYPE html>
<html lang="pl">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= isset($page_title) ? h($page_title) . ' — ' . SITE_NAME : SITE_NAME ?></title>
	<meta name="description" content="<?= isset($page_desc) ? h($page_desc) : 'Encyklopedia samochodów — AutoWiedza' ?>">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/main.css?v=<?= @filemtime(__DIR__ . '/../assets/css/main.css') ?: 1 ?>">
</head>
<body>

<nav class="navbar" id="navbar">
	<div class="nav-inner">
		<a href="<?= SITE_URL ?>/index.php" class="nav-logo">
			<span class="logo-icon">◎</span>AUTOWIEDZA
		</a>
		<button class="nav-burger" id="navBurger" aria-label="Menu" aria-expanded="false">
			<span></span><span></span><span></span>
		</button>
		<div class="nav-menu" id="navMenu">
			<a href="<?= SITE_URL ?>/index.php" class="nav-link">Samochody</a>
			<a href="<?= SITE_URL ?>/pages/types.php" class="nav-link">Typy</a>
			<?php if (is_logged_in()): ?>
				<a href="<?= SITE_URL ?>/pages/bookmarks.php" class="nav-link">Zakładki</a>
				<a href="<?= SITE_URL ?>/pages/suggest_car.php" class="nav-link">Zaproponuj auto</a>
				<?php if (is_admin()): ?>
					<a href="<?= SITE_URL ?>/pages/admin.php" class="nav-link nav-admin">Panel admina</a>
					<a href="<?= SITE_URL ?>/pages/moderation.php" class="nav-link nav-admin">Moderacja<?php
						$pendingCount = (int)DB::fetchOne("SELECT
							(SELECT COUNT(*) FROM pending_images WHERE status='pending') +
							(SELECT COUNT(*) FROM pending_descriptions WHERE status='pending') +
							(SELECT COUNT(*) FROM pending_cars WHERE status='pending') AS cnt"
						)['cnt'];
						if ($pendingCount > 0): ?> <span class="mod-badge-nav"><?= $pendingCount ?></span><?php endif;
					?></a>
				<?php endif; ?>
				<div class="nav-user-group">
					<a href="<?= SITE_URL ?>/pages/profile.php" class="nav-avatar-btn">
						<?php $u = current_user(); ?>
						<span class="nav-avatar-placeholder"><?= strtoupper(substr($u['username'] ?? '?', 0, 1)) ?></span>
						<span class="nav-username"><?= h($u['username'] ?? '') ?></span>
					</a>
					<a href="<?= SITE_URL ?>/pages/logout.php" class="nav-link nav-logout">Wyloguj</a>
				</div>
			<?php else: ?>
				<a href="<?= SITE_URL ?>/pages/login.php" class="nav-link">Logowanie</a>
				<a href="<?= SITE_URL ?>/pages/register.php" class="btn btn-primary btn-sm">Rejestracja</a>
			<?php endif; ?>
		</div>
	</div>
</nav>

<?php
$flash_success = get_flash('success');
$flash_error   = get_flash('error');
$flash_info    = get_flash('info');
?>
<?php if ($flash_success): ?>
	<div class="flash flash-success" role="alert"><?= h($flash_success) ?><button class="flash-close" onclick="this.parentElement.remove()">×</button></div>
<?php endif; ?>
<?php if ($flash_error): ?>
	<div class="flash flash-error" role="alert"><?= h($flash_error) ?><button class="flash-close" onclick="this.parentElement.remove()">×</button></div>
<?php endif; ?>
<?php if ($flash_info): ?>
	<div class="flash flash-info" role="alert"><?= h($flash_info) ?><button class="flash-close" onclick="this.parentElement.remove()">×</button></div>
<?php endif; ?>

<main class="main-content">
