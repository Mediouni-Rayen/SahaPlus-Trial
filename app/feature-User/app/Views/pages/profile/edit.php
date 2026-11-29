<?php /** @var User $user @var list<string> $bloodTypes */ $tab = 'profile-edit';
$val = fn (string $f, ?string $current) => old($f, (string)$current); ?>
<div class="container-fluid px-3 px-lg-5 py-4 py-lg-5">
  <header class="sp-page-header" data-sp-reveal><div class="sp-page-header__copy"><h1>Edit my profile</h1><p>Your e-mail can only be changed by an administrator.</p></div></header>
  <?php require __DIR__ . '/../../partials/account_nav.php'; ?>
  <section class="sp-card form-card mt-3" data-sp-reveal><div class="sp-card__body">
    <form method="post" action="<?= e(url('profile-edit')) ?>" novalidate data-validate>
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-sm-6 sp-field"><label for="first_name">First name <span class="req">*</span></label>
          <input class="sp-input<?= invalid('first_name') ?>" id="first_name" name="first_name" value="<?= e($val('first_name', $user->getFirstName())) ?>" required maxlength="50" data-rule="name" aria-describedby="first_name-error">
          <span class="field-error" id="first_name-error"><?= e(error_for('first_name')) ?></span></div>
        <div class="col-sm-6 sp-field"><label for="last_name">Last name <span class="req">*</span></label>
          <input class="sp-input<?= invalid('last_name') ?>" id="last_name" name="last_name" value="<?= e($val('last_name', $user->getLastName())) ?>" required maxlength="50" data-rule="name" aria-describedby="last_name-error">
          <span class="field-error" id="last_name-error"><?= e(error_for('last_name')) ?></span></div>
        <div class="col-sm-6 sp-field"><label for="email">E-mail</label>
          <input class="sp-input" id="email" value="<?= e($user->getEmail()) ?>" disabled></div>
        <div class="col-sm-6 sp-field"><label for="phone">Mobile phone</label>
          <div class="phone-wrap"><span class="phone-prefix">+216</span>
            <input class="sp-input<?= invalid('phone') ?>" id="phone" name="phone" type="tel" inputmode="numeric" maxlength="16" placeholder="20 123 456"
                   value="<?= e($val('phone', $user->getPhone() !== null ? substr($user->getPhone(), 4) : '')) ?>" data-rule="phone" aria-describedby="phone-error"></div>
          <span class="field-error" id="phone-error"><?= e(error_for('phone')) ?></span></div>
        <div class="col-sm-6 sp-field"><label for="birth_date">Birth date</label>
          <input class="sp-input<?= invalid('birth_date') ?>" id="birth_date" name="birth_date" type="date" value="<?= e($val('birth_date', $user->getBirthDate())) ?>" max="<?= date('Y-m-d', strtotime('-13 years')) ?>" data-rule="birth" aria-describedby="birth_date-error">
          <span class="field-error" id="birth_date-error"><?= e(error_for('birth_date')) ?></span></div>
        <div class="col-sm-6 sp-field"><label for="blood_type">Blood type</label>
          <select class="sp-select" id="blood_type" name="blood_type"><option value="">I don't know</option>
            <?php foreach ($bloodTypes as $type): ?><option<?= $val('blood_type', $user->getBloodType()) === $type ? ' selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="d-flex gap-2 mt-2"><button class="sp-button sp-button--primary" type="submit">Save</button><a class="sp-button sp-button--soft" href="<?= e(url('profile')) ?>">Cancel</a></div>
    </form>
  </div></section>
</div>
