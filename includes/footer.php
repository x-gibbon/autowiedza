<?php
if (!defined('SITE_NAME')) { 
	require_once __DIR__ . '/config.php';
}
if (!function_exists('is_logged_in')) {
	require_once __DIR__ . '/db.php';
	require_once __DIR__ . '/auth.php';
}
?>
</main>

<footer class="footer">
	<div class="footer-inner">
		<div class="footer-brand">
			<a href="<?= SITE_URL ?>/index.php" class="nav-logo"><span class="logo-icon">◎</span>AUTOWIEDZA</a>
			<p>Encyklopedia samochodów — wiedza dla pasjonatów.</p>
		</div>
		<div class="footer-links">
			<h4>Nawigacja</h4>
			<ul>
				<li><a href="<?= SITE_URL ?>/index.php">Samochody</a></li>
				<li><a href="<?= SITE_URL ?>/pages/types.php">Typy</a></li>
				<?php if (is_logged_in()): ?>
					<li><a href="<?= SITE_URL ?>/pages/bookmarks.php">Zakładki</a></li>
					<li><a href="<?= SITE_URL ?>/pages/profile.php">Profil</a></li>
				<?php else: ?>
					<li><a href="<?= SITE_URL ?>/pages/login.php">Logowanie</a></li>
					<li><a href="<?= SITE_URL ?>/pages/register.php">Rejestracja</a></li>
				<?php endif; ?>
			</ul>
		</div>
	</div>
	<div class="footer-bottom">
		<p>&copy; <?= date('Y') ?> AutoWiedza. Projekt zaliczeniowy.</p>
	</div>
</footer>

<div id="toast-container"></div>

<script>
window.SITE_URL     = '<?= SITE_URL ?>';
window.CSRF_TOKEN   = '<?= csrf_token() ?>';
window.IS_LOGGED_IN = <?= is_logged_in() ? 'true' : 'false' ?>;
</script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="<?= SITE_URL ?>/assets/js/main.js?v=<?= @filemtime(__DIR__ . '/../assets/js/main.js') ?: 1 ?>"></script>
</body>
</html>
