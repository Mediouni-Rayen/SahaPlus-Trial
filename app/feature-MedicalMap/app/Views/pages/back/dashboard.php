<?php
/** @var array{facilities: int, emergencies: int, doctors: int, pending: int} $totals */
/** @var list<Facility> $pendingFacilities */
/** @var list<Doctor> $pendingDoctors */
/** @var list<array{governorate: string, facilities: int, emergencies: int, doctors: int, specialties: list<string>, missing: list<string>, alerts: list<string>}> $coverage */
/** @var array<string, int> $doctorsBySpecialty */
/** @var int $minDoctors */
$underServed = array_filter($coverage, fn (array $line): bool => $line['alerts'] !== []);
$maxSpecialty = max(1, ...array_values($doctorsBySpecialty));
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="mb-4">
    <h1 id="page-title" class="h3">Medical Map dashboard</h1>
    <p class="text-muted mb-0">Public data (approved only), proposals waiting for review, and the coverage of the 24 governorates.</p>
  </div>

  <div class="row g-3 mb-4">
    <?php foreach ([
        ['Facilities on the map', $totals['facilities'], base_url('index.php?page=admin-facilities&status=approved')],
        ['Emergency services', $totals['emergencies'], base_url('index.php?page=admin-facilities&status=approved')],
        ['Doctors on the map', $totals['doctors'], base_url('index.php?page=admin-doctors&status=approved')],
        ['Waiting for review', $totals['pending'], '#pending'],
    ] as [$label, $number, $link]): ?>
      <div class="col-sm-6 col-xl-3">
        <a class="card h-100 text-decoration-none" href="<?= e($link) ?>"><div class="card-body">
          <p class="text-muted small mb-1"><?= e($label) ?></p>
          <p class="h2 mb-0"><?= (int)$number ?></p>
        </div></a>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="row g-4">
    <!-- Moderation queue -->
    <div class="col-xl-5" id="pending">
      <div class="card h-100"><div class="card-body">
        <h2 class="h5">Proposals waiting for review</h2>
        <p class="text-muted small">Sent by users from the Front Office. They stay hidden until you approve them.</p>
        <?php if ($pendingFacilities === [] && $pendingDoctors === []): ?>
          <p class="text-muted mb-0">Nothing to review.</p>
        <?php endif; ?>
        <ul class="list-unstyled mb-0">
          <?php foreach ($pendingFacilities as $facility): ?>
            <li class="d-flex justify-content-between gap-2 py-2 border-bottom">
              <span><span class="sp-pill"><?= e($facility->typeLabel()) ?></span> <?= e($facility->getName()) ?> <small class="text-muted">· <?= e($facility->getCity()) ?></small></span>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('index.php?page=admin-facilities&status=pending')) ?>">Review</a>
            </li>
          <?php endforeach; ?>
          <?php foreach ($pendingDoctors as $doctor): ?>
            <li class="d-flex justify-content-between gap-2 py-2 border-bottom">
              <span><span class="sp-pill">Doctor</span> <?= e($doctor->fullName()) ?> <small class="text-muted">· <?= e($doctor->getSpecialty()) ?>, <?= e((string)$doctor->getFacilityName()) ?></small></span>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('index.php?page=admin-doctors&status=pending')) ?>">Review</a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div></div>
    </div>

    <!-- Doctors per specialty -->
    <div class="col-xl-7">
      <div class="card h-100"><div class="card-body">
        <h2 class="h5">Doctors per specialty</h2>
        <p class="text-muted small">Approved doctors in approved facilities (doctor ⋈ facility, GROUP BY specialty).</p>
        <?php foreach ($doctorsBySpecialty as $specialty => $count): ?>
          <div class="medmap-bar">
            <span class="medmap-bar__label"><?= e($specialty) ?></span>
            <span class="medmap-bar__track"><span class="medmap-bar__fill" style="width: <?= round($count / $maxSpecialty * 100) ?>%"></span></span>
            <span class="medmap-bar__value"><?= (int)$count ?></span>
          </div>
        <?php endforeach; ?>
      </div></div>
    </div>

    <!-- Coverage analysis -->
    <div class="col-12">
      <div class="card"><div class="card-body">
        <h2 class="h5">Coverage of the 24 governorates</h2>
        <p class="text-muted small">
          <?= count($underServed) ?> governorate<?= count($underServed) === 1 ? ' is' : 's are' ?> under-served:
          no facility, no emergency service, or fewer than <?= (int)$minDoctors ?> doctors. Most urgent first.
        </p>
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead><tr><th>Governorate</th><th>Facilities</th><th>Emergency</th><th>Doctors</th><th>Missing specialties</th><th>Alerts</th></tr></thead>
            <tbody>
            <?php foreach ($coverage as $line): ?>
              <tr>
                <td class="fw-semibold"><?= e($line['governorate']) ?></td>
                <td><?= (int)$line['facilities'] ?></td>
                <td><?= (int)$line['emergencies'] ?></td>
                <td><?= (int)$line['doctors'] ?></td>
                <td class="small text-muted"><?= count($line['missing']) ?>/<?= count(Doctor::SPECIALTIES) ?><?= $line['missing'] !== [] && count($line['missing']) <= 4 ? ': ' . e(implode(', ', $line['missing'])) : '' ?></td>
                <td>
                  <?php foreach ($line['alerts'] as $alert): ?><span class="sp-badge sp-badge--danger me-1"><?= e($alert) ?></span><?php endforeach; ?>
                  <?php if ($line['alerts'] === []): ?><span class="sp-badge sp-badge--info">Covered</span><?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div></div>
    </div>
  </div>
</div></section>
