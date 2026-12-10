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
          window.SahaAtlas3D?.setLayer(btn.dataset.layerBtn);
        });
      });

      // Hovering a hotspot highlights its card & 3D organ, and the other way round.
      const setHighlight = (slug, on) => {
        atlas.querySelectorAll(`[data-organ="${slug}"], [data-organ-card="${slug}"]`).forEach((el) => el.classList.toggle('is-highlighted', on));
        window.SahaAtlas3D?.highlightOrgan(slug, on);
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

      // 3D / 2D view mode switcher
      const stage3d = document.getElementById('atlas3dStage');
      const stage2d = document.getElementById('atlas2dStage');
      const viewLabel = document.getElementById('atlasViewLabel');
      atlas.querySelectorAll('[data-view-mode]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const mode = btn.dataset.viewMode;
          atlas.querySelectorAll('[data-view-mode]').forEach((b) => {
            const active = b === btn;
            b.classList.toggle('is-active', active);
            b.setAttribute('aria-pressed', String(active));
          });
          if (stage3d) stage3d.hidden = mode !== '3d';
          if (stage2d) stage2d.hidden = mode !== '2d';
          if (viewLabel) viewLabel.textContent = mode === '3d' ? '3D Interactive Atlas' : '2D Anatomical Map';
        });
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
