<?php $tab = 'change-password'; ?>
<div class="container-fluid px-3 px-lg-5 py-4 py-lg-5">
  <header class="sp-page-header" data-sp-reveal><div class="sp-page-header__copy"><h1>Change my password</h1><p>You will receive an e-mail confirming the change.</p></div></header>
  <?php require __DIR__ . '/../../partials/account_nav.php'; ?>
  <section class="sp-card form-card mt-3" data-sp-reveal><div class="sp-card__body">
    <form method="post" action="<?= e(url('change-password')) ?>" novalidate data-validate>
      <?= csrf_field() ?>
      <div class="sp-field"><label for="current_password">Current password</label>
        <div class="password-wrap"><input class="sp-input<?= invalid('current_password') ?>" id="current_password" name="current_password" type="password" autocomplete="current-password" required data-rule="required" aria-describedby="current_password-error">
        <button type="button" class="password-toggle" data-toggle-password="current_password" aria-label="Show password">Show</button></div>
        <span class="field-error" id="current_password-error"><?= e(error_for('current_password')) ?></span></div>
      <div class="sp-field"><label for="password">New password</label>
        <div class="password-wrap"><input class="sp-input<?= invalid('password') ?>" id="password" name="password" type="password" autocomplete="new-password" required maxlength="72" data-rule="password" aria-describedby="password-error">
        <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password">Show</button></div>
        <span class="field-error" id="password-error"><?= e(error_for('password')) ?></span></div>
      <div class="sp-field"><label for="password_confirm">Confirm the new password</label>
        <input class="sp-input<?= invalid('password_confirm') ?>" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required maxlength="72" data-rule="match:password" aria-describedby="password_confirm-error">
        <span class="field-error" id="password_confirm-error"><?= e(error_for('password_confirm')) ?></span></div>
      <?php $for = 'password'; require __DIR__ . '/../../partials/password_rules.php'; ?>
      <button class="sp-button sp-button--primary mt-2" type="submit">Change my password</button>
    </form>
  </div></section>
</div>
