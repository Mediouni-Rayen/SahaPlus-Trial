<?php
declare(strict_types=1);

/* Small helper functions used by controllers and views. */

if (!function_exists('e')) {
    /** Escape a value before printing it in HTML (protection against XSS). */
    function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

/** Folder of this module's index.php in the URL, e.g. /Esprit-PW-.../app/feature-User */
function module_path(): string
{
    $dir = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
    return rtrim($dir, '/');
}

/**
 * Folder that contains all the Saha+ modules in the URL ('' when the site root is app/).
 * dirname() alone is not enough: on Windows, dirname('/feature-User') gives '\', and a link
 * starting with '\/' is read by browsers as '//host' (a website named "feature-bodyatlas").
 */
function app_path(): string
{
    return rtrim(str_replace('\\', '/', dirname(module_path())), '/');
}

/** Link to a page of this module: url('login'), url('admin-user-edit', ['id' => 3]) */
function url(string $page, array $params = []): string
{
    $query = http_build_query(['page' => $page] + $params);
    return module_path() . '/index.php?' . $query;
}

/** Absolute link (for e-mails). */
function absolute_url(string $page, array $params = []): string
{
    $base = rtrim((string)Config::get('base_url', ''), '/');
    if ($base === '') {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . module_path();
    }
    return $base . '/index.php?' . http_build_query(['page' => $page] + $params);
}

/**
 * Static file of this module or of the shared template ('shared/...').
 * "?v=<last change time>" is added: after an update, browsers download the new file instead of an old cached copy.
 */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $shared = str_starts_with($path, 'shared/');
    $file = ($shared ? dirname(__DIR__, 2) : dirname(__DIR__)) . '/' . $path;
    $version = is_file($file) ? '?v=' . filemtime($file) : '';
    return ($shared ? app_path() : module_path()) . '/' . $path . $version;
}

/** Shared-template helper: links of the shared sidebar are resolved by this module's router. */
function base_url(string $path = ''): string
{
    return module_path() . '/' . ltrim($path, '/');
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45);
}

/** Value submitted before a validation error (to refill forms). */
function old(string $field, string $default = ''): string
{
    return (string)($GLOBALS['_old_input'][$field] ?? $default);
}

/** Validation error message of a field ('' if none). */
function error_for(string $field): string
{
    return (string)($GLOBALS['_errors'][$field] ?? '');
}

/** CSS class + ARIA attributes for an invalid field. */
function invalid(string $field): string
{
    return error_for($field) !== '' ? ' is-invalid" aria-invalid="true' : '';
}

function csrf_field(): string
{
    return Csrf::field();
}

function format_date(?string $date, bool $withTime = false): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', (int)strtotime($date));
}

/** "+21620123456" -> "+216 20 123 456" */
function phone_display(?string $phone): string
{
    if ($phone === null) {
        return '—';
    }
    return preg_replace('/^\+216(\d{2})(\d{3})(\d{3})$/', '+216 $1 $2 $3', $phone) ?? $phone;
}

/** "+21620123456" -> "+216 •• ••• 456" (shown before sending an SMS) */
function phone_masked(?string $phone): string
{
    return $phone === null ? '' : '+216 •• ••• ' . substr($phone, -3);
}

/** "3 minutes ago" style dates for the activity log. */
function time_ago(string $date): string
{
    $seconds = time() - (int)strtotime($date);
    return match (true) {
        $seconds < 60 => 'just now',
        $seconds < 3600 => intdiv($seconds, 60) . ' min ago',
        $seconds < 86400 => intdiv($seconds, 3600) . ' h ago',
        $seconds < 604800 => intdiv($seconds, 86400) . ' d ago',
        default => format_date($date),
    };
}
