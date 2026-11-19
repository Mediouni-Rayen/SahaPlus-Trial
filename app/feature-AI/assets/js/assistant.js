(() => {
  'use strict';

  // The knowledge base and the triage keywords are NOT written here any more:
  // they are stored in the database (Back Office) and read from the JSON endpoint below.
  const disclaimer = 'Saha+ is educational. It does not diagnose or prescribe.';
  const storageKey = 'sahap-assistant-conversation';
  const FALLBACK_SOURCE_URL = 'https://www.who.int/';

  const messages = document.getElementById('assistantMessages');
  let assistantData = null;          // { urgentTerms, consultTerms, knowledge, sourceUrls }
  let dataRequest = null;

  // Loads the data once (on the first question). Resolves to null when the server cannot answer.
  const loadData = () => {
    if (!dataRequest) {
      dataRequest = fetch(messages.dataset.endpoint, { headers: { Accept: 'application/json' } })
        .then((response) => (response.ok ? response.json() : null))
        .then((data) => {
          if (data) {
            const lower = (list) => (Array.isArray(list) ? list.map((term) => String(term).toLocaleLowerCase()) : []);
            data.urgentTerms = lower(data.urgentTerms);
            data.consultTerms = lower(data.consultTerms);
            data.knowledge = (Array.isArray(data.knowledge) ? data.knowledge : []).map((entry) => ({ ...entry, terms: lower(entry.terms) }));
            data.sourceUrls = data.sourceUrls || {};
          }
          assistantData = data;
          if (!data) { dataRequest = null; }   // try again at the next question
          return data;
        })
        .catch(() => { dataRequest = null; return null; });
    }
    return dataRequest;
  };
  const sourceUrl = (name) => (assistantData && assistantData.sourceUrls[name]) || FALLBACK_SOURCE_URL;

  // Rule-based responder: it uses the data loaded from the database.
  function getAssistantReply(message, data) {
    const { urgentTerms, consultTerms, knowledge } = data;
    const text = message.toLocaleLowerCase().replace(/[’‘]/g, "'").replace(/\s+/g, ' ').trim();
    if (urgentTerms.some((term) => text.includes(term))) {
      return { kind: 'medical', tier: 'urgent', answer: 'This may be an emergency. Call 190 (SAMU) now for urgent help. I can’t provide home-treatment advice for this situation.', sources: ['Tunisian Ministry of Health'] };
    }
    if (/\b(hello|hi|salam|bonjour)\b/.test(text)) {
      return { kind: 'neutral', answer: 'Hello, I’m Saha+, your general health information guide. I can help with wellbeing and prevention topics, but I can’t diagnose or prescribe.' };
    }
    if (/\b(who are you|what can you do|what are you|tell me about yourself|what is saha\+?)\b/.test(text)) {
      return { kind: 'neutral', answer: 'I’m Saha+, a friendly guide to general health information and prevention. I can share educational information, but I can’t diagnose or prescribe.' };
    }
    if (/\b(thanks|thank you|thx|merci)\b/.test(text)) {
      return { kind: 'neutral', answer: 'You’re welcome. I’m here if you have another general health or wellbeing question.' };
    }
    if (/\b(bye|goodbye|see you|au revoir|good night)\b/.test(text)) {
      return { kind: 'neutral', answer: 'Take good care. You can come back any time for general health information.' };
    }
    if (consultTerms.some((term) => text.includes(term))) {
      const consultEntry = knowledge.find((entry) => entry.tier === 'consult' && entry.terms.some((term) => text.includes(term)));
      return { kind: 'medical', tier: 'consult', answer: consultEntry?.answer || 'Please contact a qualified health professional promptly for personal advice. If you feel in immediate danger, call 190 (SAMU).', sources: consultEntry?.sources || ['Tunisian Ministry of Health', 'Mayo Clinic'] };
    }
    const match = knowledge.find((entry) => entry.terms.some((term) => text.includes(term)));
    if (match) return { kind: 'medical', tier: match.tier || 'informational', answer: match.answer, sources: match.sources };
    return { kind: 'outside', tier: 'outside', answer: 'I don’t have reliable information about that topic yet. I can help with general questions about blood pressure, sleep or hydration.', sources: [], suggestions: ['What is hypertension?', 'How can I build healthier sleep habits?', 'How can I stay hydrated?'] };
  }

  // Shown when the server cannot be reached: no health information, but the emergency instruction stays visible.
  const unavailableReply = {
    kind: 'neutral',
    answer: 'I can’t reach my health information right now. Please try again in a moment. If this is an emergency, call 190 (SAMU) now.',
  };

  if (messages) {
    const form = document.getElementById('assistantForm');
    const input = document.getElementById('assistantInput');
    const typing = document.getElementById('typingIndicator');
    const chat = document.querySelector('.assistant-chat');
    const emptyState = document.getElementById('assistantEmptyState');
    const sendButton = document.getElementById('sendButton');
    const history = [];
    const persist = () => { try { sessionStorage.setItem(storageKey, JSON.stringify(history)); } catch (_) { /* Storage may be unavailable in private contexts. */ } };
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
          addText(copy, 'span', 'Call 190 (SAMU) now. Do not wait for a chat reply.'); copy.prepend(alertIcon); alert.append(copy);
          const call = document.createElement('a'); call.className = 'urgent-call'; call.href = 'tel:190'; call.append(makeSvg('M7 4h3l2 5-2 2a14 14 0 0 0 3 3l2-2 5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 5 6a2 2 0 0 1 2-2Z')); addText(call, 'span', 'Call 190'); alert.append(call); card.append(alert);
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
          reply.sources.forEach((name) => {
            const chip = document.createElement('a'); chip.className = 'source-chip'; chip.href = sourceUrl(name); chip.target = '_blank'; chip.rel = 'noopener noreferrer';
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
    try {
      const stored = JSON.parse(sessionStorage.getItem(storageKey) || '[]');
      if (Array.isArray(stored)) stored.forEach((item) => {
        if (item && item.role === 'user' && typeof item.text === 'string') { history.push(item); appendUser(item.text, false); }
        else if (item && item.role === 'assistant' && item.reply && ['neutral', 'outside', 'medical'].includes(item.reply.kind) && typeof item.reply.answer === 'string') { history.push(item); appendAssistant(item.reply, false); }
      });
    } catch (_) { try { sessionStorage.removeItem(storageKey); } catch (ignore) { /* Storage unavailable. */ } }
    if (history.length) { chat.classList.add('has-started'); emptyState.classList.add('is-hidden'); }
    const send = (raw) => {
      const text = raw.trim(); if (!text) return;
      chat.classList.add('has-started'); emptyState.classList.add('is-hidden'); appendUser(text); input.value = ''; input.style.height = 'auto'; sendButton.disabled = true; typing.classList.remove('d-none');
      const pause = new Promise((resolve) => window.setTimeout(resolve, 450));
      Promise.all([loadData(), pause]).then(([data]) => {
        appendAssistant(data ? getAssistantReply(text, data) : unavailableReply, !!data);
        typing.classList.add('d-none');
      });
    };
    form.addEventListener('submit', (event) => { event.preventDefault(); send(input.value); });
    input.addEventListener('keydown', (event) => { if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); send(input.value); } });
    input.addEventListener('input', () => { input.style.height = 'auto'; input.style.height = `${Math.min(input.scrollHeight, 132)}px`; sendButton.disabled = !input.value.trim(); });
    messages.addEventListener('click', (event) => { const button = event.target.closest('[data-question]'); if (button) send(button.dataset.question); });
    document.querySelectorAll('[data-question]:not(#assistantMessages [data-question])').forEach((button) => button.addEventListener('click', () => send(button.dataset.question)));
    document.getElementById('clearConversation').addEventListener('click', () => { messages.replaceChildren(emptyState); history.length = 0; chat.classList.remove('has-started'); emptyState.classList.remove('is-hidden'); try { sessionStorage.removeItem(storageKey); } catch (_) { /* Storage unavailable. */ } input.focus(); });
  }

  const infoCards = document.querySelectorAll('.assistant-aside details.info-card');
  const syncInfoAccordion = () => infoCards.forEach((card) => { card.open = window.innerWidth >= 992; });
  if (infoCards.length) { syncInfoAccordion(); window.addEventListener('resize', syncInfoAccordion); }
})();
