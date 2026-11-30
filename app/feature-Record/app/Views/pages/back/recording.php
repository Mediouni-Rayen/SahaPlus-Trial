<?php
/**
 * @var Recording $recording @var array{note: string} $values @var array<string, string> $errors
 * @var int $noteMin @var int $noteMax @var bool $isAdmin @var string $csrf
 */
?>
<p class="mb-2"><a href="<?= e(base_url('index.php?page=admin-recordings')) ?>">← All sessions</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Session of <?= e($recording->getPatientName()) ?></h1>
    <p class="text-secondary mb-0"><?= e($recording->getPatientEmail()) ?> · sent to <?= e($recording->getTherapistName() ?? 'the first available therapist') ?> ·
      <span class="ss-status ss-status--<?= e($recording->getStatus()) ?>"><?= e($recording->getStatusLabel()) ?></span>
      <?php if ($recording->needsAttention()): ?><span class="sp-badge sp-badge--danger">Elevated indicators</span><?php endif; ?></p>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <section class="sp-card"><div class="sp-card__body">
      <?php require __DIR__ . '/../../partials/summary.php'; ?>
    </div></section>
  </div>
  <div class="col-xl-5">
    <section class="sp-card mb-4"><div class="sp-card__body">
      <h2 class="h4"><?= $recording->isReviewed() ? 'Your reply' : 'Reply to the patient' ?></h2>
      <?php if ($recording->isReviewed()): ?>
        <p class="small text-muted">Saved <?= e(format_date($recording->getReviewedAt())) ?> by <?= e($recording->getTherapistName() ?? 'an administrator') ?>. You can update it.</p>
      <?php else: ?>
        <p class="small text-muted">The patient reads your reply in SafeSpace. Suggest next steps (appointment, resources, emergency 190 if needed).</p>
      <?php endif; ?>
      <form method="post" action="<?= e(base_url('index.php?page=admin-recording-reply')) ?>" novalidate data-reply-form>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="id" value="<?= (int)$recording->getId() ?>">
        <div class="ss-reply-starters" aria-label="Quick reply templates">
          <button type="button" class="ss-reply-starter"
                  data-reply-template="Thank you for opening up and sharing this session. I listened carefully to everything you expressed.">Thank you for sharing</button>
          <button type="button" class="ss-reply-starter"
                  data-reply-template="While we prepare for our next check-in, try a slow 4-4-4 breathing pause whenever things feel heavy.">Grounding exercise</button>
          <button type="button" class="ss-reply-starter"
                  data-reply-template="I would like us to talk through this together in a live follow-up session soon. If you feel overwhelmed in the meantime, please reach out or call 190 (SAMU) in an emergency.">Follow-up check-in</button>
        </div>
        <label class="form-label" for="note">Reply</label>
        <textarea class="form-control<?= isset($errors['note']) ? ' is-invalid' : '' ?>" id="note" name="note" rows="8"
                  data-min="<?= (int)$noteMin ?>" data-max="<?= (int)$noteMax ?>" aria-describedby="note-error note-count"
                  <?= isset($errors['note']) ? 'aria-invalid="true"' : '' ?>><?= e($values['note']) ?></textarea>
        <div class="d-flex justify-content-between">
          <span class="invalid-feedback d-block" id="note-error"><?= e($errors['note'] ?? '') ?></span>
          <small class="text-muted text-nowrap ms-2" id="note-count"></small>
        </div>
        <button class="btn btn-primary mt-3" type="submit"><?= $recording->isReviewed() ? 'Update the reply' : 'Send the reply' ?></button>
      </form>
    </div></section>

    <?php if ($isAdmin): ?>
    <section class="sp-card"><div class="sp-card__body">
      <h2 class="h5">Delete this session</h2>
      <p class="small text-muted">The recording file and its overview are deleted permanently.</p>
      <form method="post" action="<?= e(base_url('index.php?page=admin-recording-delete')) ?>" data-confirm="Delete this session permanently?">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$recording->getId() ?>">
        <button class="btn btn-outline-danger" type="submit">Delete</button>
      </form>
    </div></section>
    <?php endif; ?>
  </div>
</div>
