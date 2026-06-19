<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) { header('Location: ' . SITE_URL . '/index.php'); exit; }

$errors   = [];
$formData = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!csrf_verify()) {
		$errors[] = 'Nieprawidłowy token bezpieczeństwa.';
	} else {
		$username = trim($_POST['username'] ?? '');
		$email    = mb_strtolower(trim($_POST['email'] ?? ''));
		$password = $_POST['password'] ?? '';
		$confirm  = $_POST['password_confirm'] ?? '';
		$formData = ['username' => $username, 'email' => $email];

		if (mb_strlen($username) < 3 || mb_strlen($username) > 50)
			$errors[] = 'Nazwa użytkownika musi mieć 3–50 znaków.';
		elseif (!preg_match('/^[a-zA-Z0-9_\-\.]+$/', $username))
			$errors[] = 'Nazwa może zawierać tylko litery, cyfry, _, -, .';

		if (!filter_var($email, FILTER_VALIDATE_EMAIL))
			$errors[] = 'Podaj prawidłowy adres e-mail.';

		if (mb_strlen($password) < 8)
			$errors[] = 'Hasło musi mieć minimum 8 znaków.';
		elseif (!preg_match('/[A-Z]/', $password))
			$errors[] = 'Hasło musi zawierać wielką literę.';
		elseif (!preg_match('/[0-9]/', $password))
			$errors[] = 'Hasło musi zawierać cyfrę.';

		if ($password !== $confirm) $errors[] = 'Hasła nie są zgodne.';

		if (empty($errors)) {
			$existing = DB::fetchOne('SELECT id FROM users WHERE email = ? OR username = ?', [$email, $username]);
			if ($existing) $errors[] = 'Konto z podanym e-mailem lub nazwą już istnieje.';
		}

		if (empty($errors)) {
			$hash  = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
			$newId = DB::insert(
				'INSERT INTO users (username, email, password_hash, role) VALUES (?,?,?,?)',
				[$username, $email, $hash, 'user']
			);
			login_user(DB::fetchOne('SELECT * FROM users WHERE id = ?', [$newId]));
			flash('success', 'Witaj, ' . $username . '! Konto zostało utworzone.');
			header('Location: ' . SITE_URL . '/index.php');
			exit;
		}
	}
}

$page_title = 'Rejestracja';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="form-wrap">
	<div class="form-card">
		<h1 class="form-title">Dołącz do AutoWiedzy</h1>
		<?php if (!empty($errors)): ?>
			<div class="flash flash-error" style="margin-bottom:16px;border-radius:var(--radius)">
				<?= implode('<br>', array_map('h', $errors)) ?>
			</div>
		<?php endif; ?>
		<form method="POST" data-validate="register" novalidate>
			<?= csrf_field() ?>
			<div class="form-group">
				<label class="form-label" for="username">Nazwa użytkownika</label>
				<input type="text" name="username" id="username" class="form-control"
					value="<?= h($formData['username']) ?>" required minlength="3" maxlength="50"
					autocomplete="username" placeholder="motoryzacja99">
				<span class="form-error"></span>
			</div>
			<div class="form-group">
				<label class="form-label" for="email">Adres e-mail</label>
				<input type="email" name="email" id="email" class="form-control"
					value="<?= h($formData['email']) ?>" required autocomplete="email" placeholder="twoj@email.pl">
				<span class="form-error"></span>
			</div>
			<div class="form-group">
				<label class="form-label" for="password">Hasło</label>
				<input type="password" name="password" id="password" class="form-control"
					required minlength="8" autocomplete="new-password"
					placeholder="Min. 8 znaków, wielka litera i cyfra">
				<span class="form-error"></span>
			</div>
			<div class="form-group">
				<label class="form-label" for="password_confirm">Powtórz hasło</label>
				<input type="password" name="password_confirm" id="password_confirm" class="form-control"
					required autocomplete="new-password" placeholder="••••••••">
				<span class="form-error"></span>
			</div>
			<button type="submit" class="btn btn-primary btn-full">Utwórz konto</button>
		</form>
		<p class="form-footer">Masz już konto? <a href="<?= SITE_URL ?>/pages/login.php">Zaloguj się</a></p>
	</div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
