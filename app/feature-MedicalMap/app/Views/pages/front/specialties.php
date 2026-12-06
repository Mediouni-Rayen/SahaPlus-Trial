<?php
/** @var list<Specialty> $specialties   each one with the number of public facilities offering it */
/** @var array{text: string, category: string} $filters */
$byCategory = [];
foreach ($specialties as $specialty) {
    $byCategory[$specialty->getCategory()][] = $specialty;
}
$filtered = $filters['text'] !== '' || $filters['category'] !== '';
?>
<div class="container-fluid px-3 px-lg-5 py-4 medmap">
  <header class="sp-page-header" data-sp-reveal>
    <div class="sp-page-header__copy">
      <p class="medmap-eyebrow">Specialties</p>
      <h1>What care do you need?</h1>
      <p>Choose a specialty to see the facilities that offer it, everywhere in Tunisia.</p>
    </div>
  </header>

  <form class="sp-card mb-2" method="get" action="<?= e(base_url('index.php')) ?>">
    <div class="sp-card__body">
      <input type="hidden" name="page" value="specialties">
      <div class="row g-3 align-items-end">
        <div class="col-md-5 sp-field">
          <label for="q">Search</label>
          <input class="sp-input" id="q" name="q" type="search" maxlength="60" value="<?= e($filters['text']) ?>" placeholder="e.g. heart, eyes, Cardiology">
        </div>
        <div class="col-md-4 sp-field">
          <label for="category">Category</label>
          <select class="sp-select" id="category" name="category">
            <option value="">All categories</option>
            <?php foreach (Specialty::CATEGORIES as $value => $label): ?>
              <option value="<?= e($value) ?>" <?= $filters['category'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button class="sp-button sp-button--primary" type="submit">Search</button>
          <?php if ($filtered): ?><a class="sp-button sp-button--outline" href="<?= e(base_url('index.php?page=specialties')) ?>">Reset</a><?php endif; ?>
        </div>
      </div>
    </div>
  </form>

  <?php if ($specialties === []): ?>
    <div class="sp-empty mt-4"><h2 class="h6">No specialty matches this search</h2><p class="mb-0">Try another word.</p></div>
  <?php endif; ?>
  <?php foreach (Specialty::CATEGORIES as $category => $label): ?>
    <?php if (empty($byCategory[$category])) { continue; } ?>
    <h2 class="medmap-category"><?= e($label) ?></h2>
    <div class="medmap-card-grid">
      <?php foreach ($byCategory[$category] as $specialty): ?>
        <a class="medmap-specialty-card" href="<?= e(base_url('index.php?page=specialty&id=' . $specialty->getId())) ?>">
          <strong><?= e($specialty->getName()) ?></strong>
          <small><?= e($specialty->getDescription() ?? '') ?></small>
          <span class="sp-pill align-self-start"><?= (int)$specialty->getFacilityCount() ?> facilit<?= $specialty->getFacilityCount() === 1 ? 'y' : 'ies' ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</div>
