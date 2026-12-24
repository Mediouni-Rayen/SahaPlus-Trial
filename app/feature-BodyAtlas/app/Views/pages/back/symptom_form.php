<?php
/** @var int $id */
/** @var array<string, mixed> $values */
/** @var array<string, string> $errors */
/** @var list<Organ> $organs */
/** @var array<string, string> $severities */
/** @var string $csrf */

$value = static fn (string $field): string => e((string)($values[$field] ?? ''));
$invalid = static fn (string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
$feedback = static fn (string $field): string => isset($errors[$field])
    ? '<div class="invalid-feedback d-block" data-client-error="' . e($field) . '">' . e($errors[$field]) . '</div>'
    : '<div class="invalid-feedback" data-client-error="' . e($field) . '"></div>';
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="mb-4">
    <a class="small" href="<?= e(base_url('index.php?page=admin-symptoms')) ?>">← Back to symptoms</a>
    <h1 id="page-title" class="h3 mt-2"><?= $id === 0 ? 'Add symptom' : 'Edit symptom' ?></h1>
    <p class="text-muted mb-0">Each symptom belongs to one existing organ and carries a clinical severity level.</p>
  </div>

  <?php if ($errors !== []): ?>
    <div class="sp-alert sp-alert--danger mb-4" role="alert">
      <span aria-hidden="true">●</span>
      <div>The symptom was not saved. Please correct the highlighted fields below.</div>
    </div>
  <?php endif; ?>

  <form class="card" style="max-width:680px" method="post" action="<?= e(base_url('index.php?page=admin-symptom-save')) ?>" data-validate-form="symptom" novalidate>
    <div class="card-body">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="id" value="<?= (int)$id ?>">

      <div class="mb-3">
        <label class="form-label" for="symptomName">Symptom name</label>
        <input class="form-control<?= $invalid('name') ?>" id="symptomName" name="name" minlength="2" maxlength="80" required value="<?= $value('name') ?>" placeholder="e.g. Chest tightness">
        <?= $feedback('name') ?>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-sm-7">
          <label class="form-label" for="symptomOrgan">Linked organ</label>
          <select class="form-select<?= $invalid('organId') ?>" id="symptomOrgan" name="organId" required>
            <option value="">Choose an organ…</option>
            <?php foreach ($organs as $organ): ?>
              <option value="<?= (int)$organ->getId() ?>" <?= (int)($values['organId'] ?? 0) === $organ->getId() ? 'selected' : '' ?>>
                <?= e($organ->getName()) ?> (<?= e($organ->getSpecialty()) ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <?= $feedback('organId') ?>
        </div>
        <div class="col-sm-5">
          <label class="form-label" for="symptomSeverity">Severity level</label>
          <select class="form-select<?= $invalid('severity') ?>" id="symptomSeverity" name="severity" required>
            <option value="">Choose…</option>
            <?php foreach ($severities as $sevKey => $sevLabel): ?>
              <option value="<?= e($sevKey) ?>" <?= ($values['severity'] ?? '') === $sevKey ? 'selected' : '' ?>><?= e($sevLabel) ?></option>
            <?php endforeach; ?>
          </select>
          <?= $feedback('severity') ?>
        </div>
      </div>

      <div class="mb-2">
        <label class="form-label" for="symptomDescription">Description <span class="text-muted">(min 8 chars, or 15 chars for High severity)</span></label>
        <textarea class="form-control<?= $invalid('description') ?>" id="symptomDescription" name="description" rows="3" minlength="8" maxlength="400" required placeholder="Short explanation shown when a patient selects this symptom…"><?= $value('description') ?></textarea>
        <?= $feedback('description') ?>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2 bg-transparent">
      <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-symptoms')) ?>">Cancel</a>
      <button class="btn btn-primary" type="submit"><?= $id === 0 ? 'Add symptom' : 'Save changes' ?></button>
    </div>
  </form>
</div></section>

