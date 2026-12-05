<?php
declare(strict_types=1);
/**
 * Front Office: Care Plan (`session_followup`) & Mood Check-ins (`session_checkin`) Hub.
 * @var list<Recording> $recordings
 * @var list<SessionFollowUp> $followups
 * @var list<SessionCheckin> $checkins
 * @var array<string, mixed> $trend
 * @var array{q: string, status: string, priority: string, sort: string} $filters
 * @var string $csrf
 */
$meId = (int)(saha_current_user()['id'] ?? 0);
$openCount = count(array_filter($followups, static fn (SessionFollowUp $f): bool => !$f->isCompleted()));
$doneCount = count($followups) - $openCount;
$overdueCount = count(array_filter($followups, static fn (SessionFollowUp $f): bool => $f->isOverdue()));
?>
<header class="sp-page-header mb-4" data-sp-reveal>
  <div class="sp-page-header__copy">
    <p class="sp-eyebrow">Mental Health SafeSpace</p>
    <h1>Care plan &amp; Mood check-ins</h1>
    <p>Track your coping exercises and post-session mood check-ins across all your SafeSpace sessions.</p>
  </div>
  <a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=my-recordings')) ?>">← Back to my sessions</a>
</header>

<?php if ($recordings === []): ?>
  <section class="sp-empty" data-sp-reveal>
    <h2 class="h4">Record a session first</h2>
    <p>Follow-up plans and mood check-ins attach directly to your recorded sessions.</p>
    <a class="sp-button sp-button--primary" href="<?= e(base_url('index.php?page=record')) ?>">● Record a session</a>
  </section>
