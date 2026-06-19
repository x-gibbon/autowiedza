<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

$id = sanitize_int($_GET['id'] ?? null);
if (!$id) { header('Location: ' . SITE_URL . '/index.php'); exit; }

$car = DB::fetchOne(
	"SELECT c.*, t.name AS type_name, t.id AS type_id, u.username AS added_by_name
	 FROM cars c
	 JOIN car_types t ON t.id = c.type_id
	 JOIN users u ON u.id = c.added_by
	 WHERE c.id = ?",
	[$id]
);
if (!$car) { header('Location: ' . SITE_URL . '/index.php'); exit; }

$gallery  = DB::fetchAll('SELECT * FROM car_gallery WHERE car_id = ? ORDER BY sort_order, id', [$id]);
$comments = DB::fetchAll(
	"SELECT cm.*, u.username FROM comments cm JOIN users u ON u.id = cm.user_id
	 WHERE cm.car_id = ? ORDER BY cm.created_at ASC",
	[$id]
);

$isBookmarked = false;
if (is_logged_in()) {
	$bm = DB::fetchOne('SELECT id FROM bookmarks WHERE car_id = ? AND user_id = ?', [$id, current_user_id()]);
	$isBookmarked = (bool)$bm;
}

// Obsługa komentarza
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'comment') {
	require_login();
	csrf_abort();
	$content = trim($_POST['content'] ?? '');
	if (mb_strlen($content) < 2)    $errors[] = 'Komentarz jest za krótki.';
	if (mb_strlen($content) > 3000) $errors[] = 'Komentarz może mieć max 3000 znaków.';
	if (empty($errors)) {
		DB::execute('INSERT INTO comments (car_id, user_id, content) VALUES (?,?,?)',
			[$id, current_user_id(), $content]);
		header('Location: ' . SITE_URL . '/pages/car.php?id=' . $id . '#comments');
		exit;
	}
}

$page_title = $car['make'] . ' ' . $car['model'];
$page_desc  = mb_substr($car['description'] ?? '', 0, 160);
require_once __DIR__ . '/../includes/header.php';
?>

<section class="movie-hero">
	<?php if ($car['main_image']): ?>
		<div class="movie-hero-bg" style="background-image:url('<?= upload_url($car['main_image']) ?>')"></div>
	<?php endif; ?>
	<div class="container">
		<div class="movie-hero-inner">

			<div class="movie-poster-main">
				<?php if ($car['main_image']): ?>
					<img src="<?= upload_url($car['main_image']) ?>" alt="<?= h($car['make'] . ' ' . $car['model']) ?>">
				<?php else: ?>
					<div style="aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;background:var(--bg-3);font-size:4rem;">🚗</div>
				<?php endif; ?>
			</div>

			<div class="movie-info-main">
				<h1 class="movie-title-main"><?= h($car['make'] . ' ' . $car['model']) ?></h1>
				<?php if ($car['variant']): ?>
					<p class="movie-tagline"><?= h($car['variant']) ?></p>
				<?php endif; ?>

				<!-- Parametry techniczne -->
				<div class="car-specs-grid mt-2">
					<?php if ($car['year_from']): ?>
						<div class="spec-item">
							<span class="spec-label">Produkcja</span>
							<span class="spec-value"><?= $car['year_from'] ?><?= $car['year_to'] ? '–' . $car['year_to'] : '– obecnie' ?></span>
						</div>
					<?php endif; ?>
					<div class="spec-item">
						<span class="spec-label">Typ</span>
						<span class="spec-value">
							<a href="<?= SITE_URL ?>/index.php?type=<?= $car['type_id'] ?>" class="movie-card-genre" style="margin:0">
								<?= h($car['type_name']) ?>
							</a>
						</span>
					</div>
					<?php if ($car['engine']): ?>
						<div class="spec-item">
							<span class="spec-label">Silnik</span>
							<span class="spec-value"><?= h($car['engine']) ?></span>
						</div>
					<?php endif; ?>
					<?php if ($car['power_hp']): ?>
						<div class="spec-item">
							<span class="spec-label">Moc</span>
							<span class="spec-value"><?= $car['power_hp'] ?> KM</span>
						</div>
					<?php endif; ?>
					<?php if ($car['torque_nm']): ?>
						<div class="spec-item">
							<span class="spec-label">Moment obr.</span>
							<span class="spec-value"><?= $car['torque_nm'] ?> Nm</span>
						</div>
					<?php endif; ?>
					<?php if ($car['drivetrain']): ?>
						<div class="spec-item">
							<span class="spec-label">Napęd</span>
							<span class="spec-value"><?= h($car['drivetrain']) ?></span>
						</div>
					<?php endif; ?>
					<?php if ($car['transmission']): ?>
						<div class="spec-item">
							<span class="spec-label">Skrzynia</span>
							<span class="spec-value"><?= ['manual'=>'Manualna','automatic'=>'Automatyczna','semi-auto'=>'Semi-auto'][$car['transmission']] ?? $car['transmission'] ?></span>
						</div>
					<?php endif; ?>
					<?php if ($car['body_style']): ?>
						<div class="spec-item">
							<span class="spec-label">Nadwozie</span>
							<span class="spec-value"><?= h($car['body_style']) ?></span>
						</div>
					<?php endif; ?>
					<?php if ($car['seats']): ?>
						<div class="spec-item">
							<span class="spec-label">Miejsca</span>
							<span class="spec-value"><?= $car['seats'] ?></span>
						</div>
					<?php endif; ?>
					<?php if ($car['country']): ?>
						<div class="spec-item">
							<span class="spec-label">Kraj</span>
							<span class="spec-value"><?= h($car['country']) ?></span>
						</div>
					<?php endif; ?>
				</div>

				<div class="movie-actions">
					<?php if (is_logged_in()): ?>
						<button class="btn btn-ghost <?= $isBookmarked ? 'bookmark-active' : '' ?>"
						        id="bookmarkBtn" data-car-id="<?= $id ?>">
							<?= $isBookmarked ? '🔖 W zakładkach' : '🔖 Dodaj do zakładek' ?>
						</button>
						<?php if (is_admin()): ?>
							<a href="<?= SITE_URL ?>/pages/admin.php?tab=edit_car&id=<?= $id ?>" class="btn btn-secondary">✎ Edytuj</a>
							<button class="btn btn-danger" id="deleteCarBtn" data-car-id="<?= $id ?>">Usuń</button>
						<?php endif; ?>
					<?php else: ?>
						<a href="<?= SITE_URL ?>/pages/login.php" class="btn btn-secondary">Zaloguj się, aby dodać zakładkę</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- Proponuj opis -->
