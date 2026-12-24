/*
 * Saha+ heartbeat, loaded by every module.
 *  1. Every click plays a short "lub-dub" (made with Web Audio, no sound file) and shows a beating heart.
 *  2. A button turns the sound on and off; the choice is remembered on this browser.
 *  3. An electrocardiogram follows the mouse, behind the heart cursor (not with "reduce motion", not on touch screens).
 *  4. The sound stays silent while the microphone is recording, so it never ends up in a SafeSpace session.
 */
(() => {
  'use strict';
  const KEY = 'saha-heartbeat';
  const HEART = 'M12 21C8.800 18.200 3 14.200 3 9c0-3.200 2.400-5.200 4.700-5.200 1.900 0 3.500 1.100 4.300 2.700.8-1.600 2.400-2.700 4.300-2.700C18.600 3.800 21 5.800 21 9c0 5.200-5.800 9.200-9 12Z';
  const calm = matchMedia('(prefers-reduced-motion: reduce)');
  let on = true;
  try { on = localStorage.getItem(KEY) !== 'off'; } catch (_) { /* private window: sound on, not remembered */ }

  /* ---------- Silent while a microphone is live ---------- */
  const mics = new Set();
  const media = navigator.mediaDevices;
  if (media && media.getUserMedia) {
    const ask = media.getUserMedia.bind(media);
    media.getUserMedia = async (constraints) => {
      const stream = await ask(constraints);
      stream.getAudioTracks().forEach((track) => mics.add(track));
      return stream;
    };
  }
  const recording = () => [...mics].some((track) => track.readyState === 'live');

  /* ---------- The sound ---------- */
  let audio = null;
  function thump(start, pitch, length, volume) {
    const tone = audio.createOscillator();
    const muffle = audio.createBiquadFilter();
    const level = audio.createGain();
    tone.type = 'triangle';                              // a few overtones, so small laptop speakers can play it
    tone.frequency.setValueAtTime(pitch, start);
    tone.frequency.exponentialRampToValueAtTime(pitch * .42, start + length);
    muffle.type = 'lowpass'; muffle.frequency.value = 420;
    level.gain.setValueAtTime(.0001, start);
    level.gain.exponentialRampToValueAtTime(volume, start + .012);
    level.gain.exponentialRampToValueAtTime(.0001, start + length);
    tone.connect(muffle).connect(level).connect(audio.destination);
    tone.start(start); tone.stop(start + length + .02);
  }
  function heartbeat() {
    if (!on || recording()) { return; }
    const Context = window.AudioContext || window.webkitAudioContext;
    if (!Context) { return; }
    audio = audio || new Context();
    if (audio.state === 'suspended') { audio.resume(); }
    const now = audio.currentTime + .005;
    thump(now, 138, .17, .75);                           // lub
    thump(now + .15, 168, .13, .5);                      // dub
  }

  /* ---------- The small heart where you click ---------- */
  function ring(x, y) {
    if (calm.matches) { return; }
    const heart = document.createElement('span');
    heart.className = 'pulse-ring'; heart.setAttribute('aria-hidden', 'true'); heart.textContent = '\u{1FAC0}';
    heart.style.left = x + 'px'; heart.style.top = y + 'px';
    heart.addEventListener('animationend', () => heart.remove());
    document.body.append(heart);
  }

  /* ---------- The electrocardiogram drawn behind the moving heart ---------- */
  const TRAIL = { life: 1200, beat: 170, height: 34, step: 1.5 };   // ms on screen, px per heartbeat, px of the tall spike, px between points
  let spikeNext = () => {};                                         // a click makes the next spike come at once
  // One heartbeat, u going from 0 to 1: small P wave, sharp Q-R-S spike, rounded T wave.
  const wave = (u, middle, width, size) => size * Math.exp(-((u - middle) ** 2) / (2 * width * width));
  const ecg = (u) => wave(u, .2, .03, .13) + wave(u, .335, .011, -.16) + wave(u, .37, .013, 1) + wave(u, .41, .013, -.34) + wave(u, .6, .042, .24);

  function startTrail() {
    const canvas = document.createElement('canvas');
    const pen = canvas.getContext('2d');
    if (!pen) { return; }
    canvas.className = 'pulse-trail'; canvas.setAttribute('aria-hidden', 'true');
    document.body.append(canvas);
    const fit = () => {
      const ratio = Math.min(devicePixelRatio || 1, 2);
      canvas.width = Math.round(innerWidth * ratio); canvas.height = Math.round(innerHeight * ratio);
      pen.setTransform(ratio, 0, 0, ratio, 0, 0);
    };
    fit(); addEventListener('resize', fit);

    let points = [], mouse = null, soft = null, before = null, last = null;
    let dirX = 1, dirY = 0, side = 1, phase = 0, running = false;
    spikeNext = () => { if (phase < .28 || phase > .45) { phase = .28; } };

    function add(x, y, now) {
      const dx = x - last.x, dy = y - last.y, far = Math.hypot(dx, dy);
      if (far < TRAIL.step) { return; }
      const count = Math.floor(far / TRAIL.step);
      for (let i = 1; i <= count; i++) {
        // The direction turns gently, so the spikes stay clean in the curves.
        dirX += (dx / far - dirX) * .07; dirY += (dy / far - dirY) * .07;
        const size = Math.hypot(dirX, dirY) || 1;
        phase += TRAIL.step / TRAIL.beat;
        if (phase >= 1) { phase -= 1; }
        if ((phase < .1 || phase > .75) && Math.abs(dirX / size) > .15) { side = dirX > 0 ? 1 : -1; }   // spikes point up, whichever way the mouse goes
        const lift = ecg(phase) * TRAIL.height * side;
        const px = last.x + dx * i / count, py = last.y + dy * i / count;
        points.push({ x: px + dirY / size * lift, y: py - dirX / size * lift, t: now });
      }
      last = { x, y };
    }

    function stroke(now) {
      pen.clearRect(0, 0, innerWidth, innerHeight);
      const all = points.concat({ x: mouse.x, y: mouse.y, t: now });
      const layers = [['255, 255, 255', 6, .4], ['232, 30, 80', 2.6, 1]];       // white halo first, so the line also shows on blue
      pen.lineJoin = 'round'; pen.lineCap = 'butt';
      for (const [colour, width, strength] of layers) {
        let i = 1;
        while (i < all.length) {
          const level = Math.ceil((1 - (now - all[i].t) / TRAIL.life) * 20);
          pen.beginPath(); pen.moveTo(all[i - 1].x, all[i - 1].y);
          while (i < all.length && Math.ceil((1 - (now - all[i].t) / TRAIL.life) * 20) === level) { pen.lineTo(all[i].x, all[i].y); i++; }
          const fade = Math.max(0, level / 20);
          pen.strokeStyle = 'rgba(' + colour + ', ' + fade * strength + ')'; pen.lineWidth = width * (.45 + .55 * fade);
          pen.stroke();
        }
      }
    }

    function frame(now) {
      const next = { x: soft.x + (mouse.x - soft.x) * .55, y: soft.y + (mouse.y - soft.y) * .55 };
      // Curve through the middles of the last positions: a fast mouse still draws a round line.
      const from = { x: (before.x + soft.x) / 2, y: (before.y + soft.y) / 2 }, to = { x: (soft.x + next.x) / 2, y: (soft.y + next.y) / 2 };
      const parts = Math.max(1, Math.ceil(Math.hypot(to.x - from.x, to.y - from.y) / 12));
      for (let i = 1; i <= parts; i++) {
        const k = i / parts, m = 1 - k;
        add(m * m * from.x + 2 * m * k * soft.x + k * k * to.x, m * m * from.y + 2 * m * k * soft.y + k * k * to.y, now);
      }
      before = soft; soft = next;
      points = points.filter((point) => now - point.t < TRAIL.life);
      if (points.length) { stroke(now); requestAnimationFrame(frame); return; }
      pen.clearRect(0, 0, innerWidth, innerHeight);
      if (Math.hypot(mouse.x - soft.x, mouse.y - soft.y) > 1) { requestAnimationFrame(frame); } else { running = false; }
    }

    addEventListener('pointermove', (event) => {
      if (event.pointerType !== 'mouse' || calm.matches) { return; }
      mouse = { x: event.clientX, y: event.clientY };
      if (running) { return; }
      soft = before = last = { ...mouse };
      if (!points.length) { points = [{ ...mouse, t: performance.now() }]; }
      running = true; requestAnimationFrame(frame);
    }, { passive: true });
  }

  let lastBeat = 0;
  const beat = () => { lastBeat = performance.now(); spikeNext(); heartbeat(); };
  // Mouse: on press, so the sound starts at once. Touch and keyboard: on the click itself.
  addEventListener('pointerdown', (event) => {
    if (event.pointerType !== 'mouse' || event.button !== 0) { return; }
    beat(); ring(event.clientX, event.clientY);
  }, { capture: true, passive: true });
  addEventListener('click', (event) => {
    if (!event.isTrusted || performance.now() - lastBeat < 900) { return; }
    beat();
    if (event.detail) { ring(event.clientX, event.clientY); }
  }, { capture: true, passive: true });

  // Opening another page would cut the sound: let the beat finish first (about a quarter of a second).
  addEventListener('click', (event) => {
    if (!on || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) { return; }
    const link = event.target.closest && event.target.closest('a[href]');
    if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self') || link.origin !== location.origin) { return; }
    if (link.hash && link.pathname === location.pathname && link.search === location.search) { return; }
    const wait = 290 - (performance.now() - lastBeat);
    if (wait <= 0) { return; }
    event.preventDefault();
    setTimeout(() => { location.href = link.href; }, wait);
  });

  /* ---------- Sound on / off ---------- */
  function addSwitch() {
    const button = document.createElement('button');
    button.type = 'button'; button.className = 'pulse-switch';
    button.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' + HEART + '"/><path class="pulse-switch__off" d="M4 3.500 20.500 20"/></svg><span></span>';
    const paint = () => {
      button.setAttribute('aria-pressed', String(on));
      button.title = on ? 'Turn the heartbeat sound off' : 'Turn the heartbeat sound on';
      button.setAttribute('aria-label', 'Heartbeat sound');
      button.lastChild.textContent = on ? 'Sound on' : 'Sound off';
    };
    button.addEventListener('click', () => {
      on = !on;
      try { localStorage.setItem(KEY, on ? 'on' : 'off'); } catch (_) { /* works until the page changes */ }
      paint();
      if (on) { beat(); }
    });
    paint();
    const home = document.querySelector('.sp-sidebar__footer, .admin-topbar, .main-nav, .ht-topbar, .ht-admin-header nav');
    if (home) { home.append(button); } else { button.classList.add('pulse-switch--floating'); document.body.append(button); }
  }
  const begin = () => { addSwitch(); startTrail(); };
  if (document.body) { begin(); } else { addEventListener('DOMContentLoaded', begin); }
})();
