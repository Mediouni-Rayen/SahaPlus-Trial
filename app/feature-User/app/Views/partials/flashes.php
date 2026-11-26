<?php /** One-time messages (success / error / warning / info) set with Session::flash(). */ ?>
<?php if (!empty($flashes)): ?>
<div class="flash-stack" role="status" aria-live="polite">
  <?php foreach ($flashes as $flash): ?>
    <div class="sp-alert flash flash--<?= e($flash['type']) ?><?= in_array($flash['type'], ['error', 'warning'], true) ? ' sp-alert--' . ($flash['type'] === 'error' ? 'danger' : 'warn') : '' ?>">
      <span aria-hidden="true"><?= ['success' => '✓', 'error' => '!', 'warning' => '!', 'info' => 'i'][$flash['type']] ?? '•' ?></span>
      <div><?= e($flash['message']) ?></div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
