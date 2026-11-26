<?php
declare(strict_types=1);

/*
 * User module – front controller (single entry point).
 * URL: app/feature-User/index.php?page=<route>   (see app/routes.php)
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Security headers: no framing (clickjacking), no MIME sniffing, limited referrer, camera only for this site.
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
// Content-Security-Policy: the browser only loads scripts/styles/fonts from this site and the services we use
// (Bootstrap + face-api on jsDelivr, Google Fonts, Google reCAPTCHA) – second barrier against XSS.
header("Content-Security-Policy: default-src 'self'; "
    . "script-src 'self' https://cdn.jsdelivr.net https://www.google.com https://www.gstatic.com; "
    . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
    . "font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; "
    . "connect-src 'self' https://cdn.jsdelivr.net https://www.google.com; "
    . "frame-src https://www.google.com; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

require_once __DIR__ . '/app/helpers.php';                 // defines base_url()/asset() for this module
require_once __DIR__ . '/../shared/helpers.php';           // shared template helpers (navActive...)

foreach (['Config', 'Logger', 'Session', 'Csrf', 'Validator', 'Mailer', 'Sms', 'Recaptcha', 'FaceMatcher', 'Notifier'] as $core) {
    require_once __DIR__ . '/app/Core/' . $core . '.php';
}
require_once __DIR__ . '/config/database.php';            // Database::getConnexion() (singleton PDO)
foreach (['User', 'UserToken', 'LoginAttempt', 'ActivityLog'] as $model) {
    require_once __DIR__ . '/app/Models/' . $model . '.php';
}
require_once __DIR__ . '/app/Controllers/Controller.php';
foreach (['Front/AuthController', 'Front/ModuleController', 'Front/PasswordController', 'Front/ProfileController',
          'Front/FaceController', 'Back/DashboardController', 'Back/UserAdminController'] as $controller) {
    require_once __DIR__ . '/app/Controllers/' . $controller . '.php';
}

Session::start();

$routes = require __DIR__ . '/app/routes.php';
$page = filter_input(INPUT_GET, 'page', FILTER_UNSAFE_RAW) ?: '';
if (!is_string($page) || !isset($routes[$page])) {
    http_response_code(404);
    $title = 'Page not found';
    require __DIR__ . '/app/Views/errors/404.php';
    exit;
}

try {
    [$class, $method] = $routes[$page];
    (new $class())->$method();
} catch (PDOException $e) {
    http_response_code(500);
    Logger::write('error', $e->getMessage());
    $title = 'Database not available';
    $technical = $e->getMessage();
    require __DIR__ . '/app/Views/errors/database.php';
}
