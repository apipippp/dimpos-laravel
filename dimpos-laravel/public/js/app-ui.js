/* DimPOS Shared UI: Global Pop-up Notifications, Confirm Modal, Mobile Sheets & Clock */
(function () {
  var overlay = document.getElementById('appPopup');
  var box = document.getElementById('appPopupBox');
  var iconEl = document.getElementById('appPopupIcon');
  var titleEl = document.getElementById('appPopupTitle');
  var msgEl = document.getElementById('appPopupMsg');
  var okBtn = document.getElementById('appPopupOk');
  var cancelBtn = document.getElementById('appPopupCancel');

  var resolver = null;

  var ICONS = {
    ok: '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>',
    err: '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>',
    confirm: '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3M12 17h.01"/></svg>'
  };

  function closePopup(result) {
    if (!overlay) return;
    overlay.hidden = true;
    document.body.classList.remove('popup-open');
    if (resolver) {
      var fn = resolver;
      resolver = null;
      fn(result);
    }
  }

  function openPopup(opts) {
    if (!overlay) {
      if (opts.isConfirm) return Promise.resolve(window.confirm(opts.message));
      window.alert(opts.message);
      return Promise.resolve(true);
    }
    var type = opts.type || 'ok';
    iconEl.className = 'popup-icon popup-icon-' + type;
    iconEl.innerHTML = ICONS[type] || ICONS.ok;
    titleEl.textContent = opts.title || (type === 'err' ? 'Perhatian' : (type === 'confirm' ? 'Konfirmasi' : 'Berhasil'));
    msgEl.textContent = opts.message || '';
    okBtn.textContent = opts.okText || (opts.isConfirm ? 'Ya, Lanjutkan' : 'OK');
    okBtn.className = 'btn ' + (type === 'err' ? 'btn-danger' : 'btn-primary');
    cancelBtn.hidden = !opts.isConfirm;
    overlay.hidden = false;
    document.body.classList.add('popup-open');
    setTimeout(function () { okBtn.focus(); }, 20);
    return new Promise(function (resolve) { resolver = resolve; });
  }

  window.dimposNotify = function (message, type, title) {
    return openPopup({ message: message, type: type || 'ok', title: title || '', isConfirm: false });
  };

  window.dimposConfirm = function (message, title, okText) {
    return openPopup({ message: message, type: 'confirm', title: title || 'Konfirmasi', okText: okText || 'Ya, Lanjutkan', isConfirm: true });
  };

  var SHEET_CLASSES = ['more-open', 'order-open', 'drafts-open', 'filter-open', 'cat-open'];

  function closeAllSheets() {
    SHEET_CLASSES.forEach(function (c) { document.body.classList.remove(c); });
  }
  window.dimposCloseSheets = closeAllSheets;

  if (overlay) {
    okBtn.addEventListener('click', function () { closePopup(true); });
    cancelBtn.addEventListener('click', function () { closePopup(false); });
    overlay.addEventListener('click', function (ev) {
      if (ev.target === overlay) closePopup(false);
    });

    // Auto-show server flash message as pop-up
    var flashMsg = overlay.dataset.flashMsg;
    var flashType = overlay.dataset.flashType || 'ok';
    if (flashMsg) {
      window.dimposNotify(flashMsg, flashType);
    }
  }

  // Intercept declarative form confirmations: <form data-confirm="...">
  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    if (!form || !form.dataset || !form.dataset.confirm || form.dataset.confirmed === '1') return;
    ev.preventDefault();
    window.dimposConfirm(form.dataset.confirm, form.dataset.confirmTitle || 'Konfirmasi').then(function (ok) {
      if (ok) {
        form.dataset.confirmed = '1';
        form.submit();
      }
    });
  });

  // Intercept status select cancel confirmation: <select data-confirm-value="batal" data-confirm-msg="...">
  document.addEventListener('change', function (ev) {
    var sel = ev.target;
    if (!sel || !sel.dataset || !sel.dataset.confirmValue) return;
    var targetVal = sel.dataset.confirmValue;
    var prevVal = sel.dataset.prev || sel.value;
    if (sel.value === targetVal) {
      window.dimposConfirm(sel.dataset.confirmMsg || 'Lanjutkan perubahan ini?', 'Batalkan Transaksi', 'Ya, Batalkan').then(function (ok) {
        if (ok) {
          sel.form.submit();
        } else {
          sel.value = prevVal;
        }
      });
    } else {
      sel.form.submit();
    }
  });

  // Generic mobile pop-up sheet triggers: data-open-sheet="className" / data-close-sheet
  document.addEventListener('click', function (ev) {
    var opener = ev.target.closest('[data-open-sheet]');
    if (opener) {
      var cls = opener.dataset.openSheet;
      var wasOpen = document.body.classList.contains(cls);
      closeAllSheets();
      if (!wasOpen) document.body.classList.add(cls);
      return;
    }
    var closer = ev.target.closest('[data-close-sheet]');
    if (closer) {
      var cls2 = closer.dataset.closeSheet;
      if (cls2) document.body.classList.remove(cls2);
      else closeAllSheets();
    }
  });

  document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape') return;
    if (overlay && !overlay.hidden) {
      closePopup(false);
      return;
    }
    closeAllSheets();
  });

  // Live clock
  var c = document.getElementById('clock');
  if (c) {
    var tick = function () {
      var d = new Date();
      c.textContent = d.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short' }) +
        ' · ' + d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    };
    tick();
    setInterval(tick, 15000);
  }
})();