<?php if ($car['description']): ?>
<div class="container section">
	<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px">
		<h2 class="section-title" style="margin:0">Historia i opis</h2>
		<?php if (is_logged_in()): ?>
			<button class="btn btn-ghost btn-sm" id="toggleEditDesc">✎ Zaproponuj zmianę</button>
		<?php endif; ?>
	</div>
	<div class="car-description"><?= nl2br(h($car['description'])) ?></div>

	<?php if (is_logged_in()): ?>
		<div id="editDescForm" class="form-card mt-3" style="max-width:720px;display:none">
			<h3 style="font-family:var(--font-head);font-size:1.2rem;margin-bottom:10px">Zaproponuj nowy opis</h3>
			<p class="text-muted" style="font-size:.85rem;margin-bottom:14px">
				Zmiana zostanie opublikowana po zatwierdzeniu przez administratora.
			</p>
			<div class="form-group">
				<textarea id="descContent" class="form-control" rows="7"
				          placeholder="Wpisz nowy opis samochodu (min. 20 znaków)..."
				          maxlength="5000"><?= h($car['description']) ?></textarea>
			</div>
			<div style="display:flex;gap:8px;align-items:center">
				<button class="btn btn-primary btn-sm" id="submitDescBtn">Wyślij propozycję</button>
				<button class="btn btn-ghost btn-sm" id="cancelDesc">Anuluj</button>
				<span id="descMsg" style="font-size:.85rem;display:none"></span>
			</div>
		</div>
	<?php endif; ?>
</div>
<?php elseif (is_logged_in()): ?>
<div class="container section">
	<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px">
		<h2 class="section-title" style="margin:0">Historia i opis</h2>
		<button class="btn btn-ghost btn-sm" id="toggleEditDesc">+ Dodaj opis</button>
	</div>
	<p class="text-muted">Brak opisu. Znasz ten samochód? Zaproponuj opis!</p>
	<div id="editDescForm" class="form-card mt-3" style="max-width:720px;display:none">
		<h3 style="font-family:var(--font-head);font-size:1.2rem;margin-bottom:10px">Zaproponuj opis</h3>
		<div class="form-group">
			<textarea id="descContent" class="form-control" rows="7"
			          placeholder="Wpisz opis samochodu (min. 20 znaków)..."
			          maxlength="5000"></textarea>
		</div>
		<div style="display:flex;gap:8px;align-items:center">
			<button class="btn btn-primary btn-sm" id="submitDescBtn">Wyślij propozycję</button>
			<button class="btn btn-ghost btn-sm" id="cancelDesc">Anuluj</button>
			<span id="descMsg" style="font-size:.85rem;display:none"></span>
		</div>
	</div>
