<div class="container-fluid px-3 px-lg-5 py-5">
    <section class="sp-empty" data-sp-reveal>
        <span class="sp-empty__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M12 21V9M12 14C5 15 3 11 4 6c5 0 8 2 8 8Zm0-5c0-5 3-7 8-7 0 5-3 8-8 8Z"/></svg>
        </span>
        <h3><?= htmlspecialchars((string) $title, ENT_QUOTES, 'UTF-8') ?> is taking shape.</h3>
        <p>This module is being built by another team member and will be connected soon.</p>
        <a class="sp-button sp-button--primary" href="<?= htmlspecialchars(base_url('index.php?page=dashboard'), ENT_QUOTES, 'UTF-8') ?>">Back to the Health Tracker</a>
    </section>
</div>
