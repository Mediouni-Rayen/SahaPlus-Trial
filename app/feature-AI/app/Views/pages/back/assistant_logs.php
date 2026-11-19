<?php
/** @var list<Conversation> $conversations */
/** @var string $search */
/** @var string $tier */
/** @var string $csrf */
?>
<section class="content-area" aria-labelledby="page-title"><div class="container-fluid">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h1 id="page-title" class="h3">Assistant Logs</h1><p class="text-muted mb-0">Review conversations and their triage outcome.</p></div>
  </div>
  <div class="card"><div class="card-body">
    <form class="d-flex flex-wrap gap-2 mb-3" method="get" action="<?= e(base_url('index.php')) ?>">
      <input type="hidden" name="page" value="assistant-logs">
      <input class="form-control admin-search" type="search" name="q" value="<?= e($search) ?>" placeholder="User or message…" aria-label="Search logs">
      <select class="form-select admin-filter" name="tier" aria-label="Filter by triage tier">
        <option value="">All tiers</option>
        <?php foreach (TriageRule::TIER_LABELS as $code => $label): ?>
          <option value="<?= e($code) ?>" <?= $tier === $code ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-primary" type="submit">Filter</button>
      <?php if ($search !== '' || $tier !== ''): ?>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('index.php?page=assistant-logs')) ?>">Reset</a>
      <?php endif; ?>
    </form>
    <p class="text-muted small mb-2"><?= count($conversations) ?> conversation<?= count($conversations) === 1 ? '' : 's' ?></p>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>Date</th><th>User</th><th>First message</th><th>Triage</th><th>Status</th><th class="text-end"><span class="visually-hidden">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($conversations as $conversation): ?>
          <tr>
            <td class="text-nowrap"><?= e($conversation->getDate()) ?></td>
            <td><?= e($conversation->getUser()) ?></td>
            <td><?= e($conversation->getFirstMessage()) ?></td>
            <td><span class="triage-badge triage-badge--<?= e($conversation->getTier()) ?>"><?= e(TriageRule::labelFor($conversation->getTier())) ?></span></td>
            <td><?= e($conversation->getStatus()) ?></td>
            <td class="text-end text-nowrap">
              <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#conversation<?= (int)$conversation->getId() ?>">View</button>
              <form class="d-inline" method="post" action="<?= e(base_url('index.php?page=assistant-log-delete')) ?>"
                    data-confirm="Delete this conversation and its messages?">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$conversation->getId() ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($conversations === []): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No conversation found.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div></div>

  <?php foreach ($conversations as $conversation): $modalId = (int)$conversation->getId(); ?>
    <div class="modal fade" id="conversation<?= $modalId ?>" tabindex="-1" aria-labelledby="conversationTitle<?= $modalId ?>" aria-hidden="true">
      <div class="modal-dialog modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title fs-5" id="conversationTitle<?= $modalId ?>">Conversation · <?= e($conversation->getUser()) ?></h2>
          <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <?php foreach ($conversation->getMessages() as $message): ?>
            <div class="border rounded p-3 mb-2">
              <strong><?= e(ucfirst($message->getRole())) ?></strong><time class="text-muted small ms-2"><?= e($message->getTime()) ?></time>
              <p class="mb-0 mt-2"><?= e($message->getText()) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </div></div>
    </div>
  <?php endforeach; ?>
</div></section>
