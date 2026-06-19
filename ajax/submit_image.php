<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success'=>false]); exit; }
if (!is_logged_in()) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Musisz być zalogowany.']); exit; }
if (!csrf_verify())  { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Błąd CSRF.']); exit; }

$carId   = sanitize_int($_POST['car_id'] ?? null);
$caption = trim($_POST['caption'] ?? '');

if (!$carId) { echo json_encode(['success'=>false,'message'=>'Brak ID samochodu.']); exit; }
if (!DB::fetchOne('SELECT id FROM cars WHERE id=?', [$carId])) {
    echo json_encode(['success'=>false,'message'=>'Samochód nie istnieje.']); exit;
}
if (empty($_FILES['image']['name'])) {
    echo json_encode(['success'=>false,'message'=>'Wybierz plik zdjęcia.']); exit;
}

$upload = handle_image_upload($_FILES['image'], 'pending');
if ($upload['error']) { echo json_encode(['success'=>false,'message'=>$upload['error']]); exit; }

DB::execute(
    'INSERT INTO pending_images (car_id, user_id, image_path, caption) VALUES (?,?,?,?)',
    [$carId, current_user_id(), $upload['path'], $caption ?: null]
);

echo json_encode(['success'=>true,'message'=>'Zdjęcie przesłane — czeka na akceptację admina.']);
