(() => {
  'use strict';

  /*
   * Spinner (front office) / preloader (back office).
   * It must never stay on screen, so it is hidden:
   *   - as soon as the page structure is ready (DOMContentLoaded), not only at the "load" event,
   *     because "load" also waits for fonts and CDN files and can take very long on a slow network;
   *   - again at "load";
   *   - when the page is shown again from the browser cache (Back / Forward button: "pageshow");
   *   - after 3 seconds at the latest.
   * shell.css adds one more safety net that does not need JavaScript at all.
   */
  const hideLoaders = () => {
    document.querySelectorAll('#spinner, #preloader').forEach((el) => el.classList.add('is-hidden'));
  };
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', hideLoaders); }
  else { hideLoaders(); }
  window.addEventListener('load', hideLoaders);
  window.addEventListener('pageshow', hideLoaders);
  window.setTimeout(hideLoaders, 3000);

  // Back to top button (front office footer).
  const backToTop = document.getElementById('backToTop');
  if (backToTop) {
    const toggle = () => { backToTop.hidden = window.scrollY < 300; };
    window.addEventListener('scroll', toggle, { passive: true });
    backToTop.addEventListener('click', (event) => {
      event.preventDefault();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    toggle();
  }
})();
