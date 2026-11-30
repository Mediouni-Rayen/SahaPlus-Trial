<?php
/**
 * Fields of a doctor, shared by the Back Office form (admin) and the Front Office form (user proposal).
 * HTML rules read by assets/js/forms.js; PHP checks them again in DoctorQueries::validateDoctor().
 *
 * @var array<string, mixed> $values  @var array<string, string> $errors
 * @var list<string> $specialties      @var list<Facility> $facilities (approved facilities only)
 */
require __DIR__ . '/form_helpers.php';
$namePattern = "\\p{L}[\\p{L}\\p{N} '.\\-]{1,59}";   // same rule as the PHP regular expression: starts with a letter
?>
<div class="row g-3 mb-3">
  <div class="col-sm-6">
    <label class="form-label" for="firstName">First name</label>
    <input class="form-control<?= $invalid('firstName') ?>" id="firstName" name="firstName" required maxlength="60"
           pattern="<?= e($namePattern) ?>" value="<?= $value('firstName') ?>" aria-describedby="firstName-error"
           data-msg="Enter a first name (2 to 60 characters, starting with a letter).">
    <?= $feedback('firstName') ?>
  </div>
  <div class="col-sm-6">
    <label class="form-label" for="lastName">Last name</label>
    <input class="form-control<?= $invalid('lastName') ?>" id="lastName" name="lastName" required maxlength="60"
           pattern="<?= e($namePattern) ?>" value="<?= $value('lastName') ?>" aria-describedby="lastName-error"
           data-msg="Enter a last name (2 to 60 characters, starting with a letter).">
    <?= $feedback('lastName') ?>
  </div>
</div>
<div class="mb-3">
  <label class="form-label" for="specialty">Specialty</label>
  <select class="form-select<?= $invalid('specialty') ?>" id="specialty" name="specialty" required aria-describedby="specialty-error" data-msg="Choose a specialty.">
    <option value="">Choose…</option>
    <?php foreach ($specialties as $name): ?>
      <option value="<?= e($name) ?>" <?= ($values['specialty'] ?? '') === $name ? 'selected' : '' ?>><?= e($name) ?></option>
    <?php endforeach; ?>
  </select>
  <?= $feedback('specialty') ?>
</div>
<div class="mb-3">
  <label class="form-label" for="facilityId">Facility <span class="text-muted">(approved facilities only)</span></label>
  <select class="form-select<?= $invalid('facilityId') ?>" id="facilityId" name="facilityId" required aria-describedby="facilityId-error"
          data-msg="Choose the facility where this doctor works.">
    <option value="">Choose…</option>
    <?php foreach ($facilities as $facility): ?>
      <option value="<?= (int)$facility->getId() ?>" <?= (int)($values['facilityId'] ?? 0) === $facility->getId() ? 'selected' : '' ?>>
        <?= e($facility->getName()) ?> (<?= e($facility->getCity()) ?>, <?= e($facility->getGovernorate()) ?>)
      </option>
    <?php endforeach; ?>
  </select>
  <?= $feedback('facilityId') ?>
</div>
<div class="row g-3">
  <div class="col-sm-6">
    <label class="form-label" for="email">E-mail <span class="text-muted">(optional)</span></label>
    <input class="form-control<?= $invalid('email') ?>" id="email" name="email" type="email" maxlength="120"
           value="<?= $value('email') ?>" aria-describedby="email-error" data-msg="Enter a valid e-mail address.">
    <?= $feedback('email') ?>
  </div>
  <div class="col-sm-6">
    <label class="form-label" for="phone">Phone <span class="text-muted">(optional)</span></label>
    <input class="form-control<?= $invalid('phone') ?>" id="phone" name="phone" maxlength="20" placeholder="+216 71 234 567"
           pattern="(\+216 ?)?[0-9]{2} ?[0-9]{3} ?[0-9]{3}" value="<?= $value('phone') ?>" aria-describedby="phone-error"
           data-msg="Enter a Tunisian number: 8 digits, optionally starting with +216.">
    <?= $feedback('phone') ?>
  </div>
</div>
