<?php
/** @var list<Organ> $organs */
/** @var array{byOrgan: array<int, array{total: int, high: int}>, totalOrgans: int, totalSymptoms: int, highSymptoms: int, incompleteOrgans: int} $stats */
/** @var array<string, string> $systems */
/** @var string $search */
/** @var string $system */
/** @var string $csrf */
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <h1 id="page-title" class="h3">Organs</h1>
      <p class="text-muted mb-0">Organs displayed on the interactive 3D &amp; 2D Body Atlas (1 organ → 0..* symptoms).</p>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-organs-export&q=' . urlencode($search) . '&system=' . urlencode($system))) ?>">Export CSV</a>
      <a class="btn btn-primary" href="<?= e(base_url('index.php?page=admin-organ-form')) ?>">Add organ</a>
    </div>
  </div>

  <!-- Coverage KPIs computed via SQL LEFT JOIN (`organ LEFT JOIN symptom`) -->
  <div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
      <div class="card"><div class="card-body py-3">
        <div class="text-muted small">Total organs</div>
        <div class="h4 mb-0 fw-bold"><?= (int)$stats['totalOrgans'] ?></div>
      </div></div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="card"><div class="card-body py-3">
        <div class="text-muted small">Linked symptoms</div>
        <div class="h4 mb-0 fw-bold"><?= (int)$stats['totalSymptoms'] ?></div>
      </div></div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="card"><div class="card-body py-3">
        <div class="text-muted small">High-severity symptoms</div>
        <div class="h4 mb-0 fw-bold text-danger"><?= (int)$stats['highSymptoms'] ?></div>
      </div></div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="card"><div class="card-body py-3">
        <div class="text-muted small">Organs without symptoms</div>
        <div class="h4 mb-0 fw-bold <?= $stats['incompleteOrgans'] > 0 ? 'text-warning' : 'text-success' ?>"><?= (int)$stats['incompleteOrgans'] ?></div>
      </div></div>
    </div>
  </div>

  <!-- Clinical Triage Analytics (`organ LEFT JOIN symptom_check GROUP BY o.id`) -->
  <?php if (!empty($triage)): ?>
  <div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
      <div class="card border-success-subtle"><div class="card-body py-3">
        <div class="text-muted small">Saved triage checks</div>
        <div class="h5 mb-0 fw-bold"><?= (int)$triage['totalChecks'] ?></div>
      </div></div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="card border-danger-subtle"><div class="card-body py-3">
        <div class="text-muted small">Urgent triage alerts</div>
        <div class="h5 mb-0 fw-bold text-danger"><?= (int)$triage['urgentChecks'] ?></div>
      </div></div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="card border-warning-subtle"><div class="card-body py-3">
        <div class="text-muted small">Consultations advised</div>
        <div class="h5 mb-0 fw-bold text-warning-emphasis"><?= (int)$triage['consultChecks'] ?></div>
      </div></div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="card"><div class="card-body py-3">
        <div class="text-muted small">Most-checked organ</div>
        <div class="h5 mb-0 fw-bold"><?= e($triage['topOrganName']) ?> <small class="text-muted fw-normal">(<?= (int)$triage['topOrganChecks'] ?>)</small></div>
      </div></div>
    </div>
  </div>
  <?php endif; ?>

  <div class="card"><div class="card-body">
    <form class="d-flex flex-wrap gap-2 mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
      <input type="hidden" name="page" value="admin-organs">
      <input class="form-control admin-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Search name, specialty or function…" aria-label="Search organs">
      <select class="form-select admin-filter" name="system" aria-label="Filter by body system">
        <option value="">All systems</option>
        <?php foreach ($systems as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= $system === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-primary" type="submit">Filter</button>
      <?php if ($search !== '' || $system !== ''): ?>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-organs')) ?>">Reset</a>
      <?php endif; ?>
    </form>

    <p class="text-muted small mb-2"><?= count($organs) ?> organ<?= count($organs) === 1 ? '' : 's' ?></p>

    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>#</th>
            <th>Organ</th>
            <th>System</th>
            <th>Specialty</th>
            <th>Clinical content</th>
            <th>Symptoms</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($organs as $organ):
            $organStat = $stats['byOrgan'][$organ->getId()] ?? ['total' => 0, 'high' => 0];
            $count = $organStat['total'];
            $highCount = $organStat['high'];
        ?>
          <tr>
            <td><?= (int)$organ->getId() ?></td>
            <td>
              <div class="fw-semibold"><?= e($organ->getName()) ?></div>
              <div class="text-muted small"><code><?= e($organ->getSlug()) ?></code> · (<?= (int)$organ->getHotspotX() ?>, <?= (int)$organ->getHotspotY() ?>)</div>
            </td>
            <td><span class="sp-pill"><?= e($organ->systemLabel()) ?></span></td>
            <td><?= e($organ->getSpecialty()) ?></td>
            <td class="text-muted small">
              <div><?= e($organ->getFunction()) ?></div>
              <div class="mt-1">
                <?= count($organ->vitalsList()) ?> vital(s) ·
                <?= count($organ->preventionTipsList()) ?> tip(s) ·
                <?= count($organ->redFlagsList()) ?> red flag(s)
              </div>
            </td>
            <td class="text-nowrap">
              <a class="text-decoration-none fw-semibold" href="<?= e(base_url('index.php?page=admin-symptoms&organ_id=' . $organ->getId())) ?>">
                <?= $count ?> symptom<?= $count === 1 ? '' : 's' ?>
              </a>
              <?php if ($count === 0): ?>
                <div><span class="severity-badge severity-badge--medium mt-1">Needs symptoms</span></div>
              <?php elseif ($highCount > 0): ?>
                <div><span class="severity-badge severity-badge--high mt-1"><?= $highCount ?> high</span></div>
              <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('index.php?page=organ&slug=' . $organ->getSlug())) ?>" target="_blank" rel="noopener">View</a>
              <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-symptom-form&organ_id=' . $organ->getId())) ?>">+ Symptom</a>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('index.php?page=admin-organ-form&id=' . $organ->getId())) ?>">Edit</a>
              <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=admin-organ-delete')) ?>"
                    data-confirm="Delete the organ &quot;<?= e($organ->getName()) ?>&quot;?">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$organ->getId() ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($organs === []): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No organ found for this search.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div></div>
</div></section>
