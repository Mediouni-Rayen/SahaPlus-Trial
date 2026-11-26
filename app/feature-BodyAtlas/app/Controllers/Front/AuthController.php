<?php
declare(strict_types=1);

/**
 * Accounts are managed by the User module (app/feature-User).
 * These pages only send the visitor there, so every Saha+ link keeps working.
 */
final class AuthController extends Controller
{
    public function login(): void
    {
        self::toUserModule('login');
    }

    public function register(): void
    {
        self::toUserModule('register');
    }

    public static function toUserModule(string $page): never
    {
        header('Location: ' . base_url('../feature-User/index.php?page=' . rawurlencode($page)));
        exit;
    }
}
