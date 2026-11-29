/*
 * Google reCAPTCHA v3 (invisible). Before a protected form is sent, a token is
 * requested from Google for the form's action ("login", "register"...) and
 * added as the hidden field recaptcha_token. The server checks it with Google.
 */
(() => {
  'use strict';
  if (window.__sahaRecaptcha) return;
  window.__sahaRecaptcha = true;

  // the site key is written by the layout in <body data-recaptcha-key="..."> (no inline script: CSP)
  const key = document.body.dataset.recaptchaKey || '';

  /** Promise of a token ('' if reCAPTCHA is not configured). Also used by face.js. */
  window.sahaRecaptchaToken = (action) => new Promise((resolve, reject) => {
    if (!key) { resolve(''); return; }
    if (!window.grecaptcha) { reject(new Error('reCAPTCHA did not load. Check your internet connection.')); return; }
    window.grecaptcha.ready(() => window.grecaptcha.execute(key, { action }).then(resolve, reject));
  });

  document.querySelectorAll('form[data-recaptcha]:not([data-face])').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!key || form.dataset.recaptchaDone === '1') return;
      event.preventDefault();
      const button = form.querySelector('[type="submit"]');
      if (button) button.disabled = true;
      window.sahaRecaptchaToken(form.dataset.recaptcha).then((token) => {
        let field = form.querySelector('input[name="recaptcha_token"]');
        if (!field) {
          field = Object.assign(document.createElement('input'), { type: 'hidden', name: 'recaptcha_token' });
          form.appendChild(field);
        }
        field.value = token;
        form.dataset.recaptchaDone = '1';
        form.submit();   // native submit: does not trigger the handlers again
      }).catch((error) => {
        if (button) button.disabled = false;
        window.alert(error.message || 'reCAPTCHA error, please try again.');
      });
    });
  });
})();
