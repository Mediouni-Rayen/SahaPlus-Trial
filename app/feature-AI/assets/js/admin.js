/*
 * AI Assistant - Back Office script.
 *
 * Asks for a confirmation before a delete form is sent: <form data-confirm="Question?">
 *
 * This only helps the administrator. The real checks are done by PHP (the controllers)
 * and by the database, so they cannot be bypassed from the browser.
 */
(function () {
  'use strict';

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) { event.preventDefault(); }
    });
  });
})();
