<?php
declare(strict_types=1);
/**
 * Back Office: SMS Notification Center (`sms_notification` JOIN `user`).
 * @var list<SmsNotification> $logs
 * @var array{total: int, sent_twilio: int, simulated_local: int, failed: int} $stats
 * @var array{event: string, channel: string} $filters
 * @var string $csrf
 */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">SMS alerts log</h1>
    <p class="text-secondary mb-0">Audit log of automated SMS alerts sent via Twilio (or logged safely in simulation mode when offline).</p>
  </div>
  <form method="post" action="<?= e(base_url('index.php?page=admin-send-overdue-sms')) ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="return_to" value="notifications">
    <button class="btn btn-outline-primary btn-sm" type="submit">📲 Scan &amp; send overdue care reminders</button>
  </form>
</div>

<div class="row g-3 mb-4">
  <?php foreach ([['Total alerts', $stats['total'], 'triggered'], ['Sent via Twilio', $stats['sent_twilio'], 'real SMS'],
                  ['Simulated locally', $stats['simulated_local'], 'safe offline log'], ['Failed', $stats['failed'], 'API errors']] as [$label, $val, $note]): ?>
    <div class="col-6 col-xl-3"><div class="sp-stat-card">
      <p class="sp-stat-card__label"><?= e($label) ?></p><p class="sp-stat-card__value"><?= (int)$val ?></p><p class="sp-stat-card__note"><?= e($note) ?></p>
    </div></div>
  <?php endforeach; ?>
</div>

<form class="row g-2 align-items-end mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
  <input type="hidden" name="page" value="admin-notifications">
  <div class="col-md-4"><label class="form-label small" for="nevent">Event type</label>
    <select class="form-select" id="nevent" name="event"><option value="">All events</option>
      <?php foreach (SmsNotification::EVENTS as $k => $v): ?><option value="<?= e($k) ?>" <?= $filters['event'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-md-4"><label class="form-label small" for="nchan">Delivery channel</label>
    <select class="form-select" id="nchan" name="channel"><option value="">All channels</option>
      <?php foreach (SmsNotification::CHANNELS as $k => $v): ?><option value="<?= e($k) ?>" <?= $filters['channel'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-md-4 d-flex gap-2">
    <button class="btn btn-primary" type="submit">Filter</button>
    <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-notifications')) ?>">Reset</a>
  </div>
</form>

<?php if ($logs === []): ?>
  <p class="sp-empty">No SMS notifications recorded yet. Alerts fire automatically on elevated indicators, therapist replies, high-priority follow-ups, and low-mood check-ins.</p>
<?php else: ?>
  <div class="sp-table-wrap"><table class="sp-table">
    <thead><tr><th>Date</th><th>Event</th><th>Recipient</th><th>Message</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($logs as $log): ?>
      <tr>
        <td><?= e(format_date($log->getCreatedAt())) ?></td>
        <td><strong><?= e($log->getEventLabel()) ?></strong>
          <?php if ($log->getRecordingId() !== null): ?><br><a class="small" href="<?= e(base_url('index.php?page=admin-recording&id=' . $log->getRecordingId())) ?>">Session #<?= (int)$log->getRecordingId() ?></a><?php endif; ?></td>
        <td><?= e($log->getRecipientName() ?? 'Unassigned') ?><br><small class="text-muted"><?= e($log->getRecipientPhone() ?? 'No phone on profile') ?></small></td>
        <td><small><?= e($log->getMessage()) ?></small></td>
        <td>
          <span class="ss-status ss-status--<?= $log->getChannelStatus() === 'sent_twilio' ? 'reviewed' : 'sent' ?>"><?= e($log->getChannelLabel()) ?></span>
          <?php if ($log->getProviderNote() !== null): ?><br><small class="text-muted"><?= e($log->getProviderNote()) ?></small><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
