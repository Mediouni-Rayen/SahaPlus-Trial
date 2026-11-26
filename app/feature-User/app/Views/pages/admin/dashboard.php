<?php /** @var array<string, int> $stats @var list<array<string, mixed>> $activity @var list<array{0: string, 1: bool}> $services */ ?>
<div class="admin-page-head"><div><h1 class="h3 mb-1">Dashboard</h1><p class="text-muted mb-0">Overview of the Saha+ accounts.</p></div>
  <a class="sp-button sp-button--primary" href="<?= e(url('admin-user-create')) ?>">+ Add a user</a></div>

<div class="stat-grid">
  <?php foreach ([
      ['Total users', $stats['total'], 'admin-users', []],
      ['Patients', $stats['patient'], 'admin-users', ['role' => 'patient']],
      ['Therapists', $stats['therapist'], 'admin-users', ['role' => 'therapist']],
      ['Administrators', $stats['admin'], 'admin-users', ['role' => 'admin']],
      ['Active', $stats['active'], 'admin-users', ['status' => 'active']],
      ['Pending confirmation', $stats['pending'], 'admin-users', ['status' => 'pending']],
      ['Blocked', $stats['blocked'], 'admin-users', ['status' => 'blocked']],
      ['New (7 days)', $stats['new7'], 'admin-users', ['sort' => 'created_at']],
  ] as [$label, $value, $page, $params]): ?>
    <a class="stat-card" href="<?= e(url($page, $params)) ?>"><span class="stat-card__value"><?= (int)$value ?></span><span class="stat-card__label"><?= e($label) ?></span></a>
  <?php endforeach; ?>
</div>

<div class="row g-4 mt-1">
  <div class="col-xl-8">
    <section class="admin-card"><h2 class="h5">Recent activity</h2>
      <?php if (!$activity): ?><p class="text-muted mb-0">No activity yet.</p><?php else: ?>
      <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Target / detail</th><th>IP</th></tr></thead><tbody>
        <?php foreach ($activity as $log): ?>
          <tr><td class="text-nowrap"><time datetime="<?= e($log->getCreatedAt()) ?>" title="<?= e(format_date($log->getCreatedAt(), true)) ?>"><?= e(time_ago($log->getCreatedAt())) ?></time></td>
            <td><?= e($log->getActor() ?: '—') ?></td>
            <td><span class="log-action log-action--<?= str_contains($log->getAction(), 'fail') || str_contains($log->getAction(), 'delet') || str_contains($log->getAction(), 'block') ? 'danger' : 'ok' ?>"><?= e($log->getLabel()) ?></span></td>
            <td><?= e(trim(($log->getTarget() ?? '') . ' ' . ($log->getDetails() ?? '')) ?: '—') ?></td>
            <td class="text-muted small"><?= e($log->getIpAddress()) ?></td></tr>
        <?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>
  </div>
  <div class="col-xl-4">
    <section class="admin-card mb-4"><h2 class="h5">Security features</h2>
      <ul class="security-list mb-0">
        <li class="is-ok">Passwords hashed (bcrypt)</li><li class="is-ok">CSRF protection on every form</li>
        <li class="is-ok">Lockout after <?= (int)$security['maxFailures'] ?> failed logins</li>
        <li class="is-ok">Session timeout: <?= (int)$security['idleMinutes'] ?> min</li>
        <?php foreach ($services as [$name, $ok]): ?><li class="<?= $ok ? 'is-ok' : 'is-todo' ?>"><?= e($name) ?>: <?= $ok ? 'configured' : 'not configured' ?></li><?php endforeach; ?>
      </ul></section>
    <section class="admin-card"><h2 class="h5">Face login</h2>
      <p class="mb-0"><strong><?= (int)$stats['face'] ?></strong> of <?= (int)$stats['total'] ?> users enabled face recognition.</p>
      <div class="progress mt-2" role="progressbar" aria-label="Face login adoption"><div class="progress-bar" style="width: <?= $stats['total'] ? round($stats['face'] * 100 / $stats['total']) : 0 ?>%"></div></div>
    </section>
  </div>
</div>
