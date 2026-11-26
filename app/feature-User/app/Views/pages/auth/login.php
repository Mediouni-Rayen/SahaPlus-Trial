<span class="sp-pill">Welcome back</span>
<h1 class="h2 mt-3">Log in to Saha+</h1>
<p class="text-muted">Access your account, recordings and appointments.</p>

<form method="post" action="<?= e(url('login')) ?>" novalidate data-validate data-recaptcha="login">
  <?= csrf_field() ?>
  <div class="sp-field">
    <label for="email">E-mail</label>
    <input class="sp-input<?= invalid('email') ?>" id="email" name="email" type="email" value="<?= e(old('email')) ?>"
           autocomplete="email" required maxlength="190" data-rule="email" aria-describedby="email-error">
    <span class="field-error" id="email-error"><?= e(error_for('email')) ?></span>
  </div>
  <div class="sp-field">
    <div class="d-flex justify-content-between align-items-baseline">
      <label for="password">Password</label>
      <a class="small" href="<?= e(url('forgot-password')) ?>">Forgot password?</a>
    </div>
    <div class="password-wrap">
      <input class="sp-input<?= invalid('password') ?>" id="password" name="password" type="password"
             autocomplete="current-password" required maxlength="72" data-rule="required" aria-describedby="password-error">
      <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password">Show</button>
    </div>
    <span class="field-error" id="password-error"><?= e(error_for('password')) ?></span>
  </div>
  <button class="sp-button sp-button--primary w-100" type="submit">Log in</button>
</form>

<div class="auth-divider"><span>or</span></div>
<a class="sp-button sp-button--outline w-100 face-button" href="<?= e(url('face-login')) ?>">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3"/><circle cx="9" cy="10" r=".8"/><circle cx="15" cy="10" r=".8"/><path d="M9.5 15c1.4 1 3.6 1 5 0M12 10v3"/></svg>
  Log in with my face
</a>
<p class="mt-4 mb-0 text-center">No account yet? <a href="<?= e(url('register')) ?>">Create one</a></p>
