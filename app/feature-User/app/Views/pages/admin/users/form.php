<?php
/** Add / edit form. @var ?User $user @var list<string> $bloodTypes */
$editing = $user !== null;
$val = fn (string $f, ?string $current = '') => old($f, (string)$current);
$action = $editing ? url('admin-user-edit', ['id' => $user->getId()]) : url('admin-user-create');
?>
<div class="admin-page-head"><div><h1 class="h3 mb-1"><?= $editing ? 'Edit ' . e($user->getFullName()) : 'Add a user' ?></h1>
  <p class="text-muted mb-0">Fields marked <span class="req">*</span> are required.</p></div>
  <a class="sp-button sp-button--soft" href="<?= e($editing ? url('admin-user-show', ['id' => $user->getId()]) : url('admin-users')) ?>">Cancel</a></div>

<form class="admin-card form-card" method="post" action="<?= e($action) ?>" novalidate data-validate>
  <?= csrf_field() ?>
  <h2 class="h6 text-uppercase text-muted">Identity</h2>
  <div class="row g-3">
    <div class="col-md-6 sp-field"><label for="first_name">First name <span class="req">*</span></label>
      <input class="sp-input<?= invalid('first_name') ?>" id="first_name" name="first_name" value="<?= e($val('first_name', $user?->getFirstName())) ?>" required maxlength="50" data-rule="name" aria-describedby="first_name-error">
      <span class="field-error" id="first_name-error"><?= e(error_for('first_name')) ?></span></div>
    <div class="col-md-6 sp-field"><label for="last_name">Last name <span class="req">*</span></label>
      <input class="sp-input<?= invalid('last_name') ?>" id="last_name" name="last_name" value="<?= e($val('last_name', $user?->getLastName())) ?>" required maxlength="50" data-rule="name" aria-describedby="last_name-error">
      <span class="field-error" id="last_name-error"><?= e(error_for('last_name')) ?></span></div>
    <div class="col-md-6 sp-field"><label for="email">E-mail <span class="req">*</span></label>
      <input class="sp-input<?= invalid('email') ?>" id="email" name="email" type="email" value="<?= e($val('email', $user?->getEmail())) ?>" required maxlength="190" data-rule="email" aria-describedby="email-error">
      <span class="field-error" id="email-error"><?= e(error_for('email')) ?></span></div>
    <div class="col-md-6 sp-field"><label for="phone">Mobile phone</label>
      <div class="phone-wrap"><span class="phone-prefix">+216</span>
        <input class="sp-input<?= invalid('phone') ?>" id="phone" name="phone" type="tel" inputmode="numeric" maxlength="16" placeholder="20 123 456"
               value="<?= e($val('phone', $user?->getPhone() !== null ? substr($user->getPhone(), 4) : '')) ?>" data-rule="phone" aria-describedby="phone-error"></div>
      <span class="field-error" id="phone-error"><?= e(error_for('phone')) ?></span></div>
    <div class="col-md-6 sp-field"><label for="birth_date">Birth date</label>
      <input class="sp-input<?= invalid('birth_date') ?>" id="birth_date" name="birth_date" type="date" value="<?= e($val('birth_date', $user?->getBirthDate())) ?>" max="<?= date('Y-m-d', strtotime('-13 years')) ?>" data-rule="birth" aria-describedby="birth_date-error">
      <span class="field-error" id="birth_date-error"><?= e(error_for('birth_date')) ?></span></div>
    <div class="col-md-6 sp-field"><label for="blood_type">Blood type</label>
      <select class="sp-select<?= invalid('blood_type') ?>" id="blood_type" name="blood_type"><option value="">Unknown</option>
        <?php foreach ($bloodTypes as $type): ?><option<?= $val('blood_type', $user?->getBloodType()) === $type ? ' selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select>
      <span class="field-error" id="blood_type-error"><?= e(error_for('blood_type')) ?></span></div>
  </div>

  <h2 class="h6 text-uppercase text-muted mt-3">Access</h2>
  <div class="row g-3">
    <div class="col-md-6 sp-field"><label for="role">Role <span class="req">*</span></label>
      <select class="sp-select<?= invalid('role') ?>" id="role" name="role" required data-rule="required" aria-describedby="role-error">
        <?php foreach (User::ROLE_LABELS as $key => $label): ?><option value="<?= e($key) ?>"<?= $val('role', $user?->getRole() ?? 'patient') === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
      <span class="field-error" id="role-error"><?= e(error_for('role')) ?></span>
      <span class="sp-field__hint">Patient: own account · Therapist: + SafeSpace reviews · Administrator: + Back Office</span></div>
    <?php if ($editing): ?>
    <div class="col-md-6 sp-field"><label for="status">Status <span class="req">*</span></label>
      <select class="sp-select<?= invalid('status') ?>" id="status" name="status" required data-rule="required" aria-describedby="status-error">
        <?php foreach (User::STATUS_LABELS as $key => $label): ?><option value="<?= e($key) ?>"<?= $val('status', $user->getStatus()) === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
      <span class="field-error" id="status-error"><?= e(error_for('status')) ?></span></div>
    <?php endif; ?>
  </div>

  <h2 class="h6 text-uppercase text-muted mt-3">Password</h2>
  <?php if ($editing): ?>
    <div class="sp-field"><label for="new_password">New password <small class="text-muted">(leave empty to keep the current one)</small></label>
      <input class="sp-input<?= invalid('new_password') ?>" id="new_password" name="new_password" type="password" autocomplete="new-password" maxlength="72" data-rule="password-optional" aria-describedby="new_password-error">
      <span class="field-error" id="new_password-error"><?= e(error_for('new_password')) ?></span></div>
  <?php else: ?>
    <div class="channel-choice mb-3">
      <label class="channel-option"><input type="radio" name="password_mode" value="invite" <?= old('password_mode', 'invite') === 'invite' ? 'checked' : '' ?> data-toggle-target="#manualPassword" data-toggle-show="false">
        <span><strong>Send an invitation e-mail</strong><small>The user chooses his own password (recommended)</small></span></label>
      <label class="channel-option"><input type="radio" name="password_mode" value="manual" <?= old('password_mode') === 'manual' ? 'checked' : '' ?> data-toggle-target="#manualPassword" data-toggle-show="true">
        <span><strong>Set a password now</strong><small>Account is active immediately</small></span></label>
    </div>
    <div id="manualPassword" class="sp-field"<?= old('password_mode') === 'manual' ? '' : ' hidden' ?>><label for="password">Password</label>
      <input class="sp-input<?= invalid('password') ?>" id="password" name="password" type="password" autocomplete="new-password" maxlength="72" data-rule="password-optional" aria-describedby="password-error">
      <span class="field-error" id="password-error"><?= e(error_for('password')) ?></span>
      <?php $for = 'password'; require __DIR__ . '/../../../partials/password_rules.php'; ?></div>
  <?php endif; ?>

  <div class="d-flex gap-2 mt-2"><button class="sp-button sp-button--primary" type="submit"><?= $editing ? 'Save changes' : 'Create the user' ?></button></div>
</form>
