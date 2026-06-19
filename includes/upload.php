<?php
if (!defined('SITE_NAME')) require_once __DIR__ . '/config.php';

function handle_image_upload(array $file, string $subdir = 'posters'): array
{
    // Sprawdź błąd uploadu
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msgs = [
            UPLOAD_ERR_INI_SIZE   => 'Plik jest za duży (limit php.ini).',
            UPLOAD_ERR_FORM_SIZE  => 'Plik jest za duży.',
            UPLOAD_ERR_PARTIAL    => 'Plik przesłany tylko częściowo.',
            UPLOAD_ERR_NO_FILE    => 'Nie wybrano pliku.',
            UPLOAD_ERR_NO_TMP_DIR => 'Brak katalogu tymczasowego.',
            UPLOAD_ERR_CANT_WRITE => 'Błąd zapisu na dysku.',
            UPLOAD_ERR_EXTENSION  => 'Upload zablokowany przez rozszerzenie PHP.',
        ];
        return ['path' => null, 'error' => $msgs[$file['error']] ?? 'Nieznany błąd uploadu (' . $file['error'] . ').'];
    }

    // Sprawdź rozmiar
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['path' => null, 'error' => 'Plik przekracza limit ' . (MAX_FILE_SIZE / 1024 / 1024) . ' MB.'];
    }

    // Sprawdź MIME
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);

    if (!in_array($mime, ALLOWED_IMG_TYPES, true)) {
        return ['path' => null, 'error' => 'Dozwolone formaty: JPEG, PNG, WebP. Wykryto: ' . $mime];
    }

    // Sprawdź czy to prawdziwy obraz przez GD
    $imgInfo = @getimagesize($file['tmp_name']);
    if ($imgInfo === false) {
        return ['path' => null, 'error' => 'Plik nie jest prawidłowym obrazem.'];
    }

    // Rozszerzenie na podstawie MIME
    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => 'jpg',
    };

    // Bezpieczna unikalna nazwa
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;

    // Upewnienie się że katalog istnieje i jest zapisywalny
    $dir = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $subdir . DIRECTORY_SEPARATOR;

    if (!is_dir($dir)) {
        if (!mkdir($dir, 0775, true)) {
            return ['path' => null, 'error' => 'Nie można utworzyć katalogu uploads/' . $subdir . '/. Sprawdź uprawnienia.'];
        }
    }

    if (!is_writable($dir)) {
        return ['path' => null, 'error' => 'Katalog uploads/' . $subdir . '/ nie jest zapisywalny. Nadaj uprawnienia 775.'];
    }

    $destination = $dir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['path' => null, 'error' => 'Błąd podczas przenoszenia pliku. Sprawdź uprawnienia katalogu uploads/.'];
    }

    // Zwróć ścieżkę relatywną względem /uploads/
    return ['path' => $subdir . '/' . $filename, 'error' => null];
}

function delete_upload(?string $path): void
{
    if ($path === null || $path === '') return;

    $path = ltrim(str_replace('\\', '/', $path), '/');

    $full = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);

    // Sprawdź czy plik jest wewnątrz katalogu uploads
    $realUpload = realpath(UPLOAD_DIR);
    $realFile   = realpath($full);

    if ($realFile === false) return;
    if ($realUpload === false) return;
    
    if (strpos($realFile, $realUpload) !== 0) {
        error_log('delete_upload: próba usunięcia pliku poza uploads/: ' . $full);
        return;
    }

    @unlink($realFile);
}

function upload_url(?string $path, string $placeholder = ''): string
{
    if (empty($path)) return $placeholder;
    return rtrim(UPLOAD_URL, '/') . '/' . ltrim($path, '/');
}
