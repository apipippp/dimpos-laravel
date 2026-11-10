(function () {
  var D = window.DIMPOS;
  var $ = function (s) { return document.querySelector(s); };
  var $$ = function (s) { return Array.prototype.slice.call(document.querySelectorAll(s)); };
  var byId = {};
  D.menus.forEach(function (m) { byId[m.id] = m; });

  var cart = {};
  var order = [];
  var activeCat = '';

  function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
  function subtotal() { return order.reduce(function (s, id) { return s + byId[id].price * cart[id]; }, 0); }
  function total() { return subtotal(); }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  function filter() {
    var q = $('#q').value.trim().toLowerCase();
    $$('.menu-card').forEach(function (c) {
      var ok = (!activeCat || c.dataset.cat === activeCat) && (!q || c.dataset.name.indexOf(q) > -1);
      c.style.display = ok ? '' : 'none';
    });
  }
  $('#q').addEventListener('input', filter);
  $$('#cats .chip').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('#cats .chip').forEach(function (x) { x.classList.remove('active'); });
      b.classList.add('active');
      activeCat = b.dataset.cat;
      filter();
    });
  });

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

  $$('.menu-card').forEach(function (c) {
    c.addEventListener('click', function () {
      if (!c.disabled) add(parseInt(c.dataset.id, 10), 1);
    });
  });

  function render() {
    var box = $('#cart');
    if (!order.length) {
      box.innerHTML = '<p class="empty">Klik menu untuk menambahkan pesanan Takeaway.</p>';
    } else {
      box.innerHTML = order.map(function (id) {
        var m = byId[id];
        return '<div class="line"><div class="ln"><b>' + esc(m.name) + '</b><small>' + rp(m.price) + '</small></div>' +
          '<div class="stepper"><button type="button" data-a="-" data-id="' + id + '">−</button><input data-id="' + id + '" value="' + cart[id] + '" inputmode="numeric"><button type="button" data-a="+" data-id="' + id + '">+</button></div>' +
          '<b class="lt">' + rp(m.price * cart[id]) + '</b></div>';
      }).join('');
    }

    $$('.menu-card').forEach(function (c) {
      var q = cart[c.dataset.id] || 0;
      var b = c.querySelector('.qty-badge');
      b.hidden = !q;
      b.textContent = q;
      c.classList.toggle('picked', q > 0);
    });

    $('#tSub').textContent = rp(subtotal());
    $('#tTotal').textContent = rp(total());
    var n = order.reduce(function (s, id) { return s + cart[id]; }, 0);
    $('#fab').hidden = !n;
    $('#fabN').textContent = n + ' item · lihat pesanan';
    $('#fabT').textContent = rp(total());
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
    lbl.textContent = paid ? (ch >= 0 ? rp(ch) : 'Kurang ' + rp(-ch)) : 'Rp 0';
    lbl.classList.toggle('neg', paid > 0 && ch < 0);
    $('#btnPay').disabled = !order.length || paid < t;
  }

  $('#btnReset').addEventListener('click', function () {
    if (order.length && !confirm('Kosongkan pesanan ini?')) return;
    cart = {};
    order = [];
    ['#f_name', '#f_phone', '#f_pickup', '#f_paid', '#f_note'].forEach(function (s) { $(s).value = ''; });
    render();
  });

  $('#btnPay').addEventListener('click', function () {
    var btn = this;
    btn.disabled = true;
    btn.textContent = 'Menyimpan…';
    var body = {
      order_type: 'takeaway',
      payment_method: 'cash',
      customer_name: $('#f_name').value,
      customer_phone: $('#f_phone').value,
      pickup_time: $('#f_pickup').value || null,
      paid_amount: parseInt($('#f_paid').value, 10) || 0,
      note: $('#f_note').value,
      items: order.map(function (id) { return { id: id, qty: cart[id] }; })
    };
    fetch(D.orderUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': D.csrf
      },
      body: JSON.stringify(body)
    })
      .then(function (r) { return r.json().then(function (data) { return { status: r.status, data: data }; }); })
      .then(function (res) {
        if (!res.data.ok) {
          var firstErr = res.data.errors ? Object.values(res.data.errors)[0][0] : (res.data.error || res.data.message || 'Gagal menyimpan');
          throw new Error(firstErr);
        }
        location.href = res.data.receipt_url;
      })
      .catch(function (err) {
        alert(err.message);
        btn.disabled = false;
        btn.textContent = 'Bayar & Print';
      });
  });

  render();
})();
