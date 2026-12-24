<?php
/** @var Organ $organ */
/** @var list<Symptom> $symptoms */
$severityBadge = ['low' => 'sp-badge--info', 'medium' => 'sp-badge--warn', 'high' => 'sp-badge--danger'];
?>
<div class="container-fluid px-3 px-lg-5 py-4 py-lg-5 organ-page"
     data-organ-id="<?= (int)$organ->getId() ?>"
     data-organ-slug="<?= e($organ->getSlug()) ?>"
     data-organ-specialty="<?= e($organ->getSpecialty()) ?>"
     data-organ-name="<?= e($organ->getName()) ?>"
     data-csrf="<?= e($csrfToken ?? '') ?>"
     data-triage-url="<?= e(base_url('index.php?page=triage-save')) ?>">
  <header class="sp-page-header organ-hero" data-sp-reveal>
    <div class="sp-page-header__copy">
      <nav class="sp-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= e(base_url('index.php?page=body-atlas')) ?>">Body Atlas</a>
        <span class="sp-breadcrumb__separator" aria-hidden="true">/</span>
        <span><?= e($organ->getName()) ?></span>
      </nav>
      <h1><?= e($organ->getName()) ?></h1>
      <p><?= e($organ->getDescription()) ?></p>
      <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
        <span class="sp-pill"><?= e($organ->systemLabel()) ?></span>
        <span class="sp-pill"><?= e($organ->getSpecialty()) ?></span>
      </div>
    </div>
    <div class="organ3d-card" id="organ3dStage" data-organ-slug="<?= e($organ->getSlug()) ?>" data-organ-system="<?= e($organ->getSystem()) ?>" aria-label="Interactive 3D view of <?= e($organ->getName()) ?>">
      <div class="organ3d-canvas"></div>
      <span class="organ3d-caption">3D Interactive · Drag to rotate</span>
    </div>
  </header>

  <!-- 1. Overview & key vitals -->
  <section class="mb-5" data-sp-reveal aria-labelledby="overviewTitle">
    <div class="sp-section-title"><div><h2 id="overviewTitle">1. Overview &amp; key vitals</h2><p><?= e($organ->getFunction()) ?></p></div></div>
    <div class="row g-3">
      <?php foreach ($organ->vitalsList() as [$label, $value]): ?>
        <div class="col-sm-6 col-xl-4">
          <article class="sp-stat-card">
            <p class="sp-stat-card__label"><?= e($label) ?></p>
            <p class="sp-stat-card__value organ-vital"><?= e($value) ?></p>
            <p class="sp-stat-card__note">Typical healthy range</p>
          </article>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($vitalMetrics)): ?>
    <!-- Business Feature #2: Interactive Vital Signs Self-Check Calculator -->
    <div class="sp-card mt-4 vitals-calc" id="vitalsCalc" data-specialty="<?= e($organ->getSpecialty()) ?>">
      <div class="sp-card__body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div>
            <span class="sp-pill">Interactive Self-Check</span>
            <h3 class="h5 mt-2 mb-0">Check your <?= e(strtolower($organ->getName())) ?> vitals</h3>
          </div>
          <span class="small text-muted">Compare your readings against healthy reference ranges</span>
        </div>
        <form class="row g-3 align-items-end" id="vitalsCalcForm" novalidate>
          <?php foreach ($vitalMetrics as $m): ?>
            <div class="col-sm-6 col-lg-4">
              <label class="form-label small fw-semibold mb-1" for="vital_<?= e($m['key']) ?>">
                <?= e($m['label']) ?> <span class="text-muted fw-normal">(<?= e($m['unit']) ?>)</span>
              </label>
              <input class="form-control" type="number" id="vital_<?= e($m['key']) ?>"
                     step="<?= e($m['step']) ?>" placeholder="<?= e($m['placeholder']) ?>"
                     data-vital-label="<?= e($m['label']) ?>"
                     data-vital-unit="<?= e($m['unit']) ?>"
                     data-vital-min="<?= e((string)$m['min']) ?>"
                     data-vital-max="<?= e((string)$m['max']) ?>"
                     data-vital-warn-min="<?= e((string)$m['warnMin']) ?>"
                     data-vital-warn-max="<?= e((string)$m['warnMax']) ?>">
            </div>
          <?php endforeach; ?>
          <div class="col-sm-6 col-lg-4 d-flex gap-2">
            <button type="submit" class="sp-button">Evaluate vitals</button>
            <button type="reset" class="sp-button sp-button--outline">Reset</button>
          </div>
        </form>
        <div class="vitals-calc__results mt-3" id="vitalsCalcResults" hidden aria-live="polite"></div>
      </div>
    </div>
    <?php endif; ?>
  </section>

  <!-- 2. Interactive symptom explorer & 3-tier clinical triage -->
  <section class="mb-5" data-sp-reveal aria-labelledby="symptomTitle">
    <div class="sp-section-title"><div><h2 id="symptomTitle">2. What do you feel?</h2><p>Select one or more symptoms to get a personalized triage recommendation.</p></div></div>
    <div class="sp-card"><div class="sp-card__body">
      <?php if ($symptoms === []): ?>
        <p class="mb-0 text-muted">No symptoms have been registered for this organ yet.</p>
      <?php else: ?>
        <div class="symptom-tags" role="group" aria-label="Symptoms">
          <?php foreach ($symptoms as $symptom): ?>
            <button type="button" class="symptom-tag" aria-pressed="false"
                    data-symptom-id="<?= (int)$symptom->getId() ?>"
                    data-symptom="<?= e($symptom->getName()) ?>"
                    data-description="<?= e($symptom->getDescription()) ?>"
                    data-severity="<?= e($symptom->getSeverity()) ?>">
              <?= e($symptom->getName()) ?>
            </button>
          <?php endforeach; ?>
        </div>
        <div class="symptom-summary" id="symptomSummary" aria-live="polite">
          <p class="mb-0 text-muted">No symptom selected yet.</p>
        </div>
        <template id="symptomBadges"><?php foreach ($severityBadge as $level => $class): ?><span data-level="<?= e($level) ?>" class="sp-badge <?= e($class) ?>"><?= e(ucfirst($level)) ?></span><?php endforeach; ?></template>
      <?php endif; ?>
    </div></div>
  </section>

  <!-- 3. Prevention & red flags -->
  <section class="mb-5" data-sp-reveal aria-labelledby="preventionTitle">
    <div class="sp-section-title"><div><h2 id="preventionTitle">3. Prevention &amp; red flags</h2><p>Daily habits on the left, warning signs on the right.</p></div></div>
    <div class="row g-4">
      <div class="col-md-6">
        <article class="sp-card h-100 organ-prevention"><div class="sp-card__body">
          <h3 class="h5">Healthy habits</h3>
          <ul class="organ-list"><?php foreach ($organ->preventionTipsList() as $tip): ?><li><?= e($tip) ?></li><?php endforeach; ?></ul>
        </div></article>
      </div>
      <div class="col-md-6">
        <article class="sp-card h-100 organ-redflags"><div class="sp-card__body">
          <h3 class="h5">Get urgent care if you notice</h3>
          <ul class="organ-list"><?php foreach ($organ->redFlagsList() as $flag): ?><li><?= e($flag) ?></li><?php endforeach; ?></ul>
          <a class="sp-button sp-button--danger mt-2" href="tel:190">Call SAMU · 190</a>
        </div></article>
      </div>
    </div>
  </section>

  <!-- 4. Smart action bridges (to the AI Assistant and Health Map modules) -->
  <section data-sp-reveal aria-labelledby="actionsTitle">
    <div class="sp-section-title"><div><h2 id="actionsTitle">4. Next steps</h2><p>Continue your journey in the other Saha+ modules.</p></div></div>
    <div class="row g-3">
      <div class="col-md-6">
        <a class="sp-card organ-action" href="<?= e(base_url('index.php?page=coming-soon&module=health-guide&organ=' . $organ->getSlug())) ?>">
          <div class="sp-card__body"><span class="sp-pill">AI Assistant</span><h3 class="h5 mt-3">Ask Saha+ AI about the <?= e(strtolower($organ->getName())) ?></h3><p class="mb-0">Opens the assistant with this organ as context.</p></div>
        </a>
      </div>
      <div class="col-md-6">
        <a class="sp-card organ-action" href="<?= e(base_url('index.php?page=coming-soon&module=health-map&specialty=' . urlencode($organ->getSpecialty()))) ?>">
          <div class="sp-card__body"><span class="sp-pill">Health Map</span><h3 class="h5 mt-3">Find a specialist near me</h3><p class="mb-0">Shows <?= e($organ->getSpecialty()) ?> doctors on the map.</p></div>
        </a>
      </div>
    </div>
  </section>
</div>
