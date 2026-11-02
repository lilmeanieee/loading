@extends('layouts.app')
@section('content')
{!! $pfPre ?? '' !!}
<style>
.pf-dash{
  --g1:#0f5a32; --g2:#1a7a46; --gl:#e7f2ea; --ink:#1c2420; --mut:#66736b; --line:rgba(15,90,50,.16);
  --glass:rgba(255,255,255,.92); --ease:cubic-bezier(.2,.7,.2,1);
  max-width:1080px; margin:0 auto; padding:8px 0 40px; color:var(--ink);
  font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif; overflow-x:hidden;
  position:relative; isolation:isolate;
}
/* Large PA FUEL 118 glass watermark behind the dashboard content */
.pf-dash::before{
  content:""; position:absolute; z-index:-1; pointer-events:none;
  top:30px; left:50%; transform:translateX(-50%);
  width:min(72vw,760px); height:calc(100% - 60px); min-height:680px;
  background-image:url("assets/logo1.webp"); background-repeat:no-repeat;
  background-position:center 140px; background-size:min(54vw,540px) auto;
  opacity:.16; filter:saturate(.8) contrast(.95);
}
@supports ((backdrop-filter:blur(1px)) or (-webkit-backdrop-filter:blur(1px))){
  .pf-dash::before{opacity:.21; filter:saturate(.9) blur(.15px)}
}
.pf-dash *{box-sizing:border-box}
@supports ((backdrop-filter:blur(1px)) or (-webkit-backdrop-filter:blur(1px))){
  .pf-dash{--glass:rgba(255,255,255,.66)}
  .pf-glass,.pf-bell,.pf-status,.pf-panel,.pf-toast{-webkit-backdrop-filter:blur(14px) saturate(1.2);backdrop-filter:blur(14px) saturate(1.2)}
}
.pf-glass{background:linear-gradient(160deg,var(--glass),rgba(231,242,234,.55));border:1px solid var(--line);border-radius:22px;box-shadow:0 6px 24px -14px rgba(15,60,35,.3)}
.pf-num{font-variant-numeric:tabular-nums;font-feature-settings:"tnum"}
.pf-label{font-size:11px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--mut)}

