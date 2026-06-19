<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/upload.php';

if (!empty($_GET['loggedout'])) {
	flash('success', 'Zostałeś/aś wylogowany/a.');
	header('Location: ' . SITE_URL . '/index.php');
	exit;
}

// Filtry
$q           = trim($_GET['q']    ?? '');
$type_id     = sanitize_int($_GET['type']  ?? null);
$year_from   = sanitize_int($_GET['from']  ?? null);
$year_to     = sanitize_int($_GET['to']    ?? null);
$drivetrain  = in_array($_GET['drive'] ?? '', ['FWD','RWD','AWD','4WD']) ? $_GET['drive'] : '';
$sort        = in_array($_GET['sort'] ?? '', ['newest','make_asc','year_desc','year_asc']) ? $_GET['sort'] : 'newest';
$page        = max(1, (int)($_GET['page'] ?? 1));
$perPage     = 20;
$offset      = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];

if ($q !== '') {
	$safe     = preg_replace('/[^\p{L}\p{N}\s]/u', '', $q);
	if ($safe !== '') {
		$where[]  = 'MATCH(c.make, c.model, c.variant, c.description, c.country) AGAINST(? IN BOOLEAN MODE)';
		$params[] = '+' . implode('* +', explode(' ', trim($safe))) . '*';
	} else {
		$where[]  = '(c.make LIKE ? OR c.model LIKE ?)';
		$params[] = "%$q%";
		$params[] = "%$q%";
	}
}
if ($type_id)    { $where[] = 'c.type_id = ?';    $params[] = $type_id; }
if ($year_from)  { $where[] = 'c.year_from >= ?';  $params[] = $year_from; }
if ($year_to)    { $where[] = 'c.year_from <= ?';  $params[] = $year_to; }
if ($drivetrain) { $where[] = 'c.drivetrain = ?';  $params[] = $drivetrain; }

$orderBy = match ($sort) {
	'make_asc'  => 'c.make ASC, c.model ASC',
	'year_desc' => 'c.year_from DESC',
	'year_asc'  => 'c.year_from ASC',
	default     => 'c.created_at DESC',
};

$whereSQL   = implode(' AND ', $where);
$total      = (int)DB::fetchOne("SELECT COUNT(*) AS cnt FROM cars c WHERE $whereSQL", $params)['cnt'];
$cars       = DB::fetchAll(
	"SELECT c.id, c.make, c.model, c.variant, c.year_from, c.year_to,
	        c.power_hp, c.main_image, t.name AS type_name, t.id AS type_id
	 FROM cars c
	 JOIN car_types t ON t.id = c.type_id
	 WHERE $whereSQL
	 ORDER BY $orderBy
	 LIMIT ? OFFSET ?",
	[...$params, $perPage, $offset]
);

$types       = DB::fetchAll('SELECT id, name, slug FROM car_types ORDER BY name');
$totalPages  = (int)ceil($total / $perPage);

function build_url(array $overrides = []): string {
	$p = array_merge([
		'q'     => $_GET['q']    ?? '',
		'type'  => $_GET['type'] ?? '',
		'from'  => $_GET['from'] ?? '',
		'to'    => $_GET['to']   ?? '',
		'drive' => $_GET['drive'] ?? '',
		'sort'  => $_GET['sort'] ?? '',
		'page'  => $_GET['page'] ?? '',
	], $overrides);
	$p = array_filter($p, fn($v) => $v !== '' && $v !== null);
	return '?' . http_build_query($p);
}

$page_title = 'Samochody';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
	<div class="hero-inner container">
		<h1 class="hero-title">Encyklopedia<br><em>samochodów.</em></h1>
		<p class="hero-subtitle">Szukaj informacji o markach, modelach i historii motoryzacji.</p>

		<div class="search-wrap">
			<form method="GET" action="index.php" role="search">
				<div class="search-bar">
					<input type="search" name="q" id="heroSearch" class="search-input"
						placeholder="Szukaj marki, modelu..."
						value="<?= h($q) ?>" autocomplete="off" aria-label="Szukaj">
					<button type="submit" class="search-btn" aria-label="Szukaj">&#9654;</button>
				</div>
			</form>
			<div id="searchResults" class="hidden"></div>
		</div>
	</div>
</section>

