<?php
declare(strict_types=1);
/**
 * Back Office: Post-session Mood Check-ins (`session_checkin` JOIN `recording` + `user`).
 * @var list<SessionCheckin> $checkins
 * @var array{q: string, flag: string, mood_max: string, sort: string} $filters
 * @var bool $isAdmin @var string $csrf
 */
?>
<div class="mb-4">
  <h1 class="h3 mb-1">Post-session mood check-ins</h1>
  <p class="text-secondary mb-0">Monitor patient mood check-ins logged after SafeSpace sessions and set clinical flags.</p>
</div>

<form class="row g-2 align-items-end mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
  <input type="hidden" name="page" value="admin-checkins">
  <div class="col-md-4"><label class="form-label small" for="cq">Search</label>
    <input class="form-control" id="cq" name="q" maxlength="80" value="<?= e($filters['q']) ?>" placeholder="Patient, triggers, or note"></div>
  <div class="col-md-2"><label class="form-label small" for="cflag">Clinical flag</label>
    <select class="form-select" id="cflag" name="flag"><option value="">All</option>
      <?php foreach (SessionCheckin::FLAGS as $k => $v): ?><option value="<?= e($k) ?>" <?= $filters['flag'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-md-2"><label class="form-label small" for="cmax">Mood at most</label>
    <select class="form-select" id="cmax" name="mood_max"><option value="">Any score</option>
      <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>" <?= $filters['mood_max'] === (string)$i ? 'selected' : '' ?>>&le; <?= $i ?> / 5</option><?php endfor; ?>
    </select></div>
  <div class="col-md-2"><label class="form-label small" for="csort">Sort by</label>
    <select class="form-select" id="csort" name="sort">
      <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest first</option>
      <option value="flag" <?= $filters['sort'] === 'flag' ? 'selected' : '' ?>>Urgent flags first</option>
      <option value="mood_asc" <?= $filters['sort'] === 'mood_asc' ? 'selected' : '' ?>>Lowest mood first</option>
      <option value="mood_desc" <?= $filters['sort'] === 'mood_desc' ? 'selected' : '' ?>>Highest mood first</option>
    </select></div>
  <div class="col-md-2 d-flex gap-2">
    <button class="btn btn-primary" type="submit">Apply</button>
    <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-checkins')) ?>">Reset</a>
  </div>
</form>

<?php if ($checkins === []): ?>
  <p class="sp-empty">No mood check-ins found.</p>
<?php else: ?>
  <div class="sp-table-wrap"><table class="sp-table">
    <thead><tr><th>Date</th><th>Patient &amp; Session</th><th>Mood / Energy</th><th>Triggers &amp; Note</th><th>Clinical Flag</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($checkins as $ci): ?>
      <tr>
        <td><?= e(format_date($ci->getCreatedAt())) ?></td>
        <td><strong><?= e($ci->getPatientName()) ?></strong><br>
          <a class="small" href="<?= e(base_url('index.php?page=admin-recording&id=' . $ci->getRecordingId())) ?>">Session #<?= (int)$ci->getRecordingId() ?></a></td>
        <td><?= e($ci->getMoodEmoji() . ' ' . $ci->getMoodScore() . '/5 (' . $ci->getMoodLabel() . ')') ?><br>
          <small class="text-muted">Energy: <?= (int)$ci->getEnergyLevel() ?>/5</small></td>
        <td>
          <?php if ($ci->getTriggers() !== null): ?><span class="ss-tag-pill"><?= e($ci->getTriggers()) ?></span><br><?php endif; ?>
          <small><?= e($ci->getNote()) ?></small>
        </td>
        <td>
          <form class="d-flex gap-1" method="post" action="<?= e(base_url('index.php?page=admin-checkin-flag')) ?>">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$ci->getId() ?>">
            <select class="form-select form-select-sm" name="therapist_flag">
              <?php foreach (SessionCheckin::FLAGS as $k => $v): ?><option value="<?= e($k) ?>" <?= $ci->getTherapistFlag() === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
          </form>
        </td>
        <td class="text-end text-nowrap">
          <?php if ($isAdmin): ?>
            <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=admin-checkin-delete')) ?>" data-confirm="Delete this check-in?">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$ci->getId() ?>">
              <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
            </form>
          <?php else: ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-recording&id=' . $ci->getRecordingId())) ?>">Open session</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
