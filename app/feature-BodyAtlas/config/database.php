<?php
/*
 * Database settings of the Body Atlas module.
 * Uses the shared `saha_plus` database.
 *
 * If your MySQL uses another user or a password, either:
 *   1) configure `app/feature-User/config/app.local.php` (shared across Saha+), or
 *   2) copy `database.local.example.php` to `database.local.php` in this folder.
 */
$config = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'dbname' => 'saha_plus',
    'user' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];

// Reuse shared User module local DB credentials if present.
$userLocalFile = __DIR__ . '/../../feature-User/config/app.local.php';
if (is_file($userLocalFile)) {
    $userLocal = require $userLocalFile;
    if (isset($userLocal['db']) && is_array($userLocal['db'])) {
        $db = $userLocal['db'];
        $config = array_merge($config, [
            'host' => $db['host'] ?? $config['host'],
            'port' => $db['port'] ?? $config['port'],
            'dbname' => $db['name'] ?? ($db['dbname'] ?? $config['dbname']),
            'user' => $db['user'] ?? $config['user'],
            'password' => $db['password'] ?? $config['password'],
            'charset' => $db['charset'] ?? $config['charset'],
        ]);
    }
}

// Module-specific override, if any.
$localFile = __DIR__ . '/database.local.php';
if (is_file($localFile)) {
    $config = array_merge($config, require $localFile);
}

return $config;

