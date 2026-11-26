<?php /** @var string $email */ ?>
<span class="sp-pill">Account recovery</span>
<h1 class="h2 mt-3">Choose a new password</h1>
<p class="text-muted">Enter the code you received for <strong><?= e($email) ?></strong>, then your new password.</p>

<form method="post" action="<?= e(url('reset-password', ['email' => $email])) ?>" novalidate data-validate>
  <?= csrf_field() ?>
  <div class="sp-field">
    <label for="code">6-digit code</label>
    <input class="sp-input code-input<?= invalid('code') ?>" id="code" name="code" inputmode="numeric" autocomplete="one-time-code"
           maxlength="6" required data-rule="code" placeholder="••••••" aria-describedby="code-error">
    <span class="field-error" id="code-error"><?= e(error_for('code')) ?></span>
  </div>
  <div class="sp-field">
    <label for="password">New password</label>
    <div class="password-wrap">
      <input class="sp-input<?= invalid('password') ?>" id="password" name="password" type="password" autocomplete="new-password"
             required maxlength="72" data-rule="password" aria-describedby="password-error">
      <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password">Show</button>
    </div>
    <span class="field-error" id="password-error"><?= e(error_for('password')) ?></span>
  </div>
  <div class="sp-field">
    <label for="password_confirm">Confirm the new password</label>
    <input class="sp-input<?= invalid('password_confirm') ?>" id="password_confirm" name="password_confirm" type="password"
           autocomplete="new-password" required maxlength="72" data-rule="match:password" aria-describedby="password_confirm-error">
    <span class="field-error" id="password_confirm-error"><?= e(error_for('password_confirm')) ?></span>
  </div>
  <?php $for = 'password'; require __DIR__ . '/../../partials/password_rules.php'; ?>
  <button class="sp-button sp-button--primary w-100 mt-2" type="submit">Save my new password</button>
</form>
<p class="mt-4 mb-0 text-center"><a href="<?= e(url('forgot-password')) ?>">Send a new code</a> · <a href="<?= e(url('login')) ?>">Log in</a></p>
