<?php /** @var User $user @var list<array<string, mixed>> $activity */ ?>
<div class="admin-page-head"><div class="d-flex align-items-center gap-3"><span class="avatar avatar--lg" aria-hidden="true"><?= e($user->getInitials()) ?></span>
  <div><h1 class="h3 mb-1"><?= e($user->getFullName()) ?></h1><span class="role-badge role-badge--<?= e($user->getRole()) ?>"><?= e($user->getRoleLabel()) ?></span>
    <span class="status-badge status-badge--<?= e($user->getStatus()) ?>"><?= e($user->getStatusLabel()) ?></span></div></div>
  <div class="d-flex gap-2 flex-wrap"><a class="sp-button sp-button--soft" href="<?= e(url('admin-users')) ?>">← Users</a>
    <a class="sp-button sp-button--primary" href="<?= e(url('admin-user-edit', ['id' => $user->getId()])) ?>">Edit</a>
    <?php if ($user->getId() !== $authUser->getId()): ?>
    <form method="post" action="<?= e(url('admin-user-block', ['id' => $user->getId()])) ?>"><?= csrf_field() ?><button class="sp-button sp-button--outline" type="submit"><?= $user->getStatus() === 'blocked' ? 'Unblock' : 'Block' ?></button></form>
    <form method="post" action="<?= e(url('admin-user-delete', ['id' => $user->getId()])) ?>" data-confirm="Delete <?= e($user->getFullName()) ?> permanently?"><?= csrf_field() ?><button class="sp-button sp-button--danger" type="submit">Delete</button></form>
    <?php endif; ?></div></div>

<div class="row g-4">
  <div class="col-lg-5"><section class="admin-card"><h2 class="h5">Account</h2>
    <dl class="info-list">
      <dt>ID</dt><dd>#<?= (int)$user->getId() ?></dd>
      <dt>E-mail</dt><dd><?= e($user->getEmail()) ?> <?= $user->getEmailVerifiedAt() ? '<span class="sp-badge sp-badge--info">verified</span>' : '<span class="sp-badge sp-badge--warn">not verified</span>' ?></dd>
      <dt>Phone</dt><dd><?= e(phone_display($user->getPhone())) ?> <?= $user->getPhone() ? ($user->getPhoneVerifiedAt() ? '<span class="sp-badge sp-badge--info">verified</span>' : '<span class="sp-badge sp-badge--warn">not verified</span>') : '' ?></dd>
      <dt>Birth date</dt><dd><?= e(format_date($user->getBirthDate())) ?></dd>
      <dt>Blood type</dt><dd><?= e($user->getBloodType() ?? '—') ?></dd>
      <dt>Face login</dt><dd><?= $user->hasFace() ? 'enabled since ' . e(format_date($user->getFaceEnrolledAt())) : 'disabled' ?></dd>
      <dt>Last login</dt><dd><?= e(format_date($user->getLastLoginAt(), true)) ?></dd>
      <dt>Created</dt><dd><?= e(format_date($user->getCreatedAt(), true)) ?></dd>
      <dt>Updated</dt><dd><?= e(format_date($user->getUpdatedAt(), true)) ?></dd>
    </dl></section></div>
  <div class="col-lg-7"><section class="admin-card"><h2 class="h5">Activity</h2>
    <?php if (!$activity): ?><p class="text-muted mb-0">No activity.</p><?php else: ?>
    <ul class="activity-list"><?php foreach ($activity as $log): ?>
      <li><span class="activity-dot activity-dot--<?= str_contains($log->getAction(), 'fail') ? 'danger' : 'ok' ?>"></span>
        <span><?= e($log->getLabel()) ?><?php if ($log->getUserId() !== $user->getId() && $log->getActor()): ?> <small class="text-muted">by <?= e($log->getActor()) ?></small><?php elseif ($log->getTarget() && $log->getTargetId() !== $user->getId()): ?> <small class="text-muted">→ <?= e($log->getTarget()) ?></small><?php endif; ?>
          <?php if ($log->getDetails()): ?><small class="text-muted d-block"><?= e($log->getDetails()) ?></small><?php endif; ?></span>
        <time datetime="<?= e($log->getCreatedAt()) ?>"><?= e(format_date($log->getCreatedAt(), true)) ?></time></li>
    <?php endforeach; ?></ul><?php endif; ?></section></div>
</div>
