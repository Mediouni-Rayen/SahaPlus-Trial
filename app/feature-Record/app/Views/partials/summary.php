<?php
/**
 * Player + mood overview of one session (used by the patient page and by the therapist page).
 * @var Recording $recording
 */
$fileUrl = base_url('index.php?page=recording-file&id=' . $recording->getId());
$levelLabels = ['low' => 'Low', 'medium' => 'Moderate', 'high' => 'Elevated'];
?>
<?php if ($recording->isAudio()): ?>
  <audio class="ss-player" controls preload="metadata" src="<?= e($fileUrl) ?>"></audio>
<?php else: ?>
  <video class="ss-player" controls playsinline preload="metadata" src="<?= e($fileUrl) ?>"></video>
<?php endif; ?>
<p class="small text-muted mt-2 mb-4"><?= e($recording->getModeLabel()) ?> · <?= e($recording->getDurationLabel()) ?> ·
  <?= e(format_size($recording->getFileSize())) ?> · recorded <?= e(format_date($recording->getCreatedAt())) ?></p>

<?php if ($recording->getPrompt() !== null): ?>
  <p class="ss-prompt"><span>Prompt</span> “<?= e($recording->getPrompt()) ?>”</p>
<?php endif; ?>

<div class="mood-box">
  <div id="moodEmoji"><?= e($recording->getMoodEmoji()) ?></div>
  <div>
    <div class="mood-title">Dominant mood: <?= e($recording->getMoodLabel()) ?></div>
    <div><?php if ($recording->hasMood()): ?>Face visible in <?= (int)round((float)$recording->getFaceRatio() * 100) ?>% of the session · <?= (int)$recording->getFrames() ?> frames analysed.
      <?php else: ?>The face was visible in too few frames for a mood overview.<?php endif; ?></div>
  </div>
</div>

<?php if ($recording->hasMood()): ?>
  <h3 class="h5 mt-4">Expression breakdown</h3>
  <?php foreach ($recording->getSortedExpressions() as $mood => $value): ?>
    <div class="bar-row">
      <span class="name"><?= e(Recording::MOODS[$mood] ?? '') ?> <?= e($mood) ?></span>
      <div class="track"><div class="fill fill--<?= e($mood) ?>" style="width:<?= e(number_format($value * 100, 1, '.', '')) ?>%"></div></div>
      <span class="pct"><?= e(number_format($value * 100, 1)) ?>%</span>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php if ($recording->getTimeline() !== []): ?>
  <h3 class="h5 mt-4">Mood over time <small class="text-muted">(click a slice to jump in playback)</small></h3>
  <div class="timeline" data-seek-timeline>
    <?php foreach ($recording->getTimeline() as $i => $mood): ?>
      <?php $sliceTime = intdiv($i * 10, 60) . ':' . str_pad((string)($i * 10 % 60), 2, '0', STR_PAD_LEFT); ?>
      <button type="button" class="timeline__slice" data-seek="<?= (int)($i * 10) ?>"
              title="<?= e($sliceTime . ' – ' . ($mood ?? 'no face')) ?>">
        <span class="timeline__emoji"><?= e($mood !== null ? Recording::MOODS[$mood] : '·') ?></span>
        <span class="timeline__time"><?= e($sliceTime) ?></span>
      </button>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($recording->getIndicators() !== []): ?>
  <h3 class="h5 mt-4">Wellbeing indicators</h3>
  <ul class="indicators">
    <?php foreach ($recording->getIndicators() as $indicator): ?>
      <li><span class="tag <?= e($indicator['level']) ?>"><?= e($levelLabels[$indicator['level']]) ?></span> <b><?= e($indicator['title']) ?></b><br><small><?= e($indicator['desc']) ?></small></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<p class="disclaimer">⚠️ Facial expressions only – <b>not a medical test and not a diagnosis</b>. In an emergency in Tunisia, call <b>190</b> (SAMU).</p>