</div>
<?php endif; ?>


<!-- Galeria -->
<div class="container section">
	<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px">
		<h2 class="section-title" style="margin:0">Galeria <span><?= count($gallery) ?></span></h2>
		<?php if (is_logged_in()): ?>
			<button class="btn btn-ghost btn-sm" id="toggleAddPhoto">+ Dodaj zdjęcie</button>
		<?php endif; ?>
	</div>

	<!-- Formularz dodawania zdjęcia -->
	<?php if (is_logged_in()): ?>
		<div id="addPhotoForm" class="form-card mb-3" style="max-width:540px;display:none">
			<h3 style="font-family:var(--font-head);font-size:1.2rem;margin-bottom:14px">Prześlij zdjęcie</h3>
			<p class="text-muted" style="font-size:.85rem;margin-bottom:14px">
				Zdjęcie pojawi się w galerii po zatwierdzeniu przez administratora.
			</p>
			<div class="form-group">
				<label class="form-label">Zdjęcie *</label>
				<label class="file-label">
					<span>🖼️</span>
					<span class="file-label-text">Wybierz plik (JPEG/PNG/WebP, max 5 MB)</span>
					<input type="file" id="photoFile" name="image" accept="image/jpeg,image/png,image/webp"
					       data-preview="photoPreview">
				</label>
				<div class="img-preview" id="photoPreview"><img src="" alt="Podgląd"></div>
			</div>
			<div class="form-group">
				<label class="form-label" for="photoCaption">Podpis (opcjonalnie)</label>
				<input type="text" id="photoCaption" class="form-control" maxlength="200"
				       placeholder="np. Silnik po modyfikacjach">
			</div>
			<div style="display:flex;gap:8px">
				<button class="btn btn-primary btn-sm" id="submitPhotoBtn">Wyślij</button>
				<button class="btn btn-ghost btn-sm" id="cancelPhoto">Anuluj</button>
			</div>
			<p id="photoMsg" style="margin-top:10px;font-size:.85rem;display:none"></p>
		</div>
	<?php endif; ?>

	<?php if (!empty($gallery)): ?>
		<div class="car-gallery">
			<?php foreach ($gallery as $img): ?>
				<a href="<?= upload_url($img['image_path']) ?>" target="_blank" class="gallery-thumb">
					<img src="<?= upload_url($img['image_path']) ?>"
					     alt="<?= h($img['caption'] ?? $car['make'] . ' ' . $car['model']) ?>"
					     loading="lazy">
					<?php if ($img['caption']): ?>
						<span class="gallery-caption"><?= h($img['caption']) ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	<?php else: ?>
		<p class="text-muted">Galeria jest pusta. <?= is_logged_in() ? 'Bądź pierwszy i prześlij zdjęcie!' : '' ?></p>
	<?php endif; ?>
</div>

<!-- Komentarze -->
<div class="container section" id="comments">
	<h2 class="section-title">Komentarze <span><?= count($comments) ?></span></h2>

	<?php if (is_logged_in()): ?>
		<div class="form-card mb-3" style="max-width:640px">
			<h3 style="font-family:var(--font-head);font-size:1.3rem;margin-bottom:14px">Dodaj komentarz</h3>
			<?php if (!empty($errors)): ?>
				<div class="flash flash-error" style="margin-bottom:12px">
					<?= implode('<br>', array_map('h', $errors)) ?>
				</div>
			<?php endif; ?>
			<form method="POST" data-validate="comment">
				<?= csrf_field() ?>
				<input type="hidden" name="action" value="comment">
				<div class="form-group">
					<textarea name="content" class="form-control" rows="4" required
					          placeholder="Podziel się opinią o tym samochodzie..."
					          maxlength="3000"></textarea>
					<span class="form-error"></span>
				</div>
				<button type="submit" class="btn btn-primary">Dodaj komentarz</button>
			</form>
		</div>
	<?php endif; ?>

	<?php if (empty($comments)): ?>
		<div class="empty-state" style="padding:30px 0">
			<p class="text-muted">Brak komentarzy. Bądź pierwszy!</p>
		</div>
	<?php else: ?>
		<div class="reviews-list">
			<?php foreach ($comments as $cm): ?>
				<div class="review-card">
					<div class="review-header">
						<div class="review-avatar-ph"><?= strtoupper(substr($cm['username'], 0, 1)) ?></div>
						<span class="review-user"><?= h($cm['username']) ?></span>
						<span class="review-date"><?= date('d.m.Y H:i', strtotime($cm['created_at'])) ?></span>
						<?php if (is_admin() || (is_logged_in() && $cm['user_id'] == current_user_id())): ?>
							<button class="review-delete comment-delete" data-comment-id="<?= $cm['id'] ?>">Usuń</button>
						<?php endif; ?>
					</div>
					<p class="review-text"><?= nl2br(h($cm['content'])) ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
