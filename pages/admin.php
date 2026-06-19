<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

require_admin();

// Pomocnicze funkcje

function render_car_form(string $action, ?array $car, array $types): string {
	$isEdit = $action === 'edit_car';
	$car    = $car ?: [];
	ob_start(); 
?>
<form method="POST" enctype="multipart/form-data" data-validate="car" style="max-width:760px;padding-top:16px">
	<?= csrf_field() ?>
	<input type="hidden" name="action" value="<?= h($action) ?>">
	<?php if ($isEdit && !empty($car['id'])): ?>
		<input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
	<?php endif; ?>

	<div style="display:grid;gap:16px;grid-template-columns:1fr 1fr">
		<div class="form-group">
			<label class="form-label">Marka *</label>
			<input type="text" name="make" class="form-control" required maxlength="100"
				value="<?= h($car['make'] ?? '') ?>" placeholder="np. Toyota">
			<span class="form-error"></span>
		</div>
		<div class="form-group">
			<label class="form-label">Model *</label>
			<input type="text" name="model" class="form-control" required maxlength="100"
				value="<?= h($car['model'] ?? '') ?>" placeholder="np. Supra">
			<span class="form-error"></span>
		</div>
		<div class="form-group" style="grid-column:1/-1">
			<label class="form-label">Wariant / generacja</label>
			<input type="text" name="variant" class="form-control" maxlength="100"
				value="<?= h($car['variant'] ?? '') ?>" placeholder="np. MK4 Turbo">
		</div>
		<div class="form-group">
			<label class="form-label">Typ *</label>
			<select name="type_id" class="form-control" required>
				<option value="">— wybierz —</option>
				<?php foreach ($types as $t): ?>
					<option value="<?= $t['id'] ?>" <?= ($car['type_id'] ?? '') == $t['id'] ? 'selected' : '' ?>>
						<?= h($t['name']) ?>
					</option>
				<?php endforeach; ?>
			</select>
			<span class="form-error"></span>
		</div>
		<div class="form-group">
			<label class="form-label">Kraj producenta</label>
			<input type="text" name="country" class="form-control" maxlength="60"
				value="<?= h($car['country'] ?? '') ?>" placeholder="np. Japonia">
		</div>
		<div class="form-group">
			<label class="form-label">Rok produkcji od *</label>
			<input type="number" name="year_from" class="form-control" required
				min="1886" max="<?= date('Y') + 2 ?>"
				value="<?= h((string)($car['year_from'] ?? '')) ?>">
			<span class="form-error"></span>
		</div>
		<div class="form-group">
			<label class="form-label">Rok produkcji do</label>
			<input type="number" name="year_to" class="form-control"
				min="1886" max="<?= date('Y') + 2 ?>"
				value="<?= h((string)($car['year_to'] ?? '')) ?>" placeholder="puste = produkcja trwa">
		</div>
		<div class="form-group" style="grid-column:1/-1">
			<label class="form-label">Silnik</label>
			<input type="text" name="engine" class="form-control" maxlength="100"
				value="<?= h($car['engine'] ?? '') ?>" placeholder="np. 3.0 Turbo R6">
		</div>
		<div class="form-group">
			<label class="form-label">Moc (KM)</label>
			<input type="number" name="power_hp" class="form-control" min="1" max="9999"
				value="<?= h((string)($car['power_hp'] ?? '')) ?>">
		</div>
		<div class="form-group">
			<label class="form-label">Moment obrotowy (Nm)</label>
			<input type="number" name="torque_nm" class="form-control" min="1" max="9999"
				value="<?= h((string)($car['torque_nm'] ?? '')) ?>">
		</div>
		<div class="form-group">
			<label class="form-label">Napęd</label>
			<select name="drivetrain" class="form-control">
				<option value="">— wybierz —</option>
				<?php foreach (['FWD','RWD','AWD','4WD'] as $d): ?>
					<option value="<?= $d ?>" <?= ($car['drivetrain'] ?? '') === $d ? 'selected' : '' ?>><?= $d ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="form-group">
			<label class="form-label">Skrzynia biegów</label>
			<select name="transmission" class="form-control">
				<option value="">— wybierz —</option>
				<option value="manual"    <?= ($car['transmission'] ?? '') === 'manual'    ? 'selected' : '' ?>>Manualna</option>
				<option value="automatic" <?= ($car['transmission'] ?? '') === 'automatic' ? 'selected' : '' ?>>Automatyczna</option>
				<option value="semi-auto" <?= ($car['transmission'] ?? '') === 'semi-auto' ? 'selected' : '' ?>>Semi-auto</option>
			</select>
		</div>
		<div class="form-group">
			<label class="form-label">Typ nadwozia</label>
			<input type="text" name="body_style" class="form-control" maxlength="50"
				value="<?= h($car['body_style'] ?? '') ?>" placeholder="np. Coupe, Sedan">
		</div>
		<div class="form-group">
			<label class="form-label">Liczba miejsc</label>
			<input type="number" name="seats" class="form-control" min="1" max="20"
				value="<?= h((string)($car['seats'] ?? '')) ?>">
		</div>
		<div class="form-group" style="grid-column:1/-1">
			<label class="form-label">Historia i opis</label>
			<textarea name="description" class="form-control" rows="6"
				placeholder="Historia modelu, ważne informacje..."><?= h($car['description'] ?? '') ?></textarea>
		</div>
		<div class="form-group" style="grid-column:1/-1">
			<label class="form-label">Zdjęcie główne</label>
			<?php if ($isEdit && !empty($car['main_image'])): ?>
				<div style="display:flex;gap:16px;align-items:center;margin-bottom:10px">
					<img src="<?= upload_url($car['main_image']) ?>" alt="Aktualne zdjęcie"
					     style="width:80px;border-radius:var(--radius)">
					<label style="display:flex;align-items:center;gap:8px;cursor:pointer">
						<input type="checkbox" name="remove_main_image" value="1">
						<span class="text-muted" style="font-size:.88rem">Usuń aktualne zdjęcie</span>
					</label>
				</div>
			<?php endif; ?>
			<label class="file-label">
				<span>🖼️</span>
				<span class="file-label-text">Wybierz plik (JPEG/PNG/WebP, max 5 MB)</span>
				<input type="file" name="main_image" accept="image/jpeg,image/png,image/webp" data-preview="mainImgPreview">
			</label>
			<div class="img-preview" id="mainImgPreview"><img src="" alt="Podgląd"></div>
		</div>
		<div class="form-group" style="grid-column:1/-1">
			<label class="form-label">Zdjęcia do galerii (można wybrać wiele)</label>
			<label class="file-label">
				<span>🖼️</span>
				<span class="file-label-text">Wybierz pliki (JPEG/PNG/WebP, max 5 MB każdy)</span>
				<input type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple>
			</label>
			<div class="img-preview-gallery" id="galleryPreview" style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;"></div>
		</div>
	</div>

	<div style="display:flex;gap:12px;margin-top:8px">
		<button type="submit" class="btn btn-primary"><?= $isEdit ? 'Zapisz zmiany' : 'Dodaj samochód' ?></button>
		<a href="<?= SITE_URL ?>/pages/admin.php?tab=cars" class="btn btn-ghost">Anuluj</a>
	</div>
</form>
<?php
	return ob_get_clean();
}

