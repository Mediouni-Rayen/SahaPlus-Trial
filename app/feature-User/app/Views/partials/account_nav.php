<?php /** Tabs of the "My account" pages. */ $tab = $tab ?? ''; ?>
<nav class="account-nav" aria-label="My account">
  <?php foreach (['profile' => 'Overview', 'profile-edit' => 'Edit profile', 'change-password' => 'Password', 'verify-phone' => 'Phone', 'face-enroll' => 'Face login'] as $key => $label): ?>
    <a class="account-nav__item<?= $tab === $key ? ' is-active' : '' ?>" href="<?= e(url($key)) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
  <?php if ($canBackOffice): ?><a class="account-nav__item account-nav__item--admin" href="<?= e(url('admin-dashboard')) ?>">Back Office ↗</a><?php endif; ?>
  <form method="post" action="<?= e(url('logout')) ?>" class="ms-auto"><?= csrf_field() ?><button class="sp-button sp-button--outline" type="submit">Log out</button></form>
</nav>