/* header */
.pf-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:22px;position:relative}
.pf-head h1{margin:0;font-size:clamp(26px,4.6vw,38px);font-weight:800;letter-spacing:-.02em;line-height:1.1}
.pf-head h1 span{color:var(--g1)}
.pf-brand{margin:6px 0 0;font-size:13px;font-weight:800;letter-spacing:.22em;color:var(--g2)}
.pf-date{margin:4px 0 12px;color:var(--mut);font-size:14px}
.pf-status{display:inline-flex;align-items:center;gap:8px;padding:5px 12px;border-radius:999px;border:1px solid var(--line);background:rgba(255,255,255,.75);font-size:11px;font-weight:800;letter-spacing:.14em;color:var(--g1)}
.pf-dot{width:8px;height:8px;border-radius:50%;background:#22a45d;animation:pfPulse 2.4s ease-in-out infinite}
@keyframes pfPulse{0%{box-shadow:0 0 0 0 rgba(34,164,93,.45)}70%,100%{box-shadow:0 0 0 7px rgba(34,164,93,0)}}

/* bell */
.pf-bellwrap{position:relative;flex:none}
.pf-bell{width:44px;height:44px;border-radius:14px;border:1px solid var(--line);background:rgba(255,255,255,.75);color:var(--g1);display:grid;place-items:center;cursor:pointer;padding:0;transition:transform .2s var(--ease),background .2s}
.pf-bell:hover{transform:translateY(-2px);background:#fff}
.pf-bell:focus-visible{outline:2px solid var(--g2);outline-offset:2px}
.pf-bell svg{width:20px;height:20px}
.pf-badge{position:absolute;top:8px;right:9px;width:9px;height:9px;border-radius:50%;background:#e5484d;border:2px solid #fff;display:none}
.pf-badge.on{display:block}
.pf-panel{position:absolute;right:0;top:54px;width:min(320px,calc(100vw - 32px));z-index:30;padding:14px;border-radius:18px;border:1px solid var(--line);background:rgba(255,255,255,.96);box-shadow:0 14px 34px -14px rgba(15,60,35,.4);opacity:0;transform:translateY(-6px);pointer-events:none;visibility:hidden;transition:opacity .18s,transform .18s var(--ease),visibility .18s}
.pf-panel.open{opacity:1;transform:none;pointer-events:auto;visibility:visible}
.pf-panel h3{margin:0 0 8px;font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:var(--mut)}
.pf-note{padding:10px 0;border-top:1px solid #e6ebe7;font-size:13px;line-height:1.4}
.pf-note:first-of-type{border-top:0}
.pf-note b{display:block;font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:var(--g1);margin-bottom:2px}
.pf-note a{color:var(--g2);font-weight:700}

/* hero */
.pf-hero{padding:clamp(20px,4vw,38px);margin-bottom:22px}
.pf-sec{display:flex;align-items:center;gap:8px;margin:0 0 clamp(18px,3vw,30px);font-size:12px;font-weight:800;letter-spacing:.16em;color:var(--g1);text-transform:uppercase}
.pf-sec svg{width:16px;height:16px}
.pf-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:0}
.pf-stat{padding:0 clamp(10px,2.4vw,30px);border-left:1px solid var(--line)}
.pf-stat:first-child{padding-left:0;border-left:0}
.pf-big{display:block;font-size:clamp(20px,3.8vw,48px);font-weight:800;letter-spacing:-.045em;line-height:1.05;color:var(--g1);white-space:nowrap;max-width:100%;overflow:hidden;text-overflow:clip}
.pf-stat:first-child .pf-big{color:var(--ink)}
@media (max-width:640px){
  .pf-big{font-size:clamp(15px,4.2vw,25px);letter-spacing:-.055em}
}

.pf-stat .pf-label{display:block;margin-top:8px}
.pf-stat small{display:block;margin-top:3px;font-size:12px;color:var(--mut)}

/* trucks */
.pf-trucks{padding:clamp(20px,4vw,32px);margin-bottom:22px}
.pf-tgrid{display:grid;grid-template-columns:repeat(3,1fr)}
.pf-t{padding:0 clamp(10px,2.4vw,30px);border-left:1px solid var(--line)}
.pf-t:first-child{padding-left:0;border-left:0}
.pf-t .pf-label{display:flex;align-items:center;gap:6px}
.pf-t .pf-label svg{width:14px;height:14px;color:var(--g2)}
.pf-t .pf-num{display:block;margin-top:8px;font-size:clamp(28px,5vw,44px);font-weight:800;letter-spacing:-.02em;line-height:1.05}
.pf-t.off .pf-num{color:var(--mut)}

/* timeline */
.pf-recent{padding:clamp(20px,4vw,32px)}
.pf-tl{list-style:none;margin:0;padding:0;position:relative}
.pf-tl:before{content:"";position:absolute;left:5px;top:10px;bottom:10px;width:1px;background:linear-gradient(var(--line),var(--line))}
.pf-ev{position:relative;padding:0 0 14px 28px}
.pf-ev:last-child{padding-bottom:0}
.pf-ev:before{content:"";position:absolute;left:0;top:18px;width:11px;height:11px;border-radius:50%;background:#fff;border:2px solid var(--g2)}
.pf-card{display:grid;grid-template-columns:auto 1fr auto;gap:6px 18px;align-items:center;padding:14px 18px;border-radius:16px;border:1px solid var(--line);background:rgba(255,255,255,.72);transition:background .2s,transform .2s var(--ease)}
.pf-card:hover{background:#fff;transform:translateX(3px)}
.pf-time{font-size:13px;font-weight:700;color:var(--mut);min-width:74px}
.pf-plate{display:flex;align-items:center;gap:8px;font-size:18px;font-weight:800}
.pf-plate svg{width:18px;height:18px;color:var(--g2);flex:none}
.pf-meta{font-size:13px;color:var(--mut);margin-top:3px}
.pf-meta b{color:var(--ink);font-weight:700}
.pf-done{font-size:10px;font-weight:800;letter-spacing:.14em;color:var(--g1);background:var(--gl);border-radius:999px;padding:5px 11px;white-space:nowrap}
.pf-empty{padding:26px 0;text-align:center;color:var(--mut);font-weight:600}

/* toast */
.pf-toast{position:fixed;top:18px;right:18px;z-index:9999;width:min(340px,calc(100vw - 24px));padding:14px 16px;border-radius:16px;border:1px solid rgba(34,164,93,.35);border-left:4px solid #22a45d;background:rgba(255,255,255,.95);box-shadow:0 12px 30px -12px rgba(15,60,35,.4);opacity:0;transform:translateX(20px);pointer-events:none;transition:opacity .35s,transform .35s var(--ease)}
.pf-toast.show{opacity:1;transform:none}
.pf-toast b{display:block;font-size:14px;margin-bottom:4px}
.pf-toast span{display:block;font-size:13px;color:var(--mut);line-height:1.5}

/* entrance */
@keyframes pfUp{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
.pf-a{animation:pfUp .5s var(--ease) backwards;animation-delay:calc(var(--d,0) * 1ms)}
.pf-t.pf-a{--d:0}

@media (max-width:640px){
  .pf-dash::before{width:100%; min-height:520px; height:calc(100% - 30px); top:15px; background-size:min(82vw,390px) auto; background-position:center 150px; opacity:.13}
  .pf-head{gap:10px}
  .pf-stat,.pf-t{padding:0 8px}
  .pf-stat:first-child,.pf-t:first-child{padding-left:0}
  .pf-stat small{display:none}
  .pf-card{grid-template-columns:1fr auto;padding:12px 14px}
  .pf-time{grid-column:1/-1;min-width:0}
  .pf-plate{font-size:16px}
  .pf-toast{top:10px;right:12px;left:12px;width:auto;transform:translateY(-14px)}
  .pf-ev{padding-left:22px}
}
@media (prefers-reduced-motion:reduce){
  .pf-dash *,.pf-toast{animation:none !important;transition:none !important}
  .pf-bell:hover,.pf-card:hover{transform:none !important}
}
</style>

<div class="pf-dash" id="pfDash">

  <header class="pf-head pf-a" style="--d:0">
    <div>
      <h1><span id="pfGreet">{{ $pfGreeting }}</span>, {{ $pfFirst }}</h1>
      <p class="pf-brand">PA FUEL 118</p>
      <p class="pf-date pf-num" id="pfClock">{{ $pfNow->format('F j, Y') }} • {{ $pfNow->format('g:i A') }}</p>
    </div>
    <div class="pf-bellwrap">
      <button type="button" class="pf-bell" id="pfBell" aria-label="Notifications" aria-expanded="false" aria-controls="pfPanel">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9a6 6 0 1 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9z"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
        <span class="pf-badge" id="pfBadge"></span>
      </button>
      <div class="pf-panel" id="pfPanel" role="region" aria-label="Notifications">
        <h3>Notifications</h3>
        @foreach ($pfNotes as $n)
          <div class="pf-note"><b>{{ $n['t'] }}</b>{{ $n['m'] }}
            @if ($n['href']) <a href="{{ $n['href'] }}">{{ $n['link'] }}</a>@endif</div>
        @endforeach
      </div>
    </div>
  </header>

  <section class="pf-glass pf-hero pf-a" style="--d:200">
    <h2 class="pf-sec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V5a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v16"/><path d="M3 21h13"/><path d="M15 9h2a2 2 0 0 1 2 2v6a1.5 1.5 0 0 0 3 0V9l-3-3"/><path d="M7 8h5"/></svg>Today's Loading Operations</h2>
    <div class="pf-stats">
      <div class="pf-stat">
        <b class="pf-big pf-num" data-count="{!! (int)$todayCount !!}">{{ number_format($todayCount) }}</b>
        <span class="pf-label">Loading Tickets</span>
      </div>
      <div class="pf-stat">
        <b class="pf-big pf-num" data-count="{!! (int)$todayVol !!}" data-suffix=" L">{{ number_format($todayVol) }} L</b>
        <span class="pf-label">Loaded Today</span>
      </div>
      <div class="pf-stat">
        <b class="pf-big pf-num" data-count="{!! (int)$totalLoad !!}" data-suffix=" L">{{ number_format($totalLoad) }} L</b>
        <span class="pf-label">Total Load This Month</span>
      </div>
    </div>
  </section>

  <section class="pf-glass pf-trucks pf-a" style="--d:320">
    <h2 class="pf-sec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="6" width="14" height="10" rx="1"/><path d="M15 9h4l3 3v4h-7"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg>Truck Operations</h2>
    <div class="pf-tgrid">
      <div class="pf-t pf-a" style="--d:420">
        <span class="pf-label"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>Active</span>
        <b class="pf-num" data-count="{!! (int)$active !!}">{!! (int)$active !!}</b>
      </div>
      <div class="pf-t pf-a" style="--d:500">
        <span class="pf-label"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/></svg>Total</span>
        <b class="pf-num" data-count="{!! (int)$trucks !!}">{!! (int)$trucks !!}</b>
      </div>
      <div class="pf-t off pf-a" style="--d:580">
        <span class="pf-label"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 12h8"/></svg>Inactive</span>
        <b class="pf-num" data-count="{!! (int)$inactive !!}">{!! (int)$inactive !!}</b>
      </div>
    </div>
  </section>

  <section class="pf-glass pf-recent pf-a" style="--d:440">
    <h2 class="pf-sec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Recent Activity</h2>
    @if ($recentToday)
    <ol class="pf-tl" id="pfRecentList">
      @foreach ($recentToday as $i => $r)<?php $time  = pf_ticket_time($r);
          if ($time === '') { $time = (string)($r['date_label'] ?? ''); }
          $plate = (string)($r['plate'] ?? '');
          $prod  = pf_ticket_products($r);
          $stat  = strtoupper((string)($r['status'] ?? 'LOADING TICKET CREATED')); ?>
      <li class="pf-ev pf-a" style="--d:{!! 560 + $i * 70 !!}">
        <div class="pf-card">
          <div class="pf-time pf-num">{{ $time }}</div>
          <div>
            <div class="pf-plate"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="6" width="14" height="10" rx="1"/><path d="M15 9h4l3 3v4h-7"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg>{{ $plate !== '' ? $plate : '—' }}</div>
            <div class="pf-meta pf-num"><b>Ticket #{{ $r['no'] ?? '' }}</b>@if ($prod !== '') · {{ $prod }}@endif<!---->@if (!empty($r['driver'])) · {{ $r['driver'] }}@endif</div>
          </div>
          <span class="pf-done">{{ $stat }}</span>
        </div>
      </li>
      @endforeach
    </ol>
    @else
      <div class="pf-empty" id="pfRecentEmpty">No activity today yet.</div>
    @endif
  </section>

</div>

@if ($toast)
<div class="pf-toast" id="pfToast" role="status" aria-live="polite">
  <b>🟢 Loading Ticket Created</b>
  <span id="pfToastBody"></span>
</div>
@endif

<script>
(function () {
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---- Live clock (Asia/Manila, local JS, no network) ---- */
  var clock = document.getElementById('pfClock'), greet = document.getElementById('pfGreet');
  function tick() {
    try {
      var now = new Date(), tz = 'Asia/Manila';
      var d = new Intl.DateTimeFormat('en-US', {timeZone: tz, year: 'numeric', month: 'long', day: 'numeric'}).format(now);
      var t = new Intl.DateTimeFormat('en-US', {timeZone: tz, hour: 'numeric', minute: '2-digit', hour12: true}).format(now);
      clock.textContent = d + ' \u2022 ' + t;
      var h = parseInt(new Intl.DateTimeFormat('en-GB', {timeZone: tz, hour: '2-digit', hour12: false}).format(now), 10) % 24;
      greet.textContent = h < 12 ? 'Good morning' : (h < 18 ? 'Good afternoon' : 'Good evening');
    } catch (e) { /* keep server-rendered text */ }
  }
  tick(); setInterval(tick, 1000);

  /* ---- Count-up (visual only; PHP text is restored exactly at the end) ---- */
  var els = document.querySelectorAll('#pfDash [data-count]');
  if (!reduce && window.requestAnimationFrame && els.length) {
    var items = [], i, el, target;
    for (i = 0; i < els.length; i++) {
      el = els[i]; target = parseInt(el.getAttribute('data-count'), 10);
      if (!(target > 0)) { continue; }
      items.push({el: el, target: target, fin: el.textContent, sfx: el.getAttribute('data-suffix') || '', dl: 250 + i * 70});
      el.textContent = '0' + (el.getAttribute('data-suffix') || '');
    }
    var t0 = null, left = items.length, DUR = 800;
    var fin = function (it) { if (!it.done) { it.done = true; it.el.textContent = it.fin; left--; } };
    var frame = function (now) {
      if (t0 === null) { t0 = now; }
      for (var k = 0; k < items.length; k++) {
        var it = items[k]; if (it.done) { continue; }
        var p = (now - t0 - it.dl) / DUR;
        if (p <= 0) { continue; }
        if (p >= 1) { fin(it); continue; }
        it.el.textContent = Math.round(it.target * (1 - Math.pow(1 - p, 3))).toLocaleString('en-US') + it.sfx;
      }
      if (left > 0) { requestAnimationFrame(frame); }
    };
    if (items.length) { requestAnimationFrame(frame); }
    setTimeout(function () { for (var k = 0; k < items.length; k++) { fin(items[k]); } }, 3000);
  }

  /* ---- LIVE DASHBOARD: update load totals/activity in the background ----
     No manual browser refresh is required. Polling is intentionally light (5 seconds).
  */
  (function () {
    var liveUrl = 'live_status.php?_=' + Date.now();
    var countEl = document.querySelector('.pf-stats .pf-stat:nth-child(1) .pf-big');
    var todayEl = document.querySelector('.pf-stats .pf-stat:nth-child(2) .pf-big');
    var totalEl = document.querySelector('.pf-stats .pf-stat:nth-child(3) .pf-big');
    var recent = document.getElementById('pfRecentList');
    var recentSection = document.querySelector('.pf-recent');
    var lastTicket = {!! json_encode($pfLatestNo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};

    function esc(v) {
      return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
      });
    }
    function fmt(n) { return Number(n || 0).toLocaleString('en-US'); }
    function update(d) {
      if (!d || !d.ok) return;
      if (countEl) countEl.textContent = fmt(d.today_count);
      if (todayEl) todayEl.textContent = fmt(d.today_volume) + ' L';
      if (totalEl) totalEl.textContent = fmt(d.total_load) + ' L';

      if (recentSection) {
        var oldList = recentSection.querySelector('#pfRecentList');
        var oldEmpty = recentSection.querySelector('#pfRecentEmpty');
        if (!d.recent_today || !d.recent_today.length) {
          if (oldList) oldList.remove();
          if (!oldEmpty) {
            oldEmpty = document.createElement('div');
            oldEmpty.className = 'pf-empty';
            oldEmpty.id = 'pfRecentEmpty';
            oldEmpty.textContent = 'No activity today yet.';
            recentSection.appendChild(oldEmpty);
          }
        } else {
          if (oldEmpty) oldEmpty.remove();
          var list = oldList || document.createElement('ol');
          list.className = 'pf-tl'; list.id = 'pfRecentList';
          var html = '';
          d.recent_today.forEach(function (r) {
            html += '<li class="pf-ev">' +
              '<div class="pf-card"><div class="pf-time pf-num">' + esc(r.time || '') + '</div>' +
              '<div><div class="pf-plate">🚚 ' + esc(r.plate || '—') + '</div>' +
              '<div class="pf-meta pf-num"><b>Ticket #' + esc(r.no) + '</b>' +
              (r.products ? ' · ' + esc(r.products) : '') +
              (r.driver ? ' · ' + esc(r.driver) : '') + '</div></div>' +
              '<span class="pf-done">' + esc(r.status || 'LOADING TICKET CREATED') + '</span></div></li>';
          });
          list.innerHTML = html;
          if (!oldList) recentSection.appendChild(list);
        }
      }

      if (String(d.latest_ticket || '') !== String(lastTicket || '')) {
        lastTicket = String(d.latest_ticket || '');
      }
    }
    function poll() {
      fetch('live_status.php?_=' + Date.now(), {credentials:'same-origin', cache:'no-store'})
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(update).catch(function () {});
    }
    poll();
    setInterval(poll, 5000);
  })();

  /* ---- Notification bell (unread state stored per user, locally in this browser) ---- */
  var bell = document.getElementById('pfBell'), panel = document.getElementById('pfPanel'), badge = document.getElementById('pfBadge');
  var uid = {!! json_encode($pfUid, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
  var latest = {!! json_encode($pfLatestNo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
  var hasAlert = {!! $defaultPw ? 'true' : 'false' !!};
  var key = 'pafuel_seen_ticket:' + uid;
  function store(fn) { try { return fn(); } catch (e) { return null; } }
  var seen = store(function () { return localStorage.getItem(key); });
  if (hasAlert || (latest && seen !== latest)) { badge.classList.add('on'); }
  function setOpen(o) {
    panel.classList.toggle('open', o); bell.setAttribute('aria-expanded', o ? 'true' : 'false');
    if (o) { badge.classList.remove('on'); if (latest) { store(function () { localStorage.setItem(key, latest); }); } }
  }
  bell.addEventListener('click', function (e) { e.stopPropagation(); setOpen(!panel.classList.contains('open')); });
  document.addEventListener('click', function (e) { if (!panel.contains(e.target)) { setOpen(false); } });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { setOpen(false); } });

  /* ---- New ticket toast (shown once per ticket; ?created= removed so refresh won't repeat it) ---- */
  var toast = {!! json_encode($toast, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
  if (toast) {
    var tkey = 'pafuel_toast:' + toast.no, shown = store(function () { return sessionStorage.getItem(tkey); });
    try {
      var u = new URL(location.href); u.searchParams.delete('created');
      history.replaceState(null, '', u.pathname + (u.search || '') + u.hash);
    } catch (e) {}
    if (!shown) {
      store(function () { sessionStorage.setItem(tkey, '1'); });
      var box = document.getElementById('pfToast'), body = document.getElementById('pfToastBody');
      var lines = [];
      if (toast.plate) { lines.push('Truck: ' + toast.plate); }
      lines.push('Ticket #' + toast.no);
      if (toast.products) { lines.push(toast.products); }
      lines.forEach(function (l, n) { if (n) { body.appendChild(document.createElement('br')); } body.appendChild(document.createTextNode(l)); });
      setTimeout(function () { box.classList.add('show'); }, 250);
      setTimeout(function () { box.classList.remove('show'); }, 5500);
    } else { document.getElementById('pfToast').style.display = 'none'; }
  }
})();
</script>
@endsection