<?php
declare(strict_types=1);

/** Technical log files in storage/logs (ignored by Git). Never log passwords or codes. */
final class Logger
{
    public static function write(string $channel, string $message): void
    {
        $file = __DIR__ . '/../../storage/logs/' . preg_replace('/[^a-z]/', '', $channel) . '.log';
        $line = '[' . date('Y-m-d H:i:s') . "] $message\n";
        if (@file_put_contents($file, $line, FILE_APPEND | LOCK_EX) === false) {
            error_log("[saha-$channel] $message");   // folder not writable -> Apache/PHP error log
        }
    }
}
