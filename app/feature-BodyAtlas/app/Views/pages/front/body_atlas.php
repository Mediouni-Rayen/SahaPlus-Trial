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
      <section class="sp-card atlas-figure" data-sp-reveal aria-label="Interactive body silhouette">
        <div class="d-flex justify-content-between align-items-center mb-2 px-2">
          <span class="small fw-semibold text-muted">2D Anatomical Atlas</span>
          <button type="button" class="atlas-3d-trigger" id="open3dExplorer">Explore in 3D ↗</button>
        </div>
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
    </div>
  </div>
</div>

<!-- Fullscreen 3D Human Atlas Modal (Saha+ Botanical Theme) -->
<div class="atlas-3d-modal" id="atlas3dModal" role="dialog" aria-modal="true" aria-labelledby="atlas3dTitle" hidden>
  <div class="atlas-3d-modal__panel">
    <div class="atlas-3d-modal__bar">
      <div>
        <strong id="atlas3dTitle">Saha+ · 3D Human Atlas</strong>
        <span class="atlas-3d-modal__credit"> · English &amp; Arabic · 3,400+ selectable structures (MIT / CC BY 4.0)</span>
      </div>
      <div class="d-flex align-items-center gap-2">
        <a class="atlas-3d-modal__link" href="<?= e(base_url('assets/human-atlas/index.html')) ?>" target="_blank" rel="noopener">Open full page ↗</a>
        <button type="button" class="atlas-3d-modal__close" id="close3dExplorer" aria-label="Close 3D Human Atlas">✕ Close</button>
      </div>
    </div>
    <iframe class="atlas-3d-modal__frame" id="atlas3dFrame"
            data-src="<?= e(base_url('assets/human-atlas/index.html')) ?>"
            title="Saha+ 3D Human Atlas"
            allow="fullscreen"></iframe>
  </div>
</div>
