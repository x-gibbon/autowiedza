<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success'=>false]); exit; }
if (!is_logged_in()) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Musisz być zalogowany.']); exit; }
if (!csrf_verify())  { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Błąd CSRF.']); exit; }

$commentId = sanitize_int($_POST['comment_id'] ?? null);
if (!$commentId) { echo json_encode(['success'=>false,'message'=>'Brak ID.']); exit; }

$comment = DB::fetchOne('SELECT user_id FROM comments WHERE id=?', [$commentId]);
if (!$comment) { echo json_encode(['success'=>false,'message'=>'Nie znaleziono.']); exit; }

if (!is_admin() && $comment['user_id'] !== current_user_id()) {
	http_response_code(403);
	echo json_encode(['success'=>false,'message'=>'Brak uprawnień.']);
	exit;
}

DB::execute('DELETE FROM comments WHERE id=?', [$commentId]);
echo json_encode(['success'=>true]);
