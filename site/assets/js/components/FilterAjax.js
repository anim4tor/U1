/**
 * Component: Async Filter Engine with Morphing and History State
 */

class FilterAjax {
  constructor() {
    this.heroSelector  = '[data-ajax-filter-hero]';
    this.panelSelector = '[data-ajax-filter-panel]';
    this.listSelector  = '[data-ajax-filter-list]';
    this.abortController = null;
    this.loadMoreAbortController = null;
    this.infiniteObserver = null;
    this.isLoadingMore = false;
    this.activeDropdownParam = null;

    this.init();
  }

  init() {
    // 1. Intercept clicks on filter links & reset buttons
    document.addEventListener('click', (e) => {
      const resetBtn = e.target.closest('[data-ajax-filter-reset]');
      if (resetBtn) {
        e.preventDefault();
        e.stopImmediatePropagation();
        const url = resetBtn.getAttribute('href') || window.location.pathname;
        this.navigate(url);
        return;
      }

      const filterLink = e.target.closest('[data-ajax-filter]');
      if (filterLink) {
        e.preventDefault();
        e.stopImmediatePropagation();
        const url = filterLink.getAttribute('href');
        if (url) {
          const dropdown = filterLink.closest('.custom-dropdown');
          if (dropdown) {
            this.activeDropdownParam = dropdown.dataset.filterParam || null;
          }
          this.navigate(url);
        }
        return;
      }
    }, true);

    // 2. Intercept popstate (browser back/forward)
    window.addEventListener('popstate', () => {
      if (document.querySelector(this.heroSelector) || document.querySelector(this.listSelector)) {
        this.navigate(window.location.href, false);
      }
    });

    // Expose globally
    window.filterAjaxNavigate = (url) => this.navigate(url);

    // 3. Initialize Infinite Scroll for Projects grid
    this.setupInfiniteScroll();
  }

  disconnectInfiniteScroll() {
    if (this.infiniteObserver) {
      this.infiniteObserver.disconnect();
      this.infiniteObserver = null;
    }
    if (this.loadMoreAbortController) {
      this.loadMoreAbortController.abort();
      this.loadMoreAbortController = null;
    }
    this.isLoadingMore = false;
  }

  setupInfiniteScroll() {
    this.disconnectInfiniteScroll();

    const sentinel = document.querySelector('[data-infinite-sentinel]');
    if (!sentinel || !sentinel.dataset.nextUrl) return;

    if (!('IntersectionObserver' in window)) {
      this.attachFallbackLoadButton(sentinel);
      return;
    }

    this.infiniteObserver = new IntersectionObserver(
      (entries) => {
        for (const entry of entries) {
          if (entry.isIntersecting && !this.isLoadingMore) {
            this.loadNextPage(sentinel);
            break;
          }
        }
      },
      { root: null, rootMargin: '450px 0px', threshold: 0 }
    );

    this.infiniteObserver.observe(sentinel);
  }

  attachFallbackLoadButton(sentinel) {
    if (sentinel.querySelector('.projects-infinite-retry')) return;
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'button projects-infinite-retry';
    btn.setAttribute('theme', 'light');
    btn.textContent = 'Načíst další';
    btn.addEventListener('click', () => {
      btn.remove();
      this.loadNextPage(sentinel);
    });
    sentinel.appendChild(btn);
  }

  revealCardsIn(container) {
    if (!container) return;
    container.querySelectorAll('[data-reveal-image], [data-scroll], figure').forEach((el) => {
      el.classList.add('is-inview');
      if (el.hasAttribute('data-reveal-image')) {
        el.style.opacity = '1';
        el.style.clipPath = 'inset(0% 0% 0% 0%)';
      }
    });
    container.querySelectorAll('img').forEach((img) => {
      if (img.complete && img.naturalWidth > 0) {
        img.classList.add('is-loaded');
      }
    });
  }

