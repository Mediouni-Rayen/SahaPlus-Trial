<?php
declare(strict_types=1);

/*
 * Creates / resets the tables of the User module.
 *   php app/feature-User/database/install.php
 * Uses the MySQL settings of config/app.php + config/app.local.php.
 * WARNING: the user tables are emptied and the demo accounts are re-created.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this script from a terminal: php database/install.php');
}
require __DIR__ . '/../app/Core/Config.php';

$db = Config::get('db');
try {
    $pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=%s', $db['host'], $db['port'], $db['charset']), $db['user'], $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec((string)file_get_contents(__DIR__ . '/user.sql'));
} catch (PDOException $e) {
    fwrite(STDERR, "Installation failed: {$e->getMessage()}\n");
    fwrite(STDERR, "-> Is MySQL started? Is the password in config/app.local.php ('db' => ['password' => ...]) correct?\n");
    exit(1);
}
$count = (int)$pdo->query('SELECT COUNT(*) FROM `' . $db['name'] . '`.user')->fetchColumn();
echo "User module installed in database '{$db['name']}' ($count demo accounts).\n";

// SafeSpace (Record module): its sessions belong to the accounts, so they are re-created empty too.
$recordSql = __DIR__ . '/../../feature-Record/database/record.sql';
if (is_file($recordSql)) {
    $pdo->exec((string)file_get_contents($recordSql));
    foreach (glob(__DIR__ . '/../../feature-Record/storage/recordings/*.{webm,mp4,ogg}', GLOB_BRACE) ?: [] as $file) {
        unlink($file);
    }
    echo "SafeSpace sessions table re-created (empty).\n";
}
echo "Demo password for every account: Saha+2026!\n";
