/*
 * Medical Map – client-side form validation (contrôle de saisie en JavaScript).
 *
 * Works on every <form data-validate> of the module (Back Office and Front Office).
 * Before the form is sent, each field is checked with the rules written in its HTML
 * (required, minlength, maxlength, pattern, type="email") plus our own attributes:
 *   data-min / data-max          a number in this range ("36,8" is accepted like "36.8")
 *   data-requires-type="a b"     a checked checkbox needs one of these values in the field "type"
 *   data-msg                     the message to show when the field is wrong
 * The message goes into <… data-error-for="fieldName">.
 *
 * This only helps the user. The SAME rules are always checked again in PHP
 * (validateFacility(), validateSpecialty()), so they cannot be bypassed by disabling JavaScript.
 *
 * Also: <form data-confirm="Question?"> asks for a confirmation before it is sent (delete, approve…),
 * and <fieldset data-specialty-group> checks the specialties ticked for a facility (specialtyProblem()).
 */
(function () {
  'use strict';

  /** Message for one field, or '' when it is valid. */
  function problem(field, form) {
    if (field.disabled || field.type === 'hidden' || field.type === 'submit') { return ''; }
    var value = field.value.trim();

    if (field.type === 'checkbox') {
      var allowed = field.dataset.requiresType;
      if (field.checked && allowed && form.elements.type && allowed.split(' ').indexOf(form.elements.type.value) === -1) {
        return field.dataset.msg || 'Not allowed for this choice.';
      }
      return '';
    }
    // Spaces only count as empty.
    if (field.required && value === '') {
      return field.dataset.msg || 'This field is required.';
    }
    if (value !== '' && !field.checkValidity()) {
      return field.dataset.msg || field.validationMessage;
    }
    if (value !== '' && (field.dataset.min || field.dataset.max)) {
      var number = Number(value.replace(',', '.'));
      if (isNaN(number) || number < Number(field.dataset.min) || number > Number(field.dataset.max)) {
        return field.dataset.msg || 'Value out of range.';
      }
    }
    return '';
  }

  /** The error area of a field: <div data-error-for="name"> (filled by PHP or by this script). */
  function errorBox(field, form) {
    var target = field.dataset.errorTarget || field.name;
    return form.querySelector('[data-error-for="' + target + '"]');
  }

  function show(field, form, message) {
    var box = errorBox(field, form);
    field.classList.toggle('is-invalid', message !== '');
    field.setAttribute('aria-invalid', message !== '' ? 'true' : 'false');
    if (box) {
      box.textContent = message;
      box.classList.toggle('d-block', message !== '');
    }
  }

  /**
   * Specialties of a facility (<fieldset data-specialty-group>): the same rules as validateFacility() in PHP.
   *  - a hospital or a clinic offers at least one specialty, a donation center none;
   *  - a facility with an emergency service offers a specialty of the Emergency category.
   */
  function specialtyProblem(group, form) {
    var type = form.elements.type ? form.elements.type.value : '';
    if (type === '') { return ''; }   // the type has its own message
    var checked = Array.prototype.filter.call(group.querySelectorAll('input[type="checkbox"]'), function (box) { return box.checked; });
    var needsSpecialties = group.dataset.typesWithSpecialties.split(' ').indexOf(type) !== -1;
    if (needsSpecialties && checked.length === 0) {
      return 'Choose at least one specialty offered by this facility.';
    }
    if (!needsSpecialties && checked.length > 0) {
      return 'A donation center does not offer medical specialties: untick them.';
    }
    var emergency = form.elements.emergencyStatus && form.elements.emergencyStatus.checked;
    var hasEmergencySpecialty = checked.some(function (box) { return box.dataset.category === 'emergency'; });
    if (emergency && !hasEmergencySpecialty) {
      return 'A facility with an emergency service must offer a specialty of the Emergency category.';
    }
    return '';
  }

  function showGroup(group, form) {
    var message = specialtyProblem(group, form);
    var box = form.querySelector('[data-error-for="specialtyIds"]');
    group.classList.toggle('is-invalid', message !== '');
    if (box) {
      box.textContent = message;
      box.classList.toggle('d-block', message !== '');
    }
    return message;
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.noValidate = true;     // our messages replace the browser bubbles
    var group = form.querySelector('[data-specialty-group]');
    if (group) {
      // Check the group again when a box, the type or the emergency checkbox changes (only once it showed an error).
      form.addEventListener('change', function () {
        if (group.classList.contains('is-invalid')) { showGroup(group, form); }
      });
      // Checked FIRST, so the check of each field below can still focus the first wrong field.
      form.addEventListener('submit', function (event) {
        if (showGroup(group, form) !== '') { event.preventDefault(); }
      });
    }
    var fields = Array.prototype.filter.call(form.elements, function (el) {
      // the specialty checkboxes are checked together, by specialtyProblem()
      return el.name && ['INPUT', 'SELECT', 'TEXTAREA'].indexOf(el.tagName) !== -1 && !el.closest('[data-specialty-group]');
    });

    form.addEventListener('submit', function (event) {
      var firstInvalid = null;
      var usedBoxes = [];
      fields.forEach(function (field) {
        var message = problem(field, form);
        var box = errorBox(field, form);
        // Two fields can share one error area (latitude + longitude): keep the first message.
        if (box && usedBoxes.indexOf(box) !== -1) {
          field.classList.toggle('is-invalid', message !== '');
          if (message !== '' && box.textContent === '') { show(field, form, message); }
        } else {
          if (box) { usedBoxes.push(box); }
          show(field, form, message);
        }
        if (message !== '' && firstInvalid === null) { firstInvalid = field; }
      });
      if (firstInvalid !== null) {
        event.preventDefault();
        event.stopImmediatePropagation();   // a form with errors does not ask "are you sure?"
        firstInvalid.focus();
      }
    });

    // Once the user corrects a field, its error disappears immediately.
    fields.forEach(function (field) {
      ['input', 'change'].forEach(function (type) {
        field.addEventListener(type, function () {
          if (field.classList.contains('is-invalid') && problem(field, form) === '') { show(field, form, ''); }
        });
      });
    });
  });

  // Confirmation before a dangerous action. Registered AFTER validation, so it runs only for a valid form.
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) { event.preventDefault(); }
    });
  });
})();
