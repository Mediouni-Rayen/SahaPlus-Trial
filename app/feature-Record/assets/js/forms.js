/*
 * SafeSpace – shared UI & form helpers (session pages and Back Office).
 * 1. Asks for confirmation before a delete form is sent: <form data-confirm="Question?">
 * 2. Validates the therapist's reply + inserts quick-reply starters: <form data-reply-form>
 * 3. Clickable timeline seeking on saved recordings: [data-seek-timeline]
 * 4. Status filter pills on My sessions: [data-session-filter]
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

  var filterBtns = document.querySelectorAll("[data-session-filter]");
  var list = document.querySelector("[data-session-list]");
  if (filterBtns.length && list) {
    var emptyMsg = document.getElementById("ssFilterEmpty");
    filterBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var wanted = btn.dataset.sessionFilter;
        var visible = 0;
        filterBtns.forEach(function (b) { b.classList.toggle("is-active", b === btn); });
        list.querySelectorAll("[data-status]").forEach(function (item) {
          var show = wanted === "all" || item.dataset.status === wanted;
          item.classList.toggle("hidden", !show);
          if (show) visible++;
        });
        if (emptyMsg) emptyMsg.classList.toggle("hidden", visible > 0);
      });
    });
  }
})();
