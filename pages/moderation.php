<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

require_admin();

$tab = in_array($_GET['tab'] ?? '', ['images','descriptions','cars']) ? $_GET['tab'] : 'images';

$pendingImages = DB::fetchAll(
	"SELECT pi.*, u.username, c.make, c.model, c.id AS car_id
	 FROM pending_images pi
	 JOIN users u ON u.id = pi.user_id
	 JOIN cars c ON c.id = pi.car_id
	 WHERE pi.status = 'pending'
	 ORDER BY pi.submitted_at ASC"
);

$pendingDescs = DB::fetchAll(
	"SELECT pd.*, u.username, c.make, c.model, c.id AS car_id, c.description AS current_desc
	 FROM pending_descriptions pd
	 JOIN users u ON u.id = pd.user_id
	 JOIN cars c ON c.id = pd.car_id
	 WHERE pd.status = 'pending'
	 ORDER BY pd.submitted_at ASC"
);

$pendingCars = DB::fetchAll(
	"SELECT pc.*, u.username, t.name AS type_name
	 FROM pending_cars pc
	 JOIN users u ON u.id = pc.user_id
	 JOIN car_types t ON t.id = pc.type_id
	 WHERE pc.status = 'pending'
	 ORDER BY pc.submitted_at ASC"
);

