<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

require_login();

$errors  = [];
$success = false;

$types = DB::fetchAll('SELECT id, name FROM car_types ORDER BY name');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_abort();

    $make        = trim($_POST['make']        ?? '');
    $model       = trim($_POST['model']       ?? '');
    $variant     = trim($_POST['variant']     ?? '') ?: null;
    $type_id     = sanitize_int($_POST['type_id']   ?? null);
    $year_from   = sanitize_int($_POST['year_from'] ?? null);
    $year_to     = sanitize_int($_POST['year_to']   ?? null) ?: null;
    $engine      = trim($_POST['engine']      ?? '') ?: null;
    $power_hp    = sanitize_int($_POST['power_hp']  ?? null);
    $torque_nm   = sanitize_int($_POST['torque_nm'] ?? null);
    $drivetrain  = in_array($_POST['drivetrain'] ?? '', ['FWD','RWD','AWD','4WD']) ? $_POST['drivetrain'] : null;
    $transmission = in_array($_POST['transmission'] ?? '', ['manual','automatic','semi-auto']) ? $_POST['transmission'] : null;
    $body_style  = trim($_POST['body_style']  ?? '') ?: null;
    $seats       = sanitize_int($_POST['seats']     ?? null);
    $country     = trim($_POST['country']     ?? '') ?: null;
    $description = trim($_POST['description'] ?? '') ?: null;

    if (mb_strlen($make)  < 1) $errors[] = 'Marka jest wymagana.';
    if (mb_strlen($model) < 1) $errors[] = 'Model jest wymagany.';
    if (!$type_id)             $errors[] = 'Wybierz typ samochodu.';
    if (!$year_from || $year_from < 1886 || $year_from > date('Y') + 2)
        $errors[] = 'Podaj prawidłowy rok początku produkcji.';
    if ($year_to && $year_to < $year_from)
        $errors[] = 'Rok końca produkcji nie może być wcześniejszy niż rok początku.';

    // Obsługa zdjęcia (opcjonalna)
    $image_path = null;
    if (!empty($_FILES['image']['name'])) {
        $upload = handle_image_upload($_FILES['image'], 'pending');
        if ($upload['error']) {
            $errors[] = 'Zdjęcie: ' . $upload['error'];
        } else {
            $image_path = $upload['path'];
        }
    }

    if (empty($errors)) {
        DB::execute(
            'INSERT INTO pending_cars
             (user_id,make,model,variant,type_id,year_from,year_to,engine,power_hp,torque_nm,
              drivetrain,transmission,body_style,seats,country,description,image_path)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [current_user_id(),$make,$model,$variant,$type_id,$year_from,$year_to,$engine,
             $power_hp,$torque_nm,$drivetrain,$transmission,$body_style,$seats,$country,$description,
             $image_path]
        );
        $success = true;
    }
}

