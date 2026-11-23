<?php
/** @var list<KnowledgeEntry> $entries */
/** @var string $search */
/** @var string $tier */
/** @var string $csrf */
/** @var array{entries: int, indexed: int, chunks: int, model: string}|null $ragStatus */
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h1 id="page-title" class="h3">Knowledge Base</h1><p class="text-muted mb-0">Educational entries used by the assistant. Each entry cites one or more trusted sources.</p></div>
    <div class="d-flex flex-wrap gap-2">
      <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=knowledge-base-reindex')) ?>"
            data-confirm="Rebuild the AI index of every entry? This calls the embedding API once per 16 chunks.">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <button class="btn btn-outline-primary" type="submit">Rebuild index</button>
      </form>
      <a class="btn btn-primary" href="<?= e(base_url('index.php?page=knowledge-base-form')) ?>">Add entry</a>
    </div>
  </div>
  <p class="small mb-3 <?= ($ragStatus === null || $ragStatus['indexed'] < $ragStatus['entries']) ? 'text-danger' : 'text-muted' ?>">
    <?php if ($ragStatus === null): ?>
      AI index: table <code>ai_knowledge_chunk</code> not found. Import <code>database/rag_migration.sql</code>, then click “Rebuild index”.
    <?php else: ?>
      AI index: <?= (int)$ragStatus['indexed'] ?> of <?= (int)$ragStatus['entries'] ?> entries indexed (<?= (int)$ragStatus['chunks'] ?> chunks, model <?= e($ragStatus['model']) ?>).
      <?php if ($ragStatus['indexed'] < $ragStatus['entries']): ?>Entries that are not indexed cannot be used by the assistant: click “Rebuild index”.<?php endif; ?>
    <?php endif; ?>
  </p>
  <div class="card"><div class="card-body">
    <form class="d-flex flex-wrap gap-2 mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
      <input type="hidden" name="page" value="knowledge-base">
      <input class="form-control admin-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Topic or summary…" aria-label="Search the knowledge base">
      <select class="form-select admin-filter" name="tier" aria-label="Filter by triage tier">
        <option value="">All tiers</option>
        <?php foreach (TriageRule::TIER_LABELS as $code => $label): ?>
          <option value="<?= e($code) ?>" <?= $tier === $code ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-primary" type="submit">Filter</button>
      <?php if ($search !== '' || $tier !== ''): ?>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=knowledge-base')) ?>">Reset</a>
      <?php endif; ?>
    </form>
    <p class="text-muted small mb-2"><?= count($entries) ?> entr<?= count($entries) === 1 ? 'y' : 'ies' ?></p>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>Topic</th><th>Summary</th><th>Sources</th><th>Triage tier</th><th>Last updated</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($entries as $entry): ?>
          <tr>
            <td class="fw-semibold"><?= e($entry->getTopic()) ?></td>
            <td><?= e($entry->getSummary()) ?></td>
            <td><?= e($entry->getSourceLabels()) ?></td>
            <td><span class="triage-badge triage-badge--<?= e($entry->getTier()) ?>"><?= e(TriageRule::labelFor($entry->getTier())) ?></span></td>
            <td class="text-nowrap"><?= e($entry->getUpdated()) ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('index.php?page=knowledge-base-form&id=' . (int)$entry->getId())) ?>">Edit</a>
              <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=knowledge-base-delete')) ?>"
                    data-confirm="Delete “<?= e($entry->getTopic()) ?>”?">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$entry->getId() ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($entries === []): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No entry found.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div></div>
</div></section>
