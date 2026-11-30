<?php
// Pathways to Scholarships
// Iteration 2: Shared Security Helpers

// Escape text before displaying it in HTML.
// This helps prevent cross-site scripting (XSS).
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Start a PHP session when needed.
// Sessions allow us to store a CSRF token between requests.
function ensure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set(
            'session.cookie_secure',
            is_https_request() ? '1' : '0'
        );
        session_start();
    }

    $now = time();
    $lastActivity = $_SESSION['last_activity_at'] ?? null;

    if (
        isset($_SESSION['user_id']) &&
        (!is_int($lastActivity) || $now - $lastActivity > 1800)
    ) {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    $_SESSION['last_activity_at'] = $now;
}

function is_https_request(): bool
{
    $https = $_SERVER['HTTPS'] ?? '';

    return in_array(
        strtolower((string) $https),
        ['on', '1'],
        true
    );
}

function require_secure_auth_transport(): void
{
    if ((!defined('APP_DEBUG') || !APP_DEBUG) && !is_https_request()) {
        http_response_code(400);
        exit('HTTPS is required for account access.');
    }
}

// Create or retrieve the current session's CSRF token.
// Forms include this token to help prevent forged submissions.
function csrf_token(): string
{
    ensure_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Verify that a submitted token matches the session token.
function verify_csrf_token(mixed $submittedToken): bool
{
    ensure_session();

    return is_string($submittedToken)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submittedToken);
}

// Return the signed-in user's ID, or null when the session is anonymous.
function current_user_id(): ?int
{
    ensure_session();

    $userId = $_SESSION['user_id'] ?? null;

    return is_int($userId) && $userId > 0 ? $userId : null;
}

function current_user_role(): ?string
{
    ensure_session();

    $role = $_SESSION['role_name'] ?? null;

    return is_string($role) ? $role : null;
}

function current_user_name(): ?string
{
    ensure_session();

    $name = $_SESSION['full_name'] ?? null;

    return is_string($name) ? $name : null;
}

function sign_in_user(int $userId, string $roleName, string $fullName): void
{
    require_secure_auth_transport();
    ensure_session();
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);

    $_SESSION['user_id'] = $userId;
    $_SESSION['role_name'] = $roleName;
    $_SESSION['full_name'] = $fullName;
}

function sign_out_user(): void
{
    ensure_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => 'Lax',
        ]);
    }

    session_destroy();
}

function require_login(): void
{
    require_secure_auth_transport();

    if (current_user_id() === null) {
        header('Location: /pages/login.php', true, 303);
        exit;
    }
}

function require_role(string|array $requiredRoles): void
{
    require_login();

    $roles = is_array($requiredRoles) ? $requiredRoles : [$requiredRoles];

    if (!in_array(current_user_role(), $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}