$(function () {
	var CAR_ID = <?= (int)$id ?>;

	// Zakładka
	$('#bookmarkBtn').on('click', function () {
		var $btn = $(this);
		$.post(getSiteUrl() + '/ajax/bookmark.php', { car_id: CAR_ID, csrf_token: getCsrfToken() },
			function (res) {
				if (res.success) {
					if (res.added) {
						$btn.addClass('bookmark-active').html('🔖 W zakładkach');
					} else {
						$btn.removeClass('bookmark-active').html('🔖 Dodaj do zakładek');
					}
				}
			}, 'json');
	});

	// Usuń samochód
	$('#deleteCarBtn').on('click', function () {
		if (!confirm('Czy na pewno chcesz usunąć ten samochód?')) return;
		$.post(getSiteUrl() + '/ajax/delete_car.php', { car_id: CAR_ID, csrf_token: getCsrfToken() },
			function (res) {
				if (res.success) window.location = getSiteUrl() + '/index.php';
				else showToast(res.message || 'Błąd.', 'error');
			}, 'json');
	});

	// Toggle formularza zdjęcia
	$('#toggleAddPhoto').on('click', function () {
		$('#addPhotoForm').slideToggle(200);
	});
	$('#cancelPhoto').on('click', function () {
		$('#addPhotoForm').slideUp(200);
	});

	// Wyślij zdjęcie
	$('#submitPhotoBtn').on('click', function () {
		var file = $('#photoFile')[0].files[0];
		if (!file) { showMsg('#photoMsg', 'Wybierz plik.', 'error'); return; }
		var fd = new FormData();
		fd.append('image',      file);
		fd.append('car_id',     CAR_ID);
		fd.append('caption',    $('#photoCaption').val());
		fd.append('csrf_token', getCsrfToken());
		var $btn = $(this).addClass('btn-loading').prop('disabled', true);
		$.ajax({
			url:         getSiteUrl() + '/ajax/submit_image.php',
			method:      'POST',
			data:        fd,
			processData: false,
			contentType: false,
			dataType:    'json'
		}).done(function (res) {
			if (res.success) {
				showMsg('#photoMsg', res.message, 'success');
				$('#photoFile').val('');
				$('#photoCaption').val('');
				$('#photoPreview').hide();
			} else {
				showMsg('#photoMsg', res.message, 'error');
			}
		}).fail(function () {
			showMsg('#photoMsg', 'Błąd sieci.', 'error');
		}).always(function () {
			$btn.removeClass('btn-loading').prop('disabled', false);
		});
	});

	// Toggle formularza opisu
	$('#toggleEditDesc').on('click', function () {
		$('#editDescForm').slideToggle(200);
	});
	$('#cancelDesc').on('click', function () {
		$('#editDescForm').slideUp(200);
	});

	// Wyślij propozycję opisu
	$('#submitDescBtn').on('click', function () {
		var desc = $('#descContent').val().trim();
		if (desc.length < 20) { showMsg('#descMsg', 'Opis jest za krótki (min. 20 znaków).', 'error'); return; }
		var $btn = $(this).addClass('btn-loading').prop('disabled', true);
		$.post(getSiteUrl() + '/ajax/submit_description.php', {
			car_id:      CAR_ID,
			description: desc,
			csrf_token:  getCsrfToken()
		}, function (res) {
			if (res.success) {
				showMsg('#descMsg', res.message, 'success');
				$('#editDescForm').slideUp(400);
			} else {
				showMsg('#descMsg', res.message, 'error');
			}
		}, 'json').fail(function () {
			showMsg('#descMsg', 'Błąd sieci.', 'error');
		}).always(function () {
			$btn.removeClass('btn-loading').prop('disabled', false);
		});
	});

	function showMsg(selector, msg, type) {
		var $el = $(selector);
		$el.text(msg)
		   .css('color', type === 'success' ? 'var(--success)' : 'var(--error)')
		   .show();
	}

	// Usuń komentarz
	$(document).on('click', '.comment-delete', function () {
		if (!confirm('Usunąć komentarz?')) return;
		var $btn = $(this);
		$.post(getSiteUrl() + '/ajax/delete_comment.php', {
			comment_id: $btn.data('comment-id'), csrf_token: getCsrfToken()
		}, function (res) {
			if (res.success) $btn.closest('.review-card').slideUp(250, function () { $(this).remove(); });
			else showToast(res.message || 'Błąd.', 'error');
		}, 'json');
	});
});
</script>
