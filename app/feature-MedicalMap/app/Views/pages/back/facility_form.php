<?php
/** @var int $id                         0 = new facility */
/** @var array<string, mixed> $values    values to show in the fields */
/** @var array<string, string> $errors   error message by field */
/** @var ?Facility $facility             the facility being edited (null when adding) */
/** @var array<string, string> $types */
/** @var list<string> $governorates */
/** @var array $pickerConfig             settings of the location map (bounds, tiles, governorate centres) */
/** @var string $csrf */
$allowDemoFlag = true;
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="mb-4">
    <a class="small" href="<?= e(base_url('index.php?page=admin-facilities')) ?>">← Back to facilities</a>
    <h1 id="page-title" class="h3 mt-2"><?= $id === 0 ? 'Add facility' : 'Edit facility' ?></h1>
    <p class="text-muted mb-0">Only locations inside Tunisia are accepted. A facility added here is approved immediately.</p>
    <?php if ($facility !== null && !$facility->isApproved()): ?>
      <p class="mt-2 mb-0">Status: <?php $status = $facility->getStatus(); $reason = $facility->getRejectionReason(); require __DIR__ . '/../../partials/status_badge.php'; ?></p>
    <?php endif; ?>
  </div>

  <?php if ($errors !== []): ?>
    <div class="sp-alert sp-alert--danger mb-4" role="alert"><span aria-hidden="true">●</span><div>The facility was not saved. Please correct the fields marked below.</div></div>
  <?php endif; ?>

  <form class="card" method="post" action="<?= e(base_url('index.php?page=admin-facility-save')) ?>" novalidate data-validate>
    <div class="card-body">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="id" value="<?= (int)$id ?>">
      <?php require __DIR__ . '/../../partials/facility_fields.php'; ?>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2 bg-transparent">
      <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-facilities')) ?>">Cancel</a>
      <button class="btn btn-primary" type="submit"><?= $id === 0 ? 'Add facility' : 'Save changes' ?></button>
    </div>
  </form>
</div></section>
