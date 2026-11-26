<?php
/** @var list<User> $users @var array<string, string> $filters @var int $total @var int $page @var int $pages */
$sortLink = function (string $column, string $label) use ($filters): string {
    $active = $filters['sort'] === $column;
    $dir = $active && $filters['dir'] === 'asc' ? 'desc' : 'asc';
    $arrow = $active ? ($filters['dir'] === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a class="sort-link' . ($active ? ' is-active' : '') . '" href="' . e(url('admin-users', ['sort' => $column, 'dir' => $dir] + array_filter($filters))) . '">' . e($label) . $arrow . '</a>';
};
$query = array_filter($filters);
?>
<div class="admin-page-head"><div><h1 class="h3 mb-1">Users</h1><p class="text-muted mb-0"><?= $total ?> account<?= $total > 1 ? 's' : '' ?> found</p></div>
  <div class="d-flex gap-2"><a class="sp-button sp-button--soft" href="<?= e(url('admin-users-export', $query)) ?>">Export CSV</a>
  <a class="sp-button sp-button--primary" href="<?= e(url('admin-user-create')) ?>">+ Add a user</a></div></div>

<form class="admin-card filter-bar" method="get" action="<?= e(module_path() . '/index.php') ?>" role="search">
  <input type="hidden" name="page" value="admin-users">
  <div class="filter-bar__search"><label class="visually-hidden" for="q">Search</label>
    <input class="sp-input" id="q" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="Search a name, e-mail or phone…" maxlength="100"></div>
  <label class="visually-hidden" for="role">Role</label>
  <select class="sp-select" id="role" name="role" data-autosubmit><option value="">All roles</option>
    <?php foreach (User::ROLE_LABELS as $key => $label): ?><option value="<?= e($key) ?>"<?= $filters['role'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
  <label class="visually-hidden" for="status">Status</label>
  <select class="sp-select" id="status" name="status" data-autosubmit><option value="">All statuses</option>
    <?php foreach (User::STATUS_LABELS as $key => $label): ?><option value="<?= e($key) ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
  <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>"><input type="hidden" name="dir" value="<?= e($filters['dir']) ?>">
  <button class="sp-button sp-button--primary" type="submit">Filter</button>
  <?php if ($filters['q'] !== '' || $filters['role'] !== '' || $filters['status'] !== ''): ?><a class="sp-button sp-button--soft" href="<?= e(url('admin-users')) ?>">Reset</a><?php endif; ?>
</form>

<section class="admin-card p-0">
  <?php if (!$users): ?><p class="p-4 mb-0 text-muted">No user matches these filters.</p><?php else: ?>
  <div class="table-responsive"><table class="table align-middle mb-0 users-table">
    <thead><tr><th><?= $sortLink('last_name', 'Name') ?></th><th><?= $sortLink('email', 'E-mail') ?></th>      <th><?= $sortLink('role', 'Role') ?></th><th><?= $sortLink('status', 'Status') ?></th><th><?= $sortLink('last_login_at', 'Last login') ?></th>
      <th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td class="text-nowrap"><a class="user-cell" href="<?= e(url('admin-user-show', ['id' => $u->getId()])) ?>"><span class="avatar avatar--sm" aria-hidden="true"><?= e($u->getInitials()) ?></span><span><?= e($u->getFullName()) ?><?= $u->hasFace() ? ' <small title="Face login enabled">🙂</small>' : '' ?></span></a></td>
        <td class="text-nowrap"><?= e($u->getEmail()) ?><?= $u->getEmailVerifiedAt() ? '' : ' <span class="sp-badge sp-badge--warn" title="E-mail not verified">!</span>' ?></td>
        <td><span class="role-badge role-badge--<?= e($u->getRole()) ?>"><?= e($u->getRoleLabel()) ?></span></td>
        <td><span class="status-badge status-badge--<?= e($u->getStatus()) ?>" title="<?= e($u->getStatusLabel()) ?>"><?= e(ucfirst($u->getStatus())) ?></span></td>
        <td class="text-nowrap small"><?= e(format_date($u->getLastLoginAt(), true)) ?></td>
        <td class="text-end text-nowrap">
          <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin-user-edit', ['id' => $u->getId()])) ?>">Edit</a>
          <?php if ($u->getId() !== $authUser->getId()): ?>
          <form class="d-inline" method="post" action="<?= e(url('admin-user-block', ['id' => $u->getId()])) ?>"><?= csrf_field() ?>
            <button class="btn btn-sm btn-outline-<?= $u->getStatus() === 'blocked' ? 'success' : 'warning' ?>" type="submit"><?= $u->getStatus() === 'blocked' ? 'Unblock' : 'Block' ?></button></form>
          <form class="d-inline" method="post" action="<?= e(url('admin-user-delete', ['id' => $u->getId()])) ?>" data-confirm="Delete <?= e($u->getFullName()) ?> permanently?"><?= csrf_field() ?>
            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>

<?php if ($pages > 1): ?>
<nav class="mt-3" aria-label="Pages"><ul class="pagination justify-content-center">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <li class="page-item<?= $i === $page ? ' active' : '' ?>"><a class="page-link" href="<?= e(url('admin-users', ['p' => $i] + $query)) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a></li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>
