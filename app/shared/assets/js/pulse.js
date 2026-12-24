/*
 * Saha+ heartbeat, loaded by every module.
 *  1. Every click plays a short "lub-dub" (made with Web Audio, no sound file) and shows a small heart.
 *  2. A button turns the sound on and off; the choice is remembered on this browser.
 *  3. The sound stays silent while the microphone is recording, so it never ends up in a SafeSpace session.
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
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('class', 'pulse-ring'); svg.setAttribute('aria-hidden', 'true');
    svg.style.left = x + 'px'; svg.style.top = y + 'px';
    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('d', HEART); svg.append(path);
    svg.addEventListener('animationend', () => svg.remove());
    document.body.append(svg);
  }

  let lastBeat = 0;
  const beat = () => { lastBeat = performance.now(); heartbeat(); };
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
  if (document.body) { addSwitch(); } else { addEventListener('DOMContentLoaded', addSwitch); }
})();
