<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success'=>false]); exit; }
if (!is_logged_in()) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Musisz być zalogowany.']); exit; }
if (!csrf_verify())  { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Błąd CSRF.']); exit; }

$carId  = sanitize_int($_POST['car_id'] ?? null);
$action = $_POST['action'] ?? 'toggle';
$userId = current_user_id();

if (!$carId) { echo json_encode(['success'=>false,'message'=>'Brak ID.']); exit; }

if ($action === 'remove') {
	DB::execute('DELETE FROM bookmarks WHERE user_id=? AND car_id=?', [$userId, $carId]);
	echo json_encode(['success'=>true,'added'=>false]);
	exit;
}

$existing = DB::fetchOne('SELECT id FROM bookmarks WHERE user_id=? AND car_id=?', [$userId, $carId]);
if ($existing) {
	DB::execute('DELETE FROM bookmarks WHERE id=?', [$existing['id']]);
	echo json_encode(['success'=>true,'added'=>false]);
} else {
	DB::execute('INSERT INTO bookmarks (user_id, car_id) VALUES (?,?)', [$userId, $carId]);
	echo json_encode(['success'=>true,'added'=>true]);
}