$page_title = 'Moderacja';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container section">
	<h1 class="section-title">Moderacja <span>treści</span></h1>

	<div class="stats-row mb-3">
		<div class="stat-badge">
			<div class="stat-num" id="count-images"><?= count($pendingImages) ?></div>
			<div class="stat-label">Zdjęć do oceny</div>
		</div>
		<div class="stat-badge">
			<div class="stat-num" id="count-descs"><?= count($pendingDescs) ?></div>
			<div class="stat-label">Opisów do oceny</div>
		</div>
		<div class="stat-badge">
			<div class="stat-num" id="count-cars"><?= count($pendingCars) ?></div>
			<div class="stat-label">Samochodów do oceny</div>
		</div>
	</div>

	<div class="tabs-container">
		<div class="tabs">
			<button class="tab-btn <?= $tab==='images'       ? 'active':'' ?>" data-tab="tab-images">
				Zdjęcia <?php if (count($pendingImages)): ?>
					<span class="mod-badge" id="badge-images"><?= count($pendingImages) ?></span>
				<?php endif; ?>
			</button>
			<button class="tab-btn <?= $tab==='descriptions' ? 'active':'' ?>" data-tab="tab-descs">
				Opisy <?php if (count($pendingDescs)): ?>
					<span class="mod-badge" id="badge-descs"><?= count($pendingDescs) ?></span>
				<?php endif; ?>
			</button>
			<button class="tab-btn <?= $tab==='cars'         ? 'active':'' ?>" data-tab="tab-cars">
				Samochody <?php if (count($pendingCars)): ?>
					<span class="mod-badge" id="badge-cars"><?= count($pendingCars) ?></span>
				<?php endif; ?>
			</button>
		</div>

		<!-- Zdjęcia -->
		<div id="tab-images" class="tab-pane <?= $tab==='images' ? 'active':'' ?>">
			<?php if (empty($pendingImages)): ?>
				<div class="empty-state"><p class="text-muted">Brak zdjęć oczekujących na moderację.</p></div>
			<?php else: ?>
				<div class="mod-grid">
					<?php foreach ($pendingImages as $img): ?>
						<div class="mod-card" id="img-<?= $img['id'] ?>">
							<a href="<?= upload_url($img['image_path']) ?>" target="_blank" class="mod-img-wrap">
								<img src="<?= upload_url($img['image_path']) ?>" alt="Podgląd">
							</a>
							<div class="mod-card-body">
								<div class="mod-meta">
									<a href="<?= SITE_URL ?>/pages/car.php?id=<?= $img['car_id'] ?>" class="mod-car-link">
										<?= h($img['make'] . ' ' . $img['model']) ?>
									</a>
									<span class="text-muted">od <strong><?= h($img['username']) ?></strong></span>
									<span class="text-muted" style="font-size:.78rem">
										<?= date('d.m.Y H:i', strtotime($img['submitted_at'])) ?>
									</span>
								</div>
								<?php if ($img['caption']): ?>
									<p class="mod-caption"><?= h($img['caption']) ?></p>
								<?php endif; ?>
								<div class="mod-actions">
									<button class="btn btn-primary btn-sm mod-btn"
									        data-action="approve_image" data-id="<?= $img['id'] ?>"
									        data-target="img-<?= $img['id'] ?>"
									        data-counter="images">
										Zatwierdź
									</button>
									<button class="btn btn-danger btn-sm mod-btn"
									        data-action="reject_image" data-id="<?= $img['id'] ?>"
									        data-target="img-<?= $img['id'] ?>"
									        data-counter="images"
									        data-confirm="Odrzucić i usunąć zdjęcie?">
										Odrzuć
									</button>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<!-- Opisy -->
		<div id="tab-descs" class="tab-pane <?= $tab==='descriptions' ? 'active':'' ?>">
			<?php if (empty($pendingDescs)): ?>
				<div class="empty-state"><p class="text-muted">Brak opisów oczekujących na moderację.</p></div>
			<?php else: ?>
				<div style="display:flex;flex-direction:column;gap:20px;margin-top:16px">
					<?php foreach ($pendingDescs as $d): ?>
						<div class="mod-desc-card" id="desc-<?= $d['id'] ?>">
							<div class="mod-desc-header">
								<a href="<?= SITE_URL ?>/pages/car.php?id=<?= $d['car_id'] ?>" class="mod-car-link">
									<?= h($d['make'] . ' ' . $d['model']) ?>
								</a>
								<span class="text-muted">od <strong><?= h($d['username']) ?></strong></span>
								<span class="text-muted" style="font-size:.78rem">
									<?= date('d.m.Y H:i', strtotime($d['submitted_at'])) ?>
								</span>
							</div>
							<div class="mod-desc-compare">
								<div class="mod-desc-col">
									<div class="mod-desc-label">Aktualny opis</div>
									<div class="mod-desc-text">
										<?= $d['current_desc']
											? nl2br(h($d['current_desc']))
											: '<em class="text-muted">Brak opisu</em>' ?>
									</div>
								</div>
								<div class="mod-desc-col mod-desc-new">
									<div class="mod-desc-label">Proponowany opis</div>
									<div class="mod-desc-text"><?= nl2br(h($d['description'])) ?></div>
								</div>
							</div>
							<div class="mod-actions" style="margin-top:12px">
								<button class="btn btn-primary btn-sm mod-btn"
								        data-action="approve_description" data-id="<?= $d['id'] ?>"
								        data-target="desc-<?= $d['id'] ?>"
								        data-counter="descs">
									Zatwierdź
								</button>
								<button class="btn btn-danger btn-sm mod-btn"
								        data-action="reject_description" data-id="<?= $d['id'] ?>"
								        data-target="desc-<?= $d['id'] ?>"
								        data-counter="descs">
									Odrzuć
								</button>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<!-- Samochody -->
		<div id="tab-cars" class="tab-pane <?= $tab==='cars' ? 'active':'' ?>">
			<?php if (empty($pendingCars)): ?>
				<div class="empty-state"><p class="text-muted">Brak propozycji samochodów oczekujących na moderację.</p></div>
			<?php else: ?>
				<div style="display:flex;flex-direction:column;gap:20px;margin-top:16px">
					<?php foreach ($pendingCars as $pc): ?>
						<div class="mod-desc-card" id="car-<?= $pc['id'] ?>">
							<div class="mod-desc-header">
								<strong style="font-family:var(--font-head);font-size:1.2rem">
									<?= h($pc['make'] . ' ' . $pc['model']) ?>
									<?php if ($pc['variant']): ?>
										<span style="font-weight:400"> <?= h($pc['variant']) ?></span>
									<?php endif; ?>
								</strong>
								<span class="text-muted">od <strong><?= h($pc['username']) ?></strong></span>
								<span class="text-muted" style="font-size:.78rem">
									<?= date('d.m.Y H:i', strtotime($pc['submitted_at'])) ?>
								</span>
							</div>

							<div class="car-specs-grid" style="margin:12px 0">
								<?php
								$specs = [
									'Typ'      => $pc['type_name'],
									'Lata'     => $pc['year_from'] . ($pc['year_to'] ? '–'.$pc['year_to'] : '– obecnie'),
									'Kraj'     => $pc['country'],
									'Silnik'   => $pc['engine'],
									'Moc'      => $pc['power_hp']  ? $pc['power_hp'].' KM'  : null,
									'Moment'   => $pc['torque_nm'] ? $pc['torque_nm'].' Nm' : null,
									'Napęd'    => $pc['drivetrain'],
									'Skrzynia' => ['manual'=>'Manualna','automatic'=>'Automatyczna','semi-auto'=>'Semi-auto'][$pc['transmission']] ?? $pc['transmission'],
									'Nadwozie' => $pc['body_style'],
									'Miejsca'  => $pc['seats'],
								];
								foreach ($specs as $label => $val):
									if (!$val) continue;
								?>
									<div class="spec-item">
										<span class="spec-label"><?= $label ?></span>
										<span class="spec-value"><?= h((string)$val) ?></span>
									</div>
								<?php endforeach; ?>
							</div>

							<?php if ($pc['description']): ?>
								<div class="mod-desc-text" style="margin-bottom:12px">
									<?= nl2br(h($pc['description'])) ?>
								</div>
							<?php endif; ?>

							<?php if (!empty($pc['image_path'])): ?>
								<div style="margin-bottom:14px">
									<p style="font-size:.78rem;color:var(--text-muted);margin:0 0 6px">
										Zdjęcie dołączone przez użytkownika:
									</p>
									<a href="<?= upload_url($pc['image_path']) ?>" target="_blank" class="mod-img-wrap">
										<img src="<?= upload_url($pc['image_path']) ?>" alt="Pogląd zdjęcia">
									</a>
								</div>
							<?php endif; ?>

							<div class="mod-actions">
								<button class="btn btn-primary btn-sm mod-btn"
								        data-action="approve_car" data-id="<?= $pc['id'] ?>"
								        data-target="car-<?= $pc['id'] ?>"
								        data-counter="cars">
									Dodaj do bazy
								</button>
								<button class="btn btn-danger btn-sm mod-btn"
								        data-action="reject_car" data-id="<?= $pc['id'] ?>"
								        data-target="car-<?= $pc['id'] ?>"
								        data-counter="cars">
									Odrzuć
								</button>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
