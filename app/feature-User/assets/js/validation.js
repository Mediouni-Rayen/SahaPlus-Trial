/*
 * Client-side validation (same rules as app/Core/Validator.php).
 * The server ALWAYS validates again: this script only gives instant feedback.
 * Forms opt in with data-validate; each input declares its rule with data-rule="...".
 */
(() => {
  'use strict';
  if (window.__sahaValidation) return;   // the shared layout may include the script twice
  window.__sahaValidation = true;

  const NAME = /^\p{L}[\p{L}' -]{1,49}$/u;
  const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const PASSWORD_RULES = {
    length: (v) => v.length >= 8 && v.length <= 72,
    lower: (v) => /[a-z]/.test(v),
    upper: (v) => /[A-Z]/.test(v),
    digit: (v) => /\d/.test(v),
    symbol: (v) => /[^A-Za-z0-9]/.test(v),
  };
  const normalizePhone = (v) => v.replace(/[\s.\-()]/g, '').replace(/^(\+216|00216)/, '');
  const age = (iso) => {
    const birth = new Date(iso + 'T00:00:00');
    if (Number.isNaN(birth.getTime())) return NaN;
    const now = new Date();
    let years = now.getFullYear() - birth.getFullYear();
    if (now < new Date(now.getFullYear(), birth.getMonth(), birth.getDate())) years--;
    return years;
  };
  const passwordProblem = (v) => {
    if (v.length > 72) return 'The password must not exceed 72 characters.';
    const missing = [];
    if (!PASSWORD_RULES.length(v)) missing.push('8 characters');
    if (!PASSWORD_RULES.lower(v)) missing.push('a lowercase letter');
    if (!PASSWORD_RULES.upper(v)) missing.push('an uppercase letter');
    if (!PASSWORD_RULES.digit(v)) missing.push('a digit');
    if (!PASSWORD_RULES.symbol(v)) missing.push('a symbol');
    return missing.length ? 'The password needs at least ' + missing.join(', ') + '.' : '';
  };

  /** Returns the error message of a field, or '' when it is valid. */
  const check = (input) => {
    const rule = input.dataset.rule || '';
    const value = input.type === 'checkbox' ? (input.checked ? '1' : '') : input.value.trim();
    if (input.required && value === '') {
      return input.type === 'checkbox' ? 'You must accept the terms of use.' : 'This field is required.';
    }
    if (value === '') return '';
    if (rule === 'name' && !NAME.test(value)) return 'Use 2 to 50 letters (spaces, \' and - allowed).';
    if (rule === 'email' && (value.length > 190 || !EMAIL.test(value))) return 'Enter a valid e-mail address (e.g. name@mail.com).';
    if (rule === 'phone' && !/^[2459]\d{7}$/.test(normalizePhone(value))) return 'Enter a Tunisian mobile number: 8 digits starting with 2, 4, 5 or 9.';
    if (rule === 'code' && !/^\d{6}$/.test(value)) return 'The code has exactly 6 digits.';
    if ((rule === 'password' || rule === 'password-optional') && input.value !== '') return passwordProblem(input.value);
    if (rule === 'birth') {
      const years = age(value);
      if (Number.isNaN(years) || years > 120) return 'Enter a valid birth date.';
      if (years < 13) return 'You must be at least 13 years old.';
    }
    if (rule.startsWith('match:')) {
      const other = input.form.querySelector('#' + rule.slice(6));
      if (other && other.value !== input.value) return 'The two passwords do not match.';
    }
    return '';
  };

  const show = (input, message) => {
    const box = document.getElementById(input.id + '-error');
    input.classList.toggle('is-invalid', message !== '');
    input.classList.toggle('is-valid', message === '' && input.value !== '' && input.type !== 'checkbox');
    input.setAttribute('aria-invalid', message ? 'true' : 'false');
    if (box) box.textContent = message;
  };

  // only real form fields (the password checklist <li data-rule> items are not fields)
  const fieldsOf = (form) => [...form.querySelectorAll('input[data-rule], select[data-rule], textarea[data-rule]')]
    .filter((el) => !el.disabled && !el.closest('[hidden]'));

  /** Validates the whole form; focuses the first wrong field. Exposed for face.js. */
  window.sahaValidate = (form) => {
    let first = null;
    fieldsOf(form).forEach((input) => {
      const message = check(input);
      show(input, message);
      if (message && !first) first = input;
    });
    if (first) first.focus();
    return first === null;
  };

  document.querySelectorAll('form[data-validate]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.sahaValidate(form)) {
        event.preventDefault();
        event.stopImmediatePropagation();   // reCAPTCHA / face handlers do not run
        return;
      }
      if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        event.stopImmediatePropagation();
      }
    });
    fieldsOf(form).forEach((input) => {
      const live = () => { if (input.classList.contains('is-invalid') || input.value !== '') show(input, check(input)); };
      input.addEventListener('blur', () => show(input, check(input)));
      input.addEventListener(input.type === 'checkbox' || input.tagName === 'SELECT' ? 'change' : 'input', live);
    });
    // re-check the confirmation when the first password changes
    form.querySelectorAll('[data-rule^="match:"]').forEach((confirmInput) => {
      const original = form.querySelector('#' + confirmInput.dataset.rule.slice(6));
      original?.addEventListener('input', () => { if (confirmInput.value) show(confirmInput, check(confirmInput)); });
    });
  });

  // confirmation for forms that are not validated (e.g. delete buttons)
  document.querySelectorAll('form[data-confirm]:not([data-validate])').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) { event.preventDefault(); event.stopImmediatePropagation(); }
    });
  });

  // live password checklist
  document.querySelectorAll('[data-rules-for]').forEach((list) => {
    const input = document.getElementById(list.dataset.rulesFor);
    if (!input) return;
    const update = () => list.querySelectorAll('[data-rule]').forEach((item) => {
      item.classList.toggle('is-met', PASSWORD_RULES[item.dataset.rule](input.value));
    });
    input.addEventListener('input', update);
    update();
  });

  // show / hide password
  document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.togglePassword);
      const visible = input.type === 'text';
      input.type = visible ? 'password' : 'text';
      button.textContent = visible ? 'Show' : 'Hide';
      button.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
    });
  });

  // radio buttons that show / hide a block (admin "set a password now")
  document.querySelectorAll('[data-toggle-target]').forEach((radio) => {
    radio.addEventListener('change', () => {
      const target = document.querySelector(radio.dataset.toggleTarget);
      if (target && radio.checked) target.hidden = radio.dataset.toggleShow !== 'true';
    });
  });

  // filters of the users list submit by themselves
  document.querySelectorAll('[data-autosubmit]').forEach((select) => select.addEventListener('change', () => select.form.submit()));

  // codes: digits only
  document.querySelectorAll('.code-input').forEach((input) => input.addEventListener('input', () => {
    input.value = input.value.replace(/\D/g, '').slice(0, 6);
  }));
})();
