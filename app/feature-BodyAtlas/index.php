<?php
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/ui-kit/helpers.php';
require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/app/Controllers/Controller.php';
foreach (['Database', 'Organ', 'Symptom'] as $model) {
    require_once __DIR__ . '/app/Models/' . $model . '.php';
}
foreach (['Front/BodyAtlasController', 'Front/AuthController', 'Back/OrganAdminController', 'Back/SymptomAdminController', 'Back/UserAdminController'] as $controller) {
    require_once __DIR__ . '/app/Controllers/' . $controller . '.php';
}

$routes = require __DIR__ . '/app/routes.php';
$page = filter_input(INPUT_GET, 'page', FILTER_UNSAFE_RAW) ?: 'body-atlas';
if (!isset($routes[$page])) {
    http_response_code(404);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Not found</title><body><main><h1>Page not found</h1><a href="index.php?page=body-atlas">Open Body Atlas</a></main></body></html>';
    exit;
}

[$class, $method] = $routes[$page];
try {
    (new $class())->$method();
} catch (PDOException $exception) {
    http_response_code(500);
    $detail = htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Database error</title><body style="font-family:sans-serif;max-width:640px;margin:3rem auto">'
        . '<h1>Body Atlas – database not available</h1>'
        . '<ol><li>Start <strong>MySQL</strong>.</li>'
        . '<li>Import <code>app/feature-BodyAtlas/database/body_atlas.sql</code> (or run <code>php app/feature-BodyAtlas/database/install.php</code>).</li>'
        . '<li>If the detail below says <em>Access denied</em>: copy <code>config/database.local.example.php</code> to <code>config/database.local.php</code> and put your MySQL user and password in it.</li></ol>'
        . '<p><small>Technical detail: ' . $detail . '</small></p></body></html>';
}
