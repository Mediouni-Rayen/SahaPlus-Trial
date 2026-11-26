<header class="admin-topbar">
  <a href="<?= e(url('admin-dashboard')) ?>" class="text-decoration-none fw-semibold">Saha+ · Administration</a>
  <?php if ($authUser !== null): ?>
  <div class="d-flex align-items-center gap-3">
    <a class="admin-user" href="<?= e(url('profile')) ?>" title="My account">
      <span class="avatar avatar--sm" aria-hidden="true"><?= e($authUser->getInitials()) ?></span>
      <span class="d-none d-sm-inline"><?= e($authUser->getFullName()) ?></span>
    </a>
    <form method="post" action="<?= e(url('logout')) ?>" class="m-0"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit">Log out</button></form>
  </div>
  <?php endif; ?>
</header>
