<?php
declare(strict_types=1);

/**
 * Saha+ – shared access guard.
 *
 * Every module uses the SAME accounts (table `user`, managed by app/feature-User).
 * Include this file in a module's index.php to know who is logged in and protect pages by role:
 *
 *   require_once __DIR__ . '/../shared/auth/guard.php';
 *   saha_session_start();                       // instead of session_start()
 *   saha_require_role('admin');                 // Back Office page: admins only
 *   saha_require_permission('recordings.review');
 *   $me = saha_current_user();                  // null or ['id', 'first_name', 'last_name', 'email', 'role']
 *
 * Not logged in  -> redirected to the User module login page, then back to the requested page.
 * Wrong role     -> 403 page.
 * The role is re-read from the database on every request (a block / role change applies immediately).
 */

/** Same secure session as the User module (cookie PHPSESSID shared by every module, path "/"). */
function saha_session_start(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
    }
    // logout after inactivity (same limit as the User module)
    $limit = (int)(saha_user_config()['security']['session_idle_minutes'] ?? 30) * 60;
    if (isset($_SESSION['user_id'], $_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > $limit) {
        unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name']);
        $_SESSION['_flash'][] = ['type' => 'warning', 'message' => 'You were logged out after ' . ($limit / 60) . ' minutes of inactivity.'];
    }
    $_SESSION['last_activity'] = time();
}

/** @return array<string, mixed> settings of the User module (config/app.php + private app.local.php) */
function saha_user_config(): array
{
    static $config = null;
    if ($config === null) {
        $dir = __DIR__ . '/../../feature-User/config';
        $local = is_file($dir . '/app.local.php') ? require $dir . '/app.local.php' : [];
        $config = array_replace_recursive(require $dir . '/app.php', is_array($local) ? $local : []);
    }
    return $config;
}

/** The logged-in user (re-read from the database), or null. */
function saha_current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id)) {
        return null;
    }
    try {
        $db = saha_user_config()['db'];
        $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']),
            $db['user'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
        $stmt = $pdo->prepare('SELECT id, first_name, last_name, email, role, status FROM user WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return null;                    // database unavailable -> nobody is considered logged in (fail closed)
    }
    if (!$row || $row['status'] !== 'active') {
        unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name']);
        return null;
    }
    $_SESSION['user_role'] = $row['role'];
    unset($row['status']);
    $row['id'] = (int)$row['id'];
    return $user = $row;
}

function saha_can(string $permission): bool
{
    static $rules = null;
    $rules ??= require __DIR__ . '/../../feature-User/config/permissions.php';
    $user = saha_current_user();
    return $user !== null && in_array($user['role'], $rules[$permission] ?? [], true);
}

/** URL of a page of the User module, e.g. saha_user_url('login'). */
function saha_user_url(string $page): string
{
    $app = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/app/x/index.php'), 2)), '/');
    return $app . '/feature-User/index.php?page=' . rawurlencode($page);
}

function saha_require_login(): array
{
    $user = saha_current_user();
    if ($user === null) {
        $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? '';
        $_SESSION['_flash'][] = ['type' => 'info', 'message' => 'Please log in to continue.'];
        header('Location: ' . saha_user_url('login'));
        exit;
    }
    return $user;
}

function saha_require_role(string ...$roles): array
{
    $user = saha_require_login();
    if (!in_array($user['role'], $roles, true)) {
        saha_forbidden($user);
    }
    return $user;
}

function saha_require_permission(string $permission): array
{
    $user = saha_require_login();
    if (!saha_can($permission)) {
        saha_forbidden($user);
    }
    return $user;
}

function saha_forbidden(array $user): never
{
    http_response_code(403);
    $esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $labels = ['patient' => 'Patient', 'therapist' => 'Therapist', 'admin' => 'Administrator'];
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Access denied | Saha+</title></head>'
        . '<body style="display:grid;place-items:center;min-height:100vh;margin:0;background:#f3f6fc;font-family:system-ui,sans-serif;color:#131b36">'
        . '<main style="max-width:440px;padding:2.5rem 2rem;border-radius:22px;background:#ffffff;box-shadow:0 8px 24px rgba(20, 58, 140,.09);text-align:center">'
        . '<p style="margin:0;color:#d91c4b;font-size:3.5rem;font-weight:700">403</p><h1>Access denied</h1>'
        . '<p>Your role (<strong>' . $esc($labels[$user['role']] ?? $user['role']) . '</strong>) does not allow you to open this page.</p>'
        . '<a href="' . $esc(saha_user_url('profile')) . '" style="display:inline-block;padding:.7rem 1.2rem;border-radius:999px;background:#143a8c;color:#f3f6fc;text-decoration:none">Back to my account</a>'
        . '</main></body></html>';
    exit;
}