function sanitize_car_input(array $p): array {
	return [
		'make'         => trim($p['make']     ?? ''),
		'model'        => trim($p['model']    ?? ''),
		'variant'      => trim($p['variant']  ?? '') ?: null,
		'type_id'      => sanitize_int($p['type_id']   ?? null),
		'year_from'    => sanitize_int($p['year_from'] ?? null),
		'year_to'      => sanitize_int($p['year_to']   ?? null) ?: null,
		'engine'       => trim($p['engine']   ?? '') ?: null,
		'power_hp'     => sanitize_int($p['power_hp']  ?? null),
		'torque_nm'    => sanitize_int($p['torque_nm'] ?? null),
		'drivetrain'   => in_array($p['drivetrain'] ?? '', ['FWD','RWD','AWD','4WD']) ? $p['drivetrain'] : null,
		'transmission' => in_array($p['transmission'] ?? '', ['manual','automatic','semi-auto']) ? $p['transmission'] : null,
		'body_style'   => trim($p['body_style'] ?? '') ?: null,
		'seats'        => sanitize_int($p['seats'] ?? null),
		'country'      => trim($p['country'] ?? '') ?: null,
		'description'  => trim($p['description'] ?? '') ?: null,
	];
}

function validate_car(array $d): array {
	$e = [];
	if (mb_strlen($d['make'])  < 1) $e[] = 'Marka jest wymagana.';
	if (mb_strlen($d['model']) < 1) $e[] = 'Model jest wymagany.';
	if (!$d['type_id'])             $e[] = 'Wybierz typ samochodu.';
	if (!$d['year_from'] || $d['year_from'] < 1886 || $d['year_from'] > date('Y') + 2)
		$e[] = 'Podaj prawidłowy rok początku produkcji.';
	if ($d['year_to'] && $d['year_to'] < $d['year_from'])
		$e[] = 'Rok końca produkcji nie może być wcześniejszy niż rok początku.';
	return $e;
}


