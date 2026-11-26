<?php /** @var User $user */ $tab = 'verify-phone'; ?>
<div class="container-fluid px-3 px-lg-5 py-4 py-lg-5">
  <header class="sp-page-header" data-sp-reveal><div class="sp-page-header__copy"><h1>My phone number</h1><p>A verified phone lets you reset your password by SMS.</p></div></header>
  <?php require __DIR__ . '/../../partials/account_nav.php'; ?>
  <section class="sp-card form-card mt-3" data-sp-reveal><div class="sp-card__body">
    <p class="h5 mb-1"><?= e(phone_display($user->getPhone())) ?></p>
    <?php if ($user->getPhoneVerifiedAt()): ?>
      <p class="mb-0"><span class="sp-badge sp-badge--info">Verified</span> on <?= e(format_date($user->getPhoneVerifiedAt(), true)) ?>. <a href="<?= e(url('profile-edit')) ?>">Change number</a></p>
    <?php elseif (!$smsReady): ?>
      <div class="sp-alert"><span aria-hidden="true">i</span><div>SMS verification is not available yet on this server. Your number is saved and will be verifiable as soon as the SMS service is enabled.</div></div>
    <?php else: ?>
      <p class="text-muted">Step 1 – receive a code by SMS. Step 2 – type it below.</p>
      <form method="post" action="<?= e(url('send-phone-code')) ?>" class="mb-4"><?= csrf_field() ?>
        <button class="sp-button sp-button--outline" type="submit">Send me a code by SMS</button></form>
      <form method="post" action="<?= e(url('verify-phone')) ?>" novalidate data-validate><?= csrf_field() ?>
        <div class="sp-field"><label for="code">6-digit code</label>
          <input class="sp-input code-input<?= invalid('code') ?>" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required data-rule="code" placeholder="••••••" aria-describedby="code-error">
          <span class="field-error" id="code-error"><?= e(error_for('code')) ?></span></div>
        <button class="sp-button sp-button--primary" type="submit">Verify my phone</button>
      </form>
    <?php endif; ?>
  </div></section>
</div>
