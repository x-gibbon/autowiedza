<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success'=>false]); exit; }
if (!is_logged_in()) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Musisz być zalogowany.']); exit; }
if (!csrf_verify())  { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Błąd CSRF.']); exit; }

$carId       = sanitize_int($_POST['car_id'] ?? null);
$description = trim($_POST['description'] ?? '');

if (!$carId) { echo json_encode(['success'=>false,'message'=>'Brak ID samochodu.']); exit; }
if (mb_strlen($description) < 20)   { echo json_encode(['success'=>false,'message'=>'Opis jest za krótki (min. 20 znaków).']); exit; }
if (mb_strlen($description) > 5000) { echo json_encode(['success'=>false,'message'=>'Opis jest za długi (max. 5000 znaków).']); exit; }

// Sprawdź czy użytkownik nie ma już oczekującego opisu dla tego auta
$existing = DB::fetchOne(
    'SELECT id FROM pending_descriptions WHERE car_id=? AND user_id=? AND status="pending"',
    [$carId, current_user_id()]
);
if ($existing) {
    echo json_encode(['success'=>false,'message'=>'Masz już oczekujący opis dla tego samochodu.']); exit;
}

DB::execute(
    'INSERT INTO pending_descriptions (car_id, user_id, description) VALUES (?,?,?)',
    [$carId, current_user_id(), $description]
);

echo json_encode(['success'=>true,'message'=>'Opis przesłany — czeka na akceptację admina.']);
