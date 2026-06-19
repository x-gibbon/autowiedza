<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) { header('Location: ' . SITE_URL . '/index.php'); exit; }

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!csrf_verify()) {
		$errors[] = 'Nieprawidłowy token bezpieczeństwa.';
	} else {
		$email    = trim($_POST['email'] ?? '');
		$password = $_POST['password'] ?? '';
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Podaj prawidłowy adres e-mail.';
		if (empty($password)) $errors[] = 'Hasło jest wymagane.';
		if (empty($errors)) {
			$user = DB::fetchOne(
				'SELECT id, username, email, password_hash, role FROM users WHERE email = ?',
				[mb_strtolower($email)]
			);
			if (!$user || !password_verify($password, $user['password_hash'])) {
				$errors[] = 'Nieprawidłowy e-mail lub hasło.';
				sleep(1);
			} else {
				login_user($user);
				$redirect = $_SESSION['intended_url'] ?? (SITE_URL . '/index.php');
				unset($_SESSION['intended_url']);
				header('Location: ' . $redirect);
				exit;
			}
		}
	}
}

$page_title = 'Logowanie';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="form-wrap">
	<div class="form-card">
		<h1 class="form-title">Zaloguj się</h1>
		<?php if (!empty($errors)): ?>
			<div class="flash flash-error" style="margin-bottom:16px;border-radius:var(--radius)">
				<?= implode('<br>', array_map('h', $errors)) ?>
			</div>
		<?php endif; ?>
		<form method="POST" data-validate="login" novalidate>
			<?= csrf_field() ?>
			<div class="form-group">
				<label class="form-label" for="email">Adres e-mail</label>
				<input type="email" name="email" id="email" class="form-control"
					value="<?= h($email) ?>" required autocomplete="email" placeholder="twoj@email.pl">
				<span class="form-error"></span>
			</div>
			<div class="form-group">
				<label class="form-label" for="password">Hasło</label>
				<input type="password" name="password" id="password" class="form-control"
					required autocomplete="current-password" placeholder="••••••••">
				<span class="form-error"></span>
			</div>
			<button type="submit" class="btn btn-primary btn-full">Zaloguj się</button>
		</form>
		<p class="form-footer">Nie masz konta? <a href="<?= SITE_URL ?>/pages/register.php">Zarejestruj się</a></p>
	</div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
