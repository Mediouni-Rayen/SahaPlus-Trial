<?php
declare(strict_types=1);

/*
 * Checks the configuration of this computer (never prints passwords or keys).
 *   php tools/check_services.php                 -> database, Gmail, reCAPTCHA, Twilio
 *   php tools/check_services.php +216XXXXXXXX    -> also sends a test SMS to this number
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this script from a terminal.');
}
chdir(__DIR__ . '/..');
require 'config/database.php';
require 'app/helpers.php';
foreach (['Config', 'Logger', 'Mailer', 'Sms', 'Recaptcha'] as $class) {
    require "app/Core/$class.php";
}

$line = static fn (string $status, string $name, string $detail) => printf("  %-5s %-11s %s\n", $status, $name, $detail);
$failures = 0;
echo "Saha+ – User module: service check\n\n";

// 1. Database
try {
    $count = (int)Database::getConnexion()->query('SELECT COUNT(*) FROM user')->fetchColumn();
    $line('OK', 'Database', "connected to '" . Config::get('db.name') . "' ($count users)");
} catch (PDOException $e) {
    $failures++;
    $line('FAIL', 'Database', $e->getMessage() . ' -> start MySQL / run database/install.php');
}

// 2. Gmail: really sends an e-mail to the configured address
$mailer = new Mailer();
if (!$mailer->isConfigured()) {
    $line('SKIP', 'Gmail', "not configured (mail.username / mail.password in config/app.local.php)");
} else {
    $to = (string)Config::get('mail.username');
    $ok = $mailer->send($to, 'Saha+', 'Saha+ – test e-mail', '<p>Gmail works: Saha+ can send e-mails. ✓</p>', 'Gmail works: Saha+ can send e-mails.');
    $ok ? $line('OK', 'Gmail', "test e-mail sent to $to (check the inbox / spam)")
        : $line('FAIL', 'Gmail', $mailer->lastError());
    $failures += $ok ? 0 : 1;
}

// 3. reCAPTCHA: Google tells us if the SECRET key is valid (a fake token must be refused for the right reason)
if (!Recaptcha::isEnabled()) {
    $line('SKIP', 'reCAPTCHA', 'not configured (recaptcha.site_key / secret_key)');
} else {
    $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
        CURLOPT_POSTFIELDS => http_build_query(['secret' => Config::get('recaptcha.secret_key'), 'response' => 'saha-check'])]);
    $answer = json_decode((string)curl_exec($ch), true);
    $codes = $answer['error-codes'] ?? [];
    if (!is_array($answer)) {
        $failures++;
        $line('FAIL', 'reCAPTCHA', 'Google could not be reached: ' . curl_error($ch));
    } elseif (in_array('invalid-input-secret', $codes, true)) {
        $failures++;
        $line('FAIL', 'reCAPTCHA', 'the SECRET key is wrong (copy it again from google.com/recaptcha/admin)');
    } else {
        $site = (string)Config::get('recaptcha.site_key');
        $line('OK', 'reCAPTCHA', 'secret key accepted by Google; site key ' . substr($site, 0, 6) . '… (' . strlen($site) . ' chars) – open the login page to finish the check');
    }
}

// 4. Twilio
$sms = new Sms();
if (!$sms->isConfigured()) {
    $line('SKIP', 'Twilio SMS', 'not configured – SMS features are hidden in the site');
} elseif (isset($argv[1])) {
    $ok = $sms->send($argv[1], 'Saha+: SMS works. ✓');
    $ok ? $line('OK', 'Twilio SMS', "test SMS sent to {$argv[1]}") : $line('FAIL', 'Twilio SMS', $sms->lastError());
    $failures += $ok ? 0 : 1;
} else {
    $line('OK?', 'Twilio SMS', 'configured – run with a phone number to send a test SMS');
}

echo $failures === 0 ? "\nAll configured services work.\n" : "\n$failures problem(s) found.\n";
exit($failures === 0 ? 0 : 1);
