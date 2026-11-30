<?php /** @var string $message */ ?>
<div class="container-fluid px-3 px-lg-5 py-4">
  <section class="sp-empty">
    <h1 class="h4">Not found</h1>
    <p><?= e($message) ?></p>
    <a class="sp-button sp-button--primary" href="<?= e(base_url('index.php?page=map')) ?>">Back to the map</a>
  </section>
</div>
