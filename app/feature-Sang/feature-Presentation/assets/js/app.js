// Met en surbrillance le lien du menu correspondant à la section visible
(function () {
  const links = [...document.querySelectorAll('header nav a')];
  const map = new Map(links.map(a => [a.getAttribute('href').slice(1), a]));
  const io = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (en.isIntersecting) {
        links.forEach(a => a.classList.remove('on'));
        const a = map.get(en.target.id);
        if (a) a.classList.add('on');
      }
    });
  }, { rootMargin: '-45% 0px -50% 0px' });
  map.forEach((_, id) => { const s = document.getElementById(id); if (s) io.observe(s); });
})();
