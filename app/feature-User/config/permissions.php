<?php
/*
 * Access rules of the whole Saha+ platform: permission => roles allowed.
 * Read by the User module (AuthController::can) AND by the other modules (app/shared/auth/guard.php: saha_can).
 */
return [
    'profile.view' => ['patient', 'therapist', 'admin'],
    'profile.edit' => ['patient', 'therapist', 'admin'],
    'backoffice.access' => ['admin'],
    'users.view' => ['admin'],
    'users.manage' => ['admin'],
    'logs.view' => ['admin'],
    'recordings.review' => ['therapist', 'admin'],   // SafeSpace (Record module): review recordings
];
