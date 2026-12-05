/* Pustaka Emas — progressive enhancement only. */
(function () {
  'use strict';

  var body = document.body;
  var overlay = document.querySelector('[data-sidebar-overlay]');
  var introOverlay = document.querySelector('[data-intro-overlay]');
  var scrollRevealStarted = false;

  function initScrollReveal() {
    if (scrollRevealStarted) return;
    scrollRevealStarted = true;
    body.classList.add('has-scroll-reveal');
    var revealItems = document.querySelectorAll('[data-scroll-reveal]');
    if (!revealItems.length) return;

    if (!('IntersectionObserver' in window)) {
      revealItems.forEach(function (item) { item.classList.add('is-visible'); });
      return;
    }

    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        entry.target.classList.toggle('is-visible', entry.isIntersecting);
      });
    }, { threshold: 0.2 });
    revealItems.forEach(function (item) { observer.observe(item); });
    document.addEventListener('focusin', function (event) {
      var focusedReveal = event.target.closest('[data-scroll-reveal]');
      if (focusedReveal) focusedReveal.classList.add('is-visible');
    });
  }

  function startIntro() {
    if (!introOverlay) {
      initScrollReveal();
      return;
    }

    var introSeen = false;
    try { introSeen = window.sessionStorage.getItem('pustaka-intro-seen') === '1'; } catch (e) { /* storage may be unavailable */ }
    if (introSeen) {
      initScrollReveal();
      return;
    }
    try { window.sessionStorage.setItem('pustaka-intro-seen', '1'); } catch (e) { /* storage may be unavailable */ }

    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var readTime = function (key, fallback) {
      var value = Number.parseInt(introOverlay.getAttribute('data-' + key), 10);
      return Number.isFinite(value) && value >= 0 ? value : fallback;
    };
    var initialDelay = readTime('initial-delay', 150);
    var stagger = readTime('stagger', 140);
    var lineDuration = readTime('line-duration', 650);
    var underlineAt = reducedMotion ? 150 : readTime('underline-at', 1400);
    var underlineDuration = reducedMotion ? 150 : readTime('underline-duration', 700);
    var exitDelay = reducedMotion ? 300 : readTime('exit-delay', 1000);
    var exitDuration = reducedMotion ? 150 : readTime('exit-duration', 500);
    var originalOverflow = body.style.overflow;
    var finished = false;
    var leaving = false;
    var timers = [];
    var navItems = Array.prototype.map.call(document.querySelectorAll('[data-intro-nav]'), function (item) {
      return {
        item: item,
        inert: item.hasAttribute('inert'),
        ariaHidden: item.getAttribute('aria-hidden'),
      };
    });
    var lines = introOverlay.querySelectorAll('.intro-line');
    var underline = introOverlay.querySelector('.intro-underline');

    function later(callback, delay) {
      timers.push(window.setTimeout(callback, delay));
    }

    function restoreNavigation() {
      navItems.forEach(function (state) {
        if (state.inert) state.item.setAttribute('inert', '');
        else state.item.removeAttribute('inert');
        if (state.ariaHidden === null) state.item.removeAttribute('aria-hidden');
        else state.item.setAttribute('aria-hidden', state.ariaHidden);
      });
    }

    function completeIntro() {
      if (finished) return;
      finished = true;
      timers.forEach(function (timer) { window.clearTimeout(timer); });
      document.removeEventListener('visibilitychange', onVisibilityChange);
      introOverlay.hidden = true;
      body.style.overflow = originalOverflow;
      restoreNavigation();
      body.classList.remove('intro-active', 'intro-booting');
      body.classList.add('intro-finished');
      initScrollReveal();
    }

    function onVisibilityChange() {
      if (document.visibilityState === 'visible') completeIntro();
    }

    body.classList.add('intro-booting', 'intro-active');
    body.style.overflow = 'hidden';
    navItems.forEach(function (state) {
      state.item.setAttribute('inert', '');
      state.item.setAttribute('aria-hidden', 'true');
    });
    introOverlay.hidden = false;
    introOverlay.style.transitionDuration = exitDuration + 'ms';
    lines.forEach(function (line, index) {
      line.style.animationDelay = (initialDelay + index * stagger) + 'ms';
      line.style.animationDuration = lineDuration + 'ms';
    });
    if (underline) underline.style.transitionDuration = underlineDuration + 'ms';
    window.requestAnimationFrame(function () { introOverlay.classList.add('is-playing'); });
    document.addEventListener('visibilitychange', onVisibilityChange);

    later(function () {
      if (underline) underline.classList.add('is-visible');
    }, underlineAt);
    later(function () {
      if (finished || leaving) return;
      leaving = true;
      introOverlay.classList.add('is-leaving');
      later(completeIntro, exitDuration);
    }, underlineAt + exitDelay);
  }

  startIntro();

  function openSidebar() {
    body.classList.add('sidebar-open');
    if (overlay) overlay.classList.add('is-visible');
  }
  function closeSidebar() {
    body.classList.remove('sidebar-open');
    if (overlay) overlay.classList.remove('is-visible');
  }

  document.querySelectorAll('[data-sidebar-open]').forEach(function (el) {
    el.addEventListener('click', openSidebar);
  });
  document.querySelectorAll('[data-sidebar-close]').forEach(function (el) {
    el.addEventListener('click', closeSidebar);
  });
  if (overlay) overlay.addEventListener('click', closeSidebar);

  var collapseBtn = document.querySelector('[data-sidebar-collapse]');
  try {
    if (localStorage.getItem('pustaka-sidebar') === 'collapsed') {
      body.classList.add('sidebar-collapsed');
    }
  } catch (e) { /* storage may be unavailable */ }

  if (collapseBtn) {
    collapseBtn.addEventListener('click', function () {
      var collapsed = body.classList.toggle('sidebar-collapsed');
      try { localStorage.setItem('pustaka-sidebar', collapsed ? 'collapsed' : 'open'); } catch (e) { /* noop */ }
    });
  }

  /* Dropdowns */
  function closeDropdowns(except) {
    document.querySelectorAll('[data-dropdown-root].is-open').forEach(function (root) {
      if (root !== except) {
        root.classList.remove('is-open');
        var t = root.querySelector('[data-dropdown-toggle]');
        if (t) t.setAttribute('aria-expanded', 'false');
      }
    });
  }

  document.querySelectorAll('[data-dropdown-root]').forEach(function (root) {
    var toggle = root.querySelector('[data-dropdown-toggle]');
    if (!toggle) return;
    toggle.addEventListener('click', function (event) {
      event.stopPropagation();
      closeDropdowns(root);
      var open = root.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });

  document.addEventListener('click', function (event) {
    if (!event.target.closest('[data-dropdown-root]')) closeDropdowns(null);
  });

  /* Password visibility */
  document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
      var id = button.getAttribute('data-password-toggle');
      var input = id ? document.getElementById(id) : null;
      if (!input) return;
      var wrapper = button.closest('.password-field');
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      if (wrapper) wrapper.classList.toggle('is-visible', show);
      button.setAttribute('aria-pressed', show ? 'true' : 'false');
      button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      input.focus();
    });
  });

  /* Password strength: each satisfied rule drops a block into the stack. */
  var strength = document.querySelector('[data-password-strength]');
  var strengthInput = document.getElementById('password');
  if (strength && strengthInput) {
    var strengthBlocks = Array.prototype.slice.call(strength.querySelectorAll('.password-block'));
    var strengthLabel = strength.querySelector('[data-strength-label]');
    var strengthGraphic = strength.querySelector('[data-strength-blocks]');
    var passwordRules = Array.prototype.slice.call(strength.querySelectorAll('[data-password-rule]'));
    var previousChecks = [];

    function updatePasswordStrength() {
      var value = strengthInput.value;
      var checks = [
        Array.from(value).length >= 8,
        /[a-z]/.test(value),
        /[A-Z]/.test(value),
        /[0-9]/.test(value),
        /[^a-zA-Z0-9]/.test(value)
      ];
      var types = checks.slice(1).filter(Boolean).length;
      var strong = checks[0] && types >= 3;
      var score = checks.filter(Boolean).length;
      var state = value.length === 0 ? 'empty' : (strong ? 'strong' : (score >= 3 ? 'medium' : 'weak'));
      var labels = { empty: 'Belum diisi', weak: 'Lemah', medium: 'Hampir kuat', strong: 'Kuat' };

      strength.classList.remove('is-empty', 'is-weak', 'is-medium', 'is-strong');
      strength.classList.add('is-' + state);
      strengthLabel.textContent = labels[state];
      strengthGraphic.setAttribute('aria-label', 'Kekuatan password: ' + labels[state]);
      strengthBlocks.forEach(function (block, index) {
        var filled = checks[index];
        if (filled && !previousChecks[index]) {
          block.classList.remove('is-dropping');
          void block.offsetWidth;
          block.classList.add('is-dropping');
        } else if (!filled) {
          block.classList.remove('is-dropping');
        }
        block.classList.toggle('is-filled', filled);
      });
      passwordRules.forEach(function (rule) {
        var index = { length: 0, lower: 1, upper: 2, number: 3, symbol: 4 }[rule.getAttribute('data-password-rule')];
        rule.classList.toggle('is-met', checks[index]);
      });
      previousChecks = checks;
    }

    strengthInput.addEventListener('input', updatePasswordStrength);
    updatePasswordStrength();
  }

  /* Fade auth pages in and out during local navigation and form submits. */
  var authBody = document.body.classList.contains('auth-body');
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (authBody && !reduceMotion) {
    document.addEventListener('click', function (event) {
      var link = event.target.closest('a[href]');
      if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      if (link.target || link.hasAttribute('download')) return;
      var destination = new URL(link.href, window.location.href);
      if (destination.origin !== window.location.origin || destination.href === window.location.href) return;
      event.preventDefault();
      document.body.classList.add('auth-is-leaving');
      window.setTimeout(function () { window.location.assign(destination.href); }, 160);
    });

    document.querySelectorAll('form.auth-form').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        if (form.dataset.authNavigating === '1') return;
        event.preventDefault();
        form.dataset.authNavigating = '1';
        document.body.classList.add('auth-is-leaving');
        window.setTimeout(function () { HTMLFormElement.prototype.submit.call(form); }, 160);
      });
    });
  }

  /* Dismiss flash */
  document.querySelectorAll('[data-dismiss-flash]').forEach(function (button) {
    button.addEventListener('click', function () {
      var flash = button.closest('.flash');
      if (!flash) return;
      flash.style.opacity = '0';
      flash.style.transform = 'translateY(-4px)';
      window.setTimeout(function () { flash.remove(); }, 180);
    });
  });

  /* Confirm modal for destructive / irreversible actions */
  var modal = document.querySelector('[data-confirm-modal]');
  var pendingForm = null;
  var confirmText = modal ? modal.querySelector('[data-confirm-text]') : null;
  var confirmOk = modal ? modal.querySelector('[data-confirm-ok]') : null;
  var confirmCancel = modal ? modal.querySelector('[data-confirm-cancel]') : null;

  function closeConfirm() {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    body.classList.remove('modal-open');
    if (pendingForm) {
      var active = pendingForm.querySelector('button');
      if (active) active.disabled = false;
    }
    pendingForm = null;
  }

  document.addEventListener('submit', function (event) {
    var form = event.target.closest('form[data-confirm]');
    if (!form || !modal) return;
    if (form.getAttribute('data-confirmed') === '1') return;
    event.preventDefault();
    pendingForm = form;
    if (confirmText) confirmText.textContent = form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan?';
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    body.classList.add('modal-open');
    if (confirmOk) confirmOk.focus();
  });

  if (confirmOk) {
    confirmOk.addEventListener('click', function () {
      if (!pendingForm) return closeConfirm();
      var form = pendingForm;
      form.setAttribute('data-confirmed', '1');
      closeConfirm();
      form.submit();
    });
  }
  if (confirmCancel) confirmCancel.addEventListener('click', closeConfirm);
  if (modal) {
    modal.addEventListener('click', function (event) {
      if (event.target === modal) closeConfirm();
    });
  }

  /* Submit loading feedback */
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || !form.matches('form')) return;
    if (form.matches('form[data-confirm]') && form.getAttribute('data-confirmed') !== '1') return;
    var button = form.querySelector('button[type="submit"], button:not([type])');
    if (!button || button.disabled || button.classList.contains('is-loading')) return;
    button.classList.add('is-loading');
    window.setTimeout(function () {
      if (document.body.contains(button)) button.disabled = true;
    }, 0);
  });

  /* Loan status filter (client-side presentation only) */
  var loanRows = document.querySelectorAll('[data-loan-row]');
  if (loanRows.length) {
    var filterButtons = document.querySelectorAll('[data-loan-filter]');
    var filterEmpty = document.querySelector('[data-loan-filter-empty]');
    filterButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        var filter = button.getAttribute('data-loan-filter') || 'all';
        filterButtons.forEach(function (b) {
          b.classList.toggle('is-active', b === button);
          b.setAttribute('aria-pressed', b === button ? 'true' : 'false');
        });
        var visible = 0;
        loanRows.forEach(function (row) {
          var show = filter === 'all' || row.getAttribute('data-status') === filter;
          row.hidden = !show;
          if (show) visible++;
        });
        if (filterEmpty) filterEmpty.hidden = visible !== 0;
      });
    });
  }

  /* Cover preview */
  var coverInput = document.querySelector('[data-cover-input]');
  var coverPreview = document.querySelector('[data-cover-preview]');
  if (coverInput && coverPreview) {
    coverInput.addEventListener('change', function () {
      var file = coverInput.files && coverInput.files[0];
      if (!file) return;
      var url = URL.createObjectURL(file);
      var image = coverPreview.querySelector('img');
      if (!image) {
        coverPreview.classList.remove('cover-preview--empty');
        coverPreview.innerHTML = '';
        image = document.createElement('img');
        coverPreview.appendChild(image);
      }
      image.src = url;
      image.alt = 'Pratinjau sampul';
    });
  }

  /* Keyboard: / focuses search, Escape closes overlays */
  document.addEventListener('keydown', function (event) {
    var tag = (event.target && event.target.tagName || '').toLowerCase();
    var typing = tag === 'input' || tag === 'textarea' || tag === 'select' || event.target.isContentEditable;
    if (event.key === '/' && !typing) {
      var search = document.querySelector('[data-global-search]');
      if (search) {
        event.preventDefault();
        search.focus();
      }
    }
    if (event.key === 'Escape') {
      closeSidebar();
      closeDropdowns(null);
      if (modal && modal.classList.contains('is-open')) closeConfirm();
    }
  });

  /* Mark current year in footer if needed */
  document.querySelectorAll('[data-current-year]').forEach(function (el) {
    el.textContent = String(new Date().getFullYear());
  });
})();