<?php else: ?>
  <div class="ss-summary-strip" data-sp-reveal>
    <div class="ss-mini-stat"><span>Active follow-ups</span><strong><?= (int)$openCount ?></strong></div>
    <div class="ss-mini-stat"><span>Completed</span><strong><?= (int)$doneCount ?></strong></div>
    <div class="ss-mini-stat"><span>Overdue</span><strong><?= (int)$overdueCount ?></strong></div>
    <div class="ss-mini-stat"><span>Mood check-ins</span><strong><?= count($checkins) ?></strong></div>
  </div>

  <?php if (!empty($trend)): ?>
    <section class="ss-ai-box mb-4<?= ($trend['direction'] ?? '') === 'alert' ? ' is-alert' : '' ?>" data-sp-reveal>
      <div class="ss-ai-box__head">
        <span>✨ Care Plan &amp; Check-in Intelligence</span>
        <span class="ss-tag-pill"><?= e((string)$trend['label']) ?></span>
      </div>
      <h2 class="h6 mb-1"><?= e((string)$trend['headline']) ?></h2>
      <p class="small mb-0"><?= e((string)$trend['details']) ?>
        <?php if (!empty($trend['top_triggers'])): ?>
          · Most frequent triggers: <strong><?= e(implode(', ', $trend['top_triggers'])) ?></strong>
        <?php endif; ?>
      </p>
    </section>
  <?php endif; ?>

  <!-- Search & sort follow-ups -->
  <form class="sp-card mb-4" method="get" action="<?= e(base_url('index.php')) ?>" data-sp-reveal>
    <div class="sp-card__body">
      <input type="hidden" name="page" value="my-care">
      <div class="row g-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label small fw-semibold" for="cq">Search follow-ups</label>
          <input class="sp-input" id="cq" name="q" maxlength="80" value="<?= e($filters['q']) ?>" placeholder="Title, instructions, or session prompt">
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold" for="cst">Status</label>
          <select class="sp-input" id="cst" name="status">
            <option value="">All</option>
            <?php foreach (SessionFollowUp::STATUSES as $k => $v): ?>
              <option value="<?= e($k) ?>" <?= $filters['status'] === $k ? 'selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold" for="cpr">Priority</label>
          <select class="sp-input" id="cpr" name="priority">
            <option value="">All</option>
            <?php foreach (SessionFollowUp::PRIORITIES as $k => $v): ?>
              <option value="<?= e($k) ?>" <?= $filters['priority'] === $k ? 'selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold" for="csort">Sort by</label>
          <select class="sp-input" id="csort" name="sort">
            <option value="due_asc" <?= $filters['sort'] === 'due_asc' ? 'selected' : '' ?>>Due soonest</option>
            <option value="due_desc" <?= $filters['sort'] === 'due_desc' ? 'selected' : '' ?>>Due latest</option>
            <option value="priority" <?= $filters['sort'] === 'priority' ? 'selected' : '' ?>>Priority (high first)</option>
            <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest created</option>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button class="sp-button sp-button--primary" type="submit">Apply</button>
          <a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=my-care')) ?>">Reset</a>
        </div>
      </div>
    </div>
  </form>

  <div class="row g-4">
    <div class="col-lg-7">
      <section class="sp-card mb-4" data-sp-reveal><div class="sp-card__body">
        <h2 class="h4 mb-3">My follow-up actions</h2>
        <?php if ($followups === []): ?>
          <p class="text-muted small mb-0">No follow-up actions match your filters.</p>
        <?php else: ?>
          <div class="ss-stack">
            <?php foreach ($followups as $fu): ?>
              <?php $isOwn = $fu->getAuthorId() === null || $fu->getAuthorId() === $meId; ?>
              <div class="ss-subcard<?= $fu->isOverdue() ? ' is-overdue' : '' ?>">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <strong><?= e($fu->getTitle()) ?></strong>
                    <div class="small text-muted">
                      Session #<?= (int)$fu->getRecordingId() ?> · <?= e($fu->getCategoryLabel()) ?> · Priority: <b><?= e($fu->getPriorityLabel()) ?></b> · Due <?= e(format_date($fu->getDueDate(), false)) ?>
                      <?php if ($fu->isOverdue()): ?><span class="sp-badge sp-badge--danger ms-1">Overdue</span><?php endif; ?>
                    </div>
                  </div>
                  <span class="ss-status ss-status--<?= e($fu->getStatus()) ?>"><?= e($fu->getStatusLabel()) ?></span>
                </div>
                <?php if ($fu->getInstructions() !== null): ?><p class="small mt-2 mb-1"><?= nl2br(e($fu->getInstructions())) ?></p><?php endif; ?>
                <?php if ($fu->getPatientNote() !== null): ?><p class="small text-success mb-1">Reflection: <?= e($fu->getPatientNote()) ?></p><?php endif; ?>
                <div class="d-flex flex-wrap gap-2 mt-2">
                  <a class="sp-button sp-button--soft sp-button--sm"
                     href="<?= e(base_url('index.php?page=my-recording&id=' . $fu->getRecordingId() . '&edit_followup=' . $fu->getId() . '#followupForm')) ?>">
                    Update in session →
                  </a>
                  <?php if ($isOwn): ?>
                    <form method="post" action="<?= e(base_url('index.php?page=my-followup-delete')) ?>" data-confirm="Delete this follow-up action?">
                      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                      <input type="hidden" name="id" value="<?= (int)$fu->getId() ?>">
                      <input type="hidden" name="return_to" value="care">
                      <button class="sp-button ss-danger sp-button--sm" type="submit">Delete</button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div></section>

      <section class="sp-card" data-sp-reveal><div class="sp-card__body">
        <h2 class="h4 mb-3">Recent mood check-ins</h2>
        <?php if ($checkins === []): ?>
          <p class="text-muted small mb-0">No mood check-ins logged yet.</p>
        <?php else: ?>
          <div class="ss-stack">
            <?php foreach ($checkins as $ci): ?>
              <div class="ss-subcard">
                <div class="d-flex justify-content-between align-items-center">
                  <strong><?= e($ci->getMoodEmoji() . ' ' . $ci->getMoodLabel()) ?> (<?= (int)$ci->getMoodScore() ?>/5)</strong>
                  <small class="text-muted">Session #<?= (int)$ci->getRecordingId() ?> · Energy <?= (int)$ci->getEnergyLevel() ?>/5 · <?= e(format_date($ci->getCreatedAt())) ?></small>
                </div>
                <?php if ($ci->getTriggers() !== null): ?><div class="small text-muted">Triggers: <?= e($ci->getTriggers()) ?></div><?php endif; ?>
                <p class="small mt-1 mb-2"><?= e($ci->getNote()) ?></p>
                <div class="d-flex gap-2">
                  <a class="sp-button sp-button--soft sp-button--sm"
                     href="<?= e(base_url('index.php?page=my-recording&id=' . $ci->getRecordingId() . '&edit_checkin=' . $ci->getId() . '#checkinForm')) ?>">Edit</a>
                  <form method="post" action="<?= e(base_url('index.php?page=my-checkin-delete')) ?>" data-confirm="Delete this check-in?">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="id" value="<?= (int)$ci->getId() ?>">
                    <input type="hidden" name="return_to" value="care">
                    <button class="sp-button ss-danger sp-button--sm" type="submit">Delete</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div></section>
    </div>

    <div class="col-lg-5">
      <section class="sp-card mb-4" data-sp-reveal><div class="sp-card__body">
        <h2 class="h5 mb-2">New follow-up action</h2>
        <form method="post" action="<?= e(base_url('index.php?page=my-followup-save')) ?>" novalidate data-validate-followup>
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="return_to" value="care">
          <div class="mb-2">
            <label class="form-label small" for="cf_rec">Linked session *</label>
            <select class="sp-input" id="cf_rec" name="recording_id" required>
              <?php foreach ($recordings as $r): ?>
                <option value="<?= (int)$r->getId() ?>">#<?= (int)$r->getId() ?> · <?= e(format_date($r->getCreatedAt())) ?> (<?= e($r->getMoodLabel()) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small" for="cf_title">Action title *</label>
            <input class="sp-input" id="cf_title" name="title" required minlength="3" maxlength="100" placeholder="e.g. Evening gratitude journal">
            <span class="field-error" data-error-for="title"></span>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label small" for="cf_cat">Category</label>
              <select class="sp-input" id="cf_cat" name="category">
                <?php foreach (SessionFollowUp::CATEGORIES as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small" for="cf_due">Due date *</label>
              <input class="sp-input" type="date" id="cf_due" name="due_date" required value="<?= e(date('Y-m-d', strtotime('+3 days'))) ?>">
              <span class="field-error" data-error-for="due_date"></span>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small" for="cf_inst">Instructions</label>
            <textarea class="sp-input" id="cf_inst" name="instructions" rows="2" maxlength="1000"></textarea>
          </div>
          <button class="sp-button sp-button--primary" type="submit">Add follow-up</button>
        </form>
      </div></section>

      <section class="sp-card" data-sp-reveal><div class="sp-card__body">
        <h2 class="h5 mb-2">Quick mood check-in</h2>
        <form method="post" action="<?= e(base_url('index.php?page=my-checkin-save')) ?>" novalidate data-validate-checkin>
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="return_to" value="care">
          <div class="mb-2">
            <label class="form-label small" for="cc_rec">Linked session *</label>
            <select class="sp-input" id="cc_rec" name="recording_id" required>
              <?php foreach ($recordings as $r): ?>
                <option value="<?= (int)$r->getId() ?>">#<?= (int)$r->getId() ?> · <?= e(format_date($r->getCreatedAt())) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label small" for="cc_mood">Mood (1–5) *</label>
              <select class="sp-input" id="cc_mood" name="mood_score">
                <?php foreach (SessionCheckin::MOOD_LABELS as $score => $label): ?>
                  <option value="<?= (int)$score ?>" <?= $score === 3 ? 'selected' : '' ?>><?= e(SessionCheckin::MOOD_EMOJIS[$score] . ' ' . $score . ' – ' . $label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small" for="cc_energy">Energy (1–5) *</label>
              <select class="sp-input" id="cc_energy" name="energy_level">
                <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>" <?= $i === 3 ? 'selected' : '' ?>><?= $i ?> / 5</option><?php endfor; ?>
              </select>
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label small" for="cc_trig">Triggers (optional)</label>
            <input class="sp-input" id="cc_trig" name="triggers" maxlength="150" placeholder="e.g. workload, sleep">
          </div>
          <div class="mb-3">
            <label class="form-label small" for="cc_note">How do you feel? *</label>
            <textarea class="sp-input" id="cc_note" name="note" rows="2" required minlength="5" maxlength="500"></textarea>
            <span class="field-error" data-error-for="note"></span>
          </div>
          <button class="sp-button sp-button--primary" type="submit">Log check-in</button>
        </form>
      </div></section>
    </div>
  </div>
<?php endif; ?>
