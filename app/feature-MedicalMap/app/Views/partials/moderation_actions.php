<?php
/**
 * "Approve" and "Reject (with a reason)" buttons of a pending proposal, in the Back Office lists.
 * @var string $entity   'facility' or 'doctor' (builds the route names admin-<entity>-approve / -reject)
 * @var int    $rowId
 * @var string $rowLabel name shown in the confirmation
 * @var string $csrf
 */
?>
<form class="d-inline" method="post" action="<?= e(base_url('index.php?page=admin-' . $entity . '-approve')) ?>"
      data-confirm="Approve <?= e($rowLabel) ?>? It will become public.">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <input type="hidden" name="id" value="<?= (int)$rowId ?>">
  <button class="btn btn-sm btn-success" type="submit">Approve</button>
</form>
<details class="medmap-reject d-inline-block text-start">
  <summary class="btn btn-sm btn-outline-warning">Reject</summary>
  <form class="medmap-reject__form" method="post" action="<?= e(base_url('index.php?page=admin-' . $entity . '-reject')) ?>" novalidate data-validate>
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="id" value="<?= (int)$rowId ?>">
    <label class="form-label small" for="reason-<?= e($entity) ?>-<?= (int)$rowId ?>">Reason shown to the author</label>
    <textarea class="form-control form-control-sm" id="reason-<?= e($entity) ?>-<?= (int)$rowId ?>" name="reason" rows="2" required
              minlength="<?= (int)rule('rejection_reason_min') ?>" maxlength="<?= (int)rule('rejection_reason_max') ?>"
              data-msg="Explain the rejection (<?= (int)rule('rejection_reason_min') ?> to <?= (int)rule('rejection_reason_max') ?> characters)."></textarea>
    <div class="invalid-feedback" data-error-for="reason"></div>
    <button class="btn btn-sm btn-warning mt-2" type="submit">Confirm rejection</button>
  </form>
</details>