  async loadNextPage(sentinel) {
    const nextUrl = sentinel?.dataset?.nextUrl;
    const currentGrid = document.querySelector('[data-infinite-grid]');
    if (!nextUrl || !currentGrid || this.isLoadingMore) return;

    this.isLoadingMore = true;
    sentinel.classList.add('is-loading');

    if (this.loadMoreAbortController) {
      this.loadMoreAbortController.abort();
    }
    this.loadMoreAbortController = new AbortController();

    try {
      const res = await fetch(nextUrl, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        signal: this.loadMoreAbortController.signal
      });
      if (!res.ok) throw new Error('Infinite scroll fetch failed: ' + res.status);

      const html = await res.text();
      const parser = new DOMParser();
      const newDoc = parser.parseFromString(html, 'text/html');

      const newGrid = newDoc.querySelector('[data-infinite-grid]');
      const appendedNodes = [];
      if (newGrid) {
        const fragment = document.createDocumentFragment();
        Array.from(newGrid.children).forEach((child) => {
          const adopted = document.importNode(child, true);
          appendedNodes.push(adopted);
          fragment.appendChild(adopted);
        });
        currentGrid.appendChild(fragment);
      }

      appendedNodes.forEach((node) => this.revealCardsIn(node));

      if (window.SCROLL && typeof window.SCROLL.resize === 'function') {
        window.SCROLL.resize();
      }
      if (window.REVEAL && typeof window.REVEAL.refresh === 'function') {
        window.REVEAL.refresh();
      }

      const newSentinel = newDoc.querySelector('[data-infinite-sentinel]');
      if (newSentinel && newSentinel.dataset.nextUrl && appendedNodes.length > 0) {
        sentinel.dataset.nextUrl = newSentinel.dataset.nextUrl;
        sentinel.dataset.currentPage = newSentinel.dataset.currentPage || '';
        sentinel.classList.remove('is-loading');
        this.isLoadingMore = false;

        // If sentinel is still near/inside viewport on tall displays, trigger next batch
        const rect = sentinel.getBoundingClientRect();
        if (rect.top <= window.innerHeight + 450) {
          requestAnimationFrame(() => {
            if (!this.isLoadingMore && document.body.contains(sentinel)) {
              this.loadNextPage(sentinel);
            }
          });
        }
      } else {
        this.disconnectInfiniteScroll();
        sentinel.remove();
      }
    } catch (err) {
      if (err.name === 'AbortError') return;
      console.warn('[FilterAjax] Infinite scroll load error', err);
      sentinel.classList.remove('is-loading');
      this.isLoadingMore = false;
      this.attachFallbackLoadButton(sentinel);
    }
  }

  async navigate(url, pushState = true) {
    const listEl = document.querySelector(this.listSelector);

    // Abort any in-flight infinite scroll page load
    this.disconnectInfiniteScroll();

    if (this.abortController) {
      this.abortController.abort();
    }
    this.abortController = new AbortController();

    if (listEl) {
      listEl.style.transition = 'opacity 0.2s ease';
      listEl.style.opacity = '0.5';
      listEl.style.pointerEvents = 'none';
    }

    // Preserve open dropdown param
    const openDropdownParam = this.activeDropdownParam || 
      document.querySelector('.project-header__dropdowns .custom-dropdown .dropdown-menu.is-open')
        ?.closest('.custom-dropdown')?.dataset.filterParam || null;

    try {
      const res = await fetch(url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        signal: this.abortController.signal
      });

      if (!res.ok) throw new Error('Fetch failed with status ' + res.status);

      const html = await res.text();
      const parser = new DOMParser();
      const newDoc = parser.parseFromString(html, 'text/html');

      // Update history state & title
      if (pushState) {
        window.history.pushState(null, '', url);
      }
      if (newDoc.title) {
        document.title = newDoc.title;
      }

      // 1. Update Projects Count
      const newCount = newDoc.querySelector('[data-projects-count]');
      const currentCount = document.querySelector('[data-projects-count]');
      if (newCount && currentCount) {
        currentCount.textContent = newCount.textContent;
      }

      // 2. Morph Dropdowns in top bar with innerHTML
      const newDropdowns = newDoc.querySelector('.project-header__dropdowns');
      const currentDropdowns = document.querySelector('.project-header__dropdowns');
      if (newDropdowns && currentDropdowns && window.Idiomorph) {
        Idiomorph.morph(currentDropdowns, newDropdowns, {
          morphStyle: 'innerHTML',
          ignoreActiveValue: true,
          callbacks: {
            beforeNodeMorphed: (fromEl, toEl) => {
              if (fromEl.classList && fromEl.classList.contains('dropdown-menu') && fromEl.classList.contains('is-open')) {
                toEl.classList.add('is-open');
              }
              if (fromEl.classList && fromEl.classList.contains('dropdown-toggle') && fromEl.getAttribute('aria-expanded') === 'true') {
                toEl.setAttribute('aria-expanded', 'true');
              }
            }
          }
        });
      }

      // 3. Sync Reset Button
      const newReset = newDoc.querySelector('.project-filter__reset');
      const currentReset = document.querySelector('.project-filter__reset');
      if (newReset && !currentReset) {
        const trigger = document.querySelector('.project-search__trigger');
        if (trigger) trigger.insertAdjacentElement('beforebegin', newReset.cloneNode(true));
      } else if (!newReset && currentReset) {
        currentReset.remove();
      }

      // 4. Morph Filter Drawer Panel with innerHTML
      const newPanel = newDoc.querySelector(this.panelSelector);
      const currentPanel = document.querySelector(this.panelSelector);
      if (newPanel && currentPanel && window.Idiomorph) {
        Idiomorph.morph(currentPanel, newPanel, {
          morphStyle: 'innerHTML',
          ignoreActiveValue: true
        });
        // Sync search input value with new URL (important when toggling quick filter chips)
        const currentInput = currentPanel.querySelector('input[name="search"]');
        const newInput = newPanel.querySelector('input[name="search"]');
        if (currentInput && newInput && document.activeElement !== currentInput) {
          currentInput.value = newInput.value || '';
        }
        if (typeof window.initProjectFilter === 'function') {
          window.initProjectFilter();
        }
      }

      // 5. Keep the open dropdown open
      if (openDropdownParam) {
        const matchingDropdown = document.querySelector(`.project-header__dropdowns .custom-dropdown[data-filter-param="${openDropdownParam}"]`);
        if (matchingDropdown) {
          matchingDropdown.querySelector('.dropdown-menu')?.classList.add('is-open');
          matchingDropdown.querySelector('.dropdown-toggle')?.setAttribute('aria-expanded', 'true');
        }
      }
      this.activeDropdownParam = null;

      // 6. Morph Project Cards List
      const newList = newDoc.querySelector(this.listSelector);
      const currentList = document.querySelector(this.listSelector);
      if (newList && currentList) {
        if (window.Idiomorph) {
          Idiomorph.morph(currentList, newList, {
            morphStyle: 'outerHTML'
          });
        } else {
          currentList.replaceWith(newList);
        }
      }

      // 7. Make newly loaded cards visible & re-bind Infinite Scroll
      this.revealCardsIn(document.querySelector(this.listSelector));
      this.setupInfiniteScroll();

      if (window.SCROLL && typeof window.SCROLL.resize === 'function') {
        window.SCROLL.resize();
      }
    } catch (err) {
      if (err.name === 'AbortError') return;
      console.warn('[FilterAjax] AJAX navigation fallback to reload', err);
      window.location.href = url;
    } finally {
      const finalList = document.querySelector(this.listSelector);
      if (finalList) {
        finalList.style.opacity = '1';
        finalList.style.pointerEvents = '';
      }
    }
  }
}

function initFilterAjax() {
  if (window._filterAjax) return;
  window._filterAjax = new FilterAjax();
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initFilterAjax);
} else {
  initFilterAjax();
}
