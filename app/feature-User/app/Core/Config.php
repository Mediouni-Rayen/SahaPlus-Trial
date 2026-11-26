<?php
declare(strict_types=1);

/** Reads config/app.php, overridden by config/app.local.php (private, ignored by Git). */
final class Config
{
    /** @var array<string, mixed>|null */
    private static ?array $values = null;

    /** Example: Config::get('mail.username') */
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all();
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        if (self::$values === null) {
            $base = require __DIR__ . '/../../config/app.php';
            $localFile = __DIR__ . '/../../config/app.local.php';
            $local = is_file($localFile) ? require $localFile : [];
            self::$values = array_replace_recursive($base, is_array($local) ? $local : []);
        }
        return self::$values;
    }
}
