<?php
declare(strict_types=1);

header('Content-Type: application/javascript; charset=utf-8');
header('X-Content-Type-Options: nosniff');
?>
/* ==========================================================================
   CAIRS - assets/js/script.php
   Plain JavaScript, no libraries. Each section is a small function that
   only runs if the element it needs exists on the current page.

   1  Helpers              6  Toast messages (success fades out)
   2  Sidebar drawer       7  Count-up numbers on stat cards
   3  Dropdown menu        8  Photo preview (with Change / Remove)
   4  Live clock           9  Print / Save as PDF
   5  Modals + confirm    10  Maps (Leaflet): picker, report map, admin map
                          11  Live updates (bell count, SOS toast)
   ========================================================================== */
(function () {
  'use strict';

  /* 1. HELPERS ----------------------------------------------------------- */
  function $(selector, root) { return (root || document).querySelector(selector); }
  function $all(selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); }
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var APP_BASE = document.body ? (document.body.getAttribute('data-base') || '') : '';
  function appUrl(path) {
    if (!path || path.charAt(0) !== '/') return path;
    return APP_BASE + path;
  }

  function formatPhMobile(raw) {
    var s = String(raw || '').trim();
    if (!s || /[a-zA-Z]/.test(s)) return s;
    var compact = s.replace(/[\s\-().]+/g, '');
    var m = compact.match(/^(?:\+?63|0)?(9\d{9}|89[5-8]\d{7})$/);
    if (!m) return s;
    var sub = m[1];
    return '+63 ' + sub.slice(0, 3) + ' ' + sub.slice(3, 6) + ' ' + sub.slice(6, 10);
  }

  function formatPhLocalSubscriber(raw) {
    var s = String(raw || '').trim();
    if (!s || /[a-zA-Z]/.test(s)) return s;
    var compact = s.replace(/[\s\-().]+/g, '');
    var m = compact.match(/^(?:\+?63|0)?(9\d{9}|89[5-8]\d{7})$/);
    if (!m) return s;
    var sub = m[1];
    return sub.slice(0, 3) + ' ' + sub.slice(3, 6) + ' ' + sub.slice(6, 10);
  }

  function formatPhLocalSubscriberTyping(raw) {
    var s = String(raw || '');
    if (!s || /[a-zA-Z]/.test(s)) return s;
    var compact = s.replace(/[\s\-().]+/g, '');
    var rest = '';
    if (/^(?:\+?63)(?:9|89)/.test(compact)) {
      rest = compact.replace(/^\+?63/, '');
    } else if (/^0(?:9|89)/.test(compact)) {
      rest = compact.slice(1);
    } else if (/^(?:9|89)/.test(compact)) {
      rest = compact;
    } else {
      return s;
    }
    rest = rest.replace(/\D/g, '').slice(0, 10);
    if (!rest) return '';
    var out = rest.slice(0, 3);
    if (rest.length > 3) out += ' ' + rest.slice(3, 6);
    if (rest.length > 6) out += ' ' + rest.slice(6, 10);
    return out;
  }

  function formatPhHotline(raw) {
    var s = String(raw || '').trim();
    if (!s || /[a-zA-Z]/.test(s)) return s;
    var mob = formatPhMobile(s);
    if (mob !== s || /^\+63 (?:9|89)/.test(mob)) return mob;
    var compact = s.replace(/[\s\-().]+/g, '');
    var isIntl = compact.indexOf('+63') === 0 || compact.indexOf('63') === 0;
    var m;
    if (/^\d{3,5}$/.test(compact)) return compact;
    if ((m = compact.match(/^1800(\d{7,10})$/))) return '1-800-' + m[1];
    if ((m = compact.match(/^(?:\+?63|0)2(\d{4})(\d{4})$/))) return isIntl ? '+63 2 ' + m[1] + ' ' + m[2] : '(02) ' + m[1] + '-' + m[2];
    if ((m = compact.match(/^(?:\+?63|0)2(\d{3})(\d{4})$/))) return isIntl ? '+63 2 ' + m[1] + ' ' + m[2] : '(02) ' + m[1] + '-' + m[2];
    if ((m = compact.match(/^(?:\+?63|0)([3-8]\d)(\d{3})(\d{4})$/))) return isIntl ? '+63 ' + m[1] + ' ' + m[2] + ' ' + m[3] : '(0' + m[1] + ') ' + m[2] + '-' + m[3];
    if ((m = compact.match(/^(\d{3})(\d{4})$/))) return m[1] + '-' + m[2];
    return s;
  }

  function initPhPhoneInputs(scope) {
    var root = scope || document;
    $all('[data-ph-mobile]', root).forEach(function (inp) {
      if (inp.dataset.phBound === '1') return;
      inp.dataset.phBound = '1';
      if (inp.value) inp.value = formatPhLocalSubscriber(inp.value);
      var wrap = inp.closest ? inp.closest('.ph-phone-wrap') : null;
      var prefix = wrap ? wrap.querySelector('.ph-phone-prefix') : null;
      if (prefix && prefix.dataset.phFocusBound !== '1') {
        prefix.dataset.phFocusBound = '1';
        prefix.addEventListener('click', function () { inp.focus(); });
      }
      inp.addEventListener('input', function (ev) {
        if (ev && ev.inputType && ev.inputType.indexOf('delete') === 0) return;
        var atEnd = inp.selectionStart === inp.value.length && inp.selectionEnd === inp.value.length;
        if (!atEnd) return;
        var next = formatPhLocalSubscriberTyping(inp.value);
        if (next !== inp.value) inp.value = next;
      });
      inp.addEventListener('blur', function () {
        var next = formatPhLocalSubscriber(inp.value);
        if (next !== inp.value) {
          inp.value = next;
          inp.dispatchEvent(new Event('input', { bubbles: true }));
        }
      });
      if (inp.form && inp.form.dataset.phFormBound !== '1') {
        inp.form.dataset.phFormBound = '1';
        inp.form.addEventListener('submit', function () {
          $all('[data-ph-mobile]', inp.form).forEach(function (f) {
            f.value = formatPhLocalSubscriber(f.value);
          });
        });
      }
    });

    $all('[data-ph-hotline]', root).forEach(function (inp) {
      if (inp.dataset.phBound === '1') return;
      inp.dataset.phBound = '1';
      if (inp.value) inp.value = formatPhHotline(inp.value);
      inp.addEventListener('blur', function () {
        var next = formatPhHotline(inp.value);
        if (next !== inp.value) {
          inp.value = next;
          inp.dispatchEvent(new Event('input', { bubbles: true }));
        }
      });
      if (inp.form && inp.form.dataset.phFormBound !== '1') {
        inp.form.dataset.phFormBound = '1';
        inp.form.addEventListener('submit', function () {
          $all('[data-ph-hotline]', inp.form).forEach(function (f) {
            f.value = formatPhHotline(f.value);
          });
        });
      }
    });
  }

  var THEME_KEY = 'cairs_theme';

  function normalizeThemeMode(raw) {
    return raw === 'dark' ? 'dark' : raw === 'system' ? 'system' : 'light';
  }

  function getStoredThemeMode() {
    try {
      return normalizeThemeMode(localStorage.getItem(THEME_KEY));
    } catch (_) {
      return 'light';
    }
  }

  function resolveTheme(mode) {
    if (mode === 'system') {
      return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
    }
    return mode === 'dark' ? 'dark' : 'light';
  }

  function syncThemeUi() {
    var root = document.documentElement;
    var resolved = root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    var mode = normalizeThemeMode(root.getAttribute('data-theme-mode') || getStoredThemeMode());
    var isDark = resolved === 'dark';
    var toggleLabel = isDark ? 'Switch to light mode' : 'Switch to dark mode';

    $all('[data-theme-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      btn.setAttribute('aria-label', toggleLabel);
      btn.setAttribute('title', toggleLabel);
    });

    $all('[data-theme-set]').forEach(function (btn) {
      var btnMode = btn.getAttribute('data-theme-set');
      var inSideSwitch = !!(btn.closest && btn.closest('.sp-theme-switch'));
      var on = inSideSwitch ? (btnMode === resolved) : (btnMode === mode);
      btn.classList.toggle('is-active', on);
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    });

    var statusText = mode === 'system'
      ? ('System (' + (isDark ? 'Dark' : 'Light') + ')')
      : (isDark ? 'Dark Mode' : 'Light Mode');
    $all('[data-theme-status]').forEach(function (el) {
      el.textContent = statusText;
    });

    var noteText = 'Active palette: ' + (isDark ? 'Dark' : 'Light') + (mode === 'system' ? ' (System)' : '');
    $all('[data-theme-resolved-note]').forEach(function (el) {
      el.textContent = noteText;
    });
  }

  function applyTheme(mode) {
    var root = document.documentElement;
    var normMode = normalizeThemeMode(mode);
    var resolved = resolveTheme(normMode);

    root.classList.add('no-theme-transition');
    root.setAttribute('data-theme', resolved);
    root.setAttribute('data-theme-mode', normMode);

    var metaTheme = $('meta[name="theme-color"]');
    if (metaTheme) {
      metaTheme.setAttribute('content', resolved === 'dark' ? '#0b1220' : '#0f1b2d');
    }

    syncThemeUi();

    try {
      document.dispatchEvent(new CustomEvent('cairs:themechange', {
        detail: { theme: resolved, mode: normMode }
      }));
    } catch (_) {}

    void root.offsetWidth;
    root.classList.remove('no-theme-transition');
  }

  function initTheme() {
    applyTheme(getStoredThemeMode());

    if (initTheme._bound) return;
    initTheme._bound = true;

    document.addEventListener('click', function (e) {
      var setBtn = e.target && e.target.closest ? e.target.closest('[data-theme-set]') : null;
      if (setBtn) {
        var nextMode = normalizeThemeMode(setBtn.getAttribute('data-theme-set'));
        try { localStorage.setItem(THEME_KEY, nextMode); } catch (_) {}
        applyTheme(nextMode);
        return;
      }

      var toggleBtn = e.target && e.target.closest ? e.target.closest('[data-theme-toggle]') : null;
      if (toggleBtn) {
        var curIsDark = document.documentElement.getAttribute('data-theme') === 'dark';
        var flipped = curIsDark ? 'light' : 'dark';
        try { localStorage.setItem(THEME_KEY, flipped); } catch (_) {}
        applyTheme(flipped);
      }
    });

    if (window.matchMedia) {
      var mq = window.matchMedia('(prefers-color-scheme: dark)');
      var onSysChange = function () {
        if (getStoredThemeMode() === 'system') applyTheme('system');
      };
      if (mq.addEventListener) mq.addEventListener('change', onSysChange);
      else if (mq.addListener) mq.addListener(onSysChange);
    }

    window.addEventListener('storage', function (e) {
      if (e.key === THEME_KEY) {
        applyTheme(e.newValue || 'light');
      }
    });
  }


  /* 2. SIDEBAR DRAWER & COLLAPSIBLE SIDE PANEL --------------------------- */
  var sidebarNavApi = null;

  function initSidebarNavAnimation() {
    var nav = $('.sidebar nav');
    if (!nav) return null;

    var pill = $('.nav-active-pill', nav);
    if (!pill) {
      pill = document.createElement('span');
      pill.className = 'nav-active-pill';
      pill.setAttribute('aria-hidden', 'true');
      nav.insertBefore(pill, nav.firstChild);
    }
    nav.classList.add('has-pill');

    var links = $all('a[href]', nav);
    links.forEach(function (a, idx) {
      a.style.setProperty('--nav-idx', String(Math.min(idx, 10)));
    });

    var lastLink = null;
    var moveTimer = null;
    var revealTimer = null;

    function resolveInitialActive() {
      var curPath = window.location.pathname;
      var curHash = window.location.hash;
      var exact = null;
      var pathOnly = null;
      for (var i = 0; i < links.length; i++) {
        try {
          var u = new URL(links[i].href, window.location.href);
          if (u.pathname !== curPath) continue;
          if (u.hash === curHash) { exact = links[i]; break; }
          if (!u.hash && !pathOnly) pathOnly = links[i];
        } catch (_) {}
      }
      var best = exact || pathOnly;
      if (best) {
        links.forEach(function (l) {
          var on = l === best;
          l.classList.toggle('active', on);
          if (on) l.setAttribute('aria-current', 'page');
          else l.removeAttribute('aria-current');
        });
        return best;
      }
      return $('a.active', nav);
    }

    function positionPill(animate) {
      var active = $('a.active', nav);
      if (!active || active.offsetHeight === 0) {
        pill.classList.remove('is-ready');
        lastLink = active;
        return;
      }
      var y = active.offsetTop;
      var h = active.offsetHeight;

      if (!animate || !pill.classList.contains('is-ready')) {
        var prevTransition = pill.style.transition;
        pill.style.transition = 'none';
        pill.style.transform = 'translate3d(0,' + y + 'px,0)';
        pill.style.height = h + 'px';
        pill.offsetHeight; // flush layout before restoring transition
        pill.style.transition = prevTransition || '';
        pill.classList.add('is-ready');
      } else {
        if (lastLink && lastLink !== active) {
          pill.classList.remove('is-moving');
          pill.offsetWidth;
          pill.classList.add('is-moving');
          clearTimeout(moveTimer);
          moveTimer = setTimeout(function () { pill.classList.remove('is-moving'); }, 360);
        }
        pill.style.transform = 'translate3d(0,' + y + 'px,0)';
        pill.style.height = h + 'px';
      }
      lastLink = active;
    }

    function setActiveByUrl(urlObj) {
      var targetPath = urlObj.pathname;
      var targetHash = urlObj.hash || '';
      var exact = null;
      var pathOnly = null;

      links = $all('a[href]', nav);
      links.forEach(function (a) {
        try {
          var u = new URL(a.href, window.location.href);
          if (u.pathname === targetPath && u.hash === targetHash && !exact) exact = a;
          else if (u.pathname === targetPath && !u.hash && !pathOnly) pathOnly = a;
        } catch (_) {}
      });

      var matched = exact || pathOnly;
      if (matched) {
        links.forEach(function (a) {
          var on = a === matched;
          a.classList.toggle('active', on);
          if (on) a.setAttribute('aria-current', 'page');
          else a.removeAttribute('aria-current');
        });
        positionPill(true);
      } else {
        links.forEach(function (a) {
          a.classList.remove('active');
          a.removeAttribute('aria-current');
        });
        lastLink = null;
        pill.classList.remove('is-ready', 'is-moving');
      }
    }

    function syncFromDoc(newNav, destUrl) {
      if (!newNav) return;
      var oldLinks = $all('a[href]', nav);
      var newLinks = $all('a[href]', newNav);

      if (oldLinks.length !== newLinks.length) {
        nav.innerHTML = '';
        nav.appendChild(pill);
        newLinks.forEach(function (nl, idx) {
          var clone = nl.cloneNode(true);
          clone.style.setProperty('--nav-idx', String(Math.min(idx, 10)));
          nav.appendChild(clone);
        });
        links = $all('a[href]', nav);
        if (destUrl) setActiveByUrl(destUrl);
        else positionPill(true);
        return;
      }

      for (var i = 0; i < oldLinks.length; i++) {
        var oldA = oldLinks[i];
        var newA = newLinks[i];
        oldA.classList.toggle('active', newA.classList.contains('active'));
        if (newA.hasAttribute('aria-current')) oldA.setAttribute('aria-current', newA.getAttribute('aria-current') || 'page');
        else oldA.removeAttribute('aria-current');
        var oldBadge = $('.count', oldA);
        var newBadge = $('.count', newA);
        if (newBadge && oldBadge) {
          oldBadge.textContent = newBadge.textContent;
          oldBadge.classList.toggle('is-sos', newBadge.classList.contains('is-sos'));
        } else if (newBadge && !oldBadge) {
          oldA.appendChild(newBadge.cloneNode(true));
        } else if (!newBadge && oldBadge) {
          oldBadge.remove();
        }
      }
      if (destUrl) setActiveByUrl(destUrl);
      else positionPill(true);
    }

    function reveal() {
      if (reduceMotion) { positionPill(false); return; }
      nav.classList.remove('is-revealing');
      nav.offsetWidth;
      nav.classList.add('is-revealing');
      clearTimeout(revealTimer);
      revealTimer = setTimeout(function () { nav.classList.remove('is-revealing'); }, 650);
      requestAnimationFrame(function () { positionPill(false); });
    }

    resolveInitialActive();
    positionPill(false);
    requestAnimationFrame(function () {
      positionPill(false);
    });

    if (window.ResizeObserver) {
      var ro = new ResizeObserver(function () { positionPill(false); });
      ro.observe(nav);
    } else {
      window.addEventListener('resize', function () { positionPill(false); });
    }

    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(function () { positionPill(false); });
    }

    return {
      positionPill: positionPill,
      setActiveByUrl: setActiveByUrl,
      syncFromDoc: syncFromDoc,
      reveal: reveal,
    };
  }

  function initSidebar() {
    var sidebar = $('.sidebar');
    var toggle = $('.nav-toggle');
    var closeBtn = $('#sidebar-close-btn');
    var overlay = $('.sidebar-overlay');
    if (!sidebar || !toggle) return;

    sidebarNavApi = initSidebarNavAnimation();

    var STORAGE_KEY = 'cairs_sidebar_closed';
    function isMobile() { return window.innerWidth <= 820; }

    function setMobileOpen(open) {
      sidebar.classList.toggle('open', open);
      if (overlay) overlay.classList.toggle('is-visible', open);
      document.body.classList.toggle('nav-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open && sidebarNavApi) sidebarNavApi.reveal();
    }

    function setDesktopClosed(closed, animate) {
      if (animate === false) {
        document.body.style.transition = 'none';
        sidebar.style.transition = 'none';
      }
      document.body.classList.toggle('sidebar-closed', closed);
      if (animate === false) {
        sidebar.offsetWidth;
        document.body.style.transition = '';
        sidebar.style.transition = '';
      }
      toggle.setAttribute('aria-expanded', closed ? 'false' : 'true');
      if (closeBtn) {
        var lbl = closed ? 'Expand side panel' : 'Collapse side panel';
        closeBtn.setAttribute('aria-label', lbl);
        closeBtn.setAttribute('title', lbl);
        closeBtn.setAttribute('aria-expanded', closed ? 'false' : 'true');
      }
      try {
        if (closed) localStorage.setItem(STORAGE_KEY, '1');
        else localStorage.removeItem(STORAGE_KEY);
      } catch (_) {}
      if (sidebarNavApi) {
        sidebarNavApi.positionPill(false);
        if (animate !== false) {
          setTimeout(function () { sidebarNavApi.positionPill(false); }, 270);
        }
      }
    }

    try {
      if (!isMobile() && localStorage.getItem(STORAGE_KEY) === '1') {
        setDesktopClosed(true, false);
      } else if (!isMobile()) {
        toggle.setAttribute('aria-expanded', 'true');
        if (closeBtn) closeBtn.setAttribute('aria-expanded', 'true');
      }
    } catch (_) {}

    toggle.addEventListener('click', function () {
      if (isMobile()) setMobileOpen(!sidebar.classList.contains('open'));
      else setDesktopClosed(!document.body.classList.contains('sidebar-closed'), true);
    });

    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        if (isMobile()) setMobileOpen(false);
        else setDesktopClosed(!document.body.classList.contains('sidebar-closed'), true);
      });
    }

    if (overlay) overlay.addEventListener('click', function () { setMobileOpen(false); });
    sidebar.addEventListener('click', function (e) {
      var link = e.target && e.target.closest ? e.target.closest('a') : null;
      if (link && isMobile()) setMobileOpen(false);
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && isMobile()) setMobileOpen(false); });
    window.addEventListener('resize', function () {
      if (!isMobile()) setMobileOpen(false);
    });
  }


  /* 3. DROPDOWN MENU (user menu in the top bar) -------------------------- */
  function initDropdowns() {
    var wraps = $all('.dropdown');
    function closeAll() {
      wraps.forEach(function (w) {
        w.classList.remove('open');
        var b = $('[data-dropdown]', w);
        if (b) b.setAttribute('aria-expanded', 'false');
      });
    }
    wraps.forEach(function (wrap) {
      var button = $('[data-dropdown]', wrap);
      if (!button) return;
      button.addEventListener('click', function (e) {
        e.stopPropagation();
        var willOpen = !wrap.classList.contains('open');
        closeAll();
        wrap.classList.toggle('open', willOpen);
        button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      });
    });
    document.addEventListener('click', closeAll);                                              // click outside
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });
  }

  var activeRowMenu = null;
  function closeActiveRowMenu(returnFocus) {
    $all('.row-menu-list[data-row-menu-portaled="1"]', document.body).forEach(function (orphan) {
      if (!activeRowMenu || activeRowMenu.list !== orphan) orphan.remove();
    });
    if (!activeRowMenu) return;
    var cur = activeRowMenu;
    activeRowMenu = null;
    cur.list.hidden = true;
    cur.list.style.left = '';
    cur.list.style.top = '';
    cur.list.style.transformOrigin = '';
    cur.list.removeAttribute('data-row-menu-portaled');
    if (cur.wrap && cur.wrap.isConnected) {
      cur.wrap.classList.remove('is-open');
      cur.wrap.appendChild(cur.list);
    } else if (cur.list.parentNode) {
      cur.list.parentNode.removeChild(cur.list);
    }
    if (cur.btn) {
      cur.btn.setAttribute('aria-expanded', 'false');
      if (returnFocus && cur.btn.isConnected) cur.btn.focus();
    }
  }

  function positionRowMenu(btn, list) {
    var r = btn.getBoundingClientRect();
    var mw = list.offsetWidth || 196;
    var mh = list.offsetHeight || 140;
    var gap = 6;
    var left = Math.max(8, Math.min(r.right - mw, window.innerWidth - mw - 8));
    var openUp = (r.bottom + gap + mh > window.innerHeight - 8) && (r.top - gap - mh >= 8);
    var top = openUp ? (r.top - gap - mh) : Math.min(r.bottom + gap, window.innerHeight - mh - 8);
    list.style.left = Math.round(left) + 'px';
    list.style.top = Math.round(Math.max(8, top)) + 'px';
    list.style.transformOrigin = (openUp ? 'bottom' : 'top') + ' right';
  }

  function initRowMenus() {
    if (initRowMenus._bound) return;
    initRowMenus._bound = true;

    document.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('[data-row-menu-btn]') : null;
      if (btn) {
        e.preventDefault();
        e.stopPropagation();
        var wrap = btn.closest('.row-menu');
        var list = wrap ? $('.row-menu-list', wrap) : null;
        if (activeRowMenu && activeRowMenu.btn === btn) {
          closeActiveRowMenu(false);
          return;
        }
        if (!wrap || !list) return;
        closeActiveRowMenu(false);
        activeRowMenu = { wrap: wrap, btn: btn, list: list };
        wrap.classList.add('is-open');
        btn.setAttribute('aria-expanded', 'true');
        list.setAttribute('data-row-menu-portaled', '1');
        list.hidden = false;
        document.body.appendChild(list);
        positionRowMenu(btn, list);
        return;
      }

      if (activeRowMenu && activeRowMenu.list.contains(e.target)) {
        var item = e.target.closest ? e.target.closest('.row-menu-item') : null;
        if (item) {
          if (item.tagName === 'A' || item.hasAttribute('data-modal-open')) {
            closeActiveRowMenu(false);
          } else {
            setTimeout(function () { closeActiveRowMenu(false); }, 0);
          }
        }
        return;
      }

      if (activeRowMenu) closeActiveRowMenu(false);
    });

    document.addEventListener('keydown', function (e) {
      if (!activeRowMenu) return;
      if (e.key === 'Escape') {
        e.preventDefault();
        closeActiveRowMenu(true);
        return;
      }
      if (e.key === 'Tab') {
        closeActiveRowMenu(false);
        return;
      }
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Home' || e.key === 'End') {
        var items = $all('.row-menu-item:not([disabled])', activeRowMenu.list);
        if (!items.length) return;
        e.preventDefault();
        var idx = items.indexOf(document.activeElement);
        if (e.key === 'Home') idx = 0;
        else if (e.key === 'End') idx = items.length - 1;
        else if (e.key === 'ArrowDown') idx = idx < 0 ? 0 : (idx + 1) % items.length;
        else idx = idx <= 0 ? items.length - 1 : idx - 1;
        items[idx].focus();
      }
    });

    window.addEventListener('resize', function () {
      if (activeRowMenu) closeActiveRowMenu(false);
    }, { passive: true });
    document.addEventListener('scroll', function (e) {
      if (activeRowMenu && e.target !== activeRowMenu.list && (!activeRowMenu.list.contains(e.target))) {
        closeActiveRowMenu(false);
      }
    }, { capture: true, passive: true });
  }


  /* 4. LIVE CLOCK -------------------------------------------------------- */
  function initClock() {
    var clocks = $all('[data-clock]');
    var dates = $all('[data-clock-date]');
    if (!clocks.length && !dates.length) return;

    function tick() {
      var now = new Date();
      var short = now.toLocaleString('en-US', { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
      var long = now.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
      clocks.forEach(function (el) { el.textContent = short; });
      dates.forEach(function (el) { el.textContent = long; });
    }
    tick();
    setInterval(tick, 30000);
  }


  /* 5. MODALS + CONFIRM DIALOG ------------------------------------------- */
  var lastFocus = null;

  function portalPageModals() {
    var mainEl = document.getElementById('main');
    if (!mainEl) return;
    $all('.modal', mainEl).forEach(function (m) {
      if (m.id) {
        $all('.modal[data-spa-modal]', document.body).forEach(function (existing) {
          if (existing !== m && existing.id === m.id) existing.remove();
        });
      }
      m.setAttribute('data-spa-modal', '1');
      document.body.appendChild(m);
    });
  }

  function canScrollInsideModal(target, modal, deltaY) {
    var el = target && target.nodeType === 1 ? target : (target && target.parentElement ? target.parentElement : null);
    while (el && el !== modal) {
      if (el.scrollHeight > el.clientHeight + 1) {
        var st = window.getComputedStyle ? getComputedStyle(el) : null;
        var oy = st ? st.overflowY : '';
        if (oy === 'auto' || oy === 'scroll') {
          if (typeof deltaY !== 'number' || deltaY === 0) return true;
          if (deltaY < 0 && el.scrollTop > 0) return true;
          if (deltaY > 0 && el.scrollTop + el.clientHeight < el.scrollHeight - 1) return true;
        }
      }
      el = el.parentElement;
    }
    return false;
  }

  function openModal(modal) {
    if (modal.parentNode !== document.body) {
      modal.setAttribute('data-spa-modal', '1');
      document.body.appendChild(modal);
    }
    lastFocus = document.activeElement;
    document.documentElement.classList.add('has-modal');
    document.body.classList.add('has-modal');
    var mBody = $('.modal-body', modal);
    if (mBody) mBody.scrollTop = 0;
    modal.classList.add('is-mounted');
    void modal.offsetWidth;                         // force a reflow so the CSS transition plays
    modal.classList.add('is-open');
    var focusable = $('[data-autofocus]', modal) || $('button, a[href], input:not([disabled]), select, textarea', modal);
    if (focusable && focusable.focus) {
      try { focusable.focus({ preventScroll: true }); } catch (_) { focusable.focus(); }
    }
  }

  function closeModal(modal) {
    $all('.addr-ac-menu').forEach(function (m) { m.hidden = true; });
    $all('input[data-addr-ac]', modal).forEach(function (inp) { inp.setAttribute('aria-expanded', 'false'); });
    modal.classList.remove('is-open');
    if (!$('.modal.is-open')) {
      document.documentElement.classList.remove('has-modal');
      document.body.classList.remove('has-modal');
    }
    setTimeout(function () { modal.classList.remove('is-mounted'); }, reduceMotion ? 0 : 260);
    if (lastFocus && lastFocus.focus) {
      try { lastFocus.focus({ preventScroll: true }); } catch (_) { lastFocus.focus(); }
    }
  }

  function initModals() {
    if (initModals._bound) return;
    initModals._bound = true;

    // Any element with data-modal-open="modal-id" opens that modal
    document.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('[data-modal-open]') : null;
      if (btn) {
        var m = document.getElementById(btn.getAttribute('data-modal-open'));
        if (m) openModal(m);
        return;
      }
      var closer = e.target.closest ? e.target.closest('[data-modal-close]') : null;
      if (closer) { var cm = closer.closest('.modal'); if (cm) closeModal(cm); }
    });
    document.addEventListener('keydown', function (e) {
      var open = $('.modal.is-open');
      if (!open) return;
      if (e.key === 'Escape') { closeModal(open); return; }
      if (e.key === 'Tab') {                         // keep keyboard focus inside the dialog
        var items = $all('button, a[href], input, select, textarea', open);
        if (!items.length) return;
        var first = items[0], last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
    // Prevent wheel and touch scrolling from leaking to the background page
    document.addEventListener('wheel', function (e) {
      if (!document.body.classList.contains('has-modal')) return;
      var open = $('.modal.is-open');
      if (!open) return;
      if (!open.contains(e.target) || !canScrollInsideModal(e.target, open, e.deltaY)) {
        e.preventDefault();
      }
    }, { passive: false });
    document.addEventListener('touchmove', function (e) {
      if (!document.body.classList.contains('has-modal')) return;
      var open = $('.modal.is-open');
      if (!open) return;
      if (!open.contains(e.target) || !canScrollInsideModal(e.target, open, 0)) {
        e.preventDefault();
      }
    }, { passive: false });
  }

  // <form data-confirm="Are you sure?"> asks first, using a styled AlertDialog
  function initConfirmForms() {
    if (initConfirmForms._bound) return;
    initConfirmForms._bound = true;

    function confirmSvg(kind) {
      if (kind === 'archive') {
        return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/></svg>';
      }
      if (kind === 'danger') {
        return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>';
      }
      if (kind === 'warning') {
        return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
      }
      return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>';
    }

    function resolveConfirmMeta(form) {
      var msg = form.getAttribute('data-confirm') || '';
      var title = form.getAttribute('data-confirm-title') || '';
      var cta = form.getAttribute('data-confirm-cta') || '';
      var tone = form.getAttribute('data-confirm-tone') || '';
      var iconKind = form.getAttribute('data-confirm-icon') || '';
      var low = (title + ' ' + msg).toLowerCase();

      if (!tone) {
        if (/(delete|archive|remove|permanently)/.test(low)) tone = 'danger';
        else if (/(deactivate|suspend|disable)/.test(low)) tone = 'warning';
        else tone = 'primary';
      }
      if (!iconKind) {
        iconKind = tone;
      }
      if (!title) {
        if (/(archive|soft delete|delete|remove)/.test(low)) title = 'Confirm deletion';
        else if (/deactivate|suspend/.test(low)) title = 'Deactivate account?';
        else if (/restore/.test(low)) title = 'Restore account?';
        else if (/reactivate|activate/.test(low)) title = 'Reactivate account?';
        else title = 'Confirm action';
      }
      if (!cta) {
        if (/(archive|soft delete|delete|remove)/.test(low)) cta = 'Delete';
        else if (/deactivate|suspend/.test(low)) cta = 'Deactivate';
        else if (/restore/.test(low)) cta = 'Restore';
        else if (/reactivate|activate/.test(low)) cta = 'Reactivate';
        else cta = 'Continue';
      }
      return { msg: msg, title: title, cta: cta, tone: tone, iconKind: iconKind };
    }

    var modal = document.createElement('div');
    modal.className = 'modal spa-confirm-modal';
    modal.innerHTML =
      '<div class="modal-backdrop" data-modal-close></div>' +
      '<div class="modal-dialog confirm-dialog" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-text">' +
      '<div class="confirm-body">' +
      '<span class="confirm-ic is-primary" id="confirm-ic">' + confirmSvg('primary') + '</span>' +
      '<div class="confirm-copy">' +
      '<h3 id="confirm-title">Confirm action</h3>' +
      '<p id="confirm-text"></p>' +
      '</div></div>' +
      '<div class="confirm-foot">' +
      '<button type="button" class="btn ghost" id="confirm-cancel" data-modal-close>Cancel</button>' +
      '<button type="button" class="btn" id="confirm-yes" data-autofocus>Continue</button>' +
      '</div></div>';
    document.body.appendChild(modal);

    var pendingForm = null;
    var icEl = $('#confirm-ic', modal);
    var titleEl = $('#confirm-title', modal);
    var textEl = $('#confirm-text', modal);
    var cancelBtn = $('#confirm-cancel', modal);
    var yesBtn = $('#confirm-yes', modal);

    document.addEventListener('submit', function (e) {
      var form = e.target;
      if (!form || !form.matches || !form.matches('form[data-confirm]')) return;
      e.preventDefault();
      pendingForm = form;
      var meta = resolveConfirmMeta(form);
      titleEl.textContent = meta.title;
      textEl.textContent = meta.msg;
      yesBtn.textContent = meta.cta;
      icEl.className = 'confirm-ic is-' + meta.tone;
      icEl.innerHTML = confirmSvg(meta.iconKind);
      yesBtn.className = meta.tone === 'danger' ? 'btn danger' : meta.tone === 'warning' ? 'btn warning' : 'btn';
      if (meta.tone === 'danger') {
        cancelBtn.setAttribute('data-autofocus', '');
        yesBtn.removeAttribute('data-autofocus');
      } else {
        yesBtn.setAttribute('data-autofocus', '');
        cancelBtn.removeAttribute('data-autofocus');
      }
      openModal(modal);
    });
    yesBtn.addEventListener('click', function () {
      var form = pendingForm;
      closeModal(modal);
      if (form) form.submit();                       // form.submit() skips the submit event, so no loop
    });
  }


  /* 6. TOAST MESSAGES ---------------------------------------------------- */
  function toastIcon(type) {
    var path = type === 'error'
      ? '<circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>'
      : '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>';
    return '<svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + path + '</svg>';
  }

  function toastRegion() {
    var region = document.getElementById('toast-region');
    if (!region) {
      region = document.createElement('div');
      region.id = 'toast-region';
      region.className = 'toast-region';
      region.setAttribute('aria-live', 'polite');
      region.setAttribute('aria-atomic', 'false');
      document.body.appendChild(region);
    }
    return region;
  }

  function bindToastDismiss(toast, timeout) {
    var timer = null;
    var done = false;
    function dismiss() {
      if (done) return;
      done = true;
      if (timer) clearTimeout(timer);
      toast.classList.add('hide');
      setTimeout(function () { if (toast.parentNode) toast.parentNode.removeChild(toast); }, 260);
    }
    function schedule() {
      if (done) return;
      if (timer) clearTimeout(timer);
      timer = setTimeout(dismiss, timeout);
    }
    var close = $('.toast-close', toast);
    if (close) close.addEventListener('click', dismiss);
    toast.addEventListener('mouseenter', function () { if (timer) clearTimeout(timer); });
    toast.addEventListener('mouseleave', schedule);
    toast.addEventListener('focusin', function () { if (timer) clearTimeout(timer); });
    toast.addEventListener('focusout', schedule);
    schedule();
  }

  function createToast(type, timeout) {
    var toast = document.createElement('div');
    toast.className = 'flash ' + (type || 'success') + ' toast';
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
    var icon = document.createElement('span');
    icon.className = 'toast-ic';
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = toastIcon(type);
    var body = document.createElement('div');
    body.className = 'toast-body';
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'toast-close';
    close.setAttribute('aria-label', 'Dismiss');
    close.innerHTML = '&times;';
    toast.appendChild(icon);
    toast.appendChild(body);
    toast.appendChild(close);
    bindToastDismiss(toast, timeout || (type === 'error' ? 6500 : 4500));
    toastRegion().appendChild(toast);
    return body;
  }

  function showToast(msg, type, timeout) {
    createToast(type, timeout).textContent = msg;
  }

  function initToasts() {
    $all('.toast').forEach(function (toast) {
      bindToastDismiss(toast, toast.classList.contains('error') ? 6500 : 4500);
    });
    // Old-style inline success message (kept so nothing breaks)
    var inline = $('.flash.success:not(.toast)');
    if (inline) setTimeout(function () { inline.style.display = 'none'; }, 5000);
  }


  /* 7. COUNT-UP NUMBERS (12, 85%, 4.5 ...) ------------------------------- */
  function initCountUp() {
    if (reduceMotion) return;
    $all('.stat b').forEach(function (el) {
      var match = el.textContent.trim().match(/^(\d+(?:\.\d+)?)(.*)$/);
      if (!match) return;                            // e.g. "-" stays as it is
      var end = parseFloat(match[1]);
      var suffix = match[2];
      var decimals = (match[1].split('.')[1] || '').length;
      var start = null;

      el.textContent = (0).toFixed(decimals) + suffix;
      function step(time) {
        if (el.dataset.staticLock === '1') return;
        if (!start) start = time;
        var progress = Math.min((time - start) / 900, 1);
        var eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = (end * eased).toFixed(decimals) + suffix;
        if (progress < 1) requestAnimationFrame(step);
      }
      setTimeout(function () { if (el.dataset.staticLock !== '1') requestAnimationFrame(step); }, 250);
    });
  }


  /* 8. PHOTO PREVIEW ----------------------------------------------------- */
  function initPhotoPreview() {
    var input = document.getElementById('photo');
    var box = document.getElementById('preview');
    if (!input || !box) return;
    var url = null;

    function clearPreview() {
      if (url) URL.revokeObjectURL(url);
      url = null;
      box.innerHTML = '';
    }

    input.addEventListener('change', function () {
      clearPreview();
      var file = input.files[0];
      if (!file) return;

      var figure = document.createElement('figure');
      figure.className = 'photo-preview';

      var img = document.createElement('img');
      url = URL.createObjectURL(file);
      img.src = url;
      img.alt = 'Selected photo preview';

      var actions = document.createElement('div');
      actions.className = 'actions';

      var change = document.createElement('button');
      change.type = 'button';
      change.className = 'btn ghost small';
      change.textContent = 'Change photo';
      change.addEventListener('click', function () { input.click(); });

      var remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'btn ghost small';
      remove.textContent = 'Remove';
      remove.addEventListener('click', function () { input.value = ''; clearPreview(); });   // nothing is uploaded until Submit

      actions.appendChild(change);
      actions.appendChild(remove);
      figure.appendChild(img);
      figure.appendChild(actions);

      if (file.size > 3 * 1024 * 1024) {
        var warn = document.createElement('p');
        warn.className = 'muted';
        warn.textContent = 'This photo is over 3 MB. Please choose a smaller one.';
        figure.appendChild(warn);
      }
      box.appendChild(figure);
    });
  }


  /* 9. PRINT / SAVE AS PDF ----------------------------------------------- */
  function initPrint() {
    $all('[data-print]').forEach(function (b) {
      b.addEventListener('click', function () { window.print(); });
    });
  }


  /* 10. MAPS (Leaflet is only loaded on pages that need it) -------------- */
  var MAP_SELECTOR = '#map-picker, #map-view, #map-all, #dispatch-map, #settings-map-picker';

  function ensureMapSkeleton(el) {
    if (!el || el.querySelector(':scope > .map-skeleton')) return null;
    var sk = document.createElement('div');
    sk.className = 'map-skeleton';
    sk.setAttribute('aria-hidden', 'true');
    var pill = document.createElement('div');
    pill.className = 'map-skeleton-pill';
    var dot = document.createElement('span');
    dot.className = 'map-skeleton-dot';
    var txt = document.createElement('span');
    txt.textContent = 'Loading map tiles...';
    pill.appendChild(dot);
    pill.appendChild(txt);
    sk.appendChild(pill);
    el.appendChild(sk);
    return sk;
  }

  function primeMapSkeletons() {
    $all(MAP_SELECTOR).forEach(function (el) {
      if (!el._leafletMap) ensureMapSkeleton(el);
    });
  }

  function initMaps() {
    if (!window.L) return;

    var worldBounds = [[-85.0511, -180], [85.0511, 180]];
    var mapOpts = {
      minZoom: 3,
      maxBounds: worldBounds,
      maxBoundsViscosity: 1.0,
      worldCopyJump: false,
      scrollWheelZoom: true
    };

    function addTiles(map) {
      return L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        noWrap: true,
        bounds: worldBounds,
        attribution: '&copy; OpenStreetMap contributors'
      }).addTo(map);
    }

    function attachMapLifecycle(el, map, tileLayer) {
      el._leafletMap = map;
      var sk = el.querySelector(':scope > .map-skeleton') || ensureMapSkeleton(el);
      var done = false;
      function finishSkeleton() {
        if (done) return;
        done = true;
        if (sk) {
          sk.classList.add('is-done');
          setTimeout(function () { if (sk.parentNode) sk.parentNode.removeChild(sk); }, 280);
        }
      }
      if (tileLayer && tileLayer.once) tileLayer.once('load', finishSkeleton);
      setTimeout(finishSkeleton, 1500);

      setTimeout(function () {
        if (map && map.invalidateSize) map.invalidateSize(false);
      }, 120);

      if (window.ResizeObserver && !el._mapResizeObs) {
        var ro = new ResizeObserver(function () {
          if (map && map.invalidateSize) map.invalidateSize(false);
        });
        ro.observe(el);
        el._mapResizeObs = ro;
      }
    }

    function centerOf(el) { return [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)]; }

    function fetchApproxIpLocation(onSuccess, onError) {
      var providers = [
        {
          url: 'https://get.geojs.io/v1/ip/geo.json',
          parse: function (d) {
            if (!d) return null;
            return {
              lat: parseFloat(d.latitude),
              lng: parseFloat(d.longitude),
              label: [d.city, d.region, d.country].filter(Boolean).slice(0, 2).join(', ')
            };
          }
        },
        {
          url: 'https://ipwho.is/',
          parse: function (d) {
            if (!d || d.success === false) return null;
            return {
              lat: parseFloat(d.latitude),
              lng: parseFloat(d.longitude),
              label: [d.city, d.region, d.country].filter(Boolean).slice(0, 2).join(', ')
            };
          }
        }
      ];

      function tryNext(idx) {
        if (idx >= providers.length) {
          onError();
          return;
        }
        var p = providers[idx];
        var ctrl = window.AbortController ? new AbortController() : null;
        var timer = ctrl ? setTimeout(function () { ctrl.abort(); }, 4500) : null;
        fetch(p.url, { signal: ctrl ? ctrl.signal : undefined, cache: 'no-store' })
          .then(function (r) { return r.ok ? r.json() : null; })
          .then(function (data) {
            if (timer) clearTimeout(timer);
            var parsed = p.parse(data);
            if (parsed && !isNaN(parsed.lat) && !isNaN(parsed.lng) &&
                Math.abs(parsed.lat) <= 90 && Math.abs(parsed.lng) <= 180 &&
                (parsed.lat !== 0 || parsed.lng !== 0)) {
              onSuccess(parsed.lat, parsed.lng, parsed.label);
            } else {
              tryNext(idx + 1);
            }
          })
          .catch(function () {
            if (timer) clearTimeout(timer);
            tryNext(idx + 1);
          });
      }

      tryNext(0);
    }

    function requestCurrentLocation(btn, onFound) {
      if (btn && btn.dataset.locating === '1') return;

      var savedNodes = btn ? Array.prototype.slice.call(btn.childNodes) : [];
      if (btn) {
        btn.dataset.locating = '1';
        btn.disabled = true;
        btn.classList.add('is-locating');
        btn.textContent = '';
        btn.appendChild(createSvgIcon('loader', 15));
        btn.appendChild(document.createTextNode(' Locating...'));
      }

      function restoreBtn() {
        if (!btn) return;
        btn.dataset.locating = '0';
        btn.disabled = false;
        btn.classList.remove('is-locating');
        btn.textContent = '';
        savedNodes.forEach(function (n) { btn.appendChild(n); });
      }

      function finishOk(lat, lng, approximate, areaLabel, accuracy) {
        restoreBtn();
        onFound(lat, lng, {
          approximate: !!approximate,
          label: areaLabel || '',
          accuracy: (accuracy === null || accuracy === undefined || isNaN(accuracy)) ? null : Number(accuracy)
        });
        if (!approximate) {
          showToast('Location pinned.', 'success', 3500);
        }
      }

      function showLookupError(err) {
        restoreBtn();
        var code = err && err.code;
        var msg = 'Location unavailable. Search a place above or click the map.';
        if (code === 1) {
          msg = 'Location permission is blocked. Search a place or click the map.';
        } else if (code === 3) {
          msg = 'Location lookup timed out. Search a place or click the map.';
        }
        showToast(msg, 'error', 5500);
      }

      function fallbackToIp(gpsErr) {
        fetchApproxIpLocation(function (lat, lng, areaLabel) {
          finishOk(lat, lng, true, areaLabel);
        }, function () {
          showLookupError(gpsErr);
        });
      }

      if (!window.isSecureContext || !navigator.geolocation) {
        fallbackToIp(null);
        return;
      }

      function handleGpsOk(pos) {
        finishOk(pos.coords.latitude, pos.coords.longitude, false, '', pos.coords.accuracy);
      }

      navigator.geolocation.getCurrentPosition(handleGpsOk, function (err) {
        if (err && (err.code === 2 || err.code === 3)) {
          navigator.geolocation.getCurrentPosition(handleGpsOk, function (err2) {
            fallbackToIp(err2 || err);
          }, {
            enableHighAccuracy: false,
            timeout: 7000,
            maximumAge: 300000
          });
        } else {
          fallbackToIp(err);
        }
      }, { enableHighAccuracy: true, timeout: 7000, maximumAge: 60000 });
    }

    function parseCoordinates(raw) {
      var m = String(raw || '').trim().match(/^([+-]?\d{1,2}(?:\.\d+)?)\s*[,;\s]\s*([+-]?\d{1,3}(?:\.\d+)?)$/);
      if (!m) return null;
      var lat = parseFloat(m[1]);
      var lng = parseFloat(m[2]);
      if (isNaN(lat) || isNaN(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return null;
      return { lat: lat, lng: lng };
    }

    function attachMapSearch(el, map, onSelect, placeholder) {
      if (!el || el.querySelector(':scope > .map-search-bar')) return;

      var bar = document.createElement('div');
      bar.className = 'map-search-bar';

      var row = document.createElement('div');
      row.className = 'map-search-row';

      var field = document.createElement('div');
      field.className = 'map-search-field';

      var ic = document.createElement('span');
      ic.className = 'map-search-ic';
      ic.appendChild(createSvgIcon('search', 14));

      var input = document.createElement('input');
      input.type = 'search';
      input.className = 'map-search-input';
      input.autocomplete = 'off';
      input.placeholder = placeholder || 'Search place or lat/lng';
      input.setAttribute('aria-label', 'Search map location or coordinates');

      var clearBtn = document.createElement('button');
      clearBtn.type = 'button';
      clearBtn.className = 'map-search-clear';
      clearBtn.setAttribute('aria-label', 'Clear map search');
      clearBtn.hidden = true;
      clearBtn.appendChild(createSvgIcon('x', 13));

      field.appendChild(ic);
      field.appendChild(input);
      field.appendChild(clearBtn);

      var findBtn = document.createElement('button');
      findBtn.type = 'button';
      findBtn.className = 'btn ghost small map-search-btn';
      findBtn.textContent = 'Find';

      row.appendChild(field);
      row.appendChild(findBtn);

      var resultsEl = document.createElement('div');
      resultsEl.className = 'map-search-results';
      resultsEl.setAttribute('role', 'listbox');
      resultsEl.hidden = true;

      bar.appendChild(row);
      bar.appendChild(resultsEl);
      el.appendChild(bar);

      if (window.L && L.DomEvent) {
        L.DomEvent.disableClickPropagation(bar);
        L.DomEvent.disableScrollPropagation(bar);
      }
      ['click', 'dblclick', 'mousedown', 'pointerdown', 'touchstart', 'wheel'].forEach(function (evName) {
        bar.addEventListener(evName, function (ev) { ev.stopPropagation(); }, { passive: true });
      });

      var debounceTimer = null;
      var activeCtrl = null;
      var currentItems = [];
      var activeIdx = -1;

      function hideResults() {
        resultsEl.hidden = true;
        resultsEl.textContent = '';
        currentItems = [];
        activeIdx = -1;
      }

      function chooseItem(item) {
        if (!item) return;
        input.value = item.inputLabel || item.title;
        clearBtn.hidden = !input.value;
        hideResults();
        onSelect(item.lat, item.lng, item.shortPlace || '');
      }

      function highlightIndex(idx) {
        var btns = $all('.map-search-item', resultsEl);
        if (!btns.length) { activeIdx = -1; return; }
        activeIdx = Math.max(0, Math.min(idx, btns.length - 1));
        btns.forEach(function (b, i) { b.classList.toggle('is-active', i === activeIdx); });
      }

      function renderResults(items, message) {
        resultsEl.textContent = '';
        currentItems = items || [];
        activeIdx = -1;
        if (message) {
          var st = document.createElement('div');
          st.className = 'map-search-state';
          st.textContent = message;
          resultsEl.appendChild(st);
          resultsEl.hidden = false;
          return;
        }
        if (!currentItems.length) {
          hideResults();
          return;
        }
        currentItems.forEach(function (item) {
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'map-search-item';
          btn.setAttribute('role', 'option');

          var iconBox = document.createElement('span');
          iconBox.className = 'map-search-item-ic';
          iconBox.appendChild(createSvgIcon('pin', 14));

          var copy = document.createElement('span');
          copy.className = 'map-search-item-copy';
          var title = document.createElement('span');
          title.className = 'map-search-item-title';
          title.textContent = item.title;
          var sub = document.createElement('span');
          sub.className = 'map-search-item-sub';
          sub.textContent = item.subtitle;
          copy.appendChild(title);
          copy.appendChild(sub);

          var coords = document.createElement('span');
          coords.className = 'map-search-item-coords';
          coords.textContent = item.lat.toFixed(4) + ', ' + item.lng.toFixed(4);

          btn.appendChild(iconBox);
          btn.appendChild(copy);
          btn.appendChild(coords);
          btn.addEventListener('click', function () { chooseItem(item); });
          resultsEl.appendChild(btn);
        });
        resultsEl.hidden = false;
      }

      function runSearch(immediateJump) {
        var q = input.value.trim();
        clearBtn.hidden = !q;
        if (!q) { hideResults(); return; }

        var coords = parseCoordinates(q);
        if (coords) {
          var coordItem = {
            lat: coords.lat,
            lng: coords.lng,
            title: 'Jump to coordinates',
            subtitle: coords.lat.toFixed(5) + ', ' + coords.lng.toFixed(5),
            inputLabel: coords.lat.toFixed(5) + ', ' + coords.lng.toFixed(5),
            shortPlace: ''
          };
          if (immediateJump) {
            chooseItem(coordItem);
            return;
          }
          renderResults([coordItem]);
          return;
        }

        if (q.length < 2) {
          if (immediateJump) renderResults([], 'Type at least 2 characters or paste coordinates (e.g. 9.0349, 126.2105).');
          else hideResults();
          return;
        }

        if (activeCtrl) activeCtrl.abort();
        activeCtrl = window.AbortController ? new AbortController() : null;
        renderResults([], 'Searching places...');

        var b = map.getBounds ? map.getBounds() : null;
        var vb = b ? ('&viewbox=' + [b.getWest().toFixed(4), b.getNorth().toFixed(4), b.getEast().toFixed(4), b.getSouth().toFixed(4)].join(',')) : '';
        var url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&countrycodes=ph&addressdetails=1&limit=6' + vb + '&q=' + encodeURIComponent(q);

        fetch(url, {
          headers: { 'Accept': 'application/json' },
          signal: activeCtrl ? activeCtrl.signal : undefined
        })
          .then(function (r) { return r.ok ? r.json() : []; })
          .then(function (rows) {
            if (!Array.isArray(rows) || !rows.length) {
              renderResults([], 'No matching places found. Try a street, landmark, city, or paste lat, lng.');
              return;
            }
            var mapped = rows.map(function (row) {
              var full = String(row.display_name || '');
              var parts = full.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
              var head = String(row.name || parts[0] || 'Pinned location');
              var tail = parts.slice(parts[0] === head ? 1 : 0, 4).join(', ');
              return {
                lat: parseFloat(row.lat),
                lng: parseFloat(row.lon),
                title: head,
                subtitle: tail || full,
                inputLabel: head + (tail ? ', ' + tail : ''),
                shortPlace: head + (parts[1] && parts[1] !== head ? ', ' + parts[1] : '')
              };
            }).filter(function (x) { return !isNaN(x.lat) && !isNaN(x.lng); });

            if (immediateJump && mapped.length === 1) {
              chooseItem(mapped[0]);
              return;
            }
            renderResults(mapped);
          })
          .catch(function (err) {
            if (err && err.name === 'AbortError') return;
            renderResults([], 'Place search could not reach the map directory. Paste coordinates (lat, lng) or click the map.');
          });
      }

      input.addEventListener('input', function () {
        clearBtn.hidden = !input.value.trim();
        clearTimeout(debounceTimer);
        if (!input.value.trim()) { hideResults(); return; }
        var coords = parseCoordinates(input.value);
        if (coords) { runSearch(false); return; }
        debounceTimer = setTimeout(function () { runSearch(false); }, 340);
      });

      input.addEventListener('keydown', function (ev) {
        if (ev.key === 'ArrowDown') {
          if (!resultsEl.hidden) { ev.preventDefault(); highlightIndex(activeIdx + 1); }
        } else if (ev.key === 'ArrowUp') {
          if (!resultsEl.hidden) { ev.preventDefault(); highlightIndex(activeIdx - 1); }
        } else if (ev.key === 'Escape') {
          hideResults();
        } else if (ev.key === 'Enter') {
          ev.preventDefault();
          if (!resultsEl.hidden && activeIdx >= 0 && currentItems[activeIdx]) {
            chooseItem(currentItems[activeIdx]);
          } else {
            clearTimeout(debounceTimer);
            runSearch(true);
          }
        }
      });

      findBtn.addEventListener('click', function () {
        clearTimeout(debounceTimer);
        runSearch(true);
      });

      clearBtn.addEventListener('click', function () {
        clearTimeout(debounceTimer);
        if (activeCtrl) activeCtrl.abort();
        input.value = '';
        clearBtn.hidden = true;
        hideResults();
        input.focus();
      });

      document.addEventListener('click', function (ev) {
        if (!bar.contains(ev.target)) hideResults();
      });
    }

    function createReverseGeocoder() {
      var timer = null;
      var ctrl = null;
      function cancel() {
        clearTimeout(timer);
        if (ctrl) { ctrl.abort(); ctrl = null; }
      }
      function formatAddress(data) {
        if (!data) return '';
        var a = data.address || {};
        var primary = a.amenity || a.building || a.road || a.pedestrian || a.footway || a.neighbourhood || a.suburb || a.village || '';
        var secondary = a.neighbourhood || a.suburb || a.village || a.town || a.city_district || a.city || '';
        var parts = [];
        if (primary) parts.push(primary);
        if (secondary && secondary.toLowerCase() !== primary.toLowerCase()) parts.push(secondary);
        if (parts.length) return parts.join(', ');
        var raw = String(data.display_name || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
        return raw.slice(0, 2).join(', ');
      }
      function lookup(lat, lng, onAddress) {
        cancel();
        timer = setTimeout(function () {
          ctrl = window.AbortController ? new AbortController() : null;
          var url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&addressdetails=1&lat=' +
            encodeURIComponent(lat.toFixed(6)) + '&lon=' + encodeURIComponent(lng.toFixed(6));
          fetch(url, {
            headers: { 'Accept': 'application/json' },
            signal: ctrl ? ctrl.signal : undefined
          })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
              var label = formatAddress(data);
              if (label && onAddress) onAddress(label);
            })
            .catch(function () {});
        }, 240);
      }
      return { lookup: lookup, cancel: cancel };
    }

    // 10a. Report form: click the map (or use GPS) to drop a pin
    var picker = document.getElementById('map-picker');
    var pickerDetails = document.getElementById('sos-loc-details');
    if (pickerDetails && !pickerDetails._mapToggleBound) {
      pickerDetails._mapToggleBound = true;
      pickerDetails.addEventListener('toggle', function () {
        if (!pickerDetails.open) return;
        setTimeout(function () {
          var el = document.getElementById('map-picker');
          if (el && el._leafletMap) el._leafletMap.invalidateSize(false);
          ensureLeaflet(initMaps);
        }, 40);
      });
    }
    if (picker && !picker._leafletMap && (!pickerDetails || pickerDetails.open)) {
      var pickMap = L.map(picker, mapOpts).setView(centerOf(picker), picker.dataset.pin === '1' ? 17 : 15);
      var pin = null;
      var latInput = document.getElementById('latitude');
      var lngInput = document.getElementById('longitude');
      var locSourceInput = document.getElementById('location-source');
      var locAccuracyInput = document.getElementById('location-accuracy');
      var repLocInput = document.getElementById('location');
      var repLastAuto = '';
      var repRevGeo = createReverseGeocoder();
      attachMapLifecycle(picker, pickMap, addTiles(pickMap));

      var markLocSource = function (src, accuracy) {
        if (locSourceInput) locSourceInput.value = src;
        if (locAccuracyInput) {
          locAccuracyInput.value = (src === 'gps' && accuracy !== null && accuracy !== undefined && !isNaN(accuracy))
            ? String(Math.round(Number(accuracy)))
            : '';
        }
        if (typeof window.CustomEvent === 'function') {
          picker.dispatchEvent(new CustomEvent('cairs:locationchange', { detail: { source: src } }));
        }
      };

      var applyAutoRepPlace = function (label) {
        if (!repLocInput || !label) return;
        var cur = repLocInput.value.trim();
        if (!cur || cur === repLastAuto) {
          repLocInput.value = label;
          repLastAuto = label;
        }
      };

      var setPin = function (lat, lng, resolvePlace, source, accuracy) {
        if (pin) {
          pin.setLatLng([lat, lng]);
        } else {
          pin = L.marker([lat, lng], { draggable: true }).addTo(pickMap);
          pin.on('dragend', function () {
            var pos = pin.getLatLng();
            setPin(pos.lat, pos.lng, true, 'map');
          });
        }
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
        if (source) markLocSource(source, accuracy);
        if (resolvePlace) repRevGeo.lookup(lat, lng, applyAutoRepPlace);
      };
      var preLat = parseFloat(latInput.value);
      var preLng = parseFloat(lngInput.value);
      if (picker.dataset.pin === '1') {
        setPin(centerOf(picker)[0], centerOf(picker)[1], false);
      } else if (!isNaN(preLat) && !isNaN(preLng)) {
        setPin(preLat, preLng, false);
      }
      pickMap.on('click', function (e) { setPin(e.latlng.lat, e.latlng.lng, true, 'map'); });

      attachMapSearch(picker, pickMap, function (lat, lng, placeLabel) {
        repRevGeo.cancel();
        setPin(lat, lng, false, 'map');
        pickMap.setView([lat, lng], 17);
        applyAutoRepPlace(placeLabel);
      });
      picker._setAutocompletePin = function (lat, lng, placeLabel) {
        if (isNaN(lat) || isNaN(lng)) return;
        repRevGeo.cancel();
        setPin(lat, lng, false, 'map');
        pickMap.setView([lat, lng], 17);
        if (placeLabel) repLastAuto = placeLabel;
      };
      picker._setExternalPin = function (lat, lng) {
        if (isNaN(lat) || isNaN(lng)) return;
        repRevGeo.cancel();
        setPin(lat, lng, false);
        pickMap.setView([lat, lng], 17);
      };

      var locate = document.getElementById('locate');
      var locateNote = picker.parentNode ? picker.parentNode.querySelector('.map-foot .muted') : null;
      if (locateNote && !locateNote.title) locateNote.title = locateNote.textContent.trim();
      if (locate) locate.addEventListener('click', function () {
        requestCurrentLocation(locate, function (lat, lng, meta) {
          var approximate = !!(meta && meta.approximate);
          setPin(lat, lng, !approximate, approximate ? 'map' : 'gps', meta ? meta.accuracy : null);
          if (approximate) {
            applyAutoRepPlace('Approximate area: ' + (meta.label || 'network location'));
            if (locateNote) {
              locateNote.textContent = 'Approximate area pinned \u2014 drag pin or search to set exact spot.';
              locateNote.title = locateNote.textContent;
              locateNote.classList.add('is-approx');
            }
          } else if (locateNote) {
            locateNote.textContent = 'Pinned to your current location. Drag pin if needed.';
            locateNote.title = locateNote.textContent;
            locateNote.classList.remove('is-approx');
          }
          pickMap.setView([lat, lng], approximate ? 13 : 17);
        });
      });
    }

    // 10b. Report details: show the saved pin
    var view = document.getElementById('map-view');
    if (view && !view._leafletMap) {
      var viewMap = L.map(view, mapOpts).setView(centerOf(view), 17);
      attachMapLifecycle(view, viewMap, addTiles(viewMap));
      L.marker(centerOf(view)).addTo(viewMap);
    }

    // 10c. Admin: every pinned report, colored by status (anchored on Barangay Victoria, Tago, Surigao del Sur)
    var all = document.getElementById('map-all');
    if (all && !all._leafletMap) {
      var brgyCenter = centerOf(all);
      var allMap = L.map(all, mapOpts).setView(brgyCenter, 15);
      var points = JSON.parse(all.dataset.points || '[]');
      var localMarkers = [];
      attachMapLifecycle(all, allMap, addTiles(allMap));

      L.circleMarker(brgyCenter, {
        radius: 7,
        color: '#0f766e',
        weight: 2,
        fillColor: '#14b8a6',
        fillOpacity: 0.25
      }).addTo(allMap).bindPopup(all.dataset.barangay || 'Barangay Victoria, Tago, Surigao del Sur');

      points.forEach(function (p) {
        var icon = L.divIcon({
          className: 'pin pin-' + p.key,
          html: '<span></span>',
          iconSize: [24, 24], iconAnchor: [12, 24], popupAnchor: [0, -24]
        });
        var box = document.createElement('div');            // popup built with textContent = safe from HTML injection
        var link = document.createElement('a');
        var status = document.createElement('div');
        link.href = p.url;
        link.textContent = p.ref + ' ' + p.title;
        status.textContent = p.status;
        box.appendChild(link);
        box.appendChild(status);
        var mk = L.marker([p.lat, p.lng], { icon: icon }).addTo(allMap).bindPopup(box);
        if (Math.abs(p.lat - brgyCenter[0]) <= 0.15 && Math.abs(p.lng - brgyCenter[1]) <= 0.15) {
          localMarkers.push(mk);
        }
      });
      if (localMarkers.length) {
        var bounds = L.featureGroup(localMarkers).getBounds();
        bounds.extend(brgyCenter);
        allMap.fitBounds(bounds.pad(0.22), { maxZoom: 16 });
      } else {
        allMap.setView(brgyCenter, 15);
      }
      var allRecenter = document.getElementById('map-all-recenter');
      if (allRecenter) {
        allRecenter.addEventListener('click', function () {
          allMap.setView(brgyCenter, 15);
        });
      }
      attachMapSearch(all, allMap, function (lat, lng) {
        allMap.setView([lat, lng], 17);
      }, 'Search place or lat/lng');
    }

    // 10d. Admin Pin & Dispatch: click/drag/search to pin destination + filter existing reports
    var dispatchEl = document.getElementById('dispatch-map');
    if (dispatchEl && !dispatchEl._leafletMap) {
      var dMap = L.map(dispatchEl, mapOpts).setView(centerOf(dispatchEl), dispatchEl.dataset.pin === '1' ? 16 : 15);
      attachMapLifecycle(dispatchEl, dMap, addTiles(dMap));
      var dLatIn = document.getElementById('dispatch-lat');
      var dLngIn = document.getElementById('dispatch-lng');
      var dLocIn = document.getElementById('location');
      var dCoords = document.getElementById('dispatch-coords');
      var dCard = document.getElementById('dispatch-map-card');
      var dStatusBox = document.getElementById('dispatch-pin-status');
      var dStatusHead = document.getElementById('dispatch-pin-heading');
      var dStatusSub = document.getElementById('dispatch-pin-summary');
      var dJumpBtn = document.getElementById('dispatch-jump-map');
      var dClear = document.getElementById('dispatch-clear');
      var dRecenter = document.getElementById('dispatch-recenter');
      var dShowClosed = document.getElementById('dispatch-show-closed');
      var dPin = null;
      var dLastAutoPlace = '';
      var dRevGeo = createReverseGeocoder();

      var activeGroup = L.layerGroup().addTo(dMap);
      var closedGroup = L.layerGroup();

      try {
        var existingPts = JSON.parse(dispatchEl.dataset.points || '[]');
        existingPts.forEach(function (p) {
          var pIcon = L.divIcon({
            className: 'pin pin-' + p.key,
            html: '<span></span>',
            iconSize: [20, 20], iconAnchor: [10, 20], popupAnchor: [0, -20]
          });
          var box = document.createElement('div');
          var link = document.createElement('a');
          var st = document.createElement('div');
          link.href = p.url;
          link.textContent = p.ref + ' ' + p.title;
          st.textContent = p.status;
          box.appendChild(link);
          box.appendChild(st);
          var m = L.marker([p.lat, p.lng], { icon: pIcon }).bindPopup(box);
          if (p.key === 'resolved' || p.key === 'rejected') closedGroup.addLayer(m);
          else activeGroup.addLayer(m);
        });
      } catch (err) {}

      if (dShowClosed) {
        dShowClosed.addEventListener('change', function () {
          if (dShowClosed.checked) closedGroup.addTo(dMap);
          else dMap.removeLayer(closedGroup);
        });
      }

      var dispatchIcon = L.divIcon({
        className: 'pin pin-dispatch',
        html: '<span></span>',
        iconSize: [30, 30], iconAnchor: [15, 30], popupAnchor: [0, -30]
      });

      if (dCoords && !dCoords.title) dCoords.title = dCoords.textContent.trim();
      if (dStatusSub && !dStatusSub.title) dStatusSub.title = dStatusSub.textContent.trim();

      function applyDispatchPlace(label, lat, lng) {
        if (!label) return;
        if (dLocIn) {
          var cur = dLocIn.value.trim();
          if (!cur || cur === dLastAutoPlace) {
            dLocIn.value = label;
            dLastAutoPlace = label;
          }
        }
        if (dCoords && dLatIn && dLatIn.value) {
          var coordLabel = 'Pinned: ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
          dCoords.textContent = coordLabel;
          dCoords.title = coordLabel + ' \u00b7 ' + label;
        }
        if (dStatusSub && dLatIn && dLatIn.value) {
          var shortCoords = lat.toFixed(5) + ', ' + lng.toFixed(5);
          dStatusSub.textContent = shortCoords;
          dStatusSub.title = shortCoords + ' \u00b7 ' + label;
        }
      }

      function syncPinStatus(lat, lng, approximate) {
        var pinned = typeof lat === 'number' && typeof lng === 'number';
        var coordStr = pinned ? lat.toFixed(5) + ', ' + lng.toFixed(5) : '';
        if (dCoords) {
          dCoords.textContent = pinned ? ('Pinned: ' + coordStr) : 'No pin placed yet \u2014 click the map';
          dCoords.title = pinned ? dCoords.textContent : '';
          dCoords.classList.toggle('is-pinned', pinned);
        }
        if (dClear) dClear.hidden = !pinned;
        if (dCard && pinned) dCard.classList.remove('needs-pin');
        if (dStatusBox) {
          dStatusBox.classList.toggle('is-pinned', pinned);
          dStatusBox.classList.toggle('is-approximate', pinned && !!approximate);
          if (pinned) dStatusBox.classList.remove('is-error');
        }
        if (dStatusHead) {
          dStatusHead.textContent = pinned
            ? (approximate ? 'Approximate pin \u2014 confirm exact spot' : 'Dispatch pin ready')
            : 'Location pin required';
        }
        if (dStatusSub) {
          dStatusSub.textContent = pinned
            ? (approximate ? coordStr + ' \u00b7 city-level only, drag pin to refine' : coordStr)
            : 'Click or search on the map to drop a pin';
          dStatusSub.title = pinned ? dStatusSub.textContent : '';
        }
        if (dJumpBtn) dJumpBtn.textContent = pinned ? 'Adjust pin' : 'Select on map';
      }

      function updateDispatchPin(lat, lng, pan, resolvePlace, approximate) {
        if (!dPin) {
          dPin = L.marker([lat, lng], { icon: dispatchIcon, draggable: true, zIndexOffset: 1000 }).addTo(dMap);
          dPin.bindPopup('Dispatch target (drag to adjust)');
          dPin.on('dragend', function () {
            var pos = dPin.getLatLng();
            updateDispatchPin(pos.lat, pos.lng, false, true);
          });
        } else {
          dPin.setLatLng([lat, lng]);
        }
        if (dLatIn) dLatIn.value = lat.toFixed(7);
        if (dLngIn) dLngIn.value = lng.toFixed(7);
        syncPinStatus(lat, lng, approximate);
        if (pan) dMap.setView([lat, lng], Math.max(dMap.getZoom(), 17));
        if (resolvePlace !== false) {
          dRevGeo.lookup(lat, lng, function (label) { applyDispatchPlace(label, lat, lng); });
        }
      }

      if (dispatchEl.dataset.pin === '1') {
        var initCoords = centerOf(dispatchEl);
        updateDispatchPin(initCoords[0], initCoords[1], false, false);
      }

      dMap.on('click', function (ev) {
        updateDispatchPin(ev.latlng.lat, ev.latlng.lng, false, true);
      });

      attachMapSearch(dispatchEl, dMap, function (lat, lng, placeLabel) {
        dRevGeo.cancel();
        updateDispatchPin(lat, lng, true, !placeLabel);
        if (placeLabel) applyDispatchPlace(placeLabel, lat, lng);
      });
      dispatchEl._setAutocompletePin = function (lat, lng, placeLabel) {
        if (isNaN(lat) || isNaN(lng)) return;
        dRevGeo.cancel();
        updateDispatchPin(lat, lng, true, false, false);
        if (placeLabel) {
          dLastAutoPlace = placeLabel;
          applyDispatchPlace(placeLabel, lat, lng);
        }
      };

      var dLocate = document.getElementById('dispatch-locate');
      if (dLocate) {
        dLocate.addEventListener('click', function () {
          requestCurrentLocation(dLocate, function (lat, lng, meta) {
            var approximate = !!(meta && meta.approximate);
            updateDispatchPin(lat, lng, false, !approximate, approximate);
            if (approximate) {
              var areaLabel = 'Approximate area: ' + (meta.label || 'network location');
              applyDispatchPlace(areaLabel, lat, lng);
              if (dStatusSub) {
                dStatusSub.textContent = lat.toFixed(5) + ', ' + lng.toFixed(5) + ' \u00b7 ' + areaLabel + ' (drag pin to refine)';
                dStatusSub.title = dStatusSub.textContent;
              }
            }
            dMap.setView([lat, lng], approximate ? 13 : Math.max(dMap.getZoom(), 17));
          });
        });
      }

      if (dRecenter) {
        dRecenter.addEventListener('click', function () {
          var cLat = parseFloat(dispatchEl.dataset.centerLat || '');
          var cLng = parseFloat(dispatchEl.dataset.centerLng || '');
          var targetCenter = (!isNaN(cLat) && !isNaN(cLng)) ? [cLat, cLng] : centerOf(dispatchEl);
          dMap.setView(targetCenter, 15);
        });
      }

      if (dJumpBtn && dCard) {
        dJumpBtn.addEventListener('click', function () {
          dCard.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
        });
      }

      if (dClear) {
        dClear.addEventListener('click', function () {
          dRevGeo.cancel();
          if (dPin) { dMap.removeLayer(dPin); dPin = null; }
          if (dLatIn) dLatIn.value = '';
          if (dLngIn) dLngIn.value = '';
          if (dLocIn && dLastAutoPlace && dLocIn.value.trim() === dLastAutoPlace) {
            dLocIn.value = '';
          }
          dLastAutoPlace = '';
          syncPinStatus(null, null);
        });
      }

      var dForm = document.getElementById('dispatch-form');
      if (dForm) {
        dForm.addEventListener('submit', function (ev) {
          if (!dLatIn || !dLngIn || !dLatIn.value || !dLngIn.value) {
            ev.preventDefault();
            if (dCard) {
              dCard.classList.add('needs-pin');
              dCard.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
            }
            if (dStatusBox) dStatusBox.classList.add('is-error');
            showToast('Click on the map to drop a pin before dispatching.', 'error');
          }
        });
      }
    }

    // 10e. Admin Settings: barangay center coordinate picker
    var settingsEl = document.getElementById('settings-map-picker');
    if (settingsEl && !settingsEl._leafletMap) {
      var sLatIn = document.getElementById('map_lat');
      var sLngIn = document.getElementById('map_lng');
      var sReadout = document.getElementById('settings-map-readout');
      var initCenter = centerOf(settingsEl);
      var sMap = L.map(settingsEl, mapOpts).setView(initCenter, 14);
      attachMapLifecycle(settingsEl, sMap, addTiles(sMap));

      var sPin = L.marker(initCenter, { draggable: true }).addTo(sMap);
      sPin.bindPopup('Default Barangay Center');

      function applySettingsCoords(lat, lng, pan) {
        if (isNaN(lat) || isNaN(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return;
        sPin.setLatLng([lat, lng]);
        if (sLatIn) sLatIn.value = lat.toFixed(6);
        if (sLngIn) sLngIn.value = lng.toFixed(6);
        if (sReadout) sReadout.textContent = 'Center: ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
        if (pan) sMap.setView([lat, lng], Math.max(sMap.getZoom(), 16));
      }

      sMap.on('click', function (ev) {
        applySettingsCoords(ev.latlng.lat, ev.latlng.lng, false);
      });
      sPin.on('dragend', function () {
        var pos = sPin.getLatLng();
        applySettingsCoords(pos.lat, pos.lng, false);
      });

      attachMapSearch(settingsEl, sMap, function (lat, lng) {
        applySettingsCoords(lat, lng, true);
      }, 'Search place or lat/lng');
      settingsEl._setAutocompleteCenter = function (lat, lng) {
        applySettingsCoords(lat, lng, true);
        if (sBarNote) {
          sBarNote.textContent = 'Synced from Barangay name — drag pin if needed and save map center.';
          sBarNote.classList.remove('is-approx');
        }
      };

      var sLocate = document.getElementById('settings-locate');
      var sBarNote = settingsEl.parentNode ? settingsEl.parentNode.querySelector('.settings-map-bar span') : null;
      if (sLocate) {
        sLocate.addEventListener('click', function () {
          requestCurrentLocation(sLocate, function (lat, lng, meta) {
            var approximate = !!(meta && meta.approximate);
            applySettingsCoords(lat, lng, false);
            if (approximate) {
              if (sReadout) sReadout.textContent = 'Approximate center: ' + lat.toFixed(5) + ', ' + lng.toFixed(5) + ' \u2014 verify on map';
              if (sBarNote) {
                sBarNote.textContent = 'Approximate area pinned \u2014 drag the marker or search to verify.';
                sBarNote.classList.add('is-approx');
              }
            } else if (sBarNote) {
              sBarNote.textContent = 'Click map or drag pin to update latitude & longitude below.';
              sBarNote.classList.remove('is-approx');
            }
            sMap.setView([lat, lng], approximate ? 12 : Math.max(sMap.getZoom(), 16));
          });
        });
      }

      [sLatIn, sLngIn].forEach(function (inp) {
        if (!inp) return;
        inp.addEventListener('change', function () {
          var la = parseFloat(sLatIn ? sLatIn.value : '');
          var ln = parseFloat(sLngIn ? sLngIn.value : '');
          if (!isNaN(la) && !isNaN(ln) && Math.abs(la) <= 90 && Math.abs(ln) <= 180) {
            sPin.setLatLng([la, ln]);
            sMap.setView([la, ln], Math.max(sMap.getZoom(), 14));
            if (sReadout) sReadout.textContent = 'Center: ' + la.toFixed(5) + ', ' + ln.toFixed(5);
          }
        });
      });
    }
  }


  /* 10f. NON-BLOCKING ADDRESS & PLACE AUTOCOMPLETE ----------------------- */
  var addrPlacesPromise = null;
  var addrPlacesData = null;

  function loadLocalPlaces() {
    if (addrPlacesData) return Promise.resolve(addrPlacesData);
    if (addrPlacesPromise) return addrPlacesPromise;
    var base = (document.body && document.body.dataset && document.body.dataset.base) ? document.body.dataset.base : '';
    var fallback = { barangay: 'Barangay Victoria, Tago, Surigao del Sur', lat: 9.0349, lng: 126.2105, places: [] };
    if (!window.fetch) {
      addrPlacesData = fallback;
      return Promise.resolve(fallback);
    }
    addrPlacesPromise = fetch(base + '/api/places.php', { credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : fallback; })
      .then(function (d) {
        addrPlacesData = (d && typeof d === 'object') ? {
          barangay: String(d.barangay || fallback.barangay),
          lat: typeof d.lat === 'number' && !isNaN(d.lat) ? d.lat : fallback.lat,
          lng: typeof d.lng === 'number' && !isNaN(d.lng) ? d.lng : fallback.lng,
          places: Array.isArray(d.places) ? d.places : []
        } : fallback;
        return addrPlacesData;
      })
      .catch(function () {
        addrPlacesData = fallback;
        return fallback;
      });
    return addrPlacesPromise;
  }

  function formatShortBarangay(brgy) {
    var raw = String(brgy || '').trim();
    if (!raw) return '';
    var parts = raw.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    return parts.slice(0, 2).join(', ').replace(/^Barangay\b/i, 'Brgy.');
  }

  function formatNominatimSuggestion(row, mode) {
    var full = String(row.display_name || '');
    var parts = full.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    var a = row.address || {};
    var lat = parseFloat(row.lat);
    var lng = parseFloat(row.lon);
    if (isNaN(lat) || isNaN(lng)) return null;

    if (mode === 'barangay') {
      var brgyPart = a.village || a.suburb || a.quarter || a.neighbourhood || row.name || parts[0] || '';
      var townPart = a.town || a.city || a.municipality || '';
      var provPart = a.state || a.province || '';
      var out = [];
      [brgyPart, townPart, provPart].forEach(function (seg) {
        var s = String(seg || '').trim();
        if (!s) return;
        var low = s.toLowerCase();
        if (!out.some(function (x) { return x.toLowerCase() === low; })) out.push(s);
      });
      var label = out.length >= 2 ? out.join(', ') : parts.slice(0, 3).join(', ');
      if (!label) return null;
      return {
        value: label,
        title: brgyPart || label,
        sub: out.slice(1).join(', ') || parts.slice(1, 4).join(', ') || full,
        tag: 'PH Place',
        kind: 'map',
        lat: lat,
        lng: lng
      };
    }

    var head = String(row.name || a.road || a.pedestrian || a.neighbourhood || a.suburb || a.village || parts[0] || '').trim();
    if (!head) return null;
    var tailParts = [];
    parts.forEach(function (seg) {
      if (tailParts.length >= 3) return;
      if (seg.toLowerCase() === head.toLowerCase()) return;
      if (!tailParts.some(function (x) { return x.toLowerCase() === seg.toLowerCase(); })) tailParts.push(seg);
    });
    var tail = tailParts.join(', ');
    return {
      value: head + (tail ? ', ' + tail : ''),
      title: head,
      sub: tail || full,
      tag: 'Map',
      kind: 'map',
      lat: lat,
      lng: lng
    };
  }

  var addrAcSeq = 0;

  function initAddressAutocomplete(rootScope) {
    var inputs = $all('input[data-addr-ac]', rootScope || document);
    if (!inputs.length) return;
    loadLocalPlaces();

    inputs.forEach(function (input) {
      if (input._addrAcBound) return;
      input._addrAcBound = true;

      var mode = input.getAttribute('data-addr-ac') || 'address';
      var menuId = 'addr-ac-list-' + (++addrAcSeq);
      input.setAttribute('autocomplete', 'one-time-code');
      input.setAttribute('role', 'combobox');
      input.setAttribute('aria-autocomplete', 'list');
      input.setAttribute('aria-expanded', 'false');
      input.setAttribute('aria-controls', menuId);
      input.setAttribute('data-1p-ignore', 'true');
      input.setAttribute('data-lpignore', 'true');

      var menu = document.createElement('div');
      menu.id = menuId;
      menu.className = 'addr-ac-menu';
      menu.setAttribute('role', 'listbox');
      menu.hidden = true;
      menu.addEventListener('mousedown', function (ev) { ev.preventDefault(); });

      var currentItems = [];
      var activeIdx = -1;
      var debounceTimer = null;
      var activeCtrl = null;
      var lastQuery = '';

      function ensureHost() {
        var modalHost = input.closest ? input.closest('.modal') : null;
        var targetHost = modalHost || document.body;
        if (menu.parentNode !== targetHost) targetHost.appendChild(menu);
      }

      function positionMenu() {
        if (menu.hidden) return;
        var anchor = (input.closest && input.closest('.pm-input-ic')) || input;
        var rect = anchor.getBoundingClientRect();
        if (!rect.width || !rect.height) { hideMenu(); return; }
        var vw = window.innerWidth || document.documentElement.clientWidth || 1024;
        var vh = window.innerHeight || document.documentElement.clientHeight || 768;
        var minW = Math.min(340, vw - 24);
        var width = Math.min(Math.max(rect.width, minW), vw - 24);
        var left = Math.max(12, Math.min(rect.left, vw - width - 12));
        var spaceBelow = vh - rect.bottom - 12;
        var spaceAbove = rect.top - 12;

        menu.classList.toggle('is-compact', width < 320);
        menu.style.width = width + 'px';
        menu.style.left = left + 'px';
        if (spaceBelow < 175 && spaceAbove > spaceBelow) {
          menu.style.top = 'auto';
          menu.style.bottom = (vh - rect.top + 5) + 'px';
          menu.style.maxHeight = Math.min(248, Math.max(120, spaceAbove)) + 'px';
        } else {
          menu.style.bottom = 'auto';
          menu.style.top = (rect.bottom + 5) + 'px';
          menu.style.maxHeight = Math.min(248, Math.max(120, spaceBelow)) + 'px';
        }
      }

      function hideMenu() {
        menu.hidden = true;
        activeIdx = -1;
        input.setAttribute('aria-expanded', 'false');
      }

      function highlightIndex(next) {
        var btns = $all('.addr-ac-item', menu);
        if (!btns.length) { activeIdx = -1; return; }
        if (next < 0) next = btns.length - 1;
        if (next >= btns.length) next = 0;
        activeIdx = next;
        btns.forEach(function (b, idx) {
          var on = idx === activeIdx;
          b.classList.toggle('is-active', on);
          b.setAttribute('aria-selected', on ? 'true' : 'false');
          if (on && b.scrollIntoView) b.scrollIntoView({ block: 'nearest' });
        });
      }

      function chooseItem(item) {
        if (!item) return;
        clearTimeout(debounceTimer);
        if (activeCtrl) { activeCtrl.abort(); activeCtrl = null; }
        input._addrAcIgnoreInput = true;
        input.value = item.value;
        try {
          input.dispatchEvent(new Event('input', { bubbles: true }));
          input.dispatchEvent(new Event('change', { bubbles: true }));
        } catch (_) {}
        input._addrAcIgnoreInput = false;
        hideMenu();

        if (mode === 'location' && typeof item.lat === 'number' && typeof item.lng === 'number' && !isNaN(item.lat) && !isNaN(item.lng)) {
          var repPicker = document.getElementById('map-picker');
          if (repPicker && typeof repPicker._setAutocompletePin === 'function') {
            repPicker._setAutocompletePin(item.lat, item.lng, item.value);
          }
          var dispMap = document.getElementById('dispatch-map');
          if (dispMap && typeof dispMap._setAutocompletePin === 'function') {
            dispMap._setAutocompletePin(item.lat, item.lng, item.value);
          }
        } else if (mode === 'barangay' && typeof item.lat === 'number' && typeof item.lng === 'number' && !isNaN(item.lat) && !isNaN(item.lng)) {
          var sLat = document.getElementById('map_lat');
          var sLng = document.getElementById('map_lng');
          var sReadout = document.getElementById('settings-map-readout');
          var sPicker = document.getElementById('settings-map-picker');
          if (sPicker && typeof sPicker._setAutocompleteCenter === 'function') {
            sPicker._setAutocompleteCenter(item.lat, item.lng);
          } else {
            if (sPicker) {
              sPicker.dataset.lat = item.lat.toFixed(6);
              sPicker.dataset.lng = item.lng.toFixed(6);
            }
            if (sLat) sLat.value = item.lat.toFixed(6);
            if (sLng) sLng.value = item.lng.toFixed(6);
            if (sReadout) sReadout.textContent = 'Center: ' + item.lat.toFixed(5) + ', ' + item.lng.toFixed(5);
          }
          showToast('Barangay map coordinates synced below (' + item.lat.toFixed(4) + ', ' + item.lng.toFixed(4) + ').', 'success');
        }
      }

      function renderMenu(items, statusMsg) {
        currentItems = items || [];
        activeIdx = -1;
        menu.textContent = '';

        if (!currentItems.length && !statusMsg) {
          hideMenu();
          return;
        }

        var head = document.createElement('div');
        head.className = 'addr-ac-head';
        var hLeft = document.createElement('span');
        hLeft.textContent = mode === 'barangay' ? 'Barangay suggestions' : 'Suggested places';
        var hRight = document.createElement('span');
        hRight.textContent = 'Optional';
        head.appendChild(hLeft);
        head.appendChild(hRight);
        menu.appendChild(head);

        currentItems.forEach(function (item, idx) {
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'addr-ac-item' + (item.kind === 'local' || item.kind === 'format' ? ' is-local' : '');
          btn.setAttribute('role', 'option');
          btn.setAttribute('aria-selected', 'false');

          var ic = document.createElement('span');
          ic.className = 'addr-ac-ic';
          ic.appendChild(createSvgIcon(item.kind === 'map' ? 'globe' : 'pin', 14));

          var copy = document.createElement('span');
          copy.className = 'addr-ac-copy';
          var tt = document.createElement('span');
          tt.className = 'addr-ac-title';
          tt.textContent = item.title;
          copy.appendChild(tt);
          if (item.sub) {
            var sub = document.createElement('span');
            sub.className = 'addr-ac-sub';
            sub.textContent = item.sub;
            copy.appendChild(sub);
          }

          btn.appendChild(ic);
          btn.appendChild(copy);

          if (item.tag) {
            var tag = document.createElement('span');
            tag.className = 'addr-ac-tag';
            tag.textContent = item.tag;
            btn.appendChild(tag);
          }

          btn.addEventListener('mousedown', function (ev) {
            ev.preventDefault();
            chooseItem(currentItems[idx]);
          });
          menu.appendChild(btn);
        });

        if (statusMsg) {
          var st = document.createElement('div');
          st.className = 'addr-ac-state';
          st.textContent = statusMsg;
          menu.appendChild(st);
        }

        ensureHost();
        menu.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        positionMenu();
      }

      function buildLocalMatches(q, meta) {
        var qClean = String(q || '').trim().replace(/\s+/g, ' ');
        var tokens = qClean.toLowerCase().split(/\s+/).filter(Boolean);
        var out = [];
        var seen = {};
        var shortBrgy = formatShortBarangay(meta.barangay);
        var brgyHead = shortBrgy.split(',')[0].replace(/^Brgy\.?\s*/i, '').trim().toLowerCase();

        function pushUnique(item) {
          var k = String(item.value || '').trim().toLowerCase();
          if (!k || seen[k]) return;
          seen[k] = true;
          out.push(item);
        }

        (meta.places || []).forEach(function (pl) {
          if (mode === 'barangay' && pl.kind !== 'barangay') return;
          var lbl = String(pl.label || '');
          var low = lbl.toLowerCase();
          if (tokens.length && !tokens.every(function (t) { return low.indexOf(t) !== -1; })) return;
          if (out.length >= 4) return;
          pushUnique({
            value: lbl,
            title: lbl,
            sub: pl.sub || (pl.lat != null ? 'Saved barangay coordinate' : 'Barangay area'),
            tag: pl.kind === 'barangay' ? 'Barangay' : 'Local',
            kind: 'local',
            lat: typeof pl.lat === 'number' ? pl.lat : null,
            lng: typeof pl.lng === 'number' ? pl.lng : null
          });
        });

        if (mode !== 'barangay' && qClean.length >= 3 && shortBrgy && qClean.indexOf(',') === -1) {
          var qLow = qClean.toLowerCase();
          if ((!brgyHead || qLow.indexOf(brgyHead) === -1) && qLow.indexOf('brgy') === -1 && qLow.indexOf('barangay') === -1) {
            var formatted = qClean + ', ' + shortBrgy;
            pushUnique({
              value: formatted,
              title: formatted,
              sub: 'Complete with configured barangay',
              tag: 'Format',
              kind: 'format',
              lat: null,
              lng: null
            });
          }
        }
        return out;
      }

      function runAutocomplete(q, isFocusOnly) {
        var trimmed = String(q || '').trim();
        lastQuery = trimmed;
        loadLocalPlaces().then(function (meta) {
          if (trimmed !== lastQuery || document.activeElement !== input) return;
          var localItems = buildLocalMatches(trimmed, meta);
          if (isFocusOnly && trimmed.length < 2) {
            if (localItems.length) renderMenu(localItems, '');
            else hideMenu();
            return;
          }
          if (trimmed.length < 2) {
            if (localItems.length) renderMenu(localItems, '');
            else hideMenu();
            return;
          }

          renderMenu(localItems, 'Searching map directory...');
          if (activeCtrl) activeCtrl.abort();
          activeCtrl = window.AbortController ? new AbortController() : null;

          var vb = '';
          if (mode !== 'barangay' && typeof meta.lat === 'number' && typeof meta.lng === 'number') {
            var d = 0.18;
            vb = '&viewbox=' + [(meta.lng - d).toFixed(4), (meta.lat + d).toFixed(4), (meta.lng + d).toFixed(4), (meta.lat - d).toFixed(4)].join(',');
          }
          var url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&countrycodes=ph&addressdetails=1&limit=5' + vb + '&q=' + encodeURIComponent(trimmed);
          fetch(url, {
            headers: { 'Accept': 'application/json' },
            signal: activeCtrl ? activeCtrl.signal : undefined
          })
            .then(function (r) { return r.ok ? r.json() : []; })
            .then(function (rows) {
              if (trimmed !== lastQuery || document.activeElement !== input) return;
              var merged = localItems.slice();
              var seen = {};
              merged.forEach(function (it) { seen[it.value.toLowerCase()] = true; });
              if (Array.isArray(rows)) {
                rows.forEach(function (row) {
                  var item = formatNominatimSuggestion(row, mode);
                  if (!item) return;
                  var k = item.value.toLowerCase();
                  if (seen[k]) return;
                  seen[k] = true;
                  merged.push(item);
                });
              }
              if (merged.length) renderMenu(merged.slice(0, 7), '');
              else hideMenu();
            })
            .catch(function (err) {
              if (err && err.name === 'AbortError') return;
              if (trimmed !== lastQuery || document.activeElement !== input) return;
              if (localItems.length) renderMenu(localItems, '');
              else hideMenu();
            });
        });
      }

      input.addEventListener('focus', function () {
        if (mode === 'barangay' && input.value.trim().length >= 2) return;
        if (!input.value.trim()) runAutocomplete('', true);
      });

      input.addEventListener('input', function () {
        if (input._addrAcIgnoreInput) return;
        clearTimeout(debounceTimer);
        var val = input.value.trim();
        if (!val) {
          if (activeCtrl) { activeCtrl.abort(); activeCtrl = null; }
          runAutocomplete('', true);
          return;
        }
        loadLocalPlaces().then(function (meta) {
          if (document.activeElement !== input) return;
          var localItems = buildLocalMatches(val, meta);
          if (localItems.length) renderMenu(localItems, val.length >= 2 ? 'Searching map directory...' : '');
        });
        debounceTimer = setTimeout(function () {
          runAutocomplete(input.value, false);
        }, 300);
      });

      input.addEventListener('keydown', function (ev) {
        if (ev.key === 'ArrowDown') {
          if (!menu.hidden && currentItems.length) {
            ev.preventDefault();
            highlightIndex(activeIdx + 1);
          }
        } else if (ev.key === 'ArrowUp') {
          if (!menu.hidden && currentItems.length) {
            ev.preventDefault();
            highlightIndex(activeIdx - 1);
          }
        } else if (ev.key === 'Enter') {
          if (!menu.hidden && activeIdx >= 0 && currentItems[activeIdx]) {
            ev.preventDefault();
            chooseItem(currentItems[activeIdx]);
          } else {
            hideMenu();
          }
        } else if (ev.key === 'Escape') {
          if (!menu.hidden) {
            ev.preventDefault();
            ev.stopPropagation();
            hideMenu();
          }
        } else if (ev.key === 'Tab') {
          hideMenu();
        }
      });

      input.addEventListener('blur', function () {
        setTimeout(function () {
          if (document.activeElement !== input) hideMenu();
        }, 140);
      });

      window.addEventListener('resize', positionMenu, { passive: true });
      document.addEventListener('scroll', function (ev) {
        if (menu.hidden) return;
        if (ev.target === menu || (menu.contains && menu.contains(ev.target))) return;
        positionMenu();
      }, true);
    });
  }


  /* 11. LIVE UPDATES & NOTIFICATION POPOVER ------------------------------ */
  function setCountBadge(host, n) {
    if (!host) return;
    var badge = $('.count', host);
    if (n > 0) {
      if (!badge) { badge = document.createElement('span'); badge.className = 'count'; host.appendChild(badge); }
      badge.textContent = n;
    } else if (badge && badge.parentNode) {
      badge.parentNode.removeChild(badge);
    }
  }

  function syncUnreadUi(n) {
    var bell = $('#notif-bell-btn');
    setCountBadge(bell, n);
    if (bell) {
      bell.setAttribute('aria-label', n > 0 ? ('Notifications (' + n + ' unread)') : 'Notifications');
    }
    var pill = $('#notif-new-pill');
    if (pill) {
      pill.textContent = n > 0 ? (n + ' unread') : 'All caught up';
      pill.classList.toggle('has-unread', n > 0);
      pill.hidden = false;
    }
  }

  function syncNavBadge(n, isSos) {
    var navLink = $('.sidebar nav a[data-nav-badge]');
    if (!navLink) return;
    setCountBadge(navLink, Number(n || 0));
    var badge = $('.count', navLink);
    if (badge) badge.classList.toggle('is-sos', !!isSos);
  }

  function getCsrfToken() {
    var m = $('meta[name="csrf-token"]');
    return m ? (m.getAttribute('content') || '') : '';
  }

  function getCspNonce() {
    var m = $('meta[name="csp-nonce"]');
    return m ? (m.getAttribute('content') || '') : '';
  }

  function isSafeRelUrl(u) {
    return typeof u === 'string' && u.charAt(0) === '/' && u.charAt(1) !== '/';
  }

  function createSvgIcon(kind, size) {
    var ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('class', 'icon');
    svg.setAttribute('width', String(size || 16));
    svg.setAttribute('height', String(size || 16));
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');

    var paths = {
      bell: ['M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9', 'M10.3 21a1.94 1.94 0 0 0 3.4 0'],
      siren: ['M7 18v-6a5 5 0 1 1 10 0v6', 'M5 21a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-1a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2z', 'M12 12v6'],
      x: ['M18 6 6 18', 'm6 6 12 12'],
      arrow: ['M5 12h14', 'm12 5 7 7-7 7'],
      'chevron-down': ['m6 9 6 6 6-6'],
      check: ['M20 6 9 17l-5-5'],
      'check-circle': ['M22 11.08V12a10 10 0 1 1-5.93-9.14', 'm9 11 3 3L22 4'],
      clock: ['M12 6v6l4 2', 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z'],
      'user-check': ['M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2', 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'm16 11 2 2 4-4'],
      'user-x': ['M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2', 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'm17 8 5 5', 'm22 8-5 5'],
      user: ['M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2', 'M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z'],
      loader: ['M12 2v4', 'm16.2 7.8 2.9-2.9', 'M18 12h4', 'm16.2 16.2 2.9 2.9', 'M12 18v4', 'm4.9 19.1 2.9-2.9', 'M2 12h4', 'm4.9 4.9 2.9 2.9'],
      'x-circle': ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z', 'm15 9-6 6', 'm9 9 6 6'],
      layers: ['m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z', 'm22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65', 'm22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65'],
      tag: ['M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z', 'M7 7h.01'],
      flame: ['M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z'],
      droplet: ['M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z'],
      'shield-alert': ['M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10', 'M12 8v4', 'M12 16h.01'],
      'alert-triangle': ['m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z', 'M12 9v4', 'M12 17h.01'],
      'heart-pulse': ['M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z', 'M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27'],
      'volume-2': ['M11 5 6 9H2v6h4l5 4V5Z', 'M15.54 8.46a5 5 0 0 1 0 7.07', 'M19.07 4.93a10 10 0 0 1 0 14.14'],
      trash: ['M3 6h18', 'M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6', 'M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2'],
      zap: ['M13 2 3 14h9l-1 8 10-12h-9l1-8z'],
      info: ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z', 'M12 16v-4', 'M12 8h.01'],
      'arrow-up': ['M12 19V5', 'm5 12 7-7 7 7'],
      'arrow-down': ['M12 5v14', 'm19 12-7 7-7-7'],
      minus: ['M5 12h14'],
      shield: ['M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z', 'm9 12 2 2 4-4'],
      radar: ['M19.07 4.93A10 10 0 0 0 6.99 3.34', 'M2.29 9.62A10 10 0 1 0 21.31 8.35', 'M16.24 7.76A6 6 0 1 0 8.23 16.67', 'm13.41 10.59 5.66-5.66', 'M12 10a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z'],
      sparkles: ['m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z'],
      shapes: ['M8.3 10a.7.7 0 0 1-.626-1.079L11.4 3a.7.7 0 0 1 1.198-.043L16.3 8.9a.7.7 0 0 1-.572 1.1Z', 'M3 15a1 1 0 0 1 1-1h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z', 'M17.5 14a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z'],
      grid: ['M3 4a1 1 0 0 1 1-1h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z', 'M14 4a1 1 0 0 1 1-1h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1z', 'M14 15a1 1 0 0 1 1-1h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1z', 'M3 15a1 1 0 0 1 1-1h5a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z'],
      megaphone: ['m3 11 18-5v12L3 14v-3z', 'M11.6 16.8a3 3 0 1 1-5.8-1.6'],
      plus: ['M5 12h14', 'M12 5v14'],
      search: ['M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z', 'm21 21-4.3-4.3'],
      pin: ['M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z', 'M12 13a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z'],
    };
    (paths[kind] || paths.bell).forEach(function (d) {
      var p = document.createElementNS(ns, 'path');
      p.setAttribute('d', d);
      svg.appendChild(p);
    });
    return svg;
  }

  var refreshNotifPopover = function () {};

  var closeNotifPopover = function () {};
  var closeSidebarPopover = function () {};

  function initNotificationPopover() {
    var bellBtn = $('#notif-bell-btn');
    var popover = $('#notif-popover');
    var listEl = $('#notif-list');
    if (!bellBtn || !popover || !listEl || !window.fetch) return;

    var markAllBtn = $('#notif-mark-all');
    var clearAllBtn = $('#notif-clear-all');
    var closeBtn = $('#notif-close');
    var tabsWrap = $('.notif-pop-tabs', popover);
    var tabButtons = $all('[data-notif-tab]', popover);
    var tabPill = null;
    var lastPillRect = null;
    var activeTab = 'all';
    var state = { items: [], unread: 0, total: 0, loaded: false };
    var inFlight = false;
    var lastPayloadSig = '';

    if (tabsWrap && tabButtons.length) {
      tabPill = $('.notif-tab-pill', tabsWrap);
      if (!tabPill) {
        tabPill = document.createElement('span');
        tabPill.className = 'notif-tab-pill';
        tabPill.setAttribute('aria-hidden', 'true');
        tabsWrap.insertBefore(tabPill, tabsWrap.firstChild);
      }
      tabsWrap.classList.add('has-pill');
    }

    function positionTabPill(animate) {
      if (!tabsWrap || !tabPill || popover.hidden) return;
      var activeBtn = $('.notif-tab.is-active', tabsWrap) || tabButtons[0];
      if (!activeBtn || !activeBtn.offsetWidth || !activeBtn.offsetHeight) {
        tabPill.classList.remove('is-ready');
        lastPillRect = null;
        return;
      }
      var x = activeBtn.offsetLeft;
      var y = activeBtn.offsetTop;
      var w = activeBtn.offsetWidth;
      var h = activeBtn.offsetHeight;

      if (lastPillRect && lastPillRect.x === x && lastPillRect.y === y && lastPillRect.w === w && lastPillRect.h === h && tabPill.classList.contains('is-ready')) {
        return;
      }
      lastPillRect = { x: x, y: y, w: w, h: h };

      if (!animate || reduceMotion || !tabPill.classList.contains('is-ready')) {
        var prevTr = tabPill.style.transition;
        tabPill.style.transition = 'none';
        tabPill.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
        tabPill.style.width = w + 'px';
        tabPill.style.height = h + 'px';
        tabPill.offsetHeight;
        tabPill.style.transition = prevTr || '';
        tabPill.classList.add('is-ready');
      } else {
        tabPill.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
        tabPill.style.width = w + 'px';
        tabPill.style.height = h + 'px';
      }
    }

    function resetTabIfFilteredEmpty() {
      if (activeTab !== 'all' && state.items.length > 0 && !filteredItems().length) {
        activeTab = 'all';
        tabButtons.forEach(function (b) {
          var on = (b.getAttribute('data-notif-tab') || 'all') === 'all';
          b.classList.toggle('is-active', on);
          b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
      }
    }

    function setOpen(open) {
      popover.hidden = !open;
      bellBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) {
        closeActiveSelect(false);
        closeSidebarPopover();
        $all('.dropdown.open').forEach(function (d) {
          d.classList.remove('open');
          var b = $('[data-dropdown]', d);
          if (b) b.setAttribute('aria-expanded', 'false');
        });
        if (state.loaded) {
          resetTabIfFilteredEmpty();
          renderList();
        }
        requestAnimationFrame(function () { positionTabPill(false); });
        loadNotifications(false);
      }
    }
    closeNotifPopover = function () { setOpen(false); };

    function apiPost(endpoint, payload) {
      return fetch(appUrl(endpoint), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'fetch',
          'X-CSRF-Token': getCsrfToken(),
        },
        body: JSON.stringify(payload || {}),
      }).then(function (r) {
        return r.ok ? r.json() : null;
      });
    }

    function filteredItems() {
      return state.items.filter(function (it) {
        if (activeTab === 'unread') return !it.is_read;
        if (activeTab === 'sos') return it.is_sos;
        if (activeTab === 'reports') return !it.is_sos;
        return true;
      });
    }

    function renderList(slideDir) {
      var allCount = state.items.length;
      var unreadCount = state.items.filter(function (it) { return !it.is_read; }).length;
      var allSpan = $('[data-notif-count="all"]', popover);
      var unreadSpan = $('[data-notif-count="unread"]', popover);
      if (allSpan) allSpan.textContent = '(' + allCount + ')';
      if (unreadSpan) unreadSpan.textContent = '(' + unreadCount + ')';
      if (markAllBtn) markAllBtn.disabled = unreadCount === 0;
      if (clearAllBtn) clearAllBtn.disabled = allCount === 0;
      if (!slideDir && !popover.hidden) {
        requestAnimationFrame(function () { positionTabPill(false); });
      }

      listEl.classList.remove('is-slide-right', 'is-slide-left');
      listEl.textContent = '';
      if (slideDir && !reduceMotion) {
        void listEl.offsetWidth;
        listEl.classList.add(slideDir === 'left' ? 'is-slide-left' : 'is-slide-right');
      }

      var visible = filteredItems();
      if (!visible.length) {
        var empty = document.createElement('div');
        empty.className = 'notif-pop-empty';
        empty.textContent = activeTab === 'unread'
          ? 'No unread notifications right now.'
          : activeTab === 'sos'
            ? 'No SOS alerts in your notifications.'
            : 'Nothing yet. Updates will appear here.';
        listEl.appendChild(empty);
        return;
      }

      visible.forEach(function (item) {
        var card = document.createElement('article');
        card.className = 'notif-item' + (item.is_read ? '' : ' unread') + (item.is_sos ? ' is-sos' : '');

        var icWrap = document.createElement('div');
        icWrap.className = 'notif-item-ic';
        icWrap.appendChild(createSvgIcon(item.is_sos ? 'siren' : 'bell', 18));

        var main = document.createElement('div');
        main.className = 'notif-item-main';

        var top = document.createElement('div');
        top.className = 'notif-item-top';

        var title = document.createElement('h4');
        title.className = 'notif-item-title';
        title.textContent = item.title || 'Notification';

        var meta = document.createElement('div');
        meta.className = 'notif-item-meta';
        if (!item.is_read) {
          var dot = document.createElement('span');
          dot.className = 'notif-dot';
          dot.setAttribute('aria-hidden', 'true');
          meta.appendChild(dot);
          var tag = document.createElement('span');
          tag.textContent = item.is_sos ? 'SOS' : 'New';
          meta.appendChild(tag);
        }

        var dismiss = document.createElement('button');
        dismiss.type = 'button';
        dismiss.className = 'notif-dismiss';
        dismiss.setAttribute('aria-label', 'Dismiss notification');
        dismiss.appendChild(createSvgIcon('x', 13));
        dismiss.addEventListener('click', function (ev) {
          ev.preventDefault();
          ev.stopPropagation();
          state.items = state.items.filter(function (x) { return x.id !== item.id; });
          lastPayloadSig = JSON.stringify(state.items);
          renderList();
          apiPost('/api/notifications_clear.php', { id: item.id }).then(function (res) {
            if (res && typeof res.unread === 'number') syncUnreadUi(res.unread);
          });
        });
        meta.appendChild(dismiss);

        top.appendChild(title);
        top.appendChild(meta);

        var msg = document.createElement('p');
        msg.className = 'notif-item-msg';
        msg.textContent = item.message || '';

        var foot = document.createElement('div');
        foot.className = 'notif-item-foot';

        var time = document.createElement('span');
        time.className = 'notif-item-time';
        time.textContent = item.created_fmt || '';
        foot.appendChild(time);

        if (isSafeRelUrl(item.url)) {
          var cta = document.createElement('a');
          cta.className = 'notif-cta';
          cta.href = item.url;
          cta.appendChild(document.createTextNode((item.cta || 'View details') + ' '));
          cta.appendChild(createSvgIcon('arrow', 13));
          cta.addEventListener('click', function () {
            if (!item.is_read) {
              item.is_read = true;
              var nextUnread = state.items.filter(function (x) { return !x.is_read; }).length;
              syncUnreadUi(nextUnread);
              apiPost('/api/notifications_read.php', { id: item.id });
            }
            setOpen(false);
          });
          foot.appendChild(cta);
        }

        main.appendChild(top);
        main.appendChild(msg);
        main.appendChild(foot);
        card.appendChild(icWrap);
        card.appendChild(main);
        listEl.appendChild(card);
      });
    }

    function renderNotifSkeleton() {
      listEl.textContent = '';
      var badgeEl = $('.count', bellBtn);
      var rawCount = badgeEl ? parseInt((badgeEl.textContent || '').replace(/[^0-9]/g, ''), 10) : 0;
      var skCount = rawCount > 0 ? Math.min(3, rawCount) : 1;
      for (var i = 0; i < skCount; i++) {
        var item = document.createElement('div');
        item.className = 'sk-notif-item';
        var ic = document.createElement('div');
        ic.className = 'sk-icon-box sk-shimmer';
        var copy = document.createElement('div');
        copy.className = 'sk-notif-copy';
        var l1 = document.createElement('div');
        l1.className = 'sk-line sk-shimmer';
        var l2 = document.createElement('div');
        l2.className = 'sk-line sk-line-sm sk-shimmer';
        copy.appendChild(l1);
        copy.appendChild(l2);
        item.appendChild(ic);
        item.appendChild(copy);
        listEl.appendChild(item);
      }
    }

    function loadNotifications(silent) {
      if (!state.loaded && !silent && (!listEl.children.length || $('.notif-pop-empty', listEl))) {
        renderNotifSkeleton();
      }
      if (inFlight) return;
      inFlight = true;
      fetch(appUrl('/api/notifications.php'), { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) {
          if (!r.ok) throw new Error('HTTP ' + r.status);
          return r.json();
        })
        .then(function (data) {
          inFlight = false;
          if (!data || !Array.isArray(data.items)) throw new Error('Invalid notification payload');
          var nextItems = data.items;
          var sig = JSON.stringify(nextItems);
          var wasLoaded = state.loaded;
          state.items = nextItems;
          state.unread = typeof data.unread === 'number' ? data.unread : 0;
          state.total = typeof data.total === 'number' ? data.total : state.items.length;
          state.loaded = true;
          syncUnreadUi(state.unread);
          if (!popover.hidden) resetTabIfFilteredEmpty();
          if (!wasLoaded || sig !== lastPayloadSig) {
            lastPayloadSig = sig;
            renderList();
          }
        })
        .catch(function () {
          inFlight = false;
          if (!state.loaded && !silent) {
            listEl.textContent = '';
            var errEl = document.createElement('div');
            errEl.className = 'notif-pop-empty';
            errEl.textContent = 'Could not load notifications.';
            listEl.appendChild(errEl);
          }
        });
    }

    refreshNotifPopover = function (unreadHint) {
      var unreadChanged = typeof unreadHint === 'number' && unreadHint !== state.unread;
      if (!popover.hidden || !state.loaded || unreadChanged) {
        loadNotifications(popover.hidden);
      }
    };

    bellBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      setOpen(popover.hidden);
    });
    if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });

    function activateTab(btn) {
      if (!btn) return;
      var nextTab = btn.getAttribute('data-notif-tab') || 'all';
      if (nextTab === activeTab) {
        positionTabPill(false);
        return;
      }
      var prevIdx = tabButtons.findIndex(function (b) { return b.getAttribute('data-notif-tab') === activeTab; });
      var nextIdx = tabButtons.indexOf(btn);
      var dir = prevIdx !== -1 && nextIdx < prevIdx ? 'left' : 'right';

      activeTab = nextTab;
      tabButtons.forEach(function (b) {
        var on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      positionTabPill(true);
      renderList(dir);
    }

    tabButtons.forEach(function (btn, idx) {
      btn.addEventListener('click', function () {
        activateTab(btn);
      });
      btn.addEventListener('keydown', function (e) {
        var targetIdx = -1;
        if (e.key === 'ArrowRight') targetIdx = (idx + 1) % tabButtons.length;
        else if (e.key === 'ArrowLeft') targetIdx = (idx - 1 + tabButtons.length) % tabButtons.length;
        else if (e.key === 'Home') targetIdx = 0;
        else if (e.key === 'End') targetIdx = tabButtons.length - 1;
        if (targetIdx !== -1) {
          e.preventDefault();
          var targetBtn = tabButtons[targetIdx];
          activateTab(targetBtn);
          targetBtn.focus();
        }
      });
    });

    if (tabsWrap && window.ResizeObserver) {
      var nTabRo = new ResizeObserver(function () { positionTabPill(false); });
      nTabRo.observe(tabsWrap);
    } else {
      window.addEventListener('resize', function () { positionTabPill(false); });
    }
    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(function () { positionTabPill(false); });
    }

    if (markAllBtn) {
      markAllBtn.addEventListener('click', function () {
        state.items.forEach(function (it) { it.is_read = true; });
        lastPayloadSig = JSON.stringify(state.items);
        syncUnreadUi(0);
        renderList();
        apiPost('/api/notifications_read.php', {}).then(function (res) {
          if (res && typeof res.unread === 'number') syncUnreadUi(res.unread);
        });
      });
    }

    if (clearAllBtn) {
      clearAllBtn.addEventListener('click', function () {
        state.items = [];
        lastPayloadSig = '[]';
        syncUnreadUi(0);
        renderList();
        apiPost('/api/notifications_clear.php', { mode: 'all' }).then(function (res) {
          if (res && typeof res.unread === 'number') syncUnreadUi(res.unread);
        });
      });
    }

    document.addEventListener('click', function (e) {
      if (!popover.hidden && !popover.contains(e.target) && !bellBtn.contains(e.target)) {
        setOpen(false);
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !popover.hidden) setOpen(false);
    });

    loadNotifications(true);
  }

  function initLivePoll() {
    var url = document.body.getAttribute('data-poll');
    if (!url || !window.fetch) return;
    var lastSos = null;
    var lastAssign = null;
    var pollTimer = null;

    function sosToast(d) {
      var body = createToast('error', 20000);
      var link = document.createElement('a');
      link.href = d.sos_url;
      link.textContent = 'New SOS alert: ' + d.sos_title;       // textContent = safe from HTML injection
      body.appendChild(link);
    }

    function assignToast(d) {
      var body = createToast(d.assign_is_sos ? 'error' : 'success', 15000);
      var link = document.createElement('a');
      link.href = d.assign_url;
      link.textContent = (d.assign_is_sos ? 'SOS Dispatch: ' : 'New assignment: ') + d.assign_title;
      body.appendChild(link);
    }

    function scheduleNext() {
      clearTimeout(pollTimer);
      pollTimer = setTimeout(poll, 15000);
    }

    function poll() {
      if (document.hidden) { scheduleNext(); return; }             // do nothing while the tab is in the background
      var ctrl = window.AbortController ? new AbortController() : null;
      var abortTimer = ctrl ? setTimeout(function () { ctrl.abort(); }, 10000) : null;
      fetch(url, {
        credentials: 'same-origin',
        cache: 'no-store',
        signal: ctrl ? ctrl.signal : undefined
      })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
          if (!d) return;
          syncUnreadUi(d.unread);
          refreshNotifPopover(d.unread);
          if (typeof d.nav_count === 'number') {
            syncNavBadge(d.nav_count, Number(d.sos || 0) > 0);
          }
          if (typeof d.sos_last === 'number') {
            if (lastSos !== null && d.sos_last > lastSos) sosToast(d);
            lastSos = d.sos_last;
          }
          if (typeof d.assign_last === 'number') {
            if (lastAssign !== null && d.assign_last > lastAssign) assignToast(d);
            lastAssign = d.assign_last;
          }
        })
        .catch(function () { /* offline or server busy: try again next time */ })
        .finally(function () {
          if (abortTimer) clearTimeout(abortTimer);
          scheduleNext();
        });
    }

    pollTimer = setTimeout(poll, 1400);
  }


  /* 12. SMOOTH IN-APP NAVIGATION (keeps sidebar/topbar persistent) -------- */
  var leafletQueue = [];
  var leafletReadyState = { css: false, js: false };
  function ensureLeaflet(cb) {
    var needsMap = $(MAP_SELECTOR);
    if (!needsMap) { cb(); return; }

    primeMapSkeletons();
    leafletQueue.push(cb);

    function flushIfReady() {
      if (!window.L || !leafletReadyState.css) return;
      var q = leafletQueue.splice(0, leafletQueue.length);
      q.forEach(function (fn) { try { fn(); } catch (err) { if (window.console && console.error) console.error(err); } });
    }

    var cssHref = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css';
    var link = document.querySelector('link[href="' + cssHref + '"]');
    if (!link) {
      link = document.createElement('link');
      link.rel = 'stylesheet';
      link.href = cssHref;
      link.crossOrigin = 'anonymous';
      document.head.appendChild(link);
    }
    if (link.dataset.ready === '1' || Boolean(link.sheet)) {
      leafletReadyState.css = true;
    } else if (!link.dataset.watching) {
      link.dataset.watching = '1';
      var markCssDone = function () {
        link.dataset.ready = '1';
        leafletReadyState.css = true;
        flushIfReady();
      };
      link.addEventListener('load', markCssDone, { once: true });
      link.addEventListener('error', markCssDone, { once: true });
      setTimeout(markCssDone, 1600);
    }

    if (window.L) {
      leafletReadyState.js = true;
      flushIfReady();
      return;
    }

    var jsSrc = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js';
    var script = document.querySelector('script[src="' + jsSrc + '"]');
    if (!script) {
      script = document.createElement('script');
      script.src = jsSrc;
      script.async = true;
      script.crossOrigin = 'anonymous';
      document.head.appendChild(script);
    }
    if (!script.dataset.watching) {
      script.dataset.watching = '1';
      script.addEventListener('load', function () {
        leafletReadyState.js = true;
        flushIfReady();
      }, { once: true });
    }
  }

  function runMainScripts(mainEl) {
    $all('script', mainEl).forEach(function (oldScript) {
      var src = oldScript.getAttribute('src') || '';
      if (src.indexOf('leaflet') !== -1) {
        oldScript.remove();
        return;
      }
      var s = document.createElement('script');
      var nonce = src ? oldScript.getAttribute('nonce') : (getCspNonce() || oldScript.getAttribute('nonce'));
      if (nonce) s.setAttribute('nonce', nonce);
      if (src) s.src = src;
      else s.textContent = oldScript.textContent;
      oldScript.parentNode.replaceChild(s, oldScript);
    });
  }

  /* 11b. MODERN GLASS SELECT DROPDOWNS ----------------------------------- */
  var activeSelectCtx = null;

  function closeActiveSelect(returnFocus) {
    if (!activeSelectCtx) return;
    var ctx = activeSelectCtx;
    activeSelectCtx = null;
    ctx.wrap.classList.remove('is-open');
    ctx.trigger.setAttribute('aria-expanded', 'false');
    if (ctx.menu && ctx.menu.parentNode) ctx.menu.parentNode.removeChild(ctx.menu);
    if (returnFocus) ctx.trigger.focus();
  }

  function resolveSelectOptionMeta(select, opt) {
    var name = String(select.getAttribute('name') || select.id || '').toLowerCase();
    var val = String(opt ? opt.value : '').toLowerCase();
    var txt = String(opt ? opt.textContent : '').trim().toLowerCase();

    if (name === 'status') {
      if (val === 'active') return { icon: 'check-circle', tone: 'emerald' };
      if (val === 'inactive') return { icon: 'x-circle', tone: 'rose' };
      if (val === 'pending') return { icon: 'clock', tone: 'amber' };
      if (val === 'assigned') return { icon: 'user-check', tone: 'sky' };
      if (val === 'in_progress') return { icon: 'loader', tone: 'violet' };
      if (val === 'resolved') return { icon: 'check-circle', tone: 'emerald' };
      if (val === 'rejected') return { icon: 'x-circle', tone: 'rose' };
      return { icon: 'layers', tone: 'primary' };
    }
    if (name === 'role') {
      if (val === 'resident') return { icon: 'user', tone: 'sky' };
      if (val === 'volunteer') return { icon: 'shield', tone: 'emerald' };
      if (val === 'admin') return { icon: 'shield-alert', tone: 'amber' };
      return { icon: 'user', tone: 'primary' };
    }
    if (name === 'priority') {
      if (val === 'low') return { icon: 'arrow-down', tone: 'emerald' };
      if (val === 'medium') return { icon: 'minus', tone: 'amber' };
      if (val === 'high') return { icon: 'arrow-up', tone: 'rose' };
      return { icon: 'layers', tone: 'primary' };
    }
    if (name === 'level') {
      if (val === 'info') return { icon: 'info', tone: 'sky' };
      if (val === 'warning') return { icon: 'alert-triangle', tone: 'amber' };
      if (val === 'critical') return { icon: 'siren', tone: 'rose' };
      return { icon: 'info', tone: 'primary' };
    }
    if (name === 'volunteer_id') {
      if (!val || val === '0') return { icon: 'user-x', tone: 'muted' };
      return { icon: 'user-check', tone: 'primary' };
    }
    if (name === 'category' || name === 'category_id') {
      if (!val || val === '0') return { icon: 'layers', tone: 'primary' };
      if (/fire|blaze|burn/.test(txt)) return { icon: 'flame', tone: 'rose' };
      if (/flood|water|drain|rain|typhoon/.test(txt)) return { icon: 'droplet', tone: 'sky' };
      if (/theft|crime|rob|burglar|security/.test(txt)) return { icon: 'shield-alert', tone: 'amber' };
      if (/road|accident|traffic|tree|crash/.test(txt)) return { icon: 'alert-triangle', tone: 'amber' };
      if (/medical|health|injur|ambulan|emerg/.test(txt)) return { icon: 'heart-pulse', tone: 'rose' };
      if (/noise|disturb|loud|sound/.test(txt)) return { icon: 'volume-2', tone: 'violet' };
      if (/garbage|sanit|trash|waste|clean/.test(txt)) return { icon: 'trash', tone: 'emerald' };
      if (/light|electric|power|wire|lamp/.test(txt)) return { icon: 'zap', tone: 'amber' };
      return { icon: 'tag', tone: 'primary' };
    }
    return { icon: 'layers', tone: 'primary' };
  }

  var selectGlobalsBound = false;
  function bindSelectGlobals() {
    if (selectGlobalsBound) return;
    selectGlobalsBound = true;

    document.addEventListener('click', function (e) {
      var lbl = e.target && e.target.closest ? e.target.closest('label') : null;
      if (lbl && !(e.target.closest('.m-select'))) {
        var ctrl = lbl.control || (lbl.getAttribute('for') ? document.getElementById(lbl.getAttribute('for')) : null);
        if (ctrl && ctrl.tagName === 'SELECT' && ctrl.dataset && ctrl.dataset.msInit === '1') {
          e.preventDefault();
          var msWrap = ctrl.closest('.m-select');
          var msTrigger = msWrap ? $('.m-select-trigger', msWrap) : null;
          if (msTrigger) {
            msTrigger.focus();
            msTrigger.click();
          }
          return;
        }
      }
      if (!activeSelectCtx) return;
      if (activeSelectCtx.wrap.contains(e.target) || activeSelectCtx.menu.contains(e.target)) return;
      closeActiveSelect(false);
    }, true);
    document.addEventListener('keydown', function (e) {
      if (!activeSelectCtx) return;
      if (e.key === 'Escape') {
        e.preventDefault();
        closeActiveSelect(true);
      }
    });
    window.addEventListener('resize', function () {
      if (activeSelectCtx) closeActiveSelect(false);
    });
    window.addEventListener('scroll', function (e) {
      if (!activeSelectCtx) return;
      if (e && e.target && activeSelectCtx.menu && activeSelectCtx.menu.contains(e.target)) return;
      closeActiveSelect(false);
    }, true);
  }

  function initModernSelects() {
    bindSelectGlobals();
    $all('select').forEach(function (select) {
      if (select.multiple || select.dataset.msInit === '1') return;
      select.dataset.msInit = '1';

      var wrap = document.createElement('div');
      wrap.className = 'm-select';
      select.parentNode.insertBefore(wrap, select);
      wrap.appendChild(select);
      select.classList.add('m-select-native');
      select.setAttribute('tabindex', '-1');
      select.setAttribute('aria-hidden', 'true');

      var trigger = document.createElement('button');
      trigger.type = 'button';
      trigger.className = 'm-select-trigger';
      trigger.setAttribute('role', 'combobox');
      trigger.setAttribute('aria-haspopup', 'listbox');
      trigger.setAttribute('aria-expanded', 'false');
      if (select.getAttribute('aria-label')) {
        trigger.setAttribute('aria-label', select.getAttribute('aria-label'));
      } else if (select.id) {
        var lbl = document.querySelector('label[for="' + select.id + '"]');
        if (lbl) trigger.setAttribute('aria-label', lbl.textContent.trim());
      }

      var icSpan = document.createElement('span');
      icSpan.className = 'm-select-ic';
      icSpan.setAttribute('aria-hidden', 'true');

      var valSpan = document.createElement('span');
      valSpan.className = 'm-select-val';

      var chevSpan = document.createElement('span');
      chevSpan.className = 'm-select-chev';
      chevSpan.setAttribute('aria-hidden', 'true');
      chevSpan.appendChild(createSvgIcon('chevron-down', 15));

      trigger.appendChild(icSpan);
      trigger.appendChild(valSpan);
      trigger.appendChild(chevSpan);
      wrap.appendChild(trigger);

      function syncTrigger() {
        var opt = select.options[select.selectedIndex] || select.options[0];
        var meta = resolveSelectOptionMeta(select, opt);
        icSpan.className = 'm-select-ic ms-tone-' + meta.tone;
        icSpan.textContent = '';
        icSpan.appendChild(createSvgIcon(meta.icon, 14));
        valSpan.textContent = opt ? opt.textContent.trim() : '';
        valSpan.classList.toggle('is-placeholder', !opt || (opt.value === '' && select.required));
      }
      syncTrigger();

      function buildMenu() {
        var menu = document.createElement('div');
        menu.className = 'm-select-menu';
        var list = document.createElement('div');
        list.className = 'm-select-list';
        list.setAttribute('role', 'listbox');
        var buttons = [];

        Array.prototype.forEach.call(select.options, function (opt, idx) {
          var meta = resolveSelectOptionMeta(select, opt);
          var isSelected = idx === select.selectedIndex;
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'm-select-opt' + (isSelected ? ' is-selected' : '');
          btn.setAttribute('role', 'option');
          btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
          btn.dataset.idx = String(idx);

          var optIc = document.createElement('span');
          optIc.className = 'm-select-ic ms-tone-' + meta.tone;
          optIc.setAttribute('aria-hidden', 'true');
          optIc.appendChild(createSvgIcon(meta.icon, 14));

          var optLbl = document.createElement('span');
          optLbl.className = 'm-select-opt-label';
          optLbl.textContent = opt.textContent.trim();

          var chk = document.createElement('span');
          chk.className = 'm-select-check';
          chk.setAttribute('aria-hidden', 'true');
          chk.appendChild(createSvgIcon('check', 14));

          btn.appendChild(optIc);
          btn.appendChild(optLbl);
          btn.appendChild(chk);

          btn.addEventListener('click', function () {
            var changed = select.selectedIndex !== idx;
            select.selectedIndex = idx;
            syncTrigger();
            closeActiveSelect(true);
            if (changed) select.dispatchEvent(new Event('change', { bubbles: true }));
          });
          list.appendChild(btn);
          buttons.push(btn);
        });
        menu.appendChild(list);
        return { menu: menu, list: list, buttons: buttons };
      }

      function positionMenu(menu, list) {
        var r = trigger.getBoundingClientRect();
        var vw = window.innerWidth;
        var vh = window.innerHeight;
        var minW = Math.max(r.width, 196);
        var maxW = Math.min(vw - 24, Math.max(r.width + 52, 320));
        menu.style.minWidth = minW + 'px';
        menu.style.maxWidth = maxW + 'px';

        var spaceBelow = vh - r.bottom - 12;
        var spaceAbove = r.top - 12;
        menu.style.maxHeight = '300px';
        list.style.maxHeight = '284px';
        var naturalH = menu.scrollHeight || 220;
        var openUp = spaceBelow < Math.min(naturalH, 190) && spaceAbove > spaceBelow;
        var avail = Math.max(120, Math.min(300, openUp ? spaceAbove : spaceBelow));
        menu.style.maxHeight = avail + 'px';
        list.style.maxHeight = Math.max(96, avail - 16) + 'px';
        var needsScroll = list.scrollHeight > list.clientHeight + 1;
        list.classList.toggle('has-scroll', needsScroll);
        if (needsScroll) {
          menu.style.minWidth = Math.min(maxW, minW + 18) + 'px';
        }

        var renderedH = Math.min(naturalH, avail);
        var renderedW = Math.min(maxW, Math.max(minW, menu.offsetWidth || minW));
        menu.style.width = renderedW + 'px';
        var left = Math.max(12, Math.min(r.left, vw - renderedW - 12));
        var top = openUp ? Math.max(12, r.top - renderedH - 6) : (r.bottom + 6);

        menu.classList.toggle('is-up', openUp);
        menu.style.left = left + 'px';
        menu.style.top = top + 'px';
      }

      function openMenu(focusIdx) {
        if (activeSelectCtx && activeSelectCtx.wrap === wrap) {
          closeActiveSelect(false);
          return;
        }
        closeActiveSelect(false);

        // Close other floating UI popovers cleanly
        var spPop = $('#sidebar-profile-popover');
        if (spPop && !spPop.hidden && typeof closeSidebarPopover === 'function') closeSidebarPopover();
        var nPop = $('#notif-popover');
        var nBell = $('#notif-bell-btn');
        if (nPop && !nPop.hidden) {
          nPop.hidden = true;
          if (nBell) nBell.setAttribute('aria-expanded', 'false');
        }

        var built = buildMenu();
        document.body.appendChild(built.menu);
        positionMenu(built.menu, built.list);
        wrap.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
        activeSelectCtx = { wrap: wrap, trigger: trigger, menu: built.menu, list: built.list, buttons: built.buttons };

        var targetBtn = built.buttons[typeof focusIdx === 'number' ? focusIdx : Math.max(0, select.selectedIndex)];
        if (targetBtn) {
          targetBtn.classList.add('is-focused');
          targetBtn.scrollIntoView({ block: 'nearest' });
        }
      }

      trigger.addEventListener('click', function () {
        openMenu();
      });

      trigger.addEventListener('keydown', function (e) {
        var count = select.options.length;
        if (!count) return;
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          e.preventDefault();
          if (!activeSelectCtx || activeSelectCtx.wrap !== wrap) {
            openMenu();
            return;
          }
          var cur = activeSelectCtx.buttons.findIndex(function (b) { return b.classList.contains('is-focused'); });
          if (cur === -1) cur = select.selectedIndex;
          var nextIdx = e.key === 'ArrowDown' ? (cur + 1) % count : (cur - 1 + count) % count;
          activeSelectCtx.buttons.forEach(function (b, i) { b.classList.toggle('is-focused', i === nextIdx); });
          activeSelectCtx.buttons[nextIdx].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter' || e.key === ' ') {
          if (activeSelectCtx && activeSelectCtx.wrap === wrap) {
            var focusedBtn = activeSelectCtx.buttons.find(function (b) { return b.classList.contains('is-focused'); });
            if (focusedBtn) {
              e.preventDefault();
              focusedBtn.click();
            }
          } else if (e.key === ' ') {
            e.preventDefault();
            openMenu();
          }
        }
      });

      select.addEventListener('mousedown', function (e) { e.preventDefault(); trigger.focus(); openMenu(); });
      select.addEventListener('click', function (e) { e.preventDefault(); });
      select.addEventListener('change', syncTrigger);
      select.addEventListener('focus', function () { trigger.focus(); });
      select.addEventListener('invalid', function () { openMenu(); });
    });
  }

  function initAutoGrowTextareas() {
    $all('textarea').forEach(function (ta) {
      if (ta.dataset.agInit === '1') {
        ta.dispatchEvent(new Event('autosize'));
        return;
      }
      ta.dataset.agInit = '1';

      function syncHeight() {
        if (!ta.offsetParent && ta.offsetHeight === 0) return;
        var cs = window.getComputedStyle(ta);
        var minH = parseFloat(cs.minHeight) || 110;
        var maxH = parseFloat(cs.maxHeight);
        if (!Number.isFinite(maxH) || maxH <= 0) maxH = Math.min(300, Math.round(window.innerHeight * 0.42));
        var borders = (parseFloat(cs.borderTopWidth) || 0) + (parseFloat(cs.borderBottomWidth) || 0);
        ta.style.height = 'auto';
        var nextH = Math.max(minH, Math.min(ta.scrollHeight + borders, maxH));
        ta.style.height = nextH + 'px';
        ta.style.overflowY = (ta.scrollHeight + borders > maxH + 1) ? 'auto' : 'hidden';
      }

      ta.addEventListener('input', syncHeight);
      ta.addEventListener('autosize', syncHeight);
      if (ta.form) {
        ta.form.addEventListener('reset', function () {
          requestAnimationFrame(syncHeight);
        });
      }
      requestAnimationFrame(syncHeight);
    });
  }

  function initAutoSubmit(root) {
    $all('[data-auto-submit]', root || document).forEach(function (el) {
      if (el.dataset.autoSubmitBound) return;
      el.dataset.autoSubmitBound = '1';
      el.addEventListener('change', function () {
        var form = el.form;
        if (!form) return;
        if (form.requestSubmit) form.requestSubmit();
        else form.submit();
      });
    });
  }

  function initNotifReadLinks(root) {
    $all('a[data-notif-read]', root || document).forEach(function (link) {
      if (link.dataset.notifReadBound) return;
      link.dataset.notifReadBound = '1';
      link.addEventListener('click', function () {
        var id = parseInt(link.getAttribute('data-notif-read') || '0', 10);
        if (!id) return;
        fetch(appUrl('/api/notifications_read.php'), {
          method: 'POST',
          credentials: 'same-origin',
          keepalive: true,
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'fetch',
            'X-CSRF-Token': getCsrfToken(),
          },
          body: JSON.stringify({ id: id }),
        }).catch(function () {});
      });
    });
  }

  function initSosPage() {
    var form = document.getElementById('sos-form');
    var modal = document.querySelector('#main #sos-modal') || document.getElementById('sos-modal');
    if (!form || !modal || form.dataset.sosInit) return;
    form.dataset.sosInit = '1';
    $all('#sos-modal').forEach(function (oldModal) {
      if (oldModal !== modal && oldModal.parentNode) oldModal.parentNode.removeChild(oldModal);
    });

    var typeIn = document.getElementById('sos-type');
    var latIn = document.getElementById('latitude');
    var lngIn = document.getElementById('longitude');
    var sourceIn = document.getElementById('location-source');
    var accIn = document.getElementById('location-accuracy');
    var picker = document.getElementById('map-picker');
    var sendLoc = document.getElementById('sos-send-loc');
    var gps = document.getElementById('gps');
    var gpsText = document.getElementById('gps-text');
    var arc = document.getElementById('sos-arc');
    var secs = document.getElementById('sos-secs');
    var what = document.getElementById('sos-what');
    var locNote = document.getElementById('sos-loc-note');
    var locDetails = document.getElementById('sos-loc-details');
    var TOTAL = 5, CIRC = 276.5, left = TOTAL, timer = null, sent = false;

    document.body.appendChild(modal);

    function gpsState(state, text) {
      gps.setAttribute('data-state', state);
      gpsText.textContent = text;
    }

    function syncLocationSummary() {
      if (!sendLoc) return;
      var src = sourceIn ? sourceIn.value : 'home';
      if (src === 'gps') {
        var acc = accIn && accIn.value !== '' ? ' (\u00b1' + Math.round(Number(accIn.value)) + ' m)' : '';
        sendLoc.textContent = 'Sending your live GPS location' + acc + '.';
        if (locNote) locNote.textContent = 'Live GPS location' + acc + ' will be sent.';
      } else if (src === 'map') {
        sendLoc.textContent = 'Sending the map pin you placed.';
        if (locNote) locNote.textContent = 'Your map pin will be sent.';
      } else {
        sendLoc.textContent = 'Sending your home address (approximate).';
        if (locNote) locNote.textContent = 'Using your saved home address (approximate).';
      }
    }

    if (picker) picker.addEventListener('cairs:locationchange', syncLocationSummary);
    syncLocationSummary();

    function openLocDetails() {
      if (locDetails && !locDetails.open) locDetails.open = true;
    }

    if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(function (p) {
        if (sourceIn && sourceIn.value === 'map') {
          gpsState('ok', 'GPS is available, but the map pin you placed will be sent.');
          syncLocationSummary();
          return;
        }
        latIn.value = p.coords.latitude.toFixed(7);
        lngIn.value = p.coords.longitude.toFixed(7);
        if (sourceIn) sourceIn.value = 'gps';
        if (accIn) accIn.value = p.coords.accuracy ? String(Math.round(p.coords.accuracy)) : '';
        if (picker && picker._setExternalPin) picker._setExternalPin(p.coords.latitude, p.coords.longitude);
        var accText = p.coords.accuracy ? ' (\u00b1' + Math.round(p.coords.accuracy) + ' m)' : '';
        gpsState('ok', 'Live GPS location found' + accText + '.');
        syncLocationSummary();
      }, function () {
        if (sourceIn && sourceIn.value === 'map') {
          gpsState('fail', 'GPS unavailable. Your map pin will be sent instead.');
        } else {
          gpsState('fail', 'GPS unavailable. Tap "Adjust location" to mark where you are - otherwise your home address is sent as approximate.');
          openLocDetails();
        }
        syncLocationSummary();
      }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
    } else {
      gpsState('fail', 'GPS not supported. Tap "Adjust location" to mark where you are - otherwise your home address is sent as approximate.');
      openLocDetails();
      syncLocationSummary();
    }

    function stop() {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    }
    function send() {
      if (sent) return;
      sent = true;
      stop();
      form.submit();
    }

    function start(type, label) {
      stop();
      typeIn.value = type;
      what.textContent = label;
      syncLocationSummary();
      left = TOTAL;
      secs.textContent = left;
      arc.style.transition = 'none';
      arc.style.strokeDashoffset = '0';
      void arc.getBoundingClientRect();
      arc.style.transition = '';
      arc.style.strokeDashoffset = String(CIRC / TOTAL);
      timer = setInterval(function () {
        left -= 1;
        secs.textContent = Math.max(left, 0);
        if (left <= 0) {
          send();
          return;
        }
        arc.style.strokeDashoffset = String(CIRC * (TOTAL - left + 1) / TOTAL);
      }, 1000);
    }

    $all('.sos-tile').forEach(function (tile) {
      tile.addEventListener('click', function () {
        start(tile.getAttribute('data-type'), tile.getAttribute('data-label'));
      });
    });
    var nowBtn = document.getElementById('sos-now');
    if (nowBtn) nowBtn.addEventListener('click', send);

    new MutationObserver(function () {
      if (!modal.classList.contains('is-open')) stop();
    }).observe(modal, { attributes: true, attributeFilter: ['class'] });
  }

  function initPage(isSwap) {
    syncThemeUi();
    closeActiveSelect(false);
    closeActiveRowMenu(false);
    initConfirmForms();
    initToasts();
    initCountUp();
    initPhotoPreview();
    initPrint();
    initModernSelects();
    initAdminWorkspace();
    portalPageModals();
    initAutoGrowTextareas();
    ensureLeaflet(initMaps);
    initAddressAutocomplete(document);
    initPhPhoneInputs(document);
    initAutoSubmit(document);
    initNotifReadLinks(document);
    initSosPage();
    var autoModal = $('.modal[data-modal-autoopen]');
    if (autoModal) openModal(autoModal);
  }

  function skEl(cls, widthPct) {
    var d = document.createElement('div');
    if (cls) d.className = cls;
    if (widthPct) d.style.width = widthPct;
    return d;
  }

  function buildPageSkeleton(pathname) {
    var p = String(pathname || '').toLowerCase();
    var root = skEl('sk-page');
    root.setAttribute('aria-hidden', 'true');

    var mainEl = $('#main');
    var mainW = mainEl ? mainEl.clientWidth : 0;
    var isCompactDir = mainW > 0 ? mainW < 940 : window.innerWidth <= 1180;

    function addHead(btnCount) {
      var head = skEl('sk-head');
      var copy = skEl('sk-head-copy');
      copy.appendChild(skEl('sk-line sk-line-lg sk-shimmer'));
      copy.appendChild(skEl('sk-line sk-line-md sk-shimmer'));
      head.appendChild(copy);
      if (btnCount > 0) {
        var actions = skEl('sk-head-actions');
        for (var i = 0; i < btnCount; i++) {
          actions.appendChild(skEl('sk-btn sk-shimmer'));
        }
        head.appendChild(actions);
      }
      root.appendChild(head);
    }

    function addWelcome() {
      var w = skEl('sk-welcome');
      var copy = skEl('sk-welcome-copy');
      copy.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
      copy.appendChild(skEl('sk-line sk-line-lg sk-shimmer'));
      copy.appendChild(skEl('sk-line sk-line-md sk-shimmer'));
      var side = skEl('sk-welcome-side');
      side.appendChild(skEl('sk-btn is-sm sk-shimmer'));
      side.appendChild(skEl('sk-btn is-wide sk-shimmer'));
      w.appendChild(copy);
      w.appendChild(side);
      root.appendChild(w);
    }

    function addStats(count, cols) {
      var stats = skEl(cols === 3 ? 'sk-stats sk-stats-3' : 'sk-stats');
      for (var s = 0; s < count; s++) {
        var sc = skEl('sk-stat-card');
        var top = skEl('sk-stat-top');
        top.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        top.appendChild(skEl('sk-icon-box sk-shimmer'));
        sc.appendChild(top);
        sc.appendChild(skEl('sk-num sk-shimmer'));
        sc.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        stats.appendChild(sc);
      }
      root.appendChild(stats);
    }

    function addFilters(opts) {
      var f = skEl('sk-filters');
      if (opts.wide) f.appendChild(skEl('sk-input is-wide sk-shimmer'));
      for (var i = 0; i < (opts.selects || 0); i++) {
        f.appendChild(skEl((opts.compact ? 'sk-input is-compact' : 'sk-input') + ' sk-shimmer'));
      }
      if (opts.btn) f.appendChild(skEl('sk-filters-btn sk-shimmer'));
      if (opts.viewSwitch) {
        var end = skEl('sk-filters-end');
        end.appendChild(skEl('sk-line sk-line-xs sk-shimmer'));
        if (!isCompactDir) end.appendChild(skEl('sk-view-switch sk-shimmer'));
        f.appendChild(end);
      }
      root.appendChild(f);
    }

    function addDirectory(key, hasAvatar) {
      var mode = 'table';
      try {
        var saved = localStorage.getItem('cairs_dir_view_' + key);
        if (saved === 'grid' || saved === 'table') mode = saved;
      } catch (_) {}

      if (isCompactDir || mode === 'grid') {
        var grid = skEl('sk-dir-grid');
        for (var g = 0; g < 6; g++) {
          var card = skEl('sk-dir-card');
          var ch = skEl('sk-dir-card-head');
          var left = skEl('sk-user');
          if (hasAvatar) left.appendChild(skEl('sk-avatar sk-shimmer'));
          var titleStack = skEl('sk-stack');
          titleStack.style.gap = '6px';
          titleStack.style.flex = '1';
          titleStack.appendChild(skEl('sk-line sk-shimmer', '130px'));
          titleStack.appendChild(skEl('sk-line sk-line-xs sk-shimmer'));
          left.appendChild(titleStack);
          ch.appendChild(left);
          ch.appendChild(skEl('sk-badge sk-shimmer'));
          card.appendChild(ch);

          var meta = skEl('sk-dir-card-meta');
          meta.appendChild(skEl('sk-line sk-line-xs sk-shimmer'));
          meta.appendChild(skEl('sk-line sk-shimmer', '88%'));
          meta.appendChild(skEl('sk-line sk-line-xs sk-shimmer'));
          meta.appendChild(skEl('sk-line sk-shimmer', '74%'));
          card.appendChild(meta);

          var foot = skEl('sk-dir-card-foot');
          foot.appendChild(skEl('sk-btn is-sm sk-shimmer'));
          card.appendChild(foot);
          grid.appendChild(card);
        }
        root.appendChild(grid);
        return;
      }

      var tCard = skEl('sk-card');
      var rows = skEl('sk-table-rows');
      for (var r = 0; r < 6; r++) {
        var row = skEl(hasAvatar ? 'sk-table-row' : 'sk-table-row is-report');
        if (hasAvatar) {
          var uCell = skEl('sk-user');
          uCell.appendChild(skEl('sk-avatar sk-shimmer'));
          uCell.appendChild(skEl('sk-line sk-shimmer'));
          row.appendChild(uCell);
          row.appendChild(skEl('sk-line sk-shimmer'));
          row.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
          row.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        } else {
          row.appendChild(skEl('sk-line sk-line-xs sk-shimmer'));
          row.appendChild(skEl('sk-line sk-shimmer'));
          row.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
          row.appendChild(skEl('sk-badge sk-shimmer'));
          row.appendChild(skEl('sk-btn is-sm sk-shimmer'));
        }
        rows.appendChild(row);
      }
      tCard.appendChild(rows);
      root.appendChild(tCard);
    }

    function addBarsCard(rowCount) {
      var c = skEl('sk-card');
      var ch = skEl('sk-card-head');
      ch.appendChild(skEl('sk-line sk-line-md sk-shimmer', '170px'));
      ch.appendChild(skEl('sk-line sk-line-xs sk-shimmer'));
      c.appendChild(ch);
      var bars = skEl('sk-bars');
      var widths = ['78%', '56%', '66%', '42%', '34%'];
      for (var i = 0; i < rowCount; i++) {
        var br = skEl('sk-bar-row');
        br.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        br.appendChild(skEl('sk-bar-track sk-shimmer', widths[i % widths.length]));
        bars.appendChild(br);
      }
      c.appendChild(bars);
      return c;
    }

    function addRecentReportsCard() {
      var c = skEl('sk-card');
      var ch = skEl('sk-card-head');
      ch.appendChild(skEl('sk-line sk-line-md sk-shimmer', '170px'));
      ch.appendChild(skEl('sk-line sk-line-xs sk-shimmer'));
      c.appendChild(ch);
      var mg = skEl('sk-mini-cards');
      for (var i = 0; i < 4; i++) {
        var mc = skEl('sk-mini-card');
        var top = skEl('sk-card-head');
        top.appendChild(skEl('sk-line sk-line-xs sk-shimmer'));
        top.appendChild(skEl('sk-badge sk-shimmer'));
        mc.appendChild(top);
        mc.appendChild(skEl('sk-line sk-shimmer', '86%'));
        mc.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        mc.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        mg.appendChild(mc);
      }
      c.appendChild(mg);
      return c;
    }

    function addActivityCard(itemCount) {
      var c = skEl('sk-card');
      c.appendChild(skEl('sk-line sk-line-md sk-shimmer', '150px'));
      for (var i = 0; i < itemCount; i++) {
        var row = skEl('sk-stack');
        row.style.gap = '6px';
        row.appendChild(skEl('sk-line sk-shimmer', (84 - (i % 3) * 10) + '%'));
        row.appendChild(skEl('sk-line sk-line-xs sk-shimmer'));
        c.appendChild(row);
      }
      return c;
    }

    if (/dispatch\.php/.test(p)) {
      addHead(2);
      var dTwo = skEl('sk-two');
      var dMap = skEl('sk-card');
      dMap.appendChild(skEl('sk-line sk-line-md sk-shimmer', '210px'));
      dMap.appendChild(skEl('sk-map-frame sk-shimmer'));
      dTwo.appendChild(dMap);
      var dForm = skEl('sk-card');
      dForm.appendChild(skEl('sk-line sk-line-md sk-shimmer', '180px'));
      dForm.appendChild(skEl('sk-input sk-shimmer'));
      for (var df = 0; df < 4; df++) {
        dForm.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        dForm.appendChild(skEl('sk-input sk-shimmer'));
      }
      dForm.appendChild(skEl('sk-btn is-full sk-shimmer'));
      dTwo.appendChild(dForm);
      root.appendChild(dTwo);
      return root;
    }

    if (/analytics\.php/.test(p)) {
      addHead(1);
      addStats(3, 3);
      var aTwo = skEl('sk-two is-even');
      aTwo.appendChild(addBarsCard(4));
      aTwo.appendChild(addBarsCard(4));
      root.appendChild(aTwo);
      var colCard = skEl('sk-card');
      colCard.appendChild(skEl('sk-line sk-line-md sk-shimmer', '170px'));
      var cols = skEl('sk-cols');
      var colHeights = ['44%', '68%', '54%', '88%', '62%', '74%'];
      for (var ci = 0; ci < 6; ci++) {
        var bar = skEl('sk-col-bar sk-shimmer');
        bar.style.height = colHeights[ci];
        cols.appendChild(bar);
      }
      colCard.appendChild(cols);
      root.appendChild(colCard);
      var mapCard = skEl('sk-card');
      mapCard.appendChild(skEl('sk-line sk-line-md sk-shimmer', '160px'));
      mapCard.appendChild(skEl('sk-map-frame sk-shimmer'));
      root.appendChild(mapCard);
      return root;
    }

    if (/settings\.php/.test(p)) {
      var sh = skEl('sk-settings-hero');
      var sCopy = skEl('sk-head-copy');
      sCopy.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
      sCopy.appendChild(skEl('sk-line sk-line-lg sk-shimmer'));
      sCopy.appendChild(skEl('sk-line sk-line-md sk-shimmer'));
      sh.appendChild(sCopy);
      var sNav = skEl('sk-settings-nav');
      for (var sn = 0; sn < 6; sn++) {
        sNav.appendChild(skEl('sk-nav-chip sk-shimmer'));
      }
      sh.appendChild(sNav);
      root.appendChild(sh);
      addStats(3, 3);
      var appCard = skEl('sk-card');
      appCard.appendChild(skEl('sk-line sk-line-md sk-shimmer', '200px'));
      var tGrid = skEl('sk-theme-grid');
      tGrid.appendChild(skEl('sk-theme-card sk-shimmer'));
      tGrid.appendChild(skEl('sk-theme-card sk-shimmer'));
      appCard.appendChild(tGrid);
      root.appendChild(appCard);
      var siteCard = skEl('sk-card');
      siteCard.appendChild(skEl('sk-line sk-line-md sk-shimmer', '190px'));
      for (var si = 0; si < 3; si++) {
        siteCard.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        siteCard.appendChild(skEl('sk-input sk-shimmer'));
      }
      root.appendChild(siteCard);
      return root;
    }

    if (/categories\.php/.test(p)) {
      addHead(0);
      addStats(4, 4);
      addFilters({ wide: true, selects: 1, btn: true });
      var cTwo = skEl('sk-two');
      var cLeft = skEl('sk-stack');
      cLeft.appendChild(skEl('sk-line sk-line-md sk-shimmer', '180px'));
      var cGrid = skEl('sk-cat-grid');
      for (var cg = 0; cg < 4; cg++) {
        var cc = skEl('sk-cat-card');
        var ch = skEl('sk-card-head');
        var ct = skEl('sk-user');
        ct.appendChild(skEl('sk-icon-box sk-shimmer'));
        ct.appendChild(skEl('sk-line sk-shimmer', '120px'));
        ch.appendChild(ct);
        ch.appendChild(skEl('sk-badge sk-shimmer'));
        cc.appendChild(ch);
        cc.appendChild(skEl('sk-bar-track sk-shimmer'));
        var cf = skEl('sk-card-head');
        cf.appendChild(skEl('sk-btn is-sm sk-shimmer'));
        cf.appendChild(skEl('sk-btn is-sm sk-shimmer'));
        cc.appendChild(cf);
        cGrid.appendChild(cc);
      }
      cLeft.appendChild(cGrid);
      cTwo.appendChild(cLeft);
      var cForm = skEl('sk-card');
      cForm.appendChild(skEl('sk-line sk-line-md sk-shimmer', '160px'));
      cForm.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
      cForm.appendChild(skEl('sk-input sk-shimmer'));
      cForm.appendChild(skEl('sk-btn is-full sk-shimmer'));
      cForm.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
      cForm.appendChild(skEl('sk-line sk-shimmer', '90%'));
      cForm.appendChild(skEl('sk-line sk-shimmer', '80%'));
      cTwo.appendChild(cForm);
      root.appendChild(cTwo);
      return root;
    }

    if (/announcements\.php/.test(p)) {
      addHead(0);
      addStats(4, 4);
      addFilters({ wide: true, selects: 2, btn: true });
      var annTwo = skEl('sk-two');
      var annLeft = skEl('sk-ann-list');
      annLeft.appendChild(skEl('sk-line sk-line-md sk-shimmer', '150px'));
      for (var ai = 0; ai < 3; ai++) {
        var ac = skEl('sk-ann-card');
        ac.appendChild(skEl('sk-icon-box sk-shimmer'));
        var acCopy = skEl('sk-ann-copy');
        var acTop = skEl('sk-card-head');
        acTop.appendChild(skEl('sk-line sk-shimmer', '55%'));
        acTop.appendChild(skEl('sk-badge sk-shimmer'));
        acCopy.appendChild(acTop);
        acCopy.appendChild(skEl('sk-line sk-shimmer', '92%'));
        acCopy.appendChild(skEl('sk-line sk-shimmer', '74%'));
        acCopy.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        ac.appendChild(acCopy);
        annLeft.appendChild(ac);
      }
      annTwo.appendChild(annLeft);
      var annForm = skEl('sk-card');
      annForm.appendChild(skEl('sk-line sk-line-md sk-shimmer', '180px'));
      for (var af = 0; af < 2; af++) {
        annForm.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        annForm.appendChild(skEl('sk-input sk-shimmer'));
      }
      annForm.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
      annForm.appendChild(skEl('sk-textarea sk-shimmer'));
      annForm.appendChild(skEl('sk-btn is-full sk-shimmer'));
      annTwo.appendChild(annForm);
      root.appendChild(annTwo);
      return root;
    }

    if (/residents\.php/.test(p)) {
      addHead(2);
      addStats(4, 4);
      addFilters({ wide: true, selects: 2, btn: true, viewSwitch: true });
      addDirectory('residents', true);
      return root;
    }

    if (/volunteers\.php/.test(p)) {
      addHead(3);
      addStats(4, 4);
      addFilters({ wide: true, selects: 2, btn: true, viewSwitch: true });
      addDirectory('volunteers', true);
      return root;
    }

    if (/my_reports\.php/.test(p)) {
      addHead(1);
      addFilters({ selects: 1, compact: true, viewSwitch: true });
      addDirectory('my_reports', false);
      return root;
    }

    if (/assigned_reports\.php/.test(p)) {
      addHead(0);
      addFilters({ selects: 1, compact: true, viewSwitch: true });
      addDirectory('assigned_reports', false);
      return root;
    }

    if (/reports\.php/.test(p)) {
      addHead(2);
      var qTabs = skEl('sk-queue-tabs');
      qTabs.appendChild(skEl('sk-pill sk-shimmer'));
      qTabs.appendChild(skEl('sk-pill sk-shimmer'));
      qTabs.appendChild(skEl('sk-pill sk-shimmer'));
      root.appendChild(qTabs);
      addFilters({ wide: true, selects: 2, btn: true, viewSwitch: true });
      addDirectory('reports', false);
      return root;
    }

    if (/report\.php/.test(p)) {
      addHead(1);
      var rCard = skEl('sk-card');
      var rGrid = skEl('sk-report-form-grid');
      var rLeft = skEl('sk-form-col');
      for (var rf = 0; rf < 3; rf++) {
        rLeft.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        rLeft.appendChild(skEl('sk-input sk-shimmer'));
      }
      rLeft.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
      rLeft.appendChild(skEl('sk-textarea sk-shimmer'));
      var rRight = skEl('sk-form-col');
      rRight.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
      rRight.appendChild(skEl('sk-map-frame sk-shimmer'));
      rRight.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
      rRight.appendChild(skEl('sk-input sk-shimmer'));
      rGrid.appendChild(rLeft);
      rGrid.appendChild(rRight);
      rCard.appendChild(rGrid);
      var rAct = skEl('sk-form-actions');
      rAct.appendChild(skEl('sk-btn is-sm sk-shimmer'));
      rAct.appendChild(skEl('sk-btn sk-shimmer'));
      rCard.appendChild(rAct);
      root.appendChild(rCard);
      return root;
    }

    if (/sos\.php/.test(p)) {
      var sHero = skEl('sk-sos-hero');
      sHero.appendChild(skEl('sk-sos-circle sk-shimmer'));
      var sCopy = skEl('sk-head-copy');
      sCopy.appendChild(skEl('sk-line sk-line-lg sk-shimmer'));
      sCopy.appendChild(skEl('sk-line sk-line-md sk-shimmer'));
      sCopy.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
      sHero.appendChild(sCopy);
      root.appendChild(sHero);

      var sGrid = skEl('sk-sos-grid');
      for (var sg = 0; sg < 6; sg++) {
        var tile = skEl('sk-sos-tile');
        tile.appendChild(skEl('sk-icon-box sk-shimmer'));
        tile.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        sGrid.appendChild(tile);
      }
      root.appendChild(sGrid);

      var hotCard = skEl('sk-card');
      hotCard.appendChild(skEl('sk-line sk-line-md sk-shimmer', '210px'));
      var hList = skEl('sk-hotlines');
      for (var hl = 0; hl < 4; hl++) hList.appendChild(skEl('sk-hotline sk-shimmer'));
      hotCard.appendChild(hList);
      root.appendChild(hotCard);
      return root;
    }

    if (/report_details\.php/.test(p)) {
      addHead(2);
      var rdTwo = skEl('sk-two');
      var rdLeft = skEl('sk-stack');
      var infoCard = skEl('sk-card');
      for (var dl = 0; dl < 5; dl++) {
        var dlRow = skEl('sk-dl-row');
        dlRow.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        dlRow.appendChild(skEl('sk-line sk-shimmer', '70%'));
        infoCard.appendChild(dlRow);
      }
      infoCard.appendChild(skEl('sk-line sk-line-md sk-shimmer', '130px'));
      infoCard.appendChild(skEl('sk-line sk-shimmer', '95%'));
      infoCard.appendChild(skEl('sk-line sk-shimmer', '78%'));
      infoCard.appendChild(skEl('sk-map-frame sk-shimmer'));
      rdLeft.appendChild(infoCard);

      if (!/resident\//.test(p)) {
        rdLeft.appendChild(addActivityCard(3));
      }
      rdTwo.appendChild(rdLeft);

      if (/resident\//.test(p)) {
        rdTwo.appendChild(addActivityCard(4));
      } else {
        var manageCard = skEl('sk-card');
        manageCard.appendChild(skEl('sk-line sk-line-md sk-shimmer', '140px'));
        for (var mf = 0; mf < 3; mf++) {
          manageCard.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
          manageCard.appendChild(skEl('sk-input sk-shimmer'));
        }
        manageCard.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        manageCard.appendChild(skEl('sk-textarea sk-shimmer'));
        manageCard.appendChild(skEl('sk-btn sk-shimmer'));
        rdTwo.appendChild(manageCard);
      }
      root.appendChild(rdTwo);
      return root;
    }

    addWelcome();

    if (/\/admin\//.test(p)) {
      addStats(6, 3);
      var chTwo = skEl('sk-two is-even');
      var donutCard = skEl('sk-card');
      donutCard.appendChild(skEl('sk-line sk-line-md sk-shimmer', '150px'));
      var dw = skEl('sk-donut-wrap');
      dw.appendChild(skEl('sk-donut sk-shimmer'));
      var leg = skEl('sk-stack');
      leg.style.flex = '1';
      leg.style.gap = '10px';
      for (var lg = 0; lg < 4; lg++) leg.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
      dw.appendChild(leg);
      donutCard.appendChild(dw);
      chTwo.appendChild(donutCard);
      chTwo.appendChild(addBarsCard(3));
      root.appendChild(chTwo);

      var midTwo = skEl('sk-two');
      midTwo.appendChild(addRecentReportsCard());
      midTwo.appendChild(addActivityCard(5));
      root.appendChild(midTwo);

      var waitCard = skEl('sk-card');
      waitCard.appendChild(skEl('sk-line sk-line-md sk-shimmer', '220px'));
      var wRows = skEl('sk-table-rows');
      for (var wi = 0; wi < 4; wi++) {
        var wRow = skEl('sk-table-row is-report');
        wRow.appendChild(skEl('sk-line sk-line-xs sk-shimmer'));
        wRow.appendChild(skEl('sk-line sk-shimmer'));
        wRow.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        wRow.appendChild(skEl('sk-line sk-line-sm sk-shimmer'));
        wRow.appendChild(skEl('sk-btn is-sm sk-shimmer'));
        wRows.appendChild(wRow);
      }
      waitCard.appendChild(wRows);
      root.appendChild(waitCard);
      return root;
    }

    if (/\/volunteer\//.test(p)) {
      addStats(3, 3);
      var vTwo = skEl('sk-two');
      vTwo.appendChild(addRecentReportsCard());
      vTwo.appendChild(addActivityCard(5));
      root.appendChild(vTwo);
      return root;
    }

    addStats(4, 4);
    var resTwo = skEl('sk-two');
    resTwo.appendChild(addRecentReportsCard());
    resTwo.appendChild(addActivityCard(5));
    root.appendChild(resTwo);
    var hotDash = skEl('sk-card');
    hotDash.appendChild(skEl('sk-line sk-line-md sk-shimmer', '180px'));
    var hdList = skEl('sk-hotlines');
    for (var hd = 0; hd < 4; hd++) hdList.appendChild(skEl('sk-hotline sk-shimmer'));
    hotDash.appendChild(hdList);
    root.appendChild(hotDash);
    return root;
  }

  function initPublicSpaNavigation() {
    var navSeq = 0;
    var lastPathQuery = window.location.pathname + window.location.search;
    var progressBar = $('.spa-progress.is-public');
    if (!progressBar && document.body) {
      progressBar = document.createElement('div');
      progressBar.className = 'spa-progress is-public';
      progressBar.setAttribute('aria-hidden', 'true');
      var barInner = document.createElement('div');
      barInner.className = 'spa-progress-bar';
      progressBar.appendChild(barInner);
      document.body.appendChild(progressBar);
    }

    function navigatePublic(url, push) {
      var parsed;
      try { parsed = new URL(url, window.location.href); } catch (_) { window.location.href = url; return; }
      var seq = ++navSeq;
      var main = $('#main');
      var curAuthPanel = main ? $('.auth-panel', main) : null;
      var fadeEl = curAuthPanel || main;

      if (progressBar) progressBar.classList.add('is-active');
      if (fadeEl && !reduceMotion) {
        fadeEl.style.transition = 'opacity .14s var(--ease)';
        fadeEl.style.opacity = '0.72';
      }

      fetch(parsed.href, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'fetch' }
      })
        .then(function (r) {
          if (!r.ok) { window.location.href = parsed.href; return null; }
          return r.text().then(function (html) { return { html: html, finalUrl: r.url || parsed.href }; });
        })
        .then(function (res) {
          if (!res || seq !== navSeq) return;
          var doc = new DOMParser().parseFromString(res.html, 'text/html');
          if (!doc.body || !doc.body.classList.contains('public')) {
            window.location.href = res.finalUrl;
            return;
          }

          var newMain = doc.getElementById('main');
          if (!main || !newMain) { window.location.href = res.finalUrl; return; }

          document.title = doc.title;
          var newMetaCsrf = doc.querySelector('meta[name="csrf-token"]');
          var oldMetaCsrf = document.querySelector('meta[name="csrf-token"]');
          if (newMetaCsrf && oldMetaCsrf) oldMetaCsrf.setAttribute('content', newMetaCsrf.getAttribute('content') || '');

          var oldToastRegion = document.getElementById('toast-region');
          var newToastRegion = doc.getElementById('toast-region');
          if (oldToastRegion && newToastRegion) {
            oldToastRegion.innerHTML = newToastRegion.innerHTML;
          }

          var curShell = $('.auth-shell', main);
          var newShell = $('.auth-shell', newMain);
          if (curShell && newShell) {
            var curCopy = $('.auth-copy', curShell);
            var newCopy = $('.auth-copy', newShell);
            if (curCopy && newCopy) {
              curCopy.innerHTML = newCopy.innerHTML;
              if (!reduceMotion) {
                curCopy.classList.remove('is-swapping');
                void curCopy.offsetWidth;
                curCopy.classList.add('is-swapping');
              }
            }
            var newPanel = $('.auth-panel', newShell);
            if (curAuthPanel && newPanel) {
              curAuthPanel.style.opacity = '';
              curAuthPanel.style.transition = '';
              curAuthPanel.innerHTML = newPanel.innerHTML;
            } else {
              main.style.opacity = '';
              main.style.transition = '';
              main.innerHTML = newMain.innerHTML;
            }
          } else {
            if (curAuthPanel) {
              curAuthPanel.style.opacity = '';
              curAuthPanel.style.transition = '';
            }
            main.style.opacity = '';
            main.style.transition = '';
            main.innerHTML = newMain.innerHTML;
          }

          if (progressBar) progressBar.classList.remove('is-active');

          var dest = new URL(res.finalUrl, window.location.href);
          if (parsed.hash && !dest.hash) dest.hash = parsed.hash;
          lastPathQuery = dest.pathname + dest.search;
          if (push) history.pushState({ spaPublic: true }, '', dest.pathname + dest.search + dest.hash);

          try { initPage(true); } catch (err) { if (window.console && console.error) console.error(err); }
          try { initLandingNav(); } catch (err) { if (window.console && console.error) console.error(err); }
          try { initAuthForms(); } catch (err) { if (window.console && console.error) console.error(err); }

          if (dest.hash) {
            var target = document.getElementById(dest.hash.slice(1));
            if (target) target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth' });
          } else {
            window.scrollTo(0, 0);
          }

          var autoInput = $('[autofocus]', main);
          if (autoInput && autoInput.focus) {
            try { autoInput.focus({ preventScroll: true }); } catch (_) { autoInput.focus(); }
          }
          window.dispatchEvent(new Event('resize'));
        })
        .catch(function () {
          if (progressBar) progressBar.classList.remove('is-active');
          if (fadeEl) {
            fadeEl.style.opacity = '';
            fadeEl.style.transition = '';
          }
          window.location.href = parsed.href;
        });
    }

    document.addEventListener('click', function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var a = e.target.closest ? e.target.closest('a[href]') : null;
      if (!a) return;
      if (a.hasAttribute('download') || (a.getAttribute('target') && a.getAttribute('target') !== '_self')) return;

      var rawHref = a.getAttribute('href') || '';
      if (!rawHref || rawHref.charAt(0) === '#' || rawHref.indexOf('mailto:') === 0 || rawHref.indexOf('tel:') === 0) return;

      var url;
      try { url = new URL(a.href, window.location.href); } catch (_) { return; }
      if (url.origin !== window.location.origin) return;
      if (url.pathname.indexOf('/logout') !== -1) return;

      if (url.pathname === window.location.pathname && url.search === window.location.search) {
        if (url.hash) {
          var hashTarget = document.getElementById(url.hash.slice(1));
          if (url.hash === window.location.hash) {
            e.preventDefault();
            if (hashTarget) hashTarget.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth' });
          }
          return;
        }
        e.preventDefault();
        if (window.location.hash) {
          history.replaceState(history.state, '', url.pathname + url.search);
        }
        window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        return;
      }

      e.preventDefault();
      navigatePublic(url.href, true);
    });

    window.addEventListener('popstate', function () {
      var curPathQuery = window.location.pathname + window.location.search;
      if (curPathQuery === lastPathQuery) {
        if (window.location.hash) {
          var target = document.getElementById(window.location.hash.slice(1));
          if (target) target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth' });
        } else {
          window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        }
        return;
      }
      navigatePublic(window.location.href, false);
    });
  }

  function initSpaNavigation() {
    if (!window.history || !window.history.pushState || !window.fetch || !window.DOMParser) return;
    if (document.body.classList.contains('public')) {
      initPublicSpaNavigation();
      return;
    }
    if (!document.body.classList.contains('app')) return;

    var navSeq = 0;
    var lastSpaPathQuery = window.location.pathname + window.location.search;
    var lastSpaPathOnly = window.location.pathname;
    var mainWrap = $('.main');
    var progressBar = mainWrap ? $('.spa-progress', mainWrap) : null;
    if (mainWrap && !progressBar) {
      progressBar = document.createElement('div');
      progressBar.className = 'spa-progress';
      progressBar.setAttribute('aria-hidden', 'true');
      var barInner = document.createElement('div');
      barInner.className = 'spa-progress-bar';
      progressBar.appendChild(barInner);
      mainWrap.appendChild(progressBar);
    }

    var filterSeq = 0;
    var filterDebounce = null;
    var filterBarTimer = null;
    var activeFilterCtrl = null;
    var isSyncingFilterControls = false;
    var lastFilterSig = '';

    function serializeFilterForm(form) {
      return form ? new URLSearchParams(new FormData(form)).toString() : '';
    }

    function syncInitialFilterSig() {
      var curForm = $('form.filters', $('#main'));
      lastFilterSig = serializeFilterForm(curForm);
    }
    syncInitialFilterSig();

    function buildFilterUrl(form) {
      var action = form.getAttribute('action') || window.location.pathname;
      var url = new URL(action, window.location.href);
      url.search = new URLSearchParams(new FormData(form)).toString();
      return url;
    }

    function resolveFilterResults(form) {
      if (!form) return null;
      var next = form.nextElementSibling;
      if (!next) return null;
      if (next.classList.contains('two')) return next.firstElementChild || next;
      return next;
    }

    function syncFilterControls(curForm, newForm) {
      if (!curForm || !newForm) return;
      isSyncingFilterControls = true;
      try {
        $all('input[type="hidden"][name]', curForm).forEach(function (hf) { hf.remove(); });
        $all('input[type="hidden"][name]', newForm).forEach(function (nhf) {
          curForm.insertBefore(document.importNode(nhf, true), curForm.firstChild);
        });
        $all('[name]', curForm).forEach(function (field) {
          if (field.type === 'hidden') return;
          var name = field.getAttribute('name');
          if (!name) return;
          var match = null;
          $all('[name]', newForm).forEach(function (nf) {
            if (!match && nf.getAttribute('name') === name) match = nf;
          });
          if (!match) return;
          if (field.tagName === 'SELECT') {
            if (field.value !== match.value) {
              field.value = match.value;
              field.dispatchEvent(new Event('change', { bubbles: false }));
            }
          } else if (field.type === 'checkbox' || field.type === 'radio') {
            field.checked = match.checked;
          } else {
            field.value = match.value;
          }
        });
      } finally {
        isSyncingFilterControls = false;
      }
    }

    function syncFilterResetLink(curForm, newForm) {
      if (!curForm || !newForm) return;
      var curReset = $('a.btn.ghost[href]', curForm);
      var newReset = $('a.btn.ghost[href]', newForm);
      if (newReset && !curReset) {
        var cloneReset = document.importNode(newReset, true);
        var anchor = $('.filters-end', curForm) || $('> .filters-count', curForm);
        if (anchor && anchor.parentNode === curForm) curForm.insertBefore(cloneReset, anchor);
        else curForm.appendChild(cloneReset);
      } else if (newReset && curReset) {
        curReset.setAttribute('href', newReset.getAttribute('href') || curReset.getAttribute('href'));
      } else if (!newReset && curReset) {
        curReset.remove();
      }
    }

    function applyLiveFilter(targetUrl, form, opts) {
      opts = opts || {};
      if (!form) { navigate(targetUrl.href, !!opts.pushHistory); return; }
      var nextSig = serializeFilterForm(form);
      if (!opts.force && !opts.syncControls && nextSig === lastFilterSig) return;

      var resultsEl = resolveFilterResults(form);
      if (!resultsEl) { navigate(targetUrl.href, !!opts.pushHistory); return; }

      if (activeFilterCtrl) activeFilterCtrl.abort();
      activeFilterCtrl = window.AbortController ? new AbortController() : null;
      var seq = ++filterSeq;

      resultsEl.classList.add('is-filtering');
      clearTimeout(filterBarTimer);
      filterBarTimer = setTimeout(function () {
        if (seq === filterSeq && progressBar) progressBar.classList.add('is-active');
      }, 90);

      fetch(targetUrl.href, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'fetch' },
        signal: activeFilterCtrl ? activeFilterCtrl.signal : undefined
      })
        .then(function (r) {
          if (!r.ok) { window.location.href = targetUrl.href; return null; }
          return r.text().then(function (html) { return { html: html, finalUrl: r.url || targetUrl.href }; });
        })
        .then(function (res) {
          clearTimeout(filterBarTimer);
          if (progressBar) progressBar.classList.remove('is-active');
          if (!res || seq !== filterSeq) return;

          var doc = new DOMParser().parseFromString(res.html, 'text/html');
          if (!doc.body || !doc.body.classList.contains('app')) {
            window.location.href = res.finalUrl;
            return;
          }

          var main = $('#main');
          var newMain = doc.getElementById('main');
          var newForm = newMain ? $('form.filters', newMain) : null;
          var newResults = resolveFilterResults(newForm);
          if (!main || !newMain || !newForm || !newResults) {
            window.location.href = res.finalUrl;
            return;
          }

          var newMetaCsrf = doc.querySelector('meta[name="csrf-token"]');
          var oldMetaCsrf = document.querySelector('meta[name="csrf-token"]');
          if (newMetaCsrf && oldMetaCsrf) oldMetaCsrf.setAttribute('content', newMetaCsrf.getAttribute('content') || '');

          if (opts.syncControls) syncFilterControls(form, newForm);

          var curQueueTabs = $('.queue-tabs', main);
          var newQueueTabs = $('.queue-tabs', newMain);
          if (curQueueTabs && newQueueTabs) curQueueTabs.innerHTML = newQueueTabs.innerHTML;

          var curCount = $('.filters-count', form);
          var newCount = $('.filters-count', newForm);
          if (curCount && newCount) curCount.textContent = newCount.textContent;

          syncFilterResetLink(form, newForm);

          var curSub = $('.page-head-sub', main);
          var newSub = $('.page-head-sub', newMain);
          if (curSub && newSub) curSub.textContent = newSub.textContent;

          var curExport = $('.page-actions a[href*="export="]', main);
          var newExport = $('.page-actions a[href*="export="]', newMain);
          if (curExport && newExport) curExport.setAttribute('href', newExport.getAttribute('href') || '');

          resultsEl.classList.remove('is-filtering');
          resultsEl.classList.toggle('has-mobile-cards', newResults.classList.contains('has-mobile-cards'));
          resultsEl.innerHTML = newResults.innerHTML;
          if (!reduceMotion) {
            resultsEl.classList.remove('is-filter-entering');
            void resultsEl.offsetWidth;
            resultsEl.classList.add('is-filter-entering');
          }

          if (main._rebindDynamic) {
            try { main._rebindDynamic(resultsEl); } catch (err) { if (window.console && console.error) console.error(err); }
          }

          var dest = new URL(res.finalUrl, window.location.href);
          lastSpaPathQuery = dest.pathname + dest.search;
          lastSpaPathOnly = dest.pathname;
          lastFilterSig = serializeFilterForm(form);

          if (!opts.skipHistory) {
            if (opts.pushHistory) history.pushState({ spa: true }, '', dest.pathname + dest.search + dest.hash);
            else history.replaceState({ spa: true }, '', dest.pathname + dest.search + dest.hash);
          }

          window.dispatchEvent(new Event('resize'));
        })
        .catch(function (err) {
          clearTimeout(filterBarTimer);
          if (progressBar) progressBar.classList.remove('is-active');
          resultsEl.classList.remove('is-filtering');
          if (err && err.name === 'AbortError') return;
          window.location.href = targetUrl.href;
        });
    }

    function navigate(url, push) {
      var parsed;
      try { parsed = new URL(url, window.location.href); } catch (_) { window.location.href = url; return; }
      clearTimeout(filterDebounce);
      clearTimeout(filterBarTimer);
      if (activeFilterCtrl) { activeFilterCtrl.abort(); activeFilterCtrl = null; }
      filterSeq++;
      var seq = ++navSeq;
      var main = $('#main');
      if (progressBar) progressBar.classList.add('is-active');
      if (main) main.style.opacity = '0.72';

      var skTimer = setTimeout(function () {
        if (seq !== navSeq || !main) return;
        main.style.opacity = '';
        main.setAttribute('aria-busy', 'true');
        main.textContent = '';
        main.appendChild(buildPageSkeleton(parsed.pathname));
      }, 120);

      fetch(parsed.href, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'fetch' }
      })
        .then(function (r) {
          if (!r.ok) { window.location.href = parsed.href; return null; }
          return r.text().then(function (html) { return { html: html, finalUrl: r.url || parsed.href }; });
        })
        .then(function (res) {
          clearTimeout(skTimer);
          if (!res || seq !== navSeq) return;
          var doc = new DOMParser().parseFromString(res.html, 'text/html');
          if (!doc.body || !doc.body.classList.contains('app')) {
            window.location.href = res.finalUrl;
            return;
          }

          var newMain = doc.getElementById('main');
          if (!main || !newMain) { window.location.href = res.finalUrl; return; }

          // Remove floating menus & modals left open before swapping #main
          closeActiveSelect(false);
          $all('.modal.is-open').forEach(function (m) { m.classList.remove('is-open', 'is-mounted'); });
          document.documentElement.classList.remove('has-modal');
          document.body.classList.remove('has-modal');
          $all('.modal[data-spa-modal]').forEach(function (m) { m.remove(); });
          var oldSos = document.getElementById('sos-modal');
          if (oldSos && oldSos.parentNode === document.body) oldSos.remove();

          // Strip Leaflet assets inside #main so stylesheets don't mount/unmount per route
          $all('link[href*="leaflet"], script[src*="leaflet"]', newMain).forEach(function (el) { el.remove(); });

          document.title = doc.title;
          main.removeAttribute('aria-busy');
          main.innerHTML = newMain.innerHTML;
          main.style.opacity = '';
          if (progressBar) progressBar.classList.remove('is-active');

          // Sync sidebar nav active link & unread badge in-place to animate active pill
          var newNav = $('.sidebar nav', doc);
          var destUrlPreview = new URL(res.finalUrl, window.location.href);
          if (parsed.hash && !destUrlPreview.hash) destUrlPreview.hash = parsed.hash;
          if (sidebarNavApi && newNav) {
            sidebarNavApi.syncFromDoc(newNav, destUrlPreview);
          } else {
            var oldNav = $('.sidebar nav');
            if (oldNav && newNav) oldNav.innerHTML = newNav.innerHTML;
          }

          // Sync breadcrumbs, topbar search value, and notification badge
          var oldCrumbs = $('.topbar .crumbs');
          var newCrumbs = $('.topbar .crumbs', doc);
          if (oldCrumbs && newCrumbs) oldCrumbs.innerHTML = newCrumbs.innerHTML;

          var oldSearch = $('#top-search');
          var newSearch = $('#top-search', doc);
          if (oldSearch && newSearch) oldSearch.value = newSearch.value;

          var oldBell = $('#notif-bell-btn');
          var newBell = $('#notif-bell-btn', doc);
          if (oldBell && newBell) oldBell.innerHTML = newBell.innerHTML;
          var newMetaCsrf = doc.querySelector('meta[name="csrf-token"]');
          var oldMetaCsrf = document.querySelector('meta[name="csrf-token"]');
          if (newMetaCsrf && oldMetaCsrf) oldMetaCsrf.setAttribute('content', newMetaCsrf.getAttribute('content') || '');
          var newBadgeCount = newBell && $('.count', newBell) ? parseInt(($('.count', newBell).textContent || '').replace(/[^0-9]/g, ''), 10) : 0;
          refreshNotifPopover(newBadgeCount);

          // Sync resident SOS floating button visibility
          var oldFab = $('.sos-fab');
          var newFab = $('.sos-fab', doc);
          if (oldFab && !newFab) oldFab.remove();
          else if (!oldFab && newFab && main.parentNode) main.parentNode.insertBefore(newFab.cloneNode(true), main);

          var dest = new URL(res.finalUrl, window.location.href);
          if (parsed.hash && !dest.hash) dest.hash = parsed.hash;
          lastSpaPathQuery = dest.pathname + dest.search;
          lastSpaPathOnly = dest.pathname;
          if (push) history.pushState({ spa: true }, '', dest.pathname + dest.search + dest.hash);

          try { runMainScripts(main); } catch (err) { if (window.console && console.error) console.error(err); }
          try { initPage(true); } catch (err) { if (window.console && console.error) console.error(err); }
          syncInitialFilterSig();

          if (dest.hash) {
            var target = document.getElementById(dest.hash.slice(1));
            if (target) target.scrollIntoView({ behavior: 'smooth' });
          } else {
            var scroller = $('.main-scroll');
            if (scroller) scroller.scrollTop = 0;
            window.scrollTo(0, 0);
          }
        })
        .catch(function () {
          clearTimeout(skTimer);
          if (progressBar) progressBar.classList.remove('is-active');
          if (main) {
            main.removeAttribute('aria-busy');
            main.style.opacity = '';
          }
          window.location.href = parsed.href;
        });
    }

    document.addEventListener('click', function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var a = e.target.closest ? e.target.closest('a[href]') : null;
      if (!a) return;
      if (a.hasAttribute('download') || (a.getAttribute('target') && a.getAttribute('target') !== '_self')) return;

      var rawHref = a.getAttribute('href') || '';
      if (!rawHref || rawHref.charAt(0) === '#' || rawHref.indexOf('mailto:') === 0 || rawHref.indexOf('tel:') === 0) return;

      var url;
      try { url = new URL(a.href, window.location.href); } catch (_) { return; }
      if (url.origin !== window.location.origin) return;
      if (url.pathname.indexOf('/logout') !== -1 || url.search.indexOf('export=') !== -1) return;

      // Partial queue-tab / filter Reset / Clear filters on the same page
      if (url.pathname === window.location.pathname && !url.hash && a.closest && a.closest('.queue-tabs, form.filters, .empty-state')) {
        if (url.search === window.location.search) {
          e.preventDefault();
          return;
        }
        var curFilterForm = $('form.filters', $('#main'));
        if (curFilterForm) {
          e.preventDefault();
          clearTimeout(filterDebounce);
          applyLiveFilter(url, curFilterForm, { pushHistory: true, syncControls: true, force: true });
          return;
        }
      }

      // Same path & query: avoid re-fetching or duplicating history; scroll smoothly instead
      if (url.pathname === window.location.pathname && url.search === window.location.search) {
        if (a.closest && a.closest('.sidebar nav') && sidebarNavApi) {
          sidebarNavApi.setActiveByUrl(url);
        }
        if (url.hash) {
          var hashTarget = document.getElementById(url.hash.slice(1));
          if (url.hash === window.location.hash) {
            e.preventDefault();
            if (hashTarget) hashTarget.scrollIntoView({ behavior: 'smooth' });
          }
          return;
        }
        e.preventDefault();
        if (window.location.hash) {
          history.replaceState(history.state, '', url.pathname + url.search);
        }
        var scroller = $('.main-scroll');
        if (scroller) scroller.scrollTo({ top: 0, behavior: 'smooth' });
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return;
      }

      if (a.closest && a.closest('.sidebar nav') && sidebarNavApi) {
        sidebarNavApi.setActiveByUrl(url);
      }

      e.preventDefault();
      navigate(url.href, true);
    });

    // Live dropdown + debounced search filtering inside form.filters
    document.addEventListener('change', function (e) {
      if (isSyncingFilterControls) return;
      var sel = e.target;
      if (!sel || sel.tagName !== 'SELECT') return;
      var form = sel.closest ? sel.closest('form.filters') : null;
      if (!form || (form.getAttribute('method') || 'get').toLowerCase() !== 'get') return;
      var url = buildFilterUrl(form);
      if (url.pathname !== window.location.pathname) return;
      clearTimeout(filterDebounce);
      applyLiveFilter(url, form, { pushHistory: false, syncControls: false });
    });

    document.addEventListener('input', function (e) {
      if (isSyncingFilterControls) return;
      var inp = e.target;
      if (!inp || inp.tagName !== 'INPUT') return;
      var form = inp.closest ? inp.closest('form.filters') : null;
      if (!form || (form.getAttribute('method') || 'get').toLowerCase() !== 'get') return;
      var url = buildFilterUrl(form);
      if (url.pathname !== window.location.pathname) return;
      clearTimeout(filterDebounce);
      filterDebounce = setTimeout(function () {
        applyLiveFilter(buildFilterUrl(form), form, { pushHistory: false, syncControls: false });
      }, 260);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      var inp = e.target;
      if (!inp || inp.tagName !== 'INPUT' || !inp.value) return;
      var form = inp.closest ? inp.closest('form.filters') : null;
      if (!form || (form.getAttribute('method') || 'get').toLowerCase() !== 'get') return;
      var url = buildFilterUrl(form);
      if (url.pathname !== window.location.pathname) return;
      e.preventDefault();
      inp.value = '';
      clearTimeout(filterDebounce);
      applyLiveFilter(buildFilterUrl(form), form, { pushHistory: false, syncControls: false });
    });

    // Smooth GET filter/search forms (partial in-place update on same page, full SPA nav across routes)
    document.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var form = e.target;
      if (!form || (form.getAttribute('method') || 'get').toLowerCase() !== 'get') return;
      if (form.hasAttribute('data-confirm')) return;
      var url = buildFilterUrl(form);
      e.preventDefault();
      if (form.classList.contains('filters') && url.pathname === window.location.pathname) {
        clearTimeout(filterDebounce);
        applyLiveFilter(url, form, { pushHistory: false, syncControls: false });
        return;
      }
      navigate(url.href, true);
    });

    window.addEventListener('popstate', function () {
      var curPathQuery = window.location.pathname + window.location.search;
      if (curPathQuery === lastSpaPathQuery) {
        if (sidebarNavApi) {
          try { sidebarNavApi.setActiveByUrl(new URL(window.location.href)); } catch (_) {}
        }
        if (window.location.hash) {
          var target = document.getElementById(window.location.hash.slice(1));
          if (target) target.scrollIntoView({ behavior: 'smooth' });
        } else {
          var scroller = $('.main-scroll');
          if (scroller) scroller.scrollTo({ top: 0, behavior: 'smooth' });
          window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        return;
      }
      if (window.location.pathname === lastSpaPathOnly) {
        var curFilterForm = $('form.filters', $('#main'));
        if (curFilterForm) {
          clearTimeout(filterDebounce);
          applyLiveFilter(new URL(window.location.href), curFilterForm, { pushHistory: false, syncControls: true, skipHistory: true, force: true });
          return;
        }
      }
      navigate(window.location.href, false);
    });
  }


  /* 13. SIDEBAR PROFILE POPOVER & PROFILE MODAL DIALOG ------------------- */
  function initSidebarProfilePopover() {
    var btn = document.getElementById('sidebar-user-btn');
    var pop = document.getElementById('sidebar-profile-popover');
    if (!btn || !pop) return;

    function setOpen(open) {
      pop.hidden = !open;
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) {
        closeActiveSelect(false);
        closeNotifPopover();
      }
    }

    closeSidebarPopover = function () { setOpen(false); };

    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      setOpen(pop.hidden);
    });

    $all('[data-sp-close]', pop).forEach(function (el) {
      el.addEventListener('click', function () { setOpen(false); });
    });

    document.addEventListener('click', function (e) {
      if (!pop.hidden && !pop.contains(e.target) && !btn.contains(e.target)) {
        setOpen(false);
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !pop.hidden) setOpen(false);
    });
  }

  function initProfileModal() {
    var modal = document.getElementById('profile-modal');
    var form = document.getElementById('profile-modal-form');
    if (!modal || !form) return;

    var errBox = document.getElementById('profile-modal-err');
    var saveBtn = document.getElementById('pm-save-btn');
    var nameInput = document.getElementById('pm-name');
    var phoneInput = document.getElementById('pm-phone');
    var addrInput = document.getElementById('pm-address');
    var curPwInput = document.getElementById('pm-cur-pw');
    var newPwInput = document.getElementById('pm-new-pw');
    var notifPop = document.getElementById('notif-popover');
    var bellBtn = document.getElementById('notif-bell-btn');
    var detailsEl = document.getElementById('sp-details-text');
    var pmShell = $('.pm-shell', modal);
    var identityCol = $('.pm-identity-col', modal);
    var identityPane = $('[data-pm-pane="identity"]', modal);
    var pmMain = $('.pm-main', modal);

    var tabSlider = document.getElementById('pm-tab-slider');
    var navBtns = $all('[data-pm-tab]', modal);
    var panes = $all('[data-pm-pane]', modal);
    var shapeBtns = $all('[data-pm-shape]', modal);
    var badgeChips = $all('[data-pm-badge]', modal);
    var specEl = document.getElementById('pm-avatar-spec');
    var modeEl = document.getElementById('pm-avatar-mode');
    var metaPhoneEl = document.getElementById('pm-meta-phone');
    var metaAddressEl = document.getElementById('pm-meta-address');
    var pwFill = document.getElementById('pm-pw-fill');
    var pwHint = document.getElementById('pm-pw-hint');
    var cropFab = document.getElementById('pm-crop-fab');
    var cropBtn = document.getElementById('pm-crop-btn');
    var uploadBtn = document.getElementById('pm-upload-btn');
    var fileInput = document.getElementById('pm-photo-file');
    var resetAvatarBtn = document.getElementById('pm-reset-avatar-btn');

    var camBtn = document.getElementById('pm-camera-btn');
    var camPanel = document.getElementById('pm-camera-panel');
    var camClose = document.getElementById('pm-camera-close');
    var camCancel = document.getElementById('pm-camera-cancel');
    var camSnap = document.getElementById('pm-camera-snap');
    var camVideo = document.getElementById('pm-cam-video');
    var camErr = document.getElementById('pm-cam-err');

    var cropPanel = document.getElementById('pm-crop-panel');
    var cropClose = document.getElementById('pm-crop-close');
    var cropCancel = document.getElementById('pm-crop-cancel');
    var cropApply = document.getElementById('pm-crop-apply');
    var cropCanvas = document.getElementById('pm-crop-canvas');
    var cropZoom = document.getElementById('pm-crop-zoom');
    var cropX = document.getElementById('pm-crop-x');
    var cropY = document.getElementById('pm-crop-y');

    var urlToggleBtn = document.getElementById('pm-url-toggle-btn');
    var urlPanel = document.getElementById('pm-url-panel');
    var urlClose = document.getElementById('pm-url-close');
    var urlInput = document.getElementById('pm-avatar-url-input');
    var urlApply = document.getElementById('pm-url-apply');

    var BADGE_IMAGES = {
      shield: '/assets/images/badges/badge_shield.jpg',
      responder: '/assets/images/badges/badge_responder.jpg',
      rings: '/assets/images/badges/badge_highlight.jpg',
      shapes: '/assets/images/badges/badge_shapes.jpg',
      grid: '/assets/images/badges/badge_grid.jpg',
    };
    var ALL_BADGE_CLASSES = [
      'av-style-initials', 'av-style-indigo', 'av-style-emerald', 'av-style-amber', 'av-style-rose',
      'av-style-shield', 'av-style-responder', 'av-style-rings', 'av-style-shapes', 'av-style-grid',
    ];

    var avatarState = {
      avatar_type: 'badge',
      avatar_style: 'initials',
      avatar_shape: 'circle',
      avatar_url: '',
      avatar_data: '',
    };
    var camStream = null;
    var cropImg = null;
    var currentStep = 1;
    var pillTimer = null;

    function computeInitials(name) {
      var words = String(name || '').trim().split(/\s+/).filter(Boolean).slice(0, 2);
      var out = words.map(function (w) { return w.charAt(0).toUpperCase(); }).join('');
      return out || '?';
    }

    function setError(msg) {
      if (!errBox) return;
      errBox.textContent = msg || '';
      errBox.hidden = !msg;
    }

    function stopCamera() {
      if (camStream) {
        camStream.getTracks().forEach(function (t) { t.stop(); });
        camStream = null;
      }
      if (camVideo) camVideo.srcObject = null;
    }

    function closeSubpanels() {
      stopCamera();
      if (camPanel) camPanel.hidden = true;
      if (cropPanel) cropPanel.hidden = true;
      if (urlPanel) urlPanel.hidden = true;
    }

    function moveTabSlider(btn, animate) {
      if (!tabSlider || !btn || !btn.offsetWidth) return;
      if (!animate) tabSlider.style.transition = 'none';
      tabSlider.style.transform = 'translateX(' + btn.offsetLeft + 'px)';
      tabSlider.style.width = btn.offsetWidth + 'px';
      tabSlider.classList.add('is-ready');
      if (!animate) {
        void tabSlider.offsetWidth;
        tabSlider.style.transition = '';
      }
    }

    function updatePasswordMeter() {
      if (!pwFill || !pwHint) return;
      var val = newPwInput ? newPwInput.value : '';
      if (!val) {
        pwFill.style.width = '0%';
        pwFill.style.background = 'var(--primary)';
        pwHint.textContent = 'Optional \u2014 minimum 6 characters to change password';
        return;
      }
      var score = 0;
      if (val.length >= 6) score += 1;
      if (val.length >= 10) score += 1;
      if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score += 1;
      if (/[0-9]/.test(val)) score += 1;
      if (/[^A-Za-z0-9]/.test(val)) score += 1;

      if (val.length < 6) {
        pwFill.style.width = '20%';
        pwFill.style.background = 'var(--danger)';
        pwHint.textContent = 'Too short \u2014 add at least ' + (6 - val.length) + ' more character(s)';
      } else if (score <= 2) {
        pwFill.style.width = '48%';
        pwFill.style.background = 'var(--warning)';
        pwHint.textContent = 'Fair strength \u2014 consider adding numbers or symbols';
      } else if (score <= 3) {
        pwFill.style.width = '76%';
        pwFill.style.background = 'var(--primary-bright)';
        pwHint.textContent = 'Good password strength';
      } else {
        pwFill.style.width = '100%';
        pwFill.style.background = 'var(--success)';
        pwHint.textContent = 'Strong password';
      }
    }

    function switchTab(tabName, animate) {
      var activeBtn = null;
      var nextStep = 1;
      navBtns.forEach(function (b) {
        var on = b.getAttribute('data-pm-tab') === tabName;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
        if (on) {
          activeBtn = b;
          nextStep = parseInt(b.getAttribute('data-pm-step') || '1', 10) || 1;
        }
      });
      var dirClass = nextStep >= currentStep ? 'is-slide-right' : 'is-slide-left';
      var stepChanged = nextStep !== currentStep;
      currentStep = nextStep;

      panes.forEach(function (p) {
        var on = p.getAttribute('data-pm-pane') === tabName;
        p.classList.remove('is-slide-right', 'is-slide-left');
        p.classList.toggle('is-active', on);
        p.hidden = !on;
        if (on && animate !== false && stepChanged) {
          void p.offsetWidth;
          p.classList.add(dirClass);
        }
      });
      if (pmMain) pmMain.scrollTop = 0;
      if (activeBtn) {
        requestAnimationFrame(function () {
          moveTabSlider(activeBtn, animate !== false);
        });
      }
    }

    function syncIdentityPlacement() {
      if (!pmShell || !identityCol || !identityPane) return;
      var isMobile = window.innerWidth <= 760;
      if (isMobile) {
        if (identityCol.parentElement !== identityPane) {
          identityPane.insertBefore(identityCol, identityPane.firstChild);
        }
      } else if (identityCol.parentElement !== pmShell) {
        pmShell.insertBefore(identityCol, pmShell.firstChild);
      }
    }
    syncIdentityPlacement();

    function fallbackAvatarElement(el, displayName) {
      if (!el) return;
      var statusNode = $('.avatar-status', el);
      var styleId = el.getAttribute('data-avatar-style') || 'initials';
      if (!/^(initials|indigo|emerald|amber|rose)$/.test(styleId)) styleId = 'initials';
      var init = el.getAttribute('data-avatar-initials') || computeInitials(displayName || 'User');
      el.classList.remove('av-has-img');
      ALL_BADGE_CLASSES.forEach(function (c) { el.classList.remove(c); });
      el.classList.add('av-style-' + styleId);
      el.textContent = '';
      var span = document.createElement('span');
      span.setAttribute('data-user-initials', '');
      span.textContent = init;
      el.appendChild(span);
      if (statusNode) el.appendChild(statusNode);
    }

    function applyAvatarToElement(el, state, displayName) {
      if (!el) return;
      var statusNode = $('.avatar-status', el);
      var keepStatus = Boolean(statusNode);
      var init = computeInitials(displayName);
      var styleId = state.avatar_style || 'initials';
      var fallbackStyle = /^(initials|indigo|emerald|amber|rose)$/.test(styleId) ? styleId : 'initials';

      el.setAttribute('data-avatar-initials', init);
      el.setAttribute('data-avatar-style', fallbackStyle);

      el.classList.remove('av-shape-circle', 'av-shape-badge', 'av-has-img');
      ALL_BADGE_CLASSES.forEach(function (c) { el.classList.remove(c); });
      el.classList.add(state.avatar_shape === 'badge' ? 'av-shape-badge' : 'av-shape-circle');

      var imgSrc = state.avatar_type === 'image' ? (state.avatar_data || state.avatar_url) : '';
      var badgeImgSrc = !imgSrc ? (BADGE_IMAGES[styleId] || '') : '';
      el.textContent = '';

      if (imgSrc || badgeImgSrc) {
        el.classList.add('av-has-img');
        var img = document.createElement('img');
        img.className = 'avatar-img';
        img.referrerPolicy = 'no-referrer';
        img.alt = imgSrc ? (displayName || '') : (styleId + ' badge');
        img.addEventListener('error', function () {
          fallbackAvatarElement(el, displayName);
        });
        img.src = appUrl(imgSrc || badgeImgSrc);
        el.appendChild(img);
      } else {
        el.classList.add('av-style-' + fallbackStyle);
        var span = document.createElement('span');
        span.setAttribute('data-user-initials', '');
        span.textContent = init;
        el.appendChild(span);
      }
      if (keepStatus) el.appendChild(statusNode);
    }

    function syncModalPreview() {
      var curName = (nameInput && nameInput.value.trim()) || 'User';
      $all('[data-pm-preview-name]', modal).forEach(function (el) { el.textContent = curName; });
      $all('.pm-style-tile [data-user-initials]', modal).forEach(function (el) {
        el.textContent = computeInitials(curName);
      });
      if (metaPhoneEl && phoneInput) {
        metaPhoneEl.textContent = formatPhMobile(phoneInput.value.trim()) || 'Not set';
      }
      if (metaAddressEl && addrInput) {
        metaAddressEl.textContent = addrInput.value.trim() || 'Not set';
      }

      var modalAvatars = $all('[data-user-avatar]', modal);
      modalAvatars.forEach(function (av) { applyAvatarToElement(av, avatarState, curName); });

      shapeBtns.forEach(function (btn) {
        btn.classList.toggle('is-active', btn.getAttribute('data-pm-shape') === avatarState.avatar_shape);
      });
      badgeChips.forEach(function (chip) {
        var isSel = avatarState.avatar_type !== 'image' && chip.getAttribute('data-pm-badge') === avatarState.avatar_style;
        chip.classList.toggle('is-selected', isSel);
      });
      if (specEl) {
        specEl.textContent = (avatarState.avatar_shape === 'badge' ? 'Badge' : 'Circle') + ' \u00b7 256\u00d7256px';
      }
      var hasImg = avatarState.avatar_type === 'image' && Boolean(avatarState.avatar_data || avatarState.avatar_url);
      if (modeEl) modeEl.textContent = hasImg ? 'Custom Photo' : 'Badge Mode';
      if (cropBtn) cropBtn.disabled = !hasImg;
      if (cropFab) cropFab.hidden = !hasImg;
    }

    function drawCropCanvas() {
      if (!cropCanvas || !cropImg) return;
      var ctx = cropCanvas.getContext('2d');
      if (!ctx) return;
      var w = cropCanvas.width;
      var h = cropCanvas.height;
      ctx.clearRect(0, 0, w, h);
      ctx.fillStyle = document.documentElement.getAttribute('data-theme') === 'dark' ? '#1c2942' : '#f1f5f9';
      ctx.fillRect(0, 0, w, h);

      var zoom = parseFloat(cropZoom ? cropZoom.value : '1') || 1;
      var ox = (parseFloat(cropX ? cropX.value : '0') || 0) / 100;
      var oy = (parseFloat(cropY ? cropY.value : '0') || 0) / 100;

      var baseScale = Math.max(w / cropImg.naturalWidth, h / cropImg.naturalHeight);
      var scale = baseScale * zoom;
      var dw = cropImg.naturalWidth * scale;
      var dh = cropImg.naturalHeight * scale;
      var maxShiftX = Math.max(0, (dw - w) / 2);
      var maxShiftY = Math.max(0, (dh - h) / 2);
      var dx = (w - dw) / 2 + ox * maxShiftX;
      var dy = (h - dh) / 2 + oy * maxShiftY;
      ctx.drawImage(cropImg, dx, dy, dw, dh);
    }

    document.addEventListener('cairs:themechange', function () {
      if (cropPanel && !cropPanel.hidden && cropImg) {
        drawCropCanvas();
      }
    });

    function openCropper(src) {
      if (!src || !cropPanel) return;
      closeSubpanels();
      setError('');
      if (cropZoom) cropZoom.value = '1';
      if (cropX) cropX.value = '0';
      if (cropY) cropY.value = '0';
      var img = new Image();
      if (/^https?:\/\//i.test(src)) img.crossOrigin = 'anonymous';
      img.onload = function () {
        cropImg = img;
        cropPanel.hidden = false;
        drawCropCanvas();
      };
      img.onerror = function () {
        setError('Could not load image into cropper. External URLs may block cross-origin cropping.');
      };
      img.src = src;
    }

    navBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        switchTab(btn.getAttribute('data-pm-tab'));
      });
    });

    shapeBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        avatarState.avatar_shape = btn.getAttribute('data-pm-shape') === 'badge' ? 'badge' : 'circle';
        syncModalPreview();
      });
    });

    badgeChips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        closeSubpanels();
        avatarState.avatar_type = 'badge';
        avatarState.avatar_style = chip.getAttribute('data-pm-badge') || 'initials';
        avatarState.avatar_data = '';
        avatarState.avatar_url = '';
        syncModalPreview();
      });
    });

    if (nameInput) {
      nameInput.addEventListener('input', syncModalPreview);
    }
    if (phoneInput) {
      phoneInput.addEventListener('input', syncModalPreview);
    }
    if (addrInput) {
      addrInput.addEventListener('input', syncModalPreview);
    }

    if (uploadBtn && fileInput) {
      uploadBtn.addEventListener('click', function () {
        fileInput.value = '';
        fileInput.click();
      });
      fileInput.addEventListener('change', function () {
        var file = fileInput.files && fileInput.files[0];
        if (!file) return;
        setError('');
        if (!/^image\/(png|jpeg|webp)$/i.test(file.type)) {
          setError('Please choose a PNG, JPG, or WebP image.');
          return;
        }
        if (file.size > 5 * 1024 * 1024) {
          setError('Selected image is too large (max 5 MB).');
          return;
        }
        var reader = new FileReader();
        reader.onload = function () {
          var rawUrl = String(reader.result || '');
          var probe = new Image();
          probe.onload = function () {
            var size = 256;
            var cv = document.createElement('canvas');
            cv.width = size;
            cv.height = size;
            var ctx = cv.getContext('2d');
            var sc = Math.max(size / probe.naturalWidth, size / probe.naturalHeight);
            var dw = probe.naturalWidth * sc;
            var dh = probe.naturalHeight * sc;
            ctx.drawImage(probe, (size - dw) / 2, (size - dh) / 2, dw, dh);
            avatarState.avatar_type = 'image';
            avatarState.avatar_data = cv.toDataURL('image/png');
            avatarState.avatar_url = '';
            syncModalPreview();
            openCropper(rawUrl);
          };
          probe.onerror = function () { setError('Could not read the selected image.'); };
          probe.src = rawUrl;
        };
        reader.readAsDataURL(file);
      });
    }

    if (camBtn && camPanel) {
      camBtn.addEventListener('click', function () {
        closeSubpanels();
        setError('');
        if (camErr) { camErr.hidden = true; camErr.textContent = ''; }
        camPanel.hidden = false;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          if (camErr) {
            camErr.textContent = 'Camera capture is not supported in this browser. Upload a photo instead.';
            camErr.hidden = false;
          }
          return;
        }
        navigator.mediaDevices.getUserMedia({
          video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 640 } },
          audio: false,
        }).then(function (stream) {
          camStream = stream;
          if (camVideo) camVideo.srcObject = stream;
        }).catch(function () {
          if (camErr) {
            camErr.textContent = 'Camera unavailable or permission denied. Upload a photo or pick a badge instead.';
            camErr.hidden = false;
          }
        });
      });
    }
    if (camClose) camClose.addEventListener('click', closeSubpanels);
    if (camCancel) camCancel.addEventListener('click', closeSubpanels);
    if (camSnap && camVideo) {
      camSnap.addEventListener('click', function () {
        if (!camStream || !camVideo.videoWidth) {
          if (camErr) { camErr.textContent = 'Camera is not ready yet.'; camErr.hidden = false; }
          return;
        }
        var size = 256;
        var cv = document.createElement('canvas');
        cv.width = size;
        cv.height = size;
        var ctx = cv.getContext('2d');
        var vw = camVideo.videoWidth;
        var vh = camVideo.videoHeight;
        var side = Math.min(vw, vh);
        ctx.drawImage(camVideo, (vw - side) / 2, (vh - side) / 2, side, side, 0, 0, size, size);
        avatarState.avatar_type = 'image';
        avatarState.avatar_data = cv.toDataURL('image/png');
        avatarState.avatar_url = '';
        closeSubpanels();
        syncModalPreview();
      });
    }

    [cropBtn, cropFab].forEach(function (btn) {
      if (!btn) return;
      btn.addEventListener('click', function () {
        var src = avatarState.avatar_data || avatarState.avatar_url;
        if (src) openCropper(src);
      });
    });
    [cropZoom, cropX, cropY].forEach(function (rng) {
      if (rng) rng.addEventListener('input', drawCropCanvas);
    });
    if (cropClose) cropClose.addEventListener('click', closeSubpanels);
    if (cropCancel) cropCancel.addEventListener('click', closeSubpanels);
    if (cropApply && cropCanvas) {
      cropApply.addEventListener('click', function () {
        try {
          var out = document.createElement('canvas');
          out.width = 256;
          out.height = 256;
          var octx = out.getContext('2d');
          octx.drawImage(cropCanvas, 0, 0, 256, 256);
          avatarState.avatar_type = 'image';
          avatarState.avatar_data = out.toDataURL('image/png');
          avatarState.avatar_url = '';
          closeSubpanels();
          syncModalPreview();
        } catch (_) {
          setError('Unable to crop this external URL due to browser CORS restrictions. Please upload the file directly.');
          closeSubpanels();
        }
      });
    }

    if (urlToggleBtn && urlPanel) {
      urlToggleBtn.addEventListener('click', function () {
        var willOpen = urlPanel.hidden;
        closeSubpanels();
        urlPanel.hidden = !willOpen;
        if (willOpen && urlInput) urlInput.focus();
      });
    }
    if (urlClose) urlClose.addEventListener('click', closeSubpanels);
    if (urlApply && urlInput) {
      urlApply.addEventListener('click', function () {
        var val = urlInput.value.trim();
        if (!/^https?:\/\/.+/i.test(val)) {
          setError('Enter a valid http:// or https:// image URL.');
          return;
        }
        setError('');
        avatarState.avatar_type = 'image';
        avatarState.avatar_url = val;
        avatarState.avatar_data = '';
        closeSubpanels();
        syncModalPreview();
      });
    }

    if (resetAvatarBtn) {
      resetAvatarBtn.addEventListener('click', function () {
        closeSubpanels();
        avatarState.avatar_type = 'badge';
        avatarState.avatar_data = '';
        avatarState.avatar_url = '';
        if (urlInput) urlInput.value = '';
        syncModalPreview();
      });
    }

    $all('[data-pm-eye]', modal).forEach(function (eyeBtn) {
      eyeBtn.addEventListener('click', function () {
        var target = document.getElementById(eyeBtn.getAttribute('data-pm-eye'));
        if (!target) return;
        togglePasswordField(target, eyeBtn);
      });
    });

    if (newPwInput) {
      newPwInput.addEventListener('input', updatePasswordMeter);
    }

    window.addEventListener('resize', function () {
      syncIdentityPlacement();
      if (!modal.classList.contains('is-open')) return;
      var activeBtn = $('.pm-tab-btn.is-active', modal);
      if (activeBtn) moveTabSlider(activeBtn, false);
    });

    new MutationObserver(function () {
      if (!modal.classList.contains('is-open')) closeSubpanels();
    }).observe(modal, { attributes: true, attributeFilter: ['class'] });

    function openProfile() {
      setError('');
      closeSubpanels();
      syncIdentityPlacement();
      if (curPwInput) curPwInput.value = '';
      if (newPwInput) newPwInput.value = '';
      updatePasswordMeter();
      closeSidebarPopover();
      if (notifPop && !notifPop.hidden) {
        notifPop.hidden = true;
        if (bellBtn) bellBtn.setAttribute('aria-expanded', 'false');
      }
      openModal(modal);
      switchTab('identity', false);
      fetch(appUrl('/api/profile.php'), { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
          if (!d) return;
          if (nameInput) nameInput.value = d.full_name || '';
          if (phoneInput) phoneInput.value = formatPhLocalSubscriber(d.phone || '');
          if (addrInput) addrInput.value = d.address || '';
          avatarState.avatar_type = d.avatar_type === 'image' ? 'image' : 'badge';
          avatarState.avatar_style = d.avatar_style || 'initials';
          avatarState.avatar_shape = d.avatar_shape === 'badge' ? 'badge' : 'circle';
          avatarState.avatar_url = d.avatar_url || '';
          avatarState.avatar_data = '';
          if (urlInput) urlInput.value = avatarState.avatar_type === 'image' && /^https?:\/\//i.test(avatarState.avatar_url) ? avatarState.avatar_url : '';
          syncModalPreview();
        })
        .catch(function () {});
    }

    document.addEventListener('click', function (e) {
      var trigger = e.target.closest ? e.target.closest('[data-profile-open]') : null;
      if (!trigger) return;
      e.preventDefault();
      e.stopPropagation();
      openProfile();
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      setError('');
      if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.classList.add('is-loading');
      }
      var localPhone = phoneInput ? formatPhLocalSubscriber(phoneInput.value) : '';
      if (phoneInput && localPhone !== phoneInput.value) phoneInput.value = localPhone;
      var formattedPhone = formatPhMobile(localPhone);
      var payload = {
        full_name: nameInput ? nameInput.value : '',
        phone: formattedPhone,
        address: addrInput ? addrInput.value : '',
        current_password: curPwInput ? curPwInput.value : '',
        new_password: newPwInput ? newPwInput.value : '',
        avatar_type: avatarState.avatar_type,
        avatar_style: avatarState.avatar_style,
        avatar_shape: avatarState.avatar_shape,
        avatar_url: avatarState.avatar_url,
        avatar_data: avatarState.avatar_data,
      };

      fetch(appUrl('/api/profile.php'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'fetch',
          'X-CSRF-Token': getCsrfToken(),
        },
        body: JSON.stringify(payload),
      })
        .then(function (r) {
          return r.json().then(function (data) { return { ok: r.ok, data: data }; });
        })
        .then(function (res) {
          if (!res.ok) {
            var fld = res.data && res.data.field;
            if (fld === 'phone' || fld === 'address') switchTab('contact');
            else if (fld === 'password') switchTab('security');
            else switchTab('identity');
            setError((res.data && res.data.error) || 'Could not update profile.');
            return;
          }
          if (res.data && res.data.user) {
            var u = res.data.user;
            avatarState.avatar_type = u.avatar_type || 'badge';
            avatarState.avatar_style = u.avatar_style || 'initials';
            avatarState.avatar_shape = u.avatar_shape || 'circle';
            avatarState.avatar_url = u.avatar_url || '';
            avatarState.avatar_data = '';

            $all('[data-user-name]').forEach(function (el) { el.textContent = u.full_name; });
            $all('[data-user-initials]').forEach(function (el) { el.textContent = u.initials; });
            $all('[data-user-avatar]').forEach(function (el) { applyAvatarToElement(el, avatarState, u.full_name); });
            if (detailsEl) {
              var parts = [u.address, formatPhMobile(u.phone)].filter(Boolean);
              detailsEl.textContent = parts.length ? parts.join(' · ') : 'No contact info yet';
            }
          }
          if (curPwInput) curPwInput.value = '';
          if (newPwInput) newPwInput.value = '';
          closeSubpanels();
          closeModal(modal);
          showToast('Profile saved.', 'success');
        })
        .catch(function () {
          setError('Network error. Please try again.');
        })
        .finally(function () {
          if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.classList.remove('is-loading');
          }
        });
    });
  }


  /* 14. ADMIN WORKSPACE ENHANCEMENTS (RUNS ON INITIAL LOAD & SPA SWAPS) - */
  function initAdminWorkspace() {
    var mainEl = document.getElementById('main');
    if (!mainEl) return;

    // 14a. Password eye toggles inside page cards/modals
    $all('[data-pm-eye]', mainEl).forEach(function (eyeBtn) {
      eyeBtn.addEventListener('click', function () {
        var target = document.getElementById(eyeBtn.getAttribute('data-pm-eye'));
        if (!target) return;
        togglePasswordField(target, eyeBtn);
      });
    });

    // 14b. Temporary password generator buttons
    $all('[data-pw-gen]', mainEl).forEach(function (genBtn) {
      genBtn.addEventListener('click', function () {
        var target = document.getElementById(genBtn.getAttribute('data-pw-gen'));
        if (!target) return;
        var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$';
        var pw = '';
        for (var i = 0; i < 10; i++) {
          pw += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        target.type = 'text';
        target.value = pw;
        target.focus();
        showToast('Temporary password generated. Copy and share securely with the user.', 'success');
      });
    });

    // 14c. Resident, Volunteer & Admin role edit modal populators
    function bindRoleNote(selectEl, noteEl, msgEl, baseRole, copyMap) {
      if (!selectEl || !noteEl || !msgEl) return function () {};
      function sync() {
        var val = selectEl.value || baseRole;
        if (val === baseRole) {
          noteEl.hidden = true;
          noteEl.classList.remove('is-info');
          msgEl.textContent = '';
        } else {
          var entry = copyMap[val];
          noteEl.hidden = !entry;
          noteEl.classList.toggle('is-info', !!(entry && entry.info));
          msgEl.textContent = entry ? entry.text : '';
        }
      }
      selectEl.addEventListener('change', sync);
      return sync;
    }

    var syncResRoleNote = bindRoleNote(
      document.getElementById('res-edit-role'),
      document.getElementById('res-edit-role-note'),
      document.getElementById('res-edit-role-msg'),
      'resident',
      {
        volunteer: { info: true, text: 'Promoting to Volunteer moves this account to the Volunteers roster so they can receive field dispatches.' },
        admin: { info: false, text: 'Administrator grants full control over reports, users, announcements, and system settings.' }
      }
    );

    function bindResEditButtons(scope) {
      $all('[data-res-edit]', scope).forEach(function (btn) {
        if (btn.dataset.wsBound === '1') return;
        btn.dataset.wsBound = '1';
        btn.addEventListener('click', function () {
          var idEl = document.getElementById('res-edit-id');
          var nameEl = document.getElementById('res-edit-name');
          var emailEl = document.getElementById('res-edit-email');
          var phoneEl = document.getElementById('res-edit-phone');
          var addrEl = document.getElementById('res-edit-address');
          var pwEl = document.getElementById('res-edit-password');
          var roleEl = document.getElementById('res-edit-role');
          if (idEl) idEl.value = btn.getAttribute('data-id') || '';
          if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
          if (emailEl) emailEl.value = btn.getAttribute('data-email') || '';
          if (phoneEl) phoneEl.value = formatPhLocalSubscriber(btn.getAttribute('data-phone') || '');
          if (addrEl) addrEl.value = btn.getAttribute('data-address') || '';
          if (pwEl) pwEl.value = '';
          if (roleEl) {
            roleEl.value = btn.getAttribute('data-role') || 'resident';
            roleEl.dispatchEvent(new Event('change'));
          }
          syncResRoleNote();
        });
      });
    }
    bindResEditButtons(mainEl);

    var syncVolRoleNote = bindRoleNote(
      document.getElementById('vol-edit-role'),
      document.getElementById('vol-edit-role-note'),
      document.getElementById('vol-edit-role-msg'),
      'volunteer',
      {
        resident: { info: true, text: 'Moving back to Resident requires 0 active assigned dispatches. Past report history stays intact.' },
        admin: { info: false, text: 'Administrator grants full system access. Any active dispatches must be reassigned or closed first.' }
      }
    );

    function bindVolEditButtons(scope) {
      $all('[data-vol-edit]', scope).forEach(function (btn) {
        if (btn.dataset.wsBound === '1') return;
        btn.dataset.wsBound = '1';
        btn.addEventListener('click', function () {
          var idEl = document.getElementById('vol-edit-id');
          var nameEl = document.getElementById('vol-edit-name');
          var emailEl = document.getElementById('vol-edit-email');
          var phoneEl = document.getElementById('vol-edit-phone');
          var addrEl = document.getElementById('vol-edit-address');
          var pwEl = document.getElementById('vol-edit-password');
          var roleEl = document.getElementById('vol-edit-role');
          if (idEl) idEl.value = btn.getAttribute('data-id') || '';
          if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
          if (emailEl) emailEl.value = btn.getAttribute('data-email') || '';
          if (phoneEl) phoneEl.value = formatPhLocalSubscriber(btn.getAttribute('data-phone') || '');
          if (addrEl) addrEl.value = btn.getAttribute('data-address') || '';
          if (pwEl) pwEl.value = '';
          if (roleEl) {
            roleEl.value = btn.getAttribute('data-role') || 'volunteer';
            roleEl.dispatchEvent(new Event('change'));
          }
          syncVolRoleNote();
        });
      });
    }
    bindVolEditButtons(mainEl);

    var syncAdmRoleNote = bindRoleNote(
      document.getElementById('adm-role-select'),
      document.getElementById('adm-role-note'),
      document.getElementById('adm-role-msg'),
      'admin',
      {
        volunteer: { info: true, text: 'This account will lose Administrator access and move to the Volunteers roster.' },
        resident: { info: false, text: 'This account will lose Administrator access and move to the Residents directory.' }
      }
    );

    $all('[data-adm-edit]', mainEl).forEach(function (btn) {
      btn.addEventListener('click', function () {
        var idEl = document.getElementById('adm-role-id');
        var nameEl = document.getElementById('adm-role-name');
        var emailEl = document.getElementById('adm-role-email');
        var roleEl = document.getElementById('adm-role-select');
        var statusEl = document.getElementById('adm-role-status');
        if (idEl) idEl.value = btn.getAttribute('data-id') || '';
        if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
        if (emailEl) emailEl.value = btn.getAttribute('data-email') || '';
        if (roleEl) {
          roleEl.value = btn.getAttribute('data-role') || 'admin';
          roleEl.dispatchEvent(new Event('change'));
        }
        if (statusEl) {
          statusEl.value = btn.getAttribute('data-status') || 'active';
          statusEl.dispatchEvent(new Event('change'));
        }
        syncAdmRoleNote();
      });
    });

    // 14d. Announcements composer: counters, live resident preview, edit modal
    var annTitle = document.getElementById('ann-composer-title');
    var annBody = document.getElementById('ann-composer-body');
    var annLevel = document.getElementById('ann-composer-level');
    var annPreview = document.getElementById('ann-live-preview');
    var annTitleCnt = document.getElementById('ann-title-count');
    var annBodyCnt = document.getElementById('ann-body-count');

    function syncAnnComposer() {
      var tt = annTitle ? annTitle.value : '';
      var bd = annBody ? annBody.value : '';
      var lv = annLevel ? annLevel.value : 'info';
      if (annTitleCnt) {
        annTitleCnt.textContent = tt.length + ' / 150';
        annTitleCnt.classList.toggle('is-near', tt.length >= 120 && tt.length < 150);
        annTitleCnt.classList.toggle('is-limit', tt.length >= 150);
      }
      if (annBodyCnt) {
        annBodyCnt.textContent = bd.length + ' / 2000';
        annBodyCnt.classList.toggle('is-near', bd.length >= 1700 && bd.length < 2000);
        annBodyCnt.classList.toggle('is-limit', bd.length >= 2000);
      }
      if (annPreview) {
        annPreview.className = 'ann ann-' + (['info', 'warning', 'critical'].indexOf(lv) !== -1 ? lv : 'info');
        var pvTitle = document.getElementById('ann-pv-title');
        var pvBody = document.getElementById('ann-pv-body');
        var pvLevel = document.getElementById('ann-pv-level');
        var pvIc = document.getElementById('ann-pv-ic');
        if (pvTitle) pvTitle.textContent = tt.trim() || 'Your announcement headline will appear here';
        if (pvBody) pvBody.textContent = bd.trim() || 'Write a concise notice for residents and responders. Active alerts display at the top of dashboards.';
        if (pvLevel) pvLevel.textContent = lv.charAt(0).toUpperCase() + lv.slice(1);
        if (pvIc) {
          pvIc.textContent = '';
          pvIc.appendChild(createSvgIcon(lv === 'critical' ? 'siren' : 'megaphone', 20));
        }
      }
    }
    if (annTitle || annBody || annLevel) {
      [annTitle, annBody].forEach(function (el) { if (el) el.addEventListener('input', syncAnnComposer); });
      if (annLevel) annLevel.addEventListener('change', syncAnnComposer);
      syncAnnComposer();
    }

    function bindAnnResultActions(scope) {
      $all('[data-ann-edit]', scope).forEach(function (btn) {
        if (btn.dataset.wsBound === '1') return;
        btn.dataset.wsBound = '1';
        btn.addEventListener('click', function () {
          var idEl = document.getElementById('ann-edit-id');
          var tEl = document.getElementById('ann-edit-title');
          var lEl = document.getElementById('ann-edit-level');
          var bEl = document.getElementById('ann-edit-body');
          if (idEl) idEl.value = btn.getAttribute('data-id') || '';
          if (tEl) tEl.value = btn.getAttribute('data-title') || '';
          if (bEl) {
            bEl.value = btn.getAttribute('data-body') || '';
            requestAnimationFrame(function () { bEl.dispatchEvent(new Event('autosize')); });
          }
          if (lEl) {
            lEl.value = btn.getAttribute('data-level') || 'info';
            lEl.dispatchEvent(new Event('change'));
          }
        });
      });

      $all('form[data-ann-toggle]', scope).forEach(function (form) {
        if (form.dataset.wsBound === '1') return;
        form.dataset.wsBound = '1';
        form.addEventListener('submit', function (e) {
          if (!window.fetch) return;
          e.preventDefault();
          if (form.dataset.busy === '1') return;

          var btn = $('button[type="submit"]', form);
          var card = form.closest ? form.closest('article.ann') : null;
          var tag = card ? $('.ann-state-tag', card) : null;
          var origText = btn ? btn.textContent : '';

          form.dataset.busy = '1';
          if (btn) {
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
          }

          fetch(form.getAttribute('action') || window.location.pathname, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Accept': 'application/json',
              'X-Requested-With': 'fetch',
              'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: new URLSearchParams(new FormData(form))
          })
            .then(function (r) {
              return r.text().then(function (txt) {
                var data = null;
                try { data = JSON.parse(txt); } catch (_) {}
                return { ok: r.ok, status: r.status, data: data };
              });
            })
            .then(function (res) {
              if (!res.ok || !res.data || !res.data.ok) {
                var errMsg = (res.data && res.data.error) || 'Could not update announcement visibility.';
                showToast(errMsg, 'error');
                if (res.status === 419) setTimeout(function () { window.location.reload(); }, 900);
                return;
              }
              var isLive = !!res.data.is_active;
              if (card) card.classList.toggle('is-off', !isLive);
              if (tag) {
                tag.classList.toggle('is-hidden', !isLive);
                tag.textContent = isLive ? 'Live' : 'Hidden';
              }
              if (btn) btn.textContent = isLive ? 'Hide' : 'Show again';

              var statsEl = document.getElementById('ann-stats');
              if (statsEl && res.data.counts) {
                var cards = $all('.stat', statsEl);
                var map = [
                  ['total', null],
                  ['live', null],
                  ['hidden', 'tone-warning', 'tone-muted'],
                  ['critical', 'tone-danger', 'tone-muted']
                ];
                map.forEach(function (spec, idx) {
                  var sc = cards[idx];
                  if (!sc) return;
                  var val = res.data.counts[spec[0]];
                  if (typeof val === 'number') {
                    var b = $('b', sc);
                    if (b) {
                      b.dataset.staticLock = '1';
                      b.textContent = String(val);
                    }
                    if (spec[1] && spec[2]) {
                      sc.classList.toggle(spec[1], val > 0);
                      sc.classList.toggle(spec[2], val <= 0);
                    }
                  }
                });
              }

              showToast(res.data.message || 'Announcement visibility updated.');
            })
            .catch(function () {
              if (btn && origText) btn.textContent = origText;
              showToast('Network error updating announcement visibility.', 'error');
            })
            .finally(function () {
              form.dataset.busy = '0';
              if (btn) {
                btn.disabled = false;
                btn.removeAttribute('aria-busy');
              }
            });
        });
      });
    }
    bindAnnResultActions(mainEl);

    // 14e. Categories: live auto-priority prediction & edit modal
    var HIGH_CATS = ['fire', 'medical emergency', 'flood', 'road accident', 'theft / crime'];
    var LOW_CATS = ['noise disturbance', 'garbage / sanitation', 'broken streetlight / road'];
    function bindCatPrioPreview(inputEl, badgeEl) {
      if (!inputEl || !badgeEl) return null;
      function sync() {
        var v = inputEl.value.trim().toLowerCase();
        var pr = HIGH_CATS.indexOf(v) !== -1 ? 'high' : (LOW_CATS.indexOf(v) !== -1 ? 'low' : 'medium');
        badgeEl.className = 'badge p-' + pr;
        badgeEl.textContent = pr.charAt(0).toUpperCase() + pr.slice(1);
      }
      inputEl.addEventListener('input', sync);
      sync();
      return sync;
    }
    bindCatPrioPreview(document.getElementById('cat-add-name'), document.getElementById('cat-prio-badge'));
    var syncEditCatPrio = bindCatPrioPreview(document.getElementById('cat-edit-name'), document.getElementById('cat-edit-prio-badge'));

    function bindCatEditButtons(scope) {
      $all('[data-cat-edit]', scope).forEach(function (btn) {
        if (btn.dataset.wsBound === '1') return;
        btn.dataset.wsBound = '1';
        btn.addEventListener('click', function () {
          var idEl = document.getElementById('cat-edit-id');
          var nameEl = document.getElementById('cat-edit-name');
          var sosEl = document.getElementById('cat-edit-sos-note');
          if (idEl) idEl.value = btn.getAttribute('data-id') || '';
          if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
          if (sosEl) sosEl.hidden = btn.getAttribute('data-sos') !== '1';
          if (syncEditCatPrio) syncEditCatPrio();
        });
      });
    }
    bindCatEditButtons(mainEl);

    mainEl._rebindDynamic = function (scope) {
      if (!scope) return;
      bindResEditButtons(scope);
      bindVolEditButtons(scope);
      bindAnnResultActions(scope);
      bindCatEditButtons(scope);
    };

    // 14f. Settings workspace tabs, live hotline preview, password strength
    var settingsNav = $('.settings-nav', mainEl);
    var settingsNavBtns = $all('.settings-nav-btn[data-settings-tab]', mainEl);
    var settingsPanels = $all('[data-settings-panel]', mainEl);
    if (settingsNav && settingsNavBtns.length && settingsPanels.length) {
      var activeInitBtn = $('.settings-nav-btn.is-active', settingsNav) || settingsNavBtns[0];
      var currentSettingsTab = activeInitBtn ? (activeInitBtn.getAttribute('data-settings-tab') || 'all') : 'all';

      function showSettingsTab(tab) {
        var nextTab = tab || 'all';
        if (nextTab === currentSettingsTab) return;
        currentSettingsTab = nextTab;

        settingsNavBtns.forEach(function (b) {
          var isOn = b.getAttribute('data-settings-tab') === nextTab;
          b.classList.toggle('is-active', isOn);
          b.setAttribute('aria-current', isOn ? 'true' : 'false');
        });

        var visibleIdx = 0;
        settingsPanels.forEach(function (p) {
          var show = nextTab === 'all' || p.getAttribute('data-settings-panel') === nextTab;
          p.hidden = !show;
          p.classList.remove('is-entering');
          if (show && !reduceMotion) {
            p.style.setProperty('--spanel-idx', String(visibleIdx++));
            p.offsetWidth;
            p.classList.add('is-entering');
          }
        });

        var sMapEl = document.getElementById('settings-map-picker');
        if (sMapEl && sMapEl._leafletMap) {
          setTimeout(function () { sMapEl._leafletMap.invalidateSize(); }, 80);
        }
      }

      settingsNavBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
          showSettingsTab(btn.getAttribute('data-settings-tab') || 'all');
        });
      });
    }

    var hotPreview = document.getElementById('hotline-live-preview');
    if (hotPreview) {
      var hotInputs = [
        ['Emergency', 'emergency_hotline', 'siren'],
        ['Fire (BFP)', 'hotline_fire', 'flame'],
        ['Police (PNP)', 'hotline_police', 'shield'],
        ['Medical / EMS', 'hotline_medical', 'plus'],
      ];
      function syncHotlinePreview() {
        hotPreview.textContent = '';
        var any = false;
        hotInputs.forEach(function (pair) {
          var inp = document.getElementById(pair[1]);
          var val = inp ? formatPhHotline(inp.value.trim()) : '';
          if (!val) return;
          any = true;
          var item = document.createElement('div');
          item.className = 'hotline';
          item.appendChild(createSvgIcon(pair[2], 18));
          var span = document.createElement('span');
          var sm = document.createElement('small');
          var b = document.createElement('b');
          sm.textContent = pair[0];
          b.textContent = val;
          span.appendChild(sm);
          span.appendChild(b);
          item.appendChild(span);
          hotPreview.appendChild(item);
        });
        if (!any) {
          var empty = document.createElement('p');
          empty.className = 'muted';
          empty.style.margin = '0';
          empty.textContent = 'All hotline tiles are hidden when every field is left blank.';
          hotPreview.appendChild(empty);
        }
      }
      hotInputs.forEach(function (pair) {
        var inp = document.getElementById(pair[1]);
        if (inp) inp.addEventListener('input', syncHotlinePreview);
      });
      syncHotlinePreview();
    }

    var repDesc = document.getElementById('description');
    var repDescCnt = document.getElementById('report-desc-count');
    if (repDesc && repDescCnt) {
      function syncRepDescCount() {
        var len = repDesc.value.trim().length;
        repDescCnt.textContent = len < 10 ? (len + ' / 10 min chars') : (len + ' chars');
        repDescCnt.classList.toggle('is-near', len > 0 && len < 10);
        repDescCnt.classList.toggle('is-ok', len >= 10);
      }
      repDesc.addEventListener('input', syncRepDescCount);
      syncRepDescCount();
    }

    var secNewPw = document.getElementById('sec-pw-new');
    var secFill = document.getElementById('sec-pw-fill');
    var secHint = document.getElementById('sec-pw-hint');
    if (secNewPw && secFill && secHint) {
      function syncSecPw() {
        var val = secNewPw.value || '';
        if (!val) {
          secFill.style.width = '0%';
          secFill.style.background = 'var(--primary)';
          secHint.textContent = 'Minimum 6 characters; mix letters, numbers & symbols';
          return;
        }
        var score = 0;
        if (val.length >= 6) score++;
        if (val.length >= 10) score++;
        if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
        if (/[0-9]/.test(val)) score++;
        if (/[^A-Za-z0-9]/.test(val)) score++;
        if (val.length < 6) {
          secFill.style.width = '20%';
          secFill.style.background = 'var(--danger)';
          secHint.textContent = 'Too short \u2014 add at least ' + (6 - val.length) + ' more character(s)';
        } else if (score <= 2) {
          secFill.style.width = '48%';
          secFill.style.background = 'var(--warning)';
          secHint.textContent = 'Fair strength \u2014 add numbers or symbols';
        } else if (score <= 3) {
          secFill.style.width = '76%';
          secFill.style.background = 'var(--primary-bright)';
          secHint.textContent = 'Good password strength';
        } else {
          secFill.style.width = '100%';
          secFill.style.background = 'var(--success)';
          secHint.textContent = 'Strong password';
        }
      }
      secNewPw.addEventListener('input', syncSecPw);
      syncSecPw();
    }

    // 14g. Directory Table (desktop) / Card Grid (tablet, reduced desktop, mobile)
    $all('[data-dir-switch]', mainEl).forEach(function (sw) {
      var key = sw.getAttribute('data-dir-switch') || 'default';
      var target = $('[data-dir-view="' + key + '"]', mainEl);
      var btns = $all('[data-view-mode]', sw);
      if (!target || !btns.length) return;

      var pill = $('.view-switch-pill', sw);
      if (!pill) {
        pill = document.createElement('span');
        pill.className = 'view-switch-pill';
        pill.setAttribute('aria-hidden', 'true');
        sw.insertBefore(pill, sw.firstChild);
      }
      sw.classList.add('has-pill');

      var storageKey = 'cairs_dir_view_' + key;
      var desktopMode = 'table';
      try {
        var raw = localStorage.getItem(storageKey);
        if (raw === 'grid' || raw === 'table') desktopMode = raw;
      } catch (_) {}

      var lastRect = null;
      function positionPill(animate) {
        if (sw.hidden) return;
        var active = $('.view-switch-btn.is-active', sw) || btns[0];
        if (!active || !active.offsetWidth || !active.offsetHeight) {
          pill.classList.remove('is-ready');
          lastRect = null;
          return;
        }
        var x = active.offsetLeft;
        var y = active.offsetTop;
        var w = active.offsetWidth;
        var h = active.offsetHeight;
        if (lastRect && lastRect.x === x && lastRect.y === y && lastRect.w === w && lastRect.h === h && pill.classList.contains('is-ready')) {
          return;
        }
        lastRect = { x: x, y: y, w: w, h: h };
        if (!animate || reduceMotion || !pill.classList.contains('is-ready')) {
          var prevTr = pill.style.transition;
          pill.style.transition = 'none';
          pill.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
          pill.style.width = w + 'px';
          pill.style.height = h + 'px';
          pill.offsetHeight;
          pill.style.transition = prevTr || '';
          pill.classList.add('is-ready');
        } else {
          pill.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
          pill.style.width = w + 'px';
          pill.style.height = h + 'px';
        }
      }

      function isCompactViewport() {
        var w = target.clientWidth || (mainEl ? mainEl.clientWidth : 0);
        return w > 0 ? w < 940 : window.innerWidth <= 1180;
      }

      var lastCompact = null;
      function syncView(animate, persistDesktop) {
        var compact = isCompactViewport();
        var activeMode = compact ? 'grid' : desktopMode;
        sw.hidden = compact;
        btns.forEach(function (b) {
          var on = b.getAttribute('data-view-mode') === activeMode;
          b.classList.toggle('is-active', on);
          b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        target.classList.toggle('is-card-grid', activeMode === 'grid');
        if (animate && !reduceMotion) {
          target.classList.remove('is-view-entering');
          void target.offsetWidth;
          target.classList.add('is-view-entering');
        }
        if (!compact) positionPill(animate || lastCompact === true);
        lastCompact = compact;
        if (persistDesktop && !compact) {
          try { localStorage.setItem(storageKey, desktopMode); } catch (_) {}
        }
      }

      btns.forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (isCompactViewport()) return;
          var mode = btn.getAttribute('data-view-mode') || 'table';
          if (mode === desktopMode && btn.classList.contains('is-active')) {
            positionPill(false);
            return;
          }
          desktopMode = mode === 'grid' ? 'grid' : 'table';
          syncView(true, true);
        });
      });

      if (window.ResizeObserver) {
        var ro = new ResizeObserver(function () {
          syncView(false, false);
          positionPill(false);
        });
        ro.observe(target);
        ro.observe(sw);
      } else {
        window.addEventListener('resize', function () {
          syncView(false, false);
          positionPill(false);
        });
      }
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(function () { positionPill(false); });
      }

      syncView(false, false);
      requestAnimationFrame(function () { positionPill(false); });
    });
  }


  /* 15. MOBILE AUTO-HIDING OVERLAY SCROLLBAR --------------------------- */
  function initMobileOverlayScrollbar() {
    if (!document.body) return;
    var thumb = $('.mobile-scroll-thumb');
    if (!thumb) {
      thumb = document.createElement('div');
      thumb.className = 'mobile-scroll-thumb';
      thumb.setAttribute('aria-hidden', 'true');
      document.body.appendChild(thumb);
    }
    var hideTimer = null;
    var rafPending = false;

    function syncThumb(show) {
      if (window.innerWidth > 820 || document.body.classList.contains('nav-open') || document.body.classList.contains('has-modal')) {
        thumb.classList.remove('is-visible');
        clearTimeout(hideTimer);
        return;
      }
      var docEl = document.documentElement;
      var vh = window.innerHeight || docEl.clientHeight || 0;
      var sh = Math.max(docEl.scrollHeight || 0, document.body.scrollHeight || 0);
      if (sh <= vh + 4) {
        thumb.classList.remove('is-visible');
        clearTimeout(hideTimer);
        return;
      }
      var topbar = $('.topbar') || $('.landing-nav');
      var topPad = 6;
      if (topbar) {
        var tbRect = topbar.getBoundingClientRect();
        if (tbRect.height > 0 && tbRect.bottom > 0) {
          topPad = Math.max(6, Math.round(tbRect.bottom + 4));
        }
      }
      var botPad = 6;
      var trackH = Math.max(40, vh - topPad - botPad);
      var thumbH = Math.min(trackH, Math.max(36, Math.round((vh / sh) * trackH)));
      var maxScroll = Math.max(1, sh - vh);
      var ratio = Math.min(1, Math.max(0, (window.scrollY || window.pageYOffset || 0) / maxScroll));
      var y = Math.round(topPad + ratio * (trackH - thumbH));

      thumb.style.height = thumbH + 'px';
      thumb.style.transform = 'translate3d(0,' + y + 'px,0)';
      if (show) {
        thumb.classList.add('is-visible');
        clearTimeout(hideTimer);
        hideTimer = setTimeout(function () {
          thumb.classList.remove('is-visible');
        }, 950);
      }
    }

    function scheduleSync(show) {
      if (rafPending) return;
      rafPending = true;
      requestAnimationFrame(function () {
        rafPending = false;
        syncThumb(show);
      });
    }

    window.addEventListener('scroll', function () { scheduleSync(true); }, { passive: true });
    window.addEventListener('resize', function () { scheduleSync(false); }, { passive: true });
    document.addEventListener('touchmove', function () { scheduleSync(true); }, { passive: true });
  }

  function initLandingNav() {
    function sync() {
      var nav = $('.landing-nav');
      if (!nav) return;
      var y = window.scrollY || window.pageYOffset || 0;
      nav.classList.toggle('is-scrolled', y > 8);
    }
    sync();
    if (!initLandingNav._bound) {
      initLandingNav._bound = true;
      window.addEventListener('scroll', sync, { passive: true });
    }
  }


  function togglePasswordField(inputEl, btnEl) {
    if (!inputEl || !btnEl) return;
    var show = inputEl.type === 'password';
    inputEl.type = show ? 'text' : 'password';
    btnEl.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    btnEl.setAttribute('aria-pressed', show ? 'true' : 'false');
    var svg = $('svg', btnEl);
    if (svg) {
      svg.innerHTML = show
        ? '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/>'
        : '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>';
    }
  }

  function initAuthForms() {
    var shell = $('.auth-shell');
    if (!shell) return;

    $all('[data-pw-eye]', shell).forEach(function (btn) {
      btn.addEventListener('click', function () {
        var target = document.getElementById(btn.getAttribute('data-pw-eye'));
        if (!target) return;
        togglePasswordField(target, btn);
        target.focus();
      });
    });

    var caps = document.getElementById('caps-warn');
    if (caps) {
      var updateCaps = function (ev) {
        caps.hidden = !(ev.getModifierState && ev.getModifierState('CapsLock'));
      };
      $all('input[type="password"]', shell).forEach(function (inp) {
        inp.addEventListener('keydown', updateCaps);
        inp.addEventListener('keyup', updateCaps);
        inp.addEventListener('blur', function () { caps.hidden = true; });
      });
    }

    var loginForm = document.getElementById('login-form');
    var loginBtn = document.getElementById('login-btn');
    if (loginForm && loginBtn) {
      loginForm.addEventListener('submit', function () {
        loginBtn.classList.add('is-loading');
        loginBtn.textContent = 'Logging in...';
      });
    }

    var regForm = document.getElementById('register-form');
    if (regForm) {
      var pw = document.getElementById('password');
      var cf = document.getElementById('confirm');
      var pwFill = document.getElementById('reg-pw-fill');
      var pwHint = document.getElementById('reg-pw-hint');
      var matchHint = document.getElementById('reg-match-hint');
      var regBtn = document.getElementById('register-btn');

      var syncStrength = function () {
        if (!pw || !pwFill || !pwHint) return;
        var val = pw.value || '';
        if (!val) {
          pwFill.style.width = '0%';
          pwFill.style.background = 'var(--primary)';
          pwHint.textContent = 'Minimum 6 characters; mix letters and numbers for strength';
          return;
        }
        var score = 0;
        if (val.length >= 6) score += 1;
        if (val.length >= 10) score += 1;
        if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score += 1;
        if (/[0-9]/.test(val)) score += 1;
        if (/[^A-Za-z0-9]/.test(val)) score += 1;

        if (val.length < 6) {
          pwFill.style.width = '20%';
          pwFill.style.background = 'var(--danger)';
          pwHint.textContent = 'Too short \u2014 add at least ' + (6 - val.length) + ' more character(s)';
        } else if (score <= 2) {
          pwFill.style.width = '48%';
          pwFill.style.background = 'var(--warning)';
          pwHint.textContent = 'Fair strength \u2014 try adding numbers or mixed case';
        } else if (score <= 3) {
          pwFill.style.width = '76%';
          pwFill.style.background = 'var(--primary-bright)';
          pwHint.textContent = 'Good password strength';
        } else {
          pwFill.style.width = '100%';
          pwFill.style.background = 'var(--success)';
          pwHint.textContent = 'Strong password';
        }
      };

      var syncMatch = function () {
        if (!pw || !cf || !matchHint) return;
        var a = pw.value || '';
        var b = cf.value || '';
        if (!b) {
          matchHint.hidden = true;
          matchHint.classList.remove('is-ok', 'is-bad');
          cf.setCustomValidity('');
          return;
        }
        var ok = a === b;
        matchHint.hidden = false;
        matchHint.classList.toggle('is-ok', ok);
        matchHint.classList.toggle('is-bad', !ok);
        cf.setCustomValidity(ok ? '' : 'Passwords do not match.');
        var msg = $('span', matchHint);
        var ic = $('svg', matchHint);
        if (msg) msg.textContent = ok ? 'Passwords match' : 'Passwords do not match';
        if (ic) {
          ic.innerHTML = ok
            ? '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>'
            : '<circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>';
        }
      };

      if (pw) {
        pw.addEventListener('input', function () {
          syncStrength();
          syncMatch();
        });
      }
      if (cf) {
        cf.addEventListener('input', syncMatch);
      }
      syncStrength();
      syncMatch();

      if (regBtn) {
        regForm.addEventListener('submit', function () {
          regBtn.classList.add('is-loading');
          regBtn.textContent = 'Creating account...';
        });
      }
    }
  }


  function initAvatarImageFallback() {
    document.addEventListener('error', function (ev) {
      var img = ev && ev.target;
      if (!img || img.tagName !== 'IMG') return;
      if (img.classList.contains('avatar-img')) {
        var av = img.closest('[data-user-avatar]');
        if (!av) return;
        var statusNode = $('.avatar-status', av);
        var styleId = av.getAttribute('data-avatar-style') || 'initials';
        if (!/^(initials|indigo|emerald|amber|rose)$/.test(styleId)) styleId = 'initials';
        var init = av.getAttribute('data-avatar-initials') || '';
        if (!init) {
          var words = String(img.alt || '').trim().split(/\s+/).filter(Boolean).slice(0, 2);
          init = words.map(function (w) { return w.charAt(0).toUpperCase(); }).join('') || '?';
        }
        av.classList.remove('av-has-img');
        ['av-style-initials', 'av-style-indigo', 'av-style-emerald', 'av-style-amber', 'av-style-rose',
         'av-style-shield', 'av-style-responder', 'av-style-rings', 'av-style-shapes', 'av-style-grid'].forEach(function (c) {
          av.classList.remove(c);
        });
        av.classList.add('av-style-' + styleId);
        av.textContent = '';
        var span = document.createElement('span');
        span.setAttribute('data-user-initials', '');
        span.textContent = init;
        av.appendChild(span);
        if (statusNode) av.appendChild(statusNode);
      } else if (img.classList.contains('pm-badge-img')) {
        var dot = img.parentElement;
        if (dot) {
          dot.classList.remove('av-has-img');
          dot.innerHTML = '<span data-user-initials>?</span>';
        }
      }
    }, true);
  }

  /* START ---------------------------------------------------------------- */
  initAvatarImageFallback();
  initTheme();
  initSidebar();
  initDropdowns();
  initRowMenus();
  initClock();
  initModals();
  initPage(false);
  initSidebarProfilePopover();
  initProfileModal();
  initNotificationPopover();
  initLivePoll();
  initSpaNavigation();
  initMobileOverlayScrollbar();
  initLandingNav();
  initAuthForms();
})();
