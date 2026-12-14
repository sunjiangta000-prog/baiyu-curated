/* Baiyu Curated motion styles. Pure enhancement: the page is complete before this runs. */
(function () {
  'use strict';
  var doc = document;
  var root = doc.documentElement;
  var cfg = window.BY_MOTION && typeof window.BY_MOTION === 'object' ? window.BY_MOTION : {};
  var style = root.getAttribute('data-motion') || 'off';
  var active = root.classList.contains('by-mo');
  var fine = window.matchMedia('(hover: hover) and (pointer: fine)');
  var coarse = window.matchMedia('(hover: none), (pointer: coarse)');
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  var holdScroll = false;
  var scrollIdle = 0;
  var NAMES = { off: '现版', tide: '潮汐', beam: '灯塔', star: '星图', ink: '水墨' };
  var SVG_NS = 'http://www.w3.org/2000/svg';

  function el(tag, className, text) {
    var node = doc.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }
  function store(key, value) {
    try { if (value === null) window.localStorage.removeItem(key); else window.localStorage.setItem(key, value); } catch (error) { /* Storage may be disabled. */ }
  }
  function read(key) {
    try { return window.localStorage.getItem(key); } catch (error) { return null; }
  }
  function rand(min, max) { return min + Math.random() * (max - min); }
  var CURRENT_COLORS = ['rgba(176,112,236,', 'rgba(46,128,214,', 'rgba(255,176,110,', 'rgba(120,70,210,'];
  function makeCurrents(width, height, radius, speed) {
    var currents = [];
    for (var i = 0; i < 4; i += 1) {
      currents.push({
        x: rand(-width * .2, width),
        y: rand(-height * .3, height),
        r: rand(radius[0], radius[1]),
        vx: rand(speed[0], speed[1]) * (i % 2 ? 1 : -1),
        vy: rand(-speed[0] * .35, speed[0] * .35),
        color: CURRENT_COLORS[i],
        alpha: rand(.34, .55)
      });
    }
    return currents;
  }
  function drawCurrents(context, currents, width, height) {
    var i;
    var current;
    var gradient;
    for (i = 0; i < currents.length; i += 1) {
      current = currents[i];
      current.x += current.vx;
      current.y += current.vy;
      if (current.x - current.r > width) current.x = -current.r;
      else if (current.x + current.r < 0) current.x = width + current.r;
      if (current.y - current.r > height) current.y = -current.r;
      else if (current.y + current.r < 0) current.y = height + current.r;
      gradient = context.createRadialGradient(current.x, current.y, 0, current.x, current.y, current.r);
      gradient.addColorStop(0, current.color + current.alpha.toFixed(3) + ')');
      gradient.addColorStop(1, current.color + '0)');
      context.fillStyle = gradient;
      context.beginPath();
      context.arc(current.x, current.y, current.r, 0, 6.283);
      context.fill();
    }
  }
  function drawBand(context, width, height, shift, sway) {
    context.save();
    context.translate(width * 0.5, height * 0.5 + (sway || 0));
    context.rotate(-0.34);
    var thick = Math.max(34, height * 0.46);
    var wash = context.createLinearGradient(0, -thick, 0, thick);
    wash.addColorStop(0, 'rgba(160,140,255,0)');
    wash.addColorStop(0.46, 'rgba(198, 206, 255, .12)');
    wash.addColorStop(0.5, 'rgba(255, 236, 206, .3)');
    wash.addColorStop(0.56, 'rgba(150, 110, 220, .14)');
    wash.addColorStop(1, 'rgba(160,140,255,0)');
    context.fillStyle = wash;
    context.fillRect(-width * 1.2, -thick * 0.55, width * 2.4, thick * 1.1);
    var span = width * 2.2;
    var k;
    var x;
    var knot;
    for (k = 0; k < 3; k += 1) {
      x = ((shift + k * span / 3) % span) - span / 2;
      knot = context.createRadialGradient(x, 0, 0, x, 0, thick * 1.15);
      knot.addColorStop(0, 'rgba(255, 244, 220, .4)');
      knot.addColorStop(1, 'rgba(255, 244, 220, 0)');
      context.fillStyle = knot;
      context.beginPath();
      context.ellipse(x, 0, thick * 1.7, thick * 0.48, 0, 0, 6.283);
      context.fill();
    }
    context.restore();
  }
  function drawPulse(context, pulse, now) {
    var age = (now - pulse.born) / 1000;
    if (age < 0 || age > 1.15) return age > 1.15;
    var radius = 6 + age * 78;
    var alpha = 1 - age / 1.15;
    context.beginPath();
    context.arc(pulse.x, pulse.y, radius, 0, 6.283);
    context.strokeStyle = (pulse.gold ? 'rgba(255,214,160,' : 'rgba(186,226,255,') + (alpha * .82).toFixed(3) + ')';
    context.lineWidth = Math.max(0.7, 2.4 - age * 1.5);
    context.stroke();
    if (age < 0.18) {
      context.fillStyle = 'rgba(255,255,255,' + ((1 - age / 0.18) * .9).toFixed(3) + ')';
      context.beginPath();
      context.arc(pulse.x, pulse.y, 2.4, 0, 6.283);
      context.fill();
    }
    return false;
  }

  /* ---------- Comparison panel ---------- */
  function buildLab() {
    var styles = cfg.styles && typeof cfg.styles === 'object' ? cfg.styles : NAMES;
    var panel = el('section', 'by-mo-lab');
    panel.setAttribute('aria-label', '动效方案对比');
    var head = el('div', 'by-mo-lab-head');
    var title = el('strong', '', '动效方案');
    title.append(el('small', '', '仅在本浏览器预览'));
    var tools = el('div');
    var minimize = el('button', '', '收起');
    minimize.type = 'button';
    var exit = el('button', '', '退出对比');
    exit.type = 'button';
    tools.append(minimize, exit);
    head.append(title, tools);
    var options = el('div', 'by-mo-lab-opts');
    options.setAttribute('role', 'radiogroup');
    options.setAttribute('aria-label', '选择动效方案');
    Object.keys(NAMES).forEach(function (key) {
      if (!Object.prototype.hasOwnProperty.call(styles, key)) return;
      var button = el('button', '', NAMES[key]);
      button.type = 'button';
      button.setAttribute('role', 'radio');
      button.setAttribute('aria-checked', String(key === style));
      button.addEventListener('click', function () {
        if (key === style) return;
        store('by-motion-pick', key);
        window.location.reload();
      });
      options.append(button);
    });
    var label = String(styles[style] || '');
    var desc = el('p', 'by-mo-lab-desc', reduced.matches ? '系统已开启“减少动态效果”，各方案会自动停用。' : (label.indexOf('：') > -1 ? label.split('：')[1] : '当前线上效果，不加额外动效。'));
    var pill = el('button', 'by-mo-lab-pill', '动效 · ' + (NAMES[style] || '现版'));
    pill.type = 'button';
    pill.setAttribute('aria-label', '展开动效方案对比');
    function setMin(min) {
      panel.classList.toggle('is-min', min);
      store('by-motion-lab-min', min ? '1' : null);
    }
    minimize.addEventListener('click', function () { setMin(true); pill.focus({ preventScroll: true }); });
    pill.addEventListener('click', function () { setMin(false); });
    exit.addEventListener('click', function () {
      store('by-motion-lab', null); store('by-motion-pick', null); store('by-motion-lab-min', null);
      var url = new URL(window.location.href);
      url.searchParams.delete('motion-lab');
      window.location.assign(url.href);
    });
    panel.append(head, options, desc, pill);
    if (read('by-motion-lab-min') === '1') panel.classList.add('is-min');
    doc.body.append(panel);
  }
  if (root.hasAttribute('data-motion-lab')) buildLab();
  if (!active) return;

  var hero = doc.querySelector('.by-hero');
  var fxLayer = el('div', 'by-mo-fx');
  fxLayer.setAttribute('aria-hidden', 'true');
  doc.body.append(fxLayer);

  /* ---------- Shared: covers already in cache ---------- */
  doc.querySelectorAll('img').forEach(function (image) { if (image.complete) image.classList.add('is-loaded'); });

  /* ---------- Shared: tap effects and the origin of the next page transition ---------- */
  var TAPPABLE = '.by-card, .by-section-tile, .by-btn, .by-nav a, .by-pagination a, .by-preview-trigger, .by-copy, .by-card-link, .by-breadcrumb a, .by-footer a, .by-mo-top, .byu-fav-btn, .by-search button';
  function spawn(className, x, y, vars) {
    if (fxLayer.childElementCount > 40) fxLayer.firstElementChild.remove();
    var node = el('span', className);
    node.style.setProperty('--x', x + 'px');
    node.style.setProperty('--y', y + 'px');
    if (vars) Object.keys(vars).forEach(function (key) { node.style.setProperty(key, vars[key]); });
    node.addEventListener('animationend', function () { node.remove(); }, { once: true });
    window.setTimeout(function () { node.remove(); }, 1600);
    fxLayer.append(node);
    return node;
  }
  var bursts = {
    tide: function (x, y) { spawn('by-mo-ring', x, y); spawn('by-mo-ring r2', x, y); },
    beam: function (x, y) { spawn('by-mo-flash', x, y); },
    star: function (x, y) {
      var colors = ['#b4e1ff', '#efc788', '#ffffff'];
      for (var i = 0; i < 9; i += 1) {
        var angle = (Math.PI * 2 * i) / 9 + rand(-.3, .3);
        var distance = rand(22, 46);
        spawn('by-mo-spark', x, y, { '--dx': Math.cos(angle) * distance + 'px', '--dy': Math.sin(angle) * distance + 'px', '--c': colors[i % 3] });
      }
    },
    ink: function (x, y) {
      spawn('by-mo-blot', x, y);
      for (var i = 0; i < 3; i += 1) spawn('by-mo-blot b2', x, y, { '--dx': rand(-30, 30) + 'px', '--dy': rand(-26, 26) + 'px' });
    }
  };
  doc.addEventListener('pointerdown', function (event) {
    if (event.button > 0 || !(event.target instanceof Element)) return;
    var target = event.target.closest(TAPPABLE);
    if (!target || target.closest('.by-mo-lab')) return;
    if (bursts[style]) bursts[style](event.clientX, event.clientY);
    var card = target.closest('.by-card');
    if (card && event.pointerType !== 'mouse') {
      var rect = card.getBoundingClientRect();
      card.style.setProperty('--by-mo-gx', (event.clientX - rect.left) + 'px');
      card.style.setProperty('--by-mo-gy', (event.clientY - rect.top) + 'px');
      card.classList.add('is-glint');
      window.setTimeout(function () { card.classList.remove('is-glint'); }, 900);
    }
  }, { passive: true });
  doc.addEventListener('click', function (event) {
    if (!(event.target instanceof Element)) return;
    var link = event.target.closest('a[href]');
    if (!link) return;
    var x = event.clientX;
    var y = event.clientY;
    if (!event.detail) {
      var rect = link.getBoundingClientRect();
      x = rect.left + rect.width / 2;
      y = rect.top + rect.height / 2;
    }
    try { window.sessionStorage.setItem('by-mo-xy', (x / window.innerWidth * 100).toFixed(1) + ',' + (y / window.innerHeight * 100).toFixed(1)); } catch (error) { /* Falls back to the centre. */ }
  });

  /* ---------- Shared: the clicked cover becomes the article cover ---------- */
  function sameDocument(a, b) {
    try {
      var left = new URL(a, window.location.href);
      var right = new URL(b, window.location.href);
      return left.origin === right.origin && left.pathname.replace(/\/$/, '') === right.pathname.replace(/\/$/, '') && left.search === right.search;
    } catch (error) { return false; }
  }
  function clearCoverNames() {
    doc.querySelectorAll('.by-card-cover').forEach(function (cover) { cover.style.viewTransitionName = ''; });
  }
  window.addEventListener('pageswap', function (event) {
    if (!event.viewTransition || !event.activation || !event.activation.entry) return;
    var url = event.activation.entry.url;
    clearCoverNames();
    var match = null;
    doc.querySelectorAll('.by-card-cover[href]').forEach(function (cover) {
      if (!match && sameDocument(cover.getAttribute('href'), url)) match = cover;
    });
    var articleCover = doc.querySelector('.by-article-cover');
    if (match) {
      if (articleCover) articleCover.style.viewTransitionName = 'none';
      match.style.viewTransitionName = 'by-cover';
    }
  });
  window.addEventListener('pagereveal', function (event) {
    if (!event.viewTransition || !window.navigation || !window.navigation.activation || !window.navigation.activation.from) return;
    var from = window.navigation.activation.from.url;
    clearCoverNames();
    var match = null;
    doc.querySelectorAll('.by-card-cover[href]').forEach(function (cover) {
      if (!match && sameDocument(cover.getAttribute('href'), from)) match = cover;
    });
    if (match) match.style.viewTransitionName = 'by-cover';
  });

  /* ---------- Shared: grid ⇄ list morph (called from site.js) ---------- */
  window.BYMotion = {
    viewSwap: function (apply) {
      var touch = window.matchMedia && window.matchMedia('(hover: none), (pointer: coarse)').matches;
      if (touch || typeof doc.startViewTransition !== 'function') { apply(); return; }
      clearCoverNames();
      var named = [];
      var limit = window.innerHeight + 300;
      doc.querySelectorAll('[data-resource-grid] > .by-card').forEach(function (card) {
        var rect = card.getBoundingClientRect();
        if (rect.bottom < -300 || rect.top > limit || named.length > 40) return;
        card.style.viewTransitionName = 'by-card-' + named.length;
        card.style.viewTransitionClass = 'by-mo-card';
        named.push(card);
      });
      root.classList.add('by-mo-swapping');
      var transition = doc.startViewTransition(apply);
      transition.finished.finally(function () {
        root.classList.remove('by-mo-swapping');
        named.forEach(function (card) { card.style.viewTransitionName = ''; card.style.viewTransitionClass = ''; });
      });
    }
  };

  /* ---------- Shared: reveal what was below the fold ---------- */
  var REVEAL = '.by-section-tile, .by-section-head, .by-grid > .by-card, .by-article-body, .by-download-panel, .by-download-row, .by-browse-all, .by-pagination';
  if (typeof window.IntersectionObserver === 'function') {
    var fold = window.innerHeight;
    var revealer = new window.IntersectionObserver(function (entries) {
      var shown = entries.filter(function (entry) { return entry.isIntersecting; });
      shown.sort(function (a, b) { return (a.boundingClientRect.top - b.boundingClientRect.top) || (a.boundingClientRect.left - b.boundingClientRect.left); });
      shown.forEach(function (entry, index) {
        var node = entry.target;
        revealer.unobserve(node);
        node.style.setProperty('--by-mo-j', String(Math.min(index, 8)));
        node.classList.remove('by-mo-wait');
        node.classList.add('by-mo-in');
      });
    }, { rootMargin: '0px 0px -6% 0px' });
    if (!coarse.matches) doc.querySelectorAll(REVEAL).forEach(function (node) {
      if (node.getBoundingClientRect().top > fold - 20) {
        node.classList.add('by-mo-wait');
        revealer.observe(node);
      }
    });
  }

  /* ---------- Shared: counts climb when they come into view ---------- */
  function countUp(node) {
    var match = /^([\d,]+)(.*)$/.exec(node.textContent.trim());
    if (!match) return;
    var target = parseInt(match[1].replace(/,/g, ''), 10);
    if (!(target > 1)) return;
    var suffix = match[2];
    var start = 0;
    function frame(now) {
      if (!start) start = now;
      var p = Math.min(1, (now - start) / 1100);
      var eased = 1 - Math.pow(1 - p, 3);
      node.textContent = Math.round(target * eased).toLocaleString('zh-CN') + suffix;
      if (p < 1) window.requestAnimationFrame(frame);
    }
    window.requestAnimationFrame(frame);
  }
  var counts = doc.querySelectorAll('.by-tile-count');
  if (!coarse.matches && counts.length && typeof window.IntersectionObserver === 'function') {
    var counter = new window.IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        counter.unobserve(entry.target);
        countUp(entry.target);
      });
    });
    counts.forEach(function (node) { counter.observe(node); });
  }

  /* ---------- Shared: sorting applies as soon as it changes ---------- */
  doc.querySelectorAll('.by-filter-form').forEach(function (form) {
    var select = form.querySelector('select[name="by_order"]');
    var submit = form.querySelector('button[type="submit"]');
    if (!select || !submit) return;
    submit.hidden = true;
    select.addEventListener('change', function () {
      if (typeof form.requestSubmit === 'function') form.requestSubmit(); else form.submit();
    });
  });

  /* ---------- Shared: progress line and back-to-top ---------- */
  var progress = el('div', 'by-mo-progress');
  progress.setAttribute('aria-hidden', 'true');
  doc.body.append(progress);
  var timeline = window.CSS && CSS.supports && CSS.supports('animation-timeline: scroll()');
  var top = el('button', 'by-mo-top');
  top.type = 'button';
  top.setAttribute('aria-label', '回到顶部');
  top.innerHTML = '<span class="by-mo-top-ray"></span><span class="by-mo-top-fill"></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg><span class="by-mo-top-seal" aria-hidden="true">顶</span>';
  top.tabIndex = -1;
  doc.body.append(top);
  top.addEventListener('click', function () {
    top.classList.remove('is-launch');
    void top.offsetWidth;
    top.classList.add('is-launch');
    window.setTimeout(function () { window.scrollTo({ top: 0, behavior: 'smooth' }); }, style === 'star' ? 260 : 60);
    var target = doc.querySelector('.by-brand');
    if (target) window.setTimeout(function () { target.focus({ preventScroll: true }); }, 900);
  });
  top.addEventListener('animationend', function () { top.classList.remove('is-launch'); });
  var scrollFrame = 0;
  function onScroll() {
    scrollFrame = 0;
    var y = window.scrollY;
    var shown = y > Math.min(640, window.innerHeight * 0.6);
    if (shown !== top.classList.contains('is-shown')) {
      top.classList.toggle('is-shown', shown);
      top.tabIndex = shown ? 0 : -1;
    }
    if (!timeline) {
      var max = doc.documentElement.scrollHeight - window.innerHeight;
      progress.style.transform = 'scaleX(' + (max > 0 ? Math.min(1, y / max) : 0) + ')';
    }
    if (coarse.matches) {
      if (!holdScroll) {
        holdScroll = true;
        root.classList.add('is-scrolling');
      }
      window.clearTimeout(scrollIdle);
      scrollIdle = window.setTimeout(function () {
        holdScroll = false;
        root.classList.remove('is-scrolling');
        doc.dispatchEvent(new CustomEvent('by-mo-scroll-idle'));
      }, 180);
    }
  }
  window.addEventListener('scroll', function () { if (!scrollFrame) scrollFrame = window.requestAnimationFrame(onScroll); }, { passive: true });
  onScroll();

  /* ---------- Shared: full-page atmosphere, behind the header ---------- */
  var stage = (function () {
    var field = el('div', 'by-mo-field');
    var veil = el('div', 'by-mo-veil');
    field.setAttribute('aria-hidden', 'true');
    veil.setAttribute('aria-hidden', 'true');
    doc.body.prepend(field, veil);
    return { field: field, veil: veil };
  }());

  /* ---------- Shared: pause hero loops when out of sight ---------- */
  function heroLayer() {
    if (!hero) return null;
    var layer = el('div', 'by-mo-hero');
    layer.setAttribute('aria-hidden', 'true');
    hero.prepend(layer);
    if (typeof window.IntersectionObserver === 'function') {
      new window.IntersectionObserver(function (entries) {
        layer.classList.toggle('is-paused', !entries[0].isIntersecting);
        layer.dispatchEvent(new CustomEvent('by-mo-visible', { detail: entries[0].isIntersecting }));
        doc.dispatchEvent(new CustomEvent('by-mo-hero-visible', { detail: entries[0].isIntersecting }));
      }).observe(hero);
    }
    return layer;
  }
  function appendWaves(parent, className) {
    var waves = el('div', className);
    [['w1', 46, 22], ['w2', 58, 16], ['w3', 70, 10]].forEach(function (spec) {
      var svg = doc.createElementNS(SVG_NS, 'svg');
      svg.setAttribute('class', spec[0]);
      svg.setAttribute('viewBox', '0 0 2880 100');
      svg.setAttribute('preserveAspectRatio', 'none');
      var path = doc.createElementNS(SVG_NS, 'path');
      path.setAttribute('d', wavePath(spec[1], spec[2]));
      svg.append(path);
      waves.append(svg);
    });
    parent.append(waves);
    return waves;
  }

  /* ---------- Shared: pointer-follow helpers ---------- */
  function onPointerCard(selector, move, leave) {
    doc.addEventListener('pointermove', function (event) {
      if (!fine.matches || event.pointerType !== 'mouse' || !(event.target instanceof Element)) return;
      var node = event.target.closest(selector);
      if (node) move(node, event);
    }, { passive: true });
    doc.addEventListener('pointerout', function (event) {
      if (!(event.target instanceof Element)) return;
      var node = event.target.closest(selector);
      if (node && !(event.relatedTarget instanceof Node && node.contains(event.relatedTarget))) leave(node);
    });
  }

  /* ---------- 潮汐 Tide ---------- */
  function wavePath(base, amp) {
    var d = 'M0 ' + base + ' Q90 ' + (base - amp) + ' 180 ' + base;
    for (var x = 360; x <= 2880; x += 180) d += ' T' + x + ' ' + base;
    return d + ' V100 H0 Z';
  }
  function initTide() {
    var layer = heroLayer();
    if (layer) {
      appendWaves(layer, 'by-mo-waves');
      for (var i = 0; i < 12; i += 1) {
        var bubble = el('span', 'by-mo-bubble');
        bubble.style.left = rand(4, 96) + '%';
        bubble.style.setProperty('--s', rand(4, 11).toFixed(1) + 'px');
        bubble.style.setProperty('--d', rand(6, 12).toFixed(1) + 's');
        bubble.style.setProperty('--w', rand(0, 8).toFixed(1) + 's');
        bubble.style.setProperty('--x', rand(-30, 30).toFixed(0) + 'px');
        layer.append(bubble);
      }
    }
    appendWaves(stage.field, 'by-mo-sea');
    var pageCount = window.innerWidth < 700 ? 8 : 16;
    for (var n = 0; n < pageCount; n += 1) {
      var rise = el('span', 'by-mo-bubble is-page');
      rise.style.left = rand(2, 98) + '%';
      rise.style.setProperty('--s', rand(7, 18).toFixed(1) + 'px');
      rise.style.setProperty('--d', rand(9, 16).toFixed(1) + 's');
      rise.style.setProperty('--w', rand(0, 10).toFixed(1) + 's');
      rise.style.setProperty('--x', rand(-40, 40).toFixed(0) + 'px');
      stage.field.append(rise);
    }
    if (fine.matches) {
      var holder = doc.createElementNS(SVG_NS, 'svg');
      holder.setAttribute('width', '0');
      holder.setAttribute('height', '0');
      holder.setAttribute('aria-hidden', 'true');
      holder.style.position = 'absolute';
      holder.innerHTML = '<filter id="by-mo-water" x="-5%" y="-5%" width="110%" height="110%"><feTurbulence type="fractalNoise" baseFrequency="0.011 0.032" numOctaves="2" seed="4"><animate attributeName="baseFrequency" dur="7s" values="0.011 0.032;0.015 0.042;0.011 0.032" repeatCount="indefinite"/></feTurbulence><feDisplacementMap in="SourceGraphic" scale="10" xChannelSelector="R" yChannelSelector="G"/></filter>';
      doc.body.append(holder);
      onPointerCard('.by-card', function (card) {
        var image = card.querySelector('.by-card-cover img.is-loaded');
        if (image) image.classList.add('is-watery');
      }, function (card) {
        var image = card.querySelector('.by-card-cover img');
        if (image) image.classList.remove('is-watery');
      });
    }
  }

  /* ---------- 灯塔 Beam ---------- */
  function initBeam() {
    var layer = heroLayer();
    if (layer) {
      var lamp = el('div', 'by-mo-lamp');
      lamp.append(el('div', 'by-mo-beam'), el('div', 'by-mo-beam-core'), el('div', 'by-mo-glow'));
      layer.append(lamp);
    }
    if (!fine.matches) return;
    var spot = el('div', 'by-mo-spot');
    spot.setAttribute('aria-hidden', 'true');
    doc.body.prepend(spot);
    var point = null;
    var frame = 0;
    doc.addEventListener('pointermove', function (event) {
      if (event.pointerType !== 'mouse') return;
      point = [event.clientX, event.clientY];
      if (!frame) frame = window.requestAnimationFrame(function () {
        frame = 0;
        spot.style.transform = 'translate3d(' + point[0] + 'px,' + point[1] + 'px,0)';
        spot.classList.add('is-on');
      });
    }, { passive: true });
    doc.documentElement.addEventListener('pointerleave', function () { spot.classList.remove('is-on'); });
    onPointerCard('.by-card, .by-section-tile', function (card, event) {
      var rect = card.getBoundingClientRect();
      var px = (event.clientX - rect.left) / rect.width;
      var py = (event.clientY - rect.top) / rect.height;
      card.style.setProperty('--by-mo-rx', ((0.5 - py) * 7).toFixed(2) + 'deg');
      card.style.setProperty('--by-mo-ry', ((px - 0.5) * 9).toFixed(2) + 'deg');
      card.style.setProperty('--by-mo-gx', (event.clientX - rect.left).toFixed(0) + 'px');
      card.style.setProperty('--by-mo-gy', (event.clientY - rect.top).toFixed(0) + 'px');
      card.classList.add('is-tilting');
    }, function (card) {
      card.classList.remove('is-tilting');
    });
    onPointerCard('.by-btn-primary, .by-search button, .by-mo-top', function (button, event) {
      var rect = button.getBoundingClientRect();
      var dx = (event.clientX - rect.left - rect.width / 2) * 0.16;
      var dy = (event.clientY - rect.top - rect.height / 2) * 0.28;
      button.style.transform = 'translate(' + Math.max(-6, Math.min(6, dx)).toFixed(1) + 'px,' + Math.max(-4, Math.min(4, dy)).toFixed(1) + 'px)';
    }, function (button) { button.style.transform = ''; });
  }

  /* ---------- 星图 Star ---------- */
  function initStars() {
    var layer = heroLayer();
    pageSky();
    if (layer) {
      var canvas = el('canvas', 'by-mo-stars');
      layer.append(canvas);
      var context = canvas.getContext('2d');
      var stars = [];
      var pointer = null;
      var running = true;
      var width = 0;
      var height = 0;
      var frame = 0;
      var last = 0;
      var meteor = null;
      var nextMeteor = performance.now() + 900;
      var currents = [];
      var pulses = [];
      var nextPulse = performance.now() + 700;
      var boxes = [];
      function contentBoxes() {
        var host = hero.getBoundingClientRect();
        return Array.prototype.map.call(hero.querySelectorAll('.by-hero-title, .by-hero-content > p, .by-search'), function (node) {
          var rect = node.getBoundingClientRect();
          if (!node.matches('.by-search')) {
            var range = doc.createRange();
            range.selectNodeContents(node);
            var tight = range.getBoundingClientRect();
            if (tight.width > 8 && tight.height > 8) rect = tight;
          }
          return {
            l: rect.left - host.left - 16,
            t: rect.top - host.top - 10,
            r: rect.right - host.left + 18,
            b: rect.bottom - host.top + 10
          };
        });
      }
      function blocked(boxes, x, y) {
        for (var i = 0; i < boxes.length; i += 1) {
          var box = boxes[i];
          if (x > box.l && x < box.r && y > box.t && y < box.b) return true;
        }
        return false;
      }
      function clearOf(boxes, x, y, gap) {
        var i;
        var box;
        var cx;
        var cy;
        var dx;
        var dy;
        for (i = 0; i < boxes.length; i += 1) {
          box = boxes[i];
          cx = Math.max(box.l, Math.min(x, box.r));
          cy = Math.max(box.t, Math.min(y, box.b));
          dx = x - cx;
          dy = y - cy;
          if (dx * dx + dy * dy < gap * gap) return false;
        }
        return true;
      }
      var gap = coarse.matches ? 100 : 30;
      function size() {
        var rect = hero.getBoundingClientRect();
        var ratio = coarse.matches ? 1 : Math.min(window.devicePixelRatio || 1, 1.5);
        width = rect.width; height = rect.height;
        canvas.width = Math.round(width * ratio); canvas.height = Math.round(height * ratio);
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        currents = makeCurrents(width, height, [width * .22, width * .38], [1.1, 2.1]);
        boxes = contentBoxes();
        var count = coarse.matches ? Math.max(10, Math.min(16, Math.round(width * height / 18000))) : Math.max(24, Math.min(46, Math.round(width * height / 8000)));
        stars = [];
        for (var i = 0; i < count; i += 1) {
          stars.push({ x: rand(0, width), y: rand(0, height * 0.82), vx: rand(-.11, .11), vy: rand(-.06, .06), r: rand(.7, 2.3), t: rand(0, 6.3), gold: Math.random() < .22 });
        }
      }
      function draw(now) {
        frame = 0;
        if (!running || holdScroll) return;
        frame = window.requestAnimationFrame(draw);
        if (now - last < gap) return;
        last = now;
        context.clearRect(0, 0, width, height);
        drawCurrents(context, currents, width, height);
        var i; var j; var a; var b; var dx; var dy; var d2;
        var aim = pointer && !blocked(boxes, pointer[0], pointer[1]) ? pointer : null;
        var sway = aim ? (aim[1] - height * 0.5) * 0.12 : 0;
        drawBand(context, width, height, (now * 0.06) % (width * 2.2), sway);
        if (aim) {
          var halo = context.createRadialGradient(aim[0], aim[1], 0, aim[0], aim[1], 86);
          halo.addColorStop(0, 'rgba(198,230,255,.22)');
          halo.addColorStop(1, 'rgba(198,230,255,0)');
          context.fillStyle = halo;
          context.beginPath();
          context.arc(aim[0], aim[1], 86, 0, 6.283);
          context.fill();
        }
        var near = [];
        for (i = 0; i < stars.length; i += 1) {
          a = stars[i];
          a.x += a.vx; a.y += a.vy;
          if (a.x < -10) a.x = width + 10; else if (a.x > width + 10) a.x = -10;
          if (a.y < -10) a.y = height * .82; else if (a.y > height * .85) a.y = 0;
          if (aim && !blocked(boxes, a.x, a.y)) {
            dx = aim[0] - a.x; dy = aim[1] - a.y; d2 = dx * dx + dy * dy;
            if (d2 < 36000) near.push({ star: a, d2: d2, dx: dx, dy: dy });
          }
        }
        near.sort(function (p, q) { return p.d2 - q.d2; });
        if (near.length > 7) near.length = 7;
        for (i = 0; i < near.length; i += 1) {
          a = near[i].star;
          if (near[i].d2 > 700) {
            var nx = a.x + near[i].dx * 0.02;
            var ny = a.y + near[i].dy * 0.02;
            if (!blocked(boxes, nx, ny)) { a.x = nx; a.y = ny; }
          }
        }
        context.lineWidth = .6;
        if (!coarse.matches) {
          for (i = 0; i < stars.length; i += 1) {
            a = stars[i];
            if (blocked(boxes, a.x, a.y)) continue;
            for (j = i + 1; j < stars.length; j += 1) {
              b = stars[j];
              if (blocked(boxes, b.x, b.y) || blocked(boxes, (a.x + b.x) / 2, (a.y + b.y) / 2)) continue;
              dx = a.x - b.x; dy = a.y - b.y; d2 = dx * dx + dy * dy;
              if (d2 < 4200) {
                context.strokeStyle = 'rgba(198,232,255,' + ((1 - d2 / 4200) * .55).toFixed(3) + ')';
                context.beginPath(); context.moveTo(a.x, a.y); context.lineTo(b.x, b.y); context.stroke();
              }
            }
          }
        }
        for (i = 0; i < near.length; i += 1) {
          a = near[i].star;
          context.strokeStyle = 'rgba(239,199,136,' + ((1 - near[i].d2 / 36000) * .8).toFixed(3) + ')';
          context.beginPath(); context.moveTo(a.x, a.y); context.lineTo(aim[0], aim[1]); context.stroke();
        }
        if (aim) {
          for (i = 0; i < 3; i += 1) {
            var ang = now / 680 + i * 2.094;
            var ox = aim[0] + Math.cos(ang) * 16;
            var oy = aim[1] + Math.sin(ang) * 9;
            if (blocked(boxes, ox, oy)) continue;
            context.fillStyle = 'rgba(255,244,220,.92)';
            context.beginPath(); context.arc(ox, oy, 1.5, 0, 6.283); context.fill();
          }
        }
        for (i = 0; i < stars.length; i += 1) {
          a = stars[i];
          if (blocked(boxes, a.x, a.y)) continue;
          var glow = .62 + Math.sin(now / 420 + a.t) * .38;
          context.fillStyle = a.gold ? 'rgba(255,214,150,' + (glow * .28).toFixed(3) + ')' : 'rgba(170,214,255,' + (glow * .22).toFixed(3) + ')';
          context.beginPath(); context.arc(a.x, a.y, a.r * 6, 0, 6.283); context.fill();
          context.fillStyle = a.gold ? 'rgba(255,228,176,' + glow.toFixed(3) + ')' : 'rgba(244,250,255,' + glow.toFixed(3) + ')';
          context.beginPath(); context.arc(a.x, a.y, a.r * (a.gold ? 1.45 : 1.1), 0, 6.283); context.fill();
        }
        if (!meteor && now > nextMeteor) meteor = { x: rand(width * .42, width), y: rand(8, height * .78), life: 0 };
        if (meteor) {
          meteor.life += 1;
          var mx = meteor.x - meteor.life * 14;
          var my = meteor.y + meteor.life * 5;
          if (!blocked(boxes, mx, my)) {
            var shade = context.createLinearGradient(mx, my, mx + 150, my - 52);
            shade.addColorStop(0, 'rgba(255,248,230,.95)'); shade.addColorStop(1, 'rgba(255,248,230,0)');
            context.strokeStyle = shade; context.lineWidth = 2.4;
            context.beginPath(); context.moveTo(mx, my); context.lineTo(mx + 150, my - 52); context.stroke();
          }
          if (meteor.life > 26 || blocked(boxes, mx, my) || mx < -40) { meteor = null; nextMeteor = now + rand(700, 1800); }
        }
        if (now > nextPulse) {
          var origin = stars[Math.floor(Math.random() * stars.length)];
          if (origin && clearOf(boxes, origin.x, origin.y, 56)) pulses.push({ x: origin.x, y: origin.y, born: now, gold: origin.gold });
          nextPulse = now + rand(2600, 4600);
        }
        for (i = pulses.length - 1; i >= 0; i -= 1) {
          if (!clearOf(boxes, pulses[i].x, pulses[i].y, 48) || drawPulse(context, pulses[i], now)) pulses.splice(i, 1);
        }
      }
      function start() { if (!frame && running && !holdScroll) frame = window.requestAnimationFrame(draw); }
      size();
      start();
      doc.addEventListener('by-mo-scroll-idle', start);
      if (typeof window.ResizeObserver === 'function') new window.ResizeObserver(size).observe(hero);
      if (doc.fonts && doc.fonts.ready) doc.fonts.ready.then(function () { if (running) size(); });
      if (fine.matches) {
        onPointerCard('.by-card', function (card, event) {
          var rect = card.getBoundingClientRect();
          card.style.setProperty('--by-mo-gx', (event.clientX - rect.left).toFixed(0) + 'px');
          card.style.setProperty('--by-mo-gy', (event.clientY - rect.top).toFixed(0) + 'px');
          card.classList.add('is-aimed');
        }, function (card) { card.classList.remove('is-aimed'); });
      }
      layer.addEventListener('by-mo-visible', function (event) { running = event.detail && !doc.hidden; start(); });
      doc.addEventListener('visibilitychange', function () { running = !doc.hidden; start(); });
      if (fine.matches) {
        hero.addEventListener('pointermove', function (event) {
          var rect = hero.getBoundingClientRect();
          pointer = [event.clientX - rect.left, event.clientY - rect.top];
        }, { passive: true });
        hero.addEventListener('pointerleave', function () { pointer = null; });
      }
    }
    decode(doc.querySelectorAll('.by-archive-head h1'));
  }
  /* Background sky stays behind the cards and only shows in the gaps. */
  function pageSky() {
    /* A full-viewport canvas under the cards stays on the main thread for the whole scroll on a phone. */
    if (coarse.matches) return;
    var canvas = el('canvas', 'by-mo-stars');
    stage.field.append(canvas);
    var context = canvas.getContext('2d');
    var stars = [];
    var running = true;
    var awake = true;
    var width = 0;
    var height = 0;
    var frame = 0;
    var last = 0;
    var meteor = null;
    var nextMeteor = performance.now() + 1400;
    function size() {
      var ratio = Math.min(window.devicePixelRatio || 1, 1.25);
      width = window.innerWidth;
      height = window.innerHeight;
      canvas.width = Math.round(width * ratio);
      canvas.height = Math.round(height * ratio);
      context.setTransform(ratio, 0, 0, ratio, 0, 0);
      var count = Math.max(28, Math.min(64, Math.round(width * height / 28000)));
      stars = [];
      for (var i = 0; i < count; i += 1) {
        stars.push({ x: rand(0, width), y: rand(0, height), r: Math.random() < .12 ? rand(1.2, 1.8) : rand(.35, .9), t: rand(0, 6.3), gold: Math.random() < .16, v: rand(.015, .06) });
      }
    }
    function draw(now) {
      frame = 0;
      if (!running || !awake) return;
      frame = window.requestAnimationFrame(draw);
      if (now - last < 48) return;
      last = now;
      context.clearRect(0, 0, width, height);
      var i;
      var star;
      for (i = 0; i < stars.length; i += 1) {
        star = stars[i];
        star.y -= star.v;
        if (star.y < -8) { star.y = height + 8; star.x = rand(0, width); }
        var glow = .35 + Math.sin(now / 700 + star.t) * .3;
        context.fillStyle = star.gold ? 'rgba(255,214,150,' + glow.toFixed(3) + ')' : 'rgba(226,238,255,' + glow.toFixed(3) + ')';
        context.beginPath();
        context.arc(star.x, star.y, star.r, 0, 6.283);
        context.fill();
      }
      if (!meteor && now > nextMeteor) meteor = { x: width + 20, y: rand(height * .08, height * .9), speed: Math.max(11, width / 90), life: 0 };
      if (meteor) {
        meteor.life += 1;
        var mx = meteor.x - meteor.life * meteor.speed;
        var my = meteor.y + meteor.life * meteor.speed * .28;
        var gradient = context.createLinearGradient(mx, my, mx + 160, my - 46);
        gradient.addColorStop(0, 'rgba(255,252,240,.8)');
        gradient.addColorStop(1, 'rgba(255,252,240,0)');
        context.strokeStyle = gradient;
        context.lineWidth = 1.6;
        context.beginPath();
        context.moveTo(mx, my);
        context.lineTo(mx + 180, my - 52);
        context.stroke();
        if (mx < -200) { meteor = null; nextMeteor = now + rand(2400, 5200); }
      }
    }
    function start() { if (!frame && running && awake) frame = window.requestAnimationFrame(draw); }
    size();
    start();
    window.addEventListener('resize', size, { passive: true });
    doc.addEventListener('by-mo-hero-visible', function (event) {
      awake = !!event.detail;
      if (!awake && frame) { window.cancelAnimationFrame(frame); frame = 0; }
      if (awake && running) start();
    });
    doc.addEventListener('visibilitychange', function () { running = !doc.hidden; if (running && awake) start(); });
  }
  function decode(nodes) {
    try { if (window.sessionStorage.getItem('by-star-decode') === '1') return; } catch (error) { /* Session storage may be blocked. */ }
    var wide = '星屿光海月灯帆岛云川夜辰汐银河曜澜';
    var narrow = '0123456789';
    var armed = false;
    nodes.forEach(function (node) {
      if (node.children.length) return;
      var original = node.textContent;
      var chars = Array.from(original);
      if (!chars.length || chars.length > 60) return;
      if (!armed) {
        armed = true;
        try { window.sessionStorage.setItem('by-star-decode', '1'); } catch (error) { /* Ignore. */ }
      }
      node.setAttribute('aria-label', original);
      var settle = chars.map(function (ch, index) { return /[\s\p{P}\p{S}]/u.test(ch) ? 0 : 260 + index * 46 + rand(0, 180); });
      var begin = 0;
      function tick(now) {
        if (!begin) begin = now;
        var elapsed = now - begin;
        var done = true;
        node.textContent = chars.map(function (ch, index) {
          if (elapsed >= settle[index]) return ch;
          done = false;
          var pool = /[\u2e80-\u9fff\uff00-\uffef]/.test(ch) ? wide : narrow;
          return pool.charAt(Math.floor(Math.random() * pool.length));
        }).join('');
        if (done) { node.textContent = original; node.removeAttribute('aria-label'); return; }
        window.setTimeout(function () { window.requestAnimationFrame(tick); }, 45);
      }
      window.requestAnimationFrame(tick);
    });
  }

  /* ---------- 水墨 Ink ---------- */
  function initInk() {
    var layer = heroLayer();
    if (!layer) return;
    layer.append(el('div', 'by-mo-mist m1'), el('div', 'by-mo-mist m2'), el('div', 'by-mo-mist m1'));
    stage.field.append(el('div', 'by-mo-inkmark', '墨'));
    function bloom() {
      if (doc.hidden) { window.setTimeout(bloom, 1800); return; }
      var blot = el('span', 'by-mo-bloom');
      blot.style.setProperty('--x', rand(-40, window.innerWidth).toFixed(0) + 'px');
      blot.style.setProperty('--y', rand(-20, window.innerHeight).toFixed(0) + 'px');
      stage.field.append(blot);
      blot.addEventListener('animationend', function () { blot.remove(); });
      window.setTimeout(bloom, rand(1600, 2800));
    }
    bloom();
    [
      ['r1', 'M0 200 L0 120 C40 100 70 58 110 70 S170 122 210 96 S270 28 320 50 S400 118 450 100 S540 66 600 88 V200Z', .2],
      ['r2', 'M0 200 L0 150 C50 128 90 108 130 120 S210 162 260 140 S340 96 390 118 S500 162 600 150 V200Z', .26]
    ].forEach(function (spec) {
      var svg = doc.createElementNS(SVG_NS, 'svg');
      svg.setAttribute('class', 'by-mo-ridge ' + spec[0]);
      svg.setAttribute('viewBox', '0 0 600 200');
      svg.setAttribute('preserveAspectRatio', 'none');
      svg.innerHTML = '<defs><linearGradient id="by-mo-ink-' + spec[0] + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#cdd6da" stop-opacity="' + spec[2] + '"/><stop offset=".55" stop-color="#9aa6ab" stop-opacity="' + (spec[2] / 3).toFixed(3) + '"/><stop offset="1" stop-color="#101719" stop-opacity="0"/></linearGradient></defs><path fill="url(#by-mo-ink-' + spec[0] + ')" d="' + spec[1] + '"/>';
      layer.append(svg);
    });
  }

  ({ tide: initTide, beam: initBeam, star: initStars, ink: initInk }[style] || function () {})();
}());
