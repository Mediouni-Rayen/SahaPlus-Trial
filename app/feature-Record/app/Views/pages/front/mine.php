<?php
declare(strict_types=1);
/**
 * @var list<Recording> $recordings
 * @var array{q: string, status: string, mood: string, sort: string} $filters
 * @var array<string, string> $sorts
 * @var int $totalMine
 */
$shown = count($recordings);
$reviewed = count(array_filter($recordings, static fn (Recording $r): bool => $r->isReviewed()));
$waiting = $shown - $reviewed;
$totalTasks = array_sum(array_map(static fn (Recording $r): int => $r->getFollowupCount(), $recordings));
$doneTasks = array_sum(array_map(static fn (Recording $r): int => $r->getFollowupDoneCount(), $recordings));
?>
<header class="sp-page-header mb-4" data-sp-reveal>
  <div class="sp-page-header__copy">
    <p class="sp-eyebrow">Mental Health SafeSpace</p>
    <h1>My sessions</h1>
    <p>Search, sort, and follow your recorded sessions, therapist replies, and care plan progress.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=my-care')) ?>">Care &amp; Check-ins</a>
    <a class="sp-button sp-button--primary" href="<?= e(base_url('index.php?page=record')) ?>">● New session</a>
  </div>
</header>

<?php if ($totalMine === 0): ?>
  <section class="sp-empty" data-sp-reveal>
    <h2 class="h4">No session yet</h2>
    <p>Record a session and send it to a therapist: it will appear here with the reply and care plan.</p>
    <a class="sp-button sp-button--primary" href="<?= e(base_url('index.php?page=record')) ?>">Record my first session</a>
  </section>
<?php else: ?>
  <div class="ss-summary-strip" data-sp-reveal>
    <div class="ss-mini-stat"><span>Showing sessions</span><strong><?= (int)$shown ?></strong></div>
    <div class="ss-mini-stat"><span>Awaiting review</span><strong><?= (int)$waiting ?></strong></div>
    <div class="ss-mini-stat"><span>Reviewed replies</span><strong><?= (int)$reviewed ?></strong></div>
    <div class="ss-mini-stat"><span>Follow-ups done</span><strong><?= (int)$doneTasks ?>/<?= (int)$totalTasks ?></strong></div>
  </div>

  <!-- Search, filter & sort bar -->
  <form class="sp-card mb-4" method="get" action="<?= e(base_url('index.php')) ?>" data-sp-reveal>
    <div class="sp-card__body">
      <input type="hidden" name="page" value="my-recordings">
      <div class="row g-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label small fw-semibold" for="q">Search</label>
          <input class="sp-input" id="q" name="q" maxlength="80" value="<?= e($filters['q']) ?>" placeholder="Prompt, topic, or therapist name">
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold" for="status">Status</label>
          <select class="sp-input" id="status" name="status">
            <option value="">All</option>
            <?php foreach (Recording::STATUSES as $val => $label): ?>
              <option value="<?= e($val) ?>" <?= $filters['status'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold" for="mood">Mood</label>
          <select class="sp-input" id="mood" name="mood">
            <option value="">All moods</option>
            <?php foreach (Recording::MOODS as $val => $emoji): ?>
              <option value="<?= e($val) ?>" <?= $filters['mood'] === $val ? 'selected' : '' ?>><?= e($emoji . ' ' . ucfirst($val)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold" for="sort">Sort by</label>
          <select class="sp-input" id="sort" name="sort">
            <?php foreach ($sorts as $val => $label): ?>
              <option value="<?= e($val) ?>" <?= $filters['sort'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button class="sp-button sp-button--primary" type="submit">Apply</button>
          <a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=my-recordings')) ?>">Reset</a>
        </div>
      </div>
    </div>
  </form>

  <?php if ($recordings === []): ?>
    <p class="sp-empty">No sessions match your search or filters.</p>
  <?php else: ?>
    <div class="ss-list" data-session-list>
      <?php foreach ($recordings as $recording): ?>
        <a class="sp-card ss-item<?= $recording->isReviewed() ? ' ss-item--reviewed' : '' ?>"
           data-status="<?= e($recording->getStatus()) ?>"
           href="<?= e(base_url('index.php?page=my-recording&id=' . $recording->getId())) ?>" data-sp-reveal>
          <span class="ss-item__emoji" aria-hidden="true"><?= e($recording->getMoodEmoji()) ?></span>
          <span class="ss-item__main">
            <strong><?= e(format_date($recording->getCreatedAt())) ?> · <?= e($recording->getModeLabel()) ?> · <?= e($recording->getDurationLabel()) ?></strong>
            <small>
              <?php if ($recording->getPromptTitle() !== null): ?><span class="ss-tag-pill"><?= e($recording->getPromptTitle()) ?></span> <?php endif; ?>
              <?= $recording->getPrompt() !== null ? '“' . e($recording->getPrompt()) . '” · ' : '' ?>
              To <?= e($recording->getTherapistName() ?? 'the first available therapist') ?>
              <?php if ($recording->getFollowupCount() > 0): ?>
                · Actions: <?= (int)$recording->getFollowupDoneCount() ?>/<?= (int)$recording->getFollowupCount() ?>
              <?php endif; ?>
              <?php if ($recording->getCheckinCount() > 0): ?>
                · Check-ins: <?= (int)$recording->getCheckinCount() ?>
              <?php endif; ?>
            </small>
          </span>
          <span class="ss-status ss-status--<?= e($recording->getStatus()) ?>">
            <?= e($recording->isReviewed() ? 'Reply ready' : $recording->getStatusLabel()) ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
