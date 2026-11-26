<?php
/** Back Office: shared admin partials (head, sidebar, footer, scripts) + this module's header. */
$shared = __DIR__ . '/../../../../shared/app/Views/partials/back';
$adminMenu = [
    'OVERVIEW' => ['admin-dashboard' => 'Dashboard'],
    'ACCOUNTS' => ['admin-users' => 'Users', 'admin-user-create' => 'Add a user'],
];
// index.php of this module sends admins back to the dashboard -> "Open the site" goes to the Saha+ home page instead
$siteUrl = url('coming-soon', ['module' => 'home']);
?><!doctype html>
<html lang="en"><head><?php require $shared . '/head.php'; ?></head><body class="sp-bg admin-body">
<?php require $shared . '/sidebar.php'; ?>
<div class="main-wrapper"><main class="main-content">
<?php require __DIR__ . '/../partials/admin_header.php'; ?>
<div class="sp-content"><?= $content ?></div>
<?php require $shared . '/footer.php'; ?></main></div>
<?php require $shared . '/scripts.php'; ?>
</body></html>
