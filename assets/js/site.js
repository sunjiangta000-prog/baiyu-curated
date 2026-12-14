/* Baiyu Curated: dependency-free, progressive enhancement. */
(function () {
  'use strict';
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.matches('.by-report-form') || !window.fetch || !window.FormData) return;
    event.preventDefault();
    var button = form.querySelector('button[type="submit"]');
    var status = form.querySelector('.by-report-status');
    if (button.disabled) return;
    button.disabled = true;
    status.textContent = '正在提交…';
    fetch(form.getAttribute('data-ajax-url'), {method: 'POST', body: new FormData(form), credentials: 'same-origin'})
      .then(function (response) { return response.json(); })
      .then(function (result) {
        status.textContent = result.data && result.data.message ? result.data.message : '提交失败，请刷新后重试。';
        if (!result.success) button.disabled = false;
      }).catch(function () { status.textContent = '网络连接失败，请稍后重试。'; button.disabled = false; });
  });
}());
(function () {
  'use strict';

  /* Navigation remains ordinary links and a GET form without this enhancement. */
  function enhanceHeader() {
    var header = document.querySelector('.by-header');
    if (!header) return;
    var nav = header.querySelector('#by-navigation');
    var navToggle = header.querySelector('.by-nav-toggle');
    var marker = header.querySelector('.by-nav-marker');
    var searchToggle = header.querySelector('.by-header-search-toggle');
    var searchPanel = header.querySelector('#by-header-search');
    var searchClose = header.querySelector('.by-header-search-close');
    var input = searchPanel && searchPanel.querySelector('input[name="s"]');
    if (!nav || !navToggle || !searchToggle || !searchPanel || !searchClose || !input) return;

    var mobile = window.matchMedia('(max-width: 640px)');
    var adminbar = document.getElementById('wpadminbar');
    var hovered = null;
    var frame = 0;
    var markerFrame = 0;
    var lastTop = -1;

    function moveMarker() {
      markerFrame = 0;
      if (!marker) return;
      var focused = nav.contains(document.activeElement) ? document.activeElement.closest('a') : null;
      var target = hovered || focused || nav.querySelector('a[aria-current="page"]');
      if (!target || !nav.getClientRects().length) {
        marker.classList.remove('is-visible');
        return;
      }
      marker.style.width = target.offsetWidth + 'px';
      marker.style.height = target.offsetHeight + 'px';
      marker.style.transform = 'translate(' + target.offsetLeft + 'px,' + target.offsetTop + 'px)';
      marker.classList.add('is-visible');
    }
    function scheduleMarker() {
      if (!markerFrame) markerFrame = window.requestAnimationFrame(moveMarker);
    }
    function setNav(open, restore) {
      nav.classList.toggle('is-open', open);
      navToggle.setAttribute('aria-expanded', String(open));
      navToggle.setAttribute('aria-label', open ? '收起导航' : '展开导航');
      if (restore) navToggle.focus({ preventScroll: true });
      else if (open && mobile.matches) {
        var firstLink = nav.querySelector('a');
        if (firstLink) firstLink.focus({ preventScroll: true });
      }
      scheduleMarker();
    }
    function setSearch(open, restore) {
      var focusInside = searchPanel.contains(document.activeElement);
      searchPanel.hidden = !open;
      searchToggle.setAttribute('aria-expanded', String(open));
      searchToggle.setAttribute('aria-label', open ? '收起搜索' : '展开搜索');
      if (open) {
        setNav(false);
        input.focus({ preventScroll: true });
      } else if (restore || focusInside) {
        searchToggle.focus({ preventScroll: true });
      }
    }
    function updateScroll() {
      frame = 0;
      /* The WP bar is fixed on desktop but scrolls away on small screens. */
      var top = adminbar ? Math.max(0, Math.min(64, adminbar.getBoundingClientRect().bottom)) : 0;
      if (top !== lastTop) {
        header.style.setProperty('--by-admin-offset', top + 'px');
        lastTop = top;
      }
      header.classList.toggle('is-compact', window.scrollY > 48);
    }
    function scheduleScroll() {
      if (!frame) frame = window.requestAnimationFrame(updateScroll);
    }

    navToggle.addEventListener('click', function () {
      var open = navToggle.getAttribute('aria-expanded') !== 'true';
      if (open) setSearch(false);
      setNav(open);
    });
    searchToggle.addEventListener('click', function () {
      setSearch(searchToggle.getAttribute('aria-expanded') !== 'true');
    });
    searchClose.addEventListener('click', function () { setSearch(false, true); });
    nav.addEventListener('pointerover', function (event) {
      var target = event.target instanceof Element ? event.target.closest('a') : null;
      if (target && nav.contains(target)) { hovered = target; scheduleMarker(); }
    });
    nav.addEventListener('pointerleave', function () { hovered = null; scheduleMarker(); });
    nav.addEventListener('focusin', function () { hovered = null; scheduleMarker(); });
    nav.addEventListener('focusout', scheduleMarker);
    nav.addEventListener('click', function (event) {
      if (event.target instanceof Element && event.target.closest('a')) setNav(false);
    });
    document.addEventListener('click', function (event) {
      if (!searchPanel.contains(event.target) && !searchToggle.contains(event.target)) setSearch(false);
      if (!nav.contains(event.target) && !navToggle.contains(event.target)) setNav(false);
    });
    document.addEventListener('focusin', function (event) {
      if (!searchPanel.contains(event.target) && !searchToggle.contains(event.target)) setSearch(false);
      if (mobile.matches && !nav.contains(event.target) && !navToggle.contains(event.target)) setNav(false);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape') return;
      if (!searchPanel.hidden) { event.preventDefault(); setSearch(false, true); }
      else if (navToggle.getAttribute('aria-expanded') === 'true') { event.preventDefault(); setNav(false, true); }
    });
    function resetNavigation() {
      var restore = mobile.matches && nav.contains(document.activeElement);
      hovered = null;
      setNav(false, restore);
      scheduleScroll();
    }
    if (mobile.addEventListener) mobile.addEventListener('change', resetNavigation);
    else if (mobile.addListener) mobile.addListener(resetNavigation);
    window.addEventListener('scroll', scheduleScroll, { passive: true });
    window.addEventListener('resize', function () { scheduleScroll(); scheduleMarker(); }, { passive: true });
    if (typeof window.ResizeObserver === 'function') {
      new window.ResizeObserver(scheduleMarker).observe(nav);
    }
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(scheduleMarker);

    searchPanel.hidden = true;
    searchToggle.hidden = false;
    searchClose.hidden = false;
    navToggle.hidden = false;
    header.classList.add('is-enhanced');
    updateScroll();
    scheduleMarker();
  }

  function enhanceSectionTiles() {
    var tiles = document.querySelectorAll('.by-section-tile');
    if (!tiles.length || !window.matchMedia) return;
    var fine = window.matchMedia('(hover: hover) and (pointer: fine)');
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    tiles.forEach(function (tile) {
      var frame = 0;
      var point = null;
      function resetLight() {
        if (frame) window.cancelAnimationFrame(frame);
        frame = 0;
        point = null;
        tile.style.removeProperty('--by-tile-x');
        tile.style.removeProperty('--by-tile-y');
      }
      tile.addEventListener('pointermove', function (event) {
        if (!fine.matches || reduced.matches || event.pointerType === 'touch') return;
        point = { x: event.clientX, y: event.clientY };
        if (frame) return;
        frame = window.requestAnimationFrame(function () {
          frame = 0;
          if (!point || reduced.matches || !fine.matches) return;
          var rect = tile.getBoundingClientRect();
          tile.style.setProperty('--by-tile-x', Math.max(0, Math.min(rect.width, point.x - rect.left)) + 'px');
          tile.style.setProperty('--by-tile-y', Math.max(0, Math.min(rect.height, point.y - rect.top)) + 'px');
        });
      }, { passive: true });
      tile.addEventListener('pointerleave', resetLight);
      tile.addEventListener('focus', resetLight);
      if (reduced.addEventListener) reduced.addEventListener('change', resetLight);
      else if (reduced.addListener) reduced.addListener(resetLight);
    });
  }

  function boot() {
    enhanceSectionTiles();
    var config = window.BY && typeof window.BY === 'object' ? window.BY : {};
    var dialog = document.getElementById('by-preview');
    var previewContent = document.getElementById('by-preview-content');
    var status = document.getElementById('by-status');
    var lastFocus = null;
    var request = null;
    var requestVersion = 0;
    var statusTimer;
    var copying = new WeakSet();
    var copyStates = new WeakMap();

    function text(value, limit) {
      return typeof value === 'string' || typeof value === 'number'
        ? String(value).slice(0, limit || 4000)
        : '';
    }

    function element(tag, className, content) {
      var node = document.createElement(tag);
      if (className) node.className = className;
      if (content !== undefined) node.textContent = text(content);
      return node;
    }

    /* Only download buttons may open a validated peer-to-peer URI. */
    function safeUrl(value, download) {
      var raw = text(value, 10000).trim();
      if (!raw || /[\u0000-\u0020\u007f<>"'\\]|%(?:0[0-9a-f]|1[0-9a-f]|7f)/i.test(raw)) return '';
      if (/^https?:\/\//i.test(raw)) {
        try {
          var url = new URL(raw);
          return /^(https?:)$/.test(url.protocol) && url.hostname && !url.username && !url.password ? url.href : '';
        } catch (error) { return ''; }
      }
      if (!download) return '';
      if (/^magnet:\?/i.test(raw)) {
        try {
          var magnet = new URL(raw);
          var identifiers = magnet.searchParams.getAll('xt');
          var validHash = identifiers.some(function (identifier) {
            return /^urn:(?:btih:(?:[a-f0-9]{40}|[a-z2-7]{32})|btmh:1220[a-f0-9]{64})$/i.test(identifier);
          });
          return validHash ? raw : '';
        } catch (error) { return ''; }
      }
      if (/^ed2k:\/\/\|file\|[^|]+\|[1-9][0-9]*\|[a-f0-9]{32}(?:\|[^|]*)*\|\/$/i.test(raw)) return raw;
      var thunder = /^thunder:\/\/([a-z0-9+/]+={0,2})$/i.exec(raw);
      if (thunder) {
        try {
          var decoded = window.atob(thunder[1]);
          if (decoded.slice(0, 2) !== 'AA' || decoded.slice(-2) !== 'ZZ') return '';
          var inner = decoded.slice(2, -2);
          if (!/^https?:\/\//i.test(inner) || /[\u0000-\u0020\u007f<>"'\\]|%(?:0[0-9a-f]|1[0-9a-f]|7f)/i.test(inner)) return '';
          var target = new URL(inner);
          if (!/^(https?:)$/.test(target.protocol) || target.username || target.password
            || !/^[a-z0-9.-]+\.[a-z]{2,}$/i.test(target.hostname)
            || /(?:^|\.)(?:localhost|local|internal|test|invalid)$/i.test(target.hostname)
            || (target.port && target.port !== '80' && target.port !== '443')) return '';
          return raw;
        } catch (error) { return ''; }
      }
      return '';
    }

    function announce(message) {
      if (!status) return;
      window.clearTimeout(statusTimer);
      status.textContent = message;
      statusTimer = window.setTimeout(function () { status.textContent = ''; }, 4200);
    }

    enhanceHeader();

    function setView(view, persist) {
      if (view !== 'grid' && view !== 'list') return;
      function apply() {
        document.querySelectorAll('[data-resource-grid]').forEach(function (grid) {
          grid.classList.toggle('is-list', view === 'list');
        });
        document.querySelectorAll('[data-view]').forEach(function (button) {
          button.setAttribute('aria-pressed', String(button.getAttribute('data-view') === view));
        });
      }
      if (persist && window.BYMotion && typeof window.BYMotion.viewSwap === 'function') window.BYMotion.viewSwap(apply);
      else apply();
      if (persist) {
        try { window.localStorage.setItem('baiyu-resource-view', view); } catch (error) { /* Private mode may disable storage. */ }
      }
    }
    try { setView(window.localStorage.getItem('baiyu-resource-view'), false); } catch (error) { /* The server-rendered grid remains usable. */ }

    /* Image failure keeps a readable, stable card instead of a broken icon. */
    function handleImage(image) {
      if (!(image instanceof HTMLImageElement)) return;
      if (image.matches('.by-card-cover img, .by-article-cover img, .by-preview-image')) {
        image.classList.add('by-image-error');
        image.setAttribute('aria-hidden', 'true');
      }
    }
    document.addEventListener('error', function (event) { handleImage(event.target); }, true);
    document.querySelectorAll('.by-card-cover img, .by-article-cover img').forEach(function (image) {
      if (image.complete && image.naturalWidth === 0) handleImage(image);
    });

    function cancelRequest() {
      requestVersion += 1;
      if (request) { request.abort(); request = null; }
    }

    function closePreview() {
      if (dialog && dialog.open) dialog.close();
    }

    if (dialog) {
      dialog.addEventListener('close', function () {
        cancelRequest();
        document.body.classList.remove('by-preview-open');
        if (lastFocus && lastFocus.isConnected) lastFocus.focus({ preventScroll: true });
        lastFocus = null;
      });
      dialog.addEventListener('click', function (event) {
        if (event.target !== dialog) return;
        var bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) closePreview();
      });
      // showModal() supplies the focus trap and Escape handling in the browser.
    }

    function loadingState() {
      var state = element('div', 'by-preview-state by-preview-loading');
      state.setAttribute('role', 'status');
      state.append(element('h3', '', '正在读取资源'), element('p', '', '片刻后即可查看介绍与下载地址。'));
      previewContent.replaceChildren(state);
      previewContent.setAttribute('aria-busy', 'true');
    }

    function errorState(id, fallbackUrl, message) {
      previewContent.setAttribute('aria-busy', 'false');
      var state = element('div', 'by-preview-state by-preview-error');
      state.setAttribute('role', 'alert');
      state.append(element('h3', '', '暂时无法打开预览'), element('p', '', message || '网络连接暂时中断，请重试或查看完整介绍。'));
      var actions = element('div', 'by-preview-state-actions');
      var retry = element('button', 'by-btn by-btn-primary', '重新加载');
      retry.type = 'button';
      retry.addEventListener('click', function () { loadPreview(id, fallbackUrl); });
      actions.append(retry);
      if (fallbackUrl) {
        var fallback = element('a', 'by-btn by-btn-secondary', '查看完整介绍');
        fallback.setAttribute('href', fallbackUrl);
        actions.append(fallback);
      }
      state.append(actions);
      previewContent.replaceChildren(state);
    }

    function codeRow(label, value) {
      var row = element('div', 'by-code');
      var labelNode = element('span', '', label + '：');
      labelNode.append(element('code', '', text(value, 500)));
      var button = element('button', 'by-copy', '复制');
      button.type = 'button';
      button.setAttribute('data-copy', text(value, 500));
      button.setAttribute('aria-label', '复制' + label);
      row.append(labelNode, button);
      return row;
    }

    function downloadRow(item, index) {
      var row = element('div', 'by-download-row');
      var head = element('div', 'by-download-head');
      var source = text(item.source, 120) || text(item.name, 120) || '资源链接';
      var provider = element('span', 'by-provider');
      var icon = element('span', 'by-provider-icon', source.slice(0, 1));
      icon.setAttribute('aria-hidden', 'true');
      provider.append(icon, element('span', '', source));
      head.append(provider);
      var address = safeUrl(item.url, true);
      if (address) {
        var link = element('a', 'by-btn ' + (index === 0 ? 'by-btn-primary' : 'by-btn-secondary'), '打开链接');
        link.setAttribute('href', address);
        link.setAttribute('target', '_blank');
        link.setAttribute('rel', 'noopener noreferrer nofollow');
        link.setAttribute('aria-label', '打开' + source + '（新窗口）');
        head.append(link);
      }
      row.append(head);
      var name = text(item.name, 200);
      if (name && name !== source) row.append(element('p', 'by-download-name', name));
      if (!address) row.append(element('p', 'by-download-unavailable', '此地址暂不可用，请查看完整介绍。'));
      if (text(item.code)) row.append(codeRow('提取码', item.code));
      if (text(item.pass)) row.append(codeRow('解压密码', item.pass));
      if (text(item.size)) row.append(element('p', 'by-download-size', text(item.size, 100)));
      return row;
    }

    function renderPreview(data, fallbackUrl) {
      var fragment = document.createDocumentFragment();
      var imageUrl = safeUrl(data.image, false);
      if (imageUrl) {
        var cover = element('img', 'by-preview-image');
        cover.setAttribute('src', imageUrl);
        cover.setAttribute('alt', '');
        cover.setAttribute('width', '640');
        cover.setAttribute('height', '400');
        cover.setAttribute('decoding', 'async');
        fragment.append(cover);
      }
      var title = element('h3', 'by-preview-title', text(data.title, 400) || '资源详情');
      title.id = 'by-preview-title';
      fragment.append(title);
      var meta = element('div', 'by-preview-meta');
      var sectionName = data.section && typeof data.section === 'object' ? text(data.section.name, 100) : '';
      if (sectionName) meta.append(element('span', '', sectionName));
      if (text(data.provider)) meta.append(element('span', '', text(data.provider, 120)));
      if (meta.childElementCount) fragment.append(meta);
      if (text(data.excerpt)) fragment.append(element('p', 'by-preview-excerpt', text(data.excerpt, 1600)));

      var downloads = element('section', 'by-preview-downloads');
      var heading = element('h3', '', '下载地址');
      heading.id = 'by-preview-download-heading';
      downloads.setAttribute('aria-labelledby', heading.id);
      downloads.append(heading);
      var rows = Array.isArray(data.downloads) ? data.downloads.filter(function (row) { return row && typeof row === 'object'; }).slice(0, 30) : [];
      if (rows.length) {
        var list = element('div', 'by-download-list');
        rows.forEach(function (row, index) { list.append(downloadRow(row, index)); });
        downloads.append(list);
      } else {
        downloads.append(element('p', 'by-download-unavailable', '暂未添加下载地址，可先查看完整介绍。'));
      }
      fragment.append(downloads);
      var articleUrl = safeUrl(data.url, false) || fallbackUrl;
      if (articleUrl) {
        var more = element('a', 'by-preview-more', '查看完整介绍 →');
        more.setAttribute('href', articleUrl);
        fragment.append(more);
      }
      previewContent.replaceChildren(fragment);
      previewContent.setAttribute('aria-busy', 'false');
    }

    async function loadPreview(id, fallbackUrl) {
      cancelRequest();
      var version = requestVersion;
      loadingState();
      var endpoint = safeUrl(text(config.restUrl, 1500) + encodeURIComponent(id), false);
      if (!endpoint) {
        errorState(id, fallbackUrl, '预览服务暂未配置，可直接查看完整介绍。');
        return;
      }
      var controller = typeof AbortController === 'function' ? new AbortController() : null;
      request = controller;
      var timedOut = false;
      var timeout = controller ? window.setTimeout(function () { timedOut = true; controller.abort(); }, 15000) : null;
      var headers = { Accept: 'application/json' };
      if (text(config.nonce)) headers['X-WP-Nonce'] = text(config.nonce, 200);
      try {
        var response = await window.fetch(endpoint, {
          method: 'GET',
          credentials: 'same-origin',
          headers: headers,
          signal: controller ? controller.signal : undefined
        });
        if (!response.ok) {
          var failure = new Error('Preview request failed');
          failure.status = response.status;
          throw failure;
        }
        var data = await response.json();
        if (version !== requestVersion || !dialog.open) return;
        if (!data || typeof data !== 'object' || Array.isArray(data) || !text(data.title)) throw new Error('Invalid preview response');
        renderPreview(data, fallbackUrl);
      } catch (error) {
        if (version !== requestVersion || !dialog.open) return;
        if (error.name === 'AbortError' && !timedOut) return;
        var message = timedOut ? '读取时间较长，请重新加载，或直接查看完整介绍。' : '连接暂时中断，请重试或查看完整介绍。';
        if (error.status === 404 || error.status === 403 || error.status === 401) message = '此资源暂不可预览，可打开完整介绍查看。';
        errorState(id, fallbackUrl, message);
      } finally {
        window.clearTimeout(timeout);
        if (version === requestVersion) request = null;
      }
    }

    function openPreview(trigger) {
      var id = trigger.getAttribute('data-preview-id') || '';
      var fallbackUrl = safeUrl(trigger.getAttribute('data-url'), false);
      if (!/^\d+$/.test(id) || !dialog || !previewContent || typeof dialog.showModal !== 'function') {
        if (fallbackUrl) window.location.assign(fallbackUrl);
        else announce('此资源暂不可预览。');
        return;
      }
      lastFocus = trigger;
      if (!dialog.open) dialog.showModal();
      document.body.classList.add('by-preview-open');
      var closeButton = dialog.querySelector('[data-preview-close]');
      if (closeButton) closeButton.focus({ preventScroll: true });
      loadPreview(id, fallbackUrl);
    }

    function fallbackCopy(value) {
      var active = document.activeElement;
      var textarea = element('textarea');
      textarea.value = value;
      textarea.readOnly = true;
      textarea.setAttribute('aria-label', '待复制的内容');
      textarea.style.cssText = 'position:fixed;top:0;left:0;width:1px;height:1px;opacity:0;pointer-events:none;font-size:16px;';
      // A native modal makes body siblings inert, so keep the fallback inside it.
      (dialog && dialog.open ? dialog : document.body).append(textarea);
      var copied = false;
      try {
        textarea.focus({ preventScroll: true });
        textarea.select();
        textarea.setSelectionRange(0, value.length);
        copied = typeof document.execCommand === 'function' && document.execCommand('copy') === true;
      } catch (error) { copied = false; }
      textarea.remove();
      if (active && active.isConnected && typeof active.focus === 'function') active.focus({ preventScroll: true });
      return copied;
    }

    async function copyValue(button) {
      if (copying.has(button)) return;
      var value = button.getAttribute('data-copy');
      if (value === null || value === '') { announce('没有可复制的内容。'); return; }
      copying.add(button);
      var state = copyStates.get(button);
      if (!state) {
        state = { nodes: Array.from(button.childNodes).map(function (node) { return node.cloneNode(true); }), label: button.getAttribute('aria-label'), timer: null };
        copyStates.set(button, state);
      }
      window.clearTimeout(state.timer);
      var copied = false;
      if (navigator.clipboard && window.isSecureContext) {
        try { await navigator.clipboard.writeText(value); copied = true; } catch (error) { copied = false; }
      }
      if (!copied) copied = fallbackCopy(value);
      button.classList.toggle('is-copied', copied);
      button.classList.toggle('is-copy-error', !copied);
      button.textContent = copied ? '已复制' : '复制失败';
      button.setAttribute('aria-label', copied ? '已复制，可再次复制' : '复制失败，可再次尝试');
      announce(copied ? '已复制到剪贴板。' : '复制未成功，请选中旁边的内容手动复制。');
      state.timer = window.setTimeout(function () {
        button.replaceChildren.apply(button, state.nodes.map(function (node) { return node.cloneNode(true); }));
        button.classList.remove('is-copied', 'is-copy-error');
        if (state.label !== null) button.setAttribute('aria-label', state.label);
        else button.removeAttribute('aria-label');
      }, 2600);
      copying.delete(button);
    }

    document.addEventListener('click', function (event) {
      var target = event.target instanceof Element ? event.target : null;
      if (!target) return;
      var preview = target.closest('[data-preview-id]');
      if (preview) { event.preventDefault(); openPreview(preview); return; }
      if (target.closest('[data-preview-close]')) { event.preventDefault(); closePreview(); return; }
      var copy = target.closest('[data-copy]');
      if (copy) { event.preventDefault(); copyValue(copy); return; }
      var view = target.closest('[data-view]');
      if (view) { event.preventDefault(); setView(view.getAttribute('data-view'), true); }
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, { once: true });
  else boot();
}());
