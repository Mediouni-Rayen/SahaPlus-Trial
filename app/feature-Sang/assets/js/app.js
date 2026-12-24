(() => {
  'use strict';

  const normalize = (value) => value.trim().replace(/\s+/g, ' ');
  const namePattern = /^(?=.*\p{L})[\p{L}\p{M}]+(?:[ '\u2019-][\p{L}\p{M}]+)*$/u;
  const validPhone = (value) => {
    const digits = value.trim().replace(/[\s().-]+/g, '').replace(/^(?:\+216|00216)/, '');
    return /^[2459][0-9]{7}$/.test(digits);
  };
  const validContact = (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) || validPhone(value);

  const setError = (field, message) => {
    field.setAttribute('aria-invalid', message ? 'true' : 'false');
    let hint = field.parentElement.querySelector('.js-field-message');
    if (!hint) {
      hint = document.createElement('small');
      hint.className = 'field-error js-field-message';
      hint.setAttribute('aria-live', 'polite');
      field.insertAdjacentElement('afterend', hint);
    }
    hint.textContent = message || '';
  };

  const validateField = (field) => {
    const value = normalize(field.value);
    let message = '';
    if (field.dataset.rule === 'name' && value && (!namePattern.test(value) || value.length < 2 || value.length > 60)) {
      message = 'Entrez un nom de 2 à 60 lettres, sans chiffres.';
    } else if (field.dataset.rule === 'contact' && value && !validContact(value)) {
      message = 'Entrez un téléphone tunisien de 8 chiffres ou un e-mail valide.';
    } else if (field.dataset.rule === 'tracking' && value && !/^DON-[0-9A-F]{8}$/i.test(value)) {
      message = 'Format attendu : DON-XXXXXXXX.';
    } else if (field.name === 'quantity' && (!/^\d+$/.test(field.value) || Number(field.value) > 1000)) {
      message = 'La quantité doit être un entier entre 0 et 1000.';
    }
    setError(field, message);
    return !message;
  };

  document.querySelectorAll('[data-rule], [name="quantity"]').forEach((field) => {
    field.addEventListener('blur', () => validateField(field));
    field.addEventListener('input', () => {
      if (field.dataset.touched === '1') validateField(field);
    });
    field.addEventListener('blur', () => { field.dataset.touched = '1'; });
    if (field.dataset.rule === 'tracking') field.addEventListener('input', () => {
      field.value = field.value.toUpperCase().replace(/\s/g, '');
    });
  });

  const anonymous = document.getElementById('anon');
  const syncAnonymous = () => {
    if (!anonymous) return;
    ['name', 'contact'].forEach((id) => {
      const field = document.getElementById(id);
      if (!field) return;
      field.disabled = anonymous.checked;
      field.required = !anonymous.checked;
      if (anonymous.checked) field.value = '';
    });
  };
  anonymous?.addEventListener('change', syncAnonymous);
  syncAnonymous();

  const booking = document.getElementById('bookingForm');
  const updateSlots = async () => {
    if (!booking?.dataset.slotsUrl) return;
    const facility = booking.elements.facility_id?.value;
    const date = booking.elements.date?.value;
    const select = booking.elements.time_slot;
    if (!facility || !date || !select) return;
    const url = new URL(booking.dataset.slotsUrl, window.location.href);
    url.searchParams.set('facility', facility);
    url.searchParams.set('date', date);
    try {
      const response = await fetch(url, { headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error('Disponibilité indisponible');
      const payload = await response.json();
      [...select.options].forEach((option) => {
        if (!option.value) return;
        const state = payload.slots?.[option.value];
        option.disabled = state === 'full' || state === 'passed';
        const base = option.value.replace('-', ' – ');
        option.textContent = state === 'full' ? `${base} · Complet` : state === 'passed' ? `${base} · Passé` : `${base} · Libre`;
      });
      if (select.selectedOptions[0]?.disabled) select.value = '';
    } catch (_) {
      window.spToast?.('Impossible de vérifier les créneaux. La disponibilité sera contrôlée à l’envoi.', { variant: 'danger' });
    }
  };
  booking?.elements.facility_id?.addEventListener('change', updateSlots);
  booking?.elements.date?.addEventListener('change', updateSlots);
  updateSlots();

  booking?.addEventListener('submit', (event) => {
    const fields = [...booking.querySelectorAll('[data-rule], [name="quantity"]')].filter((field) => !field.disabled);
    const invalidFields = fields.filter((field) => !validateField(field));
    const dateField = booking.elements.date;
    const slotField = booking.elements.time_slot;
    if (!dateField?.value) invalidFields.push(dateField);
    if (!slotField?.value || slotField.selectedOptions[0]?.disabled) invalidFields.push(slotField);
    if (invalidFields.length) {
      event.preventDefault();
      let summary = booking.querySelector('.client-error-summary');
      if (!summary) { summary = document.createElement('div'); summary.className = 'field-error client-error-summary'; summary.setAttribute('role', 'alert'); booking.prepend(summary); }
      summary.replaceChildren();
      const heading = document.createElement('strong'); heading.textContent = 'Corrigez les champs suivants :';
      const list = document.createElement('ul');
      [...new Set(invalidFields.filter(Boolean))].forEach((field) => {
        const item = document.createElement('li');
        const link = document.createElement('a'); link.href = `#${field.id || field.name}`;
        link.textContent = field.labels?.[0]?.textContent?.trim() || field.name || 'Champ obligatoire';
        item.append(link); list.append(item);
      });
      summary.append(heading, list);
      window.spToast?.('Certains champs doivent être corrigés avant l’envoi.', { variant: 'danger' });
      invalidFields[0]?.focus();
      return;
    }
    const submit = booking.querySelector('button[type="submit"]');
    if (submit) { submit.disabled = true; submit.dataset.originalText = submit.textContent; submit.textContent = 'Envoi en cours…'; }
  });

  document.querySelectorAll('form[data-validate="facility"]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const name = form.elements.name?.value.trim() || '';
      const city = form.elements.city?.value.trim() || '';
      const lat = Number(form.elements.lat?.value);
      const lng = Number(form.elements.lng?.value);
      const errors = [];
      if (name.length < 2 || name.length > 150) errors.push(form.elements.name);
      if (city.length < 2 || city.length > 80) errors.push(form.elements.city);
      if (!Number.isFinite(lat) || lat < 30 || lat > 38) errors.push(form.elements.lat);
      if (!Number.isFinite(lng) || lng < 7 || lng > 12) errors.push(form.elements.lng);
      if (errors.length) {
        event.preventDefault();
        window.spToast?.('Vérifiez le nom, la ville et les coordonnées du centre.', { variant: 'danger' });
        errors[0]?.focus();
      }
    });
  });

  document.querySelectorAll('form[data-validate="stock"]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const quantity = form.querySelector('[name="quantity"]');
      if (quantity && !validateField(quantity)) { event.preventDefault(); quantity.focus(); }
    });
  });

  document.querySelectorAll('select[data-status-confirm]').forEach((select) => {
    const initialStatus = select.value;
    select.dataset.previousStatus = initialStatus;
    select.addEventListener('change', (event) => {
      const nextStatus = select.value;
      const form = select.form;
      if (!form) return;
      if (!['done', 'cancelled'].includes(nextStatus)) {
        select.dataset.previousStatus = nextStatus;
        form.requestSubmit();
        return;
      }
      event.preventDefault();
      const message = nextStatus === 'done'
        ? 'Confirmer le don effectué ? Le stock de ce groupe dans ce centre sera augmenté de 1.'
        : 'Confirmer l’annulation définitive de ce rendez-vous ?';
      const dialog = document.createElement('dialog');
      dialog.className = 'sp-modal';
      const text = document.createElement('p'); text.textContent = message;
      const actions = document.createElement('div');
      const cancel = document.createElement('button'); cancel.type = 'button'; cancel.className = 'btn-outline'; cancel.textContent = 'Retour';
      const accept = document.createElement('button'); accept.type = 'button'; accept.className = 'btn-primary'; accept.textContent = 'Confirmer';
      actions.append(cancel, accept); dialog.append(text, actions); document.body.append(dialog);
      cancel.addEventListener('click', () => { select.value = select.dataset.previousStatus; dialog.close(); dialog.remove(); });
      accept.addEventListener('click', () => { select.dataset.previousStatus = nextStatus; dialog.close(); dialog.remove(); form.requestSubmit(); });
      dialog.addEventListener('cancel', () => { select.value = select.dataset.previousStatus; });
      dialog.addEventListener('close', () => dialog.remove());
      dialog.showModal(); cancel.focus();
    });
  });

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (form.dataset.confirmed === '1') return;
      event.preventDefault();
      const dialog = document.createElement('dialog');
      dialog.className = 'sp-modal';
      const message = document.createElement('p');
      message.textContent = form.dataset.confirm;
      const actions = document.createElement('div');
      const cancel = document.createElement('button'); cancel.type = 'button'; cancel.textContent = 'Annuler'; cancel.className = 'btn-outline';
      const confirm = document.createElement('button'); confirm.type = 'button'; confirm.textContent = 'Confirmer'; confirm.className = 'btn-primary';
      actions.append(cancel, confirm); dialog.append(message, actions); document.body.append(dialog);
      cancel.addEventListener('click', () => { dialog.close(); dialog.remove(); });
      confirm.addEventListener('click', () => { form.dataset.confirmed = '1'; dialog.close(); dialog.remove(); form.requestSubmit(); });
      dialog.addEventListener('close', () => dialog.remove());
      dialog.showModal(); cancel.focus();
    });
  });

  const eligibility = document.getElementById('elig');
  eligibility?.addEventListener('submit', (event) => {
    event.preventDefault();
    const f = eligibility.elements;
    const age = Number(f.age.value), weight = Number(f.weight.value), issues = [];
    if (!Number.isInteger(age) || age < 18 || age > 65) issues.push('Âge indicatif : 18 à 65 ans.');
    if (!Number.isFinite(weight) || weight < 50 || weight > 250) issues.push('Poids indicatif : au moins 50 kg.');
    if (f.last.value && (new Date(f.last.value + 'T00:00:00') > new Date() || (Date.now() - new Date(f.last.value + 'T00:00:00').getTime()) / 86400000 < 56)) issues.push('Vérifiez la date de votre dernier don (délai indicatif de 56 jours).');
    if (!f.healthy.checked) issues.push('Confirmez que vous vous sentez en bonne santé.');
    const result = document.getElementById('eligRes');
    result.className = `flash ${issues.length ? 'err' : 'ok'}`;
    result.textContent = issues.length ? issues.join(' ') : 'Critères indicatifs remplis. La décision médicale appartient au personnel du centre.';
  });
})();
