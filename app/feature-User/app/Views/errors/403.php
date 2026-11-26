<?php /** @var ?User $authUser  (passed by AuthController::forbidden) */ $back = $authUser !== null ? url($authUser->getRole() === 'admin' ? 'admin-dashboard' : 'profile') : url('login'); ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Access denied | Saha+</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(asset('shared/assets/css/tokens.css')) ?>"><link rel="stylesheet" href="<?= e(asset('shared/assets/css/base.css')) ?>"><link rel="stylesheet" href="<?= e(asset('shared/assets/css/components.css')) ?>"><link rel="stylesheet" href="<?= e(asset('assets/css/user.css')) ?>"></head>
<body class="error-page"><main class="error-box"><p class="error-code">403</p><h1>Access denied</h1>
<p>Your role (<strong><?= e($authUser?->getRoleLabel() ?? 'visitor') ?></strong>) does not allow you to open this page.</p>
<a class="sp-button sp-button--primary" href="<?= e($back) ?>">Back to my space</a></main></body></html>
