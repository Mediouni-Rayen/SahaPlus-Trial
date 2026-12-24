<?php
declare(strict_types=1);

/*
 * Creates / resets the tables of the Body Atlas module (`organ` and `symptom`).
 *   php app/feature-BodyAtlas/database/install.php
 * Uses the MySQL settings of config/database.php (+ app/feature-User/config/app.local.php).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this script from a terminal: php app/feature-BodyAtlas/database/install.php');
}

$db = require __DIR__ . '/../config/database.php';
try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=%s', $db['host'], (int)$db['port'], $db['charset']),
        $db['user'],
        $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $pdo->exec((string)file_get_contents(__DIR__ . '/body_atlas.sql'));
} catch (PDOException $e) {
    fwrite(STDERR, "Installation failed: {$e->getMessage()}\n");
    fwrite(STDERR, "-> Is MySQL started? Check your password in config/database.local.php or app/feature-User/config/app.local.php.\n");
    exit(1);
}

$organs = (int)$pdo->query('SELECT COUNT(*) FROM `' . $db['dbname'] . '`.organ')->fetchColumn();
$symptoms = (int)$pdo->query('SELECT COUNT(*) FROM `' . $db['dbname'] . '`.symptom')->fetchColumn();
$checks = (int)$pdo->query('SELECT COUNT(*) FROM `' . $db['dbname'] . '`.symptom_check')->fetchColumn();
echo "Body Atlas installed in database '{$db['dbname']}' ($organs organs, $symptoms symptoms, $checks triage checks).\n";

