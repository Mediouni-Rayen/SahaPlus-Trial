/*
 * Guided tour video of the home page.
 *  1. Two blue doors cover the player; they swing open when the visitor presses play.
 *  2. The chapter list jumps to a moment of the video and shows the current one.
 *  3. The subtitles buttons choose English, French, Arabic or none (remembered on this browser).
 * Without JavaScript the normal video player stays visible, with its own subtitles menu.
 */
(() => {
  'use strict';
  const video = document.getElementById('tourVideo');
  const screen = document.getElementById('tourScreen');
  if (!video || !screen) { return; }
  const KEY = 'saha-tour-subtitles';

  /* ---------- Doors ---------- */
  const doors = ['left', 'right'].map((side) => {
    const door = document.createElement('div');
    door.className = 'tour__door tour__door--' + side;
    door.style.backgroundImage = 'url("' + video.poster + '")';
    return door;
  });
  const playButton = document.createElement('button');
  playButton.type = 'button';
  playButton.className = 'tour__play';
  playButton.innerHTML = '<span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.500v13L19 12Z"/></svg>Play the tour</span>';
  screen.append(...doors, playButton);
  screen.classList.add('is-closed');

  function play(second) {
    if (screen.classList.contains('is-closed')) {
      screen.classList.remove('is-closed');
      screen.classList.add('is-opening');
      setTimeout(() => doors.forEach((door) => door.remove()), 900);
      playButton.remove();
      video.focus({ preventScroll: true });
    }
    if (second !== undefined) { video.currentTime = second; }
    const started = video.play();
    if (started) { started.catch(() => { /* the browser refused: the player controls stay available */ }); }
  }
  playButton.addEventListener('click', () => play());
  document.querySelectorAll('[data-tour-play]').forEach((link) => link.addEventListener('click', (event) => {
    event.preventDefault();
    document.getElementById('tour').scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
    play();
  }));

  /* ---------- Chapters ---------- */
  const chapters = [...document.querySelectorAll('[data-tour-time]')];
  chapters.forEach((button) => button.addEventListener('click', () => {
    play(Number(button.dataset.tourTime));
    const box = screen.getBoundingClientRect();
    if (box.top < 0 || box.bottom > innerHeight) { screen.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
  }));
  video.addEventListener('timeupdate', () => {
    const current = chapters.filter((button) => Number(button.dataset.tourTime) <= video.currentTime + .3).pop();
    chapters.forEach((button) => button.setAttribute('aria-current', String(button === current)));
  });

  /* ---------- Subtitles ---------- */
  const languages = [...document.querySelectorAll('[data-tour-subtitles]')];
  const tracks = [...video.textTracks];
  function subtitles(language) {
    tracks.forEach((track) => { track.mode = track.language === language ? 'showing' : 'disabled'; });
  }
  // Also follows the subtitles menu of the player itself.
  function paint() {
    const shown = tracks.find((track) => track.mode === 'showing');
    languages.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.tourSubtitles === (shown ? shown.language : ''))));
  }
  languages.forEach((button) => button.addEventListener('click', () => {
    subtitles(button.dataset.tourSubtitles);
    try { localStorage.setItem(KEY, button.dataset.tourSubtitles); } catch (_) { /* private window: not remembered */ }
    paint();
  }));
  video.textTracks.addEventListener('change', paint);
  let saved = 'en';
  try { saved = localStorage.getItem(KEY) ?? 'en'; } catch (_) { /* English */ }
  subtitles(saved);
  paint();
})();
