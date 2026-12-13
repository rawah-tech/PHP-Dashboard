<?php
declare(strict_types=1);

/** Shared session and request guards. Configure HTTPS at the web server in production. */
function dashboard_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function dashboard_csrf_token(): string
{
    dashboard_start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function dashboard_verify_csrf(): void
{
    $received = $_POST['csrf_token'] ?? null;
    if (!is_string($received) || !hash_equals(dashboard_csrf_token(), $received)) {
        http_response_code(403);
        exit('Invalid request token. Refresh the page and try again.');
    }
}

function dashboard_login_url(): string
{
    $path = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
    if (in_array(basename($path), ['exsl', 'fpdf'], true)) {
        $path = dirname($path);
    }
    return rtrim($path, '/') . '/auth-signin.php';
}

function dashboard_require_login(): void
{
    dashboard_start_session();
    if (empty($_SESSION['user_id']) || !is_numeric($_SESSION['user_id']) ||
        !in_array($_SESSION['usertype'] ?? '', ['Admin', 'Supervisor', 'Merchant', 'User'], true)) {
        header('Location: ' . dashboard_login_url(), true, 302);
        exit;
    }
}

function dashboard_require_admin(): void
{
    dashboard_require_login();
    if (($_SESSION['usertype'] ?? '') !== 'Admin') {
        http_response_code(403);
        exit('Administrator access required.');
    }
}

function dashboard_sign_out(): void
{
    dashboard_start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

function dashboard_flash_redirect(string $page, string $message, string $level = 'warning'): void
{
    $_SESSION['status'] = $message;
    $_SESSION['status_code'] = $level;
    header('Location: ' . $page, true, 303);
    exit;
}
