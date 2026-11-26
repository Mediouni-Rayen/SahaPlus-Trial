<?php /** @var list<string> $bloodTypes */ ?>
<span class="sp-pill">Join Saha+</span>
<h1 class="h2 mt-3">Create your account</h1>
<p class="text-muted">Fields marked <span class="req">*</span> are required.</p>

<form method="post" action="<?= e(url('register')) ?>" novalidate data-validate data-recaptcha="register">
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-sm-6 sp-field">
      <label for="first_name">First name <span class="req">*</span></label>
      <input class="sp-input<?= invalid('first_name') ?>" id="first_name" name="first_name" value="<?= e(old('first_name')) ?>"
             autocomplete="given-name" required maxlength="50" data-rule="name" aria-describedby="first_name-error">
      <span class="field-error" id="first_name-error"><?= e(error_for('first_name')) ?></span>
    </div>
    <div class="col-sm-6 sp-field">
      <label for="last_name">Last name <span class="req">*</span></label>
      <input class="sp-input<?= invalid('last_name') ?>" id="last_name" name="last_name" value="<?= e(old('last_name')) ?>"
             autocomplete="family-name" required maxlength="50" data-rule="name" aria-describedby="last_name-error">
      <span class="field-error" id="last_name-error"><?= e(error_for('last_name')) ?></span>
    </div>
  </div>
  <div class="sp-field">
    <label for="email">E-mail <span class="req">*</span></label>
    <input class="sp-input<?= invalid('email') ?>" id="email" name="email" type="email" value="<?= e(old('email')) ?>"
           autocomplete="email" required maxlength="190" data-rule="email" aria-describedby="email-error">
    <span class="field-error" id="email-error"><?= e(error_for('email')) ?></span>
  </div>
  <div class="row g-3">
    <div class="col-sm-6 sp-field">
      <label for="phone">Mobile phone</label>
      <div class="phone-wrap"><span class="phone-prefix">+216</span>
        <input class="sp-input<?= invalid('phone') ?>" id="phone" name="phone" type="tel" value="<?= e(old('phone')) ?>"
               autocomplete="tel-national" inputmode="numeric" maxlength="16" placeholder="20 123 456" data-rule="phone" aria-describedby="phone-error"></div>
      <span class="field-error" id="phone-error"><?= e(error_for('phone')) ?></span>
    </div>
    <div class="col-sm-6 sp-field">
      <label for="birth_date">Birth date</label>
      <input class="sp-input<?= invalid('birth_date') ?>" id="birth_date" name="birth_date" type="date" value="<?= e(old('birth_date')) ?>"
             max="<?= date('Y-m-d', strtotime('-13 years')) ?>" data-rule="birth" aria-describedby="birth_date-error">
      <span class="field-error" id="birth_date-error"><?= e(error_for('birth_date')) ?></span>
    </div>
  </div>
  <div class="sp-field">
    <label for="blood_type">Blood type</label>
    <select class="sp-select<?= invalid('blood_type') ?>" id="blood_type" name="blood_type">
      <option value="">I don't know</option>
      <?php foreach ($bloodTypes as $type): ?><option<?= old('blood_type') === $type ? ' selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?>
    </select>
    <span class="field-error" id="blood_type-error"><?= e(error_for('blood_type')) ?></span>
  </div>
  <div class="row g-3">
    <div class="col-sm-6 sp-field">
      <label for="password">Password <span class="req">*</span></label>
      <div class="password-wrap">
        <input class="sp-input<?= invalid('password') ?>" id="password" name="password" type="password" autocomplete="new-password"
               required maxlength="72" data-rule="password" aria-describedby="password-error">
        <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password">Show</button>
      </div>
      <span class="field-error" id="password-error"><?= e(error_for('password')) ?></span>
    </div>
    <div class="col-sm-6 sp-field">
      <label for="password_confirm">Confirm password <span class="req">*</span></label>
      <input class="sp-input<?= invalid('password_confirm') ?>" id="password_confirm" name="password_confirm" type="password"
             autocomplete="new-password" required maxlength="72" data-rule="match:password" aria-describedby="password_confirm-error">
      <span class="field-error" id="password_confirm-error"><?= e(error_for('password_confirm')) ?></span>
    </div>
  </div>
  <?php $for = 'password'; require __DIR__ . '/../../partials/password_rules.php'; ?>
  <div class="form-check my-3">
    <input class="form-check-input<?= invalid('terms') ?>" type="checkbox" id="terms" name="terms" value="1" required data-rule="checked" aria-describedby="terms-error">
    <label class="form-check-label" for="terms">I understand Saha+ is educational and does not replace a doctor, and I accept the terms of use.</label>
    <span class="field-error d-block" id="terms-error"><?= e(error_for('terms')) ?></span>
  </div>
  <button class="sp-button sp-button--primary w-100" type="submit">Create my account</button>
</form>
<p class="mt-4 mb-0 text-center">Already registered? <a href="<?= e(url('login')) ?>">Log in</a></p>
