<?php
/** @var list<TriageRule> $rules */
/** @var array<string, string> $errors  error message by tier code */
/** @var array<string, string> $old     text typed by tier code */
/** @var string $csrf */
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <h1 id="page-title" class="h3 mb-2">Triage Rules</h1>
  <p class="text-muted mb-4">Keywords that put a visitor’s message in a tier. Urgent signals always take priority.</p>
  <div class="row g-4">
    <?php foreach ($rules as $rule): $tier = $rule->getTier(); $hasError = isset($errors[$tier]); ?>
      <div class="col-xl-4">
        <section class="card h-100 triage-panel triage-panel--<?= e($tier) ?>"><div class="card-body">
          <h2 class="h5"><?= e($rule->getLabel()) ?></h2>
          <ul class="keyword-chips list-unstyled d-flex flex-wrap gap-2" aria-label="<?= e($rule->getLabel()) ?> keywords">
            <?php foreach ($rule->getKeywords() as $keywordId => $keyword): ?>
              <li>
                <form method="post" action="<?= e(base_url('index.php?page=triage-keyword-delete')) ?>">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int)$keywordId ?>">
                  <button class="keyword-chip" type="submit" aria-label="Remove keyword <?= e($keyword) ?>"><span><?= e($keyword) ?></span><span aria-hidden="true"> ×</span></button>
                </form>
              </li>
            <?php endforeach; ?>
            <?php if ($rule->getKeywords() === []): ?><li class="text-muted small">No keyword yet.</li><?php endif; ?>
          </ul>
          <form class="keyword-form" method="post" action="<?= e(base_url('index.php?page=triage-keyword-add')) ?>" novalidate>
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="tier" value="<?= e($tier) ?>">
            <label class="visually-hidden" for="keyword-<?= e($tier) ?>">Add keyword</label>
            <div class="d-flex gap-2">
              <input id="keyword-<?= e($tier) ?>" name="keyword" class="form-control<?= $hasError ? ' is-invalid' : '' ?>" maxlength="50" required
                     placeholder="Add keyword" value="<?= e($old[$tier] ?? '') ?>">
              <button class="btn btn-outline-primary" type="submit">Add</button>
            </div>
            <?php if ($hasError): ?><div class="invalid-feedback d-block"><?= e($errors[$tier]) ?></div><?php endif; ?>
          </form>
          <?php if ($tier === 'urgent'): ?><p class="small text-danger mt-3 mb-0">Urgent messages display the instruction to call 190 (SAMU). This tier always keeps at least one keyword.</p><?php endif; ?>
        </div></section>
      </div>
    <?php endforeach; ?>
  </div>
</div></section>
