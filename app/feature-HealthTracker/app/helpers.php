<?php
declare(strict_types=1);
function ht_e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function ht_post(string $key, string $default=''): string { return trim((string)($_POST[$key] ?? $default)); }
function ht_user_id(): int
{
    // Never fall back to a shared/demo account: use the authenticated Saha+ user.
    if (!function_exists('saha_require_login')) {
        throw new RuntimeException('The Saha+ authentication guard has not been loaded.');
    }

    return (int) saha_require_login()['id'];
}
function ht_redirect(string $page): never { header('Location: ' . base_url('index.php?page=' . rawurlencode($page))); exit; }