$tab      = in_array($_GET['tab'] ?? '', ['cars','add_car','edit_car','comments','users']) ? $_GET['tab'] : 'cars';
$errors   = [];
$editCar  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_abort();
	$action = $_POST['action'] ?? '';

	if ($action === 'add_car') {
		$data = sanitize_car_input($_POST);
		$errs = validate_car($data);

		$mainImagePath = null;
		if (!empty($_FILES['main_image']['name'])) {
			$up = handle_image_upload($_FILES['main_image'], 'cars');
			if ($up['error']) $errs[] = $up['error'];
			else $mainImagePath = $up['path'];
		}

		if (empty($errs)) {
			$carId = DB::insert(
				'INSERT INTO cars (make,model,variant,type_id,year_from,year_to,engine,power_hp,torque_nm,
				                   drivetrain,transmission,body_style,seats,country,description,main_image,added_by)
				 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
				[$data['make'],$data['model'],$data['variant'],$data['type_id'],$data['year_from'],$data['year_to'],
				 $data['engine'],$data['power_hp'],$data['torque_nm'],$data['drivetrain'],$data['transmission'],
				 $data['body_style'],$data['seats'],$data['country'],$data['description'],$mainImagePath,current_user_id()]
			);
			// Galeria
			if (!empty($_FILES['gallery']['name'][0])) {
				foreach ($_FILES['gallery']['tmp_name'] as $i => $tmp) {
					if ($_FILES['gallery']['error'][$i] === UPLOAD_ERR_OK) {
						$gf = ['tmp_name'=>$tmp,'name'=>$_FILES['gallery']['name'][$i],
						       'error'=>$_FILES['gallery']['error'][$i],'size'=>$_FILES['gallery']['size'][$i]];
						$gu = handle_image_upload($gf, 'gallery');
						if (!$gu['error']) {
							DB::execute('INSERT INTO car_gallery (car_id, image_path, sort_order) VALUES (?,?,?)',
								[$carId, $gu['path'], $i]);
						}
					}
				}
			}
			flash('success', 'Samochód "' . $data['make'] . ' ' . $data['model'] . '" został dodany.');
			header('Location: ' . SITE_URL . '/pages/admin.php?tab=cars');
			exit;
		}
		$errors = $errs;
		$tab    = 'add_car';
	}

	if ($action === 'edit_car') {
		$carId  = sanitize_int($_POST['car_id'] ?? null);
		$carRow = $carId ? DB::fetchOne('SELECT * FROM cars WHERE id=?', [$carId]) : null;
		if (!$carRow) { flash('error','Samochód nie znaleziony.'); header('Location: '.SITE_URL.'/pages/admin.php'); exit; }

		$data = sanitize_car_input($_POST);
		$errs = validate_car($data);

		$mainImagePath = $carRow['main_image'];
		if (!empty($_FILES['main_image']['name'])) {
			$up = handle_image_upload($_FILES['main_image'], 'cars');
			if ($up['error']) $errs[] = $up['error'];
			else { if ($mainImagePath) delete_upload($mainImagePath); $mainImagePath = $up['path']; }
		}
		if (!empty($_POST['remove_main_image']) && $mainImagePath) {
			delete_upload($mainImagePath); $mainImagePath = null;
		}

		if (empty($errs)) {
			DB::execute(
				'UPDATE cars SET make=?,model=?,variant=?,type_id=?,year_from=?,year_to=?,engine=?,
				 power_hp=?,torque_nm=?,drivetrain=?,transmission=?,body_style=?,seats=?,country=?,
				 description=?,main_image=?,updated_at=NOW() WHERE id=?',
				[$data['make'],$data['model'],$data['variant'],$data['type_id'],$data['year_from'],$data['year_to'],
				 $data['engine'],$data['power_hp'],$data['torque_nm'],$data['drivetrain'],$data['transmission'],
				 $data['body_style'],$data['seats'],$data['country'],$data['description'],$mainImagePath,$carId]
			);
			// Nowe zdjęcia do galerii
			if (!empty($_FILES['gallery']['name'][0])) {
				$sortOffset = (int)DB::fetchOne('SELECT COUNT(*) AS cnt FROM car_gallery WHERE car_id=?',[$carId])['cnt'];
				foreach ($_FILES['gallery']['tmp_name'] as $i => $tmp) {
					if ($_FILES['gallery']['error'][$i] === UPLOAD_ERR_OK) {
						$gf = ['tmp_name'=>$tmp,'name'=>$_FILES['gallery']['name'][$i],
						       'error'=>$_FILES['gallery']['error'][$i],'size'=>$_FILES['gallery']['size'][$i]];
						$gu = handle_image_upload($gf, 'gallery');
						if (!$gu['error']) {
							DB::execute('INSERT INTO car_gallery (car_id, image_path, sort_order) VALUES (?,?,?)',
								[$carId, $gu['path'], $sortOffset + $i]);
						}
					}
				}
			}
			flash('success', 'Samochód zaktualizowany.');
			header('Location: ' . SITE_URL . '/pages/admin.php?tab=cars');
			exit;
		}
		$errors  = $errs;
		$tab     = 'edit_car';
		$editCar = array_merge($carRow, $data, ['id' => $carId]);
	}

	if ($action === 'delete_gallery_image') {
		$imgId = sanitize_int($_POST['image_id'] ?? null);
		if ($imgId) {
			$img = DB::fetchOne('SELECT image_path FROM car_gallery WHERE id=?', [$imgId]);
			if ($img) { delete_upload($img['image_path']); DB::execute('DELETE FROM car_gallery WHERE id=?',[$imgId]); }
		}
		header('Location: ' . SITE_URL . '/pages/admin.php?tab=edit_car&id=' . ($_POST['car_id'] ?? ''));
		exit;
	}

	if ($action === 'delete_comment') {
		$cid = sanitize_int($_POST['comment_id'] ?? null);
		if ($cid) { DB::execute('DELETE FROM comments WHERE id=?', [$cid]); flash('success','Komentarz usunięty.'); }
		header('Location: ' . SITE_URL . '/pages/admin.php?tab=comments');
		exit;
	}
}

