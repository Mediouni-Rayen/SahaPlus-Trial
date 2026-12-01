<?php
declare(strict_types=1);

/**
 * ONE PDO connection to MySQL, shared by every controller (workshop pattern: Database::getConnexion()).
 *
 * SafeSpace uses the same database and the same MySQL settings as the User module
 * (app/feature-User/config/app.php + the private app.local.php), so a teammate configures
 * the MySQL password only once for the accounts and for SafeSpace.
 */
final class Database
{
    private static ?PDO $connexion = null;

    public static function getConnexion(): PDO
    {
        if (self::$connexion === null) {
            $db = saha_user_config()['db'];
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);
            self::$connexion = new PDO($dsn, $db['user'], $db['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,          // errors become exceptions
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,     // rows as ['column' => value]
                PDO::ATTR_EMULATE_PREPARES => false,                  // real prepared statements
            ]);
            if (class_exists('Schema')) {
                Schema::ensure(self::$connexion);
            }
        }
        return self::$connexion;
    }
}
