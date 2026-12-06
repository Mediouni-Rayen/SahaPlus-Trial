<?php
/** @var Specialty $specialty */
/** @var list<Facility> $facilities   approved facilities offering it (facility ⋈ facility_specialty), with all their specialties */
/** @var string $governorate          selected governorate, '' = all */
/** @var list<string> $governorates */
?>
<div class="container-fluid px-3 px-lg-5 py-4 medmap">
  <a class="small" href="<?= e(base_url('index.php?page=specialties')) ?>">← All specialties</a>
  <header class="sp-page-header mt-2" data-sp-reveal>
    <div class="sp-page-header__copy">
      <p class="medmap-eyebrow"><?= e($specialty->categoryLabel()) ?></p>
      <h1><?= e($specialty->getName()) ?></h1>
      <p><?= e($specialty->getDescription() ?? '') ?></p>
    </div>
  </header>

  <form class="d-flex flex-wrap align-items-end gap-2 mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
    <input type="hidden" name="page" value="specialty">
    <input type="hidden" name="id" value="<?= (int)$specialty->getId() ?>">
    <div class="sp-field">
      <label for="governorate">Governorate</label>
      <select class="sp-select" id="governorate" name="governorate" onchange="this.form.submit()">
        <option value="">All 24 governorates</option>
        <?php foreach ($governorates as $name): ?><option value="<?= e($name) ?>" <?= $governorate === $name ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
      </select>
    </div>
    <noscript><button class="sp-button sp-button--primary" type="submit">Filter</button></noscript>
    <a class="sp-button sp-button--outline" href="<?= e(base_url('index.php?page=map&specialty=' . $specialty->getId())) ?>">📍 See them on the map</a>
  </form>

  <p class="medmap-count"><?= count($facilities) ?> facilit<?= count($facilities) === 1 ? 'y offers' : 'ies offer' ?> <?= e($specialty->getName()) ?><?= $governorate !== '' ? ' in ' . e($governorate) : '' ?></p>
  <?php if ($facilities === []): ?>
    <div class="sp-empty"><h2 class="h6">No facility offers this specialty here</h2><p class="mb-0">Try all the governorates.</p></div>
  <?php else: ?>
    <div class="medmap-card-grid">
      <?php foreach ($facilities as $facility): ?>
        <a class="medmap-specialty-card" href="<?= e(base_url('index.php?page=facility&id=' . $facility->getId())) ?>">
          <strong><?= e($facility->getName()) ?></strong>
          <small><?= e($facility->typeLabel()) ?> · <?= e($facility->getCity()) ?>, <?= e($facility->getGovernorate()) ?><?= $facility->hasEmergency() ? ' · Emergency' : '' ?></small>
          <span class="medmap-chips">
            <?php foreach ($facility->getSpecialties() as $offered): ?>
              <span class="sp-pill"><?= e($offered->getName()) ?></span>
            <?php endforeach; ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
