/* Front-end only. 屿仔 hops along module tops. Not loaded in wp-admin. */
(function () {
  'use strict';

  var fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduced) return;
  var touchMode = !fine;

  var SELECTOR = [
    '.by-section-tile',
    '.by-card',
    '.by-download-panel',
    '.by-article-body',
    '.by-article-hero',
    '.by-header-inner',
    '.by-search',
    '.by-board-form',
    '.by-note > article'
  ].join(',');

  var pet = document.createElement('div');
  pet.className = 'by-pet';
  pet.setAttribute('aria-hidden', 'true');
  pet.innerHTML =
    '<svg class="by-pet-sprite" viewBox="0 0 64 54">' +
      '<path class="by-pet-tail" d="M20 34c-9 1-14 8-11 13 3-4 7-6 12-5" fill="#e4bc7e"/>' +
      '<ellipse cx="36" cy="36" rx="16" ry="12.5" fill="#f0d2a2"/>' +
      '<ellipse cx="37" cy="39" rx="10" ry="7" fill="#f8e7cb"/>' +
      '<circle cx="38" cy="22" r="12" fill="#f3d7aa"/>' +
      '<path d="M28 16l-2-9 8 7z" fill="#e2b56d"/>' +
      '<path d="M42 13l6-8 2 12z" fill="#e2b56d"/>' +
      '<path d="M29.2 14.2l-.6-3.2 3.2 2.2z" fill="#f7e6c4"/>' +
      '<path d="M44.2 12.2l2.2-3 1 4.2z" fill="#f7e6c4"/>' +
      '<g class="by-pet-eyes">' +
        '<ellipse cx="33.5" cy="22" rx="1.7" ry="2.05" fill="#2a1c12"/>' +
        '<ellipse cx="42.5" cy="22" rx="1.7" ry="2.05" fill="#2a1c12"/>' +
        '<circle cx="34.1" cy="21.3" r=".55" fill="#fff8ea"/>' +
        '<circle cx="43.1" cy="21.3" r=".55" fill="#fff8ea"/>' +
      '</g>' +
      '<g class="by-pet-glad">' +
        '<path d="M31.8 22.4q1.7-2.6 3.4 0" fill="none" stroke="#2a1c12" stroke-width="1.15" stroke-linecap="round"/>' +
        '<path d="M40.8 22.4q1.7-2.6 3.4 0" fill="none" stroke="#2a1c12" stroke-width="1.15" stroke-linecap="round"/>' +
      '</g>' +
      '<g class="by-pet-shut">' +
        '<path d="M31.8 22.2q1.7 1.5 3.4 0" fill="none" stroke="#2a1c12" stroke-width="1.1" stroke-linecap="round"/>' +
        '<path d="M40.8 22.2q1.7 1.5 3.4 0" fill="none" stroke="#2a1c12" stroke-width="1.1" stroke-linecap="round"/>' +
      '</g>' +
      '<ellipse cx="38" cy="26.2" rx="1.55" ry="1.05" fill="#7a4e32"/>' +
      '<path d="M38 27.2v1.7" stroke="#7a4e32" stroke-width=".7" fill="none" stroke-linecap="round"/>' +
      '<g class="by-pet-feet">' +
        '<ellipse cx="30" cy="49.2" rx="5" ry="2.5" fill="#d7a864"/>' +
        '<ellipse cx="44" cy="49.2" rx="5" ry="2.5" fill="#d7a864"/>' +
      '</g>' +
      '<g class="by-pet-zzz">' +
        '<text class="z1" x="46" y="12" font-size="6">z</text>' +
        '<text class="z2" x="51" y="8" font-size="7">z</text>' +
        '<text class="z3" x="56" y="4" font-size="8">z</text>' +
      '</g>' +
    '</svg>';

  var shadow = document.createElement('div');
  shadow.className = 'by-pet-shadow';
  var puff = document.createElement('div');
  puff.className = 'by-pet-puff';
  var home = null;

  var STORE = 'by-pet-home';
  var OUT_KEY = 'by-pet-out';
  var HOLD_MS = 480;
  var GLAD_FOR = 1000;
  var x = 0;
  var y = 0;
  var face = 1;
  var jumping = false;
  var jump = null;
  var goal = null;
  var perchEl = null;
  var perchX = 0;
  var nextHopAt = 0;
  var gladUntil = 0;
  var asleep = false;
  var goingHome = false;
  var menuOpen = false;
  var pressTimer = 0;
  var holdFired = false;
  var pressX = 0;
  var pressY = 0;
  var raf = 0;

  var menu = document.createElement('div');
  menu.className = 'by-pet-menu';
  menu.hidden = true;
  menu.setAttribute('role', 'menu');
  var closeBtn = document.createElement('button');
  closeBtn.type = 'button';
  closeBtn.setAttribute('role', 'menuitem');
  closeBtn.textContent = '关闭';
  menu.appendChild(closeBtn);

  function storedHome() {
    try { return window.localStorage.getItem(STORE) === '1'; }
    catch (error) { return false; }
  }

  function pointFor(el, clientX) {
    var rect = el.getBoundingClientRect();
    if (el === home) {
      var door = el.querySelector('svg');
      var box = door ? door.getBoundingClientRect() : rect;
      return { x: box.left + box.width * 0.64, y: box.bottom - 2 };
    }
    var half = 18;
    var lo = rect.left + half;
    var hi = rect.right - half;
    var px = lo > hi ? (rect.left + rect.right) / 2 : Math.min(Math.max(clientX, lo), hi);
    var py = rect.top;
    if (py < 70 && rect.bottom > py + 64) py = rect.bottom;
    return { x: px, y: py };
  }

  var narrowQuery = window.matchMedia('(max-width: 900px)');

  function anchorRow(anchor, button, atEnd) {
    var previous = button.closest('.by-pet-home-row');
    var row = anchor.closest('.by-pet-home-row');
    if (!row) {
      row = document.createElement('div');
      row.className = 'by-pet-home-row';
      anchor.parentElement.insertBefore(row, anchor);
      row.appendChild(anchor);
    }
    if (previous && previous !== row) previous.classList.remove('is-end');
    row.classList.toggle('is-end', !!atEnd);
    var boardHead = row.closest('.by-board-head');
    if (boardHead) boardHead.classList.toggle('has-pet-home', !!atEnd);
    var archiveBlock = row.closest('.by-archive-head > div');
    if (archiveBlock) archiveBlock.classList.toggle('has-pet-home', !!atEnd);
    row.appendChild(button);
    button.classList.add('is-anchored');
    button.classList.remove('is-inline');
  }

  function placeHome(button) {
    var hero = document.querySelector('.by-hero');
    var heroLine = hero && hero.querySelector('.by-hero-content > p:not(.by-kicker):not(.by-hero-ask)');
    if (heroLine) {
      anchorRow(heroLine, button, false);
      return;
    }
    var archiveSearch = document.querySelector('.by-archive-head .by-search');
    if (archiveSearch) {
      var stack = archiveSearch.closest('.by-pet-home-stack');
      if (!stack) {
        stack = document.createElement('div');
        stack.className = 'by-pet-home-stack';
        archiveSearch.parentElement.insertBefore(stack, archiveSearch);
        stack.appendChild(archiveSearch);
      }
      stack.insertBefore(button, archiveSearch);
      button.classList.add('is-anchored');
      button.classList.remove('is-inline');
      return;
    }
    var boardTitle = document.querySelector('.by-board-head h1');
    if (boardTitle && !document.querySelector('.by-article-hero')) {
      anchorRow(boardTitle, button, true);
      return;
    }
    var emptyTitle = document.querySelector('.by-empty h1');
    if (emptyTitle && !archiveTitle) {
      anchorRow(emptyTitle, button);
      return;
    }
    var authTitle = document.querySelector('.byu-auth h1');
    if (authTitle) {
      anchorRow(authTitle, button);
      return;
    }
    var crumb = document.querySelector('.by-breadcrumb');
    if (crumb) {
      anchorRow(crumb, button);
      return;
    }
    var pageTitle = document.querySelector('#by-main h1');
    if (pageTitle) {
      anchorRow(pageTitle, button);
      return;
    }
    var main = document.getElementById('by-main') || document.body;
    button.classList.add('is-anchored');
    main.insertBefore(button, main.firstChild);
  }

  function mountHome() {
    var button = document.querySelector('.by-pet-home');
    if (!button) {
      button = document.createElement('button');
      button.type = 'button';
      button.className = 'by-pet-home';
      button.innerHTML =
        '<svg viewBox="0 0 88 72" aria-hidden="true">' +
          '<path d="M10 34 44 10l34 24" fill="none" stroke="#e2b56d" stroke-width="7" stroke-linejoin="round" stroke-linecap="round"/>' +
          '<path d="M18 32h52v30H18z" fill="#172226" stroke="rgba(213,170,106,.45)" stroke-width="1.2"/>' +
          '<path d="M58 16v-8h6v12" fill="#c99754"/>' +
          '<circle cx="36" cy="44" r="6.5" fill="#efc788"/>' +
          '<circle cx="36" cy="44" r="3.2" fill="#fff4df"/>' +
          '<path d="M52 62 V44 h12 v18z" fill="#101719"/>' +
          '<path d="M52 44 h12" stroke="#d5aa6a" stroke-width="1.4"/>' +
        '</svg><span>屿仔的家</span>';
    }
    placeHome(button);
    if (!mountHome.watching) {
      mountHome.watching = true;
      var reposition = function () { placeHome(button); };
      if (narrowQuery.addEventListener) narrowQuery.addEventListener('change', reposition);
      else if (narrowQuery.addListener) narrowQuery.addListener(reposition);
    }
    return button;
  }

  function usable(el) {
    if (!el || !el.getBoundingClientRect) return false;
    var rect = el.getBoundingClientRect();
    return rect.width >= 24 && rect.height >= 16;
  }

  function surfaceFrom(node) {
    while (node && node !== document.body) {
      if (node.matches && node.matches(SELECTOR) && usable(node)) return node;
      node = node.parentElement;
    }
    return null;
  }

  function nearestSurface(px, py) {
    var nodes = document.querySelectorAll(SELECTOR);
    var best = null;
    var bestScore = Infinity;
    for (var i = 0; i < nodes.length; i += 1) {
      var el = nodes[i];
      if (!usable(el)) continue;
      var rect = el.getBoundingClientRect();
      if (rect.bottom < -40 || rect.top > window.innerHeight + 40) continue;
      var cx = Math.min(Math.max(px, rect.left), rect.right);
      var dx = px - cx;
      var dy = py - rect.top;
      var inside = px >= rect.left && px <= rect.right && py >= rect.top && py <= rect.bottom;
      var score = dx * dx + dy * dy * (inside ? 0.2 : 1);
      if (score < bestScore) {
        bestScore = score;
        best = el;
      }
    }
    return best;
  }

  function surfaceAt(px, py) {
    var stack = document.elementsFromPoint(px, py);
    for (var i = 0; i < stack.length; i += 1) {
      var hit = surfaceFrom(stack[i]);
      if (hit) return hit;
    }
    return nearestSurface(px, py);
  }

  function place(groundY, lift) {
    pet.style.transform = 'translate3d(' + x.toFixed(2) + 'px,' + y.toFixed(2) + 'px,0) translate(-50%,-100%) scaleX(' + face + ')';
    var scale = 1 - (lift || 0) * 0.45;
    shadow.style.opacity = String(0.5 - (lift || 0) * 0.32);
    shadow.style.transform = 'translate3d(' + x.toFixed(2) + 'px,' + groundY.toFixed(2) + 'px,0) translate(-50%,-50%) scale(' + scale.toFixed(3) + ')';
  }

  function duration(dx, dy) {
    var dist = Math.hypot(dx, dy);
    if (dy < 10) return Math.max(170, Math.min(260, 150 + dx * 0.28));
    return Math.max(200, Math.min(460, 180 + dist * 0.28));
  }

  function arcHeight(dx, dy) {
    if (dy < 10) return Math.min(24, 12 + dx * 0.035);
    return Math.min(68, 18 + Math.hypot(dx, dy) * 0.16);
  }

  function chooseLanding() {
    var direct = pointFor(goal.el, goal.nx);
    var dist = Math.hypot(direct.x - x, direct.y - y);
    if (!perchEl || dist < 230) return { el: goal.el, nx: goal.nx };
    var nodes = document.querySelectorAll(SELECTOR);
    var best = null;
    var bestScore = Infinity;
    for (var i = 0; i < nodes.length; i += 1) {
      var el = nodes[i];
      if (el === perchEl || !usable(el)) continue;
      var rect = el.getBoundingClientRect();
      var midX = Math.min(Math.max(goal.nx, rect.left + 18), rect.right - 18);
      var mid = pointFor(el, midX);
      var toGoal = Math.hypot(direct.x - mid.x, direct.y - mid.y);
      var fromHere = Math.hypot(mid.x - x, mid.y - y);
      if (toGoal > dist - 24 || fromHere < 36 || fromHere > 280) continue;
      var score = fromHere + toGoal * 0.2;
      if (score < bestScore) {
        bestScore = score;
        best = { el: el, nx: midX };
      }
    }
    return best || { el: goal.el, nx: goal.nx };
  }

  function maybeHop(now) {
    if (asleep || menuOpen || jumping || !goal || now < nextHopAt || now < gladUntil) return;
    var landing = chooseLanding();
    var to = pointFor(landing.el, landing.nx);
    var dx = Math.abs(to.x - x);
    var dy = Math.abs(to.y - y);
    if (Math.hypot(dx, dy) < 16) return;
    if (Math.abs(to.x - x) > 4) face = to.x > x ? 1 : -1;
    jumping = true;
    pet.classList.add('is-air');
    pet.classList.remove('is-land');
    jump = {
      el: landing.el,
      nx: landing.nx,
      fromX: x,
      fromY: y,
      t0: now,
      dur: duration(dx, dy),
      height: arcHeight(dx, dy)
    };
  }

  function finishHop(to) {
    var landed = jump.el;
    perchEl = landed;
    perchX = jump.nx;
    jumping = false;
    jump = null;
    x = to.x;
    y = to.y;
    pet.classList.remove('is-air');
    pet.classList.add('is-land');
    nextHopAt = performance.now() + 48;
    if (goingHome && landed === home) sleep();
    puff.classList.remove('is-on');
    void puff.offsetWidth;
    puff.style.left = x.toFixed(2) + 'px';
    puff.style.top = y.toFixed(2) + 'px';
    puff.classList.add('is-on');
    window.setTimeout(function () { pet.classList.remove('is-land'); }, 130);
  }

  function tick(now) {
    raf = window.requestAnimationFrame(tick);
    if (jumping && jump) {
      if (!jump.el.isConnected) {
        jumping = false;
        jump = null;
        return;
      }
      var u = (now - jump.t0) / jump.dur;
      var done = u >= 1;
      if (done) u = 1;
      var e = u < 0.5 ? 2 * u * u : 1 - Math.pow(-2 * u + 2, 2) / 2;
      var to = pointFor(jump.el, jump.nx);
      var ground = jump.fromY + (to.y - jump.fromY) * e;
      var arc = Math.sin(u * Math.PI) * jump.height;
      x = jump.fromX + (to.x - jump.fromX) * e;
      y = ground - arc;
      if (done) {
        finishHop(to);
        place(to.y, 0);
      } else {
        place(ground, arc / Math.max(jump.height, 1));
      }
      return;
    }
    if (perchEl && perchEl.isConnected) {
      var stay = pointFor(perchEl, perchX);
      x = stay.x;
      y = stay.y;
    }
    maybeHop(now);
    if (!jumping) place(y, 0);
  }

  function heartAt() {
    var node = document.createElement('span');
    node.className = 'by-pet-heart';
    node.textContent = '♥';
    node.style.left = x + 'px';
    node.style.top = (y - 36) + 'px';
    document.body.appendChild(node);
    window.setTimeout(function () { node.remove(); }, 780);
  }

  function glad() {
    pet.classList.remove('is-asleep');
    pet.classList.add('is-glad');
    gladUntil = performance.now() + GLAD_FOR;
    nextHopAt = gladUntil;
    heartAt();
    window.setTimeout(function () {
      if (!asleep) pet.classList.remove('is-glad');
    }, GLAD_FOR);
  }

  function sleep() {
    goingHome = false;
    asleep = true;
    goal = null;
    jumping = false;
    jump = null;
    gladUntil = 0;
    perchEl = home;
    var spot = pointFor(home, 0);
    perchX = spot.x;
    x = spot.x;
    y = spot.y;
    face = 1;
    pet.classList.remove('is-glad', 'is-air', 'is-land');
    pet.classList.add('is-asleep');
    home.classList.add('is-asleep');
    home.setAttribute('aria-label', '屿仔在睡觉。点一下开灯');
    pet.setAttribute('aria-label', '屿仔在睡觉');
    try {
      window.localStorage.setItem(STORE, '1');
      if (touchMode) window.localStorage.removeItem(OUT_KEY);
    } catch (error) { /* ignore */ }
    place(y, 0);
  }

  function wake(react) {
    asleep = false;
    goingHome = false;
    goal = null;
    pet.classList.remove('is-asleep', 'is-glad');
    home.classList.remove('is-asleep');
    home.setAttribute('aria-label', touchMode ? '屿仔的家' : '屿仔的家。点一下，让它回去睡觉');
    pet.setAttribute('aria-label', '屿仔');
    try {
      window.localStorage.removeItem(STORE);
      if (touchMode) window.localStorage.setItem(OUT_KEY, '1');
    } catch (error) { /* ignore */ }
    if (react !== false) glad();
  }

  function hideMenu() {
    if (!menuOpen) return;
    menu.hidden = true;
    menuOpen = false;
  }

  function openMenu() {
    if (asleep) return;
    var left = Math.min(window.innerWidth - 88, Math.max(8, x - 28));
    var top = Math.max(8, y - 72);
    menu.style.left = left + 'px';
    menu.style.top = top + 'px';
    menu.hidden = false;
    menuOpen = true;
    if (!touchMode) closeBtn.focus();
  }

  function goHome() {
    if (asleep || !home) return;
    hideMenu();
    gladUntil = 0;
    pet.classList.remove('is-glad');
    goingHome = true;
    var rect = home.getBoundingClientRect();
    goal = { el: home, nx: rect.left + rect.width * 0.64 };
    var to = pointFor(home, goal.nx);
    if (Math.hypot(to.x - x, to.y - y) < 22 && !jumping) sleep();
    if (!raf) raf = window.requestAnimationFrame(tick);
  }

  function touchOut() {
    try { return window.localStorage.getItem(OUT_KEY) === '1'; }
    catch (error) { return false; }
  }

  function perchHome(sleeping) {
    perchEl = home;
    var door = pointFor(home, 0);
    perchX = door.x;
    x = door.x;
    y = door.y;
    face = 1;
    if (!sleeping) return;
    asleep = true;
    pet.classList.add('is-asleep');
    home.classList.add('is-asleep');
    home.setAttribute('aria-label', '屿仔在睡觉。点一下开灯');
    pet.setAttribute('aria-label', '屿仔在睡觉');
    try { window.localStorage.setItem(STORE, '1'); } catch (error) { /* ignore */ }
  }

  function clearHold() {
    if (pressTimer) window.clearTimeout(pressTimer);
    pressTimer = 0;
  }

  function onPointer(event) {
    if (goingHome || menuOpen) return;
    var type = event.pointerType;
    if (type && type !== 'mouse' && type !== 'pen' && type !== 'touch') return;
    if (!touchMode && type === 'touch') return;
    var overUi = event.target && event.target.closest && event.target.closest('.by-pet, .by-pet-home, .by-pet-menu');
    if (overUi) return;
    if (asleep) return;
    var el = surfaceAt(event.clientX, event.clientY);
    if (!el) return;
    goal = { el: el, nx: event.clientX };
    if (!raf) raf = window.requestAnimationFrame(tick);
  }

  function boot() {
    home = mountHome();
    var first = document.querySelector('.by-section-tile') || document.querySelector(SELECTOR);
    if (!first || !home) return;
    pet.setAttribute('aria-hidden', 'false');
    pet.setAttribute('role', 'img');
    pet.setAttribute('aria-label', '屿仔');
    home.setAttribute('aria-label', touchMode ? '屿仔的家' : '屿仔的家。点一下，让它回去睡觉');
    if (touchMode) {
      perchHome(!touchOut());
    } else if (storedHome()) {
      asleep = true;
      perchEl = home;
      var door = pointFor(home, 0);
      perchX = door.x;
      x = door.x;
      y = door.y;
      pet.classList.add('is-asleep');
      home.classList.add('is-asleep');
      home.setAttribute('aria-label', '屿仔在睡觉。点一下开灯');
      pet.setAttribute('aria-label', '屿仔在睡觉');
    } else {
      var rect = first.getBoundingClientRect();
      perchEl = first;
      perchX = rect.left + Math.min(72, rect.width / 2);
      var spot = pointFor(first, perchX);
      x = spot.x;
      y = spot.y;
    }
    document.body.appendChild(shadow);
    document.body.appendChild(puff);
    document.body.appendChild(pet);
    document.body.appendChild(menu);
    place(y, 0);
    window.addEventListener('pointermove', onPointer, { passive: true });
    document.addEventListener('pointerdown', function (event) {
      if (menuOpen) {
        if (event.target && event.target.closest && event.target.closest('.by-pet-menu')) return;
        hideMenu();
      }
      if (touchMode && event.pointerType === 'touch') onPointer(event);
    });
    document.addEventListener('pointerup', function (event) {
      if (touchMode && event.pointerType === 'touch') onPointer(event);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') hideMenu();
    });
    pet.addEventListener('pointerdown', function (event) {
      if (event.button !== 0) return;
      if (touchMode) {
        holdFired = false;
        pressX = event.clientX;
        pressY = event.clientY;
        clearHold();
        pressTimer = window.setTimeout(function () {
          pressTimer = 0;
          holdFired = true;
          if (!asleep) openMenu();
        }, HOLD_MS);
        return;
      }
      event.preventDefault();
      event.stopPropagation();
      hideMenu();
      if (asleep) return;
      glad();
    });
    pet.addEventListener('pointerup', function (event) {
      if (!touchMode || event.button !== 0) return;
      clearHold();
      if (holdFired || Math.hypot(event.clientX - pressX, event.clientY - pressY) > 12) return;
      event.preventDefault();
      hideMenu();
      if (asleep) return;
      glad();
    });
    pet.addEventListener('pointercancel', clearHold);
    pet.addEventListener('contextmenu', function (event) {
      event.preventDefault();
      event.stopPropagation();
      if (touchMode) {
        clearHold();
        holdFired = true;
      }
      openMenu();
    });
    closeBtn.addEventListener('click', function () {
      goHome();
    });
    home.addEventListener('click', function (event) {
      event.preventDefault();
      if (asleep) wake();
      else if (!touchMode) goHome();
    });
    raf = window.requestAnimationFrame(tick);
    window.BY_PET = {
      get x() { return x; },
      get y() { return y; },
      get jumping() { return jumping; },
      get face() { return face; }
    };
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
