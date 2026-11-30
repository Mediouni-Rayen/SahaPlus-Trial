<?php
/** @var list<Doctor> $doctors          each one read WITH its facility (JOIN) */
/** @var array{text: string, specialty: string, facilityId: int, governorate: string, status: string} $filters */
/** @var list<string> $specialties */
/** @var list<Facility> $facilities */
/** @var list<string> $governorates */
/** @var string $csrf */
$filtered = $filters['text'] !== '' || $filters['specialty'] !== '' || $filters['facilityId'] !== 0
    || $filters['governorate'] !== '' || $filters['status'] !== '';
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h1 id="page-title" class="h3">Doctors</h1><p class="text-muted mb-0">Each doctor works in exactly one facility (doctor ⋈ facility).</p></div>
    <a class="btn btn-primary" href="<?= e(base_url('index.php?page=admin-doctor-form' . ($filters['facilityId'] ? '&facility=' . $filters['facilityId'] : ''))) ?>">Add doctor</a>
  </div>
  <div class="card"><div class="card-body">
    <form class="d-flex flex-wrap gap-2 mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
      <input type="hidden" name="page" value="admin-doctors">
      <input class="form-control admin-search" type="search" name="q" maxlength="100" value="<?= e($filters['text']) ?>" placeholder="Name, e-mail or facility…" aria-label="Search doctors">
      <select class="form-select admin-filter" name="specialty" aria-label="Filter by specialty">
        <option value="">All specialties</option>
        <?php foreach ($specialties as $name): ?>
          <option value="<?= e($name) ?>" <?= $filters['specialty'] === $name ? 'selected' : '' ?>><?= e($name) ?></option>
        <?php endforeach; ?>
      </select>
      <select class="form-select admin-filter" name="facility" aria-label="Filter by facility">
        <option value="">All facilities</option>
        <?php foreach ($facilities as $facility): ?>
          <option value="<?= (int)$facility->getId() ?>" <?= $filters['facilityId'] === $facility->getId() ? 'selected' : '' ?>><?= e($facility->getName()) ?></option>
        <?php endforeach; ?>
      </select>
      <select class="form-select admin-filter" name="governorate" aria-label="Filter by governorate">
        <option value="">All governorates</option>
        <?php foreach ($governorates as $name): ?>
          <option value="<?= e($name) ?>" <?= $filters['governorate'] === $name ? 'selected' : '' ?>><?= e($name) ?></option>
        <?php endforeach; ?>
      </select>
      <select class="form-select admin-filter" name="status" aria-label="Filter by status">
        <option value="">All statuses</option>
        <?php foreach (Status::cases() as $case): ?>
          <option value="<?= e($case->value) ?>" <?= $filters['status'] === $case->value ? 'selected' : '' ?>><?= e($case->label()) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-primary" type="submit">Filter</button>
      <?php if ($filtered): ?>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-doctors')) ?>">Reset</a>
      <?php endif; ?>
    </form>
    <p class="text-muted small mb-2"><?= count($doctors) ?> doctor<?= count($doctors) === 1 ? '' : 's' ?></p>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>#</th><th>Doctor</th><th>Specialty</th><th>Facility</th><th>Governorate</th><th>Contact</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($doctors as $doctor): ?>
          <tr>
            <td><?= (int)$doctor->getId() ?></td>
            <td class="fw-semibold">
              <?= e($doctor->fullName()) ?>
              <?php if ($doctor->getSubmittedBy() !== null): ?><small class="d-block text-muted">Proposed by user #<?= (int)$doctor->getSubmittedBy() ?></small><?php endif; ?>
            </td>
            <td><span class="sp-pill"><?= e($doctor->getSpecialty()) ?></span></td>
            <td><?= e($doctor->getFacilityName() ?? '—') ?><small class="d-block text-muted"><?= e($doctor->getFacilityCity() ?? '') ?></small></td>
            <td><?= e($doctor->getFacilityGovernorate() ?? '—') ?></td>
            <td class="small"><?= e($doctor->getEmail() ?? '—') ?><?= $doctor->getPhone() !== null ? '<br>' . e($doctor->getPhone()) : '' ?></td>
            <td><?php $status = $doctor->getStatus(); $reason = $doctor->getRejectionReason(); require __DIR__ . '/../../partials/status_badge.php'; ?></td>
            <td class="text-end text-nowrap">
              <?php if ($doctor->getStatus() === Status::Pending): ?>
                <?php $entity = 'doctor'; $rowId = $doctor->getId(); $rowLabel = $doctor->fullName(); require __DIR__ . '/../../partials/moderation_actions.php'; ?>
              <?php endif; ?>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('index.php?page=admin-doctor-form&id=' . $doctor->getId())) ?>">Edit</a>
              <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=admin-doctor-delete')) ?>"
                    data-confirm="Delete <?= e($doctor->fullName()) ?>?">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$doctor->getId() ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($doctors === []): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No doctor found for this search.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div></div>
</div></section>
