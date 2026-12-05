<?php
/**
 * Front Office layout of SafeSpace: the shared Saha+ shell (sidebar + top bar), from app/shared.
 *
 * Variables provided by Controller::render():
 *   $title, $currentPage, $content, $stylesheets, $flash, $me, $canReview
 *   optional: $externalScripts (CDN, e.g. face-api.js) and $pageScripts (this module),
 *   loaded at the end of the page in that order (the recorder needs face-api.js first).
 */
$sharedFront = __DIR__ . '/../../../shared/app/Views/partials';
$breadcrumb = ['Saha+', $title];
$backOfficeUrl = $canReview ? base_url('index.php?page=admin-recordings') : saha_user_url('profile');
$scripts = [];   // the scripts of this module are printed at the end (after the CDN ones)
?><!doctype html>
<html lang="en">
<head>
<?php require_once $sharedFront . '/head.php'; ?>
</head>
<body class="sp-bg">
  <a class="sp-skip-link" href="#spMain">Skip to main content</a>
  <span class="sp-botanical sp-botanical--top" aria-hidden="true"></span>
  <span class="sp-botanical sp-botanical--bottom" aria-hidden="true"></span>
  <div class="sp-app-shell">
    <?php require_once $sharedFront . '/sidebar.php'; ?>
    <div class="sp-app-frame">
      <?php require_once $sharedFront . '/topbar.php'; ?>
      <div class="sp-content" id="spMain">
        <div class="container-fluid px-3 px-lg-5 py-4 py-lg-5">
          <nav class="ss-subnav" aria-label="SafeSpace">
            <a class="<?= ($tab ?? '') === 'record' ? 'is-active' : '' ?>" href="<?= e(base_url('index.php?page=record')) ?>">New session</a>
            <a class="<?= ($tab ?? '') === 'mine' ? 'is-active' : '' ?>" href="<?= e(base_url('index.php?page=my-recordings')) ?>">My sessions</a>
            <a class="<?= ($tab ?? '') === 'care' ? 'is-active' : '' ?>" href="<?= e(base_url('index.php?page=my-care')) ?>">Care &amp; Check-ins</a>
            <a class="<?= ($tab ?? '') === 'prompts' ? 'is-active' : '' ?>" href="<?= e(base_url('index.php?page=my-prompts')) ?>">Guided prompts</a>
            <a class="<?= ($tab ?? '') === 'alerts' ? 'is-active' : '' ?>" href="<?= e(base_url('index.php?page=my-notifications')) ?>">
              🔔 Alerts<?php if (($unreadAlertCount ?? 0) > 0): ?> <span class="ss-nav-badge"><?= (int)$unreadAlertCount ?></span><?php endif; ?>
            </a>
            <?php if ($canReview): ?><a href="<?= e(base_url('index.php?page=admin-recordings')) ?>">Review sessions ↗</a><?php endif; ?>
            <span class="ss-subnav__me">Logged in as <a href="<?= e(saha_user_url('profile')) ?>"><?= e(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? '')) ?></a></span>
          </nav>
          <?php if (!empty($flash)): ?>
            <div class="sp-alert <?= $flash['type'] === 'danger' ? 'sp-alert--danger' : '' ?> mb-4" role="status">
              <span aria-hidden="true">●</span><div><?= e($flash['message']) ?></div>
            </div>
          <?php endif; ?>
          <?= $content ?>
        </div>
      </div>
    </div>
  </div>
  <?php require_once $sharedFront . '/scripts.php'; ?>
  <?php foreach (($externalScripts ?? []) as $url): ?>
  <script src="<?= e($url) ?>" defer></script>
  <?php endforeach; ?>
  <?php foreach (($pageScripts ?? []) as $script): ?>
  <script src="<?= e(asset($script)) ?>" defer></script>
  <?php endforeach; ?>
</body>
</html>
