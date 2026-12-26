// ==========================================================================
// Ajax navigation for the admin panel
//
// Every same-origin /admin link, GET form and POST/PUT/PATCH/DELETE form is
// fetched in the background and only the page content is swapped, so the
// header, sidebar and scroll position never reload. Redirects (flash messages
// and validation errors included) are followed by fetch and the final page is
// rendered the same way.
//
// - `#ajax-page`          the swapped page body (layout wrapper)
// - `[data-ajax-region]`  parts of a page that update on their own. A link inside
//                         one, or a form with `data-ajax-target`, that stays on the
//                         same path only swaps the regions (filters, pagination).
// - `[data-ajax-live]`    on a form: submit while typing (debounced) and on change.
// - `[data-href]`         clickable rows.
// - `[data-ajax="false"]` opt out (language switch, logout, downloads).
// ==========================================================================

const PAGE_SELECTOR = '#ajax-page';
const REGION_SELECTOR = '[data-ajax-region]';
const LIVE_DEBOUNCE_MS = 450;
const TEXT_INPUT_SELECTOR = 'input[type="search"], input[type="text"], input[type="number"], input:not([type])';
const CHANGE_INPUT_SELECTOR = 'select, input[type="date"], input[type="checkbox"], input[type="radio"]';

export class AjaxNavigation {
  constructor({ onBeforeSwap, onAfterSwap, onError } = {}) {
    if (!document.querySelector(PAGE_SELECTOR) || !window.fetch || !window.history?.pushState) {
      return;
    }

    this.onBeforeSwap = onBeforeSwap;
    this.onAfterSwap = onAfterSwap;
    this.onError = onError;
    this.controller = null;
    this.liveTimer = null;
    this.loadedScripts = new Set([...document.scripts].filter((script) => script.src).map((script) => script.src));
    this.progressBar = this.createProgressBar();

    history.replaceState({ ajax: true }, '', window.location.href);
    this.bindEvents();
  }

  bindEvents() {
    document.addEventListener('click', (event) => this.handleClick(event));
    document.addEventListener('submit', (event) => this.handleSubmit(event));
    document.addEventListener('input', (event) => this.handleLiveInput(event));
    document.addEventListener('change', (event) => this.handleLiveChange(event));
    window.addEventListener('popstate', (event) => this.handlePopState(event));
  }

  // ------------------------------------------------------------------ events

