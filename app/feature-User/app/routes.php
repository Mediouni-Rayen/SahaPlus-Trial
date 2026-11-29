<?php
/*
 * Route table: page key (index.php?page=KEY) => [Controller class, method].
 * Access rules are checked INSIDE each controller method (AuthController::requireAuth / requireRole / requirePermission).
 */
return [
    '' => [ModuleController::class, 'home'],
    'coming-soon' => [ModuleController::class, 'go'],          // links of the shared sidebar

    // Visitors
    'register' => [AuthController::class, 'register'],
    'verify-email' => [AuthController::class, 'verifyEmail'],
    'resend-verification' => [AuthController::class, 'resendVerification'],   // POST
    'login' => [AuthController::class, 'login'],
    'face-login' => [FaceController::class, 'login'],
    'forgot-password' => [PasswordController::class, 'forgot'],
    'reset-password' => [PasswordController::class, 'reset'],

    // Logged-in users (any role)
    'logout' => [AuthController::class, 'logout'],                          // POST
    'profile' => [ProfileController::class, 'show'],
    'profile-edit' => [ProfileController::class, 'edit'],
    'change-password' => [PasswordController::class, 'change'],
    'verify-phone' => [ProfileController::class, 'verifyPhone'],
    'send-phone-code' => [ProfileController::class, 'sendPhoneCode'],        // POST
    'face-enroll' => [FaceController::class, 'enroll'],
    'face-remove' => [FaceController::class, 'remove'],                      // POST
    'account-delete' => [ProfileController::class, 'delete'],                // POST

    // Back Office (admin)
    'admin-dashboard' => [DashboardController::class, 'index'],
    'dashboard' => [DashboardController::class, 'index'],                  // link of the shared admin sidebar
    'admin-users' => [UserAdminController::class, 'index'],
    'admin-user-show' => [UserAdminController::class, 'show'],
    'admin-user-create' => [UserAdminController::class, 'create'],
    'admin-user-edit' => [UserAdminController::class, 'edit'],
    'admin-user-block' => [UserAdminController::class, 'toggleBlock'],       // POST
    'admin-user-delete' => [UserAdminController::class, 'delete'],           // POST
    'admin-users-export' => [UserAdminController::class, 'export'],
];
