<?php
declare(strict_types=1);
$config = [
 'db' => [
   'host' => getenv('DB_HOST') ?: '127.0.0.1',
   'name' => getenv('DB_NAME') ?: 'don_de_sang',
   'user' => getenv('DB_USER') ?: 'root',
   'pass' => getenv('DB_PASS') ?: '',
   'charset' => 'utf8mb4'
 ],
 // Change this with ADMIN_PASSWORD_HASH in your environment for deployment.
 'admin_password_hash' => getenv('ADMIN_PASSWORD_HASH') ?: '',
];
// Settings of this computer only (database name, admin password hash): config/config.local.php,
// ignored by Git. Copy config.example.php to start; its values replace the defaults above.
$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
 $config = array_replace_recursive($config, require $localFile);
}
return $config;
