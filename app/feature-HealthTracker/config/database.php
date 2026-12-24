<?php
declare(strict_types=1);

/*
 * Standard XAMPP defaults.
 * A computer with other MySQL settings (password, another database name) copies
 * database.local.example.php to database.local.php: that file is ignored by Git
 * and its values replace the defaults below.
 */
$config = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'dbname' => 'saha_plus',
    'charset' => 'utf8mb4',
    'user' => 'root',
    'password' => '',
];

$localFile = __DIR__ . '/database.local.php';
if (is_file($localFile)) {
    $config = array_merge($config, require $localFile);
}

return $config;
