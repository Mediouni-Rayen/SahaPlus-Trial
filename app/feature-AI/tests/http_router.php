<?php
declare(strict_types=1);

/* Router for the HTTP test: runs the REAL index.php with an SQLite database instead of MySQL.
 *   php -S 127.0.0.1:8098 tests/http_router.php      (see tests/http_test.sh) */
$file = __DIR__ . '/../.test-http.sqlite';
$root = dirname(__DIR__);
$path = parse_url((string)$_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && $path !== '/index.php' && is_file($root . $path)) {
    return false;   // static files (css, js)
}
require_once $root . '/app/Models/Database.php';
require_once __DIR__ . '/sqlite_harness.php';
harness_install($file);
chdir($root);
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $root . '/index.php';
