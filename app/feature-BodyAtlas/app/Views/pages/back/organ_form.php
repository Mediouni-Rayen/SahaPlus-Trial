<?php
/** @var int $id */
/** @var array<string, mixed> $values */
/** @var array<string, string> $errors */
/** @var array<string, string> $systems */
/** @var list<string> $specialties */
/** @var string $csrf */

$value = static fn (string $field): string => e((string)($values[$field] ?? ''));
$invalid = static fn (string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
$feedback = static fn (string $field): string => isset($errors[$field])
    ? '<div class="invalid-feedback d-block" data-client-error="' . e($field) . '">' . e($errors[$field]) . '</div>'
    : '<div class="invalid-feedback" data-client-error="' . e($field) . '"></div>';
$hx = (int)($values['hotspotX'] ?? 150);
$hy = (int)($values['hotspotY'] ?? 250);
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="mb-4">
    <a class="small" href="<?= e(base_url('index.php?page=admin-organs')) ?>">← Back to organs</a>
    <h1 id="page-title" class="h3 mt-2"><?= $id === 0 ? 'Add organ' : 'Edit organ' ?></h1>
    <p class="text-muted mb-0">Configure the organ's medical details and its position on the interactive Body Atlas.</p>
  </div>

  <?php if ($errors !== []): ?>
    <div class="sp-alert sp-alert--danger mb-4" role="alert">
      <span aria-hidden="true">●</span>
      <div>The organ was not saved. Please correct the highlighted fields below.</div>
    </div>
  <?php endif; ?>

  <form class="card" method="post" action="<?= e(base_url('index.php?page=admin-organ-save')) ?>" data-validate-form="organ" novalidate>
    <div class="card-body">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="id" value="<?= (int)$id ?>">

      <div class="row g-4">
        <div class="col-lg-8">
          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label class="form-label" for="organName">Name</label>
              <input class="form-control<?= $invalid('name') ?>" id="organName" name="name" minlength="2" maxlength="60" required value="<?= $value('name') ?>" placeholder="e.g. Heart">
              <?= $feedback('name') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="organSlug">URL slug <span class="text-muted">(auto-filled if empty)</span></label>
              <input class="form-control<?= $invalid('slug') ?>" id="organSlug" name="slug" maxlength="60" value="<?= $value('slug') ?>" placeholder="e.g. heart">
              <?= $feedback('slug') ?>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label class="form-label" for="organSystem">Body system</label>
              <select class="form-select<?= $invalid('system') ?>" id="organSystem" name="system" required>
                <option value="">Choose…</option>
                <?php foreach ($systems as $sysKey => $sysLabel): ?>
                  <option value="<?= e($sysKey) ?>" <?= ($values['system'] ?? '') === $sysKey ? 'selected' : '' ?>><?= e($sysLabel) ?></option>
                <?php endforeach; ?>
              </select>
              <?= $feedback('system') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="organSpecialty">Medical specialty</label>
              <input class="form-control<?= $invalid('specialty') ?>" id="organSpecialty" name="specialty" list="specialtyList" minlength="2" maxlength="60" required value="<?= $value('specialty') ?>" placeholder="e.g. Cardiology">
              <datalist id="specialtyList">
                <?php foreach ($specialties as $spec): ?>
                  <option value="<?= e($spec) ?>"></option>
                <?php endforeach; ?>
              </datalist>
              <?= $feedback('specialty') ?>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="organDescription">Overview description</label>
            <textarea class="form-control<?= $invalid('description') ?>" id="organDescription" name="description" rows="2" minlength="10" maxlength="600" required placeholder="Short anatomical overview shown at the top of the organ page…"><?= $value('description') ?></textarea>
            <?= $feedback('description') ?>
          </div>

          <div class="mb-3">
            <label class="form-label" for="organFunction">Main function</label>
            <textarea class="form-control<?= $invalid('function') ?>" id="organFunction" name="function" rows="2" minlength="10" maxlength="600" required placeholder="Explain what this organ does for the body…"><?= $value('function') ?></textarea>
            <?= $feedback('function') ?>
          </div>

          <div class="mb-3">
            <label class="form-label" for="organVitals">Key vitals <span class="text-muted">(one per line, format <code>Label: Healthy range</code>)</span></label>
            <textarea class="form-control<?= $invalid('vitals') ?>" id="organVitals" name="vitals" rows="3" required placeholder="Resting heart rate: 60–100 BPM&#10;Blood pressure: &lt; 120/80 mmHg"><?= $value('vitals') ?></textarea>
            <?= $feedback('vitals') ?>
          </div>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="organPreventionTips">Daily prevention tips <span class="text-muted">(one per line)</span></label>
              <textarea class="form-control<?= $invalid('preventionTips') ?>" id="organPreventionTips" name="preventionTips" rows="4" required placeholder="Walk at least 30 minutes a day&#10;Limit salt and fried food"><?= $value('preventionTips') ?></textarea>
              <?= $feedback('preventionTips') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="organRedFlags">Urgent red flags <span class="text-muted">(one per line)</span></label>
              <textarea class="form-control<?= $invalid('redFlags') ?>" id="organRedFlags" name="redFlags" rows="4" required placeholder="Chest pain lasting more than a few minutes&#10;Sudden shortness of breath"><?= $value('redFlags') ?></textarea>
              <?= $feedback('redFlags') ?>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <span class="form-label d-block">Silhouette hotspot position</span>
          <p class="text-muted small mb-2">Click on the silhouette to position the organ dot (X: 20–280, Y: 20–580).</p>
          <div class="card p-3 text-center bg-white">
            <svg viewBox="0 0 300 600" id="hotspotPickerSvg" class="mx-auto" style="width:100%;max-width:210px;cursor:crosshair" role="img" aria-label="Click to choose organ hotspot coordinates">
              <?php $silhouetteIdPrefix = 'picker'; require __DIR__ . '/../../partials/body_silhouette.php'; ?>
              <circle id="hotspotPickerPulse" cx="<?= $hx ?>" cy="<?= $hy ?>" r="14" fill="#c76d4e" opacity="0.28"/>
              <circle id="hotspotPickerDot" cx="<?= $hx ?>" cy="<?= $hy ?>" r="7" fill="#143a8c" stroke="#fff" stroke-width="3"/>
            </svg>
          </div>
          <div class="row g-3 mt-1">
            <div class="col-6">
              <label class="form-label" for="hotspotX">Hotspot X</label>
              <input class="form-control<?= $invalid('hotspot') ?>" id="hotspotX" name="hotspotX" type="number" min="20" max="280" required value="<?= $value('hotspotX') ?>">
            </div>
            <div class="col-6">
              <label class="form-label" for="hotspotY">Hotspot Y</label>
              <input class="form-control<?= $invalid('hotspot') ?>" id="hotspotY" name="hotspotY" type="number" min="20" max="580" required value="<?= $value('hotspotY') ?>">
            </div>
          </div>
          <?= $feedback('hotspot') ?>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2 bg-transparent">
      <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-organs')) ?>">Cancel</a>
      <button class="btn btn-primary" type="submit"><?= $id === 0 ? 'Add organ' : 'Save changes' ?></button>
    </div>
  </form>
</div></section>

