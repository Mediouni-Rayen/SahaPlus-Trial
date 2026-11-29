<?php
declare(strict_types=1);

require_once __DIR__ . '/../shared/auth/guard.php';
saha_session_start();

// Keep security headers consistent with the Saha+ User module.
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/ui-kit/helpers.php';
require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/app/Controllers/Controller.php';
require_once __DIR__ . '/app/Models/Database.php';

$models = [
    'HealthRecord',
    'HealthGoal',
    'Medication',
    'MedicationSchedule',
    'IntakeLog',
];

foreach ($models as $model) {
    require_once __DIR__ . '/app/Models/' . $model . '.php';
}

$controllers = [
    'Front/HealthDashboardController',
    'Front/HealthRecordController',
    'Front/TreatmentController',
    'Back/HealthDashboardAdminController',
    'Back/HealthRecordAdminController',
    'Back/TreatmentAdminController',
];

foreach ($controllers as $controller) {
    require_once __DIR__ . '/app/Controllers/' . $controller . '.php';
}

$routes = require __DIR__ . '/app/routes.php';
$page = (string) ($_GET['page'] ?? 'dashboard');

// Health information is private: every route requires an active Saha+ account.
// Administrative routes are restricted to users with the admin role.
if (str_starts_with($page, 'admin-')) {
    saha_require_role('admin');
} else {
    saha_require_login();
}


if ($page === 'coming-soon') {
    $modules = [
        'home' => 'Home',
        'body-atlas' => 'Body Atlas',
        'health-map' => 'Health Map',
        'blood-donation' => 'Blood Donation',
        'mental-health' => 'Mental Health SafeSpace',
        'health-guide' => 'AI Health Assistant',
    ];
    $module = (string) ($_GET['module'] ?? 'home');
    $title = $modules[$module] ?? 'Coming soon';
    $currentPage = $module;
    $GLOBALS['currentPage'] = $currentPage;
    $breadcrumb = ['Saha+', $title];
    $stylesheets = [];
    $scripts = [];
    ob_start();
    require __DIR__ . '/app/Views/pages/front/coming_soon.php';
    $content = (string) ob_get_clean();
    require __DIR__ . '/ui-kit/app/Views/layout_kit.php';
    exit;
}

if (!isset($routes[$page])) {
    http_response_code(404);
    echo 'Page not found.';
    exit;
}

[$class, $method] = $routes[$page];

try {
    (new $class())->$method();
} catch (Throwable $exception) {
    error_log('[HealthTracker] ' . $exception);
    http_response_code(500);

    $isDatabaseDriverMissing = $exception instanceof PDOException
        && str_contains(strtolower($exception->getMessage()), 'could not find driver');

    if ($isDatabaseDriverMissing) {
        $message = 'PHP is missing the PDO MySQL extension. Enable extension=pdo_mysql in the php.ini used by XAMPP, then restart Apache.';
    } elseif ($exception instanceof PDOException) {
        $message = 'The database connection failed. Start MySQL in XAMPP, verify config/database.php, and import database/health_tracker.sql into the health_tracker database.';
    } else {
        $message = 'An application error occurred. Check the PHP error log for the technical details.';
    }
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Health Tracker - Setup required</title>
        <style>
            body { margin: 0; padding: 3rem 1rem; background: #f6f1e7; color: #24352d; font: 16px/1.6 Arial, sans-serif; }
            main { max-width: 680px; margin: auto; padding: 2rem; background: #fff; border-radius: 16px; box-shadow: 0 8px 30px #24352d12; }
            h1 { margin-top: 0; }
        </style>
    </head>
    <body>
        <main>
            <h1>Health Tracker needs a little setup</h1>
            <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <p>Once the requirement is fixed, refresh this page.</p>
        </main>
    </body>
    </html>
    <?php
}