<div class="container section">

	<form method="GET" action="index.php" class="filter-bar">
		<?php if ($q): ?><input type="hidden" name="q" value="<?= h($q) ?>"><?php endif; ?>

		<label class="filter-label">Typ:</label>
		<select name="type" onchange="this.form.submit()">
			<option value="">Wszystkie</option>
			<?php foreach ($types as $t): ?>
				<option value="<?= $t['id'] ?>" <?= $type_id == $t['id'] ? 'selected' : '' ?>><?= h($t['name']) ?></option>
			<?php endforeach; ?>
		</select>

		<label class="filter-label">Rok od:</label>
		<input type="number" name="from" min="1886" max="<?= date('Y') ?>"
			value="<?= h((string)($year_from ?? '')) ?>" placeholder="np. 1990"
			style="width:86px" onchange="this.form.submit()">

		<label class="filter-label">do:</label>
		<input type="number" name="to" min="1886" max="<?= date('Y') ?>"
			value="<?= h((string)($year_to ?? '')) ?>" placeholder="<?= date('Y') ?>"
			style="width:66px" onchange="this.form.submit()">

		<label class="filter-label">Napęd:</label>
		<select name="drive" onchange="this.form.submit()">
			<option value="">Wszystkie</option>
			<?php foreach (['FWD'=>'Przedni (FWD)','RWD'=>'Tylny (RWD)','AWD'=>'Stały 4x4 (AWD)','4WD'=>'Terenowy (4WD)'] as $v => $l): ?>
				<option value="<?= $v ?>" <?= $drivetrain === $v ? 'selected' : '' ?>><?= $l ?></option>
			<?php endforeach; ?>
		</select>

		<label class="filter-label">Sortuj:</label>
		<select name="sort" onchange="this.form.submit()">
			<option value="newest"    <?= $sort==='newest'    ? 'selected':'' ?>>Najnowsze</option>
			<option value="make_asc"  <?= $sort==='make_asc'  ? 'selected':'' ?>>Marka A–Z</option>
			<option value="year_desc" <?= $sort==='year_desc' ? 'selected':'' ?>>Rok ↓</option>
			<option value="year_asc"  <?= $sort==='year_asc'  ? 'selected':'' ?>>Rok ↑</option>
		</select>

		<?php if ($q || $type_id || $year_from || $year_to || $drivetrain || $sort !== 'newest'): ?>
			<a href="index.php" class="filter-clear">Wyczyść filtry</a>
		<?php endif; ?>
	</form>

	<?php if ($q || $type_id || $year_from || $year_to || $drivetrain): ?>
		<p class="text-muted mb-2">
			Znaleziono <strong><?= $total ?></strong> samochodów
			<?= $q ? ' dla „<strong>' . h($q) . '</strong>"' : '' ?>
		</p>
	<?php endif; ?>

	<?php if (empty($cars)): ?>
		<div class="empty-state">
			<h3>Brak samochodów</h3>
			<p>Spróbuj innych kryteriów wyszukiwania.</p>
			<?php if (is_admin()): ?>
				<a href="pages/admin.php?tab=add_car" class="btn btn-primary mt-2">Dodaj pierwszy samochód</a>
			<?php endif; ?>
		</div>
	<?php else: ?>
		<div class="movies-grid">
			<?php foreach ($cars as $c): ?>
				<a href="pages/car.php?id=<?= $c['id'] ?>" class="movie-card">
					<div class="movie-card-poster">
						<?php if ($c['main_image']): ?>
							<img src="<?= upload_url($c['main_image']) ?>" alt="<?= h($c['make'] . ' ' . $c['model']) ?>" loading="lazy">
						<?php else: ?>
							<div class="movie-no-poster">🚗</div>
						<?php endif; ?>
						<?php if ($c['power_hp']): ?>
							<div class="movie-card-badge">⚡ <?= $c['power_hp'] ?> KM</div>
						<?php endif; ?>
					</div>
					<div class="movie-card-body">
						<div class="movie-card-title"><?= h($c['make'] . ' ' . $c['model']) ?>
							<?php if ($c['variant']): ?><span style="font-weight:400;font-size:.8em"> <?= h($c['variant']) ?></span><?php endif; ?>
						</div>
						<div class="movie-card-meta">
							<?= $c['year_from'] ?>
							<?= $c['year_to'] ? '–' . $c['year_to'] : '– obecnie' ?>
						</div>
						<div class="movie-card-genre"><?= h($c['type_name']) ?></div>
					</div>
				</a>
			<?php endforeach; ?>
		</div>

		<?php if ($totalPages > 1): ?>
			<div class="pagination">
				<?php if ($page > 1): ?>
					<a href="<?= build_url(['page' => $page - 1]) ?>" class="page-btn">‹ Poprzednia</a>
				<?php endif; ?>
				<?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
					<a href="<?= build_url(['page' => $p]) ?>" class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
				<?php endfor; ?>
				<?php if ($page < $totalPages): ?>
					<a href="<?= build_url(['page' => $page + 1]) ?>" class="page-btn">Następna ›</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
