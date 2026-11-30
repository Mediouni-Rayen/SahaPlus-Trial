<?php
/** @var list<Recording> $recordings */
$total = count($recordings);
$reviewed = count(array_filter($recordings, static fn (Recording $r): bool => $r->isReviewed()));
$waiting = $total - $reviewed;
?>
<header class="sp-page-header mb-4" data-sp-reveal>
  <div class="sp-page-header__copy">
    <p class="sp-eyebrow">Mental Health SafeSpace</p>
    <h1>My sessions</h1>
    <p>The sessions you sent to a therapist, and their replies. Only you, your therapist and the administrators can open them.</p>
  </div>
  <a class="sp-button sp-button--primary" href="<?= e(base_url('index.php?page=record')) ?>">● New session</a>
</header>

<?php if ($recordings === []): ?>
  <section class="sp-empty" data-sp-reveal>
    <h2 class="h4">No session yet</h2>
    <p>Record a session and send it to a therapist: it will appear here with the reply.</p>
    <a class="sp-button sp-button--primary" href="<?= e(base_url('index.php?page=record')) ?>">Record my first session</a>
  </section>
<?php else: ?>
  <div class="ss-summary-strip" data-sp-reveal>
    <div class="ss-mini-stat"><span>Total sessions</span><strong><?= (int)$total ?></strong></div>
    <div class="ss-mini-stat"><span>Awaiting review</span><strong><?= (int)$waiting ?></strong></div>
    <div class="ss-mini-stat"><span>Reviewed replies</span><strong><?= (int)$reviewed ?></strong></div>
  </div>

  <div class="ss-filter-pills" role="group" aria-label="Filter sessions by status">
    <button type="button" class="ss-filter-pill is-active" data-session-filter="all">All (<?= (int)$total ?>)</button>
    <button type="button" class="ss-filter-pill" data-session-filter="sent">Awaiting review (<?= (int)$waiting ?>)</button>
    <button type="button" class="ss-filter-pill" data-session-filter="reviewed">Reviewed (<?= (int)$reviewed ?>)</button>
  </div>

  <div class="ss-list" data-session-list>
    <?php foreach ($recordings as $recording): ?>
      <a class="sp-card ss-item<?= $recording->isReviewed() ? ' ss-item--reviewed' : '' ?>"
         data-status="<?= e($recording->getStatus()) ?>"
         href="<?= e(base_url('index.php?page=my-recording&id=' . $recording->getId())) ?>" data-sp-reveal>
        <span class="ss-item__emoji" aria-hidden="true"><?= e($recording->getMoodEmoji()) ?></span>
        <span class="ss-item__main">
          <strong><?= e(format_date($recording->getCreatedAt())) ?> · <?= e($recording->getModeLabel()) ?> · <?= e($recording->getDurationLabel()) ?></strong>
          <small><?= $recording->getPrompt() !== null ? '“' . e($recording->getPrompt()) . '” · ' : '' ?>To <?= e($recording->getTherapistName() ?? 'the first available therapist') ?></small>
        </span>
        <span class="ss-status ss-status--<?= e($recording->getStatus()) ?>">
          <?= e($recording->isReviewed() ? 'Reply ready' : $recording->getStatusLabel()) ?>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
  <p id="ssFilterEmpty" class="sp-empty hidden">No sessions match this filter.</p>
<?php endif; ?>
