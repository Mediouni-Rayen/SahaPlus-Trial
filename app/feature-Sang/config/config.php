<?php
declare(strict_types=1);
return [
 'db' => [
   'host' => getenv('DB_HOST') ?: '127.0.0.1',
   'name' => getenv('DB_NAME') ?: 'don_de_sang',
   'user' => getenv('DB_USER') ?: 'root',
   'pass' => getenv('DB_PASS') ?: '',
   'charset' => 'utf8mb4'
 ],
 // Change this with ADMIN_PASSWORD_HASH in your environment for deployment.
 'admin_password_hash' => getenv('ADMIN_PASSWORD_HASH') ?: '$2y$12$gaOgrP4GdiTVaTsRKseR8.sNffl/O9ern4FdOyy/LF0U9oO7/5NAi',
];
