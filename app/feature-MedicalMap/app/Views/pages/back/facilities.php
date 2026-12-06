<?php
/** @var list<Facility> $facilities   each one with its specialties (many-to-many join) */
/** @var list<Specialty> $specialties  for the filter */
/** @var int $specialtyId */
/** @var string $search */
/** @var string $type */
/** @var string $status */
/** @var string $csrf */
$filtered = $search !== '' || $type !== '' || $status !== '' || $specialtyId !== 0;
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h1 id="page-title" class="h3">Facilities</h1><p class="text-muted mb-0">Hospitals, clinics and donation centers in Tunisia, and the users' proposals.</p></div>
    <a class="btn btn-primary" href="<?= e(base_url('index.php?page=admin-facility-form')) ?>">Add facility</a>
  </div>
  <div class="card"><div class="card-body">
    <form class="d-flex flex-wrap gap-2 mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
      <input type="hidden" name="page" value="admin-facilities">
      <input class="form-control admin-search" type="search" name="q" maxlength="100" value="<?= e($search) ?>" placeholder="Name, city or governorate…" aria-label="Search facilities">
      <select class="form-select admin-filter" name="type" aria-label="Filter by type">
        <option value="">All types</option>
        <?php foreach (Facility::TYPES as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= $type === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <select class="form-select admin-filter" name="specialty" aria-label="Filter by specialty">
        <option value="">All specialties</option>
        <?php foreach ($specialties as $specialtyOption): ?>
          <option value="<?= (int)$specialtyOption->getId() ?>" <?= $specialtyId === $specialtyOption->getId() ? 'selected' : '' ?>><?= e($specialtyOption->getName()) ?></option>
        <?php endforeach; ?>
      </select>
      <select class="form-select admin-filter" name="status" aria-label="Filter by status">
        <option value="">All statuses</option>
        <?php foreach (Status::cases() as $case): ?>
          <option value="<?= e($case->value) ?>" <?= $status === $case->value ? 'selected' : '' ?>><?= e($case->label()) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-primary" type="submit">Filter</button>
      <?php if ($filtered): ?>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-facilities')) ?>">Reset</a>
      <?php endif; ?>
    </form>
    <p class="text-muted small mb-2"><?= count($facilities) ?> facilit<?= count($facilities) === 1 ? 'y' : 'ies' ?></p>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>#</th><th>Name</th><th>Type</th><th>City</th><th>Governorate</th><th>Emergency</th><th>Specialties</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($facilities as $facility): ?>
          <tr>
            <td><?= (int)$facility->getId() ?></td>
            <td class="fw-semibold">
              <?= e($facility->getName()) ?>
              <?php if ($facility->getSubmittedBy() !== null): ?><small class="d-block text-muted">Proposed by user #<?= (int)$facility->getSubmittedBy() ?></small><?php endif; ?>
            </td>
            <td><span class="sp-pill"><?= e($facility->typeLabel()) ?></span></td>
            <td><?= e($facility->getCity()) ?></td>
            <td><?= e($facility->getGovernorate()) ?></td>
            <td><?= $facility->hasEmergency() ? '<span class="sp-badge sp-badge--danger">Yes</span>' : '<span class="text-muted">No</span>' ?></td>
            <td class="medmap-chips">
              <?php foreach ($facility->getSpecialties() as $offered): ?><span class="sp-pill"><?= e($offered->getName()) ?></span><?php endforeach; ?>
              <?php if ($facility->getSpecialties() === []): ?><span class="text-muted">None</span><?php endif; ?>
            </td>
            <td><?php $status = $facility->getStatus(); $reason = $facility->getRejectionReason(); require __DIR__ . '/../../partials/status_badge.php'; ?></td>
            <td class="text-end text-nowrap">
              <?php if ($facility->getStatus() === Status::Pending): ?>
                <?php $entity = 'facility'; $rowId = $facility->getId(); $rowLabel = $facility->getName(); require __DIR__ . '/../../partials/moderation_actions.php'; ?>
              <?php endif; ?>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('index.php?page=admin-facility-form&id=' . $facility->getId())) ?>">Edit</a>
              <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=admin-facility-delete')) ?>"
                    data-confirm="Delete <?= e($facility->getName()) ?> and its links to its specialties?">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$facility->getId() ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($facilities === []): ?>
          <tr><td colspan="9" class="text-center text-muted py-4">No facility found for this search.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div></div>
</div></section>
