<?php
/** @var list<Specialty> $specialties   with the number of public facilities offering each one */
/** @var int $selectedSpecialty          id given in the URL (?specialty=), 0 = none */
/** @var array<string, string> $types               type value => label */
/** @var array<string, array{0: float, 1: float}> $governorates   name => [lat, lng] */
/** @var array<string, list<string>> $citiesByGovernorate */
/** @var array $mapConfig                            content of config/map.php */
/** @var string $dataUrl                             URL of the JSON endpoint */
/** @var string $facilityUrl                         URL of a facility page, without the id */
/** @var int $nearDefaultRadius  @var int $nearMaxRadius   "near me" radius (config/rules.php) */

// Everything assets/js/map.js needs, passed once through a data attribute.
$jsConfig = [
    'dataUrl' => $dataUrl,
    'facilityUrl' => $facilityUrl,
    'bounds' => $mapConfig['bounds'],
    'defaultLayer' => $mapConfig['default'],
    'providers' => $mapConfig['providers'],
    'governorates' => $governorates,
    'cities' => $citiesByGovernorate,
];
?>
<div class="container-fluid px-3 px-lg-5 py-4 medmap">
  <header class="sp-page-header" data-sp-reveal>
    <div class="sp-page-header__copy">
      <p class="medmap-eyebrow">Tunisia · 24 governorates</p>
      <h1>Find care near you</h1>
      <p>Hospitals, clinics and donation centers across Tunisia, and the specialties they offer.</p>
    </div>
  </header>

  <div class="sp-alert sp-alert--warn mb-4" role="note">
    <span aria-hidden="true">●</span>
    <div><strong>Demonstration data.</strong> The facilities shown here are fictional samples, not real establishments.</div>
  </div>

  <!-- ===== Filters ===== -->
  <form class="sp-card medmap-filters mb-4" id="medmapFilters" autocomplete="off">
    <div class="sp-card__body">
      <div class="row g-3 align-items-end">
        <div class="col-md-6 col-xl-3 sp-field">
          <label for="filterSpecialty">Specialty</label>
          <select class="sp-select" id="filterSpecialty" name="specialty">
            <option value="">All specialties</option>
            <?php foreach ($specialties as $specialty): ?>
              <option value="<?= (int)$specialty->getId() ?>" <?= $selectedSpecialty === $specialty->getId() ? 'selected' : '' ?>><?= e($specialty->getName()) ?> (<?= (int)$specialty->getFacilityCount() ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6 col-xl-3 sp-field">
          <label for="filterGovernorate">Governorate</label>
          <select class="sp-select" id="filterGovernorate" name="governorate">
            <option value="">All 24 governorates</option>
            <?php foreach ($governorates as $name => $center): ?><option value="<?= e($name) ?>"><?= e($name) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6 col-xl-2 sp-field">
          <label for="filterCity">City</label>
          <select class="sp-select" id="filterCity" name="city" disabled>
            <option value="">All cities</option>
          </select>
        </div>
        <fieldset class="col-md-6 col-xl-4 medmap-types">
          <legend>Facility type</legend>
          <?php foreach ($types as $value => $label): ?>
            <label class="medmap-type medmap-type--<?= e($value) ?>">
              <input type="checkbox" name="types[]" value="<?= e($value) ?>">
              <span class="medmap-dot" aria-hidden="true"></span><?= e($label) ?>
            </label>
          <?php endforeach; ?>
        </fieldset>
      </div>
      <!-- "Near me": nearest facilities first (distance computed by MySQL with the Haversine formula) -->
      <div class="medmap-near mt-3">
        <button class="sp-button sp-button--primary" type="button" id="medmapNearBtn">📍 Near me</button>
        <label class="medmap-near__radius">within
          <select class="sp-select" name="radius" id="medmapRadius" aria-label="Search radius">
            <?php foreach ([5, 10, 25, 50, 100, $nearMaxRadius] as $km): ?>
              <option value="<?= (int)$km ?>" <?= $km === $nearDefaultRadius ? 'selected' : '' ?>><?= (int)$km ?> km</option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="medmap-type"><input type="checkbox" name="emergency" value="1"><span class="medmap-dot" style="background:#c22a2a" aria-hidden="true"></span>Emergency service only</label>
        <input type="hidden" name="lat" id="medmapLat"><input type="hidden" name="lng" id="medmapLng">
        <button class="sp-button sp-button--soft" type="button" id="medmapNearClear" hidden>Clear my position</button>
        <span class="small text-muted" id="medmapNearHint">Uses your location, or click on the map to choose a point.</span>
      </div>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <p class="medmap-count mb-0" id="medmapCount" role="status" aria-live="polite">Loading facilities…</p>
        <button class="sp-button sp-button--outline" type="reset">Reset filters</button>
      </div>
    </div>
  </form>

  <!-- ===== Map + side panel ===== -->
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="sp-card medmap-map-card">
        <div id="medmap" class="medmap-map" role="application" aria-label="Map of healthcare facilities in Tunisia"
             data-config="<?= e(json_encode($jsConfig, JSON_UNESCAPED_UNICODE)) ?>"></div>
      </div>
    </div>
    <div class="col-lg-4">
      <!-- Result list (default view of the panel) -->
      <section class="sp-card medmap-panel" id="medmapResults" aria-labelledby="medmapResultsTitle">
        <header class="sp-card__header" id="medmapResultsTitle">Results</header>
        <div class="sp-card__body medmap-panel__body"><ul class="medmap-list" id="medmapList"></ul></div>
      </section>
      <!-- Facility details (shown when a marker or a result is selected) -->
      <section class="sp-card medmap-panel" id="medmapDetails" aria-live="polite" hidden>
        <header class="sp-card__header d-flex justify-content-between align-items-center gap-2">
          <span>Facility details</span>
          <button class="sp-button sp-button--soft medmap-back" type="button" id="medmapBack">← Results</button>
        </header>
        <div class="sp-card__body medmap-panel__body" id="medmapDetailsBody"></div>
      </section>
    </div>
  </div>
</div>
