<?php
/**
 * Session, Authentication & CSRF Helpers
 */

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 86400 * 7,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(?string $token = null): bool
{
    $token = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($_SESSION['csrf_token']) || !is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }
    if (empty($_SESSION['user_id'])) {
        $cached = null;
        return null;
    }
    $user = db_fetch_one('SELECT id, first_name, surname, email, mobile, role, is_active, created_at FROM users WHERE id = ? AND is_active = 1', [(int)$_SESSION['user_id']]);
    $cached = $user;
    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['user_role']);
    }
    return $cached;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function login_user_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_role'] = $user['role'];
}

function require_login(?string $redirectTo = null): array
{
    $user = current_user();
    if ($user) {
        return $user;
    }
    $next = $redirectTo ?? ($_SERVER['REQUEST_URI'] ?? '/');
    header('Location: ' . APP_BASE_URL . '/login.php?next=' . urlencode($next));
    exit;
}

function require_admin(): array
{
    $user = current_user();
    if ($user && $user['role'] === 'admin') {
        return $user;
    }
    header('Location: ' . APP_BASE_URL . '/admin/index.php?login=1');
    exit;
}
