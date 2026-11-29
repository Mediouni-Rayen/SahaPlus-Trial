<?php
/** Coloured badge of a moderation status, with the rejection reason when there is one. @var Status $status @var ?string $reason */
?>
<span class="<?= e($status->badgeClass()) ?>"><?= e($status->label()) ?></span>
<?php if ($status === Status::Rejected && !empty($reason)): ?>
  <small class="d-block text-muted mt-1">Reason: <?= e($reason) ?></small>
<?php endif; ?>
