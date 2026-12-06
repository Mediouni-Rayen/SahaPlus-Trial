<?php
/** @var int $id                         0 = new specialty */
/** @var array<string, mixed> $values */
/** @var array<string, string> $errors */
/** @var ?Specialty $specialty           the specialty being edited (null when adding) */
/** @var list<Facility> $facilities      facilities offering it (when editing) */
/** @var string $csrf */
require __DIR__ . '/../../partials/form_helpers.php';
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="mb-4">
    <a class="small" href="<?= e(base_url('index.php?page=admin-specialties')) ?>">← Back to specialties</a>
    <h1 id="page-title" class="h3 mt-2"><?= $id === 0 ? 'Add specialty' : 'Edit specialty' ?></h1>
    <p class="text-muted mb-0">The name must be unique. The facilities choose their specialties in their own form.</p>
  </div>

  <?php if ($errors !== []): ?>
    <div class="sp-alert sp-alert--danger mb-4" role="alert"><span aria-hidden="true">●</span><div>The specialty was not saved. Please correct the fields marked below.</div></div>
  <?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-7">
      <form class="card" method="post" action="<?= e(base_url('index.php?page=admin-specialty-save')) ?>" novalidate data-validate>
        <div class="card-body">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="id" value="<?= (int)$id ?>">
          <div class="mb-3">
            <label class="form-label" for="name">Name</label>
            <input class="form-control<?= $invalid('name') ?>" id="name" name="name" required minlength="3" maxlength="60"
                   pattern="\p{L}[\p{L} '\-]{2,59}" value="<?= $value('name') ?>" aria-describedby="name-error"
                   data-msg="Enter a name of 3 to 60 letters (spaces, apostrophes and hyphens allowed).">
            <?= $feedback('name') ?>
          </div>
          <div class="mb-3">
            <label class="form-label" for="category">Category</label>
            <select class="form-select<?= $invalid('category') ?>" id="category" name="category" required aria-describedby="category-error" data-msg="Choose a category.">
              <option value="">Choose…</option>
              <?php foreach (Specialty::CATEGORIES as $categoryValue => $label): ?>
                <option value="<?= e($categoryValue) ?>" <?= ($values['category'] ?? '') === $categoryValue ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <?= $feedback('category') ?>
          </div>
          <div class="mb-1">
            <label class="form-label" for="description">Description <span class="text-muted">(optional)</span></label>
            <textarea class="form-control<?= $invalid('description') ?>" id="description" name="description" rows="3" maxlength="255"
                      aria-describedby="description-error" data-msg="The description is too long (255 characters at most)."><?= $value('description') ?></textarea>
            <?= $feedback('description') ?>
          </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2 bg-transparent">
          <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-specialties')) ?>">Cancel</a>
          <button class="btn btn-primary" type="submit"><?= $id === 0 ? 'Add specialty' : 'Save changes' ?></button>
        </div>
      </form>
    </div>

    <?php if ($specialty !== null): ?>
      <div class="col-lg-5">
        <div class="card"><div class="card-body">
          <h2 class="h6">Offered by <?= count($facilities) ?> facilit<?= count($facilities) === 1 ? 'y' : 'ies' ?></h2>
          <p class="text-muted small">Read with the join facility ⋈ facility_specialty. A specialty offered by a facility cannot be deleted.</p>
          <ul class="list-unstyled mb-0 small">
            <?php foreach ($facilities as $facility): ?>
              <li class="py-1 border-bottom"><?= e($facility->getName()) ?> <span class="text-muted">· <?= e($facility->getGovernorate()) ?></span></li>
            <?php endforeach; ?>
          </ul>
        </div></div>
      </div>
    <?php endif; ?>
  </div>
</div></section>
