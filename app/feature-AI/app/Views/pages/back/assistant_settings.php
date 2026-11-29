<?php
/** @var array<string, mixed> $values */
/** @var array<string, string> $errors */
/** @var string $csrf */

$value = fn (string $field): string => e((string)($values[$field] ?? ''));
$invalid = fn (string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
$feedback = fn (string $field): string => isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . e($errors[$field]) . '</div>' : '';
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <h1 id="page-title" class="h3 mb-2">Assistant Settings</h1>
  <p class="text-muted mb-4">These settings are saved in the database.</p>

  <?php if ($errors !== []): ?>
    <div class="sp-alert sp-alert--danger mb-4" role="alert"><span aria-hidden="true">●</span><div>The settings were not saved. Please correct the fields marked below.</div></div>
  <?php endif; ?>

  <div class="card admin-form-narrow"><div class="card-body">
    <form class="row g-3" method="post" action="<?= e(base_url('index.php?page=assistant-settings-save')) ?>" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div class="col-md-6">
        <label class="form-label" for="assistantName">Assistant name</label>
        <input class="form-control<?= $invalid('assistantName') ?>" id="assistantName" name="assistantName" maxlength="80" required value="<?= $value('assistantName') ?>">
        <?= $feedback('assistantName') ?>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="emergencyNumber">Emergency number</label>
        <input class="form-control<?= $invalid('emergencyNumber') ?>" id="emergencyNumber" name="emergencyNumber" inputmode="numeric" maxlength="8" required value="<?= $value('emergencyNumber') ?>">
        <?= $feedback('emergencyNumber') ?>
      </div>
      <div class="col-12">
        <label class="form-label" for="welcomeMessage">Welcome message</label>
        <textarea class="form-control<?= $invalid('welcomeMessage') ?>" id="welcomeMessage" name="welcomeMessage" rows="2" maxlength="255" required><?= $value('welcomeMessage') ?></textarea>
        <?= $feedback('welcomeMessage') ?>
      </div>
      <div class="col-12">
        <label class="form-label" for="disclaimerText">Disclaimer text</label>
        <input class="form-control<?= $invalid('disclaimerText') ?>" id="disclaimerText" name="disclaimerText" maxlength="200" required value="<?= $value('disclaimerText') ?>">
        <?= $feedback('disclaimerText') ?>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="language">Language</label>
        <select class="form-select<?= $invalid('language') ?>" id="language" name="language" required>
          <?php foreach (AssistantSetting::LANGUAGES as $code => $label): ?>
            <option value="<?= e($code) ?>" <?= ($values['language'] ?? '') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $feedback('language') ?>
      </div>
      <div class="col-md-6 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
          <input class="form-check-input" type="checkbox" role="switch" id="widgetEnabled" name="widgetEnabled" value="1" <?= !empty($values['widgetEnabled']) ? 'checked' : '' ?>>
          <label class="form-check-label" for="widgetEnabled">Show floating assistant widget</label>
        </div>
      </div>
      <div class="col-12"><button class="btn btn-primary" type="submit">Save settings</button></div>
    </form>
  </div></div>
</div></section>
