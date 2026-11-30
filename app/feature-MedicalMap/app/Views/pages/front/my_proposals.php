<?php
/** @var list<Facility> $facilities   facilities proposed by the logged-in user */
/** @var list<Doctor> $doctors         doctors proposed by the logged-in user (with their facility, JOIN) */
/** @var int $pendingCount  @var int $maxPending */
/** @var string $csrf */
$limitReached = $pendingCount >= $maxPending;
?>
<div class="container-fluid px-3 px-lg-5 py-4 medmap">
  <header class="sp-page-header" data-sp-reveal>
    <div class="sp-page-header__copy">
      <p class="medmap-eyebrow">Contribute</p>
      <h1>My proposals</h1>
      <p>Propose a facility or a doctor that is missing. An administrator checks every proposal before it appears on the map.</p>
    </div>
  </header>

  <div class="sp-alert <?= $limitReached ? 'sp-alert--warn' : '' ?> mb-4" role="note">
    <span aria-hidden="true">●</span>
    <div>
      <strong><?= (int)$pendingCount ?> / <?= (int)$maxPending ?></strong> proposals waiting for review.
      <?= $limitReached ? 'You reached the limit: wait for the review before proposing more.' : 'You can still propose ' . ($maxPending - $pendingCount) . '.' ?>
      You can edit or delete a proposal until it is approved. A rejected proposal can be corrected and sent again.
    </div>
  </div>

  <div class="d-flex flex-wrap gap-2 mb-4">
    <a class="sp-button sp-button--primary<?= $limitReached ? ' disabled' : '' ?>" href="<?= e(base_url('index.php?page=propose-facility')) ?>" <?= $limitReached ? 'aria-disabled="true" tabindex="-1"' : '' ?>>+ Propose a facility</a>
    <a class="sp-button sp-button--outline<?= $limitReached ? ' disabled' : '' ?>" href="<?= e(base_url('index.php?page=propose-doctor')) ?>" <?= $limitReached ? 'aria-disabled="true" tabindex="-1"' : '' ?>>+ Propose a doctor</a>
  </div>

  <!-- Facilities -->
  <section class="sp-card mb-4" aria-labelledby="myFacilities">
    <header class="sp-card__header" id="myFacilities">My facilities (<?= count($facilities) ?>)</header>
    <div class="sp-card__body">
      <?php if ($facilities === []): ?>
        <p class="text-muted mb-0">You have not proposed any facility yet.</p>
      <?php else: ?>
        <div class="table-responsive"><table class="table medmap-proposals mb-0">
          <thead><tr><th>Name</th><th>Type</th><th>City</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
          <?php foreach ($facilities as $facility): ?>
            <tr>
              <td class="fw-semibold"><a href="<?= e(base_url('index.php?page=facility&id=' . $facility->getId())) ?>"><?= e($facility->getName()) ?></a></td>
              <td><?= e($facility->typeLabel()) ?></td>
              <td><?= e($facility->getCity()) ?>, <?= e($facility->getGovernorate()) ?></td>
              <td><?php $status = $facility->getStatus(); $reason = $facility->getRejectionReason(); require __DIR__ . '/../../partials/status_badge.php'; ?></td>
              <td class="text-end text-nowrap">
                <?php if ($facility->getStatus()->isEditableByAuthor()): ?>
                  <a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=propose-facility&id=' . $facility->getId())) ?>"><?= $facility->getStatus() === Status::Rejected ? 'Correct' : 'Edit' ?></a>
                  <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=propose-facility-delete')) ?>" data-confirm="Delete your proposal &quot;<?= e($facility->getName()) ?>&quot;?">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="id" value="<?= (int)$facility->getId() ?>">
                    <button class="sp-button sp-button--danger" type="submit">Delete</button>
                  </form>
                <?php else: ?>
                  <span class="small text-muted">Public – managed by the administrators</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Doctors -->
  <section class="sp-card" aria-labelledby="myDoctors">
    <header class="sp-card__header" id="myDoctors">My doctors (<?= count($doctors) ?>)</header>
    <div class="sp-card__body">
      <?php if ($doctors === []): ?>
        <p class="text-muted mb-0">You have not proposed any doctor yet.</p>
      <?php else: ?>
        <div class="table-responsive"><table class="table medmap-proposals mb-0">
          <thead><tr><th>Doctor</th><th>Specialty</th><th>Facility</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
          <?php foreach ($doctors as $doctor): ?>
            <tr>
              <td class="fw-semibold"><?= e($doctor->fullName()) ?></td>
              <td><?= e($doctor->getSpecialty()) ?></td>
              <td><?= e((string)$doctor->getFacilityName()) ?><small class="d-block text-muted"><?= e((string)$doctor->getFacilityCity()) ?></small></td>
              <td><?php $status = $doctor->getStatus(); $reason = $doctor->getRejectionReason(); require __DIR__ . '/../../partials/status_badge.php'; ?></td>
              <td class="text-end text-nowrap">
                <?php if ($doctor->getStatus()->isEditableByAuthor()): ?>
                  <a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=propose-doctor&id=' . $doctor->getId())) ?>"><?= $doctor->getStatus() === Status::Rejected ? 'Correct' : 'Edit' ?></a>
                  <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=propose-doctor-delete')) ?>" data-confirm="Delete your proposal <?= e($doctor->fullName()) ?>?">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="id" value="<?= (int)$doctor->getId() ?>">
                    <button class="sp-button sp-button--danger" type="submit">Delete</button>
                  </form>
                <?php else: ?>
                  <span class="small text-muted">Public – managed by the administrators</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
      <?php endif; ?>
    </div>
  </section>
</div>
