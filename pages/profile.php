<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$errors = [];
$tab    = in_array($_GET['tab'] ?? '', ['comments', 'bookmarks', 'settings']) ? $_GET['tab'] : 'comments';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_abort();
	$action = $_POST['action'] ?? '';

	if ($action === 'update_profile') {
		$bio = trim($_POST['bio'] ?? '');
		if (mb_strlen($bio) > 500) $errors[] = 'Bio może mieć max 500 znaków.';
		if (empty($errors)) {
			DB::execute('UPDATE users SET bio=? WHERE id=?', [$bio ?: null, current_user_id()]);
			flash('success', 'Profil zaktualizowany.');
			header('Location: ' . SITE_URL . '/pages/profile.php?tab=settings');
			exit;
		}
	}

	if ($action === 'change_password') {
		$current = $_POST['current_password'] ?? '';
		$newpw   = $_POST['new_password'] ?? '';
		$confirm = $_POST['confirm_password'] ?? '';
		$full    = DB::fetchOne('SELECT password_hash FROM users WHERE id=?', [current_user_id()]);
		if (!password_verify($current, $full['password_hash'])) $errors[] = 'Aktualne hasło jest nieprawidłowe.';
		if (mb_strlen($newpw) < 8 || !preg_match('/[A-Z]/', $newpw) || !preg_match('/[0-9]/', $newpw))
			$errors[] = 'Nowe hasło: min. 8 znaków, wielka litera, cyfra.';
		if ($newpw !== $confirm) $errors[] = 'Hasła nie są zgodne.';
		if (empty($errors)) {
			DB::execute('UPDATE users SET password_hash=? WHERE id=?',
				[password_hash($newpw, PASSWORD_BCRYPT, ['cost' => 10]), current_user_id()]);
			flash('success', 'Hasło zostało zmienione.');
			header('Location: ' . SITE_URL . '/pages/profile.php?tab=settings');
			exit;
		}
		$tab = 'settings';
	}
}

$user = DB::fetchOne('SELECT * FROM users WHERE id=?', [current_user_id()]);

$comments = DB::fetchAll(
	"SELECT cm.*, c.make, c.model, c.id AS car_id
	 FROM comments cm JOIN cars c ON c.id = cm.car_id
	 WHERE cm.user_id = ? ORDER BY cm.created_at DESC",
	[current_user_id()]
);

$bookmarks = DB::fetchAll(
	"SELECT b.*, c.make, c.model, c.variant, c.year_from, c.year_to,
	        c.main_image, c.id AS car_id, t.name AS type_name
	 FROM bookmarks b
	 JOIN cars c ON c.id = b.car_id
	 JOIN car_types t ON t.id = c.type_id
	 WHERE b.user_id = ? ORDER BY b.added_at DESC",
	[current_user_id()]
);

