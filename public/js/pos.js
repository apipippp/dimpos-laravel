(function () {
  var D = window.DIMPOS;
  var $ = function (s) { return document.querySelector(s); };
  var $$ = function (s) { return Array.prototype.slice.call(document.querySelectorAll(s)); };
  var byId = {};
  D.menus.forEach(function (m) { byId[m.id] = m; });

  var drafts = Array.isArray(D.drafts) ? D.drafts.slice() : [];
  var activeDraftId = null;
  var cart = {};
  var order = [];
  var type = 'takeaway';
  var pay = 'cash';
  var activeCat = '';

  function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
  function ongkir(km) {
    km = Math.max(0, parseFloat(km) || 0);
    return km <= D.freeKm ? 0 : Math.ceil(km - D.freeKm) * D.rate;
  }
  function subtotal() { return order.reduce(function (s, id) { return s + (byId[id] ? byId[id].price * cart[id] : 0); }, 0); }
  function ship() { return type === 'delivery' ? ongkir($('#f_km').value) : 0; }
  function total() { return subtotal() + ship(); }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function notify(msg, kind, title) {
    if (typeof window.dimposNotify === 'function') return window.dimposNotify(msg, kind || 'ok', title || '');
    window.alert(msg);
    return Promise.resolve(true);
  }
  function ask(msg, title, okText) {
    if (typeof window.dimposConfirm === 'function') return window.dimposConfirm(msg, title, okText);
    return Promise.resolve(window.confirm(msg));
  }
  function closeSheets() {
    if (typeof window.dimposCloseSheets === 'function') window.dimposCloseSheets();
  }

  /* ---------- Filter menu ---------- */
  function filter() {
    var q = $('#q').value.trim().toLowerCase();
    var shown = 0;
    $$('.menu-card').forEach(function (c) {
      var ok = (!activeCat || c.dataset.cat === activeCat) && (!q || c.dataset.name.indexOf(q) > -1);
      c.hidden = !ok;
      if (ok) shown++;
    });
    var none = $('#noMatch');
    if (none) none.hidden = shown > 0;
  }
  $('#q').addEventListener('input', filter);
  $$('#cats .chip').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('#cats .chip').forEach(function (x) {
        x.classList.toggle('active', x === b);
        x.setAttribute('aria-pressed', x === b ? 'true' : 'false');
      });
      activeCat = b.dataset.cat;
      filter();
    });
  });

  /* ---------- Antrean draft Multi-Order ---------- */
  function renderDraftTabs() {
    var fresh = activeDraftId === null;
    $('#btnNewDraft').classList.toggle('active', fresh);
    $('#btnNewDraft').setAttribute('aria-pressed', fresh ? 'true' : 'false');
    var mobCnt = $('#mobileDraftCount');
    if (mobCnt) mobCnt.textContent = drafts.length;
    $('#draftTabs').innerHTML = drafts.map(function (d) {
      var isAct = activeDraftId === d.id;
      var label = esc(d.draft_label || d.code);
      var kind = d.order_type === 'delivery' ? 'Delivery' : 'Takeaway';
      return '<span class="draft-item">' +
        '<button type="button" class="draft-tab' + (isAct ? ' active' : '') + '" data-draft-id="' + d.id + '" aria-pressed="' + isAct + '">' +
        '<span>' + label + '</span>' +
        '<small>' + kind + ' · ' + d.item_count + ' item · ' + rp(d.total) + '</small>' +
        '</button>' +
        '<button type="button" class="draft-del" data-del-draft="' + d.id + '" title="Hapus draft" aria-label="Hapus draft ' + label + '">&times;</button>' +
        '</span>';
    }).join('');
  }

  function clearFormToFresh() {
    activeDraftId = null;
    cart = {};
    order = [];
    setOrderType('takeaway');
    setPayment('cash');
    ['#f_name', '#f_phone', '#f_address', '#f_pickup', '#f_paid', '#f_note'].forEach(function (s) { $(s).value = ''; });
    $('#f_km').value = 0;
    renderDraftTabs();
    render();
  }

  function loadDraft(draftId) {
    var d = drafts.find(function (x) { return x.id === draftId; });
    if (!d) return;
    activeDraftId = d.id;
    cart = {};
    order = [];
    (d.items || []).forEach(function (it) {
      if (byId[it.id] && it.qty > 0) {
        cart[it.id] = it.qty;
        order.push(it.id);
      }
    });
    setOrderType(d.order_type === 'delivery' ? 'delivery' : 'takeaway');
    setPayment(['cash', 'qris', 'transfer'].indexOf(d.payment_method) >= 0 ? d.payment_method : 'cash');
    $('#f_name').value = d.customer_name || '';
    $('#f_phone').value = d.customer_phone || '';
    $('#f_address').value = d.address || '';
    $('#f_km').value = d.distance_km || 0;
    $('#f_pickup').value = d.pickup_time || '';
    $('#f_paid').value = d.paid_amount > 0 ? d.paid_amount : '';
    $('#f_note').value = d.note || '';
    renderDraftTabs();
    render();
  }

  $('#btnNewDraft').addEventListener('click', function () {
    clearFormToFresh();
    document.body.classList.remove('drafts-open');
  });

  $('#draftTabs').addEventListener('click', function (ev) {
    var del = ev.target.closest('[data-del-draft]');
    if (del) {
      var delId = parseInt(del.dataset.delDraft, 10);
      ask('Hapus draft antrean ini?', 'Hapus Draft', 'Ya, Hapus').then(function (ok) {
        if (!ok) return;
        fetch(D.draftDeleteBase + '/' + delId, {
          method: 'DELETE',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': D.csrf }
        })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (!res.ok) throw new Error(res.error || 'Gagal menghapus draft');
            drafts = drafts.filter(function (x) { return x.id !== delId; });
            if (activeDraftId === delId) clearFormToFresh();
            else renderDraftTabs();
            notify('Draft antrean berhasil dihapus.', 'ok', 'Draft Dihapus');
          })
          .catch(function (err) { notify(err.message, 'err', 'Gagal Menghapus'); });
      });
      return;
    }

    var tab = ev.target.closest('[data-draft-id]');
    if (tab) {
      loadDraft(parseInt(tab.dataset.draftId, 10));
      document.body.classList.remove('drafts-open');
      if (window.innerWidth <= 920) {
        document.body.classList.add('order-open');
      }
    }
  });

  /* ---------- Keranjang ---------- */
  function add(id, d) {
    if (!byId[id]) return;
    if (!cart[id]) { cart[id] = 0; order.push(id); }
    cart[id] += d;
    if (cart[id] <= 0) {
      delete cart[id];
      order = order.filter(function (x) { return x !== id; });
    }
    render();
  }

  function toggleMenu(id) {
    if (!byId[id]) return;
    if (cart[id]) {
      delete cart[id];
      order = order.filter(function (x) { return x !== id; });
    } else {
      cart[id] = 1;
      order.push(id);
    }
    render();
  }

  $$('.menu-card').forEach(function (c) {
    c.addEventListener('click', function () {
      if (!c.disabled) toggleMenu(parseInt(c.dataset.id, 10));
    });
  });

  function render() {
    var box = $('#cart');
    if (!order.length) {
      box.innerHTML = '<p class="empty">Klik menu untuk menambahkan pesanan.</p>';
    } else {
      box.innerHTML = order.map(function (id) {
        var m = byId[id];
        return '<div class="line"><div class="ln"><b>' + esc(m.name) + '</b><small>' + rp(m.price) + '</small></div>' +
          '<div class="stepper"><button type="button" data-a="-" data-id="' + id + '" aria-label="Kurangi ' + esc(m.name) + '">−</button><input data-id="' + id + '" value="' + cart[id] + '" inputmode="numeric" aria-label="Jumlah ' + esc(m.name) + '"><button type="button" data-a="+" data-id="' + id + '" aria-label="Tambah ' + esc(m.name) + '">+</button></div>' +
          '<b class="lt">' + rp(m.price * cart[id]) + '</b></div>';
      }).join('');
    }

    $$('.menu-card').forEach(function (c) {
      var q = cart[c.dataset.id] || 0;
      var b = c.querySelector('.qty-badge');
      b.hidden = !q;
      b.textContent = q;
      c.classList.toggle('picked', q > 0);
      c.setAttribute('aria-pressed', q > 0 ? 'true' : 'false');
    });

    var sh = ship();
    $('#ongkirLbl').textContent = sh ? rp(sh) : 'Gratis';
    $('#tSub').textContent = rp(subtotal());
    $('#tShip').textContent = sh ? rp(sh) : 'Gratis';
    $('#tTotal').textContent = rp(total());

    var n = order.reduce(function (s, id) { return s + cart[id]; }, 0);
    $('#fab').hidden = !n;
    $('#fabN').textContent = n + ' item · lihat pesanan';
    $('#fabT').textContent = rp(total());
    var mobCart = $('#mobileCartCount');
    if (mobCart) mobCart.textContent = n;
    $('#btnDraft').disabled = !order.length;
    $('#btnDraft').textContent = activeDraftId ? 'Update Draft' : 'Simpan Draft';

    quick();
    change();
  }

  $('#cart').addEventListener('click', function (ev) {
    var b = ev.target.closest('button[data-a]');
    if (!b) return;
    add(parseInt(b.dataset.id, 10), b.dataset.a === '+' ? 1 : -1);
  });

  $('#cart').addEventListener('change', function (ev) {
    var i = ev.target;
    if (!i.dataset.id) return;
    var id = parseInt(i.dataset.id, 10);
    var v = Math.max(0, parseInt(i.value, 10) || 0);
    add(id, v - (cart[id] || 0));
  });

  /* ---------- Tipe pesanan (Takeaway / Delivery) ---------- */
  function setOrderType(newType) {
    type = newType;
    $$('#types button').forEach(function (x) {
      x.classList.toggle('active', x.dataset.type === type);
      x.setAttribute('aria-pressed', x.dataset.type === type ? 'true' : 'false');
    });
    $$('[data-show]').forEach(function (el) { el.hidden = el.dataset.show.split(' ').indexOf(type) < 0; });
  }

  $$('#types button').forEach(function (b) {
    b.addEventListener('click', function () {
      setOrderType(b.dataset.type);
      render();
    });
  });
  $('#f_km').addEventListener('input', render);

  /* ---------- Pembayaran (Cash / QRIS / Transfer) ---------- */
  function setPayment(newPay) {
    pay = newPay;
    $$('#pays button').forEach(function (x) {
      x.classList.toggle('active', x.dataset.pay === pay);
      x.setAttribute('aria-pressed', x.dataset.pay === pay ? 'true' : 'false');
    });
    $$('[data-pay-show]').forEach(function (el) { el.hidden = el.dataset.payShow !== pay; });
  }

  $$('#pays button').forEach(function (b) {
    b.addEventListener('click', function () {
      setPayment(b.dataset.pay);
      change();
    });
  });

  function quick() {
    var t = total(), opts = [];
    if (t > 0) {
      opts.push(t);
      [5000, 10000, 20000, 50000, 100000].forEach(function (n) {
        var v = Math.ceil(t / n) * n;
        if (opts.indexOf(v) < 0) opts.push(v);
      });
    }
    $('#quick').innerHTML = opts.slice(0, 5).map(function (v, i) {
      return '<button type="button" data-v="' + v + '">' + (i === 0 ? 'Uang pas' : rp(v)) + '</button>';
    }).join('');
  }

  $('#quick').addEventListener('click', function (ev) {
    var b = ev.target.closest('button');
    if (!b) return;
    $('#f_paid').value = b.dataset.v;
    change();
  });

  $('#f_paid').addEventListener('input', change);

  function change() {
    var t = total(), paid = parseInt($('#f_paid').value, 10) || 0, ch = paid - t;
    var lbl = $('#changeLbl');
    lbl.textContent = pay !== 'cash' ? '-' : (paid ? (ch >= 0 ? rp(ch) : 'Kurang ' + rp(-ch)) : 'Rp 0');
    lbl.classList.toggle('neg', pay === 'cash' && paid > 0 && ch < 0);
    $('#btnPay').disabled = !order.length || (pay === 'cash' && paid < t);
  }

  function buildPayload() {
    return {
      draft_id: activeDraftId,
      order_type: type,
      payment_method: pay,
      customer_name: $('#f_name').value,
      customer_phone: $('#f_phone').value,
      address: $('#f_address').value,
      distance_km: parseFloat($('#f_km').value) || 0,
      pickup_time: $('#f_pickup').value || null,
      paid_amount: pay === 'cash' ? (parseInt($('#f_paid').value, 10) || 0) : total(),
      note: $('#f_note').value,
      items: order.map(function (id) { return { id: id, qty: cart[id] }; })
    };
  }

  /* ---------- Simpan draft ---------- */
  $('#btnDraft').addEventListener('click', function () {
    var btn = this;
    var wasUpdate = activeDraftId !== null;
    btn.disabled = true;
    btn.textContent = 'Menyimpan…';
    fetch(D.draftUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': D.csrf },
      body: JSON.stringify(buildPayload())
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) {
          var firstErr = res.errors ? Object.values(res.errors)[0][0] : (res.error || res.message || 'Gagal menyimpan draft');
          throw new Error(firstErr);
        }
        var saved = res.draft;
        var idx = drafts.findIndex(function (x) { return x.id === saved.id; });
        if (idx >= 0) drafts[idx] = saved;
        else drafts.unshift(saved);
        clearFormToFresh();
        closeSheets();
        notify(
          (wasUpdate ? 'Draft diperbarui: ' : 'Pesanan disimpan ke antrean: ') + (saved.draft_label || saved.code),
          'ok',
          wasUpdate ? 'Draft Diperbarui' : 'Draft Tersimpan'
        );
      })
      .catch(function (err) {
        notify(err.message, 'err', 'Gagal Menyimpan Draft');
        render();
      });
  });

  /* ---------- Reset ---------- */
  $('#btnReset').addEventListener('click', function () {
    if (!order.length) {
      clearFormToFresh();
      return;
    }
    ask('Kosongkan form pesanan saat ini?', 'Reset Pesanan', 'Ya, Kosongkan').then(function (ok) {
      if (!ok) return;
      clearFormToFresh();
      notify('Form pesanan berhasil dikosongkan.', 'ok', 'Reset Berhasil');
    });
  });

  /* ---------- Bayar & Print ---------- */
  $('#btnPay').addEventListener('click', function () {
    var btn = this;
    if (type === 'delivery' && !$('#f_address').value.trim()) {
      notify('Alamat pengiriman wajib diisi untuk Delivery.', 'err', 'Alamat Belum Diisi').then(function () {
        $('#f_address').focus();
      });
      return;
    }
    btn.disabled = true;
    btn.textContent = 'Menyimpan…';
    fetch(D.orderUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': D.csrf },
      body: JSON.stringify(buildPayload())
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) {
          var firstErr = res.errors ? Object.values(res.errors)[0][0] : (res.error || res.message || 'Gagal menyimpan transaksi');
          throw new Error(firstErr);
        }
        location.href = res.receipt_url;
      })
      .catch(function (err) {
        notify(err.message, 'err', 'Transaksi Gagal');
        btn.disabled = false;
        btn.textContent = 'Bayar & Print';
      });
  });

  renderDraftTabs();
  render();
})();
