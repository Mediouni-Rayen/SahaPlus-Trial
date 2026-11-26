<?php /** @var Recording $recording @var string $csrf */ ?>
<header class="sp-page-header mb-4" data-sp-reveal>
  <div class="sp-page-header__copy">
    <p class="sp-eyebrow"><a href="<?= e(base_url('index.php?page=my-recordings')) ?>">← My sessions</a></p>
    <h1>Session of <?= e(format_date($recording->getCreatedAt())) ?></h1>
    <p>Sent to <?= e($recording->getTherapistName() ?? 'the first available therapist') ?> ·
      <span class="ss-status ss-status--<?= e($recording->getStatus()) ?>"><?= e($recording->getStatusLabel()) ?></span></p>
  </div>
</header>

<div class="row g-4">
  <div class="col-lg-7">
    <section class="sp-card" data-sp-reveal><div class="sp-card__body">
      <?php require __DIR__ . '/../../partials/summary.php'; ?>
    </div></section>
  </div>
  <div class="col-lg-5">
    <section class="sp-card mb-4" data-sp-reveal><div class="sp-card__body">
      <h2 class="h4">Therapist's reply</h2>
      <?php if ($recording->isReviewed()): ?>
        <p class="small text-muted"><?= e($recording->getTherapistName() ?? 'Your therapist') ?> · <?= e(format_date($recording->getReviewedAt())) ?></p>
        <div class="ss-note"><?= nl2br(e($recording->getTherapistNote())) ?></div>
      <?php else: ?>
        <p class="text-muted mb-0">Your session has not been reviewed yet. The reply will appear here.</p>
      <?php endif; ?>
    </div></section>

    <section class="sp-card danger-zone" data-sp-reveal><div class="sp-card__body">
      <h2 class="h5">Delete this session</h2>
      <p class="small text-muted">The recording and its overview are deleted permanently, also for the therapist.</p>
      <form method="post" action="<?= e(base_url('index.php?page=my-recording-delete')) ?>" data-confirm="Delete this session permanently?">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="id" value="<?= (int)$recording->getId() ?>">
        <button class="sp-button ss-danger" type="submit">Delete</button>
      </form>
    </div></section>
  </div>
</div>
