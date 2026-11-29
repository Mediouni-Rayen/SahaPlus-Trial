<?php
declare(strict_types=1);

/**
 * Secure session handling.
 * - cookie not readable by JavaScript (HttpOnly) and not sent by other sites (SameSite=Lax)
 * - session id only accepted from the cookie (no ?PHPSESSID= in URLs)
 * - new session id after login (protects against session fixation)
 * - automatic logout after inactivity
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::checkIdleTimeout();
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        // default cookie name PHPSESSID, shared by every Saha+ module (path '/')
        session_set_cookie_params([
            'lifetime' => 0,           // until the browser is closed
            'path' => '/',             // shared by every Saha+ module
            'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
        self::checkIdleTimeout();
    }

    private static function checkIdleTimeout(): void
    {
        $limit = (int)Config::get('security.session_idle_minutes', 30) * 60;
        $last = $_SESSION['last_activity'] ?? null;
        if (isset($_SESSION['user_id']) && $last !== null && time() - (int)$last > $limit) {
            self::destroy();
            self::start();
            self::flash('warning', 'You were logged out after ' . ($limit / 60) . ' minutes of inactivity.');
        }
        $_SESSION['last_activity'] = time();
    }

    /** Call right after a successful login. */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'],
                'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => $p['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }

    /** One-time message shown on the next page. Types: success, error, warning, info. */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type: string, message: string}> */
    public static function takeFlashes(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $messages;
    }

    /** Keep the submitted values to refill a form after a validation error. */
    public static function keepOldInput(array $input): void
    {
        unset($input['password'], $input['password_confirm'], $input['current_password'], $input['_csrf'], $input['recaptcha_token']);
        $_SESSION['_old'] = $input;
    }

    public static function takeOldInput(): array
    {
        $old = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
        return $old;
    }

    /** @param array<string, string> $errors */
    public static function keepErrors(array $errors): void
    {
        $_SESSION['_errors'] = $errors;
    }

    /** @return array<string, string> */
    public static function takeErrors(): array
    {
        $errors = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_errors']);
        return $errors;
    }
}