if ($tab === 'edit_car' && !$editCar) {
	$mid = sanitize_int($_GET['id'] ?? null);
	if ($mid) $editCar = DB::fetchOne('SELECT * FROM cars WHERE id=?', [$mid]);
	if (!$editCar) $tab = 'cars';
}

$types    = DB::fetchAll('SELECT * FROM car_types ORDER BY name');
$cars     = DB::fetchAll(
	'SELECT c.id,c.make,c.model,c.variant,c.year_from,c.year_to,c.main_image,t.name AS type_name
	 FROM cars c JOIN car_types t ON t.id=c.type_id ORDER BY c.created_at DESC LIMIT 200'
);
$comments = DB::fetchAll(
	'SELECT cm.id,cm.content,cm.created_at,u.username,c.make,c.model,c.id AS car_id
	 FROM comments cm JOIN users u ON u.id=cm.user_id JOIN cars c ON c.id=cm.car_id
	 ORDER BY cm.created_at DESC LIMIT 200'
);
$users = DB::fetchAll('SELECT id,username,email,role,created_at FROM users ORDER BY created_at DESC');

// Galeria do zakładki edycji
$editGallery = [];
if ($editCar) {
	$editGallery = DB::fetchAll('SELECT * FROM car_gallery WHERE car_id=? ORDER BY sort_order,id', [$editCar['id']]);
}

