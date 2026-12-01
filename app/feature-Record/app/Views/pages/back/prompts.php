<?php
declare(strict_types=1);
/**
 * Back Office CRUD: Guided Reflection Prompts (`reflection_prompt`).
 * @var list<ReflectionPrompt> $prompts
 * @var ?ReflectionPrompt $editPrompt
 * @var array{q: string, category: string, active: string, sort: string} $filters
 * @var string $csrf
 */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Guided reflection prompts</h1>
    <p class="text-secondary mb-0">Create and manage guided topics shown to patients in the SafeSpace recorder.</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-8">
    <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
      <input type="hidden" name="page" value="admin-prompts">
      <div class="col-md-4"><label class="form-label small" for="ap_q">Search</label>
        <input class="form-control" id="ap_q" name="q" maxlength="80" value="<?= e($filters['q']) ?>" placeholder="Title or question"></div>
      <div class="col-md-3"><label class="form-label small" for="ap_cat">Category</label>
        <select class="form-select" id="ap_cat" name="category"><option value="">All</option>
          <?php foreach (ReflectionPrompt::CATEGORIES as $k => $v): ?><option value="<?= e($k) ?>" <?= $filters['category'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-md-2"><label class="form-label small" for="ap_act">Status</label>
        <select class="form-select" id="ap_act" name="active">
          <option value="">All</option>
          <option value="1" <?= $filters['active'] === '1' ? 'selected' : '' ?>>Active</option>
          <option value="0" <?= $filters['active'] === '0' ? 'selected' : '' ?>>Hidden</option>
        </select></div>
      <div class="col-md-3"><label class="form-label small" for="ap_sort">Sort by</label>
        <select class="form-select" id="ap_sort" name="sort">
          <option value="popular" <?= $filters['sort'] === 'popular' ? 'selected' : '' ?>>Most used</option>
          <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
          <option value="title" <?= $filters['sort'] === 'title' ? 'selected' : '' ?>>Title (A–Z)</option>
          <option value="duration" <?= $filters['sort'] === 'duration' ? 'selected' : '' ?>>Longest duration</option>
        </select></div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary btn-sm" type="submit">Apply</button>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('index.php?page=admin-prompts')) ?>">Reset</a>
      </div>
    </form>

    <?php if ($prompts === []): ?>
      <p class="sp-empty">No guided prompts found.</p>
    <?php else: ?>
      <div class="sp-table-wrap"><table class="sp-table">
        <thead><tr><th>Title &amp; Question</th><th>Category</th><th>Mode</th><th>Usage</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($prompts as $p): ?>
          <tr>
            <td><strong><?= e($p->getTitle()) ?></strong><br><small class="text-muted"><?= e($p->getQuestion()) ?></small></td>
            <td><span class="ss-tag-pill"><?= e($p->getCategoryLabel()) ?></span></td>
            <td><?= e($p->getModeLabel()) ?><br><small class="text-muted"><?= e($p->getSuggestedLabel()) ?></small></td>
            <td><?= (int)$p->getUsageCount() ?> session(s)</td>
            <td><span class="ss-status ss-status--<?= $p->isActive() ? 'reviewed' : 'sent' ?>"><?= $p->isActive() ? 'Active' : 'Hidden' ?></span></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('index.php?page=admin-prompts&edit=' . $p->getId())) ?>">Edit</a>
              <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=admin-prompt-delete')) ?>" data-confirm="Delete prompt '<?= e($p->getTitle()) ?>'?">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$p->getId() ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>

  <div class="col-xl-4">
    <section class="sp-card"><div class="sp-card__body">
      <h2 class="h5 mb-3"><?= $editPrompt !== null ? 'Edit prompt' : 'Create guided prompt' ?></h2>
      <form method="post" action="<?= e(base_url('index.php?page=admin-prompt-save')) ?>" novalidate data-validate-prompt>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="id" value="<?= $editPrompt !== null ? (int)$editPrompt->getId() : 0 ?>">
        <div class="mb-2">
          <label class="form-label small" for="bpr_title">Title *</label>
          <input class="form-control" id="bpr_title" name="title" required minlength="3" maxlength="80" value="<?= e($editPrompt?->getTitle() ?? '') ?>">
          <span class="invalid-feedback d-block" data-error-for="title"></span>
        </div>
        <div class="mb-2">
          <label class="form-label small" for="bpr_q">Guiding question *</label>
          <textarea class="form-control" id="bpr_q" name="question" rows="3" required minlength="8" maxlength="200"><?= e($editPrompt?->getQuestion() ?? '') ?></textarea>
          <span class="invalid-feedback d-block" data-error-for="question"></span>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6"><label class="form-label small" for="bpr_cat">Category</label>
            <select class="form-select" id="bpr_cat" name="category">
              <?php foreach (ReflectionPrompt::CATEGORIES as $k => $v): ?><option value="<?= e($k) ?>" <?= ($editPrompt?->getCategory() ?? 'general') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
            </select></div>
          <div class="col-6"><label class="form-label small" for="bpr_mode">Mode</label>
            <select class="form-select" id="bpr_mode" name="recommended_mode">
              <?php foreach (Recording::MODES as $k => $v): ?><option value="<?= e($k) ?>" <?= ($editPrompt?->getRecommendedMode() ?? 'video') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
            </select></div>
        </div>
        <div class="mb-2">
          <label class="form-label small" for="bpr_sec">Suggested duration (30–180 s)</label>
          <input class="form-control" type="number" id="bpr_sec" name="suggested_seconds" min="30" max="180" step="10"
                 value="<?= $editPrompt !== null ? (int)$editPrompt->getSuggestedSeconds() : 120 ?>">
          <span class="invalid-feedback d-block" data-error-for="suggested_seconds"></span>
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" id="bpr_act" name="is_active" value="1" <?= ($editPrompt === null || $editPrompt->isActive()) ? 'checked' : '' ?>>
          <label class="form-check-label small" for="bpr_act">Visible in Front Office recorder</label>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-primary" type="submit"><?= $editPrompt !== null ? 'Update prompt' : 'Create prompt' ?></button>
          <?php if ($editPrompt !== null): ?><a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=admin-prompts')) ?>">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div></section>
  </div>
</div>
