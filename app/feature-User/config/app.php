<?php
/*
 * User module settings. Values that are SECRET (passwords, API keys) must NOT be
 * written here: put them in config/app.local.php (ignored by Git).
 * Copy config/app.local.example.php to config/app.local.php to start.
 */
return [
    'app_name' => 'Saha+',
    // Absolute URL of this module, used in e-mail links. Leave empty to detect it automatically.
    'base_url' => '',

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'saha_plus',
        'user' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],

    'security' => [
        'session_idle_minutes' => 30,     // automatic logout after inactivity
        'max_login_failures' => 5,        // failures allowed ...
        'lockout_minutes' => 15,          // ... within this window, then the account is locked for this long
        'code_ttl_minutes' => 15,         // validity of e-mail / SMS codes
        'max_code_attempts' => 5,         // wrong code entries before the code is invalidated
        'resend_cooldown_seconds' => 60,  // minimum delay between two codes
        'face_threshold' => 0.4,          // max euclidean distance between two faces (lower = stricter; face-api default 0.6 is too loose)
        'face_enroll_shots' => 5,         // captures averaged when a face is registered
        'face_login_shots' => 3,          // captures at login: EVERY one must match the registered face
    ],

    // Gmail SMTP – needs an "App password" (Google account > Security > App passwords)
    'mail' => [
        'enabled' => true,
        'host' => 'smtp.gmail.com',
        'port' => 465,                    // SSL
        'username' => '',                 // your.address@gmail.com  (in app.local.php)
        'password' => '',                 // 16-character app password (in app.local.php)
        'from_name' => 'Saha+',
    ],

    // Twilio SMS – Console > Account Info
    'sms' => [
        'enabled' => true,
        'account_sid' => '',
        'auth_token' => '',
        'from' => '',                     // your Twilio phone number, e.g. +15005550006
    ],

    // Google reCAPTCHA v3 – https://www.google.com/recaptcha/admin (domain: localhost)
    'recaptcha' => [
        'enabled' => true,
        'site_key' => '',
        'secret_key' => '',
        'min_score' => 0.5,               // 0.0 = bot, 1.0 = human
    ],
];
