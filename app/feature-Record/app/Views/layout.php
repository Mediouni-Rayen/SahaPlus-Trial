<?php
/**
 * Back Office layout of SafeSpace (therapists and administrators).
 * It reuses the shared Saha+ admin partials (app/shared) so the theme matches the other modules.
 *
 * Variables provided by Controller::render(): $title, $currentPage, $content, $stylesheets, $scripts, $flash, $me
 */
$sharedBack = __DIR__ . '/../../../shared/app/Views/partials/back';

// Links of the admin sidebar: [ 'SECTION' => [ page key => label ] ]
$adminMenu = [
    'SAFESPACE' => [
        'admin-recordings' => 'Sessions to review',
        'admin-prompts' => 'Guided prompts',
        'admin-followups' => 'Follow-up plans',
        'admin-checkins' => 'Mood check-ins',
        'admin-notifications' => 'SMS alerts',
    ],
];
?><!doctype html>
<html lang="en">
<head>
<?php require_once $sharedBack . '/head.php'; ?>
</head>
<body class="sp-bg admin-body">
<?php require_once $sharedBack . '/sidebar.php'; ?>
<div class="main-wrapper"><main class="main-content">
  <?php require_once $sharedBack . '/header.php'; ?>
  <div class="sp-content">
    <p class="small text-secondary mb-3">Logged in as <strong><?= e(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? '')) ?></strong>
      (<?= e(($me['role'] ?? '') === 'admin' ? 'Administrator' : 'Therapist') ?>) ·
      <a href="<?= e(saha_user_url('profile')) ?>">My account</a></p>
    <?php if (!empty($flash)): ?>
      <div class="sp-alert <?= $flash['type'] === 'danger' ? 'sp-alert--danger' : '' ?> mb-4" role="status">
        <span aria-hidden="true">●</span><div><?= e($flash['message']) ?></div>
      </div>
    <?php endif; ?>
    <?= $content ?>
  </div>
  <?php require_once $sharedBack . '/footer.php'; ?>
</main></div>
<?php require_once $sharedBack . '/scripts.php'; ?>
</body>
</html>