$page_title = 'Zaproponuj samochód';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container section" style="max-width:780px">
    <h1 class="section-title">Zaproponuj <span>samochód</span></h1>
    <p class="text-muted mb-3">
        Wypełnij formularz — po weryfikacji przez administratora samochód zostanie dodany do bazy.
    </p>

    <?php if ($success): ?>
        <div class="flash flash-success" style="border-radius:var(--radius);margin-bottom:24px">
            Dziękujemy! Twoja propozycja została przesłana i czeka na akceptację.
            <a href="<?= SITE_URL ?>/index.php" style="color:inherit;font-weight:700"> ← Wróć do listy</a>
        </div>
    <?php else: ?>

        <?php if (!empty($errors)): ?>
            <div class="flash flash-error" style="border-radius:var(--radius);margin-bottom:16px">
                <?= implode('<br>', array_map('h', $errors)) ?>
            </div>
        <?php endif; ?>

        <div class="form-card" style="max-width:100%">
            <form method="POST" enctype="multipart/form-data" data-validate="suggest_car" novalidate>
                <?= csrf_field() ?>

                <div style="display:grid;gap:16px;grid-template-columns:1fr 1fr">
                    <div class="form-group">
                        <label class="form-label">Marka *</label>
                        <input type="text" name="make" class="form-control" required maxlength="100"
                            value="<?= h($_POST['make'] ?? '') ?>" placeholder="np. Toyota">
                        <span class="form-error"></span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Model *</label>
                        <input type="text" name="model" class="form-control" required maxlength="100"
                            value="<?= h($_POST['model'] ?? '') ?>" placeholder="np. Supra">
                        <span class="form-error"></span>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Wariant / generacja</label>
                        <input type="text" name="variant" class="form-control" maxlength="100"
                            value="<?= h($_POST['variant'] ?? '') ?>" placeholder="np. MK4 Turbo">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Typ nadwozia *</label>
                        <select name="type_id" class="form-control" required>
                            <option value="">— wybierz —</option>
                            <?php foreach ($types as $t): ?>
                                <option value="<?= $t['id'] ?>" <?= ($_POST['type_id'] ?? '') == $t['id'] ? 'selected' : '' ?>>
                                    <?= h($t['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="form-error"></span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kraj producenta</label>
                        <input type="text" name="country" class="form-control" maxlength="60"
                            value="<?= h($_POST['country'] ?? '') ?>" placeholder="np. Japonia">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Rok produkcji od *</label>
                        <input type="number" name="year_from" class="form-control" required
                            min="1886" max="<?= date('Y') + 2 ?>"
                            value="<?= h($_POST['year_from'] ?? '') ?>">
                        <span class="form-error"></span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Rok produkcji do</label>
                        <input type="number" name="year_to" class="form-control"
                            min="1886" max="<?= date('Y') + 2 ?>"
                            value="<?= h($_POST['year_to'] ?? '') ?>" placeholder="puste = produkcja trwa">
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Silnik</label>
                        <input type="text" name="engine" class="form-control" maxlength="100"
                            value="<?= h($_POST['engine'] ?? '') ?>" placeholder="np. 3.0 Turbo R6">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Moc (KM)</label>
                        <input type="number" name="power_hp" class="form-control" min="1" max="9999"
                            value="<?= h($_POST['power_hp'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Moment obrotowy (Nm)</label>
                        <input type="number" name="torque_nm" class="form-control" min="1" max="9999"
                            value="<?= h($_POST['torque_nm'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Napęd</label>
                        <select name="drivetrain" class="form-control">
                            <option value="">— wybierz —</option>
                            <?php foreach (['FWD','RWD','AWD','4WD'] as $d): ?>
                                <option value="<?= $d ?>" <?= ($_POST['drivetrain'] ?? '') === $d ? 'selected' : '' ?>><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Skrzynia biegów</label>
                        <select name="transmission" class="form-control">
                            <option value="">— wybierz —</option>
                            <option value="manual"    <?= ($_POST['transmission'] ?? '') === 'manual'    ? 'selected':'' ?>>Manualna</option>
                            <option value="automatic" <?= ($_POST['transmission'] ?? '') === 'automatic' ? 'selected':'' ?>>Automatyczna</option>
                            <option value="semi-auto" <?= ($_POST['transmission'] ?? '') === 'semi-auto' ? 'selected':'' ?>>Semi-auto</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Typ nadwozia (opis)</label>
                        <input type="text" name="body_style" class="form-control" maxlength="50"
                            value="<?= h($_POST['body_style'] ?? '') ?>" placeholder="np. Coupe, Sedan">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Liczba miejsc</label>
                        <input type="number" name="seats" class="form-control" min="1" max="20"
                            value="<?= h($_POST['seats'] ?? '') ?>">
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Historia i opis</label>
                        <textarea name="description" class="form-control" rows="5"
                            placeholder="Historia modelu, ciekawostki, ważne informacje..."
                            maxlength="5000"><?= h($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <!-- Zdjęcie główne -->
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Zdjęcie główne (opcjonalne)</label>
                        <label class="file-label">
                            <span>🖼️</span>
                            <span class="file-label-text">Wybierz plik (JPEG/PNG/WebP, max 5 MB)</span>
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview="suggestImgPreview">
                        </label>
                        <div class="img-preview" id="suggestImgPreview"><img src="" alt="Podgląd"></div>
                    </div>

                </div>

                <button type="submit" class="btn btn-primary mt-2">Wyślij propozycję</button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>