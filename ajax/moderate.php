<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success'=>false]); exit; }
if (!is_admin())    { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Brak uprawnień.']); exit; }
if (!csrf_verify()) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Błąd CSRF.']); exit; }

$action = $_POST['action'] ?? '';
$id     = sanitize_int($_POST['id'] ?? null);

if (!$id) { echo json_encode(['success'=>false,'message'=>'Brak ID.']); exit; }

$uid = current_user_id();

switch ($action) {

	// Zdjęcia
	case 'approve_image':
		$img = DB::fetchOne("SELECT * FROM pending_images WHERE id=? AND status='pending'", [$id]);
		if (!$img) { echo json_encode(['success'=>false,'message'=>'Nie znaleziono.']); exit; }
		DB::execute('INSERT INTO car_gallery (car_id, image_path, caption) VALUES (?,?,?)',
			[$img['car_id'], $img['image_path'], $img['caption']]);
		DB::execute("UPDATE pending_images SET status='approved', reviewed_by=?, reviewed_at=NOW() WHERE id=?", [$uid,$id]);
		echo json_encode(['success'=>true,'message'=>'Zdjęcie zatwierdzone.']);
		break;

	case 'reject_image':
		$img = DB::fetchOne('SELECT image_path FROM pending_images WHERE id=?', [$id]);
		if (!$img) { echo json_encode(['success'=>false,'message'=>'Nie znaleziono.']); exit; }
		delete_upload($img['image_path']);
		DB::execute("UPDATE pending_images SET status='rejected', reviewed_by=?, reviewed_at=NOW() WHERE id=?", [$uid,$id]);
		echo json_encode(['success'=>true,'message'=>'Zdjęcie odrzucone.']);
		break;

	// Opisy
	case 'approve_description':
		$desc = DB::fetchOne("SELECT * FROM pending_descriptions WHERE id=? AND status='pending'", [$id]);
		if (!$desc) { echo json_encode(['success'=>false,'message'=>'Nie znaleziono.']); exit; }
		DB::execute('UPDATE cars SET description=? WHERE id=?', [$desc['description'], $desc['car_id']]);
		DB::execute("UPDATE pending_descriptions SET status='approved', reviewed_by=?, reviewed_at=NOW() WHERE id=?", [$uid,$id]);
		echo json_encode(['success'=>true,'message'=>'Opis zatwierdzony.']);
		break;

	case 'reject_description':
		$desc = DB::fetchOne('SELECT id FROM pending_descriptions WHERE id=?', [$id]);
		if (!$desc) { echo json_encode(['success'=>false,'message'=>'Nie znaleziono.']); exit; }
		DB::execute("UPDATE pending_descriptions SET status='rejected', reviewed_by=?, reviewed_at=NOW() WHERE id=?", [$uid,$id]);
		echo json_encode(['success'=>true,'message'=>'Opis odrzucony.']);
		break;

	// Samochody
	case 'approve_car':
		$pc = DB::fetchOne("SELECT * FROM pending_cars WHERE id=? AND status='pending'", [$id]);
		if (!$pc) { echo json_encode(['success'=>false,'message'=>'Nie znaleziono.']); exit; }

		// Przenieś zdjęcie z pending/ do cars/ (jeśli było dołączone)
		$main_image = null;
		if (!empty($pc['image_path'])) {
			$srcPath = rtrim(UPLOAD_DIR, '/') . '/' . $pc['image_path'];
			$filename = basename($pc['image_path']);
			$destDir  = rtrim(UPLOAD_DIR, '/') . '/cars/';
			if (!is_dir($destDir)) mkdir($destDir, 0775, true);
			$destPath = $destDir . $filename;
			if (file_exists($srcPath) && rename($srcPath, $destPath)) {
				$main_image = 'cars/' . $filename;
			}
		}

		DB::insert(
			'INSERT INTO cars (make,model,variant,type_id,year_from,year_to,engine,power_hp,torque_nm,
			                   drivetrain,transmission,body_style,seats,country,description,added_by,main_image)
			 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
			[$pc['make'],$pc['model'],$pc['variant'],$pc['type_id'],$pc['year_from'],$pc['year_to'],
			 $pc['engine'],$pc['power_hp'],$pc['torque_nm'],$pc['drivetrain'],$pc['transmission'],
			 $pc['body_style'],$pc['seats'],$pc['country'],$pc['description'],$pc['user_id'],$main_image]
		);
		DB::execute("UPDATE pending_cars SET status='approved', reviewed_by=?, reviewed_at=NOW() WHERE id=?", [$uid,$id]);
		echo json_encode(['success'=>true,'message'=>'Samochód zatwierdzony i dodany do bazy.']);
		break;

	case 'reject_car':
		$pc = DB::fetchOne('SELECT id FROM pending_cars WHERE id=?', [$id]);
		if (!$pc) { echo json_encode(['success'=>false,'message'=>'Nie znaleziono.']); exit; }
		DB::execute("UPDATE pending_cars SET status='rejected', reviewed_by=?, reviewed_at=NOW() WHERE id=?", [$uid,$id]);
		echo json_encode(['success'=>true,'message'=>'Propozycja odrzucona.']);
		break;

	default:
		echo json_encode(['success'=>false,'message'=>'Nieznana akcja.']);
}
