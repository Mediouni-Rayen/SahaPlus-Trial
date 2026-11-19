<?php
/** @var int $id                         0 = new entry */
/** @var array<string, mixed> $values */
/** @var array<string, string> $errors */
/** @var list<Source> $sources */
/** @var string $csrf */

$value = fn (string $field): string => e((string)($values[$field] ?? ''));
$invalid = fn (string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
$feedback = fn (string $field): string => isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . e($errors[$field]) . '</div>' : '';
$chosenSources = array_map('intval', (array)($values['sourceIds'] ?? []));
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="mb-4">
    <a class="small" href="<?= e(base_url('index.php?page=knowledge-base')) ?>">← Back to the knowledge base</a>
    <h1 id="page-title" class="h3 mt-2"><?= $id === 0 ? 'Add knowledge entry' : 'Edit knowledge entry' ?></h1>
    <p class="text-muted mb-0">Write educational content only: no diagnosis, no prescription.</p>
  </div>

  <?php if ($errors !== []): ?>
    <div class="sp-alert sp-alert--danger mb-4" role="alert"><span aria-hidden="true">●</span><div>The entry was not saved. Please correct the fields marked below.</div></div>
  <?php endif; ?>

  <form class="card admin-form-narrow" method="post" action="<?= e(base_url('index.php?page=knowledge-base-save')) ?>" novalidate>
    <div class="card-body">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="id" value="<?= (int)$id ?>">

      <div class="mb-3">
        <label class="form-label" for="topic">Topic</label>
        <input class="form-control<?= $invalid('topic') ?>" id="topic" name="topic" maxlength="120" required value="<?= $value('topic') ?>">
        <?= $feedback('topic') ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="summary">Summary</label>
        <textarea class="form-control<?= $invalid('summary') ?>" id="summary" name="summary" rows="4" maxlength="1000" required><?= $value('summary') ?></textarea>
        <?= $feedback('summary') ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="tier">Triage tier</label>
        <select class="form-select<?= $invalid('tier') ?>" id="tier" name="tier" required>
          <option value="">Choose…</option>
          <?php foreach (TriageRule::TIER_LABELS as $code => $label): ?>
            <option value="<?= e($code) ?>" <?= ($values['tier'] ?? '') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $feedback('tier') ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="terms">Matching terms</label>
        <input class="form-control<?= $invalid('terms') ?>" id="terms" name="terms" maxlength="255" required
               placeholder="blood pressure, hypertension" aria-describedby="termsHelp" value="<?= $value('termsText') ?>">
        <div id="termsHelp" class="form-text">Words or phrases, separated by commas. When a visitor writes one of them, the assistant shows this entry.</div>
        <?= $feedback('terms') ?>
      </div>
      <fieldset class="mb-1">
        <legend class="form-label fs-6">Sources</legend>
        <?php foreach ($sources as $source): ?>
          <div class="form-check">
            <input class="form-check-input<?= $invalid('sourceIds') ?>" type="checkbox" name="sourceIds[]" id="source<?= (int)$source->getId() ?>"
                   value="<?= (int)$source->getId() ?>" <?= in_array((int)$source->getId(), $chosenSources, true) ? 'checked' : '' ?>>
            <label class="form-check-label" for="source<?= (int)$source->getId() ?>"><?= e($source->getLabel()) ?></label>
          </div>
        <?php endforeach; ?>
        <?= $feedback('sourceIds') ?>
      </fieldset>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2 bg-transparent">
      <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=knowledge-base')) ?>">Cancel</a>
      <button class="btn btn-primary" type="submit"><?= $id === 0 ? 'Add entry' : 'Save changes' ?></button>
    </div>
  </form>
</div></section>
