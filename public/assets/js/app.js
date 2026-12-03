/* Pustaka Emas — progressive enhancement only. */
(function () {
  'use strict';

  var body = document.body;
  var overlay = document.querySelector('[data-sidebar-overlay]');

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
