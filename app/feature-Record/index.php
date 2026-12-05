<?php
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '0');

/*
 * SafeSpace (Record module) – entry point (front controller / router).
 * Every request goes through this file:  index.php?page=<route key>
 * It sends the security headers, starts the shared Saha+ session, loads the classes,
 * finds the route in app/routes.php and calls the controller method.
 * Access rules (logged in / therapist / admin) are checked at the start of each controller method.
 */

// ---- Security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(self), microphone=(self), geolocation=()');
header("Content-Security-Policy: default-src 'self'; "
    . "script-src 'self' https://cdn.jsdelivr.net; "
    . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
    . "font-src 'self' https://fonts.gstatic.com; "
    . "img-src 'self' data: blob:; media-src 'self' blob:; "
    . "connect-src 'self' https://cdn.jsdelivr.net; "
    . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

/*
 * URL helpers. The theme lives in app/shared/ (one folder above this module), so:
 *   base_url('index.php?page=record')       -> a page of THIS module
 *   asset('assets/css/record.css')          -> a file of THIS module
 *   asset('shared/assets/css/tokens.css')   -> a file of the shared Saha+ kit
 * shared/helpers.php skips functions that are already defined, so these versions win.
 */
function base_url(string $path = ''): string
{
    $base = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
    return $base . '/' . ltrim($path, '/');
}
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $shared = str_starts_with($path, 'shared/');
    // "?v=<last change time>": after an update, browsers download the new file instead of an old cached copy
    $file = ($shared ? dirname(__DIR__) : __DIR__) . '/' . $path;
    $version = is_file($file) ? '?v=' . filemtime($file) : '';
    return ($shared ? base_url('../' . $path) : base_url($path)) . $version;
}

// ---- Saha+ accounts (User module): shared secure session, login and roles
require_once __DIR__ . '/../shared/auth/guard.php';
saha_session_start();

require_once __DIR__ . '/../shared/helpers.php';      // navActive(), e()
require_once __DIR__ . '/app/Services/Schema.php';
require_once __DIR__ . '/app/Services/SmsNotifier.php';
require_once __DIR__ . '/app/Services/WellbeingInsight.php';
require_once __DIR__ . '/config/database.php';        // Database::getConnexion()
require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/app/Models/Recording.php';
require_once __DIR__ . '/app/Models/ReflectionPrompt.php';
require_once __DIR__ . '/app/Models/SessionFollowUp.php';
require_once __DIR__ . '/app/Models/SessionCheckin.php';
require_once __DIR__ . '/app/Models/SmsNotification.php';
require_once __DIR__ . '/app/Controllers/Controller.php';
require_once __DIR__ . '/app/Controllers/Front/RecordController.php';
require_once __DIR__ . '/app/Controllers/Back/ReviewController.php';
require_once __DIR__ . '/app/Controllers/Back/CareAdminController.php';

$routes = require __DIR__ . '/app/routes.php';
$page = (string)(filter_input(INPUT_GET, 'page', FILTER_UNSAFE_RAW) ?: 'record');
if (!isset($routes[$page])) {
    http_response_code(404);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Not found</title><body><main><h1>Page not found</h1><a href="index.php">Open SafeSpace</a></main></body></html>';
    exit;
}

[$class, $method] = $routes[$page];
try {
    (new $class())->$method();
} catch (PDOException $exception) {
    error_log('[SafeSpace] ' . $exception->getMessage());
    http_response_code(500);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Database error</title><body style="font-family:sans-serif;max-width:640px;margin:3rem auto">'
        . '<h1>SafeSpace – database not available</h1>'
        . '<ol><li>Start <strong>MySQL</strong> in the XAMPP control panel.</li>'
        . '<li>Install the accounts first: import <code>app/feature-User/database/user.sql</code> in phpMyAdmin.</li>'
        . '<li>Then import <code>app/feature-Record/database/record.sql</code>.</li></ol>'
        . '<p>The MySQL settings are the ones of the User module (<code>app/feature-User/config/app.local.php</code>).</p></body></html>';
}
