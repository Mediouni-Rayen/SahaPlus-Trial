<?php
declare(strict_types=1);
/**
 * @var Recording $recording
 * @var array<int, string> $therapists
 * @var list<ReflectionPrompt> $prompts
 * @var list<SessionFollowUp> $followups
 * @var list<SessionCheckin> $checkins
 * @var array<string, mixed> $insight
 * @var array<string, mixed> $trend
 * @var ?SessionFollowUp $editFollowUp
 * @var ?SessionCheckin $editCheckin
 * @var string $csrf
 */
$meId = (int)(saha_current_user()['id'] ?? 0);
?>
<header class="sp-page-header mb-4" data-sp-reveal>
  <div class="sp-page-header__copy">
    <p class="sp-eyebrow"><a href="<?= e(base_url('index.php?page=my-recordings')) ?>">← My sessions</a></p>
    <h1>Session of <?= e(format_date($recording->getCreatedAt())) ?></h1>
    <p>Sent to <?= e($recording->getTherapistName() ?? 'the first available therapist') ?> ·
      <span class="ss-status ss-status--<?= e($recording->getStatus()) ?>"><?= e($recording->getStatusLabel()) ?></span>
      <?php if ($recording->getPromptTitle() !== null): ?>
        · <span class="ss-tag-pill"><?= e($recording->getPromptTitle()) ?></span>
      <?php endif; ?>
    </p>
  </div>
  <a class="sp-button sp-button--soft" target="_blank" rel="noopener"
     href="<?= e(base_url('index.php?page=my-recording-report&id=' . $recording->getId())) ?>">🖨️ Printable report</a>
</header>

