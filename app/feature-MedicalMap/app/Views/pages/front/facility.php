<?php
/** @var Facility $facility        with its specialties (facility ⋈ facility_specialty ⋈ specialty) */
/** @var array $tile               street map provider (config/map.php) */
/** @var ?array $currentUser */
$mapData = ['lat' => $facility->getLatitude(), 'lng' => $facility->getLongitude(), 'name' => $facility->getName(), 'tile' => $tile];
$specialties = $facility->getSpecialties();
?>
<div class="container-fluid px-3 px-lg-5 py-4 medmap">
  <a class="small" href="<?= e(base_url('index.php?page=map')) ?>">← Back to the map</a>
  <header class="sp-page-header mt-2" data-sp-reveal>
    <div class="sp-page-header__copy">
      <p class="medmap-eyebrow"><?= e($facility->typeLabel()) ?> · <?= e($facility->getGovernorate()) ?></p>
      <h1><?= e($facility->getName()) ?></h1>
      <p class="d-flex flex-wrap gap-2 mb-0">
        <?php if ($facility->hasEmergency()): ?><span class="sp-badge sp-badge--danger">Emergency service</span><?php endif; ?>
        <?php if ($facility->isDemo()): ?><span class="sp-badge sp-badge--warn">Demo data</span><?php endif; ?>
        <?php if (!$facility->isApproved()): ?><?php $status = $facility->getStatus(); $reason = $facility->getRejectionReason(); require __DIR__ . '/../../partials/status_badge.php'; ?><?php endif; ?>
      </p>
    </div>
  </header>

  <div class="row g-4">
    <div class="col-lg-5">
      <section class="sp-card h-100"><div class="sp-card__body">
        <h2 class="h5">Information</h2>
        <dl class="medmap-facts">
          <dt>Address</dt><dd><?= e($facility->getAddress()) ?></dd>
          <dt>City</dt><dd><?= e($facility->getCity()) ?></dd>
          <dt>Governorate</dt><dd><?= e($facility->getGovernorate()) ?></dd>
          <dt>Phone</dt><dd><?= e($facility->getPhone() ?? 'Not available') ?></dd>
          <dt>Specialties</dt><dd><?= count($specialties) ?></dd>
        </dl>
      </div></section>
    </div>
    <div class="col-lg-7">
      <div class="sp-card medmap-map-card h-100">
        <div id="facilityMap" class="medmap-mini-map" role="img" aria-label="Location of <?= e($facility->getName()) ?>"
             data-config="<?= e(json_encode($mapData, JSON_UNESCAPED_UNICODE)) ?>"></div>
      </div>
    </div>
  </div>

  <section class="mt-4" aria-labelledby="specialtiesTitle">
    <h2 class="h4" id="specialtiesTitle">Specialties offered (<?= count($specialties) ?>)</h2>
    <?php if ($specialties === []): ?>
      <p class="text-muted"><?= $facility->getType() === 'donation_center' ? 'A donation center collects blood: it offers no medical specialty.' : 'No specialty is registered for this facility yet.' ?></p>
    <?php else: ?>
      <div class="medmap-card-grid">
        <?php foreach ($specialties as $specialty): ?>
          <a class="medmap-specialty-card" href="<?= e(base_url('index.php?page=specialty&id=' . $specialty->getId())) ?>">
            <strong><?= e($specialty->getName()) ?></strong>
            <span class="sp-pill align-self-start"><?= e($specialty->categoryLabel()) ?></span>
            <small><?= e($specialty->getDescription() ?? '') ?></small>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
