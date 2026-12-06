<?php
/**
 * Navigation of the Medical Map Front Office + who is logged in.
 * The accounts are the shared Saha+ accounts (User module).
 * @var ?array $currentUser  ['id', 'first_name', 'last_name', 'email', 'role'] or null
 */
$route = (string)($_GET['page'] ?? 'map');
$tabs = [
    'map' => ['Map', base_url('index.php?page=map')],
    'specialties' => ['Specialties', base_url('index.php?page=specialties')],
    'my-proposals' => ['My proposals', base_url('index.php?page=my-proposals')],
];
$activeTab = match (true) {
    str_starts_with($route, 'propose') || $route === 'my-proposals' => 'my-proposals',
    $route === 'specialties' || $route === 'specialty' => 'specialties',
    default => 'map',
};
?>
<nav class="medmap-nav container-fluid px-3 px-lg-5 pt-3" aria-label="Medical Map">
  <div class="medmap-nav__tabs">
    <?php foreach ($tabs as $key => [$label, $url]): ?>
      <a class="medmap-nav__tab<?= $activeTab === $key ? ' is-active' : '' ?>" href="<?= e($url) ?>" <?= $activeTab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="medmap-nav__account">
    <?php if ($currentUser === null): ?>
      <span class="text-muted small">Log in to propose a missing facility.</span>
      <a class="sp-button sp-button--outline" href="<?= e(base_url('index.php?page=my-proposals')) ?>">Log in</a>
    <?php else: ?>
      <span class="small">Hello <strong><?= e($currentUser['first_name']) ?></strong></span>
      <a class="sp-button sp-button--primary" href="<?= e(base_url('index.php?page=propose-facility')) ?>">+ Propose a facility</a>
      <?php if ($currentUser['role'] === 'admin'): ?>
        <a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=dashboard')) ?>">Back Office</a>
      <?php endif; ?>
      <a class="sp-button sp-button--outline" href="<?= e(saha_user_url('profile')) ?>">My account</a>
    <?php endif; ?>
  </div>
</nav>
