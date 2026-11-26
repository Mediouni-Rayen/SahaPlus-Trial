<span class="sp-pill">Account recovery</span>
<h1 class="h2 mt-3">Forgot your password?</h1>
<p class="text-muted">We'll send you a 6-digit code to choose a new password.</p>

<form method="post" action="<?= e(url('forgot-password')) ?>" novalidate data-validate data-recaptcha="forgot">
  <?= csrf_field() ?>
  <div class="sp-field">
    <label for="email">E-mail of your account</label>
    <input class="sp-input<?= invalid('email') ?>" id="email" name="email" type="email" value="<?= e(old('email')) ?>"
           autocomplete="email" required maxlength="190" data-rule="email" aria-describedby="email-error">
    <span class="field-error" id="email-error"><?= e(error_for('email')) ?></span>
  </div>
  <fieldset class="sp-field">
    <legend class="form-label">Receive the code by</legend>
    <div class="channel-choice">
      <label class="channel-option"><input type="radio" name="channel" value="email" <?= old('channel', 'email') === 'email' ? 'checked' : '' ?>>
        <span><strong>E-mail</strong><small>Sent to your inbox</small></span></label>
      <?php if ($smsReady): ?>
      <label class="channel-option"><input type="radio" name="channel" value="sms" <?= old('channel') === 'sms' ? 'checked' : '' ?>>
        <span><strong>SMS</strong><small>To your verified phone</small></span></label>
      <?php endif; ?>
    </div>
    <span class="field-error" id="channel-error"><?= e(error_for('channel')) ?></span>
  </fieldset>
  <button class="sp-button sp-button--primary w-100" type="submit">Send me a code</button>
</form>
<p class="mt-4 mb-0 text-center"><a href="<?= e(url('login')) ?>">← Back to log in</a></p>
