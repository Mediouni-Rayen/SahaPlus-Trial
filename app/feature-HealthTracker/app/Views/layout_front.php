<?php
/** Standalone Front Office shell; intentionally has no dependency on app/shared. */
require __DIR__ . '/partials/head.php';
?>
<body class="ht-body">
    <div class="ht-shell">
        <aside class="ht-sidebar">
            <a class="ht-brand" href="<?= ht_e(base_url('index.php')) ?>">Saha<span>+</span></a>
            <p class="ht-nav-label">HEALTH SPACE</p>
            <nav class="ht-nav" aria-label="Main navigation">
                <a href="<?= ht_e(base_url('index.php?page=dashboard')) ?>" class="<?= ($currentPage ?? '') === 'health-dashboard' ? 'active' : '' ?>">Dashboard</a>
                <a href="<?= ht_e(base_url('index.php?page=health-records')) ?>">Health records</a>
                <a href="<?= ht_e(base_url('index.php?page=treatment-schedule')) ?>">Treatment schedule</a>
                <a href="<?= ht_e(base_url('index.php?page=admin-health')) ?>">Administration</a>
            </nav>
            <p class="ht-sidebar-note">Your health, organized.</p>
        </aside>
        <main class="ht-main">
            <header class="ht-topbar"><span>Personal health space</span><span class="ht-user">My account</span></header>
            <?php if (!empty($flash)): ?>
                <div class="ht-flash ht-flash-<?= ht_e($flash['type'] ?? 'info') ?>"><?= ht_e($flash['message'] ?? '') ?></div>
            <?php endif; ?>
            <?= $content ?>
            <footer class="ht-footer">Saha+ · Personal Health Tracker</footer>
        </main>
    </div>
    <?php require __DIR__ . '/partials/scripts.php'; ?>
</body>
</html>
