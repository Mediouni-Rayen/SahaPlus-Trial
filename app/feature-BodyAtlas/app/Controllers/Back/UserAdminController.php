<?php
declare(strict_types=1);

/** User management lives in the User module (CRUD, roles, security) -> redirect. */
final class UserAdminController extends Controller
{
    public function index(): void
    {
        AuthController::toUserModule('admin-users');
    }
}
