/* Body Atlas – Front Office interactions */
(() => {
    'use strict';

    const toast = (message) => (window.spToast ? window.spToast(message) : alert(message));

    /* ---------- Front Office symptom search validation (mirrors PHP) ---------- */
    const searchForm = document.querySelector('form[data-validate-form="atlas-search"]');
    if (searchForm) {
      const qInput = searchForm.elements.q;
      const sevSelect = searchForm.elements.severity;
      const fb = searchForm.querySelector('[data-client-error="q"]');
      const showSearchError = (msg) => {
        qInput.classList.toggle('is-invalid', msg !== '');
        if (fb) {
          fb.textContent = msg;
          fb.classList.toggle('d-block', msg !== '');
        }
      };
      qInput?.addEventListener('input', () => showSearchError(''));
      sevSelect?.addEventListener('change', () => showSearchError(''));

      searchForm.addEventListener('submit', (event) => {
        const q = qInput.value.trim();
        const sev = sevSelect ? sevSelect.value : '';
        if (q === '' && sev === '') {
          event.preventDefault();
          showSearchError('Enter a keyword (at least 2 characters) or pick a severity level.');
          qInput.focus();
        } else if (q !== '' && (q.length < 2 || q.length > 80)) {
          event.preventDefault();
          showSearchError('Enter between 2 and 80 characters to search symptoms.');
          qInput.focus();
        }
      });
    }

    /* ---------- Body atlas: layer toggle + hotspot/card highlight ---------- */
    const atlas = document.querySelector('.atlas');
    if (atlas) {
      const title = document.getElementById('atlasLayerTitle');
      atlas.querySelectorAll('[data-layer-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
          atlas.dataset.layer = btn.dataset.layerBtn;
          atlas.querySelectorAll('[data-layer-btn]').forEach((b) => {
            const active = b === btn;
            b.classList.toggle('is-active', active);
            b.setAttribute('aria-selected', String(active));
          });
          if (title) title.textContent = btn.textContent.trim();
        });
      });

      // Hovering a hotspot highlights its card, and the other way round.
      const setHighlight = (slug, on) => {
        atlas.querySelectorAll(`[data-organ="${slug}"], [data-organ-card="${slug}"]`).forEach((el) => el.classList.toggle('is-highlighted', on));
      };
      atlas.querySelectorAll('[data-organ], [data-organ-card]').forEach((el) => {
        const slug = el.dataset.organ || el.dataset.organCard;
        el.addEventListener('mouseenter', () => setHighlight(slug, true));
        el.addEventListener('mouseleave', () => setHighlight(slug, false));
        el.addEventListener('focus', () => setHighlight(slug, true));
        el.addEventListener('blur', () => setHighlight(slug, false));
      });

      // Native tooltip with the organ name on each hotspot.
      atlas.querySelectorAll('.atlas-hotspot').forEach((spot) => {
        const t = document.createElementNS('http://www.w3.org/2000/svg', 'title');
        t.textContent = spot.getAttribute('aria-label');
        spot.prepend(t);
      });

      // Fullscreen 3D BodyExplorer modal (lazy-loads iframe on first open)
      const open3d = document.getElementById('open3dExplorer');
      const close3d = document.getElementById('close3dExplorer');
      const modal3d = document.getElementById('atlas3dModal');
      const frame3d = document.getElementById('atlas3dFrame');

      const set3dOpen = (show) => {
        if (!modal3d) return;
        modal3d.hidden = !show;
        document.body.style.overflow = show ? 'hidden' : '';
        if (show && frame3d && !frame3d.getAttribute('src')) {
          frame3d.setAttribute('src', frame3d.dataset.src || '');
        }
      };

      open3d?.addEventListener('click', () => set3dOpen(true));
      close3d?.addEventListener('click', () => set3dOpen(false));
      modal3d?.addEventListener('click', (event) => {
        if (event.target === modal3d) set3dOpen(false);
      });
      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal3d && !modal3d.hidden) set3dOpen(false);
      });
    }

    /* ---------- Organ page: symptom explorer + 3-tier clinical triage business rule ---------- */
    const summary = document.getElementById('symptomSummary');
    if (summary) {
      const organPage = document.querySelector('.organ-page');
      const specialty = organPage?.dataset.organSpecialty || 'Specialist';
      const badges = document.getElementById('symptomBadges');
      const badgeFor = (level) => badges.content.querySelector(`[data-level="${level}"]`).cloneNode(true);

      const render = () => {
        const selected = [...document.querySelectorAll('.symptom-tag[aria-pressed="true"]')];
        summary.innerHTML = '';
        if (selected.length === 0) {
          summary.innerHTML = '<p class="mb-0 text-muted">No symptom selected yet.</p>';
          return;
        }

        const list = document.createElement('ul');
        let highCount = 0;
        let mediumCount = 0;
        let lowCount = 0;

        selected.forEach((tag) => {
          const sev = tag.dataset.severity;
          if (sev === 'high') highCount++;
          else if (sev === 'medium') mediumCount++;
          else lowCount++;

          const li = document.createElement('li');
          li.append(badgeFor(sev));
          const text = document.createElement('span');
          const strong = document.createElement('strong');
          strong.textContent = tag.dataset.symptom;
          text.append(strong, ' – ', tag.dataset.description);
          li.append(text);
          list.append(li);
        });
        summary.append(list);

        // Advanced business rule: 3-tier multi-symptom clinical triage
        const alert = document.createElement('div');
        alert.setAttribute('role', 'alert');
        if (highCount > 0 || mediumCount >= 3) {
          alert.className = 'sp-alert sp-alert--danger mt-3';
          alert.textContent = `Urgent triage (${selected.length} symptom${selected.length > 1 ? 's' : ''}): One or more selected symptoms require rapid medical evaluation (${specialty}). If symptoms are sudden or severe, call 190 (SAMU) immediately.`;
        } else if (mediumCount > 0 || lowCount >= 3) {
          alert.className = 'sp-alert mt-3';
          alert.textContent = `Medical consultation recommended (${selected.length} symptom${selected.length > 1 ? 's' : ''}): Schedule an appointment with a ${specialty} specialist if these symptoms persist or worsen.`;
        } else {
          alert.className = 'sp-alert mt-3';
          alert.textContent = `Self-care & monitoring (${selected.length} mild symptom${selected.length > 1 ? 's' : ''}): Rest, follow the daily prevention habits below, and consult a ${specialty} doctor if symptoms do not improve.`;
        }
        summary.append(alert);
      };

      document.querySelectorAll('.symptom-tag').forEach((tag) => {
        tag.addEventListener('click', () => {
          tag.setAttribute('aria-pressed', String(tag.getAttribute('aria-pressed') !== 'true'));
          render();
        });
      });
    }
  })();
