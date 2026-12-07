(() => {
  'use strict';

  // The answers are produced by the server (RAG pipeline: urgent triage -> retrieval -> LLM).
  // This file only sends the question to the JSON endpoint below and displays the reply.
  const disclaimer = 'Saha+ is educational. It does not diagnose or prescribe.';
  const storageKey = 'sahap-assistant-conversation';
  const FALLBACK_SOURCE_URL = 'https://www.who.int/';
  const REQUEST_TIMEOUT_MS = 60000;
  const DEFAULT_EMERGENCY_NUMBER = '190';

  const messages = document.getElementById('assistantMessages');
  let startNewConversation = false;   // true after "clear": the next question opens a new conversation in the logs

  // Sends one question. Resolves to { reply } on success or { error } (a message safe to show) on failure.
  const askServer = async (question) => {
    const controller = new AbortController();
    const timer = window.setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);
    try {
      const response = await fetch(messages.dataset.endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': messages.dataset.csrf || '' },
        body: JSON.stringify({ question, new_conversation: startNewConversation }),
        credentials: 'same-origin',
        signal: controller.signal,
      });
      let data = null;
      try { data = await response.json(); } catch (_) { /* not JSON */ }
      if (response.ok && data && data.ok === true && typeof data.answer === 'string' && ['neutral', 'outside', 'medical'].includes(data.kind)) {
        startNewConversation = false;
        return { reply: data };
      }
      const message = data && data.error && typeof data.error.message === 'string' ? data.error.message : '';
      return { error: message };
    } catch (_) {
      return { error: '' };   // network failure or timeout
    } finally {
      window.clearTimeout(timer);
    }
  };

  // A source is { label, url } (new replies) or a plain label (conversations stored before the RAG upgrade).
  const sourceLabel = (source) => (typeof source === 'string' ? source : String((source && source.label) || ''));
  const sourceHref = (source) => {
    const url = source && typeof source === 'object' ? String(source.url || '') : '';
    return /^https?:\/\//i.test(url) ? url : FALLBACK_SOURCE_URL;   // never a javascript: link
  };

  // Shown when the server cannot answer: no health information, but the emergency instruction stays visible.
  const unavailableReply = (detail) => ({
    kind: 'neutral',
    answer: `${detail || 'I can’t reach my health information right now. Please try again in a moment.'} If this is an emergency, call ${DEFAULT_EMERGENCY_NUMBER} (SAMU) now.`,
  });

  if (messages) {
    const form = document.getElementById('assistantForm');
    const input = document.getElementById('assistantInput');
    const typing = document.getElementById('typingIndicator');
    const chat = document.querySelector('.assistant-chat');
    const emptyState = document.getElementById('assistantEmptyState');
    const sendButton = document.getElementById('sendButton');
    const history = [];
    const accountHistory = messages.dataset.accountHistory === '1';
    const persist = () => { if (accountHistory) return; try { sessionStorage.setItem(storageKey, JSON.stringify(history)); } catch (_) { /* Storage may be unavailable in private contexts. */ } };
    const addText = (parent, tag, text, className = '') => {
      const node = document.createElement(tag);
      if (className) node.className = className;
      node.textContent = text;
      parent.appendChild(node);
      return node;
    };
    const appendUser = (text, save = true) => {
      const article = document.createElement('article'); article.className = 'message message--user'; article.dataset.history = 'true'; article.dataset.role = 'user';
      const bubble = addText(article, 'div', text, 'message__bubble'); bubble.setAttribute('dir', 'auto');
      addText(article, 'time', new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }), 'message__time');
      messages.appendChild(article); messages.scrollTop = messages.scrollHeight;
      if (save) { history.push({ role: 'user', text }); persist(); }
    };
    const makeSvg = (pathData) => {
      const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('aria-hidden', 'true');
      const path = document.createElementNS('http://www.w3.org/2000/svg', 'path'); path.setAttribute('d', pathData); svg.append(path); return svg;
    };
    const appendAssistant = (reply, save = true) => {
      const emergency = /^\+?[0-9]{2,8}$/.test(String(reply.emergencyNumber || '')) ? String(reply.emergencyNumber) : DEFAULT_EMERGENCY_NUMBER;
      const article = document.createElement('article'); article.className = 'message message--assistant'; article.dataset.history = 'true'; article.dataset.role = 'assistant';
      if (reply.kind === 'neutral') {
        const bubble = addText(article, 'div', reply.answer, 'message__bubble assistant-neutral');
        addText(bubble, 'p', disclaimer, 'answer-disclaimer');
      } else {
        const card = document.createElement('div');
        card.className = `answer-card${reply.tier === 'informational' ? '' : ` answer-card--${reply.tier}`}`;
        const label = reply.tier === 'consult' ? 'Consult a professional' : reply.tier === 'urgent' ? 'Urgent' : reply.tier === 'outside' ? 'Outside my scope' : 'Informational';
        const badge = addText(card, 'span', label, `triage-badge triage-badge--${reply.tier}`);
        badge.prepend(makeSvg(reply.tier === 'urgent' ? 'M12 3 3 20h18L12 3Zm0 6v5m0 3h.01' : reply.tier === 'outside' ? 'M12 8h.01M11 12h1v4m-9 2h18V6H3v12Z' : 'm5 12 4 4L19 6'));
        addText(card, 'p', reply.answer, 'answer-card__text');
        if (reply.tier === 'urgent') {
          const alert = document.createElement('div'); alert.className = 'urgent-alert';
          const copy = document.createElement('span'); copy.className = 'urgent-alert__copy';
          const alertIcon = document.createElement('span'); alertIcon.className = 'urgent-alert__icon'; alertIcon.append(makeSvg('M12 3v18M3 12h18'));
          addText(copy, 'span', `Call ${emergency}${emergency === DEFAULT_EMERGENCY_NUMBER ? ' (SAMU)' : ''} now. Do not wait for a chat reply.`); copy.prepend(alertIcon); alert.append(copy);
          const call = document.createElement('a'); call.className = 'urgent-call'; call.href = `tel:${emergency}`; call.append(makeSvg('M7 4h3l2 5-2 2a14 14 0 0 0 3 3l2-2 5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 5 6a2 2 0 0 1 2-2Z')); addText(call, 'span', `Call ${emergency}`); alert.append(call); card.append(alert);
        }
        if (reply.kind === 'outside' && Array.isArray(reply.suggestions)) {
          const suggestions = document.createElement('div'); suggestions.className = 'outside-examples'; suggestions.setAttribute('aria-label', 'Example questions');
          reply.suggestions.forEach((question) => { const button = addText(suggestions, 'button', question, 'question-chip'); button.type = 'button'; button.dataset.question = question; });
          card.append(suggestions);
        }
        if (Array.isArray(reply.sources) && reply.sources.length) {
          const details = document.createElement('details'); details.className = 'answer-sources';
          const summary = addText(details, 'summary', 'Sources'); details.append(summary);
          const chips = document.createElement('div'); chips.className = 'source-chip-list';
          reply.sources.forEach((source) => {
            const name = sourceLabel(source); if (!name) return;
            const chip = document.createElement('a'); chip.className = 'source-chip'; chip.href = sourceHref(source); chip.target = '_blank'; chip.rel = 'noopener noreferrer';
            chip.append(makeSvg('M14 3h7v7m0-7-9 9M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6'));
            addText(chip, 'span', name); chips.append(chip);
          });
          details.append(chips); card.append(details);
        }
        addText(card, 'p', disclaimer, 'answer-disclaimer');
        article.append(card);
      }
      addText(article, 'time', new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }), 'message__time');
      messages.appendChild(article); messages.scrollTop = messages.scrollHeight;
      if (save) { history.push({ role: 'assistant', reply }); persist(); }
    };
    if (accountHistory) { try { sessionStorage.removeItem(storageKey); } catch (_) { /* Account history comes from the server. */ } }
    try {
      const stored = accountHistory
        ? JSON.parse(messages.dataset.initialHistory || '[]')
        : JSON.parse(sessionStorage.getItem(storageKey) || '[]');
      if (Array.isArray(stored)) stored.forEach((item) => {
        if (item && item.role === 'user' && typeof item.text === 'string') { history.push(item); appendUser(item.text, false); }
        else if (item && item.role === 'assistant' && item.reply && ['neutral', 'outside', 'medical'].includes(item.reply.kind) && typeof item.reply.answer === 'string') { history.push(item); appendAssistant(item.reply, false); }
      });
    } catch (_) { try { sessionStorage.removeItem(storageKey); } catch (ignore) { /* Storage unavailable. */ } }
    if (history.length) { chat.classList.add('has-started'); emptyState.classList.add('is-hidden'); }
    let busy = false;   // one question at a time
    const setBusy = (value) => {
      busy = value;
      input.readOnly = value;
      sendButton.disabled = value || !input.value.trim();
      chat.classList.toggle('is-busy', value);
      document.querySelectorAll('[data-question]').forEach((button) => { button.disabled = value; });
    };
    const send = (raw) => {
      const text = raw.trim(); if (!text || busy) return;
      chat.classList.add('has-started'); emptyState.classList.add('is-hidden'); appendUser(text); input.value = ''; input.style.height = 'auto';
      setBusy(true); typing.classList.remove('d-none'); messages.scrollTop = messages.scrollHeight;
      const pause = new Promise((resolve) => window.setTimeout(resolve, 450));
      Promise.all([askServer(text), pause]).then(([result]) => {
        // Replies are saved in the history only when the server really answered (as before for a failed load).
        appendAssistant(result.reply || unavailableReply(result.error), !!result.reply);
      }).catch(() => {
        appendAssistant(unavailableReply(''), false);
      }).finally(() => {
        typing.classList.add('d-none');
        setBusy(false);
        input.focus();
      });
    };
    form.addEventListener('submit', (event) => { event.preventDefault(); send(input.value); });
    input.addEventListener('keydown', (event) => { if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); send(input.value); } });
    input.addEventListener('input', () => { input.style.height = 'auto'; input.style.height = `${Math.min(input.scrollHeight, 132)}px`; sendButton.disabled = !input.value.trim(); });
    messages.addEventListener('click', (event) => { const button = event.target.closest('[data-question]'); if (button) send(button.dataset.question); });
    document.querySelectorAll('[data-question]:not(#assistantMessages [data-question])').forEach((button) => button.addEventListener('click', () => send(button.dataset.question)));
    document.getElementById('clearConversation').addEventListener('click', () => { if (busy) return; startNewConversation = true; messages.replaceChildren(emptyState); history.length = 0; chat.classList.remove('has-started'); emptyState.classList.remove('is-hidden'); if (!accountHistory) { try { sessionStorage.removeItem(storageKey); } catch (_) { /* Storage unavailable. */ } } input.focus(); });
  }

  const infoCards = document.querySelectorAll('.assistant-aside details.info-card');
  const syncInfoAccordion = () => infoCards.forEach((card) => { card.open = window.innerWidth >= 992; });
  if (infoCards.length) { syncInfoAccordion(); window.addEventListener('resize', syncInfoAccordion); }
})();
