<?php
/**
 * RCL website admin: shared setup for every admin page.
 * Uses the site's own includes/db.php (OpenCon) so the admin reads and writes
 * with exactly the same connection settings as the public pages.
 */
declare(strict_types=1);

ob_start(); // in case db.php outputs stray whitespace after its closing tag, so sessions/redirects still work

define('SITE_ROOT', dirname(__DIR__, 2));        // .../ (folder with index.php)
define('ADMIN_SESSION_IDLE', 8 * 3600);           // log out after 8 hours idle
define('LOGIN_MAX_FAILS', 8);                     // per IP ...
define('LOGIN_WINDOW_MIN', 15);                   // ... per 15 minutes

require_once SITE_ROOT . '/includes/db.php';
require_once __DIR__ . '/images.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

session_name('rcl_admin');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

/* ---------------------------------------------------------------- database */

function db(): mysqli
{
    static $conn = null;
    if ($conn === null) {
        $conn = OpenCon();
    }
    return $conn;
}

/** Prepared query. Returns mysqli_result for SELECT, true otherwise. */
function q(string $sql, string $types = '', array $params = [])
{
    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    return $res === false ? true : $res;
}

function rows(string $sql, string $types = '', array $params = []): array
{
    return q($sql, $types, $params)->fetch_all(MYSQLI_ASSOC);
}

function row(string $sql, string $types = '', array $params = []): ?array
{
    $r = q($sql, $types, $params)->fetch_assoc();
    return $r ?: null;
}

function table_exists(string $table): bool
{
    return (bool) row("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?", 's', [$table]);
}

/* ----------------------------------------------------------------- helpers */

function h($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function post(string $key, $default = '')
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Turn a site-relative path ("images/x.jpg") into one that works from /admin/. */
function site_url(string $path): string
{
    if ($path === '' || preg_match('#^(https?:)?//#', $path)) {
        return $path;
    }
    return '../' . ltrim($path, '/');
}

function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
}

/* -------------------------------------------------------------------- CSRF */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

/** Call at the top of every POST handler. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

/* -------------------------------------------------------------------- auth */

function current_user(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    if (time() - ($_SESSION['last_seen'] ?? 0) > ADMIN_SESSION_IDLE) {
        logout();
        return null;
    }
    $_SESSION['last_seen'] = time();
    static $user = null;
    if ($user === null) {
        $user = row("SELECT id, username, name FROM web_admin_users WHERE id = ? AND active = 1", 'i', [(int) $_SESSION['admin_id']]);
        if (!$user) {
            logout();
        }
    }
    return $user;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        redirect('login.php');
    }
    return $u;
}

function login_blocked(): bool
{
    $r = row("SELECT COUNT(*) n FROM web_admin_login_attempts WHERE ip = ? AND attempted_at > NOW() - INTERVAL " . LOGIN_WINDOW_MIN . " MINUTE", 's', [client_ip()]);
    return (int) $r['n'] >= LOGIN_MAX_FAILS;
}

function attempt_login(string $username, string $password): bool
{
    $u = row("SELECT id, password_hash FROM web_admin_users WHERE username = ? AND active = 1", 's', [$username]);
    if ($u && password_verify($password, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $u['id'];
        $_SESSION['last_seen'] = time();
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            q("UPDATE web_admin_users SET password_hash = ? WHERE id = ?", 'si', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
        }
        q("UPDATE web_admin_users SET last_login = NOW() WHERE id = ?", 'i', [$u['id']]);
        q("DELETE FROM web_admin_login_attempts WHERE ip = ?", 's', [client_ip()]);
        return true;
    }
    q("INSERT INTO web_admin_login_attempts (ip, attempted_at) VALUES (?, NOW())", 's', [client_ip()]);
    q("DELETE FROM web_admin_login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY");
    return false;
}

function logout(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

function password_problem(string $pw): ?string
{
    if (strlen($pw) < 10) {
        return 'Password must be at least 10 characters.';
    }
    return null;
}

/* ---------------------------------------------------------------- ordering */

/**
 * Save a drag-and-drop order. $ids comes from the posted order[] list.
 * Writes 10, 20, 30... so new items can slot in between later.
 */
function save_order(string $table, string $pk, string $sortCol, array $ids): void
{
    $n = 0;
    foreach ($ids as $id) {
        $n += 10;
        q("UPDATE `$table` SET `$sortCol` = ? WHERE `$pk` = ?", 'ii', [$n, (int) $id]);
    }
}

function next_sort(string $table, string $sortCol, string $where = '1', string $types = '', array $params = []): int
{
    $r = row("SELECT COALESCE(MAX(`$sortCol`), 0) m FROM `$table` WHERE $where", $types, $params);
    return (int) $r['m'] + 10;
}
