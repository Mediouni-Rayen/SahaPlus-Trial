<?php
declare(strict_types=1);
/**
 * @var Recording $recording
 * @var list<SessionFollowUp> $followups
 * @var list<SessionCheckin> $checkins
 * @var list<SmsNotification> $smsLogs
 * @var array<string, mixed> $insight
 * @var array<string, mixed> $trend
 * @var array<string, string> $aiDraft
 * @var ?SessionFollowUp $editFollowUp
 * @var array{note: string} $values @var array<string, string> $errors
 * @var int $noteMin @var int $noteMax @var bool $isAdmin @var string $csrf
 */
?>
<p class="mb-2"><a href="<?= e(base_url('index.php?page=admin-recordings')) ?>">← All sessions</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Session of <?= e($recording->getPatientName()) ?></h1>
    <p class="text-secondary mb-0"><?= e($recording->getPatientEmail()) ?> · sent to <?= e($recording->getTherapistName() ?? 'the first available therapist') ?> ·
      <span class="ss-status ss-status--<?= e($recording->getStatus()) ?>"><?= e($recording->getStatusLabel()) ?></span>
      <?php if ($recording->needsAttention()): ?><span class="sp-badge sp-badge--danger">Elevated indicators</span><?php endif; ?>
      <?php if ($recording->getPromptTitle() !== null): ?><span class="ss-tag-pill"><?= e($recording->getPromptTitle()) ?></span><?php endif; ?>
    </p>
  </div>
  <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener"
     href="<?= e(base_url('index.php?page=my-recording-report&id=' . $recording->getId())) ?>">🖨️ Printable report</a>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <section class="sp-card mb-4"><div class="sp-card__body">
      <?php require __DIR__ . '/../../partials/summary.php'; ?>
    </div></section>

    <!-- Back Office CRUD for Follow-up Actions linked to this Recording -->
    <section class="sp-card mb-4" id="adminFollowups"><div class="sp-card__body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0">Follow-up care plan (<?= (int)$recording->getFollowupDoneCount() ?>/<?= (int)$recording->getFollowupCount() ?>)</h2>
        <?php if ($recording->needsAttention()): ?>
          <span class="sp-badge sp-badge--danger">Auto-high priority recommended</span>
        <?php endif; ?>
      </div>

      <?php if ($followups !== []): ?>
        <div class="ss-stack mb-4">
          <?php foreach ($followups as $fu): ?>
            <div class="ss-subcard<?= $fu->isOverdue() ? ' is-overdue' : '' ?>">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <strong><?= e($fu->getTitle()) ?></strong>
                  <div class="small text-muted">
                    <?= e($fu->getCategoryLabel()) ?> · Priority: <b><?= e($fu->getPriorityLabel()) ?></b> · Due <?= e(format_date($fu->getDueDate(), false)) ?>
                    <?php if ($fu->isOverdue()): ?><span class="sp-badge sp-badge--danger ms-1">Overdue</span><?php endif; ?>
                  </div>
                </div>
                <span class="ss-status ss-status--<?= e($fu->getStatus()) ?>"><?= e($fu->getStatusLabel()) ?></span>
              </div>
              <?php if ($fu->getInstructions() !== null): ?><p class="small mt-2 mb-1"><?= nl2br(e($fu->getInstructions())) ?></p><?php endif; ?>
              <?php if ($fu->getPatientNote() !== null): ?><p class="small text-success mb-1">Patient note: <?= e($fu->getPatientNote()) ?></p><?php endif; ?>
              <div class="d-flex gap-2 mt-2">
                <a class="btn btn-sm btn-outline-primary"
                   href="<?= e(base_url('index.php?page=admin-recording&id=' . $recording->getId() . '&edit_followup=' . $fu->getId() . '#adminFollowupForm')) ?>">Edit</a>
                <form method="post" action="<?= e(base_url('index.php?page=admin-followup-delete')) ?>" data-confirm="Delete this follow-up action?">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int)$fu->getId() ?>">
                  <input type="hidden" name="return_to" value="recording">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form id="adminFollowupForm" method="post" action="<?= e(base_url('index.php?page=admin-followup-save')) ?>" novalidate data-validate-followup>
        <h3 class="h6 mb-2"><?= $editFollowUp !== null ? 'Edit follow-up action' : 'Assign a new follow-up action' ?></h3>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="recording_id" value="<?= (int)$recording->getId() ?>">
        <input type="hidden" name="id" value="<?= $editFollowUp !== null ? (int)$editFollowUp->getId() : 0 ?>">
        <input type="hidden" name="return_to" value="recording">
        <div class="row g-2">
          <div class="col-md-6">
            <label class="form-label small" for="afu_title">Action title *</label>
            <input class="form-control" id="afu_title" name="title" required minlength="3" maxlength="100"
                   value="<?= e($editFollowUp?->getTitle() ?? '') ?>" placeholder="e.g. Daily 10-min grounding log">
            <span class="invalid-feedback d-block" data-error-for="title"></span>
          </div>
          <div class="col-md-3">
            <label class="form-label small" for="afu_cat">Category</label>
            <select class="form-select" id="afu_cat" name="category">
              <?php foreach (SessionFollowUp::CATEGORIES as $k => $v): ?>
                <option value="<?= e($k) ?>" <?= ($editFollowUp?->getCategory() ?? 'breathing') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small" for="afu_prio">Priority</label>
            <select class="form-select" id="afu_prio" name="priority">
              <?php foreach (SessionFollowUp::PRIORITIES as $k => $v): ?>
                <option value="<?= e($k) ?>" <?= ($editFollowUp?->getPriority() ?? ($recording->needsAttention() ? 'high' : 'medium')) === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small" for="afu_due">Due date *</label>
            <input class="form-control" type="date" id="afu_due" name="due_date" required
                   value="<?= e($editFollowUp?->getDueDate() ?? date('Y-m-d', strtotime('+5 days'))) ?>">
            <span class="invalid-feedback d-block" data-error-for="due_date"></span>
          </div>
          <div class="col-md-4">
            <label class="form-label small" for="afu_status">Status</label>
            <select class="form-select" id="afu_status" name="status">
              <?php foreach (SessionFollowUp::STATUSES as $k => $v): ?>
                <option value="<?= e($k) ?>" <?= ($editFollowUp?->getStatus() ?? 'pending') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-12">
            <label class="form-label small" for="afu_inst">Instructions for patient</label>
            <textarea class="form-control" id="afu_inst" name="instructions" rows="2" maxlength="1000"><?= e($editFollowUp?->getInstructions() ?? '') ?></textarea>
          </div>
        </div>
        <div class="d-flex gap-2 mt-3">
          <button class="btn btn-primary btn-sm" type="submit"><?= $editFollowUp !== null ? 'Save changes' : 'Assign action' ?></button>
          <?php if ($editFollowUp !== null): ?>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('index.php?page=admin-recording&id=' . $recording->getId() . '#adminFollowups')) ?>">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div></section>
  </div>

  <div class="col-xl-5">
    <section class="ss-ai-box mb-4<?= !empty($insight['show_emergency']) || ($trend['direction'] ?? '') === 'alert' ? ' is-alert' : '' ?>">
      <div class="ss-ai-box__head">
        <span>✨ AI Clinical Co-Pilot &amp; Trend</span>
        <div>
          <?php if (($insight['wellbeing_score'] ?? null) !== null): ?>
            <span class="ss-tag-pill">Index: <?= (int)$insight['wellbeing_score'] ?>/100</span>
          <?php endif; ?>
          <span class="ss-tag-pill"><?= e((string)($trend['label'] ?? 'Baseline')) ?></span>
        </div>
      </div>
      <p class="small mb-1"><strong>Session risk:</strong> <?= e((string)$insight['risk_label']) ?> · <strong>Rhythm:</strong> <?= e((string)$insight['stability_label']) ?></p>
      <p class="small mb-2"><?= e((string)$trend['details']) ?>
        <?php if (!empty($trend['top_triggers'])): ?>
          <br><strong>Recurring triggers:</strong> <?= e(implode(', ', $trend['top_triggers'])) ?>
        <?php endif; ?>
      </p>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-outline-success"
                data-fill-ai-reply="<?= e((string)$aiDraft['reply_draft']) ?>">✨ Fill AI Reply Draft</button>
        <button type="button" class="btn btn-sm btn-outline-primary"
                data-fill-ai-followup
                data-ai-title="<?= e((string)$aiDraft['followup_title']) ?>"
                data-ai-category="<?= e((string)$aiDraft['followup_category']) ?>"
                data-ai-priority="<?= e((string)$aiDraft['followup_priority']) ?>"
                data-ai-due="<?= e((string)$aiDraft['followup_due_date']) ?>"
                data-ai-instructions="<?= e((string)$aiDraft['followup_instructions']) ?>">✨ Suggest Care Action</button>
      </div>
    </section>

    <section class="sp-card mb-4"><div class="sp-card__body">
      <h2 class="h4"><?= $recording->isReviewed() ? 'Your reply' : 'Reply to the patient' ?></h2>
      <?php if ($recording->isReviewed()): ?>
        <p class="small text-muted">Saved <?= e(format_date($recording->getReviewedAt())) ?> by <?= e($recording->getTherapistName() ?? 'an administrator') ?>. You can update it.</p>
      <?php else: ?>
        <p class="small text-muted">Saving your reply sets status to Reviewed and triggers an SMS notification to the patient.</p>
      <?php endif; ?>
      <form method="post" action="<?= e(base_url('index.php?page=admin-recording-reply')) ?>" novalidate data-reply-form>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="id" value="<?= (int)$recording->getId() ?>">
        <div class="ss-reply-starters" aria-label="Quick reply templates">
          <button type="button" class="ss-reply-starter"
                  data-reply-template="Thank you for opening up and sharing this session. I listened carefully to everything you expressed.">Thank you for sharing</button>
          <button type="button" class="ss-reply-starter"
                  data-reply-template="While we prepare for our next check-in, try a slow 4-4-4 breathing pause whenever things feel heavy.">Grounding exercise</button>
          <button type="button" class="ss-reply-starter"
                  data-reply-template="I would like us to talk through this together in a live follow-up session soon. If you feel overwhelmed in the meantime, please reach out or call 190 (SAMU) in an emergency.">Follow-up check-in</button>
        </div>
        <label class="form-label" for="note">Reply</label>
        <textarea class="form-control<?= isset($errors['note']) ? ' is-invalid' : '' ?>" id="note" name="note" rows="7"
                  data-min="<?= (int)$noteMin ?>" data-max="<?= (int)$noteMax ?>" aria-describedby="note-error note-count"
                  <?= isset($errors['note']) ? 'aria-invalid="true"' : '' ?>><?= e($values['note']) ?></textarea>
        <div class="d-flex justify-content-between">
          <span class="invalid-feedback d-block" id="note-error"><?= e($errors['note'] ?? '') ?></span>
          <small class="text-muted text-nowrap ms-2" id="note-count"></small>
        </div>
        <button class="btn btn-primary mt-3" type="submit"><?= $recording->isReviewed() ? 'Update the reply' : 'Send reply &amp; SMS' ?></button>
      </form>
    </div></section>

    <!-- Patient Mood Check-ins on this Session -->
    <section class="sp-card mb-4"><div class="sp-card__body">
      <h2 class="h5">Post-session mood check-ins (<?= count($checkins) ?>)</h2>
      <?php if ($checkins === []): ?>
        <p class="small text-muted mb-0">No patient mood check-in logged for this session yet.</p>
      <?php else: ?>
        <div class="ss-stack">
          <?php foreach ($checkins as $ci): ?>
            <div class="ss-subcard">
              <div class="d-flex justify-content-between align-items-center">
                <strong><?= e($ci->getMoodEmoji() . ' ' . $ci->getMoodLabel()) ?> (<?= (int)$ci->getMoodScore() ?>/5)</strong>
                <span class="ss-status ss-status--<?= e($ci->getTherapistFlag()) ?>"><?= e($ci->getFlagLabel()) ?></span>
              </div>
              <small class="text-muted">Energy <?= (int)$ci->getEnergyLevel() ?>/5 · <?= e(format_date($ci->getCreatedAt())) ?></small>
              <p class="small mt-1 mb-2"><?= e($ci->getNote()) ?></p>
              <form class="d-flex gap-2 align-items-center" method="post" action="<?= e(base_url('index.php?page=admin-checkin-flag')) ?>">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$ci->getId() ?>">
                <input type="hidden" name="return_to" value="recording">
                <select class="form-select form-select-sm" name="therapist_flag">
                  <?php foreach (SessionCheckin::FLAGS as $fk => $fl): ?>
                    <option value="<?= e($fk) ?>" <?= $ci->getTherapistFlag() === $fk ? 'selected' : '' ?>><?= e($fl) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-outline-primary" type="submit">Flag</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div></section>

    <!-- SMS Alerts Log for this Session -->
    <section class="sp-card mb-4"><div class="sp-card__body">
      <h2 class="h5">SMS alerts triggered (<?= count($smsLogs) ?>)</h2>
      <?php if ($smsLogs === []): ?>
        <p class="small text-muted mb-0">No SMS alert triggered for this session yet.</p>
      <?php else: ?>
        <div class="ss-stack">
          <?php foreach ($smsLogs as $log): ?>
            <div class="ss-subcard">
              <div class="d-flex justify-content-between small">
                <strong><?= e($log->getEventLabel()) ?></strong>
                <span class="text-muted"><?= e($log->getChannelLabel()) ?></span>
              </div>
              <p class="small mb-1"><?= e($log->getMessage()) ?></p>
              <small class="text-muted"><?= e(format_date($log->getCreatedAt())) ?></small>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div></section>

    <?php if ($isAdmin): ?>
    <section class="sp-card"><div class="sp-card__body">
      <h2 class="h5">Delete this session</h2>
      <p class="small text-muted">The recording file, follow-ups, and check-ins are deleted permanently.</p>
      <form method="post" action="<?= e(base_url('index.php?page=admin-recording-delete')) ?>" data-confirm="Delete this session permanently?">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$recording->getId() ?>">
        <button class="btn btn-outline-danger" type="submit">Delete</button>
      </form>
    </div></section>
    <?php endif; ?>
  </div>
</div>
