<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Database not available | Saha+</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(asset('shared/assets/css/tokens.css')) ?>"><link rel="stylesheet" href="<?= e(asset('shared/assets/css/base.css')) ?>"><link rel="stylesheet" href="<?= e(asset('shared/assets/css/components.css')) ?>"><link rel="stylesheet" href="<?= e(asset('assets/css/user.css')) ?>"></head>
<body class="error-page"><main class="error-box error-box--wide"><p class="error-code">DB</p><h1>User module – database not available</h1>
<ol class="text-start"><li>Start <strong>MySQL</strong> in XAMPP.</li>
<li>Run <code>php app/feature-User/database/install.php</code> (or import <code>app/feature-User/database/user.sql</code> in phpMyAdmin).</li>
<li>If your MySQL root user has a password, write it in <code>app/feature-User/config/app.local.php</code> (<code>'db' =&gt; ['password' =&gt; '...']</code>).</li></ol>
<p class="small text-muted">Technical detail: <?= e($technical ?? '') ?></p></main></body></html>
