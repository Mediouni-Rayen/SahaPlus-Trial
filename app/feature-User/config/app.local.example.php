<?php
/*
 * PRIVATE settings of THIS computer. Copy this file to app.local.php and fill it in.
 * app.local.php is ignored by Git: your passwords and keys are never pushed.
 * Only write the values that differ from config/app.php.
 */
return [
    'db' => [
        'password' => '',                       // your MySQL root password ('' on a default XAMPP)
    ],
    'mail' => [
        'username' => 'your.address@gmail.com',
        'password' => 'abcd efgh ijkl mnop',    // Gmail App password
    ],
    'sms' => [
        'account_sid' => 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
        'auth_token' => 'your-auth-token',
        'from' => '+1xxxxxxxxxx',
    ],
    'recaptcha' => [
        'site_key' => 'your-site-key',
        'secret_key' => 'your-secret-key',
    ],
];
