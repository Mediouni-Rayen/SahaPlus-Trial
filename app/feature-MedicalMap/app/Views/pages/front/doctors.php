<?php
/** @var list<Doctor> $doctors       approved doctors, each read WITH its facility (doctor JOIN facility) */
/** @var array{text: string, specialty: string, governorate: string} $filters */
/** @var list<string> $specialties */
/** @var list<string> $governorates */
$filtered = $filters['text'] !== '' || $filters['specialty'] !== '' || $filters['governorate'] !== '';
?>
<div class="container-fluid px-3 px-lg-5 py-4 medmap">
  <header class="sp-page-header" data-sp-reveal>
    <div class="sp-page-header__copy">
      <p class="medmap-eyebrow">Directory</p>
      <h1>Find a doctor</h1>
      <p>Search by name, specialty or governorate. Each doctor is shown with the facility where they work.</p>
    </div>
  </header>

  <form class="sp-card mb-4" method="get" action="<?= e(base_url('index.php')) ?>">
    <div class="sp-card__body">
      <input type="hidden" name="page" value="doctors">
      <div class="row g-3 align-items-end">
        <div class="col-md-4 sp-field">
          <label for="q">Name or facility</label>
          <input class="sp-input" id="q" name="q" type="search" maxlength="100" value="<?= e($filters['text']) ?>" placeholder="e.g. Demo-12">
        </div>
        <div class="col-md-3 sp-field">
          <label for="specialty">Specialty</label>
          <select class="sp-select" id="specialty" name="specialty">
            <option value="">All specialties</option>
            <?php foreach ($specialties as $name): ?><option value="<?= e($name) ?>" <?= $filters['specialty'] === $name ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3 sp-field">
          <label for="governorate">Governorate</label>
          <select class="sp-select" id="governorate" name="governorate">
            <option value="">All 24 governorates</option>
            <?php foreach ($governorates as $name): ?><option value="<?= e($name) ?>" <?= $filters['governorate'] === $name ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button class="sp-button sp-button--primary" type="submit">Search</button>
          <?php if ($filtered): ?><a class="sp-button sp-button--outline" href="<?= e(base_url('index.php?page=doctors')) ?>">Reset</a><?php endif; ?>
        </div>
      </div>
    </div>
  </form>

  <p class="medmap-count"><?= count($doctors) ?> doctor<?= count($doctors) === 1 ? '' : 's' ?></p>
  <?php if ($doctors === []): ?>
    <div class="sp-empty"><h2 class="h6">No doctor matches this search</h2><p class="mb-0">Try another specialty or governorate.</p></div>
  <?php else: ?>
    <div class="medmap-doctor-grid">
      <?php foreach ($doctors as $doctor): ?>
        <article class="medmap-doctor-card">
          <strong><?= e($doctor->fullName()) ?></strong>
          <span class="sp-pill align-self-start"><?= e($doctor->getSpecialty()) ?></span>
          <a href="<?= e(base_url('index.php?page=facility&id=' . $doctor->getFacilityId())) ?>"><?= e((string)$doctor->getFacilityName()) ?></a>
          <small><?= e((string)$doctor->getFacilityCity()) ?>, <?= e((string)$doctor->getFacilityGovernorate()) ?></small>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