$(function () {

	$(document).on('click', '.mod-btn', function () {
		var $btn    = $(this);
		var action  = $btn.data('action');
		var id      = $btn.data('id');
		var target  = $btn.data('target');
		var counter = $btn.data('counter');
		var confirm_msg = $btn.data('confirm');

		if (confirm_msg && !confirm(confirm_msg)) return;

		$btn.addClass('btn-loading').prop('disabled', true);
		$btn.siblings('.mod-btn').prop('disabled', true);

		$.ajax({
			url:      getSiteUrl() + '/ajax/moderate.php',
			method:   'POST',
			data:     { action: action, id: id, csrf_token: getCsrfToken() },
			dataType: 'json'
		}).done(function (res) {
			if (res.success) {
				// Usuń kartę z animacją
				$('#' + target).slideUp(300, function () {
					$(this).remove();
					// Zaktualizuj liczniki
					updateCounter(counter);
				});
			} else {
				showToast(res.message || 'Błąd.', 'error');
				$btn.removeClass('btn-loading').prop('disabled', false);
				$btn.siblings('.mod-btn').prop('disabled', false);
			}
		}).fail(function () {
			showToast('Błąd sieci.', 'error');
			$btn.removeClass('btn-loading').prop('disabled', false);
			$btn.siblings('.mod-btn').prop('disabled', false);
		});
	});

	function updateCounter(counter) {
		var $badge   = $('#badge-' + counter);
		var $statNum = $('#count-' + counter);
		var current  = parseInt($statNum.text()) || 0;
		var newVal   = Math.max(0, current - 1);

		$statNum.text(newVal);

		if (newVal === 0) {
			$badge.fadeOut(200, function () { $(this).remove(); });
		} else {
			$badge.text(newVal);
		}
	}

});
</script>
