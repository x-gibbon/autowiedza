<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success'=>false]); exit; }
if (!is_admin())     { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Brak uprawnień.']); exit; }
if (!csrf_verify())  { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Błąd CSRF.']); exit; }

$carId = sanitize_int($_POST['car_id'] ?? null);
if (!$carId) { echo json_encode(['success'=>false,'message'=>'Brak ID.']); exit; }

$car = DB::fetchOne('SELECT main_image FROM cars WHERE id=?', [$carId]);
if (!$car) { echo json_encode(['success'=>false,'message'=>'Nie znaleziono.']); exit; }

// Usuwanie zdjec galerii
$gallery = DB::fetchAll('SELECT image_path FROM car_gallery WHERE car_id=?', [$carId]);
foreach ($gallery as $g) delete_upload($g['image_path']);

if ($car['main_image']) delete_upload($car['main_image']);

DB::execute('DELETE FROM cars WHERE id=?', [$carId]);

echo json_encode(['success'=>true]);
