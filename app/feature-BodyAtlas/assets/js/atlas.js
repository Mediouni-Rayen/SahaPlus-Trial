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

      // Fullscreen BodyParts3D 4.0 Human Atlas modal (portal to <body> so it sits above .sp-topbar)
      const open3d = document.getElementById('open3dExplorer');
      const close3d = document.getElementById('close3dExplorer');
      const modal3d = document.getElementById('atlas3dModal');
      const frame3d = document.getElementById('atlas3dFrame');
      if (modal3d && modal3d.parentElement !== document.body) {
        document.body.appendChild(modal3d);
      }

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

      // Advanced Business Feature #1: Interactive 3D Multi-Organ Severity Heatmap
      const heatmapEl = document.getElementById('atlasHeatmap');
      if (heatmapEl) {
        const rank = { low: 1, medium: 2, high: 3 };
        const resultEl = document.getElementById('heatmapResult');
        const clearBtn = document.getElementById('heatmapClear');

        const updateHeatmap = () => {
          const picked = [...heatmapEl.querySelectorAll('.heatmap-chip[aria-pressed="true"]')];
          const map = {};
          const specialties = new Set();
          let high = 0;
          let medium = 0;

          picked.forEach((chip) => {
            const slug = chip.dataset.hmOrgan;
            const sev = chip.dataset.hmSeverity || 'low';
            if (sev === 'high') high++;
            else if (sev === 'medium') medium++;
            specialties.add(chip.dataset.hmSpecialty);
            if (!map[slug] || rank[sev] > rank[map[slug]]) {
              map[slug] = sev;
            }
          });

          window.SahaAtlas3D?.setHeatmap(map);
          if (clearBtn) clearBtn.hidden = picked.length === 0;
          if (!resultEl) return;

          if (picked.length === 0) {
            resultEl.hidden = true;
            resultEl.innerHTML = '';
            return;
          }

          resultEl.hidden = false;
          const specList = [...specialties].join(', ');
          const level = (high > 0 || medium >= 3) ? 'urgent' : ((medium > 0 || picked.length >= 3) ? 'consult' : 'self_care');
          const alertClass = level === 'urgent' ? 'sp-alert sp-alert--danger' : 'sp-alert';
          const text = level === 'urgent'
            ? `Urgent 3D Triage (${picked.length} symptom${picked.length > 1 ? 's' : ''} across ${Object.keys(map).length} organ${Object.keys(map).length > 1 ? 's' : ''}): Seek rapid evaluation (${specList}). If sudden or severe, call 190 (SAMU).`
            : level === 'consult'
              ? `Specialist Consultation Recommended (${picked.length} symptoms): Affected organs are highlighted on the 3D body. Recommended specialties: ${specList}.`
              : `Self-Care & Monitoring (${picked.length} mild symptom${picked.length > 1 ? 's' : ''}): Click any highlighted organ in 3D for healthy habits and vital ranges.`;

          resultEl.innerHTML = '';
          const box = document.createElement('div');
          box.className = alertClass;
          box.setAttribute('role', 'alert');
          box.textContent = text;
          resultEl.append(box);
        };

        heatmapEl.querySelectorAll('.heatmap-chip').forEach((chip) => {
          chip.addEventListener('click', () => {
            chip.setAttribute('aria-pressed', String(chip.getAttribute('aria-pressed') !== 'true'));
            updateHeatmap();
          });
        });

        clearBtn?.addEventListener('click', () => {
          heatmapEl.querySelectorAll('.heatmap-chip[aria-pressed="true"]').forEach((c) => c.setAttribute('aria-pressed', 'false'));
          updateHeatmap();
        });
      }
    }

    /* ---------- Organ page: symptom explorer + 3-tier clinical triage + save & printable report ---------- */
    const summary = document.getElementById('symptomSummary');
    if (summary) {
      const organPage = document.querySelector('.organ-page');
      const organId = Number(organPage?.dataset.organId || 0);
      const organName = organPage?.dataset.organName || 'Organ';
      const specialty = organPage?.dataset.organSpecialty || 'Specialist';
      const csrfToken = organPage?.dataset.csrf || '';
      const triageUrl = organPage?.dataset.triageUrl || '';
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
        let triageText = '';
        if (highCount > 0 || mediumCount >= 3) {
          alert.className = 'sp-alert sp-alert--danger mt-3';
          triageText = `Urgent triage (${selected.length} symptom${selected.length > 1 ? 's' : ''}): One or more selected symptoms require rapid medical evaluation (${specialty}). If symptoms are sudden or severe, call 190 (SAMU) immediately.`;
        } else if (mediumCount > 0 || lowCount >= 3) {
          alert.className = 'sp-alert mt-3';
          triageText = `Medical consultation recommended (${selected.length} symptom${selected.length > 1 ? 's' : ''}): Schedule an appointment with a ${specialty} specialist if these symptoms persist or worsen.`;
        } else {
          alert.className = 'sp-alert mt-3';
          triageText = `Self-care & monitoring (${selected.length} mild symptom${selected.length > 1 ? 's' : ''}): Rest, follow the daily prevention habits below, and consult a ${specialty} doctor if symptoms do not improve.`;
        }
        alert.textContent = triageText;
        summary.append(alert);

        // Save assessment to MySQL + Print / Save PDF Pre-Consultation Report
        const actions = document.createElement('div');
        actions.className = 'triage-actions';

        const saveBtn = document.createElement('button');
        saveBtn.type = 'button';
        saveBtn.className = 'sp-button';
        saveBtn.textContent = 'Save triage assessment';

        const printBtn = document.createElement('button');
        printBtn.type = 'button';
        printBtn.className = 'sp-button sp-button--outline';
        printBtn.textContent = 'Print / PDF clinical summary';

        const statusEl = document.createElement('span');
        statusEl.className = 'triage-save-status';
        statusEl.setAttribute('aria-live', 'polite');

        saveBtn.addEventListener('click', async () => {
          if (!triageUrl || !organId) return;
          saveBtn.disabled = true;
          statusEl.textContent = 'Saving…';
          try {
            const ids = selected.map((t) => Number(t.dataset.symptomId)).filter((n) => n > 0);
            const res = await fetch(triageUrl, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ csrf: csrfToken, organId, symptomIds: ids }),
            });
            const data = await res.json();
            if (res.ok && data.ok) {
              statusEl.textContent = data.saved
                ? `Saved to clinical analytics (${data.timestamp}).`
                : 'Assessment evaluated (run database/install.php to persist).';
              toast('Triage assessment recorded.');
            } else {
              statusEl.textContent = data.error || 'Could not save assessment.';
              saveBtn.disabled = false;
            }
          } catch (_) {
            statusEl.textContent = 'Network error while saving.';
            saveBtn.disabled = false;
          }
        });

        printBtn.addEventListener('click', () => {
          const rows = selected.map((t) => `<li><strong>${t.dataset.symptom}</strong> (${t.dataset.severity.toUpperCase()}): ${t.dataset.description}</li>`).join('');
          const w = window.open('', '_blank', 'width=760,height=720');
          if (!w) { window.print(); return; }
          w.document.write(`<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Saha+ Pre-Consultation Summary – ${organName}</title>
            <style>body{font-family:system-ui,sans-serif;color:#131b36;max-width:680px;margin:2rem auto;padding:0 1.2rem;line-height:1.55}
            h1{color:#143a8c;margin-bottom:.2rem}.meta{color:#55607d;font-size:.9rem;margin-bottom:1.5rem}
            .box{padding:1rem 1.2rem;border-radius:12px;background:#f3f6fc;border-left:5px solid #143a8c;margin:1.2rem 0}
            ul{padding-left:1.2rem}li{margin:.4rem 0}.note{font-size:.82rem;color:#55607d;margin-top:2rem;border-top:1px solid #ddd;padding-top:.8rem}</style>
            </head><body><h1>Saha+ Pre-Consultation Summary</h1>
            <p class="meta">Organ: <strong>${organName}</strong> · Recommended Specialty: <strong>${specialty}</strong> · Generated: ${new Date().toLocaleString()}</p>
            <h2>Reported Symptoms (${selected.length})</h2><ul>${rows}</ul>
            <div class="box"><strong>Clinical Triage Recommendation:</strong><br>${triageText}</div>
            <p class="note">Disclaimer: This summary is generated by Saha+ Body Atlas for educational pre-consultation preparation only. It is not a medical diagnosis.</p>
            </body></html>`);
          w.document.close();
          w.focus();
          w.print();
        });

        actions.append(saveBtn, printBtn, statusEl);
        summary.append(actions);
      };

      document.querySelectorAll('.symptom-tag').forEach((tag) => {
        tag.addEventListener('click', () => {
          tag.setAttribute('aria-pressed', String(tag.getAttribute('aria-pressed') !== 'true'));
          render();
        });
      });
    }

    /* ---------- Business Feature #2: Interactive Vital Signs Self-Check Calculator ---------- */
    const vitalsForm = document.getElementById('vitalsCalcForm');
    const vitalsResults = document.getElementById('vitalsCalcResults');
    const vitalsWrap = document.getElementById('vitalsCalc');
    if (vitalsForm && vitalsResults && vitalsWrap) {
      const specialty = vitalsWrap.dataset.specialty || 'a specialist';

      vitalsForm.addEventListener('reset', () => {
        vitalsResults.hidden = true;
        vitalsResults.innerHTML = '';
      });

      vitalsForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const inputs = [...vitalsForm.querySelectorAll('input[data-vital-label]')];
        const evaluated = [];

        inputs.forEach((input) => {
          const raw = input.value.trim();
          if (raw === '') return;
          const val = Number(raw);
          if (!Number.isFinite(val)) return;

          const min = Number(input.dataset.vitalMin);
          const max = Number(input.dataset.vitalMax);
          const warnMin = Number(input.dataset.vitalWarnMin);
          const warnMax = Number(input.dataset.vitalWarnMax);

          let status = 'optimal';
          let badgeClass = 'sp-badge--info';
          let labelText = 'Optimal';
          let advice = `Within healthy range (${min}–${max} ${input.dataset.vitalUnit}).`;

          if (val < warnMin || val > warnMax) {
            status = 'attention';
            badgeClass = 'sp-badge--danger';
            labelText = 'Attention needed';
            advice = `Outside expected range (${min}–${max} ${input.dataset.vitalUnit}). Consider consulting ${specialty}.`;
          } else if (val < min || val > max) {
            status = 'borderline';
            badgeClass = 'sp-badge--warn';
            labelText = 'Borderline';
            advice = `Slightly outside ${min}–${max} ${input.dataset.vitalUnit}. Re-measure at rest and monitor.`;
          }

          evaluated.push({
            label: input.dataset.vitalLabel,
            unit: input.dataset.vitalUnit,
            val,
            status,
            badgeClass,
            labelText,
            advice,
          });
        });

        vitalsResults.innerHTML = '';
        if (evaluated.length === 0) {
          vitalsResults.hidden = false;
          vitalsResults.innerHTML = '<p class="mb-0 text-muted small">Enter at least one measurement above to evaluate your vitals.</p>';
          return;
        }

        evaluated.forEach((item) => {
          const row = document.createElement('div');
          row.className = 'vital-row';

          const left = document.createElement('div');
          const strong = document.createElement('strong');
          strong.textContent = `${item.label}: ${item.val} ${item.unit}`;
          const note = document.createElement('div');
          note.className = 'vital-row__note';
          note.textContent = item.advice;
          left.append(strong, note);

          const badge = document.createElement('span');
          badge.className = `sp-badge ${item.badgeClass}`;
          badge.textContent = item.labelText;

          row.append(left, badge);
          vitalsResults.append(row);
        });

        if (evaluated.some((i) => i.status === 'attention')) {
          const warn = document.createElement('div');
          warn.className = 'sp-alert sp-alert--danger mt-2';
          warn.setAttribute('role', 'alert');
          warn.textContent = `One or more readings are outside normal reference ranges. Please verify your measurement and consult a ${specialty} doctor (educational check only).`;
          vitalsResults.append(warn);
        }
        vitalsResults.hidden = false;
      });
    }
  })();
