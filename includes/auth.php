<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => false,     
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
    session_regenerate_id(false);
}

// CSRF
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function csrf_verify(): bool {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function csrf_abort(): void {
    if (!csrf_verify()) {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'Nieprawidłowy token CSRF.']));
    }
}

// Session helpers
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

function is_admin(): bool {
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'admin';
}

function current_user_id(): ?int {
    return $_SESSION['user_id'] ?? null;
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    static $user = null;
    if ($user === null) {
        $user = DB::fetchOne(
            'SELECT id, username, email, role, bio FROM users WHERE id = ?',
            [current_user_id()]
        );
    }
    return $user ?: null;
}

function require_login(string $redirect = 'index.php'): void {
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Musisz być zalogowany, aby uzyskać dostęp do tej strony.';
        $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . SITE_URL . '/pages/login.php');
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        $_SESSION['flash_error'] = 'Brak uprawnień do tej operacji.';
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}

// Flash messages
function flash(string $key, string $message): void {
    $_SESSION['flash_' . $key] = $message;
}

function get_flash(string $key): ?string {
    $msg = $_SESSION['flash_' . $key] ?? null;
    unset($_SESSION['flash_' . $key]);
    return $msg;
}

// Login / logout
function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = (int)$user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['username'];
    DB::execute('UPDATE users SET last_login = NOW() WHERE id = ?', [$user['id']]);
}

function logout_user(): void {
    // Wyczyść dane sesji
    $_SESSION = [];

    // Usuń ciasteczko sesji z przeglądarki
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }

    // Zniszcz sesję
    session_destroy();
}

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function sanitize_int(?string $val): ?int {
    if ($val === null || $val === '') return null;
    return filter_var($val, FILTER_VALIDATE_INT) !== false ? (int)$val : null;
}
