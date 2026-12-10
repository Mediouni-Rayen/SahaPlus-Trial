<?php
/** @var list<Organ> $organs */
/** @var array<int, int> $symptomCounts */
/** @var string $symptomQuery */
/** @var string $symptomSeverity */
/** @var string $searchError */
/** @var list<Symptom> $matchedSymptoms */
$layers = ['all' => 'All systems'] + Organ::SYSTEMS;
$severities = Symptom::SEVERITIES;
$severityBadge = ['low' => 'sp-badge--info', 'medium' => 'sp-badge--warn', 'high' => 'sp-badge--danger'];
$isFiltered = ($symptomQuery !== '' || $symptomSeverity !== '') && $searchError === '';
?>
<div class="container-fluid px-3 px-lg-5 py-4 py-lg-5 atlas" data-layer="all">
  <header class="sp-page-header" data-sp-reveal>
    <div class="sp-page-header__copy">
      <p class="atlas-eyebrow">Explore · Understand · Act</p>
      <h1>Your body, explained simply</h1>
      <p>Click a part of the body or search a symptom to learn how it works, its severity and which specialist to consult.</p>
    </div>
    <a class="sp-button sp-button--outline" href="<?= e(base_url('index.php?page=login')) ?>">Log in</a>
  </header>

  <!-- Advanced business rule: cross-organ symptom search (SQL INNER JOIN) -->
  <section class="sp-card mb-4" data-sp-reveal aria-label="Cross-organ symptom search">
    <div class="sp-card__body">
      <form class="row g-2 align-items-start" method="get" action="<?= e(base_url('index.php')) ?>" data-validate-form="atlas-search" novalidate>
        <input type="hidden" name="page" value="body-atlas">
        <div class="col-sm-6 col-md-6">
          <label class="visually-hidden" for="atlasSymptomSearch">Search a symptom across all organs</label>
          <input class="form-control<?= $searchError !== '' ? ' is-invalid' : '' ?>" id="atlasSymptomSearch" type="search" name="q" maxlength="80" value="<?= e($symptomQuery) ?>"
                 placeholder="What do you feel? Search a symptom across all organs (e.g. breath, pain, dizziness)…">
          <div class="invalid-feedback<?= $searchError !== '' ? ' d-block' : '' ?>" data-client-error="q"><?= e($searchError) ?></div>
        </div>
        <div class="col-sm-3 col-md-3">
          <label class="visually-hidden" for="atlasSymptomSeverity">Filter by severity</label>
          <select class="form-select" id="atlasSymptomSeverity" name="severity">
            <option value="">All severities</option>
            <?php foreach ($severities as $sevKey => $sevLabel): ?>
              <option value="<?= e($sevKey) ?>" <?= $symptomSeverity === $sevKey ? 'selected' : '' ?>><?= e($sevLabel) ?> severity</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-3 col-md-3 d-flex gap-2">
          <button class="sp-button w-100" type="submit">Find organ</button>
          <?php if ($symptomQuery !== '' || $symptomSeverity !== ''): ?>
            <a class="sp-button sp-button--outline" href="<?= e(base_url('index.php?page=body-atlas')) ?>">Reset</a>
          <?php endif; ?>
        </div>
      </form>

      <?php if ($isFiltered): ?>
        <div class="mt-3 pt-3 border-top">
          <p class="small text-muted mb-2">
            <?= count($matchedSymptoms) ?> matching symptom<?= count($matchedSymptoms) === 1 ? '' : 's' ?>
            <?php if ($symptomQuery !== ''): ?>for <strong>"<?= e($symptomQuery) ?>"</strong><?php endif; ?>
            <?php if ($symptomSeverity !== ''): ?>(severity: <strong><?= e($severities[$symptomSeverity] ?? $symptomSeverity) ?></strong>)<?php endif; ?>:
          </p>
          <?php if ($matchedSymptoms === []): ?>
            <p class="mb-0 text-muted">No symptom matched your search. Try another keyword or click an organ below.</p>
          <?php else: ?>
            <div class="row g-2">
              <?php foreach ($matchedSymptoms as $match): ?>
                <div class="col-md-6">
                  <a class="sp-card d-block text-decoration-none text-reset h-100" href="<?= e(base_url('index.php?page=organ&slug=' . $match->getOrganSlug())) ?>">
                    <div class="sp-card__body py-2 px-3 d-flex justify-content-between align-items-start gap-2">
                      <div>
                        <div class="fw-semibold"><?= e($match->getName()) ?> <span class="text-muted fw-normal">→ <?= e($match->getOrganName()) ?></span></div>
                        <div class="small text-muted"><?= e($match->getDescription()) ?></div>
                        <div class="small mt-1"><span class="sp-pill"><?= e($match->getOrganSpecialty()) ?></span></div>
                      </div>
                      <span class="sp-badge <?= e($severityBadge[$match->getSeverity()] ?? 'sp-badge--info') ?>"><?= e($match->severityLabel()) ?></span>
                    </div>
                  </a>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <div class="atlas-layers" role="tablist" aria-label="Body system layers" data-sp-reveal>
    <?php foreach ($layers as $key => $label): ?>
      <button type="button" class="atlas-layer<?= $key === 'all' ? ' is-active' : '' ?>" role="tab"
              aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>" data-layer-btn="<?= e($key) ?>"><?= e($label) ?></button>
    <?php endforeach; ?>
  </div>

  <div class="row g-4 align-items-start">
    <div class="col-lg-5">
      <section class="sp-card atlas-figure" data-sp-reveal aria-label="Interactive 3D and 2D body atlas">
        <div class="atlas-figure__top">
          <div class="atlas-mode-switch" role="group" aria-label="Atlas display mode">
            <button type="button" class="atlas-mode-btn is-active" data-view-mode="3d" aria-pressed="true">3D Heatmap</button>
            <button type="button" class="atlas-mode-btn" data-view-mode="2d" aria-pressed="false">2D Map</button>
          </div>
          <button type="button" class="atlas-3d-trigger" id="open3dExplorer">Full 3D Anatomy ↗</button>
        </div>

        <!-- Native Three.js 3D Interactive Body Stage -->
        <div class="atlas3d-stage" id="atlas3dStage">
          <div class="atlas3d-loading" aria-live="polite">Loading 3D anatomical viewer…</div>
          <div class="atlas3d-canvas" aria-label="Interactive 3D human body with clickable organs"></div>
          <div class="atlas3d-tooltip" hidden></div>

          <div class="atlas3d-controls">
            <div class="atlas3d-presets" role="group" aria-label="3D camera angles">
              <button type="button" class="atlas3d-btn" data-3d-preset="front">Front</button>
              <button type="button" class="atlas3d-btn" data-3d-preset="back">Back</button>
              <button type="button" class="atlas3d-btn" data-3d-preset="left">Left</button>
              <button type="button" class="atlas3d-btn" data-3d-preset="right">Right</button>
              <button type="button" class="atlas3d-btn" data-3d-action="autorotate" aria-pressed="true">Rotate</button>
              <button type="button" class="atlas3d-btn" data-3d-preset="reset">Reset</button>
            </div>
            <label class="atlas3d-xray" for="atlas3dXray">
              <span>X-Ray</span>
              <input type="range" id="atlas3dXray" min="10" max="70" value="34" aria-label="Body shell opacity">
            </label>
          </div>
          <p class="atlas-hint">Drag to rotate 360° · Scroll to zoom · Click any glowing organ to inspect.</p>
        </div>

        <!-- 2D Anatomical SVG Silhouette (Fallback / 2D Mode) -->
        <div class="atlas2d-stage" id="atlas2dStage" hidden>
          <svg viewBox="0 0 300 600" class="atlas-svg" role="img" aria-labelledby="atlasSvgTitle">
            <title id="atlasSvgTitle">Human body anatomy with clickable organs</title>
            <?php $silhouetteIdPrefix = 'front'; require __DIR__ . '/../../partials/body_silhouette.php'; ?>
            <?php foreach ($organs as $organ):
                $x = $organ->getHotspotX();
                $y = $organ->getHotspotY();
            ?>
              <a href="<?= e(base_url('index.php?page=organ&slug=' . $organ->getSlug())) ?>" class="atlas-hotspot"
                 data-system="<?= e($organ->getSystem()) ?>" data-organ="<?= e($organ->getSlug()) ?>" aria-label="<?= e($organ->getName()) ?>">
                <circle class="atlas-hotspot__pulse" cx="<?= (int)$x ?>" cy="<?= (int)$y ?>" r="14"/>
                <circle class="atlas-hotspot__dot" cx="<?= (int)$x ?>" cy="<?= (int)$y ?>" r="7"/>
              </a>
            <?php endforeach; ?>
          </svg>
          <p class="atlas-hint">Tip: hover a dot to see the organ name, click to open its page.</p>
        </div>

        <script type="application/json" id="atlas3dData"><?= json_encode($atlas3dPayload ?? [], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
      </section>
    </div>

    <div class="col-lg-7">
      <div class="sp-section-title" data-sp-reveal>
        <div><h2 id="atlasLayerTitle">All systems</h2><p>Select an organ to open its dedicated page.</p></div>
      </div>
      <div class="row g-3">
        <?php foreach ($organs as $organ):
            $count = (int)($symptomCounts[$organ->getId()] ?? 0);
        ?>
          <div class="col-sm-6 atlas-organ" data-system="<?= e($organ->getSystem()) ?>">
            <a class="sp-card atlas-organ-card" data-organ-card="<?= e($organ->getSlug()) ?>"
               href="<?= e(base_url('index.php?page=organ&slug=' . $organ->getSlug())) ?>">
              <div class="sp-card__body">
                <div class="d-flex justify-content-between align-items-center gap-2">
                  <span class="sp-pill"><?= e($organ->getSpecialty()) ?></span>
                  <span class="small text-muted"><?= $count ?> symptom<?= $count === 1 ? '' : 's' ?></span>
                </div>
                <h3 class="h5 mt-3 mb-1"><?= e($organ->getName()) ?></h3>
                <p class="mb-0"><?= e($organ->getFunction()) ?></p>
              </div>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="sp-alert mt-4" role="note" data-sp-reveal>
        <span aria-hidden="true">●</span>
        <div>The Body Atlas is educational. It does not replace a medical consultation.</div>
      </div>

      <!-- Advanced Business Feature #1: Interactive 3D Multi-Organ Severity Heatmap -->
      <section class="sp-card mt-4 atlas-heatmap" id="atlasHeatmap" data-sp-reveal aria-labelledby="heatmapTitle">
        <div class="sp-card__body">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
              <span class="sp-pill">3D Clinical Heatmap</span>
              <h3 class="h5 mt-2 mb-0" id="heatmapTitle">Quick Full-Body Symptom Check</h3>
            </div>
            <button type="button" class="atlas3d-btn" id="heatmapClear" hidden>Clear heatmap</button>
          </div>
          <p class="small text-muted mb-3">Select what you feel across organs — affected organs light up on the 3D body by severity (<span class="text-success fw-semibold">Low</span> · <span class="text-warning fw-semibold">Medium</span> · <span class="text-danger fw-semibold">High</span>).</p>
          <div class="heatmap-chips" role="group" aria-label="Full-body symptoms">
            <?php foreach (($allSymptoms ?? []) as $sym): ?>
              <button type="button" class="heatmap-chip" aria-pressed="false"
                      data-hm-organ="<?= e($sym->getOrganSlug()) ?>"
                      data-hm-organ-name="<?= e($sym->getOrganName()) ?>"
                      data-hm-specialty="<?= e($sym->getOrganSpecialty()) ?>"
                      data-hm-severity="<?= e($sym->getSeverity()) ?>"
                      data-hm-name="<?= e($sym->getName()) ?>">
                <span class="heatmap-dot heatmap-dot--<?= e($sym->getSeverity()) ?>" aria-hidden="true"></span>
                <?= e($sym->getName()) ?>
                <small class="opacity-75">(<?= e($sym->getOrganName()) ?>)</small>
              </button>
            <?php endforeach; ?>
          </div>
          <div class="heatmap-result mt-3" id="heatmapResult" hidden aria-live="polite"></div>
        </div>
      </section>
    </div>
  </div>
</div>

<!-- Fullscreen 3D Human Atlas Modal (BodyParts3D 4.0 · 2,234+ anatomical structures + Saha+ Organ Quick-Jump) -->
<div class="atlas-3d-modal" id="atlas3dModal" role="dialog" aria-modal="true" aria-labelledby="atlas3dTitle" hidden>
  <div class="atlas-3d-modal__panel">
    <div class="atlas-3d-modal__bar">
      <div>
        <strong id="atlas3dTitle">Saha+ · 3D Human Atlas</strong>
        <span class="atlas-3d-modal__credit"> · BodyParts3D 4.0 · English &amp; Arabic · 2,234+ structures</span>
      </div>
      <div class="d-flex align-items-center gap-2">
        <a class="atlas-3d-modal__link" href="<?= e(base_url('assets/human-atlas/index.html')) ?>" target="_blank" rel="noopener">Open full page ↗</a>
        <button type="button" class="atlas-3d-modal__close" id="close3dExplorer" aria-label="Close 3D Human Atlas">✕ Close</button>
      </div>
    </div>
    <div class="atlas-3d-modal__organs" aria-label="Open Saha+ organ clinical page">
      <span class="atlas-3d-modal__organs-label">Clinical pages:</span>
      <?php foreach ($organs as $organ): ?>
        <a class="atlas-3d-modal__organ-pill" href="<?= e(base_url('index.php?page=organ&slug=' . $organ->getSlug())) ?>"><?= e($organ->getName()) ?></a>
      <?php endforeach; ?>
    </div>
    <iframe class="atlas-3d-modal__frame" id="atlas3dFrame"
            data-src="<?= e(base_url('assets/human-atlas/index.html')) ?>"
            title="Saha+ 3D Human Atlas"
            allow="fullscreen"></iframe>
  </div>
</div>
