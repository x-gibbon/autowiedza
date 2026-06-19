<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

require_login();

$page_title = 'Moje zakładki';

$bookmarks = DB::fetchAll(
	"SELECT b.id AS bm_id, b.added_at,
	        c.id AS car_id, c.make, c.model, c.variant, c.year_from, c.year_to,
	        c.main_image, c.power_hp, t.name AS type_name
	 FROM bookmarks b
	 JOIN cars c ON c.id = b.car_id
	 JOIN car_types t ON t.id = c.type_id
	 WHERE b.user_id = ?
	 ORDER BY b.added_at DESC",
	[current_user_id()]
);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container section">
	<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:24px">
		<h1 class="section-title" style="margin:0">Moje <span>zakładki</span></h1>
		<span class="text-muted" style="font-size:.9rem">
			<?= count($bookmarks) ?> <?= count($bookmarks) === 1 ? 'samochód' : 'samochodów' ?>
		</span>
	</div>

	<?php if (empty($bookmarks)): ?>
		<div class="empty-state">
			<h3>Brak zakładek</h3>
			<p>Dodaj samochody do zakładek ze stron ich szczegółów.</p>
			<a href="<?= SITE_URL ?>/index.php" class="btn btn-primary mt-2">Przeglądaj samochody</a>
		</div>
	<?php else: ?>
		<div class="watchlist-cards">
			<?php foreach ($bookmarks as $b): ?>
				<div class="wl-card">
					<a href="<?= SITE_URL ?>/pages/car.php?id=<?= $b['car_id'] ?>" class="wl-card-poster">
						<?php if ($b['main_image']): ?>
							<img src="<?= upload_url($b['main_image']) ?>"
							     alt="<?= h($b['make'].' '.$b['model']) ?>" loading="lazy">
						<?php else: ?>
							<div class="movie-no-poster" style="height:100%">🚗</div>
						<?php endif; ?>
					</a>
					<div class="wl-card-body">
						<a href="<?= SITE_URL ?>/pages/car.php?id=<?= $b['car_id'] ?>" class="wl-card-title">
							<?= h($b['make'] . ' ' . $b['model']) ?>
							<?php if ($b['variant']): ?>
								<span style="font-weight:400;font-size:.85em"> <?= h($b['variant']) ?></span>
							<?php endif; ?>
						</a>
						<div class="wl-card-meta">
							<span><?= $b['year_from'] ?><?= $b['year_to'] ? '–'.$b['year_to'] : '– obecnie' ?></span>
							<a href="<?= SITE_URL ?>/index.php?type=<?= $b['car_id'] ?>"
							   class="movie-card-genre" style="margin:0"><?= h($b['type_name']) ?></a>
							<?php if ($b['power_hp']): ?>
								<span class="text-accent">⚡ <?= $b['power_hp'] ?> KM</span>
							<?php endif; ?>
						</div>
						<div style="margin-top:10px">
							<button class="btn btn-danger btn-sm bm-remove-btn" data-car-id="<?= $b['car_id'] ?>">
								Usuń zakładkę
							</button>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
$(function () {
	$(document).on('click', '.bm-remove-btn', function () {
		var $btn  = $(this);
		var carId = $btn.data('car-id');
		$.post(getSiteUrl() + '/ajax/bookmark.php', {
			car_id: carId, action: 'remove', csrf_token: getCsrfToken()
		}, function (res) {
			if (res.success) {
				$btn.closest('.wl-card').slideUp(250, function () { $(this).remove(); });
			} else {
				showToast(res.message || 'Błąd.', 'error');
			}
		}, 'json');
	});
});
</script>
