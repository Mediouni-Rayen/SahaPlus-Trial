<?php
declare(strict_types=1);
/**
 * @var list<Recording> $recordings
 * @var array{total: int, waiting: int, reviewed: int, attention: int} $stats
 * @var array{q: string, status: string, mood: string, attention: bool, sort: string} $filters
 * @var array<string, string> $sorts
 * @var bool $isAdmin @var string $csrf
 */
$exportQuery = http_build_query([
    'page' => 'admin-recordings-export',
    'q' => $filters['q'],
    'status' => $filters['status'],
    'mood' => $filters['mood'],
    'attention' => $filters['attention'] ? '1' : '',
    'sort' => $filters['sort'],
]);
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">SafeSpace sessions</h1>
    <p class="text-secondary mb-0"><?= $isAdmin ? 'Every session sent by the patients.' : 'Sessions sent to you, and those sent to the first available therapist.' ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('index.php?' . $exportQuery)) ?>">⬇ Export CSV</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach ([['Total', $stats['total'], 'sessions'], ['Awaiting review', $stats['waiting'], 'to answer'],
                  ['Reviewed', $stats['reviewed'], 'answered'], ['Need attention', $stats['attention'], 'waiting with elevated indicators']] as [$label, $value, $note]): ?>
    <div class="col-6 col-xl-3"><div class="sp-stat-card">
      <p class="sp-stat-card__label"><?= e($label) ?></p><p class="sp-stat-card__value"><?= (int)$value ?></p><p class="sp-stat-card__note"><?= e($note) ?></p>
    </div></div>
  <?php endforeach; ?>
</div>

<form class="row g-2 align-items-end mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
  <input type="hidden" name="page" value="admin-recordings">
  <div class="col-md-3"><label class="form-label small" for="q">Search</label>
    <input class="form-control" id="q" name="q" maxlength="80" value="<?= e($filters['q']) ?>" placeholder="Patient, e-mail, prompt or topic"></div>
  <div class="col-md-2"><label class="form-label small" for="status">Status</label>
    <select class="form-select" id="status" name="status"><option value="">All</option>
      <?php foreach (Recording::STATUSES as $value => $label): ?><option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-md-2"><label class="form-label small" for="mood">Dominant mood</label>
    <select class="form-select" id="mood" name="mood"><option value="">All</option>
      <?php foreach (Recording::MOODS as $value => $emoji): ?><option value="<?= e($value) ?>" <?= $filters['mood'] === $value ? 'selected' : '' ?>><?= e($emoji . ' ' . ucfirst($value)) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-md-2"><label class="form-label small" for="sort">Sort by</label>
    <select class="form-select" id="sort" name="sort">
      <?php foreach ($sorts as $value => $label): ?><option value="<?= e($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-md-1"><div class="form-check mb-2">
    <input class="form-check-input" type="checkbox" id="attention" name="attention" value="1" <?= $filters['attention'] ? 'checked' : '' ?>>
    <label class="form-check-label small" for="attention">Alert</label></div></div>
  <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary" type="submit">Apply</button>
    <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-recordings')) ?>">Reset</a></div>
</form>

<?php if ($recordings === []): ?>
  <p class="sp-empty">No session matches.</p>
<?php else: ?>
<div class="sp-table-wrap"><table class="sp-table">
  <thead><tr><th>Date</th><th>Patient</th><th>Mode &amp; Topic</th><th>Mood</th><th>Care Plan</th><th>Status</th><th>Therapist</th><th class="text-end">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($recordings as $recording): ?>
    <tr>
      <td><?= e(format_date($recording->getCreatedAt())) ?><br><small class="text-muted"><?= e($recording->getDurationLabel()) ?></small></td>
      <td class="fw-semibold"><?= e($recording->getPatientName()) ?><br><small class="text-muted fw-normal"><?= e($recording->getPatientEmail()) ?></small></td>
      <td>
        <?= e($recording->getModeLabel()) ?>
        <?php if ($recording->getPromptTitle() !== null): ?><br><span class="ss-tag-pill"><?= e($recording->getPromptTitle()) ?></span><?php endif; ?>
      </td>
      <td><?= e($recording->getMoodEmoji() . ' ' . $recording->getMoodLabel()) ?>
        <?php if ($recording->needsAttention()): ?><br><span class="sp-badge sp-badge--danger">Elevated indicators</span><?php endif; ?></td>
      <td>
        <small><?= (int)$recording->getFollowupDoneCount() ?>/<?= (int)$recording->getFollowupCount() ?> actions</small>
        <?php if ($recording->getCheckinCount() > 0): ?><br><small class="text-muted"><?= (int)$recording->getCheckinCount() ?> check-in(s)</small><?php endif; ?>
      </td>
      <td><span class="ss-status ss-status--<?= e($recording->getStatus()) ?>"><?= e($recording->getStatusLabel()) ?></span></td>
      <td><?= e($recording->getTherapistName() ?? 'First available') ?></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('index.php?page=admin-recording&id=' . $recording->getId())) ?>"><?= $recording->isReviewed() ? 'Open' : 'Review' ?></a>
        <?php if ($isAdmin): ?>
        <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=admin-recording-delete')) ?>" data-confirm="Delete the session of <?= e($recording->getPatientName()) ?> permanently?">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$recording->getId() ?>">
          <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
