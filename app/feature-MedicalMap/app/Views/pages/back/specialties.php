<?php
/** @var list<Specialty> $specialties   each one with its number of facilities (LEFT JOIN facility_specialty) */
/** @var string $search */
/** @var string $category */
/** @var string $csrf */
$filtered = $search !== '' || $category !== '';
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h1 id="page-title" class="h3">Specialties</h1><p class="text-muted mb-0">Medical fields offered by the facilities (a facility offers many specialties, a specialty is offered by many facilities).</p></div>
    <a class="btn btn-primary" href="<?= e(base_url('index.php?page=admin-specialty-form')) ?>">Add specialty</a>
  </div>
  <div class="card"><div class="card-body">
    <form class="d-flex flex-wrap gap-2 mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
      <input type="hidden" name="page" value="admin-specialties">
      <input class="form-control admin-search" type="search" name="q" maxlength="100" value="<?= e($search) ?>" placeholder="Name or description…" aria-label="Search specialties">
      <select class="form-select admin-filter" name="category" aria-label="Filter by category">
        <option value="">All categories</option>
        <?php foreach (Specialty::CATEGORIES as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= $category === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-primary" type="submit">Filter</button>
      <?php if ($filtered): ?>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-specialties')) ?>">Reset</a>
      <?php endif; ?>
    </form>
    <p class="text-muted small mb-2"><?= count($specialties) ?> specialt<?= count($specialties) === 1 ? 'y' : 'ies' ?></p>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>#</th><th>Name</th><th>Category</th><th>Description</th><th>Facilities</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($specialties as $specialty): ?>
          <tr>
            <td><?= (int)$specialty->getId() ?></td>
            <td class="fw-semibold"><?= e($specialty->getName()) ?></td>
            <td><span class="sp-pill"><?= e($specialty->categoryLabel()) ?></span></td>
            <td class="small text-muted"><?= e($specialty->getDescription() ?? '—') ?></td>
            <td><a href="<?= e(base_url('index.php?page=admin-facilities&specialty=' . $specialty->getId())) ?>"><?= (int)$specialty->getFacilityCount() ?></a></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('index.php?page=admin-specialty-form&id=' . $specialty->getId())) ?>">Edit</a>
              <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=admin-specialty-delete')) ?>"
                    data-confirm="Delete the specialty <?= e($specialty->getName()) ?>?">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$specialty->getId() ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($specialties === []): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No specialty found for this search.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div></div>
</div></section>