$page_title = 'Panel Administratora';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container section">
	<h1 class="section-title">Panel <span>Administratora</span></h1>

	<div class="stats-row mb-3">
		<div class="stat-badge"><div class="stat-num"><?= count($cars) ?></div><div class="stat-label">Samochodów</div></div>
		<div class="stat-badge"><div class="stat-num"><?= count($comments) ?></div><div class="stat-label">Komentarzy</div></div>
		<div class="stat-badge"><div class="stat-num"><?= count($users) ?></div><div class="stat-label">Użytkowników</div></div>
	</div>

	<div class="tabs-container">
		<div class="tabs">
			<button class="tab-btn <?= $tab==='cars'     ?'active':'' ?>" data-tab="tab-cars">Samochody</button>
			<button class="tab-btn <?= $tab==='add_car'  ?'active':'' ?>" data-tab="tab-add">Dodaj</button>
			<button class="tab-btn <?= $tab==='edit_car' ?'active':'' ?>" data-tab="tab-edit" <?= !$editCar?'style="display:none"':'' ?>>Edytuj</button>
			<button class="tab-btn <?= $tab==='comments' ?'active':'' ?>" data-tab="tab-comments">Komentarze</button>
			<button class="tab-btn <?= $tab==='users'    ?'active':'' ?>" data-tab="tab-users">Użytkownicy</button>
		</div>

		<!-- Lista samochodów -->
		<div id="tab-cars" class="tab-pane <?= $tab==='cars'?'active':'' ?>">
			<div class="admin-table-wrap mt-2">
				<table class="admin-table">
					<thead><tr><th>#</th><th>Zdjęcie</th><th>Marka / Model</th><th>Typ</th><th>Lata</th><th>Akcje</th></tr></thead>
					<tbody>
						<?php foreach ($cars as $c): ?>
						<tr>
							<td><?= $c['id'] ?></td>
							<td><?php if ($c['main_image']): ?>
								<img src="<?= upload_url($c['main_image']) ?>" alt="">
							<?php else: ?>🚗<?php endif; ?></td>
							<td class="col-title">
								<a href="<?= SITE_URL ?>/pages/car.php?id=<?= $c['id'] ?>">
									<?= h($c['make'] . ' ' . $c['model']) ?>
									<?php if ($c['variant']): ?><span style="font-weight:400"> <?= h($c['variant']) ?></span><?php endif; ?>
								</a>
							</td>
							<td><?= h($c['type_name']) ?></td>
							<td><?= $c['year_from'] ?><?= $c['year_to'] ? '–'.$c['year_to'] : '–' ?></td>
							<td class="col-actions">
								<div style="display:flex;gap:6px">
									<button class="btn btn-secondary btn-sm edit-car-btn" data-car-id="<?= $c['id'] ?>">Edytuj</button>
									<button class="btn btn-danger btn-sm delete-car-btn"
									        data-car-id="<?= $c['id'] ?>"
									        data-title="<?= h($c['make'].' '.$c['model']) ?>">Usuń</button>
								</div>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Dodaj samochód -->
		<div id="tab-add" class="tab-pane <?= $tab==='add_car'?'active':'' ?>">
			<?php if (!empty($errors) && $tab==='add_car'): ?>
				<div class="flash flash-error" style="margin:16px 0;border-radius:var(--radius)"><?= implode('<br>',array_map('h',$errors)) ?></div>
			<?php endif; ?>
			<?= render_car_form('add_car', null, $types) ?>
		</div>

		<!-- Edytuj samochód -->
		<div id="tab-edit" class="tab-pane <?= $tab==='edit_car'?'active':'' ?>">
			<?php if (!empty($errors) && $tab==='edit_car'): ?>
				<div class="flash flash-error" style="margin:16px 0;border-radius:var(--radius)"><?= implode('<br>',array_map('h',$errors)) ?></div>
			<?php endif; ?>
			<?php if ($editCar): ?>
				<?= render_car_form('edit_car', $editCar, $types) ?>
				<!-- Galeria -->
				<?php if (!empty($editGallery)): ?>
					<div style="margin-top:24px">
						<h3 style="font-family:var(--font-head);font-size:1.3rem;margin-bottom:12px">Galeria</h3>
						<div class="car-gallery">
							<?php foreach ($editGallery as $img): ?>
								<div class="gallery-thumb" style="position:relative">
									<img src="<?= upload_url($img['image_path']) ?>" alt="">
									<form method="POST" style="position:absolute;top:4px;right:4px">
										<?= csrf_field() ?>
										<input type="hidden" name="action"   value="delete_gallery_image">
										<input type="hidden" name="image_id" value="<?= $img['id'] ?>">
										<input type="hidden" name="car_id"   value="<?= $editCar['id'] ?>">
										<button type="submit" class="btn btn-danger btn-sm"
										        style="padding:2px 8px;font-size:.75rem"
										        onclick="return confirm('Usunąć to zdjęcie?')">✕</button>
									</form>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>

		<!-- Komentarze -->
		<div id="tab-comments" class="tab-pane <?= $tab==='comments'?'active':'' ?>">
			<div class="admin-table-wrap mt-2">
				<table class="admin-table">
					<thead><tr><th>#</th><th>Samochód</th><th>Użytkownik</th><th>Komentarz</th><th>Data</th><th>Akcja</th></tr></thead>
					<tbody>
						<?php foreach ($comments as $cm): ?>
						<tr>
							<td><?= $cm['id'] ?></td>
							<td><a href="<?= SITE_URL ?>/pages/car.php?id=<?= $cm['car_id'] ?>"><?= h($cm['make'].' '.$cm['model']) ?></a></td>
							<td><?= h($cm['username']) ?></td>
							<td class="col-comment"><?= h(mb_substr($cm['content'], 0, 80)) ?></td>
							<td><?= date('d.m.Y', strtotime($cm['created_at'])) ?></td>
							<td>
								<form method="POST" style="display:inline">
									<?= csrf_field() ?>
									<input type="hidden" name="action"     value="delete_comment">
									<input type="hidden" name="comment_id" value="<?= $cm['id'] ?>">
									<button type="submit" class="btn btn-danger btn-sm"
									        onclick="return confirm('Usunąć komentarz?')">Usuń</button>
								</form>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Użytkownicy -->
		<div id="tab-users" class="tab-pane <?= $tab==='users'?'active':'' ?>">
			<div class="admin-table-wrap mt-2">
				<table class="admin-table">
					<thead><tr><th>#</th><th>Nazwa</th><th>E-mail</th><th>Rola</th><th>Dołączył/a</th></tr></thead>
					<tbody>
						<?php foreach ($users as $u): ?>
						<tr>
							<td><?= $u['id'] ?></td>
							<td><?= h($u['username']) ?></td>
							<td><?= h($u['email']) ?></td>
							<td><?= $u['role'] === 'admin' ? 'Administrator' : 'Użytkownik' ?></td>
							<td><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>