<div class="row g-4">
  <div class="col-lg-7">
    <section class="sp-card mb-4" data-sp-reveal><div class="sp-card__body">
      <?php require __DIR__ . '/../../partials/summary.php'; ?>
    </div></section>

    <!-- Follow-up Action Plan CRUD (Joined with recording) -->
    <section class="sp-card mb-4" id="followups" data-sp-reveal><div class="sp-card__body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h2 class="h4 mb-0">Follow-up care plan</h2>
          <small class="text-muted">Actions linked to this session (<?= (int)$recording->getFollowupDoneCount() ?>/<?= (int)$recording->getFollowupCount() ?> completed)</small>
        </div>
        <?php if ($recording->getFollowupCount() > 0): ?>
          <span class="ss-tag-pill"><?= (int)$recording->getFollowupProgress() ?>% complete</span>
        <?php endif; ?>
      </div>

      <?php if ($followups === []): ?>
        <p class="text-muted small mb-3">No follow-up action yet. Add a personal coping step below, or wait for your therapist's recommendations.</p>
      <?php else: ?>
        <div class="ss-stack mb-4">
          <?php foreach ($followups as $fu): ?>
            <?php $isOwn = $fu->getAuthorId() === null || $fu->getAuthorId() === $meId; ?>
            <div class="ss-subcard<?= $fu->isOverdue() ? ' is-overdue' : '' ?>">
              <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                  <strong><?= e($fu->getTitle()) ?></strong>
                  <div class="small text-muted">
                    <?= e($fu->getCategoryLabel()) ?> · Priority: <b><?= e($fu->getPriorityLabel()) ?></b> · Due <?= e(format_date($fu->getDueDate(), false)) ?>
                    <?php if ($fu->isOverdue()): ?><span class="sp-badge sp-badge--danger ms-1">Overdue</span><?php endif; ?>
                    <?php if ($fu->getAuthorName() !== null): ?> · By <?= e($fu->getAuthorName()) ?><?php endif; ?>
                  </div>
                </div>
                <span class="ss-status ss-status--<?= e($fu->getStatus()) ?>"><?= e($fu->getStatusLabel()) ?></span>
              </div>
              <?php if ($fu->getInstructions() !== null): ?>
                <p class="small mt-2 mb-1"><?= nl2br(e($fu->getInstructions())) ?></p>
              <?php endif; ?>
              <?php if ($fu->getPatientNote() !== null): ?>
                <p class="small text-success mb-1">My reflection: <?= e($fu->getPatientNote()) ?></p>
              <?php endif; ?>
              <div class="d-flex flex-wrap gap-2 mt-2">
                <a class="sp-button sp-button--soft sp-button--sm"
                   href="<?= e(base_url('index.php?page=my-recording&id=' . $recording->getId() . '&edit_followup=' . $fu->getId() . '#followupForm')) ?>">
                  <?= $isOwn ? 'Edit / Update' : 'Update progress' ?>
                </a>
                <?php if ($isOwn): ?>
                  <form method="post" action="<?= e(base_url('index.php?page=my-followup-delete')) ?>" data-confirm="Delete this follow-up action?">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="id" value="<?= (int)$fu->getId() ?>">
                    <input type="hidden" name="return_to" value="session">
                    <button class="sp-button ss-danger sp-button--sm" type="submit">Delete</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form id="followupForm" method="post" action="<?= e(base_url('index.php?page=my-followup-save')) ?>" class="ss-inline-form" novalidate data-validate-followup>
        <h3 class="h6 mb-2"><?= $editFollowUp !== null ? 'Update follow-up action' : 'Add a personal follow-up action' ?></h3>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="recording_id" value="<?= (int)$recording->getId() ?>">
        <input type="hidden" name="id" value="<?= $editFollowUp !== null ? (int)$editFollowUp->getId() : 0 ?>">
        <input type="hidden" name="return_to" value="session">
        <div class="row g-2">
          <div class="col-md-6">
            <label class="form-label small" for="fu_title">Action title *</label>
            <input class="sp-input" id="fu_title" name="title" required minlength="3" maxlength="100"
                   value="<?= e($editFollowUp !== null ? $editFollowUp->getTitle() : '') ?>" placeholder="e.g. 5-min box breathing before sleep">
            <span class="field-error" data-error-for="title"></span>
          </div>
          <div class="col-md-3">
            <label class="form-label small" for="fu_category">Category</label>
            <select class="sp-input" id="fu_category" name="category">
              <?php foreach (SessionFollowUp::CATEGORIES as $k => $v): ?>
                <option value="<?= e($k) ?>" <?= ($editFollowUp?->getCategory() ?? 'breathing') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small" for="fu_priority">Priority</label>
            <select class="sp-input" id="fu_priority" name="priority">
              <?php foreach (SessionFollowUp::PRIORITIES as $k => $v): ?>
                <option value="<?= e($k) ?>" <?= ($editFollowUp?->getPriority() ?? ($recording->needsAttention() ? 'high' : 'medium')) === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small" for="fu_due">Due date *</label>
            <input class="sp-input" type="date" id="fu_due" name="due_date" required
                   value="<?= e($editFollowUp !== null ? $editFollowUp->getDueDate() : date('Y-m-d', strtotime('+3 days'))) ?>">
            <span class="field-error" data-error-for="due_date"></span>
          </div>
          <div class="col-md-4">
            <label class="form-label small" for="fu_status">Status</label>
            <select class="sp-input" id="fu_status" name="status">
              <?php foreach (SessionFollowUp::STATUSES as $k => $v): ?>
                <option value="<?= e($k) ?>" <?= ($editFollowUp?->getStatus() ?? 'pending') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-12">
            <label class="form-label small" for="fu_instructions">Instructions / details</label>
            <textarea class="sp-input" id="fu_instructions" name="instructions" rows="2" maxlength="1000"
                      placeholder="Optional steps or reminders"><?= e($editFollowUp?->getInstructions() ?? '') ?></textarea>
          </div>
          <div class="col-md-12">
            <label class="form-label small" for="fu_note">My reflection note (required when marking Completed)</label>
            <input class="sp-input" id="fu_note" name="patient_note" maxlength="500"
                   value="<?= e($editFollowUp?->getPatientNote() ?? '') ?>" placeholder="How did this step go?">
            <span class="field-error" data-error-for="patient_note"></span>
          </div>
        </div>
        <div class="d-flex gap-2 mt-3">
          <button class="sp-button sp-button--primary" type="submit"><?= $editFollowUp !== null ? 'Save follow-up' : 'Add follow-up' ?></button>
          <?php if ($editFollowUp !== null): ?>
            <a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=my-recording&id=' . $recording->getId() . '#followups')) ?>">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div></section>
  </div>

  <div class="col-lg-5">
    <section class="ss-ai-box mb-4<?= !empty($insight['show_emergency']) ? ' is-alert' : '' ?>" data-sp-reveal>
      <div class="ss-ai-box__head">
        <span>✨ SafeSpace AI Co-Pilot</span>
        <div>
          <?php if (($insight['wellbeing_score'] ?? null) !== null): ?>
            <span class="ss-tag-pill">Score: <?= (int)$insight['wellbeing_score'] ?>/100</span>
          <?php endif; ?>
          <span class="ss-tag-pill"><?= e((string)($insight['risk_label'] ?? 'Steady')) ?></span>
        </div>
      </div>
      <h2 class="h6 mb-1"><?= e((string)$insight['copilot_headline']) ?></h2>
      <p class="small mb-2"><?= e((string)$insight['copilot_message']) ?></p>
      <p class="small mb-2"><strong>Suggested step:</strong> <?= e((string)$insight['copilot_exercise']) ?></p>
      <div class="small text-muted">
        Emotional rhythm: <strong><?= e((string)$insight['stability_label']) ?></strong>
        <?php if (!empty($insight['reasons'])): ?>
          · Signals: <?= e(implode(', ', $insight['reasons'])) ?>
        <?php endif; ?>
      </div>
      <?php if (!empty($insight['show_emergency'])): ?>
        <p class="small text-danger fw-semibold mt-2 mb-0">If you feel in immediate distress, call <strong>190 (SAMU)</strong> in Tunisia or reach someone nearby right now.</p>
      <?php endif; ?>
    </section>

    <section class="sp-card mb-4" data-sp-reveal><div class="sp-card__body">
      <h2 class="h4">Therapist's reply</h2>
      <?php if ($recording->isReviewed()): ?>
        <p class="small text-muted"><?= e($recording->getTherapistName() ?? 'Your therapist') ?> · <?= e(format_date($recording->getReviewedAt())) ?></p>
        <div class="ss-note"><?= nl2br(e($recording->getTherapistNote())) ?></div>
      <?php else: ?>
        <p class="text-muted mb-0">Your session has not been reviewed yet. The reply will appear here.</p>
      <?php endif; ?>
    </div></section>

    <!-- Front Office Edit Session (locked after therapist review) -->
    <section class="sp-card mb-4" data-sp-reveal><div class="sp-card__body">
      <h2 class="h5">Edit session details</h2>
      <?php if ($recording->isReviewed()): ?>
        <p class="small text-muted mb-0">🔒 Locked after therapist review so your clinical context remains intact.</p>
      <?php else: ?>
        <form method="post" action="<?= e(base_url('index.php?page=my-recording-update')) ?>" novalidate>
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="id" value="<?= (int)$recording->getId() ?>">
          <div class="mb-2">
            <label class="form-label small" for="edit_prompt_id">Guided topic</label>
            <select class="sp-input" id="edit_prompt_id" name="prompt_id">
              <option value="">Custom / none</option>
              <?php foreach ($prompts as $p): ?>
                <option value="<?= (int)$p->getId() ?>" <?= $recording->getPromptId() === $p->getId() ? 'selected' : '' ?>><?= e($p->getTitle()) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small" for="edit_prompt">Reflection note / prompt</label>
            <input class="sp-input" id="edit_prompt" name="prompt" maxlength="200" value="<?= e($recording->getPrompt() ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label small" for="edit_therapist">Target therapist</label>
            <select class="sp-input" id="edit_therapist" name="therapist_id">
              <option value="any" <?= $recording->getTherapistId() === null ? 'selected' : '' ?>>The first available therapist</option>
              <?php foreach ($therapists as $tid => $tname): ?>
                <option value="<?= (int)$tid ?>" <?= $recording->getTherapistId() === $tid ? 'selected' : '' ?>><?= e($tname) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button class="sp-button sp-button--soft" type="submit">Update session</button>
        </form>
      <?php endif; ?>
    </div></section>

    <!-- Post-Session Mood Check-in CRUD -->
    <section class="sp-card mb-4" id="checkins" data-sp-reveal><div class="sp-card__body">
      <h2 class="h5">Post-session mood check-ins</h2>
      <?php if ($checkins === []): ?>
        <p class="small text-muted">How are you feeling after recording? Log a quick check-in below.</p>
      <?php else: ?>
        <div class="ss-stack mb-3">
          <?php foreach ($checkins as $ci): ?>
            <div class="ss-subcard">
              <div class="d-flex justify-content-between align-items-center">
                <strong><?= e($ci->getMoodEmoji() . ' ' . $ci->getMoodLabel()) ?> (<?= (int)$ci->getMoodScore() ?>/5)</strong>
                <small class="text-muted">Energy <?= (int)$ci->getEnergyLevel() ?>/5 · <?= e(format_date($ci->getCreatedAt())) ?></small>
              </div>
              <?php if ($ci->getTriggers() !== null): ?>
                <div class="small text-muted">Triggers: <?= e($ci->getTriggers()) ?></div>
              <?php endif; ?>
              <p class="small mt-1 mb-2"><?= e($ci->getNote()) ?></p>
              <div class="d-flex gap-2">
                <a class="sp-button sp-button--soft sp-button--sm"
                   href="<?= e(base_url('index.php?page=my-recording&id=' . $recording->getId() . '&edit_checkin=' . $ci->getId() . '#checkinForm')) ?>">Edit</a>
                <form method="post" action="<?= e(base_url('index.php?page=my-checkin-delete')) ?>" data-confirm="Delete this check-in?">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int)$ci->getId() ?>">
                  <input type="hidden" name="return_to" value="session">
                  <button class="sp-button ss-danger sp-button--sm" type="submit">Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form id="checkinForm" method="post" action="<?= e(base_url('index.php?page=my-checkin-save')) ?>" class="ss-inline-form" novalidate data-validate-checkin>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="recording_id" value="<?= (int)$recording->getId() ?>">
        <input type="hidden" name="id" value="<?= $editCheckin !== null ? (int)$editCheckin->getId() : 0 ?>">
        <input type="hidden" name="return_to" value="session">
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label small" for="ci_mood">Mood (1–5) *</label>
            <select class="sp-input" id="ci_mood" name="mood_score">
              <?php foreach (SessionCheckin::MOOD_LABELS as $score => $label): ?>
                <option value="<?= (int)$score ?>" <?= ($editCheckin?->getMoodScore() ?? 3) === $score ? 'selected' : '' ?>>
                  <?= e(SessionCheckin::MOOD_EMOJIS[$score] . ' ' . $score . ' – ' . $label) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label small" for="ci_energy">Energy (1–5) *</label>
            <select class="sp-input" id="ci_energy" name="energy_level">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <option value="<?= $i ?>" <?= ($editCheckin?->getEnergyLevel() ?? 3) === $i ? 'selected' : '' ?>><?= $i ?> / 5</option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label small" for="ci_triggers">Triggers (optional)</label>
            <input class="sp-input" id="ci_triggers" name="triggers" maxlength="150"
                   value="<?= e($editCheckin?->getTriggers() ?? '') ?>" placeholder="e.g. exams, poor sleep">
          </div>
          <div class="col-12">
            <label class="form-label small" for="ci_note">Check-in note *</label>
            <textarea class="sp-input" id="ci_note" name="note" rows="2" required minlength="5" maxlength="500"
                      placeholder="How do you feel right now?"><?= e($editCheckin?->getNote() ?? '') ?></textarea>
            <span class="field-error" data-error-for="note"></span>
          </div>
        </div>
        <div class="d-flex gap-2 mt-2">
          <button class="sp-button sp-button--primary" type="submit"><?= $editCheckin !== null ? 'Save check-in' : 'Log check-in' ?></button>
          <?php if ($editCheckin !== null): ?>
            <a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=my-recording&id=' . $recording->getId() . '#checkins')) ?>">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div></section>

    <section class="sp-card danger-zone" data-sp-reveal><div class="sp-card__body">
      <h2 class="h5">Delete this session</h2>
      <p class="small text-muted">The recording, follow-ups, and check-ins are deleted permanently.</p>
      <form method="post" action="<?= e(base_url('index.php?page=my-recording-delete')) ?>" data-confirm="Delete this session permanently?">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="id" value="<?= (int)$recording->getId() ?>">
        <button class="sp-button ss-danger" type="submit">Delete</button>
      </form>
    </div></section>
  </div>
</div>
