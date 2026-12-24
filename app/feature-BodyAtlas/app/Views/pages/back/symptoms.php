<?php
/** @var list<Symptom> $symptoms */
/** @var list<Organ> $organs */
/** @var array<string, string> $severities */
/** @var string $search */
/** @var int $organId */
/** @var string $severity */
/** @var string $csrf */
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <h1 id="page-title" class="h3">Symptoms</h1>
      <p class="text-muted mb-0">Symptom tags linked to each organ via a database JOIN (<code>symptom INNER JOIN organ</code>).</p>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-symptoms-export&q=' . urlencode($search) . '&organ_id=' . (int)$organId . '&severity=' . urlencode($severity))) ?>">Export CSV</a>
      <a class="btn btn-primary" href="<?= e(base_url('index.php?page=admin-symptom-form' . ($organId > 0 ? '&organ_id=' . $organId : ''))) ?>">Add symptom</a>
    </div>
  </div>

  <div class="card"><div class="card-body">
    <form class="d-flex flex-wrap gap-2 mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
      <input type="hidden" name="page" value="admin-symptoms">
      <input class="form-control admin-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Search symptom, description or organ…" aria-label="Search symptoms">
      <select class="form-select admin-filter" name="organ_id" aria-label="Filter by organ">
        <option value="0">All organs</option>
        <?php foreach ($organs as $organ): ?>
          <option value="<?= (int)$organ->getId() ?>" <?= $organId === $organ->getId() ? 'selected' : '' ?>><?= e($organ->getName()) ?></option>
        <?php endforeach; ?>
      </select>
      <select class="form-select admin-filter" name="severity" aria-label="Filter by severity">
        <option value="">All severities</option>
        <?php foreach ($severities as $sevKey => $sevLabel): ?>
          <option value="<?= e($sevKey) ?>" <?= $severity === $sevKey ? 'selected' : '' ?>><?= e($sevLabel) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-primary" type="submit">Filter</button>
      <?php if ($search !== '' || $organId > 0 || $severity !== ''): ?>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-symptoms')) ?>">Reset</a>
      <?php endif; ?>
    </form>

    <p class="text-muted small mb-2"><?= count($symptoms) ?> symptom<?= count($symptoms) === 1 ? '' : 's' ?></p>

    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>#</th>
            <th>Symptom</th>
            <th>Organ (JOIN)</th>
            <th>Specialty</th>
            <th>Severity</th>
            <th>Description</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($symptoms as $symptom): ?>
          <tr>
            <td><?= (int)$symptom->getId() ?></td>
            <td class="fw-semibold"><?= e($symptom->getName()) ?></td>
            <td>
              <a class="text-decoration-none" href="<?= e(base_url('index.php?page=organ&slug=' . $symptom->getOrganSlug())) ?>" target="_blank" rel="noopener">
                <?= e($symptom->getOrganName()) ?>
              </a>
            </td>
            <td><span class="sp-pill"><?= e($symptom->getOrganSpecialty()) ?></span></td>
            <td>
              <span class="severity-badge severity-badge--<?= e($symptom->getSeverity()) ?>">
                <?= e($symptom->severityLabel()) ?>
              </span>
            </td>
            <td class="text-muted small"><?= e($symptom->getDescription()) ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('index.php?page=admin-symptom-form&id=' . $symptom->getId())) ?>">Edit</a>
              <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=admin-symptom-delete')) ?>"
                    data-confirm="Delete the symptom &quot;<?= e($symptom->getName()) ?>&quot;?">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$symptom->getId() ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($symptoms === []): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No symptom found for this filter.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div></div>
</div></section>
