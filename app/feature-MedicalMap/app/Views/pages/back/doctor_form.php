<?php
/** @var int $id                         0 = new doctor */
/** @var array<string, mixed> $values */
/** @var array<string, string> $errors */
/** @var ?Doctor $doctor                 the doctor being edited (null when adding) */
/** @var list<string> $specialties */
/** @var list<Facility> $facilities      approved facilities */
/** @var string $csrf */
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="mb-4">
    <a class="small" href="<?= e(base_url('index.php?page=admin-doctors')) ?>">← Back to doctors</a>
    <h1 id="page-title" class="h3 mt-2"><?= $id === 0 ? 'Add doctor' : 'Edit doctor' ?></h1>
    <p class="text-muted mb-0">A doctor works in exactly one approved facility.</p>
    <?php if ($doctor !== null && !$doctor->isApproved()): ?>
      <p class="mt-2 mb-0">Status: <?php $status = $doctor->getStatus(); $reason = $doctor->getRejectionReason(); require __DIR__ . '/../../partials/status_badge.php'; ?></p>
    <?php endif; ?>
  </div>

  <?php if ($errors !== []): ?>
    <div class="sp-alert sp-alert--danger mb-4" role="alert"><span aria-hidden="true">●</span><div>The doctor was not saved. Please correct the fields marked below.</div></div>
  <?php endif; ?>

  <form class="card medmap-form-narrow" method="post" action="<?= e(base_url('index.php?page=admin-doctor-save')) ?>" novalidate data-validate>
    <div class="card-body">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="id" value="<?= (int)$id ?>">
      <?php require __DIR__ . '/../../partials/doctor_fields.php'; ?>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2 bg-transparent">
      <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-doctors')) ?>">Cancel</a>
      <button class="btn btn-primary" type="submit"><?= $id === 0 ? 'Add doctor' : 'Save changes' ?></button>
    </div>
  </form>
</div></section>
