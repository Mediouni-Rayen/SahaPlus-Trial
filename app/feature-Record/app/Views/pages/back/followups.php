<?php
declare(strict_types=1);
/**
 * Back Office CRUD: Follow-up Action Plans (`session_followup` JOIN `recording` + `user`).
 * @var list<SessionFollowUp> $followups
 * @var list<Recording> $recordings
 * @var ?SessionFollowUp $editFollowUp
 * @var array{q: string, status: string, priority: string, category: string, sort: string} $filters
 * @var array{total: int, open_count: int, done_count: int, overdue_count: int} $stats
 * @var string $csrf
 */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Follow-up care plans</h1>
    <p class="text-secondary mb-0">Assign, update, and track therapeutic follow-up actions linked to patient sessions.</p>
  </div>
  <?php if ($stats['overdue_count'] > 0): ?>
    <form method="post" action="<?= e(base_url('index.php?page=admin-send-overdue-sms')) ?>">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="return_to" value="followups">
      <button class="btn btn-outline-danger btn-sm" type="submit">📲 Send SMS reminders for <?= (int)$stats['overdue_count'] ?> overdue</button>
    </form>
  <?php endif; ?>
</div>

<div class="row g-3 mb-4">
  <?php foreach ([['Total actions', $stats['total'], 'assigned'], ['Open', $stats['open_count'], 'pending or in progress'],
                  ['Completed', $stats['done_count'], 'finished by patient'], ['Overdue', $stats['overdue_count'], 'past due date']] as [$label, $val, $note]): ?>
    <div class="col-6 col-xl-3"><div class="sp-stat-card">
      <p class="sp-stat-card__label"><?= e($label) ?></p><p class="sp-stat-card__value"><?= (int)$val ?></p><p class="sp-stat-card__note"><?= e($note) ?></p>
    </div></div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <div class="col-xl-8">
    <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
      <input type="hidden" name="page" value="admin-followups">
      <div class="col-md-3"><label class="form-label small" for="fq">Search</label>
        <input class="form-control" id="fq" name="q" maxlength="80" value="<?= e($filters['q']) ?>" placeholder="Action or patient name"></div>
      <div class="col-md-2"><label class="form-label small" for="fst">Status</label>
        <select class="form-select" id="fst" name="status"><option value="">All</option>
          <?php foreach (SessionFollowUp::STATUSES as $k => $v): ?><option value="<?= e($k) ?>" <?= $filters['status'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-md-2"><label class="form-label small" for="fpr">Priority</label>
        <select class="form-select" id="fpr" name="priority"><option value="">All</option>
          <?php foreach (SessionFollowUp::PRIORITIES as $k => $v): ?><option value="<?= e($k) ?>" <?= $filters['priority'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-md-2"><label class="form-label small" for="fcat">Category</label>
        <select class="form-select" id="fcat" name="category"><option value="">All</option>
          <?php foreach (SessionFollowUp::CATEGORIES as $k => $v): ?><option value="<?= e($k) ?>" <?= $filters['category'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-md-3"><label class="form-label small" for="fsort">Sort by</label>
        <select class="form-select" id="fsort" name="sort">
          <option value="due_asc" <?= $filters['sort'] === 'due_asc' ? 'selected' : '' ?>>Due soonest</option>
          <option value="due_desc" <?= $filters['sort'] === 'due_desc' ? 'selected' : '' ?>>Due latest</option>
          <option value="priority" <?= $filters['sort'] === 'priority' ? 'selected' : '' ?>>Priority (high first)</option>
          <option value="patient" <?= $filters['sort'] === 'patient' ? 'selected' : '' ?>>Patient (A–Z)</option>
          <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
        </select></div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary btn-sm" type="submit">Apply</button>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('index.php?page=admin-followups')) ?>">Reset</a>
      </div>
    </form>

    <?php if ($followups === []): ?>
      <p class="sp-empty">No follow-up actions match.</p>
    <?php else: ?>
      <div class="sp-table-wrap"><table class="sp-table">
        <thead><tr><th>Action</th><th>Patient &amp; Session</th><th>Priority</th><th>Due date</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($followups as $fu): ?>
          <tr>
            <td><strong><?= e($fu->getTitle()) ?></strong><br><small class="text-muted"><?= e($fu->getCategoryLabel()) ?></small></td>
            <td><?= e($fu->getPatientName()) ?><br>
              <a class="small" href="<?= e(base_url('index.php?page=admin-recording&id=' . $fu->getRecordingId())) ?>">Session #<?= (int)$fu->getRecordingId() ?></a></td>
            <td><span class="tag <?= $fu->getPriority() === 'high' ? 'high' : ($fu->getPriority() === 'medium' ? 'medium' : 'low') ?>"><?= e($fu->getPriorityLabel()) ?></span></td>
            <td><?= e(format_date($fu->getDueDate(), false)) ?><?php if ($fu->isOverdue()): ?><br><span class="sp-badge sp-badge--danger">Overdue</span><?php endif; ?></td>
            <td><span class="ss-status ss-status--<?= e($fu->getStatus()) ?>"><?= e($fu->getStatusLabel()) ?></span></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('index.php?page=admin-followups&edit=' . $fu->getId())) ?>">Edit</a>
              <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=admin-followup-delete')) ?>" data-confirm="Delete this follow-up action?">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$fu->getId() ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>

  <div class="col-xl-4">
    <section class="sp-card"><div class="sp-card__body">
      <h2 class="h5 mb-3"><?= $editFollowUp !== null ? 'Edit follow-up action' : 'Assign follow-up action' ?></h2>
      <?php if ($recordings === []): ?>
        <p class="small text-muted mb-0">No sessions available yet to attach a follow-up action.</p>
      <?php else: ?>
        <form method="post" action="<?= e(base_url('index.php?page=admin-followup-save')) ?>" novalidate data-validate-followup>
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="id" value="<?= $editFollowUp !== null ? (int)$editFollowUp->getId() : 0 ?>">
          <div class="mb-2">
            <label class="form-label small" for="bf_rec">Session *</label>
            <select class="form-select" id="bf_rec" name="recording_id" required>
              <?php foreach ($recordings as $r): ?>
                <option value="<?= (int)$r->getId() ?>" <?= ($editFollowUp?->getRecordingId() ?? 0) === $r->getId() ? 'selected' : '' ?>>
                  #<?= (int)$r->getId() ?> · <?= e($r->getPatientName()) ?> (<?= e(format_date($r->getCreatedAt(), false)) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small" for="bf_title">Title *</label>
            <input class="form-control" id="bf_title" name="title" required minlength="3" maxlength="100" value="<?= e($editFollowUp?->getTitle() ?? '') ?>">
            <span class="invalid-feedback d-block" data-error-for="title"></span>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small" for="bf_cat">Category</label>
              <select class="form-select" id="bf_cat" name="category">
                <?php foreach (SessionFollowUp::CATEGORIES as $k => $v): ?><option value="<?= e($k) ?>" <?= ($editFollowUp?->getCategory() ?? 'breathing') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
              </select></div>
            <div class="col-6"><label class="form-label small" for="bf_prio">Priority</label>
              <select class="form-select" id="bf_prio" name="priority">
                <?php foreach (SessionFollowUp::PRIORITIES as $k => $v): ?><option value="<?= e($k) ?>" <?= ($editFollowUp?->getPriority() ?? 'medium') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
              </select></div>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small" for="bf_due">Due date *</label>
              <input class="form-control" type="date" id="bf_due" name="due_date" required value="<?= e($editFollowUp?->getDueDate() ?? date('Y-m-d', strtotime('+5 days'))) ?>">
              <span class="invalid-feedback d-block" data-error-for="due_date"></span></div>
            <div class="col-6"><label class="form-label small" for="bf_stat">Status</label>
              <select class="form-select" id="bf_stat" name="status">
                <?php foreach (SessionFollowUp::STATUSES as $k => $v): ?><option value="<?= e($k) ?>" <?= ($editFollowUp?->getStatus() ?? 'pending') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
              </select></div>
          </div>
          <div class="mb-3">
            <label class="form-label small" for="bf_inst">Instructions</label>
            <textarea class="form-control" id="bf_inst" name="instructions" rows="3" maxlength="1000"><?= e($editFollowUp?->getInstructions() ?? '') ?></textarea>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit"><?= $editFollowUp !== null ? 'Update action' : 'Assign action' ?></button>
            <?php if ($editFollowUp !== null): ?><a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-followups')) ?>">Cancel</a><?php endif; ?>
          </div>
        </form>
      <?php endif; ?>
    </div></section>
  </div>
</div>
