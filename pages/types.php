<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

$page_title = 'Typy samochodów';

$types = DB::fetchAll(
	"SELECT t.id, t.name, t.slug, t.description, COUNT(c.id) AS car_count
	 FROM car_types t
	 LEFT JOIN cars c ON c.type_id = t.id
	 GROUP BY t.id ORDER BY t.name ASC"
);

$icons = [
	'sedan'     => '🚗', 'coupe'      => '🏎️', 'hatchback' => '🚙',
	'kombi'     => '🚐', 'suv'        => '🛻', 'crossover' => '🚘',
	'kabriolet' => '🏖️', 'pickup'     => '🛻', 'van'       => '🚌',
	'supercar'  => '🚀',
];

require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero" style="padding:36px 0 28px">
	<div class="hero-inner container">
		<h1 class="hero-title" style="font-size:clamp(2rem,5vw,3.6rem)">Typy <em>samochodów</em></h1>
		<p class="hero-subtitle">Przeglądaj samochody według kategorii nadwozia.</p>
	</div>
</section>

<div class="container section">

	<div class="genres-grid">
		<?php foreach ($types as $t): ?>
			<a href="<?= SITE_URL ?>/index.php?type=<?= $t['id'] ?>" class="genre-card">
				<div class="genre-card-icon"><?= $icons[$t['slug']] ?? '🚗' ?></div>
				<div class="genre-card-body">
					<h2 class="genre-card-name"><?= h($t['name']) ?></h2>
					<?php if ($t['description']): ?>
						<p class="genre-card-desc"><?= h($t['description']) ?></p>
					<?php endif; ?>
					<div class="genre-card-meta">
						<span class="genre-count">
							<?php
							$cnt    = (int)$t['car_count'];
							$suffix = $cnt === 1 ? 'samochód'
									: (in_array($cnt % 10, [2,3,4]) && !in_array($cnt % 100, [12,13,14])
									   ? 'samochody' : 'samochodów');
							echo $cnt . ' ' . $suffix;
							?>
						</span>
					</div>
				</div>
				<span class="genre-card-arrow">→</span>
			</a>
		<?php endforeach; ?>
	</div>

	<?php foreach ($types as $t):
		if ($t['car_count'] == 0) continue;
		$top = DB::fetchAll(
			"SELECT id, make, model, variant, year_from, year_to, main_image
			 FROM cars WHERE type_id = ? ORDER BY created_at DESC LIMIT 4",
			[$t['id']]
		);
		if (empty($top)) continue;
	?>
		<div class="genre-section mt-4">
			<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
				<h2 class="section-title" style="margin:0">
					<?= $icons[$t['slug']] ?? '🚗' ?> <span><?= h($t['name']) ?></span>
				</h2>
				<a href="<?= SITE_URL ?>/index.php?type=<?= $t['id'] ?>" class="btn btn-ghost btn-sm">Wszystkie →</a>
			</div>
			<div class="movies-grid">
				<?php foreach ($top as $c): ?>
					<a href="<?= SITE_URL ?>/pages/car.php?id=<?= $c['id'] ?>" class="movie-card">
						<div class="movie-card-poster">
							<?php if ($c['main_image']): ?>
								<img src="<?= upload_url($c['main_image']) ?>"
								     alt="<?= h($c['make'].' '.$c['model']) ?>" loading="lazy">
							<?php else: ?>
								<div class="movie-no-poster">🚗</div>
							<?php endif; ?>
						</div>
						<div class="movie-card-body">
							<div class="movie-card-title"><?= h($c['make'] . ' ' . $c['model']) ?></div>
							<div class="movie-card-meta"><?= $c['year_from'] ?><?= $c['year_to'] ? '–'.$c['year_to'] : '– obecnie' ?></div>
						</div>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