$page_title = 'Mój profil';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container section">
	<div class="profile-header">
		<div class="profile-avatar-ph"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
		<div>
			<h1 style="font-family:var(--font-head);font-size:2rem"><?= h($user['username']) ?></h1>
			<p class="text-muted"><?= $user['role'] === 'admin' ? 'Administrator' : 'Użytkownik' ?></p>
			<?php if ($user['bio']): ?>
				<p style="margin-top:8px;color:var(--text-muted)"><?= h($user['bio']) ?></p>
			<?php endif; ?>
			<p class="text-muted" style="font-size:.8rem;margin-top:4px">
				Dołączył/a: <?= date('d.m.Y', strtotime($user['created_at'])) ?>
			</p>
		</div>
	</div>

	<div class="stats-row mb-3">
		<div class="stat-badge">
			<div class="stat-num"><?= count($comments) ?></div>
			<div class="stat-label">Komentarzy</div>
		</div>
		<div class="stat-badge">
			<div class="stat-num"><?= count($bookmarks) ?></div>
			<div class="stat-label">Zakładek</div>
		</div>
	</div>

	<div class="tabs-container">
		<div class="tabs">
			<button class="tab-btn <?= $tab==='comments'  ? 'active':'' ?>" data-tab="tab-comments">Moje komentarze</button>
			<button class="tab-btn <?= $tab==='bookmarks' ? 'active':'' ?>" data-tab="tab-bookmarks">Zakładki</button>
			<button class="tab-btn <?= $tab==='settings'  ? 'active':'' ?>" data-tab="tab-settings">Ustawienia</button>
		</div>

		<!-- Komentarze -->
		<div id="tab-comments" class="tab-pane <?= $tab==='comments' ? 'active':'' ?>">
			<?php if (empty($comments)): ?>
				<div class="empty-state"><p class="text-muted">Nie dodałeś/aś jeszcze żadnego komentarza.</p></div>
			<?php else: ?>
				<div class="reviews-list mt-2">
					<?php foreach ($comments as $cm): ?>
						<div class="review-card">
							<div class="review-header">
								<a href="<?= SITE_URL ?>/pages/car.php?id=<?= $cm['car_id'] ?>"
								   class="review-user"><?= h($cm['make'] . ' ' . $cm['model']) ?></a>
								<span class="review-date"><?= date('d.m.Y', strtotime($cm['created_at'])) ?></span>
							</div>
							<p class="review-text"><?= h(mb_substr($cm['content'], 0, 200)) ?><?= mb_strlen($cm['content']) > 200 ? '…' : '' ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<!-- Zakładki -->
		<div id="tab-bookmarks" class="tab-pane <?= $tab==='bookmarks' ? 'active':'' ?>">
			<?php if (empty($bookmarks)): ?>
				<div class="empty-state"><p class="text-muted">Twoja lista zakładek jest pusta.</p></div>
			<?php else: ?>
				<div class="movies-grid mt-2">
					<?php foreach ($bookmarks as $b): ?>
						<a href="<?= SITE_URL ?>/pages/car.php?id=<?= $b['car_id'] ?>" class="movie-card">
							<div class="movie-card-poster">
								<?php if ($b['main_image']): ?>
									<img src="<?= upload_url($b['main_image']) ?>"
									     alt="<?= h($b['make'].' '.$b['model']) ?>" loading="lazy">
								<?php else: ?>
									<div class="movie-no-poster">🚗</div>
								<?php endif; ?>
							</div>
							<div class="movie-card-body">
								<div class="movie-card-title"><?= h($b['make'] . ' ' . $b['model']) ?></div>
								<div class="movie-card-meta"><?= $b['year_from'] ?><?= $b['year_to'] ? '–'.$b['year_to'] : '– obecnie' ?></div>
								<div class="movie-card-genre"><?= h($b['type_name']) ?></div>
							</div>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<!-- Ustawienia -->
		<div id="tab-settings" class="tab-pane <?= $tab==='settings' ? 'active':'' ?>">
			<?php if (!empty($errors)): ?>
				<div class="flash flash-error" style="margin:16px 0;border-radius:var(--radius)">
					<?= implode('<br>', array_map('h', $errors)) ?>
				</div>
			<?php endif; ?>
			<div style="display:grid;gap:24px;max-width:540px;padding-top:16px">
				<div class="form-card">
					<h3 style="font-family:var(--font-head);font-size:1.3rem;margin-bottom:16px">Edytuj profil</h3>
					<form method="POST" data-validate="profile">
						<?= csrf_field() ?>
						<input type="hidden" name="action" value="update_profile">
						<div class="form-group">
							<label class="form-label" for="bio">Bio</label>
							<textarea name="bio" id="bio" class="form-control" maxlength="500"
								placeholder="Kilka słów o sobie..."><?= h($user['bio'] ?? '') ?></textarea>
						</div>
						<button type="submit" class="btn btn-primary">Zapisz zmiany</button>
					</form>
				</div>
				<div class="form-card">
					<h3 style="font-family:var(--font-head);font-size:1.3rem;margin-bottom:16px">Zmień hasło</h3>
					<form method="POST" data-validate="change_password">
						<?= csrf_field() ?>
						<input type="hidden" name="action" value="change_password">
						<div class="form-group">
							<label class="form-label">Aktualne hasło</label>
							<input type="password" name="current_password" class="form-control" required>
							<span class="form-error"></span>
						</div>
						<div class="form-group">
							<label class="form-label">Nowe hasło</label>
							<input type="password" name="new_password" id="password" class="form-control" required minlength="8">
							<span class="form-error"></span>
						</div>
						<div class="form-group">
							<label class="form-label">Potwierdź nowe hasło</label>
							<input type="password" name="confirm_password" id="password_confirm" class="form-control" required>
							<span class="form-error"></span>
						</div>
						<button type="submit" class="btn btn-secondary">Zmień hasło</button>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
