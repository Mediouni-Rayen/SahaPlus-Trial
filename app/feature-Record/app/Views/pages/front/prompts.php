<?php
declare(strict_types=1);
/**
 * Front Office: Guided prompts directory + custom patient prompts CRUD (`reflection_prompt`).
 * @var list<ReflectionPrompt> $prompts
 * @var ?ReflectionPrompt $editPrompt
 * @var array{q: string, category: string, sort: string} $filters
 * @var int $meId @var string $csrf
 */
?>
<header class="sp-page-header mb-4" data-sp-reveal>
  <div class="sp-page-header__copy">
    <p class="sp-eyebrow">Mental Health SafeSpace</p>
    <h1>Guided reflection prompts</h1>
    <p>Pick a guided prompt to start recording, or create your own personal reflection topics.</p>
  </div>
  <a class="sp-button sp-button--primary" href="<?= e(base_url('index.php?page=record')) ?>">● Open recorder</a>
</header>

<div class="row g-4">
  <div class="col-lg-8">
    <form class="sp-card mb-4" method="get" action="<?= e(base_url('index.php')) ?>" data-sp-reveal>
      <div class="sp-card__body">
        <input type="hidden" name="page" value="my-prompts">
        <div class="row g-2 align-items-end">
          <div class="col-md-5">
            <label class="form-label small fw-semibold" for="pq">Search prompts</label>
            <input class="sp-input" id="pq" name="q" maxlength="80" value="<?= e($filters['q']) ?>" placeholder="Keyword in title or question">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold" for="pcat">Category</label>
            <select class="sp-input" id="pcat" name="category">
              <option value="">All categories</option>
              <?php foreach (ReflectionPrompt::CATEGORIES as $k => $v): ?>
                <option value="<?= e($k) ?>" <?= $filters['category'] === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-semibold" for="psort">Sort</label>
            <select class="sp-input" id="psort" name="sort">
              <option value="popular" <?= $filters['sort'] === 'popular' ? 'selected' : '' ?>>Most used</option>
              <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
              <option value="title" <?= $filters['sort'] === 'title' ? 'selected' : '' ?>>Title (A–Z)</option>
              <option value="duration" <?= $filters['sort'] === 'duration' ? 'selected' : '' ?>>Shortest</option>
            </select>
          </div>
          <div class="col-md-2 d-flex gap-2">
            <button class="sp-button sp-button--primary" type="submit">Apply</button>
          </div>
        </div>
      </div>
    </form>

    <?php if ($prompts === []): ?>
      <p class="sp-empty">No prompts match your search.</p>
    <?php else: ?>
      <div class="ss-prompt-grid">
        <?php foreach ($prompts as $p): ?>
          <?php $isMine = $p->getCreatedBy() === $meId; ?>
          <article class="sp-card" data-sp-reveal><div class="sp-card__body">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <span class="ss-tag-pill"><?= e($p->getCategoryLabel()) ?></span>
              <small class="text-muted"><?= e($p->getModeLabel()) ?> · <?= e($p->getSuggestedLabel()) ?> · Used <?= (int)$p->getUsageCount() ?>×</small>
            </div>
            <h2 class="h5 mb-1"><?= e($p->getTitle()) ?></h2>
            <p class="small text-muted mb-3"><?= e($p->getQuestion()) ?></p>
            <div class="d-flex flex-wrap gap-2">
              <a class="sp-button sp-button--primary sp-button--sm"
                 href="<?= e(base_url('index.php?page=record&prompt_id=' . $p->getId())) ?>">Use in recorder →</a>
              <?php if ($isMine): ?>
                <a class="sp-button sp-button--soft sp-button--sm"
                   href="<?= e(base_url('index.php?page=my-prompts&edit=' . $p->getId())) ?>">Edit</a>
                <form method="post" action="<?= e(base_url('index.php?page=my-prompt-delete')) ?>" data-confirm="Delete this personal prompt?">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int)$p->getId() ?>">
                  <button class="sp-button ss-danger sp-button--sm" type="submit">Delete</button>
                </form>
              <?php endif; ?>
            </div>
          </div></article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-4">
    <section class="sp-card" data-sp-reveal><div class="sp-card__body">
      <h2 class="h4 mb-1"><?= $editPrompt !== null ? 'Edit my prompt' : 'Create a personal prompt' ?></h2>
      <p class="small text-muted mb-3">Save a custom topic you can reuse before recording.</p>
      <form method="post" action="<?= e(base_url('index.php?page=my-prompt-save')) ?>" novalidate data-validate-prompt>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="id" value="<?= $editPrompt !== null ? (int)$editPrompt->getId() : 0 ?>">
        <div class="mb-2">
          <label class="form-label small" for="pr_title">Title *</label>
          <input class="sp-input" id="pr_title" name="title" required minlength="3" maxlength="80"
                 value="<?= e($editPrompt?->getTitle() ?? '') ?>" placeholder="e.g. Sunday reset">
          <span class="field-error" data-error-for="title"></span>
        </div>
        <div class="mb-2">
          <label class="form-label small" for="pr_question">Guiding question *</label>
          <textarea class="sp-input" id="pr_question" name="question" rows="3" required minlength="8" maxlength="200"
                    placeholder="What question helps you open up?"><?= e($editPrompt?->getQuestion() ?? '') ?></textarea>
          <span class="field-error" data-error-for="question"></span>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small" for="pr_cat">Category</label>
            <select class="sp-input" id="pr_cat" name="category">
              <?php foreach (ReflectionPrompt::CATEGORIES as $k => $v): ?>
                <option value="<?= e($k) ?>" <?= ($editPrompt?->getCategory() ?? 'general') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label small" for="pr_mode">Mode</label>
            <select class="sp-input" id="pr_mode" name="recommended_mode">
              <?php foreach (Recording::MODES as $k => $v): ?>
                <option value="<?= e($k) ?>" <?= ($editPrompt?->getRecommendedMode() ?? 'video') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label small" for="pr_sec">Suggested duration (30–180 s)</label>
            <input class="sp-input" type="number" id="pr_sec" name="suggested_seconds" min="30" max="180" step="10"
                   value="<?= $editPrompt !== null ? (int)$editPrompt->getSuggestedSeconds() : 120 ?>">
            <span class="field-error" data-error-for="suggested_seconds"></span>
          </div>
        </div>
        <div class="d-flex gap-2">
          <button class="sp-button sp-button--primary" type="submit"><?= $editPrompt !== null ? 'Save changes' : 'Create prompt' ?></button>
          <?php if ($editPrompt !== null): ?>
            <a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=my-prompts')) ?>">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div></section>
  </div>
</div>
