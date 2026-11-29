<?php
/**
 * Back-office layout: includes every common block and injects the page content.
 *
 * Variables provided by Controller::render():
 *   $title        string       - <title> text
 *   $currentPage  string       - key of the current page (active sidebar link)
 *   $content      string       - HTML of the page (already captured)
 *   $flash        array|null   - message to show once ['type' => 'success'|'danger', 'message' => ...]
 */
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/sidebar.php';
?>
<div class="main-wrapper"><main class="main-content">
<?php require_once __DIR__ . '/partials/header.php'; ?>

<div class="sp-content">
  <?php if (!empty($flash)): ?>
    <div class="sp-alert <?= $flash['type'] === 'danger' ? 'sp-alert--danger' : '' ?> mb-4" role="status">
      <span aria-hidden="true">●</span><div><?= e($flash['message']) ?></div>
    </div>
  <?php endif; ?>
  <?= $content ?>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
</main></div>
<?php require_once __DIR__ . '/partials/scripts.php'; ?>
