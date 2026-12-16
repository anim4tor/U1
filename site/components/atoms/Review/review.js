(function () {
  if (window.__U1_REVIEW_INIT__) return;
  window.__U1_REVIEW_INIT__ = true;

  const API_URL = '/__review/comments';

  const pickBtn = document.getElementById('u1-rev-pick-btn');
  const solveBtn = document.getElementById('u1-rev-solve-btn');
  const solveLabel = document.getElementById('u1-rev-solve-label');
  const drawerSolveBtn = document.getElementById('u1-rev-drawer-solve-btn');
  const listBtn = document.getElementById('u1-rev-list-btn');
  const countBadge = document.getElementById('u1-rev-count');
  const banner = document.getElementById('u1-rev-banner');
  const bannerClose = document.getElementById('u1-rev-banner-close');
  const highlight = document.getElementById('u1-rev-highlight');
  const highlightTag = document.getElementById('u1-rev-highlight-tag');
  const dragRectEl = document.getElementById('u1-rev-drag-rect');
  const dragTagEl = document.getElementById('u1-rev-drag-tag');
  const pinsContainer = document.getElementById('u1-rev-pins');

  const modal = document.getElementById('u1-review-modal');
  const modalTitle = document.getElementById('u1-review-modal-title');
  const modalClose = document.getElementById('u1-rev-modal-close');
  const modalCancel = document.getElementById('u1-rev-cancel-btn');
  const scopesWrap = document.getElementById('u1-rev-scopes');
  const targetInfo = document.getElementById('u1-rev-target-info');
  const form = document.getElementById('u1-rev-form');
  const textarea = document.getElementById('u1-rev-textarea');
  const deleteBtn = document.getElementById('u1-rev-delete-btn');
  const resolveBtn = document.getElementById('u1-rev-resolve-btn');

  const drawer = document.getElementById('u1-review-drawer');
  const drawerClose = document.getElementById('u1-rev-drawer-close');
  const drawerList = document.getElementById('u1-rev-list');
  const filterAllToggle = document.getElementById('u1-rev-all-pages');
  const pinsToggle = document.getElementById('u1-rev-show-pins');
  const clearResolvedBtn = document.getElementById('u1-rev-clear-resolved');

  if (!pickBtn || !modal || !drawer) return;

  let isPicking = false;
  let hoveredEl = null;
  let activeEl = null;
  let activeRectMeta = null;
  let editingEntry = null;
  let store = { nextId: 1, agentStatus: 'idle', comments: [] };
  let showAllPages = false;
  let showPins = true;
  let pinItems = [];
  let rafId = 0;
  let pollTimer = null;
  let queuedSince = 0;
  let watchingAgent = false;

  // Drag-rectangle state
  let dragState = null;
  let suppressNextClickUntil = 0;

  // Fallback for <dialog closedby="any"> where native closedBy is missing
  if (!('closedBy' in HTMLDialogElement.prototype)) {
    const outside = (e, dlg) => {
      const r = dlg.getBoundingClientRect();
      return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    let pressedOutside = false;
    modal.addEventListener('pointerdown', (e) => { pressedOutside = outside(e, modal); });
    modal.addEventListener('pointerup', (e) => { if (pressedOutside && outside(e, modal)) modal.close(); });
  }

  function isReviewUi(el) {
    return !el || el === document.documentElement || el === document.body || !!el.closest('[data-u1-review], #theme-panel-body, #theme-toggle-btn, #panel-link-btn');
  }

  function cleanText(str, maxLen = 90) {
    const t = String(str || '').replace(/\s+/g, ' ').trim();
    return t.length > maxLen ? t.slice(0, maxLen - 1) + '…' : t;
  }

  function getStableClasses(el) {
    if (!el || !el.classList) return [];
    const ignore = new Set(['is-inview', 'is-split', 'is-active', 'is-open', 'is-hidden', 'is-loading', 'words', 'chars', 'lines']);
    return Array.from(el.classList).filter(c => !ignore.has(c) && !c.startsWith('u1-rev-'));
  }

  function buildSelector(el) {
    if (!el || el.nodeType !== 1) return '';
    if (el.id && !el.id.startsWith('u1-rev')) {
      const idSel = '#' + CSS.escape(el.id);
      if (document.querySelectorAll(idSel).length === 1) return idSel;
    }

    const parts = [];
    let cur = el;
    while (cur && cur.nodeType === 1 && cur !== document.body && cur !== document.documentElement) {
      let part = cur.tagName.toLowerCase();
      if (cur.id && !cur.id.startsWith('u1-rev')) {
        part += '#' + CSS.escape(cur.id);
        parts.unshift(part);
        break;
      }
      const cls = getStableClasses(cur).slice(0, 2);
      if (cls.length) {
        part += '.' + cls.map(c => CSS.escape(c)).join('.');
      }
      const parent = cur.parentElement;
      if (parent) {
        const sameTagSiblings = Array.from(parent.children).filter(ch => ch.tagName === cur.tagName);
        if (sameTagSiblings.length > 1) {
          const idx = Array.from(parent.children).indexOf(cur) + 1;
          part += `:nth-child(${idx})`;
        }
      }
      parts.unshift(part);
      const candidate = parts.join(' > ');
      try {
        if (document.querySelectorAll(candidate).length === 1) return candidate;
      } catch (_) {}
      cur = parent;
    }
    return parts.join(' > ');
  }

  function describeElement(el) {
    if (!el) return '';
    const tag = el.tagName.toLowerCase();
    const cls = getStableClasses(el)[0];
    const heading = el.matches('h1,h2,h3,h4') ? cleanText(el.textContent, 48) : cleanText(el.querySelector('h1,h2,h3')?.textContent || '', 44);
    const ownText = cleanText(el.getAttribute('aria-label') || el.textContent || el.getAttribute('alt') || '', 44);
    if (tag === 'section' || tag === 'header' || tag === 'footer') {
      return `${tag === 'section' ? 'Sekce' : tag}${cls ? '.' + cls : ''}${heading ? ' · „' + heading + '“' : ''}`;
    }
    const labelText = heading || ownText;
    return `<${tag}${cls ? '.' + cls : ''}>${labelText ? ' · „' + labelText + '“' : ''}`;
  }

  function pickMeaningfulTarget(raw) {
    if (!raw || isReviewUi(raw)) return null;
    let el = raw;
    while (el && el !== document.body) {
      if (
        el.hasAttribute('data-word') ||
        el.hasAttribute('data-char') ||
        el.classList.contains('word') ||
        el.classList.contains('char') ||
        el.classList.contains('inner-wrap') ||
        el.tagName === 'PATH' ||
        el.tagName === 'SVG'
      ) {
        el = el.parentElement;
        continue;
      }
      break;
    }
    return (!el || isReviewUi(el)) ? null : el;
  }

  function updateHighlightBox(el) {
    if (!el || !el.isConnected) {
      highlight.hidden = true;
      return;
    }
    const r = el.getBoundingClientRect();
    if (r.width === 0 && r.height === 0) {
      highlight.hidden = true;
      return;
    }
    highlight.hidden = false;
    highlight.style.top = `${Math.round(r.top)}px`;
    highlight.style.left = `${Math.round(r.left)}px`;
    highlight.style.width = `${Math.round(r.width)}px`;
    highlight.style.height = `${Math.round(r.height)}px`;
    highlight.classList.toggle('is-flipped', r.top < 32);
    highlightTag.textContent = describeElement(el);
  }

  function updateDragRectBox(vRect, labelText) {
    if (!dragRectEl) return;
    if (!vRect) {
      dragRectEl.hidden = true;
      return;
    }
    dragRectEl.hidden = false;
    dragRectEl.style.left = `${Math.round(vRect.left)}px`;
    dragRectEl.style.top = `${Math.round(vRect.top)}px`;
    dragRectEl.style.width = `${Math.round(vRect.width)}px`;
    dragRectEl.style.height = `${Math.round(vRect.height)}px`;
    dragRectEl.classList.toggle('is-flipped', vRect.top < 32);
    if (dragTagEl) {
      dragTagEl.textContent = labelText || `Obdélník · ${Math.round(vRect.width)} × ${Math.round(vRect.height)} px`;
    }
  }

  function computeRectViewportBox(rectInfo) {
    if (!rectInfo) return null;
    if (rectInfo.anchorSelector) {
      let anchor = null;
      try { anchor = document.querySelector(rectInfo.anchorSelector); } catch (_) {}
      if (anchor && anchor.isConnected) {
        const ar = anchor.getBoundingClientRect();
        if (ar.width > 0 && ar.height > 0) {
          return {
            left: ar.left + rectInfo.relLeft * ar.width,
            top: ar.top + rectInfo.relTop * ar.height,
            width: Math.max(12, rectInfo.relWidth * ar.width),
            height: Math.max(12, rectInfo.relHeight * ar.height)
          };
        }
      }
    }
    const sx = window.scrollX || window.pageXOffset || 0;
    const sy = window.scrollY || window.pageYOffset || 0;
    return {
      left: (rectInfo.pageLeft || 0) - sx,
      top: (rectInfo.pageTop || 0) - sy,
      width: rectInfo.width || 40,
      height: rectInfo.height || 40
    };
  }

  function setPicking(next) {
    isPicking = Boolean(next);
    document.documentElement.classList.toggle('u1-rev-picking', isPicking);
    pickBtn.classList.toggle('is-active', isPicking);
    pickBtn.setAttribute('aria-pressed', String(isPicking));
    banner.hidden = !isPicking;
    dragState = null;
    if (!isPicking) {
      hoveredEl = null;
      if (!modal.open) {
        highlight.hidden = true;
        updateDragRectBox(null);
      }
    }
  }

  function collectMetadata(el) {
    const section = el.closest('section, header, footer');
    const cs = getComputedStyle(el);
    const r = el.getBoundingClientRect();
    const chain = [];
    let cur = el;
    let depth = 0;
    while (cur && cur !== document.body && depth < 6) {
      const c = getStableClasses(cur)[0];
      chain.unshift(cur.tagName.toLowerCase() + (c ? '.' + c : ''));
      cur = cur.parentElement;
      depth++;
    }

    let htmlPreview = '';
    try {
      const clone = el.cloneNode(true);
      clone.querySelectorAll('[data-word], [data-char], svg').forEach(n => {
        if (n.tagName === 'SVG') n.innerHTML = '';
      });
      htmlPreview = clone.outerHTML.replace(/\s+/g, ' ').trim().slice(0, 650);
    } catch (_) {
      htmlPreview = '';
    }

    return {
      selectionType: 'element',
      pathname: window.location.pathname || '/',
      url: window.location.href,
      pageTemplate: document.body?.getAttribute('page') || '',
      selector: buildSelector(el),
      label: describeElement(el),
      tagName: el.tagName.toLowerCase(),
      classes: getStableClasses(el).join(' '),
      sectionSelector: section ? buildSelector(section) : '',
      sectionHeading: section ? cleanText(section.querySelector('h1, h2, h3')?.textContent || section.getAttribute('aria-label') || '', 100) : '',
      breadcrumb: chain.join(' › '),
      textPreview: cleanText(el.textContent || el.getAttribute('aria-label') || '', 200),
      htmlSnippet: htmlPreview,
      computedStyle: {
        width: Math.round(r.width) + 'px',
        height: Math.round(r.height) + 'px',
        fontSize: cs.fontSize,
        fontWeight: cs.fontWeight,
        color: cs.color,
        backgroundColor: cs.backgroundColor,
        padding: cs.padding,
        gap: cs.gap,
        borderRadius: cs.borderRadius
      }
    };
  }

  function collectRectMetadata(vRect) {
    const cx = vRect.left + vRect.width / 2;
    const cy = vRect.top + vRect.height / 2;
    const centerRaw = document.elementFromPoint(
      Math.max(1, Math.min(window.innerWidth - 2, cx)),
      Math.max(1, Math.min(window.innerHeight - 2, cy))
    );
    const centerEl = pickMeaningfulTarget(centerRaw);

    // Find best enclosing section/landmark
    let anchor = centerEl?.closest('section, header, footer') || null;
    if (!anchor) {
      const landmarks = Array.from(document.querySelectorAll('main section, header, footer'));
      let bestArea = 0;
      landmarks.forEach(sec => {
        const sr = sec.getBoundingClientRect();
        const ix = Math.max(0, Math.min(vRect.right, sr.right) - Math.max(vRect.left, sr.left));
        const iy = Math.max(0, Math.min(vRect.bottom, sr.bottom) - Math.max(vRect.top, sr.top));
        const area = ix * iy;
        if (area > bestArea) {
          bestArea = area;
          anchor = sec;
        }
      });
    }
    if (!anchor) anchor = document.querySelector('main') || document.body;

    const ar = anchor.getBoundingClientRect();
    const sx = window.scrollX || window.pageXOffset || 0;
    const sy = window.scrollY || window.pageYOffset || 0;

    const rectData = {
      anchorSelector: anchor !== document.body ? buildSelector(anchor) : '',
      relLeft: ar.width > 0 ? Number(((vRect.left - ar.left) / ar.width).toFixed(4)) : 0,
      relTop: ar.height > 0 ? Number(((vRect.top - ar.top) / ar.height).toFixed(4)) : 0,
      relWidth: ar.width > 0 ? Number((vRect.width / ar.width).toFixed(4)) : 0,
      relHeight: ar.height > 0 ? Number((vRect.height / ar.height).toFixed(4)) : 0,
      pageLeft: Math.round(vRect.left + sx),
      pageTop: Math.round(vRect.top + sy),
      width: Math.round(vRect.width),
      height: Math.round(vRect.height),
      viewportW: window.innerWidth,
      viewportH: window.innerHeight
    };

    // Find meaningful elements intersecting the drawn box
    const candidates = Array.from(document.querySelectorAll('main section, header, footer, h1, h2, h3, h4, p, a, button, details, summary, article, figure, img, li, input, select'));
    const hits = [];
    const boxArea = Math.max(1, vRect.width * vRect.height);
    let nearestAbove = null;
    let nearestBelow = null;

    candidates.forEach(el => {
      if (isReviewUi(el)) return;
      if (el.closest('[aria-hidden="true"], [hidden]')) return;
      const r = el.getBoundingClientRect();
      if (r.width < 4 || r.height < 4) return;
      const cs = getComputedStyle(el);
      if (cs.visibility === 'hidden' || cs.display === 'none' || parseFloat(cs.opacity) === 0) return;

      const ix = Math.max(0, Math.min(vRect.right, r.right) - Math.max(vRect.left, r.left));
      const iy = Math.max(0, Math.min(vRect.bottom, r.bottom) - Math.max(vRect.top, r.top));
      const interArea = ix * iy;

      if (interArea > 0) {
        const elArea = r.width * r.height;
        const coverageOfEl = interArea / elArea;
        const coverageOfBox = interArea / boxArea;
        // Include elements meaningfully inside or overlapping the drawn rectangle
        if (coverageOfEl >= 0.2 || (el.tagName !== 'SECTION' && coverageOfBox >= 0.15)) {
          hits.push({
            score: coverageOfEl + coverageOfBox,
            tag: el.tagName.toLowerCase(),
            selector: buildSelector(el),
            label: describeElement(el),
            text: cleanText(el.textContent || el.getAttribute('alt') || '', 80)
          });
        }
      } else if (el.matches('section, header, footer, h2, h3')) {
        // Track nearest neighbors above & below in case user drew over an empty gap/margin
        if (r.bottom <= vRect.top + 8) {
          const dist = vRect.top - r.bottom;
          if (!nearestAbove || dist < nearestAbove.dist) {
            nearestAbove = { dist, label: describeElement(el), selector: buildSelector(el) };
          }
        } else if (r.top >= vRect.bottom - 8) {
          const dist = r.top - vRect.bottom;
          if (!nearestBelow || dist < nearestBelow.dist) {
            nearestBelow = { dist, label: describeElement(el), selector: buildSelector(el) };
          }
        }
      }
    });

    hits.sort((a, b) => b.score - a.score);
    const topHits = hits.slice(0, 10).map(({ tag, selector, label, text }) => ({ tag, selector, label, text }));

    if (!topHits.length) {
      if (nearestAbove) topHits.push({ tag: 'above-gap', selector: nearestAbove.selector, label: 'Nad oblastí: ' + nearestAbove.label, text: '' });
      if (nearestBelow) topHits.push({ tag: 'below-gap', selector: nearestBelow.selector, label: 'Pod oblastí: ' + nearestBelow.label, text: '' });
    }

    const section = (anchor && anchor.matches('section, header, footer')) ? anchor : centerEl?.closest('section, header, footer');
    const secHeading = section ? cleanText(section.querySelector('h1, h2, h3')?.textContent || section.getAttribute('aria-label') || '', 100) : '';
    const primarySelector = topHits[0]?.selector || rectData.anchorSelector || (centerEl ? buildSelector(centerEl) : '');

    return {
      selectionType: 'rect',
      pathname: window.location.pathname || '/',
      url: window.location.href,
      pageTemplate: document.body?.getAttribute('page') || '',
      selector: primarySelector,
      label: `Obdélník (${rectData.width}×${rectData.height} px)${secHeading ? ' · ' + secHeading : ''}`,
      tagName: 'rect',
      classes: '',
      sectionSelector: section ? buildSelector(section) : rectData.anchorSelector,
      sectionHeading: secHeading,
      breadcrumb: topHits.slice(0, 3).map(h => h.label).join(' | '),
      textPreview: topHits.slice(0, 4).map(h => h.text).filter(Boolean).join(' · '),
      htmlSnippet: '',
      computedStyle: {
        width: rectData.width + 'px',
        height: rectData.height + 'px'
      },
      rect: rectData,
      elementsInRect: topHits
    };
  }

  function renderScopeChips(initialEl) {
    scopesWrap.innerHTML = '';
    const candidates = [];
    const seen = new Set();

    const addCandidate = (node, prefix) => {
      if (!node || node === document.body || node === document.documentElement || seen.has(node)) return;
      seen.add(node);
      candidates.push({ node, text: (prefix ? prefix + ': ' : '') + describeElement(node) });
    };

    addCandidate(initialEl, 'Prvek');
    const interactive = initialEl.closest('a, button, details, article, li');
    if (interactive && interactive !== initialEl) addCandidate(interactive, 'Karta/Blok');
    const sec = initialEl.closest('section, header, footer');
    if (sec && sec !== initialEl) addCandidate(sec, 'Celá sekce');
    if (initialEl.parentElement && !seen.has(initialEl.parentElement)) {
      addCandidate(initialEl.parentElement, 'Rodič');
    }

    candidates.forEach(({ node, text }) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'u1-rev-scope-chip' + (node === activeEl ? ' is-selected' : '');
      btn.textContent = text;
      btn.addEventListener('click', () => {
        activeEl = node;
        activeRectMeta = null;
        updateDragRectBox(null);
        Array.from(scopesWrap.children).forEach(ch => ch.classList.remove('is-selected'));
        btn.classList.add('is-selected');
        updateTargetSummary(activeEl);
        updateHighlightBox(activeEl);
      });
      scopesWrap.appendChild(btn);
    });
  }

  function updateTargetSummary(el) {
    if (!el) return;
    const meta = collectMetadata(el);
    targetInfo.innerHTML = '';
    const line1 = document.createElement('div');
    line1.textContent = meta.sectionHeading ? `Sekce: ${meta.sectionHeading}` : `Stránka: ${meta.pathname}`;
    const code = document.createElement('code');
    code.textContent = meta.selector;
    targetInfo.append(line1, code);
  }

  function showModalSafely() {
    setTimeout(() => {
      suppressNextClickUntil = 0;
      if (!modal.open) {
        modal.showModal();
      }
      textarea.focus();
    }, 35);
  }

  function openComposerForElement(el) {
    editingEntry = null;
    activeEl = el;
    activeRectMeta = null;
    setPicking(false);
    updateDragRectBox(null);
    updateHighlightBox(el);
    modalTitle.textContent = 'Nová poznámka k prvku';
    renderScopeChips(el);
    updateTargetSummary(el);
    textarea.value = '';
    deleteBtn.hidden = true;
    resolveBtn.hidden = true;
    showModalSafely();
  }

  function openComposerForRect(vRect) {
    editingEntry = null;
    activeEl = null;
    try {
      activeRectMeta = collectRectMetadata(vRect);
    } catch (err) {
      console.warn('[U1 Review] collectRectMetadata fallback:', err);
      activeRectMeta = {
        selectionType: 'rect',
        pathname: window.location.pathname || '/',
        url: window.location.href,
        pageTemplate: document.body?.getAttribute('page') || '',
        selector: 'main',
        label: `Obdélník (${Math.round(vRect.width)}×${Math.round(vRect.height)} px)`,
        tagName: 'rect',
        rect: {
          anchorSelector: '',
          relLeft: 0,
          relTop: 0,
          relWidth: 0,
          relHeight: 0,
          pageLeft: Math.round(vRect.left + (window.scrollX || 0)),
          pageTop: Math.round(vRect.top + (window.scrollY || 0)),
          width: Math.round(vRect.width),
          height: Math.round(vRect.height)
        },
        elementsInRect: []
      };
    }
    setPicking(false);
    highlight.hidden = true;
    updateDragRectBox(vRect, activeRectMeta.label);
    modalTitle.textContent = 'Nová poznámka k vybrané oblasti';
    scopesWrap.innerHTML = '';

    targetInfo.innerHTML = '';
    const line1 = document.createElement('div');
    line1.textContent = activeRectMeta.label;
    const detail = document.createElement('code');
    const summaryList = (activeRectMeta.elementsInRect || []).slice(0, 4).map(h => h.label).join(' · ');
    detail.textContent = summaryList || activeRectMeta.sectionSelector || 'Vybraná oblast na stránce';
    targetInfo.append(line1, detail);

    textarea.value = '';
    deleteBtn.hidden = true;
    resolveBtn.hidden = true;
    showModalSafely();
  }

  function openComposerForExisting(entry) {
    editingEntry = entry;
    activeRectMeta = null;
    let el = null;
    try { el = entry.selector ? document.querySelector(entry.selector) : null; } catch (_) {}
    activeEl = el;
    setPicking(false);
    if (entry.selectionType === 'rect' && entry.rect) {
      highlight.hidden = true;
      updateDragRectBox(computeRectViewportBox(entry.rect), `#${entry.id} · ${entry.label || 'Oblast'}`);
    } else if (el) {
      updateDragRectBox(null);
      updateHighlightBox(el);
    }
    modalTitle.textContent = `Poznámka #${entry.id}`;
    scopesWrap.innerHTML = '';
    targetInfo.innerHTML = '';
    const line1 = document.createElement('div');
    line1.textContent = `${entry.pathname} · ${entry.label || entry.tagName || ''}`;
    const code = document.createElement('code');
    if (entry.selectionType === 'rect' && Array.isArray(entry.elementsInRect) && entry.elementsInRect.length) {
      code.textContent = entry.elementsInRect.slice(0, 4).map(h => h.label).join(' · ');
    } else {
      code.textContent = entry.selector || '';
    }
    targetInfo.append(line1, code);
    textarea.value = entry.comment || '';
    deleteBtn.hidden = false;
    resolveBtn.hidden = false;
    resolveBtn.textContent = entry.status === 'resolved' ? 'Znovu otevřít' : 'Označit jako hotové';
    showModalSafely();
  }

  modal.addEventListener('close', () => {
    modal.returnValue = '';
    if (!isPicking) {
      highlight.hidden = true;
      updateDragRectBox(null);
    }
    activeEl = null;
    activeRectMeta = null;
    editingEntry = null;
  });

  async function apiCall(payload) {
    const res = await fetch(API_URL, {
      method: payload ? 'POST' : 'GET',
      headers: payload ? { 'Content-Type': 'application/json' } : undefined,
      body: payload ? JSON.stringify(payload) : undefined
    });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    return res.json();
  }

  async function refreshStore() {
    try {
      const data = await apiCall(null);
      if (data && Array.isArray(data.comments)) {
        store = data;
        renderAll();
      }
    } catch (err) {
      console.warn('[U1 Review] Failed to load comments:', err);
    }
  }

  function updateSolveButtons(openTotal) {
    const status = store.agentStatus || 'idle';
    const busy = status === 'queued' || status === 'working';
    const visible = openTotal > 0 || busy;

    if (solveBtn) {
      solveBtn.hidden = !visible;
      solveBtn.classList.toggle('is-busy', busy);
      solveBtn.disabled = busy;
    }
    if (drawerSolveBtn) {
      drawerSolveBtn.hidden = !visible;
      drawerSolveBtn.disabled = busy;
    }

    let text = `⚡ Vyřeš poznámky (${openTotal})`;
    if (status === 'queued') {
      if (queuedSince && Date.now() - queuedSince > 25000) {
        text = '📋 Napiš v chatu: Vyřeš poznámky';
        if (solveBtn) solveBtn.disabled = false;
      } else {
        text = '⏳ Posláno AI…';
      }
    } else if (status === 'working') {
      text = '⚙️ AI upravuje kód…';
    }

    if (solveLabel) solveLabel.textContent = text;
    if (drawerSolveBtn) drawerSolveBtn.textContent = text;

    if (busy && !pollTimer) {
      watchingAgent = true;
      if (status === 'queued' && !queuedSince) queuedSince = Date.now();
      pollTimer = setInterval(pollAgentProgress, 1500);
    } else if (!busy && pollTimer && !watchingAgent) {
      clearInterval(pollTimer);
      pollTimer = null;
    }
  }

  async function pollAgentProgress() {
    try {
      const data = await apiCall(null);
      if (!data || !Array.isArray(data.comments)) return;
      store = data;
      const status = store.agentStatus || 'idle';
      if (status === 'working') {
        queuedSince = 0;
      }
      if (watchingAgent && (status === 'done' || (status === 'idle' && store.comments.every(c => c.status === 'resolved')))) {
        watchingAgent = false;
        queuedSince = 0;
        if (pollTimer) {
          clearInterval(pollTimer);
          pollTimer = null;
        }
        if (solveBtn) {
          solveBtn.hidden = false;
          solveBtn.classList.remove('is-busy');
          solveBtn.classList.add('is-done');
        }
        if (solveLabel) solveLabel.textContent = '✓ Hotovo, obnovuji…';
        if (drawerSolveBtn) drawerSolveBtn.textContent = '✓ Hotovo, obnovuji…';
        await apiCall({ action: 'ack_done' }).catch(() => {});
        setTimeout(() => window.location.reload(), 650);
        return;
      }
      renderAll();
    } catch (_) {}
  }

  async function triggerResolve() {
    try {
      queuedSince = Date.now();
      watchingAgent = true;
      try { await navigator.clipboard?.writeText('Vyřeš poznámky'); } catch (_) {}
      const res = await apiCall({ action: 'trigger_resolve' });
      if (res?.store) {
        store = res.store;
        renderAll();
      }
      if (!pollTimer) {
        pollTimer = setInterval(pollAgentProgress, 1500);
      }
    } catch (err) {
      console.warn('[U1 Review] Trigger resolve failed:', err);
    }
  }

  function renderAll() {
    const curPath = window.location.pathname || '/';
    const openTotal = store.comments.filter(c => c.status !== 'resolved').length;
    const openHere = store.comments.filter(c => c.status !== 'resolved' && c.pathname === curPath).length;
    countBadge.textContent = openHere !== openTotal ? `${openHere}/${openTotal}` : String(openTotal);
    countBadge.classList.toggle('is-zero', openTotal === 0);
    updateSolveButtons(openTotal);
    renderPins();
    renderDrawerList();
  }

  function renderPins() {
    pinsContainer.innerHTML = '';
    pinItems = [];
    if (!showPins) return;
    const curPath = window.location.pathname || '/';
    store.comments.forEach(entry => {
      if (entry.pathname !== curPath || entry.status === 'resolved') return;

      const isRect = entry.selectionType === 'rect' && entry.rect;
      let el = null;
      if (!isRect) {
        try { el = entry.selector ? document.querySelector(entry.selector) : null; } catch (_) {}
        if (!el) return;
      }

      let boxEl = null;
      if (isRect) {
        boxEl = document.createElement('div');
        boxEl.className = 'u1-rev-saved-rect';
        pinsContainer.appendChild(boxEl);
      }

      const pin = document.createElement('button');
      pin.type = 'button';
      pin.className = 'u1-rev-pin' + (entry.status === 'resolved' ? ' is-resolved' : '');
      pin.textContent = String(entry.id);
      pin.title = `#${entry.id}: ${entry.comment}`;
      pin.setAttribute('aria-label', `Poznámka #${entry.id}: ${entry.comment}`);
      if (boxEl) {
        pin.addEventListener('mouseenter', () => boxEl.classList.add('is-hovered'));
        pin.addEventListener('mouseleave', () => boxEl.classList.remove('is-hovered'));
      }
      pin.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        openComposerForExisting(entry);
      });
      pinsContainer.appendChild(pin);
      pinItems.push({ entry, pin, el, boxEl });
    });
    positionPins();
  }

  function positionPins() {
    rafId = 0;
    pinItems.forEach(({ entry, pin, el, boxEl }) => {
      if (boxEl && entry.rect) {
        const vr = computeRectViewportBox(entry.rect);
        if (!vr || vr.top + vr.height < 0 || vr.top > window.innerHeight) {
          boxEl.style.display = 'none';
          pin.style.display = 'none';
          return;
        }
        boxEl.style.display = 'block';
        boxEl.style.left = `${Math.round(vr.left)}px`;
        boxEl.style.top = `${Math.round(vr.top)}px`;
        boxEl.style.width = `${Math.round(vr.width)}px`;
        boxEl.style.height = `${Math.round(vr.height)}px`;

        pin.style.display = 'inline-flex';
        const px = Math.min(window.innerWidth - 18, Math.max(18, vr.left + vr.width));
        const py = Math.min(window.innerHeight - 18, Math.max(18, vr.top));
        pin.style.left = `${Math.round(px)}px`;
        pin.style.top = `${Math.round(py)}px`;
        return;
      }

      if (!el || !el.isConnected) {
        pin.style.display = 'none';
        return;
      }
      const r = el.getBoundingClientRect();
      if (r.bottom < 0 || r.top > window.innerHeight || r.width === 0) {
        pin.style.display = 'none';
        return;
      }
      pin.style.display = 'inline-flex';
      const x = Math.min(window.innerWidth - 18, Math.max(18, r.right - 8));
      const y = Math.min(window.innerHeight - 18, Math.max(18, r.top + 8));
      pin.style.left = `${Math.round(x)}px`;
      pin.style.top = `${Math.round(y)}px`;
    });
  }

  function schedulePinPosition() {
    if (!rafId && pinItems.length > 0) {
      rafId = requestAnimationFrame(positionPins);
    }
  }

  function scrollToEntry(entry) {
    if (entry.selectionType === 'rect' && entry.rect) {
      let anchor = null;
      if (entry.rect.anchorSelector) {
        try { anchor = document.querySelector(entry.rect.anchorSelector); } catch (_) {}
      }
      if (anchor) {
        const ar = anchor.getBoundingClientRect();
        const sy = window.scrollY || window.pageYOffset || 0;
        const targetY = sy + ar.top + entry.rect.relTop * ar.height - 120;
        if (window.SCROLL && typeof window.SCROLL.scrollTo === 'function') {
          window.SCROLL.scrollTo(Math.max(0, targetY), { duration: 0.7 });
        } else {
          window.scrollTo({ top: Math.max(0, targetY), behavior: 'smooth' });
        }
      } else if (typeof entry.rect.pageTop === 'number') {
        window.scrollTo({ top: Math.max(0, entry.rect.pageTop - 120), behavior: 'smooth' });
      }
      return;
    }

    let el = null;
    try { el = entry.selector ? document.querySelector(entry.selector) : null; } catch (_) {}
    if (!el) return;
    if (window.SCROLL && typeof window.SCROLL.scrollTo === 'function') {
      window.SCROLL.scrollTo(el, { offset: -90, duration: 0.7 });
    } else {
      el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    setTimeout(() => {
      updateHighlightBox(el);
      setTimeout(() => {
        if (!isPicking && !modal.open) highlight.hidden = true;
      }, 1600);
    }, 350);
  }

  function renderDrawerList() {
    drawerList.innerHTML = '';
    const curPath = window.location.pathname || '/';
    const items = store.comments.filter(c => showAllPages || c.pathname === curPath);
    if (!items.length) {
      const empty = document.createElement('div');
      empty.className = 'u1-rev-empty';
      empty.textContent = showAllPages
        ? 'Zatím žádné poznámky. Klikni na „Označit“ (nebo Alt+K) a klikni na prvek nebo nakresli obdélník.'
        : 'Na této stránce zatím nejsou žádné poznámky.';
      drawerList.appendChild(empty);
      return;
    }

    items.slice().reverse().forEach(entry => {
      const card = document.createElement('article');
      card.className = 'u1-rev-card' + (entry.status === 'resolved' ? ' is-resolved' : '');

      const top = document.createElement('div');
      top.className = 'u1-rev-card__top';

      const num = document.createElement('span');
      num.className = 'u1-rev-card__num';
      const kindIcon = entry.selectionType === 'rect' ? '▭ ' : '';
      num.textContent = `#${entry.id} ${kindIcon}${entry.status === 'resolved' ? '✓ Hotovo' : '• Otevřeno'}`;

      const loc = document.createElement('span');
      loc.textContent = cleanText(`${entry.pathname !== curPath ? entry.pathname + ' · ' : ''}${entry.sectionHeading || entry.label || ''}`, 36);
      top.append(num, loc);

      const txt = document.createElement('p');
      txt.className = 'u1-rev-card__comment';
      txt.textContent = entry.comment;

      card.append(top, txt);

      if (entry.resolution) {
        const resEl = document.createElement('p');
        resEl.className = 'u1-rev-card__resolution';
        resEl.textContent = '✓ ' + entry.resolution;
        card.appendChild(resEl);
      }

      card.addEventListener('click', () => {
        if (entry.pathname && entry.pathname !== curPath) {
          window.location.href = entry.pathname;
          return;
        }
        scrollToEntry(entry);
        openComposerForExisting(entry);
      });

      drawerList.appendChild(card);
    });
  }

  function toggleDrawer(force) {
    const supportsPopover = typeof drawer.showPopover === 'function';
    const isOpen = supportsPopover ? drawer.matches(':popover-open') : drawer.classList.contains('is-fallback-open');
    const next = typeof force === 'boolean' ? force : !isOpen;
    if (supportsPopover) {
      if (next && !isOpen) drawer.showPopover();
      else if (!next && isOpen) drawer.hidePopover();
    } else {
      drawer.classList.toggle('is-fallback-open', next);
      if (next) drawer.setAttribute('open', '');
      else drawer.removeAttribute('open');
    }
    if (next) refreshStore();
  }

  // Event bindings
  pickBtn.addEventListener('click', () => setPicking(!isPicking));
  solveBtn?.addEventListener('click', triggerResolve);
  drawerSolveBtn?.addEventListener('click', triggerResolve);
  bannerClose?.addEventListener('click', () => setPicking(false));
  listBtn.addEventListener('click', () => toggleDrawer());
  drawerClose?.addEventListener('click', () => toggleDrawer(false));
  modalClose?.addEventListener('click', () => modal.close());
  modalCancel?.addEventListener('click', () => modal.close());

  filterAllToggle?.addEventListener('change', () => {
    showAllPages = filterAllToggle.checked;
    renderDrawerList();
  });

  pinsToggle?.addEventListener('change', () => {
    showPins = pinsToggle.checked;
    renderPins();
  });

  clearResolvedBtn?.addEventListener('click', async () => {
    const res = await apiCall({ action: 'clear_resolved' });
    if (res?.store) {
      store = res.store;
      renderAll();
    }
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const comment = textarea.value.trim();
    if (!comment) return;

    if (editingEntry) {
      const res = await apiCall({ action: 'update', id: editingEntry.id, comment });
      if (res?.store) store = res.store;
    } else if (activeRectMeta) {
      const res = await apiCall({ action: 'add', comment, ...activeRectMeta });
      if (res?.store) store = res.store;
    } else if (activeEl) {
      const meta = collectMetadata(activeEl);
      const res = await apiCall({ action: 'add', comment, ...meta });
      if (res?.store) store = res.store;
    }
    modal.close();
    renderAll();
  });

  textarea.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
      e.preventDefault();
      form.requestSubmit();
    }
  });

  deleteBtn.addEventListener('click', async () => {
    if (!editingEntry) return;
    const res = await apiCall({ action: 'delete', id: editingEntry.id });
    if (res?.store) store = res.store;
    modal.close();
    renderAll();
  });

  resolveBtn.addEventListener('click', async () => {
    if (!editingEntry) return;
    const nextStatus = editingEntry.status === 'resolved' ? 'open' : 'resolved';
    const res = await apiCall({ action: 'update', id: editingEntry.id, status: nextStatus });
    if (res?.store) store = res.store;
    modal.close();
    renderAll();
  });

  // Pointerdown + drag-rectangle OR click-element in capture phase
  window.addEventListener('pointerdown', (e) => {
    if (!isPicking || e.button !== 0) return;
    if (isReviewUi(e.target)) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    const startTarget = hoveredEl || pickMeaningfulTarget(e.target);
    dragState = {
      startX: e.clientX,
      startY: e.clientY,
      curX: e.clientX,
      curY: e.clientY,
      dragging: false,
      startTarget
    };
  }, true);

  window.addEventListener('pointermove', (e) => {
    if (!isPicking) return;

    if (dragState) {
      e.preventDefault();
      e.stopImmediatePropagation();
      dragState.curX = Math.max(0, Math.min(window.innerWidth, e.clientX));
      dragState.curY = Math.max(0, Math.min(window.innerHeight, e.clientY));
      const dx = dragState.curX - dragState.startX;
      const dy = dragState.curY - dragState.startY;
      if (!dragState.dragging && Math.hypot(dx, dy) >= 8) {
        dragState.dragging = true;
        highlight.hidden = true;
      }
      if (dragState.dragging) {
        const left = Math.min(dragState.startX, dragState.curX);
        const top = Math.min(dragState.startY, dragState.curY);
        const width = Math.max(12, Math.abs(dx));
        const height = Math.max(12, Math.abs(dy));
        updateDragRectBox({ left, top, width, height, right: left + width, bottom: top + height });
      }
      return;
    }

    const raw = document.elementFromPoint(e.clientX, e.clientY);
    const target = pickMeaningfulTarget(raw);
    if (target && target !== hoveredEl) {
      hoveredEl = target;
      updateHighlightBox(hoveredEl);
    } else if (!target) {
      hoveredEl = null;
      highlight.hidden = true;
    }
  }, { capture: true, passive: false });

  window.addEventListener('pointerup', (e) => {
    if (!isPicking || !dragState) return;
    const state = dragState;
    dragState = null;
    suppressNextClickUntil = Date.now() + 400;
    e.preventDefault();
    e.stopImmediatePropagation();

    if (state.dragging) {
      const endX = Math.max(0, Math.min(window.innerWidth, e.clientX));
      const endY = Math.max(0, Math.min(window.innerHeight, e.clientY));
      const left = Math.min(state.startX, endX);
      const top = Math.min(state.startY, endY);
      const width = Math.max(12, Math.abs(endX - state.startX));
      const height = Math.max(12, Math.abs(endY - state.startY));
      openComposerForRect({ left, top, width, height, right: left + width, bottom: top + height });
      return;
    }

    const target = state.startTarget || hoveredEl || pickMeaningfulTarget(document.elementFromPoint(e.clientX, e.clientY));
    if (target) {
      openComposerForElement(target);
    }
  }, true);

  // Suppress any follow-up click right after pointerup selection so neither page links nor dialog closedby="any" fire
  window.addEventListener('click', (e) => {
    if (Date.now() < suppressNextClickUntil) {
      e.preventDefault();
      e.stopImmediatePropagation();
      return;
    }
    if (!isPicking) return;
    if (isReviewUi(e.target)) return;
    e.preventDefault();
    e.stopImmediatePropagation();
  }, true);

  window.addEventListener('keydown', (e) => {
    if (e.altKey && (e.key === 'k' || e.key === 'K')) {
      e.preventDefault();
      if (modal.open) modal.close();
      setPicking(!isPicking);
      return;
    }
    if (!isPicking) return;
    if (e.key === 'Escape') {
      e.preventDefault();
      setPicking(false);
    } else if (e.key === 'ArrowUp' && hoveredEl && hoveredEl.parentElement && hoveredEl.parentElement !== document.body) {
      e.preventDefault();
      hoveredEl = hoveredEl.parentElement;
      updateHighlightBox(hoveredEl);
    }
  });

  window.addEventListener('scroll', () => {
    if (isPicking && hoveredEl && !dragState?.dragging) updateHighlightBox(hoveredEl);
    if (modal.open && activeEl) updateHighlightBox(activeEl);
    if (modal.open && editingEntry?.selectionType === 'rect' && editingEntry.rect) {
      updateDragRectBox(computeRectViewportBox(editingEntry.rect), `#${editingEntry.id} · ${editingEntry.label || 'Oblast'}`);
    } else if (modal.open && activeRectMeta?.rect) {
      updateDragRectBox(computeRectViewportBox(activeRectMeta.rect), activeRectMeta.label);
    }
    schedulePinPosition();
  }, { passive: true });

  window.addEventListener('resize', () => {
    if (isPicking && hoveredEl && !dragState?.dragging) updateHighlightBox(hoveredEl);
    if (modal.open && activeEl) updateHighlightBox(activeEl);
    if (modal.open && editingEntry?.selectionType === 'rect' && editingEntry.rect) {
      updateDragRectBox(computeRectViewportBox(editingEntry.rect), `#${editingEntry.id} · ${editingEntry.label || 'Oblast'}`);
    } else if (modal.open && activeRectMeta?.rect) {
      updateDragRectBox(computeRectViewportBox(activeRectMeta.rect), activeRectMeta.label);
    }
    schedulePinPosition();
  }, { passive: true });

  // Auto-refresh preview in every open tab once the agent finishes a batch of edits
  let knownResolvedAt = null;
  setInterval(async () => {
    if (modal.open || isPicking || dragState) return;
    try {
      const data = await apiCall(null);
      if (!data) return;
      const stamp = data.resolvedAt || '';
      if (knownResolvedAt === null) {
        knownResolvedAt = stamp;
        return;
      }
      if (stamp && stamp !== knownResolvedAt && !watchingAgent) {
        knownResolvedAt = stamp;
        window.location.reload();
      }
    } catch (_) {}
  }, 3000);

  refreshStore();
})();
