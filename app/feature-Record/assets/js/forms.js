/*
 * SafeSpace – shared UI & form validation (Front Office & Back Office).
 * No inline scripts (strict CSP).
 */
(function () {
  "use strict";

  function setFieldError(form, name, message) {
    var input = form.querySelector('[name="' + name + '"]');
    var errorEl = form.querySelector('[data-error-for="' + name + '"]');
    if (errorEl) errorEl.textContent = message;
    if (input) {
      input.classList.toggle("is-invalid", message !== "");
      input.setAttribute("aria-invalid", message !== "" ? "true" : "false");
    }
    return message === "";
  }

  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      if (!window.confirm(form.dataset.confirm)) { event.preventDefault(); }
    });
  });

  document.querySelectorAll("[data-print-report]").forEach(function (btn) {
    btn.addEventListener("click", function () { window.print(); });
  });

  /* Therapist reply validation + quick-reply starters */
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

    form.querySelectorAll("[data-reply-template]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var snippet = btn.dataset.replyTemplate || "";
        if (!snippet) return;
        note.value = note.value.trim() ? note.value.replace(/\s+$/, "") + "\n\n" + snippet : snippet;
        note.dispatchEvent(new Event("input", { bubbles: true }));
        note.focus();
      });
    });
  });

  /* Guided Prompt form validation */
  document.querySelectorAll("form[data-validate-prompt]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      var title = (form.querySelector('[name="title"]').value || "").trim();
      var question = (form.querySelector('[name="question"]').value || "").trim();
      var sec = Number(form.querySelector('[name="suggested_seconds"]').value);
      var ok = true;
      ok = setFieldError(form, "title", title.length < 3 || title.length > 80 ? "Title must be between 3 and 80 characters." : "") && ok;
      ok = setFieldError(form, "question", question.length < 8 || question.length > 200 ? "Guiding question must be between 8 and 200 characters." : "") && ok;
      ok = setFieldError(form, "suggested_seconds", !Number.isInteger(sec) || sec < 30 || sec > 180 ? "Suggested duration must be between 30 and 180 seconds." : "") && ok;
      if (!ok) event.preventDefault();
    });
  });

  /* Follow-up Action Plan validation (with date & reflection coherence checks) */
  document.querySelectorAll("form[data-validate-followup]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      var idInput = form.querySelector('[name="id"]');
      var isCreating = !idInput || Number(idInput.value) === 0;
      var title = (form.querySelector('[name="title"]').value || "").trim();
      var due = (form.querySelector('[name="due_date"]').value || "").trim();
      var statusEl = form.querySelector('[name="status"]');
      var noteEl = form.querySelector('[name="patient_note"]');
      var today = new Date().toISOString().slice(0, 10);

      var ok = true;
      ok = setFieldError(form, "title", title.length < 3 || title.length > 100 ? "Action title must be between 3 and 100 characters." : "") && ok;
      if (!/^\d{4}-\d{2}-\d{2}$/.test(due)) {
        ok = setFieldError(form, "due_date", "Enter a valid due date.") && ok;
      } else if (isCreating && due < today) {
        ok = setFieldError(form, "due_date", "Due date cannot be in the past for a new follow-up.") && ok;
      } else {
        ok = setFieldError(form, "due_date", "") && ok;
      }

      if (statusEl && noteEl) {
        var note = noteEl.value.trim();
        if (statusEl.value === "completed" && note.length < 3) {
          ok = setFieldError(form, "patient_note", "Write a short reflection (at least 3 characters) when marking Completed.") && ok;
        } else {
          ok = setFieldError(form, "patient_note", "") && ok;
        }
      }
      if (!ok) event.preventDefault();
    });
  });

  /* Post-session Mood Check-in validation */
  document.querySelectorAll("form[data-validate-checkin]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      var note = (form.querySelector('[name="note"]').value || "").trim();
      var ok = setFieldError(form, "note", note.length < 5 || note.length > 500 ? "Write a check-in note between 5 and 500 characters." : "");
      if (!ok) event.preventDefault();
    });
  });

  /* Clickable timeline seeking on saved recordings */
  document.querySelectorAll("[data-seek-timeline]").forEach(function (timeline) {
    timeline.addEventListener("click", function (event) {
      var btn = event.target.closest("[data-seek]");
      if (!btn) return;
      var container = timeline.closest(".sp-card__body") || document;
      var player = container.querySelector(".ss-player");
      if (!player) return;
      player.currentTime = Number(btn.dataset.seek) || 0;
      player.play().catch(function () {});
      timeline.querySelectorAll(".timeline__slice").forEach(function (slice) {
        slice.classList.toggle("is-active", slice === btn);
      });
    });
  });

  /* Back Office AI Co-Pilot buttons (CSP-safe event bindings) */
  document.querySelectorAll("[data-fill-ai-reply]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var note = document.getElementById("note");
      var draft = btn.getAttribute("data-fill-ai-reply") || "";
      if (!note || !draft) return;
      note.value = draft;
      note.dispatchEvent(new Event("input", { bubbles: true }));
      note.focus();
    });
  });

  document.querySelectorAll("[data-fill-ai-followup]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var form = document.getElementById("adminFollowupForm");
      if (!form) return;
      var setVal = function (sel, val) {
        var el = form.querySelector(sel);
        if (el && val !== null) el.value = val;
      };
      setVal('[name="title"]', btn.getAttribute("data-ai-title"));
      setVal('[name="category"]', btn.getAttribute("data-ai-category"));
      setVal('[name="priority"]', btn.getAttribute("data-ai-priority"));
      setVal('[name="due_date"]', btn.getAttribute("data-ai-due"));
      setVal('[name="instructions"]', btn.getAttribute("data-ai-instructions"));
      form.scrollIntoView({ behavior: "smooth", block: "center" });
      var titleInput = form.querySelector('[name="title"]');
      if (titleInput) titleInput.focus();
    });
  });
})();
