<?php
/**
 * Fields of a facility, shared by the Back Office form (admin) and the Front Office form (user proposal),
 * so both sides apply exactly the same input rules. The HTML rules (required, minlength, pattern…)
 * are read by assets/js/forms.js; PHP checks them again in FacilityQueries::validateFacility().
 *
 * @var array<string, mixed> $values  @var array<string, string> $errors
 * @var array<string, string> $types   @var list<string> $governorates   @var list<Specialty> $specialties
 * @var array $pickerConfig            settings of the location map
 * @var bool $allowDemoFlag            true in the Back Office only
 */
require __DIR__ . '/form_helpers.php';
?>
<div class="row g-4">
  <div class="col-lg-6">
    <div class="mb-3">
      <label class="form-label" for="name">Name</label>
      <input class="form-control<?= $invalid('name') ?>" id="name" name="name" required minlength="2" maxlength="120"
             value="<?= $value('name') ?>" aria-describedby="name-error" data-msg="Enter a name (2 to 120 characters).">
      <?= $feedback('name') ?>
    </div>
    <div class="mb-3">
      <label class="form-label" for="type">Type</label>
      <select class="form-select<?= $invalid('type') ?>" id="type" name="type" required aria-describedby="type-error" data-msg="Choose a facility type.">
        <option value="">Choose…</option>
        <?php foreach ($types as $typeValue => $label): ?>
          <option value="<?= e($typeValue) ?>" <?= ($values['type'] ?? '') === $typeValue ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?= $feedback('type') ?>
    </div>
    <div class="mb-3">
      <label class="form-label" for="address">Address</label>
      <input class="form-control<?= $invalid('address') ?>" id="address" name="address" required minlength="5" maxlength="200"
             value="<?= $value('address') ?>" aria-describedby="address-error" data-msg="Enter an address (5 to 200 characters).">
      <?= $feedback('address') ?>
    </div>
    <div class="row g-3 mb-3">
      <div class="col-sm-6">
        <label class="form-label" for="governorate">Governorate</label>
        <select class="form-select<?= $invalid('governorate') ?>" id="governorate" name="governorate" required
                aria-describedby="governorate-error" data-msg="Choose one of the 24 Tunisian governorates.">
          <option value="">Choose…</option>
          <?php foreach ($governorates as $name): ?>
            <option value="<?= e($name) ?>" <?= ($values['governorate'] ?? '') === $name ? 'selected' : '' ?>><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $feedback('governorate') ?>
      </div>
      <div class="col-sm-6">
        <label class="form-label" for="city">City</label>
        <input class="form-control<?= $invalid('city') ?>" id="city" name="city" required minlength="2" maxlength="80"
               value="<?= $value('city') ?>" aria-describedby="city-error" data-msg="Enter a city (2 to 80 characters).">
        <?= $feedback('city') ?>
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label" for="phone">Phone <span class="text-muted">(optional)</span></label>
      <input class="form-control<?= $invalid('phone') ?>" id="phone" name="phone" maxlength="20" placeholder="+216 71 234 567"
             pattern="(\+216 ?)?[0-9]{2} ?[0-9]{3} ?[0-9]{3}" value="<?= $value('phone') ?>" aria-describedby="phone-error"
             data-msg="Enter a Tunisian number: 8 digits, optionally starting with +216.">
      <?= $feedback('phone') ?>
    </div>
    <div class="form-check mb-1">
      <input class="form-check-input<?= $invalid('emergencyStatus') ?>" type="checkbox" id="emergencyStatus" name="emergencyStatus" value="1"
             <?= !empty($values['emergencyStatus']) ? 'checked' : '' ?> data-requires-type="<?= e(implode(' ', Facility::TYPES_WITH_EMERGENCY)) ?>"
             data-msg="Only a hospital or a clinic can have an emergency service.">
      <label class="form-check-label" for="emergencyStatus">Has an emergency service <span class="text-muted">(hospitals and clinics only)</span></label>
      <?= $feedback('emergencyStatus') ?>
    </div>
    <?php
    // Specialties offered: one checkbox per row of the table `specialty`.
    // Saving the form writes one row per ticked box in the link table facility_specialty.
    $checkedIds = array_map('intval', (array)($values['specialtyIds'] ?? []));
    ?>
    <fieldset class="medmap-specialty-picker mt-3<?= $invalid('specialtyIds') ?>" data-specialty-group
              data-types-with-specialties="<?= e(implode(' ', Facility::TYPES_WITH_SPECIALTIES)) ?>" aria-describedby="specialtyIds-error">
      <legend class="form-label">Specialties offered <span class="text-muted">(at least one for a hospital or a clinic, none for a donation center)</span></legend>
      <div class="medmap-specialty-picker__grid">
        <?php foreach ($specialties as $specialty): ?>
          <label class="form-check">
            <input class="form-check-input" type="checkbox" name="specialtyIds[]" value="<?= (int)$specialty->getId() ?>"
                   data-category="<?= e($specialty->getCategory()) ?>" <?= in_array($specialty->getId(), $checkedIds, true) ? 'checked' : '' ?>>
            <span class="form-check-label"><?= e($specialty->getName()) ?> <small class="text-muted"><?= e($specialty->categoryLabel()) ?></small></span>
          </label>
        <?php endforeach; ?>
      </div>
      <?= $feedback('specialtyIds') ?>
    </fieldset>
    <?php if (!empty($allowDemoFlag)): ?>
      <div class="form-check mt-2">
        <input class="form-check-input" type="checkbox" id="isDemo" name="isDemo" value="1" <?= !empty($values['isDemo']) ? 'checked' : '' ?>>
        <label class="form-check-label" for="isDemo">Demonstration data (not a verified real facility)</label>
      </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-6">
    <span class="form-label d-block">Location</span>
    <p class="text-muted small mb-2">Click on the map to place the facility, or type the coordinates. Tunisia only.</p>
    <div id="locationPicker" class="medmap-picker<?= isset($errors['location']) ? ' is-invalid' : '' ?>"
         data-config="<?= e(json_encode($pickerConfig, JSON_UNESCAPED_UNICODE)) ?>"></div>
    <div class="row g-3 mt-1">
      <div class="col-6">
        <label class="form-label" for="latitude">Latitude</label>
        <input class="form-control<?= $invalid('location') ?>" id="latitude" name="latitude" inputmode="decimal" required
               value="<?= $value('latitude') ?>" data-min="<?= Governorate::LAT_MIN ?>" data-max="<?= Governorate::LAT_MAX ?>"
               data-error-target="location" aria-describedby="location-error"
               data-msg="Latitude must be a number between <?= Governorate::LAT_MIN ?> and <?= Governorate::LAT_MAX ?> (Tunisia). Click on the map.">
      </div>
      <div class="col-6">
        <label class="form-label" for="longitude">Longitude</label>
        <input class="form-control<?= $invalid('location') ?>" id="longitude" name="longitude" inputmode="decimal" required
               value="<?= $value('longitude') ?>" data-min="<?= Governorate::LNG_MIN ?>" data-max="<?= Governorate::LNG_MAX ?>"
               data-error-target="location" aria-describedby="location-error"
               data-msg="Longitude must be a number between <?= Governorate::LNG_MIN ?> and <?= Governorate::LNG_MAX ?> (Tunisia). Click on the map.">
      </div>
    </div>
    <?= $feedback('location') ?>
  </div>
</div>
