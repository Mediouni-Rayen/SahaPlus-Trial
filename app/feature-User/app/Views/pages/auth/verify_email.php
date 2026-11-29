<?php /** @var string $email */ ?>
<span class="sp-pill">One last step</span>
<h1 class="h2 mt-3">Confirm your e-mail</h1>
<p class="text-muted">Enter the 6-digit code we sent to <strong><?= e($email) ?></strong>. It is valid for <?= (int)$codeTtl ?> minutes.</p>

<form method="post" action="<?= e(url('verify-email', ['email' => $email])) ?>" novalidate data-validate>
  <?= csrf_field() ?>
  <div class="sp-field">
    <label for="code">Confirmation code</label>
    <input class="sp-input code-input<?= invalid('code') ?>" id="code" name="code" inputmode="numeric" autocomplete="one-time-code"
           maxlength="6" required data-rule="code" placeholder="••••••" aria-describedby="code-error">
    <span class="field-error" id="code-error"><?= e(error_for('code')) ?></span>
  </div>
  <button class="sp-button sp-button--primary w-100" type="submit">Confirm my e-mail</button>
</form>
<form method="post" action="<?= e(url('resend-verification')) ?>" class="mt-3 text-center">
  <?= csrf_field() ?><input type="hidden" name="email" value="<?= e($email) ?>">
  <button class="btn btn-link p-0" type="submit">I didn't receive the code – send a new one</button>
</form>