<!-- Modal usuń samochód -->
<div class="modal-overlay" id="deleteCarModal">
	<div class="modal">
		<div class="modal-header">
			<span class="modal-title">Usuń samochód</span>
			<button class="modal-close" id="closeDeleteModal">×</button>
		</div>
		<p style="color:var(--text-muted)">
			Czy na pewno chcesz usunąć <strong id="deleteCarTitle"></strong>?<br>
			Galeria i komentarze zostaną trwale usunięte.
		</p>
		<div style="display:flex;gap:10px;margin-top:20px">
			<button class="btn btn-danger btn-full" id="confirmDeleteCar">Usuń</button>
			<button class="btn btn-ghost" id="cancelDeleteCar">Anuluj</button>
		</div>
	</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
$(function () {

	$(document).on('click', '.edit-car-btn', function () {
		window.location.href = getSiteUrl() + '/pages/admin.php?tab=edit_car&id=' + $(this).data('car-id');
	});

	var pendingDeleteId = null;

	$(document).on('click', '.delete-car-btn', function () {
		pendingDeleteId = $(this).data('car-id');
		$('#deleteCarTitle').text($(this).data('title'));
		$('#deleteCarModal').addClass('open');
	});

	$('#closeDeleteModal, #cancelDeleteCar').on('click', function () {
		$('#deleteCarModal').removeClass('open');
		pendingDeleteId = null;
	});

	$('#confirmDeleteCar').on('click', function () {
		if (!pendingDeleteId) return;
		var $btn = $(this);
		$btn.addClass('btn-loading').prop('disabled', true);
		$.ajax({
			url:      getSiteUrl() + '/ajax/delete_car.php',
			method:   'POST',
			data:     { car_id: pendingDeleteId, csrf_token: getCsrfToken() },
			dataType: 'json'
		}).done(function (res) {
			if (res.success) {
				window.location.href = getSiteUrl() + '/pages/admin.php?tab=cars&deleted=1';
			} else {
				showToast(res.message || 'Błąd.', 'error');
				$btn.removeClass('btn-loading').prop('disabled', false);
			}
		}).fail(function () {
			showToast('Błąd sieci.', 'error');
			$btn.removeClass('btn-loading').prop('disabled', false);
		});
		$('#deleteCarModal').removeClass('open');
	});

});
</script>
