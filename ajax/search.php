<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') { echo json_encode(['cars' =>[]]); exit; }

$q = trim($_GET['q'] ?? '');
if (mb_strlen($q) < 2) { echo json_encode(['cars'=>[]]); exit; }

$safe = preg_replace('/[^\p{L}\p{N}\s]/u', '', $q);
try {
	if ($safe !== '') {
		$cars = DB::fetchAll(
			"SELECT c.id, c.make, c.model, c.variant, c.year_from, c.main_image, t.name AS type_name
			 FROM cars c JOIN car_types t ON t.id=c.type_id
			 WHERE MATCH(c.make,c.model,c.variant,c.description,c.country) AGAINST(? IN BOOLEAN MODE)
			 ORDER BY c.make LIMIT 8",
			['+' . implode('* +', explode(' ', trim($safe))) . '*']
		);
	} else {
		$cars = [];
	}
	if (empty($cars)) {
		$cars = DB::fetchAll(
			"SELECT c.id, c.make, c.model, c.variant, c.year_from, c.main_image, t.name AS type_name
			 FROM cars c JOIN car_types t ON t.id=c.type_id
			 WHERE c.make LIKE ? OR c.model LIKE ?
			 ORDER BY c.make LIMIT 8",
			["%$q%", "%$q%"]
		);
	}
} catch (Exception $e) {
	$cars = [];
}

// Dodaj URL do zdjęcia
foreach ($cars as &$c) {
	$c['image_url'] = $c['main_image'] ? upload_url($c['main_image']) : '';
}

echo json_encode(['cars' => $cars]);
