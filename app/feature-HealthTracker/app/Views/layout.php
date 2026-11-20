<?php
/** Standalone Back Office shell. */
require __DIR__ . '/partials/head.php';
?>
<body class="ht-body">
    <div class="ht-admin-wrap">
        <header class="ht-admin-header">
            <a class="ht-brand" href="<?= ht_e(base_url('index.php')) ?>">Saha<span>+</span></a>
            <nav><a href="<?= ht_e(base_url('index.php')) ?>">Front Office</a><a href="<?= ht_e(base_url('index.php?page=admin-health')) ?>">Administration</a></nav>
        </header>
        <main class="ht-admin-main">
            <?php if (!empty($flash)): ?><div class="ht-flash ht-flash-<?= ht_e($flash['type'] ?? 'info') ?>"><?= ht_e($flash['message'] ?? '') ?></div><?php endif; ?>
            <h1><?= ht_e($title) ?></h1>
            <?= $content ?>
        </main>
        <footer class="ht-footer">Saha+ · Health Tracker administration</footer>
    </div>
    <?php require __DIR__ . '/partials/scripts.php'; ?>
</body>
</html>
