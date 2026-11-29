<?php
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');

/*
 * AI Health Assistant - entry point (front controller / router).
 * Every request goes through this file:  index.php?page=<route key>
 * It loads the classes, finds the route in app/routes.php and calls the controller method.
 */

// Saha+ accounts (User module): shared secure session (also used by the Back Office for messages and CSRF) + role checks
require_once __DIR__ . '/../shared/auth/guard.php';
saha_session_start();

require_once __DIR__ . '/ui-kit/helpers.php';          // base_url(), asset(), navActive()
require_once __DIR__ . '/app/helpers.php';             // e(), text_length()
require_once __DIR__ . '/app/Controllers/Controller.php';
foreach (['Database', 'Source', 'KnowledgeEntry', 'KnowledgeChunk', 'TriageRule', 'Message', 'Conversation', 'AssistantSetting'] as $model) {
    require_once __DIR__ . '/app/Models/' . $model . '.php';
}
// RAG services (order does not matter: classes are only used at run time)
foreach (['RagException', 'LlmClient', 'Chunker', 'Embedder', 'Retriever', 'RagService'] as $service) {
    require_once __DIR__ . '/app/Services/Rag/' . $service . '.php';
}
foreach ([
    'Front/AssistantController',
    'Back/AssistantLogsController', 'Back/KnowledgeBaseController',
    'Back/TriageRulesController', 'Back/AssistantSettingsController',
] as $controller) {
    require_once __DIR__ . '/app/Controllers/' . $controller . '.php';
}

$routes = require __DIR__ . '/app/routes.php';
$page = filter_input(INPUT_GET, 'page', FILTER_UNSAFE_RAW) ?: 'assistant';
if (!isset($routes[$page])) {
    http_response_code(404);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Not found</title><body><main><h1>Page not found</h1><a href="index.php?page=assistant">Open assistant</a></main></body></html>';
    exit;
}

// Back Office pages are reserved to administrators; only the assistant itself stays public
if (!in_array($page, ['assistant', 'assistant-ask', 'coming-soon'], true)) {
    saha_require_role('admin');
}

[$class, $method] = $routes[$page];
try {
    (new $class())->$method();
} catch (PDOException $exception) {
    // The database is not reachable or not imported yet: explain how to fix it instead of a raw error.
    http_response_code(500);
    $detail = htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Database error</title><body style="font-family:sans-serif;max-width:640px;margin:3rem auto">'
        . '<h1>AI Assistant – database not available</h1>'
        . '<ol><li>Start <strong>MySQL</strong> in the XAMPP control panel.</li>'
        . '<li>Import <code>app/feature-AI/database/saha_ai.sql</code> in phpMyAdmin.</li>'
        . '<li>If the detail below says <em>Access denied</em>: your MySQL user or password is different. Copy '
        . '<code>config/database.local.example.php</code> to <code>config/database.local.php</code> and put your own user and password in it.</li></ol>'
        . '<p><small>Technical detail: ' . $detail . '</small></p></body></html>';
}
