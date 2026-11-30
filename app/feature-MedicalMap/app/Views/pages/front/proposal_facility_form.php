<?php
/** @var int $id                         0 = new proposal */
/** @var array<string, mixed> $values  @var array<string, string> $errors */
/** @var ?Facility $facility             the proposal being edited (null when new) */
/** @var array<string, string> $types  @var list<string> $governorates  @var array $pickerConfig */
/** @var string $csrf */
$allowDemoFlag = false;   // only an administrator can flag demonstration data
?>
<div class="container-fluid px-3 px-lg-5 py-4 medmap">
  <a class="small" href="<?= e(base_url('index.php?page=my-proposals')) ?>">← Back to my proposals</a>
  <header class="sp-page-header mt-2">
    <div class="sp-page-header__copy">
      <p class="medmap-eyebrow">Contribute</p>
      <h1><?= $id === 0 ? 'Propose a facility' : 'Edit my proposal' ?></h1>
      <p>Your proposal is sent to the administrators. It appears on the map once it is approved.</p>
    </div>
  </header>

  <?php if ($facility !== null && $facility->getStatus() === Status::Rejected): ?>
    <div class="sp-alert sp-alert--warn mb-4" role="note"><span aria-hidden="true">●</span>
      <div><strong>Rejected:</strong> <?= e((string)$facility->getRejectionReason()) ?> Correct it and save: it will be reviewed again.</div></div>
  <?php endif; ?>
  <?php if ($errors !== []): ?>
    <div class="sp-alert sp-alert--danger mb-4" role="alert"><span aria-hidden="true">●</span><div>Your proposal was not sent. Please correct the fields marked below.</div></div>
  <?php endif; ?>

  <form class="sp-card medmap-form-card" method="post" action="<?= e(base_url('index.php?page=propose-facility-save')) ?>" novalidate data-validate>
    <div class="sp-card__body">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="id" value="<?= (int)$id ?>">
      <?php require __DIR__ . '/../../partials/facility_fields.php'; ?>
      <div class="d-flex justify-content-end gap-2 mt-4">
        <a class="sp-button sp-button--outline" href="<?= e(base_url('index.php?page=my-proposals')) ?>">Cancel</a>
        <button class="sp-button sp-button--primary" type="submit"><?= $id === 0 ? 'Send my proposal' : 'Save and send for review' ?></button>
      </div>
    </div>
  </form>
</div>
