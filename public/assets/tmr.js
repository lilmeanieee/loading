(function () {
  'use strict';
  /* =====================================================================
     0. CALIBRATION TABLES  (dip in mm -> liters, one value every 10 mm, side hatch, at 30 C steel)
     Source: the tank run sheets (Excel). They match the certified PDF tables exactly.
     ===================================================================== */

  /* =====================================================================
     1. MATH  (same rules as the Excel TMR: VCF Table 54B, book, actual, GL)
     ===================================================================== */
  /* Table 54B, same constants and rounding as the hidden T54B sheets of the TMR. */
  const BAND54 = [[500, 346.4228, 0.4388, 0], [770.9, 346.4228, 0.4388, 0], [771, 2680.3206, -0.00336312, 1], [786.9, 2680.3206, -0.00336312, 1], [787, 594.5418, 0, 0], [838.4, 594.5418, 0, 0], [838.5, 186.9696, 0.4862, 0], [1075, 186.9696, 0.4862, 0]];
  function vcf(density, tempC) {
    const H = Math.round((density / 2) * 1000) * 2, C = Math.floor(tempC * 4 + 0.5) / 4 - 15;
    let row = BAND54[0]; for (const b of BAND54) { if (b[0] <= H) row = b; }
    const R = row[3] ? row[1] / (H * H) + row[2] : row[1] / (H * H) + row[2] / H;
    return Math.round(Math.exp(-R * C * (1 + 0.8 * R * C)) * 10000) / 10000;
  }
  const typeOrder = { opening: 0, sounding: 1, sale: 2, transfer_out: 2, pig_out: 2, other_out: 2, receipt: 3, transfer_in: 3, pig_in: 3, other_in: 3 };
  const IN_TYPES = ['receipt', 'transfer_in', 'pig_in', 'other_in'], OUT_TYPES = ['sale', 'transfer_out', 'pig_out', 'other_out'];
  function sortEvents(events) {
    return events.map((e, i) => ({ e, i }))
      .sort((a, b) => a.e.date.localeCompare(b.e.date) || ((a.e.seq ?? 1e9) - (b.e.seq ?? 1e9)) || (a.e.time || '').localeCompare(b.e.time || '') || typeOrder[a.e.type] - typeOrder[b.e.type] || a.i - b.i)
      .map((x) => x.e);
  }
  /** Dip (mm) -> liters (AIR). Straight-line interpolation between the 10 mm rows, which is what the TMR gives. */
  function volumeFromSounding(t, mm) {
    const c = CAL[t.no], i = Math.floor(mm / 10);
    if (!(mm > 0)) return 0;            /* 0 mm = an empty tank, counted as 0 L (as on the inventory sheet) */
    if (i >= c.length - 1) return c[c.length - 1];
    /* The certificate's "Average Liters per mm" box (what the inventory sheet uses): the row below + the table amount for the extra mm. */
    const extra = mm - 10 * i, pm = (BOOT.permm || {})[t.no];
    if (pm && extra > 0 && Math.abs(extra - Math.round(extra)) < 1e-9 && pm[Math.round(extra)] != null) return c[i] + pm[Math.round(extra)];
    return c[i] + (c[i + 1] - c[i]) * extra / 10;
  }
  /** Liters per mm around a dip level (local slope of the table). */
  const slopeAt = (t, mm) => { const c = CAL[t.no], i = Math.min(Math.max(0, Math.floor(mm / 10)), c.length - 2); return (c[i + 1] - c[i]) / 10; };
  const maxDip = (t) => (CAL[t.no].length - 1) * 10;
  /** Liters (AIR) -> dip in whole mm (used only to make demo soundings). */
  function dipFromVolume(t, vol) {
    const c = CAL[t.no]; let lo = 0, hi = c.length - 1;
    if (vol <= c[0]) return 0; if (vol >= c[hi]) return maxDip(t);
    while (hi - lo > 1) { const m = (lo + hi) >> 1; if (c[m] <= vol) lo = m; else hi = m; }
    return Math.round(10 * (lo + (vol - c[lo]) / (c[lo + 1] - c[lo])));
  }

  function buildLedger(tank, events) {
    const mine = sortEvents(events.filter((e) => e.tank === tank.no));
    const book = { air: 0, c15: 0 }, rows = [];
    const sum = { opening: { air: 0, c15: 0 }, received: { air: 0, c15: 0 }, dispatched: { air: 0, c15: 0 }, glAir: 0, gl15: 0, soundings: 0, lastSounding: null, lastDeflection: 0 };
    for (const ev of mine) {
      const f = ev.vcf != null ? ev.vcf : ev.temp != null ? vcf(ev.density ?? tank.density, ev.temp) : 1;
      const row = { ev, vcf: f };
      if (ev.type === 'opening') { book.air = ev.volume; book.c15 = ev.volume * f; sum.opening = { air: book.air, c15: book.c15 }; }
      else if (OUT_TYPES.includes(ev.type)) {
        row.disp = { air: ev.volume, c15: ev.volume * f }; book.air -= row.disp.air; book.c15 -= row.disp.c15;
        sum.dispatched.air += row.disp.air; sum.dispatched.c15 += row.disp.c15;
      } else if (IN_TYPES.includes(ev.type)) {
        row.rec = { air: ev.volume, c15: ev.volume * f }; book.air += row.rec.air; book.c15 += row.rec.c15;
        sum.received.air += row.rec.air; sum.received.c15 += row.rec.c15;
      } else if (ev.type === 'sounding') {
        const actualAir = volumeFromSounding(tank, ev.mm) + (ev.pipeline ?? tank.pipeline ?? 0) - (ev.water ?? 0);
        row.actual = { air: actualAir, c15: actualAir * f };
        row.book = { ...book };
        row.gl = { air: actualAir - book.air, c15: actualAir * f - book.c15 };
        row.deflection = ev.refMeasured != null && Number.isFinite(ev.refMeasured) && tank.refCalib != null ? tank.refCalib - ev.refMeasured : 0;
        sum.glAir += row.gl.air; sum.gl15 += row.gl.c15; sum.soundings++; sum.lastSounding = ev.date; sum.lastDeflection = row.deflection; sum.lastMm = ev.mm;
        book.air = actualAir; book.c15 = actualAir * f; // the sheet restarts the book from the measured number
      }
      if (!row.book) row.book = { ...book };
      row.adjusted = { ...book };
      rows.push(row);
    }
    const handled15 = sum.opening.air + sum.received.air; // the TMR SUMMARY sheet works in AIR litres
    const deflEffect = Math.abs(sum.lastDeflection) * slopeAt(tank, sum.lastMm || 0);
    return {
      tank, rows, end: { ...book }, summary: {
        ...sum, gl15: sum.glAir, gl15True: sum.gl15, handled15, deflEffect, glAfterDeflection: sum.glAir + deflEffect,
        glPct: handled15 ? (sum.glAir / handled15) * 100 : 0, inventory: book.air, ullage: tank.capacity - book.air
      }
    };
  }
  function tankStatus(s, meta) {
    if (!s.soundings) return { key: 'none', label: 'No sounding' };
    if (s.lastSounding < meta.reportDate) return { key: 'missing', label: 'Missing sounding' };
    if (Math.abs(s.glPct) >= meta.glLimitPct) return { key: 'check', label: 'Check' };
    return { key: 'ok', label: 'OK' };
  }
  function productTotals(ledgers) {
    const out = {};
    for (const l of ledgers) {
      const o = (out[l.tank.product] ??= { product: l.tank.product, inventory: 0, capacity: 0, ullage: 0, handled: 0, gl: 0, tanks: 0 });
      o.inventory += l.summary.inventory; o.capacity += l.tank.capacity; o.ullage += l.summary.ullage; o.handled += l.summary.handled15; o.gl += l.summary.gl15; o.tanks++;
    }
    for (const o of Object.values(out)) o.glPct = o.handled ? (o.gl / o.handled) * 100 : 0;
    return out;
  }
  const fmt0 = (n) => (n == null || Number.isNaN(n) ? '' : Math.round(n).toLocaleString('en-US'));
  const fmt1 = (n) => (n == null ? '' : n.toLocaleString('en-US', { minimumFractionDigits: 1, maximumFractionDigits: 1 }));
  const fmt4 = (n) => (n == null ? '' : n.toFixed(4));
  const fmtSigned = (n) => (n == null ? '' : (Math.round(n) > 0 ? '+' : Math.round(n) < 0 ? '−' : '') + Math.abs(Math.round(n)).toLocaleString('en-US'));
  const fmtPct = (n) => (n == null ? '' : (n > 0.0004 ? '+' : n < -0.0004 ? '−' : '') + Math.abs(n).toFixed(3) + '%');

  /* =====================================================================
     2. DATA  (read from the 2026 OCTOBER 26 TMR; same shape a database would return later)
     ===================================================================== */
  /* Data comes from the server (window.TMR_BOOT): tank list, calibration tables, every TMR entry, notes. Writes go to tmr_api.php. */
  const BOOT = window.TMR_BOOT;
  const CAL = BOOT.cal;
  function makeDemo() {
    const tanks = BOOT.tanks.map((t) => ({ ...t, maxDip: (CAL[t.no].length - 1) * 10 }));
    return { meta: BOOT.meta, tanks, customers: [], events: BOOT.events };
  }

  /* =====================================================================
     3. STORE  (server copy: loaded once, every save is sent to tmr_api.php)
     ===================================================================== */
  const DATA = makeDemo();
  const api = async (action, payload, files) => {
    const fd = new FormData(); fd.append('csrf', BOOT.csrf); fd.append('action', action); fd.append('payload', JSON.stringify(payload || {}));
    (files || []).forEach((f) => fd.append('files[]', f, f.name));
    const r = await fetch(BOOT.api, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } });
    let j = null; try { j = await r.json(); } catch (e) { /* not json */ }
    if (!r.ok || !j || !j.ok) throw new Error((j && j.error) || ('Request failed (' + r.status + ')'));
    return j;
  };
  const store = {
    listeners: new Set(),
    notify() { this.listeners.forEach((f) => f()); },
    uid: () => 'e-' + Date.now().toString(36) + Math.random().toString(16).slice(2, 8),
    tank: (no) => DATA.tanks.find((t) => t.no === Number(no)),
    committed: () => [],
    voided: () => [],
    /* dispatches written by Loading Tickets (source = ticket) */
    ticketEvents() { return DATA.events.filter((e) => e.source === 'ticket'); },
    tickets() { const m = new Map(); this.ticketEvents().forEach((e) => { if (!m.has(e.ticket)) m.set(e.ticket, { no: e.ticket, date: e.date, tank: e.tank, volume: e.volume, customer: e.customer, plate: e.plate }); }); return [...m.values()]; },
    events() { return DATA.events; },
    addEntries(list, files) {
      DATA.events.push(...list); this.notify();
      api('add_entries', { entries: list }, files).then((j) => {
        if (j.warn) toast(j.warn);
        const ev = j.files && list.find((x) => x.id === j.filesFor && x.type === 'receipt');
        if (ev) {
          ev.files = j.files;
          if (!$('#modal')) { const y = window.scrollY; route(); window.scrollTo(0, y); }      /* redraw, unless another form is open */
        }
      }).catch((err) => {
        list.forEach((x) => { const i = DATA.events.indexOf(x); if (i >= 0) DATA.events.splice(i, 1); });
        toast('NOT saved: ' + err.message); route();
      });
    },
    notes: () => BOOT.notes,
    setNote(no, text) { BOOT.notes[no] = text; api('set_note', { key: no, value: text }).catch((err) => toast('Note not saved: ' + err.message)); },
  };

  /* =====================================================================
     4. SCREENS
     ===================================================================== */
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const main = () => $('#view');
  const glClass = (n) => (n > 0.5 ? 'gain' : n < -0.5 ? 'loss' : '');
  const num = (v) => (v === '' || v == null ? NaN : Number(v));
  const meta = DATA.meta;
  const ledgers = () => { const ev = store.events(); return DATA.tanks.map((t) => buildLedger(t, ev)); };
  const productChip = (p) => `<span class="prod p-${esc(p)}">${esc(p)}</span>`;
  const statusChip = (s) => `<span class="chip ${s.key}">${esc(s.label)}</span>`;

  function toast(msg) {
    $$('.toast').forEach((x) => x.remove());
    const t = document.createElement('div'); t.className = 'toast'; t.textContent = msg; t.setAttribute('role', 'status');
    $('#tmr').appendChild(t); setTimeout(() => t.remove(), 3800);
  }
  const NAV = [['tmr', 'Overview', '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
  ['tmr-tanks', 'Tanks', '<path d="M5 6c0-1.7 3.1-3 7-3s7 1.3 7 3v12c0 1.7-3.1 3-7 3s-7-1.3-7-3z"/><path d="M5 6c0 1.7 3.1 3 7 3s7-1.3 7-3"/><path d="M5 13c0 1.7 3.1 3 7 3s7-1.3 7-3"/>'],
  ['tmr-log', 'Log', '<path d="M8 6h12M8 12h12M8 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>'],
  ['tmr-report', 'Report', '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/>']];
  const labelOf = (k) => (NAV.find((x) => x[0] === k) || [])[1] || '';
  function buildNav() { /* the site sidebar carries the menu */ }
  const setNav = () => { };
  const bindRowLinks = () => $$('[data-go]').forEach((r) => (r.onclick = () => (location.hash = r.dataset.go)));
  const ROUTES = () => ({
    'tmr-ledger': ledger, 'tmr-tanks': ops, 'tmr-ops': ops, 'tmr-sounding': (a) => ops('sounding' + (a ? '-' + a : '')), 'tmr-receipt': (a) => ops('receipt' + (a ? '-' + a : '')),
    'tmr-log': logPage, 'tmr-dispatch': logPage, 'tmr-report': report, tmr: dashboard
  });
  function route() {
    const raw = location.hash.replace(/^#/, '') || 'tmr';
    const R = ROUTES(), keys = Object.keys(R).sort((a, b) => b.length - a.length);
    let key = keys.find((k) => raw === k || raw.startsWith(k + '-')), fn, arg;
    if (key) { fn = R[key]; arg = raw.slice(key.length + 1) || undefined; } else { key = 'tmr'; fn = dashboard; }
    const navKey = { 'tmr-ledger': 'tmr-tanks', 'tmr-ops': 'tmr-tanks', 'tmr-sounding': 'tmr-tanks', 'tmr-receipt': 'tmr-tanks', 'tmr-dispatch': 'tmr-log' }[key] || key;
    $$('a[data-tmrnav]').forEach((a) => { const on = a.dataset.tmrnav === navKey; a.classList.toggle('on', on); if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current'); });
    closeModal(true);
    try { fn(arg); } catch (e) { main().innerHTML = `<div class="banner bad">Something went wrong: ${esc(e.message)}</div>`; console.error(e); }
    window.scrollTo(0, 0);
  }

  /* ---- shared pieces used by the Overview, Log and Report ---- */
  const safeOf = (t) => (t.safeFill > 0 ? t.safeFill : t.capacity);          /* the volume a tank may be filled to (Safe Fill from the planner) */
  const glBadge = (g) => (g == null ? '' : Math.abs(g) < 0.5 ? '<span class="glb zero">No difference</span>' : `<span class="glb ${g > 0 ? 'gain' : 'loss'}">${g > 0 ? '▲ +' : '▼ −'}${fmt0(Math.abs(g))} L</span>`);
  const TYPE_PILL = { dispatch: '🚚 Sales', sounding: '📏 Sounding', receipt: '🚢 Vessel', transfer: '↔ Transfer', pigging: '🧹 Pigging', other: '• Other' };
  const TYPE_ICON = { dispatch: '🚚', sounding: '📏', receipt: '🚢', transfer: '↔', pigging: '🧹', other: '•' };
  const typePill = (k) => `<span class="tp ${k}">${TYPE_PILL[k] || esc(k)}</span>`;
  const typeIcon = (k) => `<span class="tp ${k}" title="${esc(KIND_LABEL[k] || k)}">${TYPE_ICON[k] || '•'}</span>`;
  const tankPill = (prod, no) => `<a class="tkp p-${esc(prod)}" href="#tmr-ledger-${no}"><i></i>Tank ${no}</a>`;
  const pc = (v) => (v == null || Number.isNaN(v) ? '' : v.toFixed(2) + '%');
  const numTd = (v, cls = '') => `<td class="num ${cls}">${v == null || Number.isNaN(v) ? '<span class="dim">–</span>' : fmt0(v)}</td>`;
  const glTd = (v, cls = '') => `<td class="num ${v != null && v < -0.5 ? 'loss' : ''} ${cls}">${v == null || Number.isNaN(v) ? '<span class="dim">–</span>' : fmt0(v)}</td>`;
  const pcTd = (v, cls = '') => `<td class="num ${v != null && v < -0.005 ? 'loss' : ''} ${cls}">${v == null || Number.isNaN(v) ? '' : pc(v)}</td>`;
  const isoAdd = (d, n) => { const t = new Date(d + 'T00:00:00Z'); t.setUTCDate(t.getUTCDate() + n); return t.toISOString().slice(0, 10); };
  const PRODS = ['DIESEL', 'MOGAS', 'ETHANOL', 'CME'];
  let repDay = '';
  /* Daily G/L status and remarks and the Days-left settings are kept in this browser (the server only stores tank remarks and daily thruput). */
  const LNK = 'tmr_local_notes';
  const localNotes = () => { try { return JSON.parse(localStorage.getItem(LNK) || '{}'); } catch (e) { return {}; } };
  const setLocalNote = (k, v) => { try { const n = localNotes(); if (v === '' || v == null) delete n[k]; else n[k] = v; localStorage.setItem(LNK, JSON.stringify(n)); } catch (e) { toast('Could not save in this browser.'); } };

  function gaugeTile(l) {
    const t = l.tank, s = l.summary, st = tankStatus(s, meta), safe = safeOf(t), raw = safe ? (s.inventory / safe) * 100 : 0, pct = Math.max(0, Math.min(100, raw)), over = s.inventory > safe, ull = Math.max(0, safe - s.inventory);
    return `<a class="tile ${st.key} ${over ? 'over' : ''}" href="#tmr-ledger-${t.no}" aria-label="Tank ${t.no}, ${esc(t.product)}, ${fmt0(s.inventory)} liters, ${raw.toFixed(0)} percent of its safe volume of ${fmt0(safe)} liters">
    <div class="gauge p-${esc(t.product)}" aria-hidden="true" title="A full gauge is the safe volume"><i style="height:${pct.toFixed(1)}%"></i><b></b></div>
    <div style="min-width:0"><div class="tno">Tank ${t.no} ${productChip(t.product)}</div>
      <div class="vol">${fmt0(s.inventory)} <small>L · ${raw.toFixed(0)}% of safe volume</small></div>
      <dl><dt>Safe volume</dt><dd>${fmt0(safe)} L</dd><dt>Ullage</dt><dd class="${over ? 'loss' : ''}">${over ? fmt0(s.inventory - safe) + ' L over' : fmt0(ull) + ' L'}</dd>
        <dt>Last sounding</dt><dd>${esc(s.lastSounding ? s.lastSounding.slice(5) : '—')}${s.lastMm != null ? ' · ' + fmt0(s.lastMm) + ' mm' : ''}</dd>
        <dt>Gain / loss</dt><dd class="${glClass(s.gl15)}">${fmtSigned(s.gl15)} L</dd><dt>GL %</dt><dd class="${glClass(s.gl15)}">${fmtPct(s.glPct)}</dd></dl>${over ? '<span class="chip check">Above safe volume</span> ' : ''}${st.key === 'ok' ? '' : `<span class="chip ${st.key}">${esc(st.label)}</span>`}</div>
    </a>`;
  }
  let phaseF = 'all';
  const inPhase = (t) => phaseF === 'all' || t.phase === Number(phaseF);
  function dashboard() {
    const L = ledgers().filter((l) => inPhase(l.tank)), totals = productTotals(L), today = meta.today, voided = new Set(store.voided());
    const order = ['DIESEL', 'MOGAS', 'ETHANOL', 'CME'].filter((p) => totals[p]), all = Object.values(totals), sum = (k) => all.reduce((a, o) => a + o[k], 0);
    const safeT = {}; L.forEach((l) => { const o = (safeT[l.tank.product] ??= { safe: 0, ull: 0 }), sv = safeOf(l.tank); o.safe += sv; o.ull += Math.max(0, sv - l.summary.inventory); });
    const safeSum = Object.values(safeT).reduce((a, o) => ({ safe: a.safe + o.safe, ull: a.ull + o.ull }), { safe: 0, ull: 0 });
    const issues = L.map((l) => ({ l, s: tankStatus(l.summary, meta) })).filter((x) => x.s.key !== 'ok');
    const tk = store.tickets().filter((t) => t.date === today && !voided.has(t.no)), litres = store.ticketEvents().filter((e) => e.date === today && !voided.has(e.ticket) && e.role !== 'blend').reduce((a, e) => a + e.volume, 0);
    const shown = new Set(L.map((l) => l.tank.no)), done = new Set(store.events().filter((e) => e.type === 'sounding' && e.date === today && shown.has(e.tank)).map((e) => e.tank)).size;
    const idle = ledgers().filter((l) => !store.events().some((e) => e.tank === l.tank.no)).length;      /* tanks with no entry yet */
    main().innerHTML = `
    <div class="pagehead"><div><h1>Overview</h1><span class="muted">${esc(meta.company)} · ${esc(meta.period)} · report as of ${esc(meta.reportDate)} </span></div>
      <div class="actions" style="margin:0"><button class="btn primary" type="button" data-open="sounding">+ Daily sounding</button> <button class="btn" type="button" data-open="receipt">+ Tank movement</button> <button class="btn" type="button" data-xlimport="1" title="Upload the TMR import template (.xlsx) with the real soundings and tank movements">Upload Excel</button> <a class="btn" href="tmr_template.php" download>Download template</a>${idle ? `<button class="btn" type="button" data-fromplanner="1" title="Give every tank that has no entry yet an opening balance equal to its Current Volume in Fuel Tank Loading">Start from Fuel Tank Loading (${idle} tanks)</button>` : ''}</div></div>
    
    <div class="stats">
      <div><span>Dispatches today</span><b>${tk.length}</b><small>tickets on ${esc(today)}</small></div>
      <div><span>Dispatched today</span><b>${fmt0(litres)}</b><small>liters, recorded automatically</small></div>
      <div><span>Soundings today</span><b>${done}/${L.length}</b><small><a href="#tmr-tanks">${done < L.length ? 'record the rest' : 'all done'}</a></small></div>
      <div><span>Tanks to check</span><b class="${issues.length ? 'loss' : ''}">${issues.length}</b><small>gain/loss of ${meta.glLimitPct}% or more, or no reading</small></div>
    </div>
    <div class="ovgrid"><div class="ovmain">
    <h2>Stock and ullage by product</h2>
    <div class="mix" role="img" aria-label="Stock and ullage by product, measured against each tank's safe volume. Solid is fuel in stock, striped is room left up to the safe volume.">${order.map((p) => { const o = safeT[p]; return `<div class="mixp p-${p}" style="flex:${Math.max(o.safe, 1)}" title="${esc(p)}: ${fmt0(totals[p].inventory)} L in stock, ${fmt0(o.ull)} L ullage to safe volume"><i class="stk" style="flex:${Math.max(Math.min(totals[p].inventory, o.safe), 0)}"></i><i class="ull" style="flex:${Math.max(o.ull, 0)}"></i></div>`; }).join('')}</div>
    <div class="legend">${order.map((p) => { const o = safeT[p], f = o.safe ? Math.min(100, (totals[p].inventory / o.safe) * 100) : 0; return `<div class="p-${p}"><span>${productChip(p)}</span><b>${fmt0(totals[p].inventory)} L</b><small class="ull">Ullage to safe volume <b>${fmt0(o.ull)} L</b></small><div class="cap" role="img" aria-label="${esc(p)} tanks ${f.toFixed(0)} percent of safe volume"><i style="width:${f.toFixed(1)}%"></i></div><small class="muted">${f.toFixed(0)}% of safe volume</small><small class="${glClass(totals[p].gl)}">GL ${fmtSigned(totals[p].gl)} L (${fmtPct(totals[p].glPct)})</small></div>`; }).join('')}
      <div><span>Total</span><b>${fmt0(sum('inventory'))} L</b><small class="ull">Ullage to safe volume <b>${fmt0(safeSum.ull)} L</b></small><div class="cap" role="img" aria-label="All tanks ${safeSum.safe ? Math.min(100, (sum('inventory') / safeSum.safe) * 100).toFixed(0) : 0} percent of safe volume"><i style="width:${safeSum.safe ? Math.min(100, (sum('inventory') / safeSum.safe) * 100).toFixed(1) : 0}%;background:var(--brand)"></i></div><small class="muted">${safeSum.safe ? Math.min(100, (sum('inventory') / safeSum.safe) * 100).toFixed(0) : 0}% of safe volume</small></div></div>
    <h2>Tanks</h2>
    <div class="toolbar" role="group" aria-label="Show tanks"><span class="muted">Show</span>${[['all', 'All tanks'], ['1', 'Phase 1'], ['2', 'Phase 2']].map(([k, n]) => `<button type="button" class="btn sm ${phaseF === k ? 'primary' : ''}" data-phase="${k}" aria-pressed="${phaseF === k}">${n}</button>`).join('')}<span class="muted">${L.length} tank${L.length === 1 ? '' : 's'} shown${phaseF === 'all' ? '' : ' · tanks that are in neither phase appear under All tanks'}</span></div>
    <div class="tanks-grid">${L.map(gaugeTile).join('')}</div>
    </div><aside class="ovside">
<section class="panel attn"><h2>Needs attention (${issues.length})</h2>${issues.length ? `<div class="tablewrap"><table><tbody>${issues.map(({ l, s }) => `<tr class="clickable" data-go="#tmr-ledger-${l.tank.no}"><td><b>Tank ${l.tank.no}</b></td><td>${productChip(l.tank.product)}</td><td>${statusChip(s)}</td>
        <td class="muted">${s.key === 'check' ? `GL ${fmtPct(l.summary.glPct)}` : s.key === 'missing' ? `last reading ${esc(l.summary.lastSounding)}` : ''}</td></tr>`).join('')}</tbody></table></div>` : '<p class="muted">Nothing to check. Every tank has a reading and its gain/loss is within the limit.</p>'}
        <p class="muted" style="margin:10px 0 0;font-size:12px">Gain/loss must be under ±${meta.glLimitPct}% of volume handled (opening + receipts).</p></section>
<section class="panel ltentry"><div class="toolbar" style="margin-bottom:6px"><h2 class="grow" style="margin:0">Latest entries</h2><a href="#tmr-log">Open the log</a></div>${logTable(logRows().slice(0, 7), true)}</section>
    </aside></div>`;
    $$('[data-phase]').forEach((b) => (b.onclick = () => { phaseF = b.dataset.phase; dashboard(); }));
    bindRowLinks();
  }

  /* =====================================================================
     LOG: every particular in one list (dispatches from tickets, soundings, receipts, transfers)
     ===================================================================== */
  const kindOf = (e) => (e.type === 'sale' ? 'dispatch' : e.type === 'sounding' ? 'sounding' : e.type === 'receipt' ? 'receipt' : e.type.startsWith('pig') ? 'pigging' : e.type.startsWith('other') ? 'other' : 'transfer');
  const KIND_LABEL = { dispatch: 'Sales', sounding: 'Sounding', receipt: 'Vessel', transfer: 'Tank transfer', pigging: 'Pigging', other: 'Other' };
  let lg = { kind: 'all', tank: '', q: '', day: '', limit: 60 };
  function logRows() {
    const voided = new Set(store.voided()), calc = new Map();
    ledgers().forEach((l) => l.rows.forEach((r) => calc.set(r.ev.id, r)));
    return store.events().filter((e) => e.type !== 'opening' && e.type !== 'transfer_in')
      .map((e) => ({ e, kind: kindOf(e), void: !!(e.ticket && voided.has(e.ticket)), r: calc.get(e.id) }))
      .sort((a, b) => b.e.date.localeCompare(a.e.date) || (b.e.time || '').localeCompare(a.e.time || '') || ((b.e.seq ?? 1e9) - (a.e.seq ?? 1e9)));
  }
  function particulars(x) {
    const e = x.e, bits = [];
    if (x.kind === 'dispatch') { bits.push(e.ticket ? (e.role === 'blend' ? 'Blend component' : e.role === 'direct' ? 'Ethanol sale' : 'Product') + (e.products ? ' · ' + e.products.join('/') : '') : 'Sales (before connection)'); }
    else if (x.kind === 'sounding') bits.push(`${fmt0(e.mm)} mm · ${fmt1(e.temp)}°C` + (e.onDuty ? ' · ' + e.onDuty : '') + (e.water ? ` · water ${fmt0(e.water)} L` : ''));
    else if (x.kind === 'receipt') bits.push([e.vessel, e.voyage, e.supplier].filter(Boolean).join(' · ') || 'Receipt', ...(e.qtyBefore != null ? [`before ${fmt0(e.qtyBefore)} L`, `remaining ${fmt0(e.qtyRemain)} L`, `discharged ${fmt0(e.qtyDischarge)} L`] : []), ...[['ETRD', e.etrd], ['WC', e.wcBir], ['DR', e.drBir], ['RR', e.rr]].filter((p) => p[1]).map((p) => p.join(' ')));
    else if (x.kind === 'pigging' || x.kind === 'other') bits.push(e.label || 'CARGOLINE PIGGING');
    else bits.push((e.label && !e.pair ? e.label : `Tank ${e.type === 'transfer_out' ? e.tank + ' → Tank ' + e.pair : e.pair + ' → Tank ' + e.tank}`) + (e.openVol != null ? ` · opening ${fmt0(e.openVol)} L · closing ${fmt0(e.closeVol)} L` : ''));
    return bits.map(esc).join(' · ') + fileLinks(e);
  }
  const fileSize = (n) => (n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB');
  const fileLinks = (e) => (e.files && e.files.length ? `<div class="att-links">${e.files.map((f) => `<a href="tmr_file.php?id=${f.id}" target="_blank" rel="noopener" title="${esc(f.name)} (${fileSize(f.size)})">&#128206; ${esc(f.name)}</a>`).join(' ')}</div>` : '');
  function logTable(rows, compact, scroll) {
    if (!rows.length) return '<div class="empty">Nothing matches. Clear a filter or search for something else.</div>';
    const dash = '<span class="dim">—</span>';
    return `<div class="dtwrap ${scroll ? 'scrolly' : ''}"><table class="dt ${compact ? 'cmp' : ''}"><thead><tr><th>${compact ? 'When' : 'Date'}</th>${compact ? '' : '<th>Time</th>'}<th>Type</th><th>Tank</th>${compact ? '' : '<th>Particulars</th>'}${compact ? '' : '<th>Ticket</th><th>Customer</th><th>Plate</th><th>Driver</th><th>Authority / SO</th><th>Gantry</th><th>DR</th>'}<th class="num">AIR (L)</th>${compact ? '' : '<th class="num">15°C (L)</th><th class="num">Gain / (loss) 15°C</th><th>Source</th>'}</tr></thead><tbody>
    ${rows.map((x) => {
      const e = x.e, v = x.r, snd = x.kind === 'sounding', out = OUT_TYPES.includes(e.type);
      const air = snd ? v?.actual.air : e.volume, c15 = snd ? v?.actual.c15 : e.volume * (e.vcf != null ? e.vcf : e.temp != null ? vcf(e.density, e.temp) : 1);
      return `<tr class="${x.void ? 'voided' : ''} ${snd ? 'sound' : ''}"><td><b>${compact ? esc(e.date.slice(5)) : esc(e.date)}</b>${compact ? `<div class="sub">${esc(e.time || '')}</div>` : ''}</td>${compact ? '' : `<td class="muted">${esc(e.time || '')}</td>`}<td>${compact ? typeIcon(x.kind) : typePill(x.kind)}</td><td>${tankPill(e.tank ? store.tank(e.tank)?.product || '' : '', e.tank)}</td>${compact ? '' : `<td class="wrapc">${particulars(x)}</td>`}
      ${compact ? '' : `<td>${e.ticket ? '<b>#' + esc(e.ticket) + '</b>' : dash}</td><td>${esc(e.customer || '') || dash}</td><td>${esc(e.plate || '') || dash}</td><td>${esc(e.driver || '') || dash}</td><td>${esc([e.authority, e.so].filter(Boolean).join(' · ')) || dash}</td><td>${esc(e.gantry || '') || dash}</td><td class="muted">${esc(e.dr || '') || dash}</td>`}
      <td class="num strong ${snd ? '' : out ? 'outv' : 'inv'}">${snd ? '' : out ? '−' : '+'}${fmt0(air)}</td>
      ${compact ? '' : `<td class="num muted">${fmt0(c15)}</td><td class="num">${snd && v ? glBadge(v.gl.c15) : e.topup && !x.void ? `<span title="Truck top up (display only, not part of the tank gain/loss)">${glBadge(-e.topup)}<div class="sub">top-up</div></span>` : ''}</td><td>${x.void ? '<span class="chip check">Voided</span>' : e.source === 'ticket' ? '<span class="chip ok">Auto</span>' + (e.provisional ? ' <span class="chip missing" title="No loading temperature on the ticket yet. The 15°C volume uses the tank\'s last sounding temperature.">est. temp</span>' : '') : e.source === 'legacy' ? '<span class="dim">Earlier</span>' : e.id && !String(e.id).startsWith('demo') ? '<span class="chip info">Typed in</span>' : '<span class="dim">Earlier</span>'}</td>`}</tr>`;
    }).join('')}</tbody></table></div>`;
  }
  function logPage() {
    const all = logRows(), match = (x) => (!lg.tank || String(x.e.tank) === lg.tank || String(x.e.pair) === lg.tank) && (!lg.day || x.e.date === lg.day) && (!lg.q || Object.values(x.e).join(' ').toLowerCase().includes(lg.q.toLowerCase()));
    const base = all.filter(match), rows = base.filter((x) => lg.kind === 'all' || x.kind === lg.kind), n = (k) => (k === 'all' ? base.length : base.filter((x) => x.kind === k).length);
    main().innerHTML = `
    <div class="pagehead"><div><h1>Log</h1><span class="muted">Every particular in one list. Dispatches are written by Loading Tickets, the rest are typed in <a href="#tmr-tanks">Tanks</a>.</span></div><div class="actions" style="margin:0"></div></div>
    <div class="filters"><div class="seg" role="group" aria-label="Type">${[['all', 'All'], ['dispatch', 'Sales'], ['sounding', 'Soundings'], ['receipt', 'Vessel'], ['transfer', 'Transfers'], ['pigging', 'Pigging'], ['other', 'Other']].map(([k, t]) => `<button type="button" data-k="${k}" class="${lg.kind === k ? 'on' : ''}">${t}<small>${n(k)}</small></button>`).join('')}</div>
      <label style="flex-direction:row;align-items:center;gap:8px">Tank <select id="lg-tank"><option value="">All</option>${DATA.tanks.map((t) => `<option value="${t.no}" ${lg.tank === String(t.no) ? 'selected' : ''}>Tank ${t.no} · ${t.product}</option>`).join('')}</select></label>
      <label style="flex-direction:row;align-items:center;gap:8px">Day <input id="lg-day" type="date" value="${esc(lg.day)}"></label>
      <label style="flex-direction:row;align-items:center;gap:8px;flex:1;min-width:200px">Search <input id="lg-q" type="search" style="flex:1" placeholder="ticket, plate, driver, customer, vessel…" value="${esc(lg.q)}"></label></div>
    ${logTable(rows.slice(0, lg.limit), false, true)}
    <div class="actions"><span class="muted">Showing ${Math.min(lg.limit, rows.length)} of ${rows.length}</span>${rows.length > lg.limit ? '<button class="btn" id="lg-more" type="button">Show 100 more</button>' : ''}</div>`;
    $$('[data-k]').forEach((b) => (b.onclick = () => { lg.kind = b.dataset.k; lg.limit = 60; logPage(); }));
    $('#lg-tank').onchange = (e) => { lg.tank = e.target.value; lg.limit = 60; logPage(); };
    $('#lg-day').onchange = (e) => { lg.day = e.target.value; lg.limit = 60; logPage(); };
    $('#lg-q').onchange = (e) => { lg.q = e.target.value; lg.limit = 60; logPage(); const q = $('#lg-q'); q.focus(); q.setSelectionRange(q.value.length, q.value.length); };
    const m = $('#lg-more'); if (m) m.onclick = () => { lg.limit += 100; logPage(); };
  }

  function describe(ev) {
    switch (ev.type) {
      case 'opening': return 'OPENING BALANCE';
      case 'sounding': return `SOUNDING · ${esc(ev.mm)} mm`;
      case 'sale': return ev.ticket ? `SALES · TKT #${esc(ev.ticket)} · ${esc(ev.customer || '')} · ${esc(ev.plate || '')}${ev.driver ? ' · ' + esc(ev.driver) : ''}` : 'SALES – LOADING TRUCK';
      case 'receipt': return ev.label ? esc(ev.label) : `VESSEL · ${esc(ev.vessel || '')} ${esc(ev.voyage || '')}${ev.supplier ? ' · ' + esc(ev.supplier) : ''}`;
      case 'transfer_out': return ev.pair ? `TANK TRANSFER ${esc(ev.tank)} TO ${esc(ev.pair)}` : esc(ev.label || 'TRANSFER OUT');
      case 'transfer_in': return ev.pair ? `TANK TRANSFER ${esc(ev.pair)} TO ${esc(ev.tank)}` : esc(ev.label || 'TRANSFER IN');
      case 'pig_in': return esc(ev.label || 'CARGOLINE PIGGING') + ' (line to tank)';
      case 'pig_out': return esc(ev.label || 'CARGOLINE PIGGING') + ' (tank to line)';
      case 'other_in': case 'other_out': return esc(ev.label || 'OTHER');
      default: return esc(ev.type);
    }
  }
  function ledger(no) {
    const t = store.tank(no);
    if (!t) { main().innerHTML = '<div class="banner bad">Tank not found.</div>'; return; }
    const l = buildLedger(t, store.events()), s = l.summary;
    main().innerHTML = `
    <div class="crumbs"><a href="#tmr-tanks">Tanks</a> › Tank ${t.no}</div>
    <div class="toolbar"><div class="grow"><h1>Tank ${t.no} · ${productChip(t.product)}</h1>
      <span class="muted">${esc(t.label)} · table 0–${fmt0(t.maxDip)} mm (${fmt0(t.capacity)} L) · reference height ${fmt0(t.refCalib)} mm · density ${t.density}</span></div>
      <button class="btn" type="button" data-open="sounding" data-tank="${t.no}">+ Sounding</button><button class="btn" type="button" data-open="receipt" data-tank="${t.no}">+ Receipt</button></div>
    <div class="grid cards" style="margin-bottom:14px">
      <div class="card"><div class="name">Book now (AIR)</div><div class="big">${fmt0(s.inventory)}</div><span class="muted">of ${fmt0(t.capacity)} L</span></div>
      <div class="card"><div class="name">Gain / (loss) 15°C</div><div class="big ${glClass(s.gl15)}">${fmtSigned(s.gl15)}</div><span class="muted">${fmtPct(s.glPct)} of ${fmt0(s.handled15)} L handled</span></div>
      <div class="card"><div class="name">Status</div><div class="big" style="font-size:20px">${statusChip(tankStatus(s, meta))}</div><span class="muted">${s.soundings} soundings · last ${esc(s.lastSounding || '—')}</span></div>
    </div>
    <div class="tablewrap scrolly ledgerwrap"><table>
      <thead>
        <tr><th colspan="3"></th><th colspan="2" class="group">Product specs</th><th colspan="2" class="group">Received</th><th colspan="2" class="group">Dispatched</th><th colspan="2" class="group">Book balance</th><th colspan="3" class="group">Actual (sounding)</th><th colspan="2" class="group">Gain / (loss)</th></tr>
        <tr><th>Date</th><th>Time</th><th>Particulars</th><th class="num">Temp °C</th><th class="num">VCF</th><th class="num">AIR</th><th class="num">15°C</th><th class="num">AIR</th><th class="num">15°C</th><th class="num">AIR</th><th class="num">15°C</th><th class="num">mm</th><th class="num">AIR</th><th class="num">15°C</th><th class="num">AIR</th><th class="num">15°C</th></tr>
      </thead>
      <tbody>${l.rows.map((r) => {
      const e = r.ev, snd = e.type === 'sounding'; return `
        <tr class="${snd ? 'sound' : ''} ">
          <td>${esc(e.date)}</td><td>${esc(e.time || '')}</td><td>${describe(e)}${e.source === 'ticket' ? ' <span class="chip ok">auto</span>' : ''}</td>
          <td class="num">${e.temp != null ? fmt1(e.temp) : ''}</td><td class="num">${e.temp != null ? fmt4(r.vcf) : ''}</td>
          <td class="num">${r.rec ? fmt0(r.rec.air) : ''}</td><td class="num">${r.rec ? fmt0(r.rec.c15) : ''}</td>
          <td class="num">${r.disp ? fmt0(r.disp.air) : ''}</td><td class="num">${r.disp ? fmt0(r.disp.c15) : ''}</td>
          <td class="num">${fmt0(snd ? r.book.air : r.adjusted.air)}</td><td class="num">${fmt0(snd ? r.book.c15 : r.adjusted.c15)}</td>
          <td class="num">${snd ? fmt0(e.mm) : ''}</td><td class="num">${snd ? fmt0(r.actual.air) : ''}</td><td class="num">${snd ? fmt0(r.actual.c15) : ''}</td>
          <td class="num ${snd ? glClass(r.gl.air) : ''}">${snd ? fmtSigned(r.gl.air) : ''}</td><td class="num ${snd ? glClass(r.gl.c15) : ''}">${snd ? fmtSigned(r.gl.c15) : ''}</td></tr>`;
    }).join('')}</tbody>
      <tfoot><tr><td colspan="5">MONTH TOTAL</td><td class="num">${fmt0(s.received.air)}</td><td class="num">${fmt0(s.received.c15)}</td><td class="num">${fmt0(s.dispatched.air)}</td><td class="num">${fmt0(s.dispatched.c15)}</td><td colspan="5"></td><td class="num">${fmtSigned(s.glAir)}</td><td class="num">${fmtSigned(s.gl15)}</td></tr></tfoot>
    </table></div>
    <p class="muted" style="font-size:12px">Blue rows are the daily soundings. On a sounding row, "Book" is what the paperwork says and "Actual" is what the dipstick says. The difference is the gain/loss. After that row the book restarts from the actual number.</p>`;
  }

  /* ---------- forms ---------- */
  const tankOptions = (sel, filter = () => true) => DATA.tanks.filter(filter).map((t) => `<option value="${t.no}" ${String(sel) === String(t.no) ? 'selected' : ''}>Tank ${t.no} · ${t.product}</option>`).join('');
  const val = (f, n) => f.elements[n]?.value ?? '';
  const field = (label, input, hint = '') => `<label>${label}${input}${hint ? `<small>${hint}</small>` : ''}</label>`;
  function closeModal(quiet) {
    const m = $('#modal'); if (!m) return;
    m.remove(); document.body.style.overflow = '';
    if (!quiet && /^#tmr-(ops-|tanks-|sounding|receipt)/.test(location.hash)) location.hash = '#tmr-tanks';
  }
  /* Sounding / Tank movement close only with X or Cancel. A click outside (or Esc) just shakes the form. */
  function shakeModal() {
    const box = $('#modal .modal'); if (!box) return;
    box.classList.remove('shake'); void box.offsetWidth; box.classList.add('shake');   /* restart the animation on every click */
    clearTimeout(box.shakeTimer); box.shakeTimer = setTimeout(() => box.classList.remove('shake'), 400);
  }
  function formShell(title, intro, body, cls = '') {
    closeModal(true);
    const m = document.createElement('div'); m.id = 'modal'; m.className = 'modal-bg';
    m.innerHTML = `<div class="modal ${cls}" role="dialog" aria-modal="true" aria-label="${esc(title)}"><div class="modal-h"><h2>${esc(title)}</h2><button type="button" class="x" data-close aria-label="Close">×</button></div>${intro ? `<p class="muted">${intro}</p>` : ''}<form novalidate>${body}</form></div>`;
    $('#tmr').appendChild(m); document.body.style.overflow = 'hidden';
    m.addEventListener('mousedown', (e) => { if (e.target === m) { e.preventDefault(); shakeModal(); } });
    $$('[data-close]', m).forEach((b) => (b.onclick = () => closeModal()));
    return $('form', m);
  }
  const openForm = (kind, tank) => (kind === 'receipt' ? receipt(tank) : sounding(tank));
  const saved = () => { closeModal(true); toast('Saved to the TMR.'); if (/^#tmr-(ops-|tanks-|sounding|receipt)/.test(location.hash)) location.hash = '#tmr-tanks'; else route(); };

  const zoneWarn = (t, mm) => { const z = (t.zones || []).find((z) => mm >= z[0] && mm <= z[1]); return z ? `<div style="grid-column:1/-1" class="err">${fmt0(mm)} mm is inside Tank ${t.no}'s ${z[2]} (${fmt0(z[0])}–${fmt0(z[1])} mm). The certified table does not apply here. Re-check before saving.</div>` : ''; };
  /* ---------- helpers for the forms ---------- */
  const lastOf = (no, key) => { const evs = sortEvents(store.events().filter((e) => e.tank === no)); for (let i = evs.length - 1; i >= 0; i--) if (evs[i][key] != null) return evs[i]; return null; };

  /** Tank list with a search box: type "T5", "mogas" or "ethanol", or open the list with the arrow. */
  function makeCombo(root, initial, onPick) {
    root.classList.add('cb');
    root.innerHTML = '<input type="text" role="combobox" aria-expanded="false" aria-autocomplete="list" autocomplete="off" placeholder="Search tank or product" aria-label="Tank"><button type="button" class="cbbtn" tabindex="-1" aria-label="Show tank list">▾</button><ul class="cbl" role="listbox" hidden></ul>';
    const inp = $('input', root), ul = $('ul', root), btn = $('button', root), tanks = DATA.tanks;
    let sel = Number(initial), hi = 0, items = [];
    const lab = (t) => 'Tank ' + t.no + ' · ' + t.product, byNo = (n) => tanks.find((t) => t.no === n);
    const show = (q) => {
      q = (q || '').trim().toLowerCase().replace(/^tank\s*/, '').replace(/^t(?=\d)/, '');
      items = tanks.filter((t) => !q || String(t.no).startsWith(q) || t.product.toLowerCase().includes(q));
      hi = Math.max(0, items.findIndex((t) => t.no === sel));
      ul.innerHTML = items.length ? items.map((t, i) => `<li role="option" data-t="${t.no}" aria-selected="${i === hi}"><span class="prod p-${esc(t.product)}">Tank ${t.no}</span><span class="muted">${esc(t.product)}</span><small>${fmt0(t.capacity)} L</small></li>`).join('') : '<li class="none">No tank matches</li>';
      ul.hidden = false; inp.setAttribute('aria-expanded', 'true');
    };

    const hide = () => { ul.hidden = true; inp.setAttribute('aria-expanded', 'false'); inp.value = lab(byNo(sel)); };
    const pick = (n) => { sel = n; hide(); onPick(n); };
    const mark = () => $$('li[data-t]', ul).forEach((li, i) => { li.setAttribute('aria-selected', i === hi); if (i === hi) li.scrollIntoView({ block: 'nearest' }); });
    inp.value = lab(byNo(sel));
    inp.addEventListener('focus', () => { inp.select(); show(''); });
    inp.addEventListener('input', (e) => { e.stopPropagation(); show(inp.value); });
    inp.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown') { e.preventDefault(); if (ul.hidden) show(''); else { hi = Math.min(items.length - 1, hi + 1); mark(); } }
      else if (e.key === 'ArrowUp') { e.preventDefault(); hi = Math.max(0, hi - 1); mark(); }
      else if (e.key === 'Enter' && !ul.hidden) { e.preventDefault(); if (items[hi]) pick(items[hi].no); }
      else if (e.key === 'Escape' && !ul.hidden) { e.preventDefault(); e.stopPropagation(); hide(); }
    });
    inp.addEventListener('blur', () => setTimeout(hide, 120));
    btn.addEventListener('mousedown', (e) => { e.preventDefault(); if (ul.hidden) inp.focus(); else hide(); });
    ul.addEventListener('mousedown', (e) => { e.preventDefault(); const li = e.target.closest('li[data-t]'); if (li) pick(Number(li.dataset.t)); });
  }

  const DUTY = '';
  const nowHM = () => { const d = new Date(); return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); };
  /** VCF box: fills itself from Table 54B while density / temperature change, stays editable. */
  function vcfBox() {
    return `<label>VCF<span class="vrow"><input id="v-vcf" name="vcf" type="number" step="0.0001" required><button type="button" class="linkbtn" id="v-auto" hidden>Reset to auto</button></span><small id="v-note"></small></label>`;
  }

  function vcfWire(form, onChange) {
    let manual = false;
    const auto = () => { const d = num(val(form, 'density')), t = num(val(form, 'temp')); return Number.isFinite(d) && Number.isFinite(t) && d > 0.5 && d < 1.1 ? vcf(d, t) : null; };
    const sync = () => { const a = auto(); if (!manual) form.elements.vcf.value = a == null ? '' : a.toFixed(4); $('#v-note').textContent = manual ? 'Edited by hand' : 'Auto from Table 54B'; $('#v-auto').hidden = !manual; };
    $('#v-auto').onclick = () => { manual = false; sync(); onChange(); };
    return { input: (e) => { if (e.target.id === 'v-vcf') manual = true; sync(); }, reset: () => { manual = false; sync(); } };
  }

  function sounding(preTank) {
    const form = formShell('Daily sounding', 'Enter the dipstick reading. The screen converts it to liters and shows the gain/loss before you save. Soundings are normally taken at 8:00 before loading.', `
    <div class="row"><label>Tank<span id="s-cb"></span></label><input type="hidden" name="tank" value="${preTank || DATA.tanks[0].no}">
      ${field('Date', `<input id="s-date" type="date" name="date" value="${meta.today}">`)}${field('Time', `<input id="s-time" type="time" name="time" value="${nowHM()}">`)}</div>
    <div class="row">${field('Inventory on duty', `<input id="s-duty" name="onDuty" maxlength="40" autocomplete="off" required>${DUTY}`, 'Who took the reading')}
      ${field('Sounding (mm)', `<input id="s-mm" name="mm" type="number" step="1" min="0" inputmode="numeric" required>`, 'Height of the fuel on the dipstick (innage)')}
      ${field('Reference height measured (mm)', `<input id="s-ref" name="ref" type="number" step="1">`, 'Used for the deflection check')}
      ${field('Temperature (°C)', `<input id="s-temp" name="temp" type="number" step="0.1" required>`)}
      ${field('Density @15°C', `<input id="s-dens" name="density" type="number" step="0.0001" required>`, '<span id="s-dhint"></span>')}
      ${vcfBox()}</div>
    <div class="preview" id="pv"></div><div id="err" class="err" role="alert"></div>
    <div class="actions"><button class="btn primary" id="s-save" type="submit">Save sounding</button><button class="btn" type="button" data-close>Cancel</button></div>`);
    const hidden = form.elements.tank, tankNow = () => store.tank(hidden.value);
    const vf = vcfWire(form, () => update());
    const setDefaults = () => {
      const t = tankNow(), ld = lastOf(t.no, 'density'), lr = lastOf(t.no, 'refMeasured'), lt = lastOf(t.no, 'temp'), lb = lastOf(t.no, 'onDuty');
      form.elements.density.value = ld ? ld.density : t.density; form.elements.temp.value = lt ? lt.temp : 30;
      form.elements.ref.value = lr ? lr.refMeasured : (t.refCalib ?? '');
      $('#s-dhint').textContent = ld ? `From the ${ld.date} entry. You can change it.` : 'Usual value for this product. You can change it.';
      vf.reset();
    };

    const draft = () => ({
      id: store.uid(), type: 'sounding', tank: Number(hidden.value), date: val(form, 'date'), time: val(form, 'time') || nowHM(), mm: num(val(form, 'mm')), temp: num(val(form, 'temp')),
      density: num(val(form, 'density')), vcf: num(val(form, 'vcf')), refMeasured: num(val(form, 'ref')), water: 0, pipeline: 0, onDuty: val(form, 'onDuty').trim().toUpperCase()
    });

    function update() {
      const d = draft(), t = store.tank(d.tank), err = [];
      if (!d.date) err.push('Pick a date.');
      if (!d.onDuty) err.push('Enter who took the reading (inventory on duty).');
      if (!Number.isFinite(d.mm) || d.mm < 0) err.push('Enter the sounding in mm.');
      else if (d.mm > t.maxDip) err.push(`The calibration table for Tank ${t.no} stops at ${fmt0(t.maxDip)} mm. Check the reading.`);
      if (!Number.isFinite(d.temp)) err.push('Enter the temperature.');
      if (!Number.isFinite(d.density) || d.density < 0.5 || d.density > 1.1) err.push('Density should be between 0.500 and 1.100.');
      if (!Number.isFinite(d.vcf) || d.vcf < 0.9 || d.vcf > 1.1) err.push('VCF should be between 0.9000 and 1.1000.');
      $('#err').innerHTML = err.map(esc).join('<br>');
      if (err.length) { $('#pv').innerHTML = '<div><span>Preview</span><b class="muted">fill in the fields above</b></div>'; $('#s-save').textContent = 'Save sounding'; return null; }
      const L = buildLedger(t, [...store.events(), d]), row = L.rows.find((r) => r.ev === d), g = row.gl;
      const pct = L.summary.handled15 ? (g.air / L.summary.handled15) * 100 : 0, bad = Math.abs(pct) >= meta.glLimitPct;
      $('#pv').innerHTML = `
      <div><span>Actual volume (AIR)</span><b>${fmt0(row.actual.air)} L</b></div><div><span>VCF</span><b>${fmt4(row.vcf)}</b></div>
      <div><span>Actual volume (15°C)</span><b>${fmt0(row.actual.c15)} L</b></div><div><span>Book before reset (AIR)</span><b>${fmt0(row.book.air)} L</b></div>
      <div><span>Gain / (loss) AIR</span><b class="${glClass(g.air)}">${fmtSigned(g.air)} L</b></div><div><span>Gain / (loss) 15°C</span><b class="${glClass(g.c15)}">${fmtSigned(g.c15)} L</b></div>
      <div><span>Deflection</span><b>${row.deflection} mm</b></div>
      ${zoneWarn(t, d.mm)}
      ${bad ? `<div style="grid-column:1/-1" class="err">GL is ${fmtPct(pct)} of volume handled, the limit is under ±${meta.glLimitPct}%. Re-check the reading before saving.</div>` : ''}`;
      $('#s-save').textContent = bad ? 'Save anyway' : 'Save sounding';
      return d;
    }

    makeCombo($('#s-cb'), hidden.value, (n) => { hidden.value = n; setDefaults(); update(); });
    form.oninput = (e) => { vf.input(e); update(); };
    setDefaults(); update();
    form.onsubmit = (e) => { e.preventDefault(); const d = update(); if (!d) return; store.addEntries([d]); saved(); };
  }

  function receipt(preTank) {
    const svg = (p) => `<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${p}</svg>`;
    const ICON = {
      ship: svg('<path d="M12 3v7"/><path d="M8 7h8"/><path d="M3 14l2 6h14l2-6-9-3z"/>'),
      swap: svg('<path d="M3 12h13"/><path d="m12 6 6 6-6 6"/><path d="M21 4v16"/>'),
      eye: svg('<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>')
    };
    const fld = (label, input, hint = '', cls = '') => `<label class="${cls}">${label}${input}${hint ? `<small class="hint">${hint}</small>` : ''}</label>`;
    const unit = (input, u) => `<span class="unit">${input}<i>${u}</i></span>`;
    const EMPTY_PV = `<div class="tm-pv-empty"><span class="tm-pv-ico">${ICON.eye}</span><p><small>PREVIEW</small><span>Fill in the volume and temperature to see the standard volume.</span></p></div>`;
    const form = formShell('Tank movement', '', `
    <div class="tm-seg" role="radiogroup" aria-label="Movement type">
      <label><input type="radio" name="kind" value="receipt" checked>${ICON.ship}<span>Vessel (ship)</span></label>
      <label><input type="radio" name="kind" value="transfer">${ICON.swap}<span>Tank to tank</span></label></div>

    <section class="tm-sec"><h3 id="h-route">Receiving tank and time</h3>
      <div class="tm-route" id="routeGrid" data-k="receipt">
        ${fld('<span id="l1">Tank</span>', `<select id="r-tank" name="tank">${tankOptions(preTank || DATA.tanks[0].no)}</select>`, '', 'tm-tank')}
        <span class="tm-arrow" id="toArrow" hidden>→</span>
        <span id="toWrap" hidden>${fld('To tank', '<select id="r-to" name="to"></select>')}</span>
        ${fld('Date', `<input id="r-date" type="date" name="date" value="${meta.today}">`)}
        ${fld('Time', `<input id="r-time" type="time" name="time" value="${nowHM()}">`, '', 'tm-time')}</div></section>

    <section class="tm-sec" id="rcvFields"><h3>Vessel details</h3>
      <div class="tm-row tm-c2">${fld('Vessel', '<input id="r-vessel" name="vessel" autocomplete="off">')}${fld('Voyage no.', '<input id="r-voy" name="voyage" autocomplete="off">')}</div></section>

    <section class="tm-sec" id="qtyFields"><h3>Discharge</h3>
      <div class="tm-row tm-c3">${fld('Qty before discharge (L)', '<input id="r-qb" name="qtyBefore" type="number" step="1" min="0" placeholder="0">')}${fld('Qty remaining on board (L)', '<input id="r-qr" name="qtyRemain" type="number" step="1" min="0" placeholder="0">')}
        ${fld('Qty discharge (L)', '<input id="r-qd" name="qtyDischarge" type="number" readonly tabindex="-1" placeholder="0">')}</div></section>

    <section class="tm-sec"><h3>Quantity and conditions</h3>
      <div class="tm-row">${fld('<span id="l-vol">Volume received</span>', unit('<input id="r-vol" class="big" name="volume" type="number" step="1" min="1" placeholder="0" required>', 'L'))}</div>
      <div class="tm-row tm-c3">${fld('Temperature', unit('<input id="r-temp" name="temp" type="number" step="0.1" required>', '°C'))}${fld('Density @15°C', '<input id="r-dens" name="density" type="number" step="0.0001" required>', '<span id="r-dhint"></span>')}${vcfBox()}</div></section>

    <section class="tm-sec" id="trFields" hidden><h3>Tank readings</h3>
      <div class="tm-cards">
        <div class="tm-card"><div class="tm-ch"><b class="tm-tag from">FROM</b><span id="c-from"></span></div><small class="tm-book" id="h-o1"></small>
          <div class="tm-row tm-c2">${fld('Opening (L)', '<input id="r-o1" name="open1" type="number" step="1" min="0" placeholder="0">')}${fld('Closing (L)', '<input id="r-c1" name="close1" type="number" readonly tabindex="-1" placeholder="0">')}</div></div>
        <div class="tm-card"><div class="tm-ch"><b class="tm-tag to">TO</b><span id="c-to"></span></div><small class="tm-book" id="h-o2"></small>
          <div class="tm-row tm-c2">${fld('Opening (L)', '<input id="r-o2" name="open2" type="number" step="1" min="0" placeholder="0">')}${fld('Closing (L)', '<input id="r-c2" name="close2" type="number" readonly tabindex="-1" placeholder="0">')}</div></div></div></section>

    <section class="tm-sec att" id="attWrap"><h3>Attachments <small>PDF, JPG, PNG, Word or Excel · up to 5 MB each · up to 20 files</small></h3>
      <div id="attList"></div><button class="btn sm" type="button" id="attAdd" title="Add another file">+ Add file</button></section>

    <div class="preview tm-pv" id="pv"></div><div id="err" class="err tm-err" role="alert"></div>
    <div class="tm-foot"><span class="tm-status" id="tm-status"></span>
      <span class="tm-btns"><button class="btn" type="button" data-close>Cancel</button><button class="btn primary" type="submit">Save movement</button></span></div>`, 'tm');
    const kind = () => form.elements.kind.value, vf = vcfWire(form, () => update());
    const manual = {};                                  /* fields the user typed in themselves (they are no longer filled in automatically) */
    const setIf = (name, v) => { if (!manual[name] && document.activeElement !== form.elements[name]) form.elements[name].value = v === '' || v == null ? '' : Math.round(v); };
    const tankLabel = (n) => { const t = store.tank(n); return t ? `Tank ${t.no} · ${t.product}` : '—'; };
    const FIELDS = ['tank', 'to', 'date', 'time', 'vessel', 'qtyBefore', 'qtyRemain', 'volume', 'temp', 'density', 'vcf', 'open1', 'open2'];
    /** Red border + message under each field that needs attention. */
    const showFe = (fe) => FIELDS.forEach((n) => {
      const el = form.elements[n], lb = el && el.closest('label'); if (!lb) return;
      let s = $('.fe', lb); const msg = fe[n] || '';
      if (msg && !s) { s = document.createElement('small'); s.className = 'fe'; s.setAttribute('role', 'alert'); lb.appendChild(s); }
      if (s) { s.textContent = msg; s.hidden = !msg; }
      lb.classList.toggle('bad', !!msg);
    });
    const layout = () => {
      const k = kind(), from = store.tank(val(form, 'tank'));
      $('#attWrap').hidden = k !== 'receipt';
      $('#toWrap').hidden = $('#toArrow').hidden = k !== 'transfer'; $('#rcvFields').hidden = k !== 'receipt'; $('#qtyFields').hidden = k !== 'receipt'; $('#trFields').hidden = k !== 'transfer';
      $('#routeGrid').dataset.k = k;
      $('#h-route').textContent = k === 'transfer' ? 'Route and time' : 'Receiving tank and time';
      $('#l1').textContent = k === 'transfer' ? 'From tank' : 'Tank';
      $('#l-vol').textContent = k === 'transfer' ? 'Volume transferred' : 'Volume received';
      if (k === 'transfer') form.elements.to.innerHTML = tankOptions(null, (t) => t.product === from.product && t.no !== from.no) || '<option value="">No other tank with this product</option>';
      manual.open1 = manual.open2 = false;
      const ld = lastOf(from.no, 'density'), lt = lastOf(from.no, 'temp');
      form.elements.density.value = ld ? ld.density : from.density; form.elements.temp.value = lt ? lt.temp : 30;
      $('#r-dhint').textContent = ld ? `From the ${ld.date} entry. You can change it.` : 'Usual value for this product.';
      vf.reset();
    };

    const drafts = () => {
      const base = { date: val(form, 'date'), time: val(form, 'time') || nowHM(), volume: num(val(form, 'volume')), temp: num(val(form, 'temp')), density: num(val(form, 'density')), vcf: num(val(form, 'vcf')) }, a = Number(val(form, 'tank'));
      if (kind() === 'receipt') {
        const v = val(form, 'vessel').trim(), qb = num(val(form, 'qtyBefore')), qr = num(val(form, 'qtyRemain')), ev = { id: store.uid(), type: 'receipt', tank: a, ...base, label: 'VESSEL' + (v ? ' – ' + v.toUpperCase() : ''), vessel: v, voyage: val(form, 'voyage').trim() };
        if (Number.isFinite(qb)) ev.qtyBefore = qb; if (Number.isFinite(qr)) ev.qtyRemain = qr; if (Number.isFinite(qb) && Number.isFinite(qr)) ev.qtyDischarge = qb - qr;
        return [ev];
      }

      const b = Number(val(form, 'to')), label = `TANK TRANSFER ${a} TO ${b}`;
      return [{ id: store.uid(), type: 'transfer_out', tank: a, pair: b, ...base, label }, { id: store.uid(), type: 'transfer_in', tank: b, pair: a, ...base, label }];
    };

    function update() {
      const ds = drafts(), d = ds[0], err = [], fe = {}; let pv = '';
      const had = () => err.length || Object.keys(fe).length;
      if (kind() === 'receipt') {                       /* ship side: discharge = before − remaining, and it fills the volume until the user types a different one */
        const qb = num(val(form, 'qtyBefore')), qr = num(val(form, 'qtyRemain')), ok = Number.isFinite(qb) && Number.isFinite(qr);
        form.elements.qtyDischarge.value = ok ? qb - qr : '';
        if (ok && !manual.volume && document.activeElement !== form.elements.volume) { form.elements.volume.value = qb - qr > 0 ? qb - qr : ''; d.volume = num(val(form, 'volume')); }
        if (!Number.isFinite(qb) || qb <= 0) fe.qtyBefore = 'Enter the Qty before discharge.';
        if (!Number.isFinite(qr) || qr < 0) fe.qtyRemain = 'Enter the Qty remaining on board.';
        if (ok && qr > qb) fe.qtyRemain = fe.qtyRemain || 'Qty remaining on board cannot be more than Qty before discharge.';
      }

      if (!d.date) fe.date = 'Pick a date.';
      if (!Number.isFinite(d.volume) || d.volume <= 0) fe.volume = 'Enter the volume.';
      if (!Number.isFinite(d.temp)) fe.temp = 'Enter the temperature.';
      if (!Number.isFinite(d.density) || d.density < 0.5 || d.density > 1.1) fe.density = 'Density should be between 0.500 and 1.100.';
      if (!Number.isFinite(d.vcf) || d.vcf < 0.9 || d.vcf > 1.1) fe.vcf = 'VCF should be between 0.9000 and 1.1000.';
      if (kind() === 'transfer' && !ds[1].tank) fe.to = 'Pick a destination tank.';
      if (!had() || Number.isFinite(d.volume)) {
        const evs = [...store.events(), ...ds], books = [];
        for (const x of ds) {
          const t = store.tank(x.tank); if (!t) continue;
          const L = buildLedger(t, evs), row = L.rows.find((r) => r.ev === x); if (!row) continue;
          books.push(x.type === 'transfer_out' ? row.adjusted.air + (x.volume || 0) : x.type === 'transfer_in' ? row.adjusted.air - (x.volume || 0) : null);
          if (had()) continue;
          if (L.rows.some((r) => r.adjusted.air < 0)) err.push(`Not enough fuel in Tank ${t.no}.`);
          if (L.rows.some((r) => r.adjusted.air > t.capacity)) err.push(`Tank ${t.no} cannot hold that much. It would reach ${fmt0(L.rows.reduce((m, r) => Math.max(m, r.adjusted.air), 0))} L and its capacity is ${fmt0(t.capacity)} L.`);
          if (t.safeFill && row.adjusted.air > t.safeFill && row.adjusted.air <= t.capacity) pv += `<div style="grid-column:1/-1" class="err">Tank ${t.no} would go above its safe fill volume (${fmt0(t.safeFill)} L, 95%).</div>`;
          pv += `<div><span>Tank ${t.no} book after (AIR)</span><b>${fmt0(row.adjusted.air)} L</b></div><div><span>Tank ${t.no} volume at 15°C</span><b>${fmt0((row.rec || row.disp).c15)} L</b></div>`;
        }

        if (kind() === 'transfer' && ds.length === 2) {   /* opening / closing volume of both tanks (opening starts from the tank's book balance, closing follows from the volume) */
          setIf('open1', books[0]); setIf('open2', books[1]);
          $('#h-o1').textContent = books[0] != null ? `Book balance: ${fmt0(books[0])} L` : ''; $('#h-o2').textContent = books[1] != null ? `Book balance: ${fmt0(books[1])} L` : '';
          const o1 = num(val(form, 'open1')), o2 = num(val(form, 'open2')), v = d.volume;
          form.elements.close1.value = Number.isFinite(o1) && Number.isFinite(v) ? Math.round(o1 - v) : ''; form.elements.close2.value = Number.isFinite(o2) && Number.isFinite(v) ? Math.round(o2 + v) : '';
          if (Number.isFinite(o1) && Number.isFinite(v) && o1 - v < 0) fe.open1 = 'Opening is less than the volume transferred.';
          ds[0].openVol = o1; ds[0].closeVol = o1 - v; ds[1].openVol = o2; ds[1].closeVol = o2 + v;
        }
      }
      if (kind() === 'transfer') { $('#c-from').textContent = tankLabel(ds[0].tank); $('#c-to').textContent = ds[1].tank ? tankLabel(ds[1].tank) : '—'; }
      showFe(fe);
      $('#err').innerHTML = err.map(esc).join('<br>');
      $('#pv').innerHTML = pv || EMPTY_PV;
      const n = Object.keys(fe).length, bad = n || err.length, st = $('#tm-status');
      st.className = 'tm-status ' + (bad ? 'bad' : 'ok');
      st.innerHTML = `<i>${bad ? '!' : '✓'}</i>` + (n ? `${n} field${n > 1 ? 's' : ''} need${n > 1 ? '' : 's'} your attention` : err.length ? 'Fix the issue above to save' : 'Ready to save');
      return bad ? null : ds;
    }

    form.oninput = (e) => { const n = e.target && e.target.name; if (n === 'volume' || n === 'open1' || n === 'open2') manual[n] = e.target.value !== ''; vf.input(e); update(); };
    form.elements.tank.onchange = () => { layout(); update(); };
    $$('input[name=kind]', form).forEach((r) => (r.onchange = () => { manual.volume = false; layout(); update(); }));
    /* attachments: one file chooser per file, "+ Add file" adds another one */
    const ATT_OK = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'], ATT_MAX = 5 * 1024 * 1024, ATT_CAP = 20;
    const addAtt = () => {
      if ($$('.att-row', form).length >= ATT_CAP) { $('#err').textContent = 'You can attach at most ' + ATT_CAP + ' files.'; return; }
      const row = document.createElement('div'); row.className = 'att-row';
      row.innerHTML = '<input type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"><button class="btn sm" type="button" title="Remove this file" aria-label="Remove this file">&times;</button>';
      row.querySelector('button').onclick = () => { row.remove(); if (!$$('.att-row', form).length) addAtt(); };
      $('#attList').appendChild(row);
    };
    $('#attAdd').onclick = addAtt; addAtt();
    const pickedFiles = () => $$('.att-row input[type=file]', form).flatMap((i) => [...i.files]);
    const fileProblem = (files) => {
      if (files.length > ATT_CAP) return 'You can attach at most ' + ATT_CAP + ' files.';
      for (const f of files) {
        const ext = (f.name.split('.').pop() || '').toLowerCase();
        if (!ATT_OK.includes(ext)) return '"' + f.name + '": only PDF, JPG, PNG, Word and Excel files are allowed.';
        if (f.size > ATT_MAX) return '"' + f.name + '" is larger than 5 MB.';
        if (f.size < 1) return '"' + f.name + '" is empty.';
      }
      return '';
    };
    layout(); update();
    form.onsubmit = (e) => {
      e.preventDefault(); const ds = update(); if (!ds) return;
      const files = kind() === 'receipt' ? pickedFiles() : [], bad = fileProblem(files);
      if (bad) { $('#err').textContent = bad; return; }
      store.addEntries(ds, files); saved();
    };
  }

  /* Stands in for the Loading Ticket page: saving a ticket takes the requested liters out of the tank and writes the SALES row. */

  /* =====================================================================
     REPORT: the same three kinds of sheet as the Excel TMR
     (INVENTORY BALANCE, SUMMARY, one sheet per tank). Each sheet is built once as a grid,
     then drawn on screen and written to the Excel file from that same grid.
     ===================================================================== */
  const MONTHS = ['JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE', 'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER'];
  const RD = () => { const [y, m, d] = meta.reportDate.split('-').map(Number); return { y, m, d, month: MONTHS[m - 1] }; };
  const THRU = { DIESEL: 200000, MOGAS: 230000, ETHANOL: 23000 };
  const thru = (p) => { const v = store.notes()['thru:' + p]; return v !== undefined && v !== '' ? Number(v) : THRU[p] || 0; };
  const C = (v, o = {}) => ({ v, ...o });
  const H = (v, o = {}) => ({ v, k: 'hdr', ...o });
  const B = (v, f, o = {}) => ({ v, f, k: 'b', ...o });
  const T = (v, f, o = {}) => ({ v, f, k: 'tot', ...o });
  const pad = (r, n) => { const x = r.slice(); while (x.length < n) x.push({}); return x; };


  function invGrid() {
    const { y, d, month } = RD(), P = productTotals(ledgers()), order = ['DIESEL', 'MOGAS', 'ETHANOL', 'CME'].filter((p) => P[p]), n = 9;
    const rows = [[C('PA FUEL 118', { k: 'title' })], [C('INVENTORY BALANCES', { k: 'title' })], [C('as of:'), C(d), C(month), C(y)], [],
    ['', 'Inventory', 'Volume handled', 'Gain and loss', 'GL %', 'CAPACITIES', 'ULLAGE', 'Daily Thruput', 'Day Supply'].map((v) => H(v))];
    let tot = { inv: 0, hand: 0, gl: 0, cap: 0, ull: 0 };
    for (const p of order) {
      const o = P[p], th = thru(p);
      /* Day Supply = volume handled ÷ daily thruput: confirmed by the Head, same as the Excel INVENTORY BALANCE sheet */
      rows.push([B(p, 'txt', { b: 1 }), B(o.inventory, 'n0'), B(o.handled, 'n0'), B(o.gl, 'n0', { gl: 1 }), B(o.glPct / 100, 'pct', { gl: 1 }), B(o.capacity, 'n0'), B(o.ullage, 'n0'),
      B(th || null, 'n0', { input: 'thru', key: p }), B(th ? o.handled / th : null, 'n1')]);
      tot.inv += o.inventory; tot.hand += o.handled; tot.gl += o.gl; tot.cap += o.capacity; tot.ull += o.ullage;
    }
    rows.push([], [T('TOTAL', 'txt'), T(tot.inv, 'n0'), T(tot.hand, 'n0'), T(tot.gl, 'n0', { gl: 1 }), T(tot.hand ? tot.gl / tot.hand : 0, 'pct', { gl: 1 }), T(tot.cap, 'n0'), T(tot.ull, 'n0'), T(null, 'txt'), T(null, 'txt')]);
    return { name: 'INVENTORY BALANCE', widths: [16, 16, 16, 15, 10, 16, 16, 15, 12], rows: rows.map((r) => pad(r, n)), n };
  }

  function sumGrid() {
    const { y, d, month } = RD(), L = ledgers(), notes = store.notes(), n = 15, P = productTotals(L);
    const rows = [[C('PA FUEL 118', { k: 'title' })], [C('TANK MOVEMENT', { k: 'title' })], [C('GAINS AND LOSSES SUMMARY', { k: 'title' })], [C(month.slice(0, 3) + '.'), C(d), C(''), C(y)], [],
    ['tanks', 'products', 'LINE FILL', 'INVENTORY', 'volume handled', 'GL', 'percentage', 'calibration reference height', 'reference height sounding', 'deflection', 'volume in MM', 'volume EFFECT', 'GL', '%', 'remarks'].map((v) => H(v))];
    const t = { pipe: 0, inv: 0, hand: 0, gl: 0, eff: 0, after: 0 };
    for (const l of L) {
      const s = l.summary, k = l.tank, slope = s.soundings ? slopeAt(k, s.lastMm || 0) : null;
      rows.push([B(k.no, 'txt', { a: 'c' }), B(k.product, 'txt'), B(k.lineFill || 0, 'n0'), B(s.inventory, 'n0'), B(s.handled15, 'n0'), B(s.gl15, 'n0', { gl: 1 }), B(s.glPct / 100, 'pct', { gl: 1 }),
      B(k.refCalib, 'n0'), B(s.soundings ? k.refCalib - s.lastDeflection : null, 'n0'), B(s.soundings ? s.lastDeflection : null, 'n0'), B(slope, 'n0'), B(s.deflEffect, 'n0'),
      B(s.glAfterDeflection, 'n0', { gl: 1 }), B(s.handled15 ? s.glAfterDeflection / s.handled15 : 0, 'pct', { gl: 1 }), B(notes[k.no] || '', 'txt', { input: 'note', key: k.no })]);
      t.pipe += k.lineFill || 0; t.inv += s.inventory; t.hand += s.handled15; t.gl += s.gl15; t.eff += s.deflEffect; t.after += s.glAfterDeflection;
    }

    rows.push([], [T('TOTAL', 'txt'), T('', 'txt'), T(t.pipe, 'n0'), T(t.inv, 'n0'), T(t.hand, 'n0'), T(t.gl, 'n0', { gl: 1 }), T(t.hand ? t.gl / t.hand : 0, 'pct', { gl: 1 }), T(null, 'txt'), T(null, 'txt'), T(null, 'txt'), T(null, 'txt'),
    T(t.eff, 'n0'), T(t.after, 'n0', { gl: 1 }), T(t.hand ? t.after / t.hand : 0, 'pct', { gl: 1 }), T('', 'txt')]);
    rows.push([], [C('SUMMARY:', { k: 'title' })], ['product', 'LINE FILL', 'Inventory', 'volume handled', 'GL', '%'].map((v) => H(v)));
    const pt = { pipe: 0, inv: 0, hand: 0, gl: 0 };
    for (const p of ['DIESEL', 'MOGAS', 'ETHANOL', 'CME'].filter((x) => P[x])) {
      const o = P[p], pipe = L.filter((l) => l.tank.product === p).reduce((a, l) => a + (l.tank.lineFill || 0), 0);
      rows.push([B(p, 'txt', { b: 1 }), B(pipe, 'n0'), B(o.inventory, 'n0'), B(o.handled, 'n0'), B(o.gl, 'n0', { gl: 1 }), B(o.glPct / 100, 'pct', { gl: 1 })]);
      pt.pipe += pipe; pt.inv += o.inventory; pt.hand += o.handled; pt.gl += o.gl;
    }

    rows.push([T('TOTAL', 'txt'), T(pt.pipe, 'n0'), T(pt.inv, 'n0'), T(pt.hand, 'n0'), T(pt.gl, 'n0', { gl: 1 }), T(pt.hand ? pt.gl / pt.hand : 0, 'pct', { gl: 1 })]);
    rows.push([], [C('DAILY TANK GAINS AND LOSSES', { k: 'title' })], [C('DATE:'), C(meta.reportDate)],
      ['date', 'tanks', 'products', 'inventory', 'volume handled', 'G/L', '%', 'STATUS', 'remarks'].map((v) => H(v)));
    for (const l of L) {
      const s = l.summary, day = l.rows.filter((r) => r.ev.date === meta.reportDate), snd = day.find((r) => r.ev.type === 'sounding'), moved = day.some((r) => r.ev.type !== 'sounding'),
        gl = snd ? day.filter((r) => r.ev.type === 'sounding').reduce((a, r) => a + r.gl.air, 0) : null, rm = notes['dr:' + meta.reportDate + ':' + l.tank.no];
      rows.push([B(meta.reportDate, 'date'), B('TANK ' + l.tank.no, 'txt'), B(l.tank.product, 'txt'), B(s.inventory, 'n0'), B(s.handled15, 'n0'), B(gl, 'n0', { gl: 1 }),
      B(snd && s.handled15 ? gl / s.handled15 : null, 'pct', { gl: 1 }), B(notes['tt:' + l.tank.no] || '', 'txt'), B((moved ? 'MOVING' : 'NON MOVING') + (rm ? ' - ' + rm : ''), 'txt')]);
    }
    return { name: 'SUMMARY', widths: [8, 11, 12, 14, 15, 11, 11, 14, 14, 11, 11, 12, 11, 9, 44], rows: rows.map((r) => pad(r, n)), n };
  }

  /* one column of the tank sheet: [group, heading, sub-heading, format, width, value(row, tank)] */
  const pipeOf = (r, t) => t.lineFill || 0;
  const bookAir = (r) => (r.ev.type === 'sounding' ? r.book.air : r.adjusted.air), bookC = (r) => (r.ev.type === 'sounding' ? r.book.c15 : r.adjusted.c15);
  const isSnd = (r) => r.ev.type === 'sounding';

  const TCOLS = [
    ['TRANSACTION PARTICULARS', 'Date', null, 'date', 11, (r) => r.ev.date],
    ['TRANSACTION PARTICULARS', 'Particulars', null, 'txt', 30, (r, t) => (r.ev.label && r.ev.type !== 'sale' ? r.ev.label : {
      opening: 'OPENING BALANCE', sounding: 'SOUNDING', receipt: 'VESSEL', sale: r.ev.ticket ? `SALES – LOADING TRUCK · TKT #${r.ev.ticket}` : 'SALES – LOADING TRUCK',
      transfer_out: `TANK TRANSFER ${t.no} TO ${r.ev.pair}`, transfer_in: `TANK TRANSFER ${r.ev.pair} TO ${t.no}`, pig_in: 'CARGOLINE PIGGING', pig_out: 'CARGOLINE PIGGING'
    }[r.ev.type] || r.ev.type)],
    ['TRANSACTION PARTICULARS', 'Product type', null, 'txt', 10, (r, t) => t.product],
    ['TRANSACTION PARTICULARS', 'Inventory on duty', null, 'txt', 10, (r) => r.ev.onDuty || ''],
    ['TRANSACTION PARTICULARS', 'Soundings in mm', null, 'n0', 10, (r) => (isSnd(r) ? r.ev.mm : null)],
    ['TRANSACTION PARTICULARS', 'Reference height in mm', null, 'n0', 11, (r, t) => (isSnd(r) ? r.ev.refMeasured : r.ev.type === 'opening' ? t.refCalib : null)],
    ['PRODUCT SPECS', 'Density', null, 'n3', 8, (r, t) => (r.ev.temp != null ? r.ev.density ?? t.density : null)],
    ['PRODUCT SPECS', 'Temp', null, 'n1', 7, (r) => r.ev.temp ?? null],
    ['PRODUCT SPECS', 'VCF', null, 'n4', 8, (r) => (r.ev.temp != null ? r.vcf : null)],
    ['PURCHASES / INCOMING PARTICULARS', 'ETRD (BIR)', null, 'txt', 12, (r) => r.ev.etrd || ''],
    ['PURCHASES / INCOMING PARTICULARS', 'WC (BIR)', null, 'txt', 12, (r) => r.ev.wcBir || ''],
    ['PURCHASES / INCOMING PARTICULARS', 'DR', null, 'txt', 10, (r) => r.ev.drBir || ''],
    ['PURCHASES / INCOMING PARTICULARS', 'RR', null, 'txt', 10, (r) => r.ev.rr || ''],
    ['PURCHASES / INCOMING PARTICULARS', 'Supplier / Vessel', null, 'txt', 22, (r) => (r.ev.type === 'receipt' ? [r.ev.supplier, r.ev.vessel].filter(Boolean).join(' / ') : '')],
    ['PURCHASES / INCOMING PARTICULARS', 'Plate no. / Voyage #', null, 'txt', 12, (r) => (r.ev.type === 'receipt' ? r.ev.voyage || '' : '')],
    ['VOLUME RECEIPT', 'Volume received', 'AIR', 'n0', 12, (r) => r.rec?.air ?? null], ['VOLUME RECEIPT', 'Volume received', '15C', 'n0', 12, (r) => r.rec?.c15 ?? null],
    ['DISPATCHED PARTICULARS', 'Name', null, 'txt', 24, (r) => r.ev.customer || ''], ['DISPATCHED PARTICULARS', 'Address', null, 'txt', 18, (r) => r.ev.address || ''],
    ['DISPATCHED PARTICULARS', 'WC', null, 'txt', 14, (r) => r.ev.wc || ''], ['DISPATCHED PARTICULARS', 'SO', null, 'txt', 14, (r) => r.ev.so || ''],
    ['DISPATCHED PARTICULARS', 'Delivery receipt number', null, 'txt', 12, (r) => r.ev.dr || ''], ['DISPATCHED PARTICULARS', 'Driver', null, 'txt', 12, (r) => r.ev.driver || ''],
    ['DISPATCHED PARTICULARS', 'Plate no.', null, 'txt', 10, (r) => r.ev.plate || ''],
    ['DISPATCHED', 'Volume ordered / dispatched', 'AIR', 'n0', 12, (r) => r.disp?.air ?? null], ['DISPATCHED', 'Volume ordered / dispatched', '15C', 'n0', 12, (r) => r.disp?.c15 ?? null],
    ['BOOK INVENTORY', 'Balance', 'AIR', 'n0', 13, (r, t) => bookAir(r)], ['BOOK INVENTORY', 'Balance', '15C', 'n0', 13, (r, t) => bookC(r)],
    ['BOOK INVENTORY', 'Pipeline', 'AIR', 'n0', 10, (r, t) => pipeOf(r, t)], ['BOOK INVENTORY', 'Pipeline', '15C', 'n0', 10, (r, t) => pipeOf(r, t) * r.vcf],
    ['BOOK INVENTORY', 'Book inventory balance', 'AIR', 'n0', 14, (r, t) => bookAir(r) + pipeOf(r, t)], ['BOOK INVENTORY', 'Book inventory balance', '15C', 'n0', 14, (r, t) => bookC(r) + pipeOf(r, t) * r.vcf],
    ['ACTUAL INVENTORY BALANCE', 'Actual resounding', 'AIR', 'n0', 13, (r, t) => (isSnd(r) ? volumeFromSounding(t, r.ev.mm) : null)], ['ACTUAL INVENTORY BALANCE', 'Actual resounding', '15C', 'n0', 13, (r, t) => (isSnd(r) ? volumeFromSounding(t, r.ev.mm) * r.vcf : null)],
    ['ACTUAL INVENTORY BALANCE', 'Add: pipeline', 'AIR', 'n0', 10, (r, t) => (isSnd(r) ? pipeOf(r, t) : null)], ['ACTUAL INVENTORY BALANCE', 'Add: pipeline', '15C', 'n0', 10, (r, t) => (isSnd(r) ? pipeOf(r, t) * r.vcf : null)],
    ['ACTUAL INVENTORY BALANCE', 'Less: water', 'AIR', 'n0', 9, (r) => (isSnd(r) ? r.ev.water || 0 : null)], ['ACTUAL INVENTORY BALANCE', 'Less: water', '15C', 'n0', 9, (r) => (isSnd(r) ? (r.ev.water || 0) * r.vcf : null)],
    ['ACTUAL INVENTORY BALANCE', 'Actual inventory', 'AIR', 'n0', 14, (r, t) => (isSnd(r) ? r.actual.air + pipeOf(r, t) : null)], ['ACTUAL INVENTORY BALANCE', 'Actual inventory', '15C', 'n0', 14, (r, t) => (isSnd(r) ? r.actual.c15 + pipeOf(r, t) * r.vcf : null)],
    ['ACTUAL INVENTORY BALANCE', 'Gains / (loss)', 'AIR', 'n0', 11, (r) => (isSnd(r) ? r.gl.air : null), 1], ['ACTUAL INVENTORY BALANCE', 'Gains / (loss)', '15C', 'n0', 11, (r) => (isSnd(r) ? r.gl.c15 : null), 1],
    ['ACTUAL INVENTORY BALANCE', 'Adjusted inventory balance', 'AIR', 'n0', 14, (r) => r.adjusted.air], ['ACTUAL INVENTORY BALANCE', 'Adjusted inventory balance', '15C', 'n0', 14, (r) => r.adjusted.c15],
  ];

  function tankGrid(no) {
    const t = store.tank(no), l = buildLedger(t, store.events()), s = l.summary, n = TCOLS.length, { month, y } = RD();
    const g1 = [], g2 = [], g3 = [];
    for (let i = 0; i < n; i++) {
      const [grp, h, sub] = TCOLS[i];
      if (i && TCOLS[i - 1][0] === grp) g1.push(null); else { let c = 1; while (i + c < n && TCOLS[i + c][0] === grp) c++; g1.push(H(grp, { cs: c })); }
      if (sub) {
        if (i && TCOLS[i - 1][1] === h && TCOLS[i - 1][2]) g2.push(null); else { let c = 1; while (i + c < n && TCOLS[i + c][1] === h && TCOLS[i + c][2]) c++; g2.push(H(h, { cs: c })); }
        g3.push(H(sub));
      } else { g2.push(H(h, { rs: 2 })); g3.push(null); }
    }

    const rows = [[C('PA FUEL 118', { k: 'title' })], [C('TANK MOVEMENT', { k: 'title' })], [C('FOR THE MONTH OF ' + month + ' ' + y, { k: 'title' })], [C('TANK: ' + t.no, { k: 'title' })], [C('PRODUCT: ' + t.product, { k: 'title' })], [C('PORT:')], [], g1, g2, g3];
    const head = rows.length;
    for (const r of l.rows) rows.push(TCOLS.map(([, , , f, , get, gl]) => { const v = get(r, t); return { v: v === '' ? null : v, f, k: isSnd(r) ? 'snd' : 'b', gl: gl ? 1 : 0 }; }));
    const sums = { 'Volume received|AIR': s.received.air, 'Volume received|15C': s.received.c15, 'Volume ordered / dispatched|AIR': s.dispatched.air, 'Volume ordered / dispatched|15C': s.dispatched.c15, 'Gains / (loss)|AIR': s.glAir, 'Gains / (loss)|15C': s.gl15True };
    rows.push(TCOLS.map(([, h, sub, f], i) => { const key = h + '|' + sub; return i === 0 ? T('MONTH TOTAL', 'txt') : T(key in sums ? sums[key] : null, f === 'n0' ? 'n0' : 'txt', { gl: /Gains/.test(h) ? 1 : 0 }); }));
    return { name: `${t.product} TANK ${t.no}`, widths: TCOLS.map((c) => c[4]), rows, n, freeze: head, tankNo: t.no, sticky: 6 };
  }

  /* ----- draw a grid on screen ----- */
  const NF = { n0: (v) => fmt0(v), n1: (v) => fmt1(v), n3: (v) => Number(v).toFixed(3), n4: (v) => Number(v).toFixed(4), pct: (v) => (Number(v) * 100).toFixed(2) + '%', date: (v) => esc(v) };
  function cellText(c) {
    if (c.input === 'thru') return `<input class="cellin" data-thru="${esc(c.key)}" type="number" min="0" value="${esc(c.v ?? '')}" aria-label="Daily thruput for ${esc(c.key)}">`;
    if (c.input === 'note') return `<input class="cellin wide" data-note="${esc(c.key)}" value="${esc(c.v ?? '')}" placeholder="remarks" aria-label="Remarks for tank ${esc(c.key)}">`;
    if (c.v === null || c.v === undefined || c.v === '') return '';
    return c.f && NF[c.f] ? NF[c.f](c.v) : esc(c.v);
  }

  function gridHtml(g) {
    const sc = g.sticky || 0; let hdrOpen = true, hdrSeen = false;
    const body = g.rows.map((r) => {
      if (r[0] && (r[0].k === 'title' || r[0].k === 'note')) return `<tr><td class="k-${r[0].k}" colspan="${g.n}">${esc(r[0].v)}</td></tr>`;
      const isHdr = r.some((c) => c && c.k === 'hdr');
      let cls = '';
      if (isHdr && hdrOpen) { cls = 'hr'; hdrSeen = true; } else if (hdrSeen) hdrOpen = false;
      return `<tr class="${cls}">${r.map((c, ci) => {
        if (c === null) return '';
        const num = c.f && c.f !== 'txt' && c.f !== 'date', gl = c.gl && typeof c.v === 'number' ? glClass(c.f === 'pct' ? c.v * 1e6 : c.v) : '';
        return `<td class="k-${c.k || 'x'} ${num ? 'num' : ''} ${c.a ? 'a-' + c.a : ''} ${gl} ${c.b ? 'bold' : ''} ${ci < sc ? 'stk' : ''}" data-ci="${ci}" ${c.rs > 1 ? `rowspan="${c.rs}"` : ''} ${c.cs > 1 ? `colspan="${c.cs}"` : ''}>${cellText(c)}</td>`;
      }).join('')}</tr>`;
    }).join('');
    return `<div class="tablewrap sheetwrap"><table class="sheet" data-sticky="${sc}"><tbody>${body}</tbody></table></div>`;
  }

  /* Freeze the column-header rows at the top and the first columns on the left (positions are measured from the drawn table). */
  function stickGrid() {
    $$('table.sheet').forEach((tb) => {
      const sc = Number(tb.dataset.sticky) || 0;
      let top = 0;
      $$('tr.hr', tb).forEach((tr) => { $$('td', tr).forEach((td) => { td.classList.add('stt'); td.style.top = top + 'px'; }); top += tr.getBoundingClientRect().height; });
      if (sc) {
        const probe = $$('tr', tb).find((tr) => !tr.classList.contains('hr') && $$('td.stk', tr).length === sc);
        if (probe) {
          const lefts = {}; $$('td.stk', probe).forEach((td) => { lefts[td.dataset.ci] = Math.round(td.getBoundingClientRect().left - tb.getBoundingClientRect().left); });
          $$('td.stk', tb).forEach((td) => {
            let l = lefts[td.dataset.ci];
            if (l === undefined) l = Math.min(...Object.keys(lefts).map(Number).filter((k) => k >= Number(td.dataset.ci)).map((k) => lefts[k]).concat([0]));
            td.style.left = l + 'px';
          });
        }
      }
    });
  }


  /* ----- the Excel file ----- */
  const XF = { n0: '#,##0;-#,##0', n1: '#,##0.0', n3: '0.000', n4: '0.0000', pct: '0.00%', date: 'yyyy-mm-dd' };
  function writeSheet(wb, g) {
    const ws = wb.addWorksheet(g.name.slice(0, 31), { views: g.freeze ? [{ state: 'frozen', xSplit: g.sticky || 2, ySplit: g.freeze + 3 }] : [], pageSetup: { orientation: 'landscape', fitToPage: true, fitToWidth: 1, fitToHeight: 0 } });
    g.widths.forEach((w, i) => { ws.getColumn(i + 1).width = w; });
    const thin = { style: 'thin', color: { argb: 'FFB8C2BA' } }, merges = [];
    g.rows.forEach((r, ri) => r.forEach((c, ci) => {
      if (c === null) return;
      const cell = ws.getCell(ri + 1, ci + 1);
      if (c.v !== null && c.v !== undefined && c.v !== '') cell.value = c.f === 'date' ? new Date(c.v + 'T00:00:00Z') : c.v;
      if (c.f && XF[c.f]) cell.numFmt = XF[c.f];
      if (c.k === 'title') cell.font = { bold: true, size: 12 };
      else if (c.k === 'note') cell.font = { italic: true, color: { argb: 'FF9A5B00' } };
      else if (c.k) {
        cell.border = { top: thin, left: thin, bottom: thin, right: thin };
        if (c.k === 'hdr') { cell.font = { bold: true }; cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE1EFDC' } }; cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true }; }
        if (c.k === 'snd') { cell.font = { bold: true }; cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFDCE9F7' } }; }
        if (c.k === 'tot') { cell.font = { bold: true }; cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFEEF1EC' } }; }
        if (c.b) cell.font = { bold: true };
      }
      if (c.rs > 1 || c.cs > 1) merges.push([ri + 1, ci + 1, ri + (c.rs || 1), ci + (c.cs || 1)]);
    }));
    merges.forEach((m) => ws.mergeCells(...m));
  }

  async function loadExcelJS() {
    if (window.ExcelJS) return window.ExcelJS;
    await new Promise((ok, no) => { const s = document.createElement('script'); s.src = 'https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.3.0/exceljs.min.js'; s.onload = ok; s.onerror = () => no(new Error('Could not load the Excel library. Check your connection.')); document.head.appendChild(s); });
    return window.ExcelJS;
  }

  async function exportExcel(btn) {
    const label = btn.textContent; btn.disabled = true; btn.textContent = 'Preparing…';
    try {
      const X = await loadExcelJS(), wb = new X.Workbook(), { y, d, month } = RD();
      wb.creator = 'PA FUEL 118 TMR';
      [invGrid(), sumGrid(), ...DATA.tanks.map((t) => tankGrid(t.no))].forEach((g) => writeSheet(wb, g));
      const buf = await wb.xlsx.writeBuffer();
      const url = URL.createObjectURL(new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' })); const a = document.createElement('a'); a.href = url; a.download = `${y}_${month}_${d}_TMR.xlsx`; document.body.appendChild(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(url), 4000);
      toast('Excel file ready.');
    } catch (e) { if (e && e.code === 'declined') { /* viewer said no */ } else toast('Could not export: ' + (e && e.message || e)); }
    btn.disabled = false; btn.textContent = label;
  }

  /* =====================================================================
     REPORT: six tabs. The Excel export (below) is unchanged and still writes the full workbook.
     ===================================================================== */
  function repBalance(P, order) {
    const all = Object.values(P), sm = (k) => all.reduce((a, o) => a + o[k], 0);
    return `<p class="lead">Stock and ullage by product.</p>
      <div class="grid cards">${order.map((p) => {
      const o = P[p], th = thru(p), pc0 = Math.min(100, o.capacity ? (o.inventory / o.capacity) * 100 : 0);
      return `<section class="card rp p-${p}"><div class="name">${productChip(p)}<span>${o.tanks} ${o.tanks === 1 ? 'tank' : 'tanks'}</span></div>
          <div class="big">${fmt0(o.inventory)} <small style="font:400 13px var(--font);white-space:nowrap">L in stock</small></div><div class="fillbar"><i style="width:${pc0.toFixed(1)}%"></i></div>
          <dl class="kv"><dt>Ullage</dt><dd>${fmt0(o.ullage)} L</dd><dt>Tank capacity</dt><dd>${fmt0(o.capacity)} L</dd><dt>Gain / loss</dt><dd class="${glClass(o.gl)}">${fmtSigned(o.gl)} L (${fmtPct(o.glPct)})</dd>
          ${p === 'CME' ? '' : `<dt>Daily thruput</dt><dd>${th ? fmt0(th) + ' L' : '—'}</dd><dt>Days of supply</dt><dd>${th ? fmt1(o.handled / th) + ' days' : '—'}</dd>`}</dl></section>`;
    }).join('')}
        <section class="card rp tot"><div class="name"><span>All products</span></div><div class="big">${fmt0(sm('inventory'))} <small style="font:400 13px var(--font);white-space:nowrap">L in stock</small></div><div class="fillbar"><i style="width:${Math.min(100, sm('capacity') ? (sm('inventory') / sm('capacity')) * 100 : 0).toFixed(1)}%"></i></div>
          <dl class="kv"><dt>Ullage</dt><dd>${fmt0(sm('ullage'))} L</dd><dt>Tank capacity</dt><dd>${fmt0(sm('capacity'))} L</dd><dt>Gain / loss</dt><dd class="${glClass(sm('gl'))}">${fmtSigned(sm('gl'))} L</dd></dl></section></div>
      <p class="muted" style="font-size:12px">Days of supply = volume handled ÷ daily thruput, the way your sheet works it out.</p>`;
  }

  /* Gains & losses: the Excel "GAINS AND LOSSES SUMMARY" sheet, same columns in the same order */
  function repSummary(L, notes) {
    const lim = meta.glLimitPct, tot = { pipe: 0, inv: 0, hand: 0, gl: 0, eff: 0, after: 0 }, P = productTotals(L), bad = L.filter((l) => tankStatus(l.summary, meta).key !== 'ok').length, order = PRODS.filter((p) => P[p]);
    const rows = L.map((l) => {
      const s = l.summary, k = l.tank, st = tankStatus(s, meta), has = s.soundings > 0, slope = has ? slopeAt(k, s.lastMm || 0) : null;
      tot.pipe += k.lineFill || 0; tot.inv += s.inventory; tot.hand += s.handled15; tot.gl += s.gl15; tot.eff += s.deflEffect; tot.after += s.glAfterDeflection;
      return `<tr class="pr p-${esc(k.product)}"><td class="stk c1"><b>${k.no}</b>${st.key === 'ok' ? '' : `<span class="flag" title="${esc(st.label)}">!</span>`}</td><td class="stk c2">${esc(k.product)}</td>${numTd(k.lineFill || 0)}${numTd(s.inventory, 'strong')}${numTd(s.handled15)}${glTd(s.gl15)}${pcTd(s.glPct)}
        ${numTd(k.refCalib)}${numTd(has ? k.refCalib - s.lastDeflection : null)}${numTd(has ? s.lastDeflection : null)}${numTd(slope)}${numTd(s.deflEffect)}${glTd(s.glAfterDeflection, 'yl')}${pcTd(s.handled15 ? (s.glAfterDeflection / s.handled15) * 100 : 0, 'yl')}
        <td><input class="note-in" data-note="${k.no}" value="${esc(notes[k.no] || '')}" placeholder="Add a remark" aria-label="Remark for tank ${k.no}"></td></tr>`;
    }).join('');
    return `<div class="stats flow" style="margin-bottom:14px"><div><span>Total gain / loss</span><b class="${glClass(tot.gl)}">${fmtSigned(tot.gl)}</b><small>liters (AIR)</small></div>
      ${order.map((p) => `<div class="p-${p}"><span>${esc(p)}</span><b class="${glClass(P[p].gl)}">${fmtSigned(P[p].gl)}</b><small>${fmtPct(P[p].glPct)}</small></div>`).join('')}
      <div><span>Tanks to check</span><b class="${bad ? 'loss' : ''}">${bad}</b><small>over ±${lim}% or no reading</small></div></div>
    <div class="dtwrap sxw scrolly"><table class="dt sx"><thead>
      <tr class="grp"><th colspan="3">Tank</th><th colspan="4" class="g-bl">Book vs actual</th><th colspan="5">Deflection check</th><th colspan="2" class="g-yl">After deflection</th><th></th></tr>
      <tr><th class="stk c1">Tank</th><th class="stk c2">Product</th><th class="num">Line fill</th><th class="num g-bl">Inventory</th><th class="num g-bl">Volume handled</th><th class="num g-bl">GL</th><th class="num g-bl">%</th>
        <th class="num">Calibration ref. height</th><th class="num">Ref. height sounding</th><th class="num">Deflection</th><th class="num">Volume in mm</th><th class="num">Volume effect</th><th class="num g-yl">GL</th><th class="num g-yl">%</th><th>Remarks</th></tr></thead>
      <tbody>${rows}</tbody>
      <tfoot><tr class="total"><td class="stk c1" colspan="2">TOTAL</td>${numTd(tot.pipe)}${numTd(tot.inv)}${numTd(tot.hand)}${glTd(tot.gl)}${pcTd(tot.hand ? (tot.gl / tot.hand) * 100 : 0)}<td></td><td></td><td></td><td></td>${numTd(tot.eff)}${glTd(tot.after)}${pcTd(tot.hand ? (tot.after / tot.hand) * 100 : 0)}<td></td></tr></tfoot></table></div>
    <p class="muted" style="font-size:12px">Same columns as the GAINS AND LOSSES SUMMARY sheet. Row colours show the product. Red numbers are losses. "!" marks a tank at ±${lim}% or more, or with no reading. Scroll sideways to see all columns; Tank and Product stay in place.</p>`;
  }

  function repProducts(L) {
    const P = productTotals(L), order = PRODS.filter((p) => P[p]), t = { pipe: 0, inv: 0, hand: 0, gl: 0 }, mx = Math.max(...order.map((p) => Math.abs(P[p].glPct)), 0.0001);
    const rows = order.map((p) => {
      const o = P[p], pipe = L.filter((l) => l.tank.product === p).reduce((a, l) => a + (l.tank.lineFill || 0), 0);
      t.pipe += pipe; t.inv += o.inventory; t.hand += o.handled; t.gl += o.gl;
      return `<tr class="pr p-${p}"><td class="strong">${esc(p)}</td>${numTd(pipe)}${numTd(o.inventory, 'strong')}${numTd(o.handled)}${glTd(o.gl)}${pcTd(o.glPct)}<td><div class="gbar wide"><i class="${glClass(o.gl)}" style="width:${((Math.abs(o.glPct) / mx) * 50).toFixed(0)}%;${o.gl < 0 ? 'right:50%;left:auto' : 'left:50%'}"></i><b></b></div></td></tr>`;
    }).join('');
    return `<p class="lead">The SUMMARY block of your sheet: one line per product, then the total.</p>
      <div class="dtwrap"><table class="dt"><thead><tr><th>Product</th><th class="num">Line fill</th><th class="num">Inventory</th><th class="num">Volume handled</th><th class="num">GL</th><th class="num">%</th><th>Loss ◂ ▸ Gain</th></tr></thead><tbody>${rows}</tbody>
        <tfoot><tr class="total"><td>TOTAL</td>${numTd(t.pipe)}${numTd(t.inv)}${numTd(t.hand)}${glTd(t.gl)}${pcTd(t.hand ? (t.gl / t.hand) * 100 : 0)}<td></td></tr></tfoot></table></div>`;
  }

  function repDaily(L) {
    const ln = store.notes(), day = repDay || meta.reportDate, first = meta.reportDate.slice(0, 8) + '01';
    let ti = 0, th = 0, tg = 0;
    const rows = L.map((l) => {
      const s = l.summary, rs = l.rows.filter((r) => r.ev.date === day), prior = l.rows.filter((r) => r.ev.date <= day), snd = rs.find((r) => r.ev.type === 'sounding'), moved = rs.some((r) => r.ev.type !== 'sounding'),
      inv = prior.length ? prior[prior.length - 1].adjusted.air : null, gl = snd ? rs.filter((r) => r.ev.type === 'sounding').reduce((a, r) => a + r.gl.air, 0) : null, no = l.tank.no, tt = ln['tt:' + no] || '', rm = ln['dr:' + day + ':' + no] || '';
      if (inv != null) ti += inv; th += s.handled15; if (gl != null) tg += gl;
      return `<tr><td class="muted" style="white-space:nowrap">${esc(new Date(day + 'T00:00:00').toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: '2-digit' }).replace(/ /g, '-'))}</td><td class="strong">${tankPill(l.tank.product, no)}</td><td>${productChip(l.tank.product)}</td>${numTd(inv, 'strong')}${numTd(s.handled15)}${snd ? glTd(gl) : '<td class="num"><span class="chip missing">No sounding</span></td>'}${pcTd(gl != null && s.handled15 ? (gl / s.handled15) * 100 : null)}
        <td><select class="sel" data-ds="${no}" aria-label="Status of tank ${no}"><option value="">—</option>${['DEAD', 'MOTHER'].map((o) => `<option ${tt === o ? 'selected' : ''}>${o}</option>`).join('')}</select></td>
        <td><div class="rmk"><span class="chip ${moved ? 'info' : 'missing'}">${moved ? 'MOVING' : 'NON MOVING'}</span><input class="note-in" data-dr="${esc(day)}|${no}" value="${esc(rm)}" placeholder="Add a remark" aria-label="Remark for tank ${no} on ${esc(day)}"></div></td></tr>`; }).join('');
    return `<div class="toolbar daybar"><b>Date</b><button class="btn sm" type="button" id="d-prev" aria-label="Previous day" ${day <= first ? 'disabled' : ''}>‹</button><input type="date" id="rd" value="${esc(day)}" min="${first}" max="${esc(meta.reportDate)}"><button class="btn sm" type="button" id="d-next" aria-label="Next day" ${day >= meta.reportDate ? 'disabled' : ''}>›</button>
        ${day === meta.reportDate ? '<span class="chip ok">Report date</span>' : '<button class="btn sm" type="button" id="d-today">Back to report date</button>'}<span class="muted">Gain or loss found by each tank's sounding on this day. Status and remarks are yours to fill in.</span></div>
      <div class="dtwrap scrolly"><table class="dt dly"><thead><tr><th>Date</th><th>Tank</th><th>Product</th><th class="num">Inventory</th><th class="num">Volume handled</th><th class="num">G/L</th><th class="num">%</th><th>Status</th><th>Remarks</th></tr></thead><tbody>${rows}</tbody>
        <tfoot><tr class="total"><td colspan="3">TOTAL</td>${numTd(ti)}${numTd(th)}${glTd(tg)}${pcTd(th ? (tg / th) * 100 : 0)}<td></td><td></td></tr></tfoot></table></div>
      <p class="muted" style="font-size:12px">Inventory is each tank's balance at the end of the day. Volume handled is for the month so far, as in your sheet. DEAD and MOTHER are tank tags. Status and remarks on this tab are saved in the database. All liters are AIR, as on the Gains & losses tab.</p>`;
  }

  /* Short key under the forecast table: what the two settings mean and what each status means */
  const fcLegend = (lead, safe) => `<div class="fclegend"><b class="fl-t">Legend</b>
      <p><b>Order lead time (${lead} days)</b> = how long a delivery takes to arrive after you order it.</p>
      <p><b>Safety stock (${safe} days)</b> = spare days of fuel to keep as a cushion, in case the delivery is late or sales jump.</p>
      <div class="fl-row"><span class="fl-b check"><b>Order now</b>0 to ${lead} days left</span>${safe > 0 ? `<span class="fl-b missing"><b>Order soon</b>${lead + 1} to ${lead + safe} days left</span>` : ''}<span class="fl-b ok"><b>OK</b>more than ${lead + safe} days left</span></div>
      ${safe > 0 ? `<p>Example: a product with ${lead + 1} days left is more than the ${lead} days a delivery takes, so you can still order in time, but it is inside your ${safe}-day cushion. Status: <span class="chip missing">Order soon</span></p>` : ''}</div>`;

  /* Days left: how long each product lasts at the recent selling pace, and when to order */
  function repForecast(L) {
    const P = productTotals(L), order = PRODS.filter((p) => P[p]), N = store.notes(), lead = Number(N['fc:lead'] ?? 7), safe = Number(N['fc:safe'] ?? 3), asOf = meta.reportDate;
    const sales = {}; L.forEach((l) => l.rows.forEach((r) => { if (r.disp && r.ev.date <= asOf) { const p = l.tank.product; (sales[p] = sales[p] || {})[r.ev.date] = ((sales[p] || {})[r.ev.date] || 0) + r.disp.air; } }));
    const rows = order.map((p) => {
      const days = Object.keys(sales[p] || {}).sort().slice(-7), avg = days.length ? days.reduce((a, d) => a + sales[p][d], 0) / days.length : 0, o = P[p], left = avg ? o.inventory / avg : null;
      const runOut = left != null ? isoAdd(asOf, Math.floor((left * 7) / 6)) : null, orderBy = runOut ? isoAdd(runOut, -lead) : null, safeVol = L.filter((l) => l.tank.product === p).reduce((a, l) => a + safeOf(l.tank), 0), toSafe = Math.max(0, safeVol - o.inventory);
      const st = left == null ? { k: 'none', t: 'No sales yet' } : left <= lead ? { k: 'check', t: 'Order now' } : left <= lead + safe ? { k: 'missing', t: 'Order soon' } : { k: 'ok', t: 'OK' };
      return { p, avg, left, runOut, orderBy, toSafe, st, inv: o.inventory };
    });
    const maxLeft = 30;
    return `<p class="lead">How many days each product lasts if sales stay at the recent pace, and the date to order by.</p>
      <div class="toolbar"><label style="flex-direction:row;align-items:center;gap:8px">Order lead time <input type="number" min="0" max="60" id="fc-lead" value="${lead}" style="width:70px"> days</label>
        <label style="flex-direction:row;align-items:center;gap:8px">Safety stock <input type="number" min="0" max="60" id="fc-safe" value="${safe}" style="width:70px"> days</label><span class="muted">Lead time is how long a delivery takes to arrive.</span></div>
      <div class="dtwrap"><table class="dt"><thead><tr><th>Product</th><th class="num">In stock (L)</th><th class="num">Average daily thruput (L)</th><th>Days left</th><th>Runs out</th><th>Order by</th><th>Status</th><th class="num">Order to reach safe volume (L)</th></tr></thead><tbody>
      ${rows.map((r) => `<tr class="pr p-${r.p}"><td class="strong">${esc(r.p)}</td>${numTd(r.inv, 'strong')}${numTd(r.avg || null)}
        <td><div class="fc"><div class="fcbar" role="img" aria-label="${r.left != null ? r.left.toFixed(1) + ' days left' : 'no sales'}"><i class="${r.st.k}" style="width:${r.left != null ? Math.min(100, (r.left / maxLeft) * 100).toFixed(0) : 0}%"></i><u style="left:${Math.min(100, (lead / maxLeft) * 100).toFixed(1)}%" title="Lead time"></u></div><b>${r.left != null ? fmt1(r.left) : '–'}</b></div></td>
        <td>${esc(r.runOut || '–')}</td><td><b>${esc(r.orderBy || '–')}</b></td><td><span class="chip ${r.st.k}">${r.st.t}</span></td>${numTd(r.toSafe || null)}</tr>`).join('')}</tbody></table></div>
      <p class="muted" style="font-size:12px">Average daily thruput is the average of the last 7 days that product was sold. Days left counts working days (Monday to Saturday). The thin line on each bar is your lead time. The last column is the room left up to each tank's safe volume. The two settings above are saved in this browser only.</p>
      ${fcLegend(lead, safe)}`;
  }

  /* Month vs last month: last month is worked out from its stored entries, the same way as this month. No entries = dashes. */
  function repCompare(L) {
    const P = productTotals(L), order = PRODS.filter((p) => P[p]), { m } = RD(), cap = (x) => x.charAt(0) + x.slice(1).toLowerCase(), cur = cap(MONTHS[m - 1]), prev = cap(MONTHS[(m + 10) % 12]);
    const old = BOOT.prevEvents || [], PL = old.length ? DATA.tanks.map((t) => buildLedger(t, old)) : [], PP = productTotals(PL);
    const sold = (list, p) => list.filter((l) => l.tank.product === p).reduce((a, l) => a + l.summary.dispatched.air, 0);
    const rows = order.map((p) => ({ p, sold: sold(L, p), close: P[p].inventory, gl: P[p].gl, was: old.length ? { sold: sold(PL, p), close: PP[p].inventory, gl: PP[p].gl } : null }));
    const none = '<td class="num"><span class="dim">–</span></td>', mx = Math.max(...rows.map((r) => Math.max(r.sold, r.was ? r.was.sold : 0)), 1);
    const bar = (name, v) => `<div class="pb"><span>${name}</span><div class="bar"><i style="width:${((v / mx) * 100).toFixed(1)}%"></i></div><em>${fmt0(v)}</em></div>`;
    return `<p class="lead">${cur} so far, next to ${prev}.${old.length ? '' : ` There are no entries stored for ${prev}.`}</p>
      <div class="dtwrap"><table class="dt"><thead><tr class="grp"><th></th><th colspan="2">Sold (L)</th><th colspan="2">Closing stock (L)</th><th colspan="2">Gain / loss (L)</th></tr>
        <tr><th>Product</th><th class="num">${cur}</th><th class="num">${prev}</th><th class="num">${cur}</th><th class="num">${prev}</th><th class="num">${cur}</th><th class="num">${prev}</th></tr></thead><tbody>
        ${rows.map((r) => `<tr class="pr p-${r.p}"><td class="strong">${esc(r.p)}</td>${numTd(r.sold, 'strong')}${r.was ? numTd(r.was.sold) : none}${numTd(r.close, 'strong')}${r.was ? numTd(r.was.close) : none}${glTd(r.gl)}${r.was ? glTd(r.was.gl) : none}</tr>`).join('')}</tbody></table></div>
      <h2 style="margin-top:20px">Sold</h2>
      <div class="pairs">${rows.map((r) => `<div class="p-${r.p}"><b>${esc(r.p)}</b>${bar(cur, r.sold)}${r.was ? bar(prev, r.was.sold) : ''}</div>`).join('')}</div>`;
  }

  const RTABS = [['balance', 'Stock & ullage'], ['summary', 'Gains & losses'], ['products', 'Product summary'], ['daily', 'Daily G/L'], ['forecast', 'Forecast & reorder'], ['compare', 'Month vs last']];
  function report(arg) {
    if (/^tank-\d+$/.test(arg || '')) { location.replace('#tmr-ledger-' + arg.slice(5)); return; }
    const tab = RTABS.some((t) => t[0] === arg) ? arg : 'balance', L = ledgers(), P = productTotals(L), order = PRODS.filter((p) => P[p]), notes = store.notes();
    const body = { balance: () => repBalance(P, order), summary: () => repSummary(L, notes), products: () => repProducts(L), daily: () => repDaily(L), forecast: () => repForecast(L), compare: () => repCompare(L) }[tab]();
    const asOf = new Date(meta.reportDate + 'T00:00:00'), asOfTxt = isNaN(asOf) ? meta.reportDate : asOf.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
    const calIc = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>';
    main().innerHTML = `<div class="rpt">
    <div class="toolbar"><div class="grow"><h1>Report</h1><div class="rp-meta"><span class="rp-chip period">${calIc}${esc(meta.period)}</span><span class="rp-chip asof"><i class="rp-dot"></i>As of <b>${esc(asOfTxt)}</b></span></div></div>
      <button class="btn primary" id="xl" type="button">Export to Excel</button></div>
    <nav class="tabsbar" aria-label="Report sections">${RTABS.map(([k, l]) => `<a href="#tmr-report-${k}" class="${tab === k ? 'on' : ''}" ${tab === k ? 'aria-current="page"' : ''}>${l}</a>`).join('')}</nav>
    ${body}</div>`;
    $('#xl').onclick = (e) => exportExcel(e.currentTarget);
    const go = (d) => { repDay = d; report(arg); };
    const rdd = $('#rd'); if (rdd) rdd.onchange = () => rdd.value && go(rdd.value);
    const pv = $('#d-prev'), nx = $('#d-next'), td = $('#d-today'); if (pv) pv.onclick = () => go(isoAdd(repDay || meta.reportDate, -1)); if (nx) nx.onclick = () => go(isoAdd(repDay || meta.reportDate, 1)); if (td) td.onclick = () => go('');
    $$('[data-note]').forEach((i) => (i.onchange = () => { store.setNote(i.dataset.note, i.value); toast('Remark saved.'); }));
    $$('[data-dr]').forEach((i) => (i.onchange = () => { const [d, t] = i.dataset.dr.split('|'); store.setNote('dr:' + d + ':' + t, i.value); toast('Remark saved.'); }));
    $$('[data-ds]').forEach((i) => (i.onchange = () => { store.setNote('tt:' + i.dataset.ds, i.value); toast('Status saved.'); }));
    ['lead', 'safe'].forEach((k) => { const i = $('#fc-' + k); if (i) i.onchange = () => { store.setNote('fc:' + k, i.value); report(arg); }; });
  }

  /* =====================================================================
     SOUNDINGS & RECEIPTS: one page that holds the two buttons. The forms open on top of it.
     ===================================================================== */
  function ops(arg) {
    const L = ledgers(), today = meta.today, ev = store.events();
    const doneToday = new Set(ev.filter((e) => e.type === 'sounding' && e.date === today).map((e) => e.tank));
    const recent = ev.filter((e) => ['sounding', 'receipt', 'transfer_out'].includes(e.type)).sort((a, b) => (b.date + (b.time || '')).localeCompare(a.date + (a.time || ''))).slice(0, 10);
    main().innerHTML = `
    <div class="pagehead"><div><h1>Tanks</h1><span class="muted"> </span></div></div>
    <div class="bigbtns">
      <button class="bigbtn" type="button" data-open="sounding"><b>+ Daily sounding</b><span>Dipstick reading for one tank. Shows the gain / loss before you save.</span></button>
      <button class="bigbtn" type="button" data-open="receipt"><b>+ Tank movement</b><span>Vessel receipt or tank to tank transfer.</span></button>
    </div>
    <section class="panel"><div class="toolbar" style="margin-bottom:6px"><h2 class="grow" style="margin:0">All tanks · ${esc(today)}</h2><span class="chip ${doneToday.size === L.length ? 'ok' : 'missing'}">${doneToday.size} of ${L.length} soundings done today</span></div>
      <div class="tablewrap scrolly"><table><thead><tr><th>Tank</th><th>Product</th><th class="num">Book now (AIR)</th><th class="num">Fill</th><th>Last sounding</th><th class="num">GL 15°C</th><th class="num">GL %</th><th>Status</th><th>Today</th><th></th></tr></thead><tbody>
      ${L.map((l) => {
      const s = l.summary, ok = doneToday.has(l.tank.no), st = tankStatus(s, meta); return `<tr><td><a href="#tmr-ledger-${l.tank.no}"><b>Tank ${l.tank.no}</b></a></td><td>${productChip(l.tank.product)}</td>
        <td class="num">${fmt0(s.inventory)}</td><td class="num">${((s.inventory / l.tank.capacity) * 100).toFixed(0)}%</td>
        <td>${esc(s.lastSounding || '—')}${s.lastMm != null ? ' · ' + fmt0(s.lastMm) + ' mm' : ''}</td><td class="num ${glClass(s.gl15)}">${fmtSigned(s.gl15)}</td><td class="num ${glClass(s.gl15)}">${fmtPct(s.glPct)}</td>
        <td>${statusChip(st)}</td><td>${ok ? '<span class="chip ok">Done</span>' : '<span class="chip missing">Not yet</span>'}</td>
        <td><button class="btn sm" type="button" data-open="sounding" data-tank="${l.tank.no}">+ Sounding</button> <button class="btn sm" type="button" data-open="receipt" data-tank="${l.tank.no}">+ Receipt</button></td></tr>`;
    }).join('')}</tbody></table></div></section>
    <section class="panel"><div class="toolbar" style="margin-bottom:6px"><h2 class="grow" style="margin:0">Recent entries</h2><a href="#tmr-log">Open the log</a></div><div class="tablewrap"><table><thead><tr><th>Date</th><th>Time</th><th>Tank</th><th>Entry</th></tr></thead><tbody>
      ${recent.map((e) => `<tr><td>${esc(e.date)}</td><td>${esc(e.time || '')}</td><td><a href="#tmr-ledger-${e.tank}">Tank ${e.tank}</a></td><td>${describe(e)}</td></tr>`).join('')}</tbody></table></div></section>
  `;
    const m = /^(sounding|receipt)(?:-(\d+))?$/.exec(arg || '');
    if (m) openForm(m[1], m[2] ? Number(m[2]) : undefined);
  }

  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-fromplanner]'); if (!b || b.disabled) return;
    if (!confirm('Start the TMR from Fuel Tank Loading?\n\nEvery tank that has no TMR entry yet gets an opening balance equal to its Current Volume in Fuel Tank Loading (tanks at 0 L are skipped). Tanks that already have entries are not changed.')) return;
    b.disabled = true;
    try { const r = await api('start_from_planner', {}); toast(r.msg || 'Started.'); setTimeout(() => location.reload(), 900); }
    catch (err) { b.disabled = false; toast('Could not start: ' + err.message); }
  });
  /* Excel import: soundings + tank movements from the TMR import template (modal dialogs) */
  (function () {
    const css = document.createElement('style');
    css.textContent = '.xlm-ov{position:fixed;inset:0;z-index:10000;background:rgba(15,23,20,.55);display:grid;place-items:center;padding:16px;backdrop-filter:blur(2px)}' +
      '.xlm{background:#fff;color:#14231b;width:min(520px,100%);border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.35);overflow:hidden;font-family:inherit}' +
      '.xlm-top{height:6px;background:#64748b}.xlm.ok .xlm-top{background:#16a34a}.xlm.warn .xlm-top{background:#eab308}.xlm.bad .xlm-top{background:#dc2626}' +
      '.xlm-body{padding:22px 24px 8px}.xlm-head{display:flex;gap:14px;align-items:flex-start}' +
      '.xlm-ic{flex:0 0 44px;height:44px;border-radius:50%;display:grid;place-items:center;font-size:22px;font-weight:800;background:#e2e8f0;color:#334155}' +
      '.xlm.ok .xlm-ic{background:#dcfce7;color:#15803d}.xlm.warn .xlm-ic{background:#fef9c3;color:#a16207}.xlm.bad .xlm-ic{background:#fee2e2;color:#b91c1c}' +
      '.xlm h3{margin:2px 0 4px;font-size:18px}.xlm p{margin:0;font-size:14px;line-height:1.45;color:#334155}' +
      '.xlm-file{margin:14px 0 0;padding:8px 12px;border-radius:8px;background:#f1f5f9;font-size:13px;font-weight:700;word-break:break-all}' +
      '.xlm-list{margin:14px 0 0;padding:0;list-style:none;max-height:240px;overflow:auto;border-radius:10px;border:1px solid #e2e8f0}' +
      '.xlm-list li{padding:8px 12px;font-size:13px;line-height:1.4;border-bottom:1px solid #eef2f7}.xlm-list li:last-child{border-bottom:0}' +
      '.xlm.ok .xlm-list{background:#f0fdf4;border-color:#bbf7d0}.xlm.warn .xlm-list{background:#fefce8;border-color:#fde68a}.xlm.bad .xlm-list{background:#fef2f2;border-color:#fecaca}' +
      '.xlm-foot{display:flex;justify-content:flex-end;gap:10px;padding:16px 24px 20px}' +
      '.xlm-btn{border:1px solid #cbd5e1;background:#fff;color:#14231b;border-radius:10px;padding:9px 18px;font-weight:700;font-size:14px;cursor:pointer}' +
      '.xlm-btn.main{background:#1f4d36;border-color:#1f4d36;color:#fff}.xlm.ok .xlm-btn.main{background:#16a34a;border-color:#16a34a}.xlm.warn .xlm-btn.main{background:#ca8a04;border-color:#ca8a04}.xlm.bad .xlm-btn.main{background:#dc2626;border-color:#dc2626}' +
      '.xlm-btn:disabled{opacity:.6;cursor:wait}.xlm-spin{width:22px;height:22px;border:3px solid #cbd5e1;border-top-color:#1f4d36;border-radius:50%;animation:xlmspin .8s linear infinite}@keyframes xlmspin{to{transform:rotate(360deg)}}';
    document.head.appendChild(css);

    const E = (t) => String(t == null ? '' : t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    let ov = null;
    const close = () => { if (ov) { ov.remove(); ov = null; } };
    function show(kind, icon, title, msg, opts) {
      opts = opts || {};
      close();
      ov = document.createElement('div'); ov.className = 'xlm-ov'; ov.setAttribute('role', 'dialog'); ov.setAttribute('aria-modal', 'true');
      const items = (opts.items || []).map((x) => '<li>' + E(x) + '</li>').join('');
      ov.innerHTML = '<div class="xlm ' + kind + '"><div class="xlm-top"></div><div class="xlm-body"><div class="xlm-head"><div class="xlm-ic">' + icon + '</div><div><h3>' + E(title) + '</h3><p>' + E(msg) + '</p></div></div>' +
        (opts.file ? '<div class="xlm-file">' + E(opts.file) + '</div>' : '') + (items ? '<ul class="xlm-list">' + items + '</ul>' : '') + '</div>' +
        '<div class="xlm-foot">' + (opts.buttons || []).map((b, i) => '<button type="button" class="xlm-btn' + (b.main ? ' main' : '') + '" data-i="' + i + '">' + E(b.label) + '</button>').join('') + '</div></div>';
      ov.addEventListener('click', (e) => {
        const bt = e.target.closest('.xlm-btn'); if (!bt || bt.disabled) return;
        const b = (opts.buttons || [])[Number(bt.dataset.i)]; if (b && b.fn) b.fn();
      });
      document.body.appendChild(ov);
      const f = ov.querySelector('.xlm-btn.main') || ov.querySelector('.xlm-btn'); if (f) f.focus();
    }
    function progress(file) {
      close();
      ov = document.createElement('div'); ov.className = 'xlm-ov';
      ov.innerHTML = '<div class="xlm"><div class="xlm-top"></div><div class="xlm-body"><div class="xlm-head"><div class="xlm-ic"><div class="xlm-spin"></div></div><div><h3>Importing...</h3><p>Checking every row, then saving. Please do not close this page.</p></div></div><div class="xlm-file">' + E(file) + '</div></div><div class="xlm-foot"></div></div>';
      document.body.appendChild(ov);
    }
    const reload = () => { close(); location.reload(); };

    async function upload(f) {
      progress(f.name);
      let j = null, r = null;
      try {
        const fd = new FormData(); fd.append('csrf', BOOT.csrf); fd.append('file', f);
        r = await fetch(BOOT.import, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } });
        try { j = await r.json(); } catch (x) { /* not json */ }
      } catch (err) {
        show('bad', '!', 'Import failed', 'The file could not be sent to the server.', { items: [err.message], file: f.name, buttons: [{ label: 'Close', main: true, fn: close }] });
        return;
      }
      const st = j ? (j.status || (j.ok ? 'success' : 'error')) : 'error';
      if (st === 'success') {
        const items = (j.details || []).slice(); if (j.warn) items.push(j.warn);
        show('ok', '&#10003;', j.title || 'Import successful', j.msg || 'Imported.', { items, file: f.name, buttons: [{ label: 'Done', main: true, fn: reload }] });
      } else if (st === 'nochange') {
        show('warn', '!', j.title || 'No changes made', j.msg || 'Nothing was added.', { items: j.details || [], file: f.name, buttons: [{ label: 'Close', main: true, fn: close }] });
      } else {
        const items = (j && j.errors ? j.errors.slice(0, 40) : []); if (j && j.more) items.push('... and ' + j.more + ' more problem(s).');
        const msg = (j && j.error) || ('The server answered with an error (' + (r ? r.status : '?') + ').');
        show('bad', '&times;', (j && j.title) || 'Import failed', msg, { items, file: f.name, buttons: [{ label: 'Close', main: true, fn: (j && j.partial) ? reload : close }] });
      }
    }

    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-xlimport]'); if (!b) return;
      const inp = document.createElement('input'); inp.type = 'file'; inp.accept = '.xlsx';
      inp.addEventListener('change', () => {
        const f = inp.files && inp.files[0]; if (!f) return;
        show('', '&#8682;', 'Import into the TMR?', 'Soundings and tank movements from this Excel file will be saved in the TMR.', {
          file: f.name,
          items: ['Every row is checked first.', 'If any row is wrong, nothing is saved and each problem is listed.', 'Rows that were already imported are skipped, never duplicated.'],
          buttons: [{ label: 'Cancel', fn: close }, { label: 'Import', main: true, fn: () => upload(f) }]
        });
      });
      inp.click();
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && ov && !ov.querySelector('.xlm-spin')) close(); });
  })();
  document.addEventListener('click', (e) => { const b = e.target.closest('[data-open]'); if (b) openForm(b.dataset.open, b.dataset.tank ? Number(b.dataset.tank) : undefined); });
  window.addEventListener('hashchange', route);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { shakeModal(); } });
  buildNav(); route();
})();