  handleClick(event) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
      return;
    }

    const link = event.target.closest('a[href]');
    if (link) {
      if (!this.isAjaxLink(link)) {
        return;
      }
      event.preventDefault();
      const url = new URL(link.href, window.location.href);
      this.visit(url.href, { partial: this.isPartialTarget(link, url) });
      return;
    }

    const row = event.target.closest('[data-href]');
    if (row && !event.target.closest('button, input, select, textarea, label, summary, details')) {
      this.visit(new URL(row.dataset.href, window.location.href).href);
    }
  }

  handleSubmit(event) {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form.closest('[data-ajax="false"]')) {
      return;
    }

    const submitter = event.submitter ?? null;
    const action = new URL(submitter?.getAttribute('formaction') || form.getAttribute('action') || window.location.href, window.location.href);
    if (!this.isAdminUrl(action) || form.target && form.target !== '_self') {
      return;
    }

    event.preventDefault();
    clearTimeout(this.liveTimer);

    const method = (submitter?.getAttribute('formmethod') || form.getAttribute('method') || 'get').toLowerCase();
    const formData = new FormData(form, submitter ?? undefined);

    if (method === 'get') {
      const params = new URLSearchParams();
      formData.forEach((value, key) => {
        if (typeof value === 'string' && value.trim() !== '') {
          params.append(key, value.trim());
        }
      });
      action.search = params.toString();
      action.hash = '';
      this.visit(action.href, { partial: this.isPartialTarget(form, action) });
      return;
    }

    this.request(action.href, { method: 'POST', body: formData }, { submitter, history: 'push' });
  }

  handleLiveInput(event) {
    const field = event.target;
    if (!field.form?.hasAttribute('data-ajax-live') || !field.matches(TEXT_INPUT_SELECTOR)) {
      return;
    }

    clearTimeout(this.liveTimer);
    this.liveTimer = setTimeout(() => {
      if (field.form && field.checkValidity()) {
        field.form.requestSubmit();
      }
    }, LIVE_DEBOUNCE_MS);
  }

  handleLiveChange(event) {
    const field = event.target;
    if (!field.form?.hasAttribute('data-ajax-live') || !field.matches(CHANGE_INPUT_SELECTOR)) {
      return;
    }

    clearTimeout(this.liveTimer);
    if (field.form.checkValidity()) {
      field.form.requestSubmit();
    }
  }

  handlePopState(event) {
    if (!event.state?.ajax) {
      return;
    }
    this.request(window.location.href, { method: 'GET' }, { partial: Boolean(event.state.partial), history: 'none', keepScroll: true });
  }

  // ------------------------------------------------------------------ rules

  isAdminUrl(url) {
    return url.origin === window.location.origin && /^\/admin(\/|$)/.test(url.pathname);
  }

  isAjaxLink(link) {
    if (link.closest('[data-ajax="false"]') || link.hasAttribute('download')) {
      return false;
    }
    if (link.target && link.target !== '_self') {
      return false;
    }

    const rawHref = link.getAttribute('href') ?? '';
    if (rawHref.startsWith('#') || rawHref.startsWith('javascript:')) {
      return false;
    }

    const url = new URL(link.href, window.location.href);
    if (!this.isAdminUrl(url)) {
      return false;
    }

    const onlyHashChanges = url.hash && url.pathname === window.location.pathname && url.search === window.location.search;
    return !onlyHashChanges;
  }

  isPartialTarget(element, url) {
    const wantsPartial = element.hasAttribute('data-ajax-target') || Boolean(element.closest(REGION_SELECTOR));
    return wantsPartial && url.pathname === window.location.pathname && document.querySelector(REGION_SELECTOR) !== null;
  }

  // ------------------------------------------------------------------ requests

  visit(url, { partial = false, history: historyMode = 'push' } = {}) {
    return this.request(url, { method: 'GET' }, { partial, history: historyMode });
  }

  async request(url, init, options = {}) {
    this.controller?.abort();
    const controller = new AbortController();
    this.controller = controller;

    const { submitter } = options;
    if (submitter) {
      submitter.disabled = true;
    }
    this.setLoading(true, options.partial);

    try {
      const response = await fetch(url, {
        ...init,
        signal: controller.signal,
        credentials: 'same-origin',
        headers: {
          Accept: 'text/html, application/xhtml+xml',
          'X-Ajax-Navigation': '1',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        },
      });

      const contentType = response.headers.get('content-type') ?? '';
      if (!contentType.includes('text/html')) {
        window.location.href = response.url;
        return;
      }

      const html = await response.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');

      // A page outside the admin layout (login after session expiry, error pages,
      // an expired CSRF token): let the browser render it normally.
      if (!doc.querySelector(PAGE_SELECTOR)) {
        if (init.method === 'GET' || response.redirected) {
          window.location.href = response.url;
        } else {
          this.onError?.(response.status);
        }
        return;
      }

      const partial = Boolean(options.partial) && new URL(response.url).pathname === window.location.pathname && doc.querySelector(REGION_SELECTOR) !== null;
      await this.swap(doc, partial);
      this.updateHistory(response.url, partial, options.history);

      if (!partial && !options.keepScroll) {
        window.scrollTo({ top: 0, behavior: 'instant' });
      }
    } catch (error) {
      if (error.name !== 'AbortError') {
        console.error('Ajax navigation failed:', error);
        this.onError?.(0);
      }
    } finally {
      if (submitter?.isConnected) {
        submitter.disabled = false;
      }
      if (this.controller === controller) {
        this.controller = null;
        this.setLoading(false);
      }
    }
  }

  updateHistory(url, partial, mode = 'push') {
    if (mode === 'none') {
      return;
    }

    const state = { ajax: true, partial };
    if (mode === 'replace' || url === window.location.href) {
      history.replaceState(state, '', url);
    } else {
      history.pushState(state, '', url);
    }
  }

  // ------------------------------------------------------------------ swapping

  async swap(doc, partial) {
    this.onBeforeSwap?.({ partial });

    if (doc.title) {
      document.title = doc.title;
    }

    if (partial) {
      const regions = [...doc.querySelectorAll(REGION_SELECTOR)].filter((region) => region.id && document.getElementById(region.id));
      for (const region of regions) {
        document.getElementById(region.id).replaceWith(region);
        await this.runScripts(region);
      }
      this.syncForms(doc);
    } else {
      await this.mergeHeadStyles(doc);
      document.body.dataset.page = doc.body.dataset.page ?? '';

      // Sidebar active link and badges, and the header logo (changes on the settings page).
      // The admin's name and email change on the profile page.
      ['.sidebar-nav', '.sidebar-brand', '.navbar-brand', '[data-admin-name]', '[data-admin-email]'].forEach((selector) => {
        const next = doc.querySelector(selector);
        if (next) {
          document.querySelectorAll(selector).forEach((current) => {
            current.innerHTML = next.innerHTML;
          });
        }
      });

      const nextPage = doc.querySelector(PAGE_SELECTOR);
      document.querySelector(PAGE_SELECTOR).replaceWith(nextPage);
      this.closeOpenOverlays();
      await this.runScripts(nextPage);
    }

    this.onAfterSwap?.({ partial });
    document.dispatchEvent(new CustomEvent('ajax:load', { detail: { partial } }));
  }

  // Keeps forms that sit outside the swapped regions (filters) in step with the
  // new URL, without touching the field the user is typing in.
  syncForms(doc) {
    document.querySelectorAll('form[id]').forEach((form) => {
      if (form.closest(REGION_SELECTOR)) {
        return;
      }
      const nextForm = doc.getElementById(form.id);
      if (!(nextForm instanceof HTMLFormElement)) {
        return;
      }

      [...form.elements].forEach((field) => {
        if (!field.name || field === document.activeElement || field.type === 'file') {
          return;
        }
        const nextField = nextForm.elements.namedItem(field.name);
        if (!nextField || nextField instanceof RadioNodeList) {
          return;
        }
        if (field.type === 'checkbox' || field.type === 'radio') {
          field.checked = nextField.checked;
        } else {
          field.value = nextField.value;
        }
      });
    });
  }

  async mergeHeadStyles(doc) {
    const loaded = new Set([...document.head.querySelectorAll('link[rel="stylesheet"]')].map((link) => link.href));
    const pending = [...doc.head.querySelectorAll('link[rel="stylesheet"]')]
      .filter((link) => !loaded.has(link.href))
      .map((link) => new Promise((resolve) => {
        const clone = document.createElement('link');
        [...link.attributes].forEach(({ name, value }) => clone.setAttribute(name, value));
        clone.addEventListener('load', resolve, { once: true });
        clone.addEventListener('error', resolve, { once: true });
        document.head.appendChild(clone);
        setTimeout(resolve, 4000);
      }));

    await Promise.all(pending);
  }

  // Scripts parsed by DOMParser never run, so each one is recreated in order.
  // External scripts load once per session; inline ones run inside a block so
  // their top-level const/let do not collide on the next visit.
  async runScripts(container) {
    for (const oldScript of [...container.querySelectorAll('script')]) {
      const script = document.createElement('script');
      [...oldScript.attributes].forEach(({ name, value }) => script.setAttribute(name, value));

      if (oldScript.src) {
        if (this.loadedScripts.has(oldScript.src)) {
          oldScript.remove();
          continue;
        }
        await new Promise((resolve) => {
          script.addEventListener('load', resolve, { once: true });
          script.addEventListener('error', resolve, { once: true });
          oldScript.replaceWith(script);
        });
        this.loadedScripts.add(oldScript.src);
        continue;
      }

      script.textContent = `{\n${oldScript.textContent}\n}`;
      oldScript.replaceWith(script);
    }
  }

  closeOpenOverlays() {
    document.querySelectorAll('.modal-backdrop, .tooltip, .popover').forEach((element) => element.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('padding-right');
  }

  // ------------------------------------------------------------------ loading UI

  createProgressBar() {
    const bar = document.createElement('div');
    bar.className = 'ajax-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);
    return bar;
  }

  setLoading(isLoading, partial = false) {
    clearTimeout(this.progressTimer);
    document.documentElement.toggleAttribute('data-ajax-loading', isLoading);

    const busyTargets = partial ? document.querySelectorAll(REGION_SELECTOR) : document.querySelectorAll(PAGE_SELECTOR);
    if (isLoading) {
      busyTargets.forEach((element) => element.setAttribute('aria-busy', 'true'));
      this.progressBar.classList.remove('is-done');
      // Skip the bar entirely for responses that come back almost instantly.
      this.progressTimer = setTimeout(() => this.progressBar.classList.add('is-active'), 120);
      return;
    }

    document.querySelectorAll('[aria-busy="true"]').forEach((element) => element.removeAttribute('aria-busy'));
    if (this.progressBar.classList.contains('is-active')) {
      this.progressBar.classList.add('is-done');
      this.progressTimer = setTimeout(() => this.progressBar.classList.remove('is-active', 'is-done'), 300);
    }
  }
}
