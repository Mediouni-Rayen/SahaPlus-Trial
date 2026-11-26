<?php
declare(strict_types=1);

/**
 * config/database.php – secure PDO connection (Singleton: created once, shared by the whole module).
 * Settings come from config/app.php + config/app.local.php (password, never pushed).
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $db = Config::get('db');
            self::$pdo = new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']),
                $db['user'],
                $db['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,        // an SQL error throws an exception
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,                // real prepared statements (anti SQL injection)
                ]
            );
        }
        return self::$pdo;
    }
}
