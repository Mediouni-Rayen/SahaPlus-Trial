<?php
/**
 * Back Office layout of the Medical Map.
 * It reuses the shared Saha+ admin partials (app/shared) so the theme matches the other modules.
 *
 * Variables provided by Controller::render():
 *   $title, $currentPage, $content (HTML of the page), $stylesheets, $scripts,
 *   $externalStylesheets, $externalScripts, $flash (message to show once, or null)
 */
$sharedBack = __DIR__ . '/../../../shared/app/Views/partials/back';

// Links of the admin sidebar: [ 'SECTION' => [ page key => label ] ]
$adminMenu = ['MEDICAL MAP' => ['dashboard' => 'Dashboard', 'admin-facilities' => 'Facilities', 'admin-specialties' => 'Specialties']];
$siteUrl = base_url('index.php?page=map');   // "Open the site" link
$alertClass = ['danger' => 'sp-alert--danger', 'warning' => 'sp-alert--warn'];
?><!doctype html>
<html lang="en">
<head>
<?php foreach (($externalStylesheets ?? []) as $url): ?>
<link rel="stylesheet" href="<?= e($url) ?>">
<?php endforeach; ?>
<?php // Libraries first (e.g. Leaflet): the module scripts of head.php run after them (same "defer" order). ?>
<?php foreach (($externalScripts ?? []) as $url): ?>
<script src="<?= e($url) ?>" defer></script>
<?php endforeach; ?>
<?php require_once $sharedBack . '/head.php'; ?>
</head>
<body class="sp-bg admin-body">
<?php require_once $sharedBack . '/sidebar.php'; ?>
<div class="main-wrapper"><main class="main-content">
  <?php require_once $sharedBack . '/header.php'; ?>
  <div class="sp-content">
    <?php if (!empty($flash)): ?>
      <div class="sp-alert <?= $alertClass[$flash['type']] ?? '' ?> mb-4" role="status">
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
