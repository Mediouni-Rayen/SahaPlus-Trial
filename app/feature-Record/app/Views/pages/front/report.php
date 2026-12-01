<?php
declare(strict_types=1);
/**
 * Printable / PDF-ready Session Wellbeing Report.
 * @var Recording $recording @var list<SessionFollowUp> $followups @var list<SessionCheckin> $checkins
 */
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>SafeSpace Session Report #<?= (int)$recording->getId() ?></title>
  <link rel="stylesheet" href="<?= e(asset('shared/assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('shared/assets/css/components.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/record.css')) ?>">
</head>
<body class="ss-report-body">
  <main class="ss-report-sheet">
    <div class="ss-report-actions no-print">
      <a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=my-recording&id=' . $recording->getId())) ?>">← Back to session</a>
      <button type="button" class="sp-button sp-button--primary" data-print-report>🖨️ Print / Save as PDF</button>
    </div>

    <header class="ss-report-header">
      <div>
        <p class="sp-eyebrow mb-1">Saha+ Mental Health SafeSpace</p>
        <h1>Session Wellbeing Report #<?= (int)$recording->getId() ?></h1>
        <p class="small text-muted mb-0">
          Patient: <strong><?= e($recording->getPatientName()) ?></strong> (<?= e($recording->getPatientEmail()) ?>) ·
          Recorded: <?= e(format_date($recording->getCreatedAt())) ?> ·
          Duration: <?= e($recording->getDurationLabel()) ?> · Mode: <?= e($recording->getModeLabel()) ?>
        </p>
      </div>
      <div class="ss-report-badge"><?= e($recording->getMoodEmoji() . ' ' . $recording->getMoodLabel()) ?></div>
    </header>

    <?php if ($recording->getPromptTitle() !== null || $recording->getPrompt() !== null): ?>
      <section class="ss-report-box">
        <h2>Reflection Prompt</h2>
        <p class="mb-0">
          <?php if ($recording->getPromptTitle() !== null): ?><strong><?= e($recording->getPromptTitle()) ?>:</strong> <?php endif; ?>
          <?= e($recording->getPrompt() ?? '') ?>
        </p>
      </section>
    <?php endif; ?>

    <section class="ss-report-box">
      <h2>Mood Overview &amp; Wellbeing Indicators</h2>
      <?php if ($recording->hasMood()): ?>
        <div class="ss-report-bars">
          <?php foreach ($recording->getSortedExpressions() as $name => $value): ?>
            <?php $pct = round($value * 100, 1); ?>
            <div class="bar-row">
              <span class="name"><?= e(ucfirst($name)) ?></span>
              <span class="track"><span class="fill fill--<?= e($name) ?>" style="width:<?= $pct ?>%"></span></span>
              <span class="pct"><?= $pct ?>%</span>
            </div>
          <?php endforeach; ?>
        </div>
        <ul class="indicators mt-3">
          <?php foreach ($recording->getIndicators() as $ind): ?>
            <li><span class="tag <?= e($ind['level']) ?>"><?= e(strtoupper($ind['level'])) ?></span>
              <strong><?= e($ind['title']) ?></strong> — <?= e($ind['desc']) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="text-muted mb-0">Voice-only session or too few facial frames for expression breakdown.</p>
      <?php endif; ?>
    </section>

    <section class="ss-report-box">
      <h2>Therapist Review</h2>
      <?php if ($recording->isReviewed()): ?>
        <p class="small text-muted mb-1">Reviewed by <?= e($recording->getTherapistName() ?? 'Therapist') ?> on <?= e(format_date($recording->getReviewedAt())) ?></p>
        <p class="mb-0"><?= nl2br(e($recording->getTherapistNote())) ?></p>
      <?php else: ?>
        <p class="text-muted mb-0">Awaiting review by <?= e($recording->getTherapistName() ?? 'first available therapist') ?>.</p>
      <?php endif; ?>
    </section>

    <section class="ss-report-box">
      <h2>Follow-up Care Plan (<?= (int)$recording->getFollowupDoneCount() ?>/<?= (int)$recording->getFollowupCount() ?> completed)</h2>
      <?php if ($followups === []): ?>
        <p class="text-muted mb-0">No follow-up actions attached.</p>
      <?php else: ?>
        <table class="ss-report-table">
          <thead><tr><th>Action</th><th>Category</th><th>Priority</th><th>Due</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($followups as $fu): ?>
              <tr>
                <td><strong><?= e($fu->getTitle()) ?></strong><?= $fu->getPatientNote() !== null ? '<br><small>Note: ' . e($fu->getPatientNote()) . '</small>' : '' ?></td>
                <td><?= e($fu->getCategoryLabel()) ?></td>
                <td><?= e($fu->getPriorityLabel()) ?></td>
                <td><?= e(format_date($fu->getDueDate(), false)) ?></td>
                <td><?= e($fu->getStatusLabel()) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>

    <?php if ($checkins !== []): ?>
      <section class="ss-report-box">
        <h2>Post-session Mood Check-ins</h2>
        <ul class="mb-0">
          <?php foreach ($checkins as $ci): ?>
            <li><strong><?= e($ci->getMoodEmoji() . ' ' . $ci->getMoodScore() . '/5') ?></strong> (Energy <?= (int)$ci->getEnergyLevel() ?>/5, <?= e(format_date($ci->getCreatedAt())) ?>): <?= e($ci->getNote()) ?></li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <p class="disclaimer">
      ⚠️ Facial expression metrics are wellbeing indicators only and do not constitute a medical diagnosis. Emergency in Tunisia: <b>190</b> (SAMU).
    </p>
  </main>
  <script src="<?= e(asset('assets/js/forms.js')) ?>" defer></script>
</body>
</html>
