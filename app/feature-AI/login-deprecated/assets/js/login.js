(function () {
  "use strict";

  var shell = document.getElementById("login-shell");
  var panel = document.getElementById("welcome-panel");
  var canvas = document.getElementById("plus-canvas");
  var loginView = document.getElementById("login-view");
  var registerView = document.getElementById("register-view");
  var registerForm = document.getElementById("register-form");
  if (!shell || !panel || !canvas || !loginView || !registerView) return;

  /* ---------- Login <-> register view switch (same behaviour as the original) ---------- */
  var motionTimer = null;

  function switchView(showRegister) {
    shell.classList.toggle("is-registering", showRegister);

    loginView.classList.toggle("is-visible", !showRegister);
    loginView.classList.toggle("is-hidden", showRegister);
    loginView.setAttribute("aria-hidden", String(showRegister));

    registerView.classList.toggle("is-visible", showRegister);
    registerView.classList.toggle("is-hidden", !showRegister);
    registerView.setAttribute("aria-hidden", String(!showRegister));

    panel.classList.add("panel-in-motion");
    canvas.classList.add("signs-in-motion");
    if (motionTimer) clearTimeout(motionTimer);
    motionTimer = setTimeout(function () {
      panel.classList.remove("panel-in-motion");
      canvas.classList.remove("signs-in-motion");
    }, 900);
  }

  document.querySelectorAll("[data-switch-view]").forEach(function (link) {
    link.addEventListener("click", function (event) {
      event.preventDefault();
      switchView(link.getAttribute("data-switch-view") === "register");
    });
  });

  // The register form is visual only, as in the original screen.
  if (registerForm) {
    registerForm.addEventListener("submit", function (event) { event.preventDefault(); });
  }

  /* ---------- Plus-sign particle field + heartbeat line (ported from page.tsx) ---------- */
  var context = canvas.getContext("2d", { alpha: true });
  if (!context) return;

  var width = 0;
  var height = 0;
  var pointerX = -1000;
  var pointerY = -1000;
  var lastDraw = 0;
  var dpr = Math.min(window.devicePixelRatio || 1, 1.5);

  function resize() {
    var bounds = panel.getBoundingClientRect();
    width = bounds.width;
    height = bounds.height;
    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(height * dpr);
    context.setTransform(dpr, 0, 0, dpr, 0, 0);
  }

  panel.addEventListener("pointermove", function (event) {
    var bounds = panel.getBoundingClientRect();
    pointerX = event.clientX - bounds.left;
    pointerY = event.clientY - bounds.top;
  }, { passive: true });
  panel.addEventListener("pointerleave", function () { pointerX = pointerY = -1000; }, { passive: true });

  if (typeof ResizeObserver !== "undefined") {
    new ResizeObserver(resize).observe(panel);
  } else {
    window.addEventListener("resize", resize);
  }
  resize();

  function gaussian(position, center, spread) {
    return Math.exp(-Math.pow((position - center) / spread, 2));
  }

  function draw(time) {
    requestAnimationFrame(draw);
    if (document.hidden || time - lastDraw < 32) return;
    lastDraw = time;
    context.clearRect(0, 0, width, height);

    var spacing = 19;
    var radius = 125;
    var phase = time / 1000;
    context.lineWidth = 1.25;

    for (var y = spacing / 2, row = 0; y < height; y += spacing, row++) {
      for (var x = spacing / 2, column = 0; x < width; x += spacing, column++) {
        var distance = Math.hypot(x - pointerX, y - pointerY);
        var influence = Math.max(0, 1 - distance / radius);
        var blink = 0.5 + 0.5 * Math.sin(phase * 2.1 + row * 1.71 + column * 2.37);
        var alpha = 0.13 + blink * 0.11 + influence * 0.7;
        var size = 2.2 + influence * 3.4;
        var push = influence * 6;
        var angle = Math.atan2(y - pointerY, x - pointerX);
        var px = x + Math.cos(angle) * push;
        var py = y + Math.sin(angle) * push;
        context.strokeStyle = "rgba(193, 239, 205, " + alpha + ")";
        context.beginPath();
        context.moveTo(px - size, py);
        context.lineTo(px + size, py);
        context.moveTo(px, py - size);
        context.lineTo(px, py + size);
        context.stroke();
      }
    }

    var beatWidth = 188;
    var baseline = height * 0.52;
    var amplitude = Math.min(34, height * 0.075);
    var speed = 72;
    var head = (time / 1000 * speed) % (width + 1);
    var trailLength = Math.min(290, width);

    if (head > 0) {
      var start = Math.max(0, head - trailLength);
      var gradient = context.createLinearGradient(start, 0, head, 0);
      gradient.addColorStop(0, "rgba(193, 239, 205, 0)");
      gradient.addColorStop(0.72, "rgba(193, 239, 205, 0.38)");
      gradient.addColorStop(1, "rgba(220, 255, 228, 0.92)");
      context.beginPath();
      for (var bx = start; bx <= head; bx += 2) {
        var beatPosition = ((bx % beatWidth) + beatWidth) % beatWidth;
        var beat =
          0.16 * gaussian(beatPosition, 45, 10) -
          0.2 * gaussian(beatPosition, 78, 3.2) +
          1.05 * gaussian(beatPosition, 84, 2.3) -
          0.38 * gaussian(beatPosition, 91, 3.2) +
          0.3 * gaussian(beatPosition, 119, 13);
        var by = baseline - beat * amplitude;
        if (bx === start) context.moveTo(bx, by);
        else context.lineTo(bx, by);
      }
      context.strokeStyle = gradient;
      context.lineWidth = 1.8;
      context.shadowColor = "rgba(164, 237, 186, 0.58)";
      context.shadowBlur = 7;
      context.stroke();
      context.shadowBlur = 0;
    }
  }

  requestAnimationFrame(draw);
})();
