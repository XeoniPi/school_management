/**
 * KMA — accounting.js | ES5, no dependencies.
 * Behaviour for Accounts & Inventory pages: confirm dialogs, print buttons,
 * repeatable rows with live totals, <select> text filters, voucher-line balance meter.
 * (All display-only: the server recomputes and validates every amount.)
 */
(function () {
  'use strict';

  function qsa(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function num(v) { v = parseFloat(String(v).replace(/,/g, '')); return isNaN(v) ? 0 : v; }
  function fmt(n) { return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

  /* confirm dialogs: <form data-confirm="Are you sure?"> or <button data-confirm> */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    var msg = f.getAttribute && f.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); }
  });
  document.addEventListener('click', function (e) {
    var el = e.target.closest ? e.target.closest('[data-print]') : null;
    if (el) { e.preventDefault(); window.print(); return; }
    var b = e.target.closest ? e.target.closest('button[data-confirm]') : null;
    if (b && !window.confirm(b.getAttribute('data-confirm'))) { e.preventDefault(); }
  });

  /* disable submit buttons after first click (double-submit guard; server also enforces) */
  qsa('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      qsa('button[type="submit"]', form).forEach(function (b) { setTimeout(function () { b.disabled = true; }, 0); });
    });
  });

  /* text filter for a <select>: <input data-filter-select="#id"> */
  qsa('[data-filter-select]').forEach(function (inp) {
    var sel = document.querySelector(inp.getAttribute('data-filter-select'));
    if (!sel) { return; }
    var all = qsa('option', sel).map(function (o) { return { v: o.value, t: o.textContent, sel: o.selected }; });
    inp.addEventListener('input', function () {
      var q = inp.value.toLowerCase();
      var cur = sel.value;
      sel.innerHTML = '';
      all.forEach(function (o) {
        if (o.v === '' || o.t.toLowerCase().indexOf(q) !== -1 || o.v === cur) {
          var op = document.createElement('option'); op.value = o.v; op.textContent = o.t; if (o.v === cur) { op.selected = true; }
          sel.appendChild(op);
        }
      });
    });
  });

  /* Repeatable rows */
  qsa('[data-repeater]').forEach(function (box) {
    var list = box.querySelector('[data-rows]');
    var tpl = box.querySelector('template');
    var addBtn = box.querySelector('[data-add-row]');
    var idx = 0;
    var mode = box.getAttribute('data-repeater');   // 'amount' | 'qtyprice' | 'journal' | 'plain'

    function addRow() {
      var html = tpl.innerHTML.replace(/__i__/g, String(idx++));
      var wrap = document.createElement('div');
      wrap.innerHTML = html;
      var row = wrap.firstElementChild;
      list.appendChild(row);
      wire(row);
      recalc();
      return row;
    }
    function wire(row) {
      qsa('input, select', row).forEach(function (el) { el.addEventListener('input', recalc); el.addEventListener('change', recalc); });
      var del = row.querySelector('[data-del-row]');
      if (del) { del.addEventListener('click', function () { if (list.children.length > 1) { list.removeChild(row); recalc(); } }); }
    }
    function recalc() {
      var sum = 0, dr = 0, cr = 0;
      qsa('.acc-row', list).forEach(function (row) {
        var lt = row.querySelector('.acc-line-total');
        var a = row.querySelector('.js-amount');
        var q = row.querySelector('.js-qty');
        var p = row.querySelector('.js-price');
        var d = row.querySelector('.js-debit');
        var c = row.querySelector('.js-credit');
        var v = 0;
        if (q && p) { v = Math.round(num(q.value) * num(p.value) * 100) / 100; }
        else if (a) { v = num(a.value); }
        if (lt) { lt.textContent = fmt(v); }
        sum += v;
        if (d) { dr += num(d.value); }
        if (c) { cr += num(c.value); }
      });
      var tot = box.querySelector('[data-grand-total]');
      if (tot) { tot.textContent = fmt(sum); }
      var disc = box.querySelector('[data-discount]');
      var net = box.querySelector('[data-net-total]');
      if (net) { net.textContent = fmt(sum - (disc ? num(disc.value) : 0)); }
      var paid = box.querySelector('[data-paid]');
      var due = box.querySelector('[data-due-total]');
      if (due) { due.textContent = fmt(sum - (paid ? num(paid.value) : 0)); }
      if (mode === 'journal') {
        var m = box.querySelector('[data-balance]');
        var bd = box.querySelector('[data-bal-dr]'), bc = box.querySelector('[data-bal-cr]');
        if (bd) { bd.textContent = fmt(dr); }
        if (bc) { bc.textContent = fmt(cr); }
        if (m) { if (Math.abs(dr - cr) > 0.004 || dr === 0) { m.classList.add('is-bad'); } else { m.classList.remove('is-bad'); } }
      }
    }
    qsa('[data-discount], [data-paid]', box).forEach(function (el) { el.addEventListener('input', recalc); });
    if (addBtn) { addBtn.addEventListener('click', addRow); }
    var initial = parseInt(box.getAttribute('data-initial') || '1', 10);
    var old = [];
    try { old = JSON.parse(box.getAttribute('data-old') || '[]'); } catch (e) { old = []; }
    var count = Math.max(initial, old.length);
    for (var i = 0; i < count; i++) {
      var row = addRow();
      if (old[i]) {
        Object.keys(old[i]).forEach(function (k) {
          var el = row.querySelector('[name$="[' + k + ']"]');
          if (el) { el.value = old[i][k]; }
        });
      }
    }
    recalc();
  });

  /* Fee payment: toggle manual allocation inputs */
  qsa('input[name="mode"]').forEach(function (r) {
    r.addEventListener('change', function () {
      var manual = document.querySelector('[data-manual-alloc]');
      if (manual) { manual.style.display = (r.value === 'manual' && r.checked) ? '' : 'none'; }
    });
  });

  /* Party type switch (student / faculty / other) */
  var partySel = document.getElementById('partyType');
  if (partySel) {
    var applyParty = function () {
      qsa('[data-party]').forEach(function (d) { d.hidden = d.getAttribute('data-party') !== partySel.value; });
    };
    partySel.addEventListener('change', applyParty);
    applyParty();
  }

  /* Auto-submit selects marked data-autosubmit (filters) */
  qsa('select[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });
})();

/* Dismiss banners; "fill" helper buttons */
(function () {
  document.addEventListener('click', function (e) {
    var x = e.target.closest ? e.target.closest('[data-dismiss]') : null;
    if (x && x.parentNode) { x.parentNode.parentNode.removeChild(x.parentNode); return; }
    var f = e.target.closest ? e.target.closest('[data-fill]') : null;
    if (f) {
      var t = document.querySelector(f.getAttribute('data-fill-target'));
      if (t) { t.value = f.getAttribute('data-fill'); t.dispatchEvent(new Event('input', { bubbles: true })); t.focus(); }
    }
  });
})();
