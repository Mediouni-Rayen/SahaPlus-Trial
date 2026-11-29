<?php /** @var User $user @var list<array<string, mixed>> $activity @var string $safeSpaceUrl @var bool $canReview */ $tab = 'profile'; ?>
<div class="container-fluid px-3 px-lg-5 py-4 py-lg-5">
  <header class="sp-page-header" data-sp-reveal>
    <div class="profile-head">
      <span class="avatar avatar--lg" aria-hidden="true"><?= e($user->getInitials()) ?></span>
      <div class="sp-page-header__copy"><h1><?= e($user->getFullName()) ?></h1>
        <p><span class="role-badge role-badge--<?= e($user->getRole()) ?>"><?= e($user->getRoleLabel()) ?></span> · Member since <?= e(format_date($user->getCreatedAt())) ?></p></div>
    </div>
  </header>
  <?php require __DIR__ . '/../../partials/account_nav.php'; ?>

  <div class="row g-4 mt-1">
    <div class="col-lg-7">
      <section class="sp-card mb-4" data-sp-reveal><div class="sp-card__body">
        <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h4 mb-0">My information</h2>
          <a class="sp-button sp-button--soft" href="<?= e(url('profile-edit')) ?>">Edit</a></div>
        <dl class="info-list">
          <dt>E-mail</dt><dd><?= e($user->getEmail()) ?> <span class="sp-badge sp-badge--info">Verified</span></dd>
          <dt>Phone</dt><dd><?= e(phone_display($user->getPhone())) ?>
            <?php if ($user->getPhone() !== null && ($user->getPhoneVerifiedAt() || $smsReady)): ?><?= $user->getPhoneVerifiedAt() ? '<span class="sp-badge sp-badge--info">Verified</span>' : '<a class="sp-badge sp-badge--warn" href="' . e(url('verify-phone')) . '">Verify now</a>' ?><?php endif; ?></dd>
          <dt>Birth date</dt><dd><?= e(format_date($user->getBirthDate())) ?></dd>
          <dt>Blood type</dt><dd><?= e($user->getBloodType() ?? '—') ?></dd>
          <dt>Last login</dt><dd><?= e(format_date($user->getLastLoginAt(), true)) ?></dd>
        </dl>
      </div></section>

      <section class="sp-card" data-sp-reveal><div class="sp-card__body">
        <h2 class="h4">Recent activity</h2>
        <?php if (!$activity): ?><p class="text-muted mb-0">No activity yet.</p><?php else: ?>
        <ul class="activity-list">
          <?php foreach ($activity as $log): ?>
            <li><span class="activity-dot activity-dot--<?= str_contains($log->getAction(), 'failed') ? 'danger' : 'ok' ?>"></span>
              <span><?= e($log->getUserId() !== $user->getId() ? str_replace('a user', 'your account', $log->getLabel()) : $log->getLabel()) ?><?= $log->getUserId() !== $user->getId() && $log->getActor() ? ' <small class="text-muted">by ' . e($log->getActor()) . '</small>' : '' ?></span>
              <time datetime="<?= e($log->getCreatedAt()) ?>"><?= e(time_ago($log->getCreatedAt())) ?></time></li>
          <?php endforeach; ?>
        </ul><?php endif; ?>
      </div></section>
    </div>

    <div class="col-lg-5">
      <section class="sp-card mb-4" data-sp-reveal><div class="sp-card__body">
        <h2 class="h4">Security</h2>
        <ul class="security-list">
          <li class="is-ok">Password protected <a href="<?= e(url('change-password')) ?>">Change</a></li>
          <?php if ($user->getPhoneVerifiedAt() || $smsReady): ?>
          <li class="<?= $user->getPhoneVerifiedAt() ? 'is-ok' : 'is-todo' ?>">Phone <?= $user->getPhoneVerifiedAt() ? 'verified (SMS recovery on)' : 'not verified' ?>
            <a href="<?= e(url($user->getPhone() ? 'verify-phone' : 'profile-edit')) ?>"><?= $user->getPhoneVerifiedAt() ? 'Details' : 'Set up' ?></a></li><?php endif; ?>
          <li class="<?= $user->hasFace() ? 'is-ok' : 'is-todo' ?>">Face login <?= $user->hasFace() ? 'enabled' : 'disabled' ?>
            <a href="<?= e(url('face-enroll')) ?>"><?= $user->hasFace() ? 'Manage' : 'Set up' ?></a></li>
        </ul>
      </div></section>

      <section class="sp-card mb-4" data-sp-reveal><div class="sp-card__body">
        <h2 class="h4">SafeSpace</h2>
        <?php if ($canReview): ?>
          <p class="small text-muted">Listen to the sessions sent by the patients and reply to them.</p>
          <a class="sp-button sp-button--soft" href="<?= e($safeSpaceUrl . '?page=admin-recordings') ?>">Sessions to review</a>
        <?php else: ?>
          <p class="small text-muted">Record a private session and send it to a therapist. Your sessions and the replies are here.</p>
          <a class="sp-button sp-button--soft" href="<?= e($safeSpaceUrl . '?page=my-recordings') ?>">My sessions</a>
          <a class="sp-button sp-button--soft" href="<?= e($safeSpaceUrl . '?page=record') ?>">New session</a>
        <?php endif; ?>
      </div></section>

      <section class="sp-card danger-zone" data-sp-reveal><div class="sp-card__body">
        <h2 class="h5">Delete my account</h2>
        <p class="small text-muted">Your account and personal data are deleted permanently.</p>
        <form method="post" action="<?= e(url('account-delete')) ?>" novalidate data-validate data-confirm="Delete your Saha+ account permanently?">
          <?= csrf_field() ?>
          <div class="sp-field"><label for="delete_password">Confirm with your password</label>
            <input class="sp-input<?= invalid('delete_password') ?>" id="delete_password" name="password" type="password" autocomplete="current-password" required data-rule="required" aria-describedby="delete_password-error">
            <span class="field-error" id="delete_password-error"><?= e(error_for('delete_password')) ?></span></div>
          <button class="sp-button sp-button--danger" type="submit">Delete my account</button>
        </form>
      </div></section>
    </div>
  </div>
</div>
