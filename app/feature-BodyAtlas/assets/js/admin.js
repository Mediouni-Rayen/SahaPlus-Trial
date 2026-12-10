/*
 * Body Atlas – Back Office script.
 *
 * 1. Asks for confirmation before submitting a delete form (<form data-confirm="...">).
 * 2. Organ form: auto-generates the URL slug from the name and provides an interactive
 *    SVG silhouette hotspot picker.
 * 3. Client-side validation of the Organ and Symptom forms (mirrors PHP validation).
 */
(() => {
  'use strict';

  /* 1. Delete confirmation */
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  /* 2. Organ form: slug helper + interactive SVG hotspot picker */
  const nameInput = document.getElementById('organName');
  const slugInput = document.getElementById('organSlug');
  if (nameInput && slugInput) {
    let slugTouched = slugInput.value.trim() !== '';
    slugInput.addEventListener('input', () => {
      slugTouched = slugInput.value.trim() !== '';
    });
    nameInput.addEventListener('input', () => {
      if (!slugTouched) {
        slugInput.value = nameInput.value
          .toLowerCase()
          .trim()
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/^-+|-+$/g, '');
      }
    });
  }

  const pickerSvg = document.getElementById('hotspotPickerSvg');
  const hotspotX = document.getElementById('hotspotX');
  const hotspotY = document.getElementById('hotspotY');
  const pickerDot = document.getElementById('hotspotPickerDot');
  const pickerPulse = document.getElementById('hotspotPickerPulse');

  if (pickerSvg && hotspotX && hotspotY && pickerDot && pickerPulse) {
    const clamp = (val, min, max) => Math.max(min, Math.min(max, Math.round(val)));
    const moveDot = (x, y) => {
      pickerDot.setAttribute('cx', String(x));
      pickerDot.setAttribute('cy', String(y));
      pickerPulse.setAttribute('cx', String(x));
      pickerPulse.setAttribute('cy', String(y));
    };

    pickerSvg.addEventListener('click', (event) => {
      const rect = pickerSvg.getBoundingClientRect();
      const x = clamp(((event.clientX - rect.left) / rect.width) * 300, 20, 280);
      const y = clamp(((event.clientY - rect.top) / rect.height) * 600, 20, 580);
      hotspotX.value = String(x);
      hotspotY.value = String(y);
      moveDot(x, y);
    });

    [hotspotX, hotspotY].forEach((input) => {
      input.addEventListener('input', () => {
        const x = clamp(Number(hotspotX.value) || 150, 20, 280);
        const y = clamp(Number(hotspotY.value) || 250, 20, 580);
        moveDot(x, y);
      });
    });
  }

  /* 3. Client-side form validation (Organ & Symptom forms — mirrors PHP rules) */
  const setFieldError = (form, fieldName, inputEls, message) => {
    const els = Array.isArray(inputEls) ? inputEls.filter(Boolean) : [inputEls].filter(Boolean);
    if (els.length === 0) return true;
    els.forEach((el) => el.classList.toggle('is-invalid', message !== ''));
    const fb = form.querySelector(`[data-client-error="${fieldName}"]`) || els[0].parentElement.querySelector('.invalid-feedback');
    if (fb) {
      fb.textContent = message;
      fb.classList.toggle('d-block', message !== '');
    }
    return message === '';
  };

  const clearOnEdit = (form, fieldName, inputEls) => {
    const els = Array.isArray(inputEls) ? inputEls.filter(Boolean) : [inputEls].filter(Boolean);
    els.forEach((el) => {
      const eventName = el.tagName === 'SELECT' ? 'change' : 'input';
      el.addEventListener(eventName, () => setFieldError(form, fieldName, els, ''));
    });
  };

  const organForm = document.querySelector('form[data-validate-form="organ"]');
  if (organForm) {
    ['name', 'slug', 'system', 'specialty', 'description', 'function', 'vitals', 'preventionTips', 'redFlags'].forEach((f) => {
      clearOnEdit(organForm, f, organForm.elements[f]);
    });
    clearOnEdit(organForm, 'hotspot', [organForm.elements.hotspotX, organForm.elements.hotspotY]);

    organForm.addEventListener('submit', (event) => {
      const name = organForm.elements.name.value.trim();
      const slug = organForm.elements.slug.value.trim();
      const system = organForm.elements.system.value;
      const specialty = organForm.elements.specialty.value.trim();
      const description = organForm.elements.description.value.trim();
      const fnText = organForm.elements.function.value.trim();
      const vitals = organForm.elements.vitals.value.trim();
      const tips = organForm.elements.preventionTips.value.trim();
      const flags = organForm.elements.redFlags.value.trim();
      const rawHx = organForm.elements.hotspotX.value.trim();
      const rawHy = organForm.elements.hotspotY.value.trim();
      const hx = Number(rawHx);
      const hy = Number(rawHy);

      const vitalLines = vitals.split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
      const vitalsValid = vitalLines.length > 0 && vitalLines.every((l) => {
        const idx = l.indexOf(':');
        return idx > 0 && l.slice(0, idx).trim() !== '' && l.slice(idx + 1).trim() !== '';
      });

      const tipLines = tips.split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
      const tipsValid = tipLines.length > 0 && tipLines.every((l) => l.length >= 4);

      const flagLines = flags.split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
      const flagsValid = flagLines.length > 0 && flagLines.every((l) => l.length >= 4);

      const hotspotInt = /^\d+$/.test(rawHx) && /^\d+$/.test(rawHy);
      const hotspotValid = hotspotInt && hx >= 20 && hx <= 280 && hy >= 20 && hy <= 580;

      const checks = [
        setFieldError(organForm, 'name', organForm.elements.name, name.length >= 2 && name.length <= 60 ? '' : 'Enter an organ name (2 to 60 characters).'),
        setFieldError(organForm, 'slug', organForm.elements.slug, slug === '' || (slug.length >= 2 && slug.length <= 60 && /^[a-z0-9]+(-[a-z0-9]+)*$/.test(slug)) ? '' : 'Enter a valid URL slug (2 to 60 lowercase letters, numbers, hyphens).'),
        setFieldError(organForm, 'system', organForm.elements.system, system !== '' ? '' : 'Choose one of the body systems.'),
        setFieldError(organForm, 'specialty', organForm.elements.specialty, specialty.length >= 2 && specialty.length <= 60 ? '' : 'Enter the matching medical specialty (2 to 60 characters).'),
        setFieldError(organForm, 'description', organForm.elements.description, description.length >= 10 && description.length <= 600 ? '' : 'Enter an overview description (10 to 600 characters).'),
        setFieldError(organForm, 'function', organForm.elements.function, fnText.length >= 10 && fnText.length <= 600 ? '' : 'Explain what the organ does (10 to 600 characters).'),
        setFieldError(organForm, 'vitals', organForm.elements.vitals, vitalsValid ? '' : 'Each vital line must have a non-empty label and value separated by ":" (e.g. "Sleep: 7–9 h").'),
        setFieldError(organForm, 'preventionTips', organForm.elements.preventionTips, tipsValid ? '' : 'Enter at least one daily prevention habit (each at least 4 characters).'),
        setFieldError(organForm, 'redFlags', organForm.elements.redFlags, flagsValid ? '' : 'Enter at least one urgent warning sign (each at least 4 characters).'),
        setFieldError(organForm, 'hotspot', [organForm.elements.hotspotX, organForm.elements.hotspotY], hotspotValid ? '' : 'Hotspot X (20–280) and Y (20–580) must be whole numbers inside the silhouette.'),
      ];

      if (!checks.every(Boolean)) {
        event.preventDefault();
        organForm.querySelector('.is-invalid')?.focus();
      }
    });
  }

  const symptomForm = document.querySelector('form[data-validate-form="symptom"]');
  if (symptomForm) {
    ['name', 'organId', 'severity', 'description'].forEach((f) => {
      clearOnEdit(symptomForm, f, symptomForm.elements[f]);
    });

    symptomForm.addEventListener('submit', (event) => {
      const name = symptomForm.elements.name.value.trim();
      const organId = Number(symptomForm.elements.organId.value);
      const severity = symptomForm.elements.severity.value;
      const description = symptomForm.elements.description.value.trim();
      const minDesc = severity === 'high' ? 15 : 8;
      const descMsg = severity === 'high'
        ? 'High-severity symptoms require a clear clinical description (15 to 400 characters).'
        : 'Enter a short description (8 to 400 characters).';

      const checks = [
        setFieldError(symptomForm, 'name', symptomForm.elements.name, name.length >= 2 && name.length <= 80 ? '' : 'Enter a symptom name (2 to 80 characters).'),
        setFieldError(symptomForm, 'organId', symptomForm.elements.organId, organId > 0 ? '' : 'Choose the organ to which this symptom belongs.'),
        setFieldError(symptomForm, 'severity', symptomForm.elements.severity, ['low', 'medium', 'high'].includes(severity) ? '' : 'Choose a valid severity level.'),
        setFieldError(symptomForm, 'description', symptomForm.elements.description, description.length >= minDesc && description.length <= 400 ? '' : descMsg),
      ];

      if (!checks.every(Boolean)) {
        event.preventDefault();
        symptomForm.querySelector('.is-invalid')?.focus();
      }
    });
  }
})();
