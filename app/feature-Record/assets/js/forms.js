/*
 * SafeSpace – small form helpers (session pages and Back Office).
 * 1. Asks for a confirmation before a delete form is sent: <form data-confirm="Question?">
 * 2. Checks the therapist's reply before sending it (the server checks again): <form data-reply-form>
 */
(function () {
  "use strict";

  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      if (!window.confirm(form.dataset.confirm)) { event.preventDefault(); }
    });
  });

  document.querySelectorAll("form[data-reply-form]").forEach(function (form) {
    var note = form.querySelector("#note");
    var error = form.querySelector("#note-error");
    var count = form.querySelector("#note-count");
    var min = Number(note.dataset.min), max = Number(note.dataset.max);

    function length() { return note.value.trim().length; }
    function updateCount() { count.textContent = note.value.length + " / " + max; }
    function check() {
      var n = length();
      var message = n < min || n > max ? "Write a reply between " + min + " and " + max + " characters." : "";
      error.textContent = message;
      note.classList.toggle("is-invalid", message !== "");
      note.setAttribute("aria-invalid", message !== "" ? "true" : "false");
      return message === "";
    }

    updateCount();
    note.addEventListener("input", function () { updateCount(); if (note.classList.contains("is-invalid")) check(); });
    note.addEventListener("blur", check);
    form.addEventListener("submit", function (event) {
      if (!check()) { event.preventDefault(); note.focus(); }
    });
  });
})();
