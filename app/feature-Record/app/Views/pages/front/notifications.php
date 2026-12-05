<?php
declare(strict_types=1);
/**
 * Front Office: In-App SafeSpace Notifications & SMS Alert Inbox (`sms_notification`).
 * @var list<SmsNotification> $alerts
 * @var string $csrf
 */
$unread = count(array_filter($alerts, static fn (SmsNotification $a): bool => !$a->isRead()));
?>
<header class="sp-page-header mb-4" data-sp-reveal>
  <div class="sp-page-header__copy">
    <p class="sp-eyebrow">Mental Health SafeSpace</p>
    <h1>Alerts &amp; SMS notifications</h1>
    <p>Updates about therapist replies, care-plan reminders, and priority alerts linked to your SafeSpace sessions.</p>
  </div>
  <?php if ($unread > 0): ?>
    <form method="post" action="<?= e(base_url('index.php?page=my-notifications-read')) ?>">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <button class="sp-button sp-button--primary" type="submit">✓ Mark all as read (<?= (int)$unread ?>)</button>
    </form>
  <?php endif; ?>
</header>

<?php if ($alerts === []): ?>
  <section class="sp-empty" data-sp-reveal>
    <h2 class="h4">No alerts yet</h2>
    <p>When a therapist reviews your session, assigns a high-priority follow-up, or triggers a care reminder, you will see it here.</p>
    <a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=my-recordings')) ?>">← Back to my sessions</a>
  </section>
<?php else: ?>
  <div class="ss-stack" data-sp-reveal>
    <?php foreach ($alerts as $alert): ?>
      <article class="sp-card<?= !$alert->isRead() ? ' ss-alert-unread' : '' ?>">
        <div class="sp-card__body d-flex flex-wrap justify-content-between align-items-start gap-3">
          <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
              <?php if (!$alert->isRead()): ?><span class="ss-tag-pill">New</span><?php endif; ?>
              <strong><?= e($alert->getEventLabel()) ?></strong>
              <small class="text-muted">· <?= e(format_date($alert->getCreatedAt())) ?></small>
            </div>
            <p class="mb-1"><?= e($alert->getMessage()) ?></p>
            <small class="text-muted">Channel: <?= e($alert->getChannelLabel()) ?>
              <?php if ($alert->getRecipientPhone() !== null): ?> · <?= e($alert->getRecipientPhone()) ?><?php endif; ?>
            </small>
          </div>
          <?php if ($alert->getRecordingId() !== null): ?>
            <a class="sp-button sp-button--soft sp-button--sm"
               href="<?= e(base_url('index.php?page=my-recording&id=' . $alert->getRecordingId())) ?>">Open session →</a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
