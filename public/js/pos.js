/* 3D Café POS — cashier logic, offline queue, sticker printing */
(function () {
  'use strict';
  const $ = (s, p = document) => p.querySelector(s);
  const $$ = (s, p = document) => Array.from(p.querySelectorAll(s));
  const money = n => '₱' + (Number(n) || 0).toFixed(2);
  const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;
  const uid = () => (crypto.randomUUID ? crypto.randomUUID() : ('u' + Date.now() + Math.random().toString(36).slice(2)));

  let state = {
    products: [], categories: [], activeCat: 'all',
    cart: [], note: '', payment: 'cash', tendered: 0, discount: 0,
    pending: [], synced: [], printer: null, menuVersion: 0,
  };

  const printer = new window.PosPrinter.PrinterManager();

  /* ---------- IndexedDB ---------- */
  let dbp = null;
  function db() {
    if (dbp) return dbp;
    dbp = new Promise((resolve, reject) => {
      const r = indexedDB.open('pos3d', 2);
      r.onupgradeneeded = () => {
        const d = r.result;
        if (!d.objectStoreNames.contains('queue')) d.createObjectStore('queue', { keyPath: 'uuid' });
        if (!d.objectStoreNames.contains('orders')) d.createObjectStore('orders', { keyPath: 'uuid' });
        if (!d.objectStoreNames.contains('menu')) d.createObjectStore('menu', { keyPath: 'key' });
      };
      r.onsuccess = () => resolve(r.result);
      r.onerror = () => reject(r.error);
    });
    return dbp;
  }
  const tx = (store, mode = 'readonly') => db().then(d => d.transaction(store, mode).objectStore(store));
  const put = (store, obj) => tx(store, 'readwrite').then(s => new Promise((res, rej) => { const r = s.put(obj); r.onsuccess = () => res(r.result); r.onerror = () => rej(r.error); }));
  const getAll = store => tx(store).then(s => new Promise((res, rej) => { const r = s.getAll(); r.onsuccess = () => res(r.result); r.onerror = () => rej(r.error); }));
  const getOne = (store, key) => tx(store).then(s => new Promise((res, rej) => { const r = s.get(key); r.onsuccess = () => res(r.result); r.onerror = () => rej(r.error); }));
  const del = (store, key) => tx(store, 'readwrite').then(s => new Promise((res, rej) => { const r = s.delete(key); r.onsuccess = () => res(); r.onerror = () => rej(r.error); }));

  /* ---------- Menu ---------- */
  async function loadMenu() {
    try {
      const r = await fetch('/api/pos/bootstrap?_=' + Date.now());
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      state.products = d.products || [];
      state.categories = d.categories || [];
      await put('menu', { key: 'products', data: state.products, ts: Date.now() });
      await put('menu', { key: 'categories', data: state.categories, ts: Date.now() });
      renderMenu();
    } catch (e) {
      // offline: use cached menu
      const p = await getOne('menu', 'products');
      const c = await getOne('menu', 'categories');
      state.products = p?.data || [];
      state.categories = c?.data || [];
      renderMenu();
      notice('Offline — using cached menu.', true);
    }
  }

  function renderMenu() {
    const q = ($('#search')?.value || '').toLowerCase();
    const items = state.products.filter(p =>
      (state.activeCat === 'all' || p.category_id == state.activeCat) &&
      (!q || p.name.toLowerCase().includes(q))
    );
    const wrap = $('#products');
    if (!items.length) { wrap.innerHTML = '<p class="muted">No products.</p>'; return; }
    wrap.innerHTML = items.map(p => {
      const price = (p.sizes && p.sizes[0]) ? p.sizes[0].price : (p.price ?? 0);
      return `<div class="product" data-id="${p.id}"><b>${p.name}</b>${money(price)}</div>`;
    }).join('');
    $$('.product', wrap).forEach(el => el.addEventListener('click', () => openCustom(Number(el.dataset.id))));
  }

  function renderCategories() {
    const cats = [{ id: 'all', name: 'All' }, ...state.categories];
    $('#categories').innerHTML = cats.map(c =>
      `<span class="chip ${c.id == state.activeCat ? 'active' : ''}" data-id="${c.id}">${c.name}</span>`
    ).join('');
    $$('.chip', $('#categories')).forEach(el => el.addEventListener('click', () => {
      state.activeCat = el.dataset.id; renderCategories(); renderMenu();
    }));
  }

  /* ---------- Customization modal ---------- */
  let customProduct = null;
  function openCustom(productId) {
    customProduct = state.products.find(p => p.id === productId);
    if (!customProduct) return;
    $('#customTitle').textContent = customProduct.name;
    const sizes = customProduct.sizes || [];
    $('#customSizes').innerHTML = sizes.length
      ? sizes.map((s, i) => `<label><input type="radio" name="csize" value="${s.id}" data-label="${s.label}" data-price="${s.price}" ${i === 0 ? 'checked' : ''}> ${s.label} <span class="muted">${money(s.price)}</span></label>`).join('')
      : '<p class="muted">No sizes configured.</p>';
    const addons = (customProduct.modifiers || []).filter(m => m.kind === 'addon');
    $('#customAddons').innerHTML = addons.length
      ? addons.map(a => `<label><input type="checkbox" class="caddon" value="${a.id}" data-name="${a.name}" data-price="${a.price}"> ${a.name} <span class="muted">+${money(a.price)}</span></label>`).join('')
      : '<p class="muted">No add-ons.</p>';
    $('#customSugar').value = ''; $('#customIce').value = ''; $('#customNotes').value = '';
    $('#customModal').classList.remove('hidden');
  }
  function closeCustom() { $('#customModal').classList.add('hidden'); customProduct = null; }

  function addToCart() {
    if (!customProduct) return;
    const sizeEl = $('input[name=csize]:checked');
    const sizeId = sizeEl ? Number(sizeEl.value) : null;
    const sizeLabel = sizeEl ? sizeEl.dataset.label : '';
    const sizePrice = sizeEl ? Number(sizeEl.dataset.price) : Number(customProduct.price || 0);
    const addons = $$('.caddon:checked').map(a => ({ id: Number(a.value), name: a.dataset.name, price: Number(a.dataset.price) }));
    const unitPrice = sizePrice + addons.reduce((s, a) => s + a.price, 0);
    const customization = {
      size: sizeLabel,
      addons: addons.map(a => ({ id: a.id, name: a.name })),
      sugar: $('#customSugar').value,
      ice: $('#customIce').value,
      notes: $('#customNotes').value,
    };
    state.cart.push({
      lineId: uid(),
      product_id: customProduct.id,
      product_name: customProduct.name,
      size_id: sizeId,
      customization,
      unit_price: unitPrice,
      quantity: 1,
    });
    closeCustom();
    renderCart();
  }

  /* ---------- Cart ---------- */
  function renderCart() {
    const wrap = $('#cartItems');
    if (!state.cart.length) { wrap.innerHTML = '<p class="muted">No items yet</p>'; } else {
      wrap.innerHTML = state.cart.map((it, i) => {
        const c = it.customization || {};
        const bits = [c.size, (c.addons || []).map(a => a.name).join(', '), c.sugar, c.ice, c.notes].filter(Boolean).join(' · ');
        return `<div class="cart-row">
          <div><b>${it.product_name}</b><br><small>${bits || '—'}</small><br><small>${money(it.unit_price)} × ${it.quantity}</small></div>
          <div class="qty">
            <button data-act="dec" data-i="${i}">−</button><span>${it.quantity}</span>
            <button data-act="inc" data-i="${i}">+</button>
            <button data-act="del" data-i="${i}" class="quiet">✕</button>
          </div>
        </div>`;
      }).join('');
      $$('button[data-act]', wrap).forEach(b => b.addEventListener('click', () => {
        const i = Number(b.dataset.i);
        if (b.dataset.act === 'inc') state.cart[i].quantity++;
        else if (b.dataset.act === 'dec') state.cart[i].quantity = Math.max(1, state.cart[i].quantity - 1);
        else if (b.dataset.act === 'del') state.cart.splice(i, 1);
        renderCart();
      }));
    }
    const sub = state.cart.reduce((s, it) => s + it.unit_price * it.quantity, 0);
    const disc = Math.max(0, Number($('#discount').value) || 0);
    const total = Math.max(0, sub - disc);
    $('#subtotal').textContent = money(sub);
    $('#total').textContent = money(total);
    const t = Math.max(0, Number($('#tendered').value) || 0);
    $('#change').textContent = money(Math.max(0, t - total));
    $('#charge').disabled = !state.cart.length;
  }

  /* ---------- Charge + sync + print ---------- */
  async function charge() {
    if (!state.cart.length) return;
    const sub = state.cart.reduce((s, it) => s + it.unit_price * it.quantity, 0);
    const disc = Math.max(0, Number($('#discount').value) || 0);
    const total = Math.max(0, sub - disc);
    const tendered = Number($('#tendered').value) || 0;
    if (state.payment === 'cash' && tendered < total) {
      notice('Cash received is less than the total (' + money(total) + ').', true);
      return;
    }
    const order = {
      uuid: uid(),
      ordered_at: new Date().toISOString(),
      payment_method: state.payment,
      amount_tendered: state.payment === 'cash' ? tendered : total,
      discount: disc,
      subtotal: sub,
      total: total,
      note: $('#orderNote').value.trim(),
      items: state.cart.map(it => ({
        product_id: it.product_id,
        size_id: it.size_id,
        customization: it.customization,
        unit_price: it.unit_price,
        quantity: it.quantity,
        printed_at: null,
      })),
    };
    // persist offline first
    await put('queue', order);
    await put('orders', order);
    state.cart = []; $('#orderNote').value = ''; $('#tendered').value = ''; $('#discount').value = 0;
    renderCart();
    notice('Order saved locally. Syncing…');
    // sync
    const ok = await syncOne(order);
    if (ok) {
      try { await printOrder(order); }
      catch (e) { notice('Order synced. Print failed: ' + e.message, true); }
    } else {
      notice('Saved offline — will sync and print when back online.', true);
    }
    updatePending();
    refreshCashOnHand();
  }

  /* ---------- Cashier session + dashboard ---------- */
  let cashSession = null;
  let cashSummary = null;

  async function loadSession() {
    try {
      const r = await fetch('/api/cash-register/session');
      if (!r.ok) return;
      const d = await r.json();
      cashSession = d.session;
      cashSummary = d.summary;
      renderDashboard();
      applySessionButtons();
    } catch { /* offline */ }
  }

  function applySessionButtons() {
    const open = !!cashSession;
    $('#btnOpenSession').style.display = open ? 'none' : '';
    $('#btnOpenSession').disabled = open;
    $('#btnAddCash').disabled = !open;
    $('#btnWithdraw').disabled = !open;
    $('#btnRefund').disabled = !open;
    $('#btnCloseSession').disabled = !open;
  }

  function renderDashboard() {
    const s = cashSummary || {};
    const totalSales = Number(s.total_sales) || 0;
    const cashSales = Number(s.cash_sales) || 0;
    const gcashSales = Number(s.gcash_sales) || 0;
    const otherSales = Number(s.other_sales) || 0;
    const expected = Number(s.expected_cash) || (cashSession ? Number(cashSession.opening_cash) : 0);
    const opening = Number(s.opening_cash) || 0;
    const additions = Number(s.additions) || 0;
    const expenses = Number(s.cash_expenses) || 0;

    $('#dashTotalSales').textContent = money(totalSales);
    $('#dashSalesBreakdown').textContent = `Cash ${money(cashSales)} · GCash ${money(gcashSales)} · Other ${money(otherSales)}`;
    $('#dashTxCount').textContent = s.transaction_count || 0;
    $('#dashCashExpected').textContent = money(expected);
    $('#dashCashBreakdown').textContent = `Opening ${money(opening)} + Sales ${money(cashSales)} + Additions ${money(additions)} − Expenses ${money(expenses)}`;

    const el = document.getElementById('cashOnHand');
    if (el) el.textContent = money(expected);

    if (cashSession) {
      $('#sessionStatus').className = 'badge text-bg-success';
      $('#sessionStatus').textContent = 'Session open #' + cashSession.id;
      $('#sessionTime').textContent = 'Opened ' + new Date(cashSession.opened_at).toLocaleString();
    } else {
      $('#sessionStatus').className = 'badge text-bg-secondary';
      $('#sessionStatus').textContent = 'No active session';
      $('#sessionTime').textContent = 'Open cashier to start';
    }
  }

  async function openSession() {
    const amount = Number($('#openingCash').value) || 0;
    try {
      const r = await fetch('/api/cash-register/open', {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ opening_cash: amount }),
      });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      cashSession = d.session; cashSummary = d.summary;
      renderDashboard(); applySessionButtons();
      closeModal('openSessionModal');
      notice('Cashier opened with ' + money(amount));
    } catch (e) { notice('Failed to open cashier: ' + e.message, true); }
  }

  async function addCash() {
    const amount = Number($('#addCashAmount').value);
    const provided = $('#addCashProvided').value.trim();
    const category = $('#addCashCategory').value;
    const reason = $('#addCashReason').value.trim();
    const remarks = $('#addCashRemarks').value.trim();
    if (!amount || !provided || !reason) { notice('Amount, provider, and reason are required.', true); return; }
    try {
      const r = await fetch('/api/cash-register/add', {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ amount, provided_by: provided, category, reason, remarks: remarks || null }),
      });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      cashSummary = d.summary; renderDashboard();
      closeModal('addCashModal');
      notice('Added ' + money(amount) + ' to register');
    } catch (e) { notice('Failed to add cash: ' + e.message, true); }
  }

  async function withdraw() {
    const amount = Number($('#wdAmount').value);
    const provided = $('#wdProvided').value.trim();
    const reason = $('#wdReason').value.trim();
    const remarks = $('#wdRemarks').value.trim();
    if (!amount || !reason) { notice('Amount and reason are required.', true); return; }
    try {
      const r = await fetch('/api/cash-register/withdraw', {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ amount, provided_by: provided || '—', reason, remarks: remarks || null }),
      });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      cashSummary = d.summary; renderDashboard();
      closeModal('withdrawModal');
      notice('Withdrew ' + money(amount));
    } catch (e) { notice('Failed to withdraw: ' + e.message, true); }
  }

  async function refund() {
    const amount = Number($('#refundAmount').value);
    const reason = $('#refundReason').value.trim();
    const ref = $('#refundRef').value.trim();
    if (!amount || !reason) { notice('Amount and reason are required.', true); return; }
    try {
      const r = await fetch('/api/cash-register/refund', {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ amount, reason, reference: ref || null }),
      });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      cashSummary = d.summary; renderDashboard();
      closeModal('refundModal');
      notice('Refunded ' + money(amount));
    } catch (e) { notice('Failed to refund: ' + e.message, true); }
  }

  function openCloseModal() {
    if (!cashSummary) return;
    $('#closeExpected').textContent = money(cashSummary.expected_cash || 0);
    $('#closeActual').value = cashSummary.expected_cash || 0;
    updateCloseDiff();
    openModal('closeSessionModal');
  }
  function updateCloseDiff() {
    const expected = Number(cashSummary?.expected_cash) || 0;
    const actual = Number($('#closeActual').value) || 0;
    const diff = actual - expected;
    const el = $('#closeDiff');
    if (diff === 0) { el.innerHTML = '<span class="badge text-bg-success">Exact — no shortage or overage</span>'; }
    else if (diff < 0) { el.innerHTML = '<span class="badge text-bg-danger">Shortage: ' + money(Math.abs(diff)) + '</span>'; }
    else { el.innerHTML = '<span class="badge text-bg-warning">Overage: ' + money(diff) + '</span>'; }
  }

  async function closeSession() {
    const actual = Number($('#closeActual').value) || 0;
    try {
      const r = await fetch('/api/cash-register/close', {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ actual_cash: actual }),
      });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      cashSession = null; cashSummary = d.summary;
      renderDashboard(); applySessionButtons();
      closeModal('closeSessionModal');
      const diff = Number(d.summary.difference) || 0;
      notice('Cashier closed. ' + (diff === 0 ? 'Exact.' : (diff < 0 ? 'Shortage ' + money(Math.abs(diff)) + '.' : 'Overage ' + money(diff) + '.')));
    } catch (e) { notice('Failed to close cashier: ' + e.message, true); }
  }

  /* ---------- Modal helpers ---------- */
  function openModal(id) { const m = document.getElementById(id); if (m) m.classList.remove('hidden'); }
  function closeModal(id) { const m = document.getElementById(id); if (m) m.classList.add('hidden'); }

  /* ---------- Cash on hand (session expected cash) ---------- */
  async function refreshCashOnHand() { await loadSession(); }

  async function syncOne(order) {
    try {
      const r = await fetch('/api/pos/orders', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
        body: JSON.stringify(order),
      });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      // merge server data (order_number, id, ...)
      Object.assign(order, d.order || d);
      await put('orders', order);
      await del('queue', order.uuid);
      await logSync('success', order.uuid);
      return true;
    } catch (e) {
      await logSync('failed', order.uuid, e.message);
      return false;
    }
  }

  async function logSync(status, uuid, message = '') {
    try {
      await fetch('/api/pos/sync/log', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ order_uuid: uuid, status, attempts: 1, error: message || null }),
      });
    } catch { /* offline */ }
  }

  /* ---------- Printing ---------- */
  async function printOrder(order, force = false) {
    const toPrint = (order.items || []).filter(it => force || !it.printed_at);
    if (!toPrint.length) { notice('All stickers already printed.'); return 0; }
    try {
      notice('Printing ' + toPrint.reduce((s, it) => s + (it.quantity || 1), 0) + ' sticker(s)…');
      let count = 0;
      if (printer.isAvailable()) {
        for (const it of toPrint) {
          const qty = Math.max(1, Math.round(Number(it.quantity) || 1));
          for (let i = 0; i < qty; i++) { await printer.printSticker(it, order); count++; }
          it.printed_at = new Date().toISOString();
        }
        await put('orders', order);
        markPrintedServer(order);
        notice('Printed ' + count + ' sticker(s).');
      } else {
        // fallback: open sticker sheet for browser print
        const w = window.open('/api/pos/stickers/' + (order.id || order.uuid), '_blank');
        if (w) { w.addEventListener('load', () => w.print(), { once: true }); }
        toPrint.forEach(it => it.printed_at = new Date().toISOString());
        await put('orders', order);
      }
      return count;
    } catch (e) {
      notice('Print failed: ' + e.message, true);
      throw e;
    }
  }

  async function markPrintedServer(order) {
    const ids = (order.items || []).filter(it => it.id && it.printed_at).map(it => it.id);
    if (!ids.length) return;
    try {
      await fetch('/api/pos/print/mark', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ item_ids: ids }),
      });
    } catch { /* offline */ }
  }

  /* ---------- History / reprint ---------- */
  async function openHistory() {
    const local = await getAll('orders');
    let server = [];
    try { const r = await fetch('/api/pos/orders/recent'); if (r.ok) server = (await r.json()).orders || []; } catch {}
    const merged = mergeOrders(server, local);
    const wrap = $('#historyList');
    if (!merged.length) { wrap.innerHTML = '<p class="muted">No orders yet.</p>'; } else {
      wrap.innerHTML = merged.map(o => {
        const totalQty = (o.items || []).reduce((s, it) => s + (it.quantity || 1), 0);
        const printed = (o.items || []).every(it => it.printed_at);
        return `<div class="history-item">
          <div class="history-head"><span>#${o.order_number || o.uuid.slice(0,8)}</span><span>${money(o.total)} <span class="badge ${printed ? 'done' : 'pending'}">${printed ? 'printed' : 'unprinted'}</span></span></div>
          <div class="history-items">${(o.items || []).map(it => `${it.product_name} ×${it.quantity}`).join(', ')}</div>
          <div class="history-actions">
            <button class="quiet" data-reprint="${o.uuid}">Reprint all</button>
            ${(o.items || []).map((it, i) => `<button class="quiet" data-reitem="${o.uuid}:${i}">↻ ${it.product_name.slice(0, 10)}</button>`).join('')}
          </div>
        </div>`;
      }).join('');
      $$('[data-reprint]', wrap).forEach(b => b.addEventListener('click', () => {
        const o = merged.find(x => x.uuid === b.dataset.reprint);
        if (o) printOrder(o, true);
      }));
      $$('[data-reitem]', wrap).forEach(b => b.addEventListener('click', () => {
        const [uuid, idx] = b.dataset.reitem.split(':');
        const o = merged.find(x => x.uuid === uuid);
        if (o) printOrder({ ...o, items: [o.items[Number(idx)]] }, true);
      }));
    }
    $('#historyModal').classList.remove('hidden');
  }

  function mergeOrders(server, local) {
    const byId = new Map();
    for (const l of local) byId.set(l.uuid, l);
    for (const s of server) { const k = s.uuid || s.id; if (k) byId.set(k, { ...(byId.get(k) || {}), ...s }); }
    return Array.from(byId.values()).sort((a, b) => new Date(b.ordered_at || b.created_at) - new Date(a.ordered_at || a.created_at)).slice(0, 50);
  }

  /* ---------- Network & pending ---------- */
  function setOnline(on) {
    $('#netDot').style.background = on ? '#34c759' : '#d69b37';
    $('#netText').textContent = on ? 'Online' : 'Offline';
  }
  async function updatePending() {
    const q = await getAll('queue');
    $('#pendingCount').textContent = q.length + ' pending';
  }
  async function drainQueue() {
    const q = await getAll('queue');
    for (const order of q) {
      const retries = order.sync_retries || 0;
      if (retries >= 10) continue; // give up on permanently-failing orders
      const ok = await syncOne(order);
      if (ok) {
        try { await printOrder(order); } catch (e) { notice('Synced but print failed: ' + e.message, true); }
      } else {
        order.sync_retries = retries + 1;
        await put('queue', order);
      }
    }
    updatePending();
  }

  /* ---------- Printer modal ---------- */
  function openPrinter() {
    const s = printer.saved || {};
    $('#printerInfo').textContent = s.name ? `Selected: ${s.name}` : 'No printer selected.';
    $('#printerModal').classList.remove('hidden');
  }
  async function selectPrinter() {
    try {
      const s = await printer.select();
      await printer.connect();
      $('#printerInfo').textContent = `Connected: ${s.name}`;
      try {
        await fetch('/api/pos/printer', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify(s) });
      } catch {}
    } catch (e) { $('#printerMsg').textContent = e.message; }
  }
  async function testPrint() {
    try { $('#printerMsg').textContent = 'Printing test…'; await printer.testPrint(); $('#printerMsg').textContent = 'Test sent.'; }
    catch (e) { $('#printerMsg').textContent = 'Failed: ' + e.message; }
  }

  /* ---------- Misc ---------- */
  function notice(msg, err = false) {
    const n = $('#notice');
    n.textContent = msg; n.className = 'notice' + (err ? ' error' : '');
  }

  /* ---------- Wire up ---------- */
  function init() {
    $('#search').addEventListener('input', renderMenu);
    $('#clearCart').addEventListener('click', () => { state.cart = []; renderCart(); });
    $('#charge').addEventListener('click', charge);
    $('#customCancel').addEventListener('click', closeCustom);
    $('#customAdd').addEventListener('click', addToCart);
    $('#payment').addEventListener('change', e => state.payment = e.target.value);
    $('#tendered').addEventListener('input', renderCart);
    $('#discount').addEventListener('input', renderCart);
    $('#btnHistory').addEventListener('click', openHistory);
    $('#btnPrinter').addEventListener('click', openPrinter);
    $('#printerSelect').addEventListener('click', selectPrinter);
    $('#printerTest').addEventListener('click', testPrint);
    $('#printerClose').addEventListener('click', () => $('#printerModal').classList.add('hidden'));
    $('#historyClose').addEventListener('click', () => $('#historyModal').classList.add('hidden'));
    ['customModal', 'printerModal', 'historyModal'].forEach(id => {
      $('#' + id).addEventListener('click', e => { if (e.target.id === id) $('#' + id).classList.add('hidden'); });
    });
    setOnline(navigator.onLine);
    window.addEventListener('online', () => { setOnline(true); drainQueue(); });
    window.addEventListener('offline', () => setOnline(false));
    loadMenu().then(renderCategories);
    updatePending();
    refreshCashOnHand();
    if (navigator.onLine) drainQueue();
    // periodic sync attempt every 30s when online
    setInterval(() => { if (navigator.onLine) drainQueue(); }, 30000);
    $('#btnSync').addEventListener('click', () => { drainQueue(); notice('Syncing…'); });
    /* ---------- Cashier session buttons ---------- */
    $('#btnOpenSession').addEventListener('click', () => { $('#openingCash').value = 0; openModal('openSessionModal'); });
    $('#confirmOpenSession').addEventListener('click', openSession);
    $('#btnAddCash').addEventListener('click', () => {
      $('#addCashAmount').value = ''; $('#addCashProvided').value = ''; $('#addCashReason').value = ''; $('#addCashRemarks').value = '';
      const now = new Date(); now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
      $('#addCashWhen').value = now.toISOString().slice(0, 16);
      openModal('addCashModal');
    });
    $('#confirmAddCash').addEventListener('click', addCash);
    $('#btnWithdraw').addEventListener('click', () => { $('#wdAmount').value = ''; $('#wdProvided').value = ''; $('#wdReason').value = ''; $('#wdRemarks').value = ''; openModal('withdrawModal'); });
    $('#confirmWithdraw').addEventListener('click', withdraw);
    $('#btnRefund').addEventListener('click', () => { $('#refundAmount').value = ''; $('#refundReason').value = ''; $('#refundRef').value = ''; openModal('refundModal'); });
    $('#confirmRefund').addEventListener('click', refund);
    $('#btnCloseSession').addEventListener('click', openCloseModal);
    $('#closeActual').addEventListener('input', updateCloseDiff);
    $('#confirmCloseSession').addEventListener('click', closeSession);
    /* modal close (data-close attribute + backdrop) */
    $$('[data-close]').forEach(b => b.addEventListener('click', () => closeModal(b.dataset.close)));
    ['openSessionModal', 'addCashModal', 'withdrawModal', 'refundModal', 'closeSessionModal'].forEach(id => {
      const m = document.getElementById(id);
      if (m) m.addEventListener('click', e => { if (e.target.id === id) closeModal(id); });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
