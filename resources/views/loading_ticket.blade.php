@extends('layouts.app')
@section('content')

    <style>
    /* PA FUEL 118 frosted-glass watermark background (decorative only; no workflow changes). */
    body{position:relative;background-color:#f1f6f2;background-image:radial-gradient(ellipse at 12% 8%,rgba(34,100,61,.10),transparent 45%),radial-gradient(ellipse at 88% 92%,rgba(198,157,65,.09),transparent 42%)}
    body::before{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;background-image:url("assets/logo1.webp");background-repeat:no-repeat;background-position:center center;background-size:min(58vw,620px) auto;opacity:.085;filter:saturate(.85);}
    .lt-wrap{position:relative;z-index:1;max-width:100%;font-family:Bahnschrift,'Bahnschrift Light','Segoe UI',Arial,sans-serif}.lt-wrap input,.lt-wrap select,.lt-wrap button{font-family:inherit}.lt-tabs a{display:inline-block;padding:8px 16px;margin-right:4px;border:1px solid #bbb;text-decoration:none;color:inherit;border-radius:4px 4px 0 0}
    .lt-tabs a.on{background:#1f4d2e;color:#fff;border-color:#1f4d2e}   /* unchanged: still the active colour of the Trucks tab */
    /* Per-tab active colours (only the ACTIVE tab is coloured; each tab has its own class) */
    .lt-tabs a.lt-tab-create.on{background:var(--lt-tab);border-color:var(--lt-tab)}     /* Create Ticket = colour of the ACTIVE PHASE (set inline from tks_active_phase()) */
    .lt-tabs a.lt-tab-history.on{background:#0f766e;border-color:#0f766e}
    .lt-tabs a.lt-tab-pending.on{background:#b45309;border-color:#b45309}                /* Pending = amber */
    .lt-tab-count{display:inline-block;min-width:18px;margin-left:6px;padding:0 6px;border-radius:10px;background:#dc2626;color:#fff;font-size:11px;font-weight:700;line-height:18px;text-align:center}                /* Ticket History = teal, independent of the phase */
    .lt-box{border:1px solid #ccc;padding:14px;margin:0 0 14px;border-radius:0 4px 4px 4px;background:#fff}
    .lt-msg{padding:10px 12px;margin:10px 0;border-radius:4px}.lt-msg.ok{background:#e3f4e6;border:1px solid #9c9}.lt-msg.err{background:#fde5e5;border:1px solid #d99}
    /* PREMIUM TRUCK SEARCH FEEDBACK + HIGH-VISIBILITY TRUCK / HISTORY UI */
    .lt-wrap .lt-msg.err{
        position:relative;display:flex;align-items:flex-start;gap:14px;
        padding:18px 20px;margin:18px 0;border:1px solid #fecaca;border-left:5px solid #dc2626;
        border-radius:16px;background:linear-gradient(135deg,#fff7f7 0%,#fff 72%);
        color:#7f1d1d;box-shadow:0 12px 28px rgba(127,29,29,.09);
        animation:lt-alert-in .32s cubic-bezier(.2,.8,.2,1) both;
    }
    .lt-no-truck-alert .lt-alert-icon{
        display:grid;place-items:center;flex:0 0 44px;width:44px;height:44px;
        border-radius:14px;background:#fee2e2;color:#b91c1c;
        box-shadow:inset 0 0 0 1px rgba(185,28,28,.08);
    }
    .lt-no-truck-alert .lt-alert-title{display:block;margin:0 0 5px;font-size:15px;font-weight:850;letter-spacing:.02em;color:#991b1b}
    .lt-no-truck-alert .lt-alert-copy{margin:0;color:#7f1d1d;line-height:1.55;overflow-wrap:anywhere}
    .lt-no-truck-alert .lt-plate-chip{display:inline-flex;align-items:center;margin:2px 2px;padding:4px 10px;border:1px solid #fca5a5;border-radius:8px;background:#fff;color:#991b1b;font-weight:850;letter-spacing:.07em}
    .lt-wrap .lt-t{border-collapse:separate!important;border-spacing:0;width:100%;font-size:13px;background:#fff;border:1px solid #e2e8f0;border-radius:13px;overflow:hidden}
    .lt-wrap .lt-t th{background:linear-gradient(135deg,#172b24,#24543a);color:#fff;font-size:11px;font-weight:800;letter-spacing:.055em;text-transform:uppercase;white-space:nowrap;border:0;border-bottom:1px solid #dbe5df;padding:13px 12px}
    .lt-wrap .lt-t td{padding:12px;border:0;border-bottom:1px solid #edf1ee;color:#24332b;vertical-align:middle}
    .lt-wrap .lt-t tr:last-child td{border-bottom:0}
    .lt-wrap .lt-t tbody tr:nth-child(even),.lt-wrap .lt-t tr:nth-child(even){background:#f8fbf9}
    .lt-wrap .lt-t tr:hover td{background:#effaf3}
    .lt-wrap .lt-t td:first-child{font-weight:800;color:#334155;white-space:nowrap}
    .lt-wrap .lt-t td.lt-total-volume{font-weight:850;color:#14532d;font-variant-numeric:tabular-nums}
    .lt-wrap .lt-t td.lt-empty{padding:28px 14px;background:#f8fafc;color:#64748b;text-align:center;letter-spacing:.04em}
    .lt-wrap .lt-actions{min-width:150px;white-space:normal}
    .lt-wrap .lt-actions .lt-btn{margin:2px 3px 2px 0;padding:7px 11px;min-height:32px;font-size:11px;font-weight:800;letter-spacing:.025em}
    .lt-wrap .lt-t td:nth-child(2){font-weight:750}
    .lt-wrap .lt-t .lt-status-pill{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:999px;font-size:10px;font-weight:850;letter-spacing:.05em;white-space:nowrap}
    .lt-wrap .lt-truck-heading{display:flex;align-items:center;gap:12px;margin:8px 0 16px}
    .lt-wrap .lt-truck-avatar{display:grid;place-items:center;flex:0 0 48px;height:48px;border-radius:15px;background:linear-gradient(145deg,#dcfce7,#bbf7d0);color:#166534;box-shadow:0 6px 16px rgba(22,101,52,.12)}
    .lt-wrap .lt-truck-heading h3{margin:0;font-size:clamp(20px,3vw,28px);font-weight:900;letter-spacing:.025em;color:#14271c}
    .lt-wrap .lt-truck-subtitle{margin:3px 0 0;color:#64748b;font-size:12px}
    .lt-wrap .lt-truck-facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin:12px 0 18px}
    .lt-wrap .lt-truck-fact{min-width:0;padding:14px 15px;border:1px solid #e2e8f0;border-radius:14px;background:linear-gradient(145deg,#fff,#f8fafc);box-shadow:0 5px 15px rgba(15,23,42,.035)}
    .lt-wrap .lt-truck-fact span{display:block;margin-bottom:6px;color:#64748b;font-size:10px;font-weight:850;letter-spacing:.09em;text-transform:uppercase}
    .lt-wrap .lt-truck-fact b{display:block;color:#172b24;font-size:14px;overflow-wrap:anywhere}
    .lt-wrap .lt-history-title{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin:22px 0 10px}
    .lt-wrap .lt-history-title h4{margin:0;color:#172b24;font-size:17px;font-weight:850}
    .lt-wrap #ovWrap{border:1px solid #e2e8f0;border-radius:13px;background:#fff;box-shadow:0 8px 22px rgba(15,23,42,.045)}
    .lt-wrap #ovTable{min-width:920px}
    .lt-wrap #ltResults{border:1px solid #e2e8f0;border-radius:13px;background:#fff;box-shadow:0 8px 22px rgba(15,23,42,.045)}
    .lt-wrap #ltResults .lt-t{min-width:900px}
    @keyframes lt-alert-in{from{opacity:0;transform:translateY(8px) scale(.99)}to{opacity:1;transform:translateY(0) scale(1)}}
    @media(max-width:640px){
      .lt-wrap .lt-msg.err{padding:14px;gap:10px;border-radius:13px}
      .lt-no-truck-alert .lt-alert-icon{flex-basis:38px;width:38px;height:38px}
      .lt-wrap .lt-truck-facts{grid-template-columns:repeat(2,minmax(0,1fr))}
      .lt-wrap .lt-truck-fact{padding:11px}
    }
    @media(prefers-reduced-motion:reduce){.lt-wrap .lt-msg.err{animation:none!important}}

    .lt-wrap table.lt-t{width:100%;border-collapse:collapse}.lt-t th,.lt-t td{border:1px solid #ccc;padding:6px 8px;text-align:left}
    .lt-t td.lt-total-volume,.lt-t th.lt-total-volume{white-space:nowrap;min-width:88px}
    .lt-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px}
    .lt-grid label{display:block;font-size:12px;font-weight:bold;margin-bottom:3px}.lt-grid input,.lt-grid select{display:block;width:100%;max-width:100%;min-width:0;padding:8px;box-sizing:border-box}.lt-grid>div{min-width:0}.lt-driver-row{display:flex;gap:8px;align-items:center;margin-top:8px;flex-wrap:wrap;max-width:100%}
    .lt-btn{--ltb:#1f4d2e;position:relative;display:inline-block;padding:8px 16px;min-height:36px;border:0;border-radius:6px;background:var(--ltb);color:#fff;cursor:pointer;text-decoration:none;font-size:14px;line-height:1.2;text-align:center;box-shadow:0 1px 2px rgba(0,0,0,.2);transition:transform .18s ease-out,box-shadow .18s ease-out,filter .18s ease-out;-webkit-tap-highlight-color:transparent;user-select:none}
    /* states: normal -> hover -> pressed -> focus -> loading -> disabled (same for every button) */
    @media (hover:hover){.lt-btn:hover{transform:translateY(-2px);box-shadow:0 7px 14px -5px rgba(0,0,0,.4);filter:brightness(1.1)}}
    .lt-btn:active,.lt-btn.is-pressed{transform:scale(.96);box-shadow:0 1px 2px rgba(0,0,0,.25);filter:brightness(.94);transition-duration:.08s}
    .lt-btn:focus-visible{outline:3px solid rgba(37,99,235,.6);outline-offset:2px}
    .lt-btn:disabled,.lt-btn.is-disabled{opacity:.55;cursor:not-allowed;transform:none;box-shadow:none;filter:none}
    .lt-btn.is-loading{cursor:progress;opacity:.92;transform:none;pointer-events:none}
    .lt-btn.is-loading::before{content:"";display:inline-block;width:11px;height:11px;margin-right:8px;vertical-align:-1px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:lt-spin .7s linear infinite}
    .lt-btn[hidden]{display:none}
    .lt-btn.lt-pop{animation:lt-pop .2s ease-out}
    @keyframes lt-spin{to{transform:rotate(360deg)}}
    @keyframes lt-pop{0%{opacity:0;transform:scale(.9)}100%{opacity:1;transform:none}}
    @keyframes lt-rise{0%{opacity:0;transform:translateY(8px)}100%{opacity:1;transform:none}}
    /* plate number search bar */
    .lt-wrap .lt-search-form{display:flex;flex-wrap:wrap;gap:8px;align-items:center;min-width:0;max-width:100%}
    .lt-wrap .lt-search{position:relative;display:flex;align-items:center;width:300px;max-width:100%;transition:width .25s ease-out}
    .lt-wrap .lt-search:focus-within{width:380px}
    .lt-wrap .lt-search input{width:100%;min-height:40px;padding:9px 14px 9px 42px;border:1.5px solid #c4cfc8;border-radius:999px;background:#fff;font-size:14px;letter-spacing:.3px;text-transform:uppercase;box-shadow:0 1px 3px rgba(16,24,20,.1);outline:none;transition:border-color .2s ease-out,box-shadow .2s ease-out}
    .lt-wrap .lt-search input::placeholder{text-transform:none;letter-spacing:0;color:#77847c}
    .lt-wrap .lt-search:focus-within input{border-color:#1f4d2e;box-shadow:0 0 0 3px rgba(31,77,46,.16),0 6px 16px -6px rgba(16,24,20,.3)}
    .lt-search-ic{position:absolute;left:14px;top:50%;width:18px;height:18px;margin-top:-9px;color:#77847c;pointer-events:none;transition:transform .25s ease-out,color .2s ease-out}
    .lt-search:focus-within .lt-search-ic{color:#1f4d2e;transform:scale(1.12) translateX(1px)}
    /* results + "no truck" animation (only opacity/transform: the page never jumps) */
    .lt-results{transition:opacity .12s ease-out}.lt-results.lt-out{opacity:.35}
    .lt-results.lt-rise{animation:lt-rise .28s ease-out both}
    .lt-t td.lt-empty{text-align:center;padding:22px 8px;font-weight:bold;letter-spacing:1px;color:#6b7280}
    .lt-empty span{display:inline-block;animation:lt-rise .3s ease-out both}
    @media (max-width:640px){
        .lt-wrap .lt-search,.lt-wrap .lt-search:focus-within{width:100%}
        .lt-wrap .lt-search input{font-size:16px}
        .lt-btn{min-height:40px}
    }
    @media (prefers-reduced-motion:reduce){.lt-btn,.lt-wrap .lt-search,.lt-search-ic,.lt-results{transition:none!important}.lt-btn.lt-pop,.lt-results.lt-rise,.lt-empty span{animation:none!important}}
    .lt-btn.g{--ltb:#666}.lt-btn.r{--ltb:#a33}.lt-tot{font-size:16px;font-weight:bold;line-height:1.7}
    .lt-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.lt-row input{padding:7px}

    /* ==========================================================
       PREMIUM GLASSMORPHISM — CREATE TICKET INPUTS + PLATE SEARCH
       Visual-only enhancement: keeps the existing form behavior.
       ========================================================== */
    .lt-wrap #lt-form .lt-grid>div{
        position:relative;
        padding:12px;
        border:1px solid rgba(148,163,184,.24);
        border-radius:16px;
        background:linear-gradient(145deg,rgba(255,255,255,.92),rgba(239,246,255,.72));
        box-shadow:0 8px 22px rgba(15,23,42,.055),inset 0 1px 0 rgba(255,255,255,.9);
        backdrop-filter:blur(12px);
        -webkit-backdrop-filter:blur(12px);
        transition:transform .22s ease,box-shadow .22s ease,border-color .22s ease;
        animation:lt-glass-enter .42s both;
    }
    .lt-wrap #lt-form .lt-grid>div:nth-child(2n){animation-delay:.035s}
    .lt-wrap #lt-form .lt-grid>div:nth-child(3n){animation-delay:.07s}
    .lt-wrap #lt-form .lt-grid>div:focus-within{
        border-color:rgba(14,165,233,.72);
        box-shadow:0 0 0 3px rgba(14,165,233,.12),0 12px 28px rgba(15,23,42,.10);
        transform:translateY(-2px);
    }
    .lt-wrap #lt-form .lt-grid label{
        color:#334155;
        font-size:11px;
        font-weight:800;
        letter-spacing:.075em;
        text-transform:uppercase;
        margin:0 0 7px;
    }
    .lt-wrap #lt-form .lt-grid input,
    .lt-wrap #lt-form .lt-grid select{
        min-height:43px;
        padding:10px 12px;
        border:1px solid rgba(148,163,184,.48);
        border-radius:11px;
        color:#0f172a;
        background:rgba(255,255,255,.78);
        box-shadow:inset 0 1px 2px rgba(15,23,42,.035);
        outline:none;
        font-size:14px;
        transition:border-color .2s ease,background .2s ease,box-shadow .2s ease,transform .2s ease;
    }
    .lt-wrap #lt-form .lt-grid input:focus,
    .lt-wrap #lt-form .lt-grid select:focus{
        border-color:#0ea5e9;
        background:rgba(255,255,255,.98);
        box-shadow:0 0 0 4px rgba(14,165,233,.13),0 5px 14px rgba(14,165,233,.08);
    }
    .lt-wrap #lt-form .lt-grid input[readonly]{
        color:#334155;
        background:linear-gradient(135deg,rgba(226,232,240,.82),rgba(248,250,252,.95));
        border-style:dashed;
        font-weight:700;
    }
    .lt-wrap .lt-plate-search{
        position:relative;
        padding:18px;
        gap:12px;
        border:1px solid rgba(255,255,255,.75);
        border-radius:20px;
        background:linear-gradient(125deg,rgba(255,255,255,.82),rgba(224,242,254,.64),rgba(236,253,245,.60));
        box-shadow:0 14px 35px rgba(15,23,42,.085),inset 0 1px 0 rgba(255,255,255,.95);
        backdrop-filter:blur(18px);
        -webkit-backdrop-filter:blur(18px);
        overflow:hidden;
        isolation:isolate;
    }
    .lt-wrap .lt-plate-search:before{
        content:"";
        position:absolute;
        z-index:-1;
        inset:0 auto 0 -45%;
        width:35%;
        pointer-events:none;
        background:linear-gradient(105deg,transparent,rgba(255,255,255,.65),transparent);
        transform:skewX(-18deg);
        animation:lt-glass-shimmer 5.5s ease-in-out infinite;
    }
    .lt-wrap .lt-plate-search>label{
        color:#0f172a;
        font-size:12px;
        letter-spacing:.08em;
        white-space:nowrap;
    }
    .lt-wrap .lt-plate-search .lt-plate-input{
        box-sizing:border-box;
        width:clamp(220px,35vw,370px);
        max-width:100%;
        min-height:48px;
        padding:12px 18px;
        border:1px solid rgba(100,116,139,.38);
        border-radius:14px;
        outline:none;
        color:#0f172a;
        background:rgba(255,255,255,.78);
        box-shadow:inset 0 1px 2px rgba(15,23,42,.04),0 5px 16px rgba(15,23,42,.05);
        font-size:16px;
        font-weight:750;
        letter-spacing:.09em;
        text-transform:uppercase;
        transition:border-color .22s ease,box-shadow .22s ease,background .22s ease,transform .22s ease;
    }
    .lt-wrap .lt-plate-search .lt-plate-input::placeholder{
        color:#94a3b8;font-weight:500;letter-spacing:.015em;text-transform:none;
    }
    .lt-wrap .lt-plate-search .lt-plate-input:focus{
        border-color:#0284c7;
        background:rgba(255,255,255,.98);
        box-shadow:0 0 0 4px rgba(14,165,233,.16),0 10px 24px rgba(2,132,199,.14);
        transform:translateY(-1px);
    }
    .lt-wrap .lt-plate-search .lt-btn{
        min-height:46px;
        padding:11px 22px;
        border-radius:13px;
        background:linear-gradient(135deg,#0369a1,#0f766e);
        box-shadow:0 8px 18px rgba(3,105,161,.22);
        font-weight:800;
        letter-spacing:.045em;
    }
    @keyframes lt-glass-enter{
        from{opacity:0;transform:translateY(9px)}
        to{opacity:1;transform:translateY(0)}
    }
    @keyframes lt-glass-shimmer{
        0%,18%{left:-45%;opacity:0}
        28%{opacity:1}
        55%,100%{left:125%;opacity:0}
    }
    @media(max-width:640px){
        .lt-wrap .lt-plate-search{align-items:stretch;padding:14px;border-radius:16px}
        .lt-wrap .lt-plate-search>label{width:100%}
        .lt-wrap .lt-plate-search .lt-plate-input{width:100%;font-size:16px}
        .lt-wrap .lt-plate-search .lt-btn{width:100%}
        .lt-wrap #lt-form .lt-grid>div{padding:10px}
    }
    @media(prefers-reduced-motion:reduce){
        .lt-wrap #lt-form .lt-grid>div,.lt-wrap .lt-plate-search:before{animation:none!important}
        .lt-wrap #lt-form .lt-grid>div,.lt-wrap #lt-form .lt-grid input,
        .lt-wrap #lt-form .lt-grid select,.lt-wrap .lt-plate-search .lt-plate-input{transition:none!important}
    }
    </style>
    <style>.ticket-stage{
    width:198mm;
    height:283mm;
    margin:10px auto;
    position:relative;
}

.ticket-stage .sheet{
    margin:0;
    transform-origin:top left;
}

#zoomLevel{
    display:inline-block;
    min-width:52px;
    text-align:center;
    font-weight:bold;
}</style>
    <style>
.tk .ic {
    text-align: center !important;
    vertical-align: middle !important;
}
    .tk .dc .doc-header th {
        background:#F4B183;
        color:#000;
        font-weight:bold;
    }

    /* PPE - YELLOW GREEN */
    .tk .dc .ppe-header th {
        background:#A9D18E;
        color:#000;
        font-weight:bold;
    }
    
/* Keep VIEW, EDIT and DELETE fully visible */
.lt-t td.lt-actions,
.lt-t td:last-child {
    white-space: nowrap;
    min-width: 0;
    padding-left: 5px;
    padding-right: 5px;
}

.lt-t td.lt-actions .lt-btn,
.lt-t td:last-child .lt-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-sizing: border-box;
    padding: 8px 10px;
    min-width: 0;
    margin: 2px;
    font-size: 12px;
    white-space: nowrap;
}

.lt-t td.lt-actions form,
.lt-t td:last-child form {
    display: inline-block;
    margin: 0;
    vertical-align: middle;
}


    .lt-t td:last-child .lt-btn,
    .lt-t td:last-child form {
        display: inline-block;
        vertical-align: middle;
        margin-right: 4px;
    }

    .lt-t td:last-child form {
        margin: 0;
    }
</style>
    <div class="lt-wrap">
    <h2>Loading Ticket</h2>
<?php
    /* ATWs waiting for the Operator: still waiting for approval, or approved and no ticket created yet. */
    $atwTkMap = []; foreach (lt_tickets_load() as $atwX) { if (!empty($atwX['authority_id'])) { $atwTkMap[(string)$atwX['authority_id']] = (int)$atwX['no']; } }
    $atwWait = [];
    foreach (auth_load() as $atw) {
        $stA = (string)($atw['status'] ?? '');
        if ($stA === 'Pending Review' || ($stA === 'Approved' && empty($atwTkMap[(string)($atw['id'] ?? '')]))) { $atwWait[] = $atw; }
    }
    usort($atwWait, function ($a, $b) { return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')); });
?>
    <div class="lt-tabs">
<?php $ltCreateColor = ((int)tks_active_phase() === 1)
         ? (defined('TKS_COLOR_PHASE1') ? TKS_COLOR_PHASE1 : '#4f46e5')
         : (defined('TKS_COLOR_PHASE2') ? TKS_COLOR_PHASE2 : '#00bcd4'); ?>
     <a class="lt-tab-pending {!! $tab === 'pending' ? 'on' : '' !!}" href="{{ $self }}?tab=pending">Pending{!! count($atwWait) > 0 ? '<span class="lt-tab-count">' . (int)count($atwWait) . '</span>' : '' !!}</a>
     <a class="lt-tab-create {!! $tab === 'create' ? 'on' : '' !!}" style="--lt-tab:{{ $ltCreateColor }}" href="{{ $self }}?tab=create">Create Ticket</a>
     <a class="lt-tab-history {!! $tab === 'history' ? 'on' : '' !!}" href="{{ $self }}?tab=history">Ticket History</a>
     <a class="lt-tab-trucks {!! $tab === 'trucks' ? 'on' : '' !!}" href="{{ $self }}?tab=trucks">Trucks</a>
     <a class="lt-tab-topup {!! $tab === 'topup' ? 'on' : '' !!}" href="{{ $self }}?tab=topup">Top Up</a>
     <a class="lt-tab-tuhistory {!! $tab === 'tuhistory' ? 'on' : '' !!}" href="{{ $self }}?tab=tuhistory">Top Up History</a>
    </div>
 <div class="lt-box">

<script>
/* Shared helpers for the Loading Ticket popups (styled modal from layouts/dialogs; falls back to the browser popup). */
window.ltNotify = function (type, title, msg) { if (window.pfAlert) { pfAlert(msg, { type: type, title: title }); } else { alert(msg); } };
window.ltIssues = function (head, lines) { return head + '\n\n' + lines.map(function (l) { return '\u2022 ' + l; }).join('\n'); };
</script>
<?php $createdTicket = (int)($_GET['created'] ?? 0); ?>@if ($createdTicket > 0)
<script>
window.addEventListener('load', function () {
    ltNotify('ok', 'Ticket created', 'Loading Ticket #{!! (int)$createdTicket !!} created successfully!');
});
</script>
@endif<?php if ($flash) {
    $ltFlashErr   = ($flash[0] === 'err');
    $ltFlashText  = trim((string)preg_replace('/^Ticket (?:was )?NOT (?:saved|created|generated)\.\s*/i', '', (string)$flash[1]));
    $ltFlashTitle = $ltFlashErr ? (preg_match('/^Ticket (?:was )?NOT /i', (string)$flash[1]) ? 'Ticket not saved' : 'Something went wrong') : null;
    $ltJson = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT; ?>
<noscript><div class="lt-msg {{ $flash[0] }}">{{ $flash[1] }}</div></noscript>
<script>
window.addEventListener('load', function () {
    ltNotify({!! json_encode($ltFlashErr ? 'error' : 'ok', $ltJson) !!}, {!! json_encode($ltFlashTitle, $ltJson) !!}, {!! json_encode($ltFlashText !== '' ? $ltFlashText : (string)$flash[1], $ltJson) !!});
});
</script>
<?php } ?>

    @if ($tab === 'pending')<?php $atwTrucks = lt_trucks_load(); $atwNeedReview = 0; foreach ($atwWait as $aw) { if (($aw['status'] ?? '') === 'Pending Review') { $atwNeedReview++; } } ?>
     <style>
      .lt-pd-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0 0 10px}
      .lt-pd-bar input{flex:1 1 260px;max-width:420px;padding:9px 11px;border:1px solid #cbd5e1;border-radius:7px;font-size:14px;min-width:0}
      .lt-pd-wrap{overflow-x:auto}
      .lt-pd-t tr.pd-go{cursor:pointer}.lt-pd-t tr.pd-go:hover td{background:#f1f8ef}
      .lt-pd-pill{display:inline-block;padding:2px 10px;border-radius:12px;font-size:12px;font-weight:700;white-space:nowrap}
      .lt-pd-pill.pend{background:#fff3cd;color:#8a6d00}.lt-pd-pill.ok{background:#dff3e3;color:#1b6b30}
     </style>
     <h3>PENDING AUTHORITY TO WITHDRAW</h3>
     <p style="margin:0 0 10px;font-size:13px;color:#566">Authority to Withdraw submitted by Staff. Open an approved one to allocate its products to the truck's compartments and create the Loading Ticket.
      @if ($atwNeedReview > 0)<b style="color:#8a6d00">{!! (int)$atwNeedReview !!} still waiting for approval.</b>@endif</p>
     <div class="lt-pd-bar"><input type="search" id="pdSearch" placeholder="Search control no., company, plate, driver, product..." autocomplete="off"></div>
     @if (!$atwWait)
      <div class="lt-msg ok">No pending Authority to Withdraw right now. Use the Create Ticket tab to enter a ticket manually.</div>
     @else
     <div class="lt-pd-wrap"><table class="lt-t lt-pd-t" id="pdTable">
      <tr><th>Control No.</th><th>Company</th><th>Plate #</th><th>Driver</th><th>Requested Products</th><th>Total (L)</th><th>Pick-up</th><th>Status</th><th></th></tr>
      @foreach ($atwWait as $r)<?php $st = (string)($r['status'] ?? ''); $pdLabel = $st === 'Approved' ? 'Approved - No Loading Ticket Yet' : $st; $pdCos = !empty($r['companies']) ? array_values((array)$r['companies']) : [$r];
            $pdVol = auth_req_volumes($r); $pdProds = [];
            foreach (AUTH_PRODUCTS as $pdCode => $pdInfo) { if (($pdVol[$pdCode] ?? 0) > 0) { $pdProds[] = $pdInfo['name'] . ': ' . auth_fmt_liters($pdVol[$pdCode]) . ' L'; } }
            $pdPlate = trim((string)($r['plate_no'] ?? '')); $pdTruck = null;
            if ($pdPlate !== '') { $pdTruck = lt_truck_find($atwTrucks, $pdPlate, (string)($r['driver'] ?? '')) ?: (lt_trucks_by_plate($atwTrucks, $pdPlate)[0] ?? null); }
            $pdUrl = $st === 'Approved' ? auth_create_url($r) : '';
            $pdHay = strtolower(implode(' ', array_merge(
                array_map(function ($c) { return (string)($c['control_no'] ?? ''); }, $pdCos),
                array_map(function ($c) { return (string)($c['company_name'] ?? ''); }, $pdCos),
                [$pdPlate, (string)($r['driver'] ?? ''), implode(' ', $pdProds), $st, $pdLabel]))); ?>
       <tr class="{!! $pdUrl !== '' ? 'pd-go' : '' !!}" data-hay="{{ $pdHay }}"@if ($pdUrl !== '') data-href="{{ $pdUrl }}"@endif>
        <td>{!! implode('<br>', array_map(function ($c) { return h((string)($c['control_no'] ?? '')); }, $pdCos)) !!}</td>
        <td>{!! implode('<br>', array_map(function ($c) { return h((string)($c['company_name'] ?? '') !== '' ? (string)$c['company_name'] : '-'); }, $pdCos)) !!}</td>
        <td>{{ $pdPlate !== '' ? $pdPlate : '-' }}{!! $pdTruck ? lt_expiry_badge($pdTruck) : '' !!}</td>
        <td>{{ trim((string)($r['driver'] ?? '')) !== '' ? $r['driver'] : '-' }}</td>
        <td>{!! $pdProds ? implode('<br>', array_map('h', $pdProds)) : '-' !!}</td>
        <td class="lt-total-volume">{{ auth_fmt_liters($r['total_volume'] ?? 0) }}</td>
        <td>{{ !empty($r['pickup_date']) ? date('M d, Y', strtotime($r['pickup_date'])) : '-' }}</td>
        <td><span class="lt-pd-pill {{ auth_status_class($st) }}" style="white-space:normal;max-width:150px;line-height:1.3">{{ $pdLabel }}</span></td>
        <td style="white-space:nowrap">
         @if ($st === 'Approved')<a class="lt-btn" href="{{ $pdUrl }}">OPEN</a>
         @else<a class="lt-btn g" href="authority_requests.php?id={{ urlencode($r['id']) }}">REVIEW</a>@endif
        </td></tr>
      @endforeach
     </table></div>
     <div class="lt-msg ok" id="pdNone" hidden>No pending Authority to Withdraw matches your search.</div>
     <script>
     (function(){
       var q=document.getElementById('pdSearch'),tb=document.getElementById('pdTable'),none=document.getElementById('pdNone');
       if(!tb||!q) return;
       var rows=[].slice.call(tb.querySelectorAll('tr[data-hay]'));
       q.addEventListener('input',function(){var t=(q.value||'').trim().toLowerCase(),n=0;
         rows.forEach(function(r){var ok=!t||r.getAttribute('data-hay').indexOf(t)>=0;r.style.display=ok?'':'none';if(ok)n++;});
         none.hidden=n>0;});
       tb.addEventListener('click',function(e){
         if(e.target.closest('a,button')) return;
         var r=e.target.closest('tr[data-href]'); if(r) location.href=r.getAttribute('data-href');
       });
     })();
     </script>
     @endif
    @elseif ($tab === 'create')<?php $plateQ = lt_plate($_GET['plate'] ?? '');
        $driverQ = lt_text($_GET['driver'] ?? '');
        $trucks = lt_trucks_load();

        /* ---- AUTHORITY MODE (Admin / Operator): the page was opened from an approved Authority to Withdraw. Nothing is created or deducted here;
           the ticket is only created when the Admin presses the create button, through the normal 'generate' action. ---- */
        $authReq = null; $authId = ''; $authTicketNo = 0; $authNoPlate = false; $authQ = '';
        if (!empty($_GET['authority']) && (app_is_admin() || app_is_operator())) {
            $authId = trim((string)$_GET['authority']);
            $authReq = auth_find(auth_load(), $authId);
            if (!$authReq) { echo '<div class="lt-msg err">Authority to Withdraw not found.</div>'; $authId = ''; }
            elseif (($authReq['status'] ?? '') !== 'Approved') { echo '<div class="lt-msg err">Authority ' . h($authReq['control_no']) . ' is not approved yet (status: ' . h($authReq['status']) . ').</div>'; $authReq = null; $authId = ''; }
            else {
                $authQ = '&authority=' . urlencode($authId);
                $authTicketNo = auth_existing_ticket($authReq);
                $authNoPlate = trim((string)($authReq['plate_no'] ?? '')) === '';
            }
        }

        $plateMatches = $plateQ !== ''
            ? lt_trucks_by_plate($trucks, $plateQ)
            : [];

        $truck = null;

        if ($plateQ !== '' && $driverQ !== '') {
            $truck = lt_truck_find($trucks, $plateQ, $driverQ);
            /* authority link carried a driver name that is not registered for this plate: fall back to the normal driver selection */
            if (!$truck && $authReq && $plateMatches) { $driverQ = ''; }
        } ?>
     @if ($authReq)<?php $aVol = auth_req_volumes($authReq); ?>
     <div class="lt-msg ok" style="border-width:2px">
      <b>Authority to Withdraw {{ $authReq['control_no'] }} &mdash; APPROVED.</b>
      @if ($authTicketNo > 0)
       <br>Loading Ticket #{!! (int)$authTicketNo !!} has already been created from this Authority.
       <a class="lt-btn" style="margin-left:8px" target="_blank" href="{{ $self }}?view=ticket&amp;no={!! (int)$authTicketNo !!}">OPEN LOADING TICKET #{!! (int)$authTicketNo !!}</a>
      
       
      @endif
      <a class="lt-btn g" style="margin-left:8px" href="{{ $self }}?tab=pending">&larr; BACK TO PENDING</a>
     </div>
     @if ($authNoPlate && $authTicketNo <= 0)
     <div class="lt-msg err">This Authority has no Plate Number. Please select or enter the correct truck before creating the Loading Ticket.</div>
     @endif
     @endif
     @if (lt_can_switch_phase())
     {!! tks_phase_switch_css() !!}
     {!! tks_phase_switch_html((int)tks_active_phase()) !!}
     <script>
     (function(){
       var sw=document.getElementById('ph-sw'), btn=document.getElementById('ph-btn'), msg=document.getElementById('ph-msg'), CSRF={!! json_encode($csrf) !!}, busy=false, dirty=false;
       if(!sw||!btn) return;
       /* any change inside the ticket form counts as unsaved work (the page reloads after a switch) */
       ['input','change'].forEach(function(ev){ document.addEventListener(ev,function(e){ if(e.target&&e.target.closest&&e.target.closest('#lt-form')) dirty=true; },true); });
       btn.addEventListener('click',function(){
         if(busy) return;
         var cur=(sw.getAttribute('data-phase')==='1')?1:2, next=(cur===1)?2:1;
         if(dirty&&!confirm('Switching to PHASE '+next+' reloads this page. The ticket entries you have not generated yet will be cleared. Switch anyway?')) return;
         var fd=new FormData(); fd.append('csrf',CSRF); fd.append('action','set_phase'); fd.append('phase',next);
         busy=true; btn.disabled=true; msg.textContent='';
         PhSwitch.set(next); PhSwitch.busy(true);            /* instant, optimistic animation; reverted if the save fails */
         function undo(t){ busy=false; btn.disabled=false; PhSwitch.busy(false); PhSwitch.set(cur); msg.textContent=t; }
         fetch(location.pathname,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
           if(j&&j.ok){ PhSwitch.set(j.phase); PhSwitch.busy(false); PhSwitch.arrive(); PhSwitch.leave(document.querySelector('.main')); setTimeout(function(){ if(window.paFuelSaveLoadingTicketDraft){ window.paFuelSaveLoadingTicketDraft(); } location.reload(); },520); }
           else { undo((j&&j.error)||'Could not switch phase.'); }
         }).catch(function(){ undo('Could not switch phase. Please try again.'); });
       });
     })();
     </script>
     @endif
     <form method="get" class="lt-row lt-plate-search"><input type="hidden" name="tab" value="create"><?php if ($authId !== '') { echo '<input type="hidden" name="authority" value="' . h($authId) . '">'; } ?>
      <label><b>PLATE NUMBER</b></label>
      <input class="lt-plate-input" name="plate" value="{{ $plateQ }}" placeholder="Enter plate number " style="text-transform:uppercase" autofocus>
      <button class="lt-btn">SEARCH</button></form>
     @if ($plateQ !== '' && !$plateMatches)

    <div class="lt-msg err lt-no-truck-alert" role="alert" aria-live="polite">
        <span class="lt-alert-icon" aria-hidden="true">
            <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.3 3.9 2.6 17.2A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
                <path d="M12 9v4"/><path d="M12 17h.01"/>
            </svg>
        </span>
        <span>
            <strong class="lt-alert-title">TRUCK NOT FOUND</strong>
            <p class="lt-alert-copy">We couldn’t find a registered truck matching plate number
                <span class="lt-plate-chip">{{ $plateQ }}</span>.
                Check the plate number and try again, or contact an administrator if this truck needs to be registered.
            </p>
        </span>
    </div>

@elseif ($plateQ !== '' && count($plateMatches) > 1 && $driverQ === '')

    {!! lt_block_alert_plate($plateMatches) !!}

    <h3>SELECT DRIVER</h3>

    <p>
        Plate number <b>{{ $plateQ }}</b> has multiple drivers.
        Please select the driver for this loading ticket.
    </p>

    <form method="get" class="lt-row">

        <input type="hidden"
               name="tab"
               value="create">
        <?php if ($authId !== '') { echo '<input type="hidden" name="authority" value="' . h($authId) . '">'; } ?>

        <input type="hidden"
               name="plate"
               value="{{ $plateQ }}">

        <label><b>DRIVER</b></label>

        <select name="driver" required style="padding:7px;min-width:260px;">

            <option value="">-- SELECT DRIVER --</option>

            @foreach ($plateMatches as $match)

                <option value="{{ $match['driver'] }}"{!! $match['status'] !== 'ACTIVE' ? ' disabled' : '' !!}>
                    {{ $match['driver'] }}
                    {!! $match['status'] !== 'ACTIVE' ? ' - ' . h($match['status']) : '' !!}
                </option>

            @endforeach

        </select>

        <button class="lt-btn">
            SELECT DRIVER
        </button>

    </form>

@elseif ($plateQ !== '' && count($plateMatches) === 1 && $driverQ === '')<?php $truck = $plateMatches[0];

    if ($truck['status'] !== 'ACTIVE') {
        echo lt_block_alert($truck);

        $truck = null;
    } ?>

@elseif ($truck && $truck['status'] !== 'ACTIVE')

    {!! lt_block_alert($truck) !!}

    <?php $truck = null; ?>

@endif

<?php if ($truck && $authReq && $authTicketNo > 0) { $truck = null; } ?>
@if ($truck)<?php $now = lt_now();
    $next = lt_next_number(lt_tickets_load());
    /* authority mode: how the Authority's compartments map onto THIS truck */
    $aFits = false; $aAlloc = []; $aReq = []; $aGroups = []; $aFull = false;
    if ($authReq) { [$aFits, $aAlloc] = auth_alloc_for_truck($authReq, lt_active($truck)); $aReq = auth_req_volumes($authReq); $aGroups = auth_req_groups($authReq); $aFull = !empty($authReq['full_load']); } ?>
     <hr><h3>CREATE LOADING TICKET</h3>
     <?php $tkExp = lt_truck_expiry($truck); ?>@if ($tkExp['state'] === 'expired' || $tkExp['state'] === 'soon')
     <div class="lt-msg {!! $tkExp['state'] === 'expired' ? 'err' : '' !!}" style="{!! $tkExp['state'] === 'soon' ? 'background:#fff3cd;border:1px solid #e0b84c;color:#6b5200' : '' !!}"><b>Truck {{ $truck['plate'] }} &mdash; {{ $tkExp['label'] }}.</b> The truck is flagged but can still be used for this ticket.</div>
     @endif
     <form method="post" id="lt-form" target="_blank">
      <input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="generate"><input type="hidden" name="phase" value="{!! (int)tks_active_phase() !!}"><input type="hidden" name="plate" value="{{ $truck['plate'] }}"><?php if ($authReq) { echo '<input type="hidden" name="authority_id" value="' . h($authId) . '">'; } ?>
      <input type="hidden"
       name="selected_driver"
       value="{{ $truck['driver'] }}">
      <div class="lt-grid">
       <div><label>Plate Number</label><input value="{{ $truck['plate'] }}" readonly></div>
       <div><label>Account</label><input value="{{ $truck['account'] }}" readonly></div>
       <div><label>Hauler</label><input value="{{ $truck['hauler'] }}" readonly></div>
       <div><label>Driver</label><input value="{{ $truck['driver'] }}" readonly></div>
       <div><label>Date </label><input type="date" name="date" value="{{ $authReq ? $authReq['pickup_date'] : $now->format('Y-m-d') }}" required></div>
       <div><label>Loading Ticket No.</label><input type="number" name="ticket_no" min="1" max="999999999" value="{{ $next }}" required></div>
       <div><label>Authority to Load</label><input name="authority" maxlength="60"></div>
       <div>
        <label>Seals</label>
        <input
            name="seals_qty"
            id="seals_qty"
            maxlength="20"
            inputmode="numeric"
            value="{{ ($authReq && preg_replace('/\D/', '', (string)($authReq['total_seals'] ?? '')) !== '') ? preg_replace('/\D/', '', (string)$authReq['total_seals']) : $truck['seals'] }}"
        >
    </div>

    <div>
        <label>Valve Box</label>
        <input
            name="valve_box"
            id="valve_box"
            maxlength="20"
            inputmode="numeric"
            value="{{ LT_DEFAULT_VALVE_BOX }}"
        >
    </div>

   <?php $previousCompEnd = lt_previous_comp_end($truck['plate']);

 if ($previousCompEnd === '') {
    $previousCompEnd = (string)LT_FIRST_COMP_SEAL_START;
} else {
    $previousCompEnd = (string)((int)$previousCompEnd + 1);
} ?>
<div>
    <label>Compartment seals</label>
    <input
        name="comp_qty"
        id="comp_qty"
        maxlength="20"
        inputmode="numeric"
        value=""
    >
</div>

<div>
    <label>Compartment seal start</label>
    <input
    name="comp_start"
    id="comp_start"
    maxlength="20"
    inputmode="numeric"
    value="{{ $previousCompEnd }}"
>
</div>

<div>
    <label>Compartment seal end</label>
    <input
        name="comp_end"
        id="comp_end"
        maxlength="20"
        inputmode="numeric"
        value=""
        required
        autocomplete="off"
    >
</div>
       <div><label>Prepared by </label><input name="prepared_by" maxlength="30" value="{{ LT_DEFAULT_PREPARED }}"></div>
       <div><label>Inspected by 1 (O/OA)</label><input name="insp1" maxlength="20" value="{{ LT_DEFAULT_INSP1 }}"></div>
       <div><label>Inspected by 2 (O/OA)</label><input name="insp2" maxlength="20" value="{{ LT_DEFAULT_INSP2 }}"></div>
       <div><label>Inspected by 3 (TS)</label><input name="insp3" maxlength="20" value="{{ LT_DEFAULT_INSP3 }}"></div>
       <div>
    <label>IC No.</label>
    <input name="ic_no" maxlength="40">
</div>

<div>
    <label>GANTRY / BAY</label>

<select name="gantry_bc"  style="width:100%;padding:6px;">

    <option value="">-- SELECT GANTRY / BAY --</option>

    <optgroup label="GANTRY 1">
        <option value="G1/BAY-1">G1/BAY-1</option>
        <option value="G1/BAY-2">G1/BAY-2</option>
    </optgroup>

    <optgroup label="GANTRY 2">
        <option value="G2/BAY-3">G2/BAY-3</option>
        <option value="G2/BAY-4">G2/BAY-4</option>
    </optgroup>

    <optgroup label="GANTRY 3">
        <option value="G3/BAY-5">G3/BAY-5</option>
        <option value="G3/BAY-6">G3/BAY-6</option>
    </optgroup>

    <optgroup label="GANTRY 4">
        <option value="G4/BAY-7">G4/BAY-7</option>
        <option value="G4/BAY-8">G4/BAY-8</option>
    </optgroup>

</select>
</div>
      </div>
      <h3>COMPARTMENTS</h3>
      <style>
#lt-form .lt-product-select{min-width:126px;max-width:100%;font-weight:700;border:1px solid #b8c2b8;border-radius:5px;padding:6px;background:#fff;color:#111}
#lt-form .lt-product-select option{font-weight:700}
#lt-form .lt-product-select.pf-prod-r95{background:#fff!important;color:#111!important;border:2px solid #dc2626!important;box-shadow:0 0 0 1px #dc262622;transition:border-color .18s ease,box-shadow .18s ease;animation:pfProductBorderPulse 2.4s ease-in-out infinite}
#lt-form .lt-product-select.pf-prod-r91{background:#fff!important;color:#111!important;border:2px solid #16a34a!important;box-shadow:0 0 0 1px #16a34a22;transition:border-color .18s ease,box-shadow .18s ease;animation:pfProductBorderPulse 2.4s ease-in-out infinite}
#lt-form .lt-product-select.pf-prod-diesel{background:#fff!important;color:#111!important;border:2px solid #ca8a04!important;box-shadow:0 0 0 1px #ca8a0422;transition:border-color .18s ease,box-shadow .18s ease;animation:pfProductBorderPulse 2.4s ease-in-out infinite}
#lt-form .lt-product-select.pf-prod-ethanol{background:#fff!important;color:#111!important;border:2px solid #2563eb!important;box-shadow:0 0 0 1px #2563eb22;transition:border-color .18s ease,box-shadow .18s ease;animation:pfProductBorderPulse 2.4s ease-in-out infinite}
#lt-form .lt-product-select.pf-prod-noload{background:#fff!important;color:#111!important;border:2px solid #111!important;box-shadow:0 0 0 1px #1112;transition:border-color .18s ease,box-shadow .18s ease;animation:pfProductBorderPulse 2.4s ease-in-out infinite}
#lt-form .lt-product-select option{font-weight:700;background:#fff;color:#111}





</style>
<style>
#lt-form .lt-product-select{background:#fff!important;color:#111!important;border:2px solid #b8c2b8;border-radius:5px;box-shadow:none!important;animation:none!important;transition:border-color .12s ease;}
#lt-form .lt-product-select.pf-prod-r95{border-color:#dc2626!important}
#lt-form .lt-product-select.pf-prod-r91{border-color:#16a34a!important}
#lt-form .lt-product-select.pf-prod-diesel{border-color:#ca8a04!important}
#lt-form .lt-product-select.pf-prod-ethanol{border-color:#2563eb!important}
#lt-form .lt-product-select.pf-prod-noload{border-color:#111!important}
#lt-form .lt-product-select option{background:#fff;color:#111}
.lt-driver-row input{width:280px;max-width:100%;min-width:0;padding:9px 11px;border:1px solid #cbd5e1;border-radius:7px;font-size:14px;box-sizing:border-box;flex:0 1 280px}
@media(max-width:600px){.lt-driver-row{align-items:stretch!important}.lt-driver-row input{width:100%;max-width:100%}}
</style>
<script>(function(){function paint(s){s.classList.remove('pf-prod-r95','pf-prod-r91','pf-prod-diesel','pf-prod-ethanol','pf-prod-noload');var v=(s.value||'').trim().toUpperCase().replace(/\s+/g,' ');if(v==='R95'||v.indexOf('R95')===0)s.classList.add('pf-prod-r95');else if(v==='R91'||v.indexOf('R91')===0)s.classList.add('pf-prod-r91');else if(v==='ADO'||v==='DIESEL'||v.indexOf('BIODIESEL')>=0)s.classList.add('pf-prod-diesel');else if(v==='ETHANOL'||v==='ETH'||v.indexOf('ETHANOL')>=0)s.classList.add('pf-prod-ethanol');else if(v==='X'||v===''||v.indexOf('NO LOAD')>=0)s.classList.add('pf-prod-noload');}document.addEventListener('change',function(e){if(e.target&&e.target.matches('#lt-form .lt-product-select'))paint(e.target);});document.querySelectorAll('#lt-form .lt-product-select').forEach(paint);})();</script>
@if ($authReq)
      <div style="margin:6px 0 10px;padding:12px 14px;border:1px solid #cfd9cc;border-radius:10px;background:rgba(255,255,255,.7)">
       <b>REQUESTED PRODUCTS</b> <span style="color:#566;font-size:13px">&mdash; Authority {{ $authReq['control_no'] }}</span>
       <table class="lt-t" style="margin:8px 0;max-width:420px"><tr><th>Product</th><th>Liters</th></tr>
       @foreach (AUTH_PRODUCTS as $rpCode => $rpInfo)@if (($aReq[$rpCode] ?? 0) > 0)
        <tr><td><b>{{ $rpInfo['name'] }}</b></td><td>{{ auth_fmt_liters($aReq[$rpCode]) }} L</td></tr>
       @endif @endforeach
        <tr><td><b>TOTAL</b></td><td><b>{{ auth_fmt_liters($authReq['total_volume']) }} L</b></td></tr></table>
       <button type="button" class="lt-btn" id="autoAlloc">AUTO-ALLOCATE COMPARTMENTS</button>
       <span style="margin-left:8px;font-size:13px;color:#566">or choose the product for each compartment below.</span>
       <div id="allocMsg" style="margin-top:8px;font-size:13px;font-weight:700"></div>
      </div>
      @endif
      <table class="lt-t"><tr><th>Compartment</th><th>Capacity</th><th>Product</th><th>Remarks</th></tr>
      @foreach (lt_active($truck) as $i => $cap)<?php $aLocked = false; $aProd = $authReq ? ($aAlloc[$i]['p'] ?? 'X') : ''; $aVolI = ($authReq && isset($aAlloc[$i])) ? (int)$aAlloc[$i]['v'] : 0; ?>
       <tr><td><b>{!! $i !!}</b></td><td>{{ number_format($cap) }} L</td>
        <td><select name="product[{!! $i !!}]" class="lt-product-select" data-cap="{!! $authReq ? ($aLocked ? $aVolI : 0) : $cap !!}" data-capacity="{!! $cap !!}" data-n="{!! $i !!}">
          <option value="" selected>-- SELECT PRODUCT --</option>
          <option value="X">X - NO LOAD</option>
          <?php $availableProducts = $authReq ? array_intersect_key(lt_products(), array_flip(array_keys(AUTH_PRODUCTS))) : lt_products();
            unset($availableProducts['X']);
            foreach ($availableProducts as $k => $lbl) {
                echo '<option value="' . h($k) . '">' . h($lbl) . '</option>';
            } ?>
        </select></td>
        <td><select name="remarks[{!! $i !!}]"><option>TRUE</option><option>FALSE</option></select></td></tr>
      @endforeach</table>
      @if ($authReq)
      <script>
      (function(){
        var REQ={!! json_encode($aReq) !!}, GROUPS={!! json_encode($aGroups) !!}, FULL={!! $aFull ? 'true' : 'false' !!}, CODES=['R95','R91','ADO'],
            NAMES={!! json_encode(array_map(function ($i) { return $i['name']; }, AUTH_PRODUCTS)) !!},
            sels=[].slice.call(document.querySelectorAll('#lt-form select[data-capacity]')),
            msg=document.getElementById('allocMsg'), btn=document.getElementById('autoAlloc'), form=document.getElementById('lt-form'), problem='', problemList=[];
        function fmt(n){return Number(n).toLocaleString('en-US');}
        function capOf(s){return parseInt(s.getAttribute('data-capacity'),10)||0;}
        /* Same rule as the server. Authorities that follow the whole-compartment rule (FULL): every compartment loads its product COMPLETELY and the
           compartments chosen for a product must add up to exactly the litres requested (no partial fill, no No Load).
           Older requests keep the previous rule: each compartment takes min(capacity, litres of that product still requested). */
        function realloc(){
          var rem={}, load={}, bad=[], used=0, issues=[];
          CODES.forEach(function(c){rem[c]=REQ[c]||0; load[c]=0;});
          sels.forEach(function(s){
            var cap=capOf(s), p=s.value, a=0;
            if(p && p!=='X'){ used++; }
            if(FULL){
              if(load.hasOwnProperty(p)){ a=cap; load[p]+=cap; }
              else if(p==='X'){ bad.push(s.getAttribute('data-n')); }
            }
            else if(rem.hasOwnProperty(p)){ a=Math.min(cap,rem[p]); rem[p]-=a; if(a<1){ bad.push(s.getAttribute('data-n')); } }
            else if(p && p!=='X'){ bad.push(s.getAttribute('data-n')); }
            s.setAttribute('data-cap',a);
          });
          var tot=0;
          CODES.forEach(function(c){
            var want=REQ[c]||0; tot+=want;
            if(FULL){
              if(load[c]<want){ issues.push(NAMES[c]+' is short by '+fmt(want-load[c])+' L'); }
              else if(load[c]>want){ issues.push(NAMES[c]+' is over by '+fmt(load[c]-want)+' L'); }
            }
            else if(rem[c]>0){ issues.push(c+' is short by '+fmt(rem[c])+' L'); }
          });
          if(bad.length){ issues.push(FULL ? 'Compartment '+bad.join(', ')+' is set to No Load: every compartment must be loaded' : 'Compartment '+bad.join(', ')+' has no requested product left to load: set it to No Load'); }
          problem = issues.join('. '); problemList = issues;
          if(msg){
            if(!used){ msg.textContent=''; }
            else if(!issues.length){ msg.style.color='#166534'; msg.textContent='\u2713 Allocation matches the requested products ('+fmt(tot)+' L).'; }
            else { msg.style.color='#b91c1c'; msg.textContent=issues.join('. ')+'.'; }
          }
        }
        sels.forEach(function(s){ s.addEventListener('change',realloc); });
        function fire(){ sels.forEach(function(s){ s.dispatchEvent(new Event('change',{bubbles:true})); }); }
        /* AUTO-ALLOCATE (exact fit): every compartment is given to exactly one product so that each product's compartments add up to the litres requested.
           Products are tried in the order R95, R91, ADO and compartments in order, so the earliest compartments go to the first product that can use them.
           With several companies the fit is done per company too, so a compartment is never shared between two companies. */
        function fitAll(){
          var caps=sels.map(capOf), sum=caps.reduce(function(a,b){return a+b;},0), list=sels.map(function(s){return '#'+s.getAttribute('data-n')+' '+fmt(capOf(s))+' L';}).join(', ');
          var groups=GROUPS.map(function(g){return {p:g.p,v:g.v};});
          if(!groups.length){ CODES.forEach(function(c){ if((REQ[c]||0)>0){ groups.push({p:c,v:REQ[c]}); } }); }
          var need=groups.reduce(function(a,g){return a+g.v;},0);
          if(sum<need){ return {err:'The truck capacity ('+fmt(sum)+' L) is less than the Authority total ('+fmt(need)+' L).'}; }
          if(sum>need){
            if(FULL){ return {err:'The truck capacity ('+fmt(sum)+' L) does not match the Authority total ('+fmt(need)+' L). Every compartment must be full, so this Authority needs a truck whose compartments add up to '+fmt(need)+' L.'}; }
            groups.push({p:'X',v:sum-need});      /* older request on a bigger truck: the left-over compartments are No Load */
          }
          var rem=groups.map(function(g){return g.v;}), out=new Array(caps.length), failed={}, nodes=0;
          function solve(i){
            if(i===caps.length){ return true; }
            if(++nodes>400000){ return false; }
            var sig=i+':'+rem.join(',');
            if(failed[sig]){ return false; }
            for(var k=0;k<rem.length;k++){
              if(rem[k]<caps[i]){ continue; }
              rem[k]-=caps[i]; out[i]=groups[k].p;
              if(solve(i+1)){ return true; }
              rem[k]+=caps[i];
            }
            failed[sig]=true; return false;
          }
          if(!solve(0)){ return {err:'The requested volumes cannot be loaded into this truck. Every compartment must be completely full with one product'+(FULL?' for one company':'')+', so each product volume must be a sum of whole compartments. Truck compartments: '+list+'.'}; }
          return {out:out};
        }
        if(btn){ btn.addEventListener('click',function(){
          var r=fitAll();
          if(r.err){ ltNotify('error','Cannot auto-allocate',r.err); return; }
          var manual=sels.some(function(s){ return s.value!==''; });
          if(manual && !confirm('Replace the current compartment selections with the automatic allocation?')){ return; }
          sels.forEach(function(s,i){ s.value=r.out[i]; });
          fire();
        }); }
        if(form){ form.addEventListener('submit',function(e){ realloc(); if(sels.some(function(s){ return s.value===''; })){ return; } if(problem){ e.preventDefault(); ltNotify('error','Ticket not created',ltIssues('Please fix the following, then try again:',problemList)); } }); }
        realloc();
      })();
      </script>
      @endif
      <div class="lt-tot">
    TOTAL VOLUME: <span id="t-total">0</span> L<br>
    R95: <span id="t-R95">0</span> L<br>
    R91: <span id="t-R91">0</span> L<br>
    ADO: <span id="t-ADO">0</span> L<br>
    ETHANOL: <span id="t-ETHANOL">0</span> L
</div>
      <?php $tkState = tks_state(); ?>
      <style>
        .tk-wrap{border:2px solid #143d24;border-radius:6px;padding:12px;margin:16px 0;background:#fafbf9}
        .tk-wrap>h3{margin:0 0 10px}
        .tk-grid{display:grid;gap:8px;margin-bottom:8px}.tk-grid.g3{grid-template-columns:repeat(3,1fr)}.tk-grid.g4{grid-template-columns:repeat(4,1fr)}
        @media(max-width:820px){.tk-grid.g3,.tk-grid.g4{grid-template-columns:repeat(2,1fr)}}@media(max-width:480px){.tk-grid.g3,.tk-grid.g4{grid-template-columns:1fr}}
        .tk-grp{font-size:11px;font-weight:bold;letter-spacing:.5px;color:#143d24;margin:8px 0 4px}
        .tk-box{background:#fff;border:1px solid #ccc;border-top:6px solid var(--c);border-left:4px solid var(--c);border-radius:6px;padding:7px 9px}
        .tk-no{font-size:11px;font-weight:bold;color:#555}.tk-prod{font-size:14px;font-weight:bold;color:var(--c);margin-bottom:2px}
        .tk-l{font-size:10px;font-weight:bold;color:#555;margin-top:4px}.tk-v{font-size:14px;font-weight:bold}.tk-v.rl{color:#b91c1c}
        .tk-st{margin-top:6px;padding:4px 6px;border-radius:4px;font-weight:bold;font-size:12px;background:#eee}
        .tk-st.ok{background:#e3f4e6;color:#166534}.tk-st.bad{background:#fde5e5;color:#b91c1c}.tk-st.none{background:#eef0ee;color:#555}
        .tk-eth{margin-top:4px;font-size:11px;color:#555}
        .tk-ph{display:inline-block;margin-left:8px;padding:2px 10px;border-radius:999px;color:#fff;font-size:11px;font-weight:bold;letter-spacing:.5px;vertical-align:middle}
        .tk-ph.p1{background:#4f46e5}.tk-ph.p2{background:#00bcd4}
        .tk-warn{margin:6px 0;padding:8px 10px;border-radius:6px;background:#fff6d6;border:1px solid #f0dc8f;color:#8a6400;font-weight:bold;font-size:12px}
        .tk-lbls{margin-top:3px;display:flex;gap:6px;flex-wrap:wrap}.tk-lbls span{padding:1px 8px;border-radius:999px;color:#fff;font-size:10.5px;font-weight:bold}
      </style>
      <div class="tk-wrap" id="tk-wrap">
       <?php $tkPhase = (int)$tkState['phase']; ?>
       <h3>TANK PRODUCT AVAILABILITY <span style="font-size:12px;font-weight:normal;color:#555"></span> <span class="tk-ph p{!! $tkPhase !!}">ACTIVE PHASE: PHASE {!! $tkPhase !!}</span></h3>
       @if ($tkPhase === 1)
       <?php $tkP1Block = !$tkState['p1']['set'] ? 'PHASE 1 tank configuration has not been saved yet. Save it in the Fuel Tank Loading Planner (Phase 1) before creating a Phase 1 ticket.' : ($tkState['p1']['problem'] !== '' ? 'PHASE 1 tank configuration is invalid: ' . $tkState['p1']['problem'] : ''); ?>
       @if ($tkP1Block !== '')<div class="tk-warn">{{ $tkP1Block }}</div>@endif
       <div class="tk-grp">PHASE 1 ASSIGNED TANKS (ONE SOURCE TANK PER GROUP)</div>
       <div class="tk-grid g4">
       @foreach ($tkState['p1']['active_tanks'] as $a)<?php $k = $a['key']; ?>
        <div class="tk-box" style="--c:{{ $a['color'] }}" data-p="{{ $k }}" data-cur="{!! (int)$tkState['tanks'][$k]['current'] !!}" data-unp="{!! (int)$tkState['tanks'][$k]['unpumpable'] !!}">
         <div class="tk-no">TANK {!! (int)$a['tank'] !!}</div><div class="tk-prod">{{ $a['label'] }}</div>
         @if ($a['role'] === 'MOGAS')<div class="tk-lbls"><span style="background:{{ TKS_COLOR_R91 }}">R91 &rarr; Tank {!! (int)$a['tank'] !!}</span><span style="background:{{ TKS_COLOR_R95 }}">R95 &rarr; Tank {!! (int)$a['tank'] !!}</span></div><div class="tk-eth">R91 and R95 use this ONE tank</div>@endif
         @if ($a['role'] === 'DIESEL' && isset($tkState['p1']['cfg']['ADO']))<div class="tk-eth">{{ $tkState['p1']['cfg']['ADO']['text'] }}</div>@endif
         @if ($a['role'] === 'MOGAS')<div class="tk-eth">{{ $tkState['p1']['cfg']['R95']['text'] }} (R95)<br>{{ $tkState['p1']['cfg']['R91']['text'] }} (R91)</div>@endif
         <div class="tk-l">CURRENT VOLUME</div><div class="tk-v">{{ number_format($tkState['tanks'][$k]['current']) }} L</div>
         <div class="tk-l">LOADABLE VOLUME ( {{ number_format($tkState['tanks'][$k]['unpumpable']) }} L)</div><div class="tk-v">{{ number_format($tkState['tanks'][$k]['loadable']) }} L</div>
         <div class="tk-l">{!! ($a['role'] === 'ETHANOL' || $a['role'] === 'CME') ? 'SOURCE DEDUCTION (THIS TICKET)' : 'RECENT LOAD (THIS TICKET)' !!}</div><div class="tk-v rl"><span class="tk-load">0</span> L</div>
         <div class="tk-l">VOLUME AFTER THIS TICKET</div><div class="tk-v"><span class="tk-after">0</span> L</div>
         <div class="tk-st none"></div>
        </div>
       @endforeach
       </div>
       @else
       <?php $tkP1Block = ''; ?>
       @foreach (['product', 'source'] as $tkGrp)
       <div class="tk-grp">{!! $tkGrp === 'product' ? 'PRODUCT TANKS' : 'SOURCE TANKS (ETHANOL / CME)' !!}</div>
       <div class="tk-grid {!! $tkGrp === 'product' ? 'g3' : 'g4' !!}">
       @foreach (tks_tanks() as $k => $t)<?php if ($t['kind'] !== $tkGrp) { continue; } ?>
        <div class="tk-box" style="--c:{{ $t['color'] }}" data-p="{{ $k }}" data-cur="{!! (int)$tkState['tanks'][$k]['current'] !!}" data-unp="{!! (int)$tkState['tanks'][$k]['unpumpable'] !!}">
         <div class="tk-no">TANK {!! (int)$t['tank'] !!}</div><div class="tk-prod">{{ $t['label'] }}</div>
         @if (isset($tkState['cfg'][$k]))<div class="tk-eth">{{ $tkState['cfg'][$k]['text'] }} &middot; <span style="color:{{ $tkState['cfg'][$k]['src_color'] }};font-weight:bold">Source: {{ $tkState['cfg'][$k]['source_text'] }}</span></div>@endif
         <div class="tk-l">CURRENT VOLUME</div><div class="tk-v">{{ number_format($tkState['tanks'][$k]['current']) }} L</div>
         <div class="tk-l">LOADABLE VOLUME ( {{ number_format($tkState['tanks'][$k]['unpumpable']) }} L)</div><div class="tk-v">{{ number_format($tkState['tanks'][$k]['loadable']) }} L</div>
         <div class="tk-l">{!! $t['kind'] === 'source' ? 'SOURCE DEDUCTION (THIS TICKET)' : 'RECENT LOAD (THIS TICKET)' !!}</div><div class="tk-v rl"><span class="tk-load">0</span> L</div>
         <div class="tk-l">VOLUME AFTER THIS TICKET</div><div class="tk-v"><span class="tk-after">0</span> L</div>
         <div class="tk-st none"></div>
        </div>
       @endforeach
       </div>
       @endforeach
       @endif
      </div>
      <script>
      (function(){
        var f=document.getElementById('lt-form'); if(!f) return;
        var sel=f.querySelectorAll('select[data-cap]'), blocked=[];
        var P1BLOCK={!! json_encode($tkP1Block) !!};
        function fmt(n){ return n.toLocaleString('en-US'); }
        /* Preview only - the SERVER recalculates everything (tks_plan) and is the authority. Same rules:
           per compartment source = round(volume x source%), product = volume - source; sources used in order. */
        var CFG={!! json_encode($tkState['active_cfg']) !!}, NAMES={!! json_encode(array_map(fn($x) => $x['tank'], tks_tanks())) !!};
        function PT(p){ return CFG[p].ptank||p; }   /* physical product tank: Phase 2 = the product key itself, Phase 1 = the shared Mogas / the Diesel tank */
        function srcTxt(keys){ return keys.map(function(k){ return 'Tank '+NAMES[k]; }).join(' + '); }
        function update(){
          var load={}, phys={R95:0,R91:0,ADO:0}, need={R95:0,R91:0,ADO:0}, avail={}, errs={}, msgs=[]; blocked=[];
          document.querySelectorAll('#tk-wrap .tk-box').forEach(function(b){ var p=b.getAttribute('data-p'); load[p]=0; avail[p]=Math.max(0,(parseInt(b.getAttribute('data-cur'),10)||0)-(parseInt(b.getAttribute('data-unp'),10)||0)); });
          sel.forEach(function(s){
            var p=s.value, v=parseInt(s.getAttribute('data-cap'),10)||0; if(!phys.hasOwnProperty(p)||v<=0) return;
            var sp=Math.round((CFG[p].src||0)*100), sq=Math.min(v,Math.floor((v*sp*2+10000)/20000));
            phys[p]+=v; need[p]+=sq; load[PT(p)]+=v-sq;   /* R91 + R95 add up on the ONE Mogas tank in Phase 1 */
          });
          ['ADO','R91','R95'].forEach(function(p){
            if(phys[p]<=0) return;
            if(avail[PT(p)]<load[PT(p)]) errs[PT(p)]=true;
            var left=need[p], tot=0, c=CFG[p], snap=JSON.parse(JSON.stringify(avail)), take={};
            if(left<=0) return;
            c.sources.forEach(function(k){ tot+=Math.max(0,avail[k]); });
            c.sources.forEach(function(k){ if(left<=0) return; var t=Math.min(left,Math.max(0,avail[k])); if(t>0){ take[k]=t; avail[k]-=t; left-=t; } });
            if(left>0){ avail=snap; take={}; c.sources.forEach(function(k){ errs[k]=true; });
              blocked.push('Insufficient '+c.src_name+' volume in '+srcTxt(c.sources)+'. Required: '+fmt(need[p])+' L. Available: '+fmt(tot)+' L.'); }
            Object.keys(take).forEach(function(k){ load[k]+=take[k]; });
          });
          document.querySelectorAll('#tk-wrap .tk-box').forEach(function(b){
            var p=b.getAttribute('data-p'), cur=Math.max(0,(parseInt(b.getAttribute('data-cur'),10)||0)-(parseInt(b.getAttribute('data-unp'),10)||0)), full=parseInt(b.getAttribute('data-cur'),10)||0, ld=load[p]||0, st=b.querySelector('.tk-st');
            b.querySelector('.tk-load').textContent=(ld>0?'-':'')+fmt(ld);
            b.querySelector('.tk-after').textContent=fmt(Math.max(0,full-ld));
            if(ld<=0&&!errs[p]){ st.className='tk-st none'; st.textContent='NO LOAD FROM CURRENT LORRY'; }
            else if(errs[p]||cur<ld){
              var m='\uD83D\uDED1 INSUFFICIENT VOLUME'+(cur<ld?' \u2014 SHORTAGE: '+fmt(ld-cur)+' L':'');
              st.className='tk-st bad'; st.textContent=m;
              if(cur<ld) blocked.push('TANK '+b.querySelector('.tk-no').textContent.replace('TANK ','')+': '+m.replace(/^\S+\s/,''));
            } else { st.className='tk-st ok'; st.textContent='\u2713 LOADABLE'; }
          });
          if(P1BLOCK&&(phys.R95+phys.R91+phys.ADO)>0) blocked.push(P1BLOCK);
          var eth=document.getElementById('tk-eth-load'); if(eth) eth.textContent=fmt(0);
        }
        sel.forEach(function(s){ s.addEventListener('change',update); });
        f.addEventListener('submit',function(e){ if(e.defaultPrevented||[].some.call(sel,function(s){ return !s.value; })){ return; } update(); if(blocked.length){ e.preventDefault(); ltNotify('error','Ticket not generated',ltIssues('The tanks cannot supply this ticket:',blocked)); } });
        update();
      })();
      </script>
      <button class="lt-btn" type="submit">{!! $authReq ? 'CREATE LOADING TICKET' : 'GENERATE LOADING TICKET' !!}</button>
      <button class="lt-btn g" type="button" id="ltCancelDraftBtn" style="margin-left:8px">CANCEL / NEW TICKET</button>
     </form>
    <script>
    /* New tickets never restore unfinished form values. Clear any legacy saved draft for this truck. */
    (function () {
        var form = document.getElementById('lt-form');
        if (!form) return;
        var prefix = 'pa_fuel_lt_draft_' + {!! json_encode(strtolower((string)($truck['plate'] ?? ''))) !!} + '_';
        try {
            Object.keys(localStorage).forEach(function (key) {
                if (key.indexOf(prefix) === 0) localStorage.removeItem(key);
            });
        } catch (err) {}
        form.querySelectorAll('.lt-product-select').forEach(function (select) {
            select.value = '';
        });
        var cancel = document.getElementById('ltCancelDraftBtn');
        if (cancel) cancel.addEventListener('click', function () {
            if (!window.confirm('Clear this unfinished ticket and start fresh?')) return;
            form.reset();
            form.querySelectorAll('.lt-product-select').forEach(function (select) { select.value = ''; });
            var start = document.getElementById('comp_start');
            var end = document.getElementById('comp_end');
            if (start) start.dispatchEvent(new Event('input', { bubbles: true }));
            if (end) end.value = '';
        });
    })();
    </script>
    <script>
    (function(){
      var f=document.getElementById('lt-form');
      if(!f)return;
window.addEventListener('storage', function(e) {

    if (e.key === 'lt_created_ticket' && e.newValue) {

        var ticketNo = e.newValue;

        localStorage.removeItem('lt_created_ticket');
        /* The generated ticket is now complete; never restore its old form as a new ticket. */
        if (window.paFuelClearLoadingTicketDraft) window.paFuelClearLoadingTicketDraft();

        window.location.href =
            'dashboard.php?created=' +
            encodeURIComponent(ticketNo);
    }

});
/* ================================================================
   COMPARTMENT SEALS

   COMPARTMENT SEALS = SEALS - VALVE BOX
   END = START + COMPARTMENT SEALS

   Example:
   Seals = 15
   Valve Box = 1
   Compartment Seals = 14

   Start = 15998
   End = 16012
   ================================================================ */

var sealsQtyInput  = document.getElementById('seals_qty');
var valveBoxInput  = document.getElementById('valve_box');
var compQtyInput   = document.getElementById('comp_qty');
var compStartInput = document.getElementById('comp_start');
var compEndInput   = document.getElementById('comp_end');

function calcCompartmentSeals() {

    var seals = parseInt(sealsQtyInput.value, 10) || 0;
    var valve = parseInt(valveBoxInput.value, 10) || 0;

    var qty = seals - valve;

    if (qty > 0) {
        compQtyInput.value = qty;
    } else {
        compQtyInput.value = '';
    }

}

var compEndManuallyEdited = false;
function suggestCompartmentSealEnd(forceRecalculate) {
    if (compEndManuallyEdited && !forceRecalculate) return;
    var start = parseInt(compStartInput.value, 10) || 0;
    var qty   = parseInt(compQtyInput.value, 10) || 0;
    // Automatically calculate end using the existing project formula.
    compEndInput.value = (start > 0 && qty > 0) ? String(start + qty) : '';
    compEndManuallyEdited = false;
}

compEndInput.addEventListener('input', function () {
    compEndManuallyEdited = true;
});
sealsQtyInput.addEventListener('input', function () {
    calcCompartmentSeals();
    suggestCompartmentSealEnd(true);
});
valveBoxInput.addEventListener('input', function () {
    calcCompartmentSeals();
    suggestCompartmentSealEnd(true);
});
compQtyInput.addEventListener('input', function () { suggestCompartmentSealEnd(true); });
compStartInput.addEventListener('input', function () { suggestCompartmentSealEnd(true); });

/* Auto-calculate the initial end; the user can then type over it. */
calcCompartmentSeals();
suggestCompartmentSealEnd(true);

      var sel=f.querySelectorAll('select[data-cap]');

      function fmt(n){
          return n.toLocaleString('en-US');
      }

     function calc(){

    var t = {
        R95: 0,
        R91: 0,
        ADO: 0,
        ETHANOL: 0
    };

    var sum = 0;

    sel.forEach(function(s){

        var c = parseInt(
            s.getAttribute('data-cap'),
            10
        ) || 0;

        /*
         * X = NO LOAD.
         * Do not include this compartment in totals.
         */
        if (s.value === 'X' || s.value === '') {
            return;
        }

        if (t.hasOwnProperty(s.value)) {
            t[s.value] += c;
            sum += c;
        }
    });

    document.getElementById('t-total').textContent = fmt(sum);

    ['R95','R91','ADO','ETHANOL'].forEach(function(k){
        document.getElementById('t-' + k).textContent = fmt(t[k]);
    });
}

      sel.forEach(function(s){
          s.addEventListener('change',calc);
      });

      calc();

      f.addEventListener('submit',function(e){
          if(e.defaultPrevented){ return; }
          for(var i=0;i<sel.length;i++){
              if(!sel[i].value){
                  alert(
                      'Please select a product for Compartment ' +
                      sel[i].getAttribute('data-n') + '.'
                  );

                  sel[i].focus();
                  e.preventDefault();
                  return;
              }
          }
      });

    })();
    </script>
     @endif

    @elseif ($tab === 'history')<?php $histToday = lt_now();
        $histDate  = trim((string)($_GET['history_date'] ?? ''));
        $histOverall = ($histDate === 'overall');
        $histDt    = DateTime::createFromFormat('!Y-m-d', $histDate, new DateTimeZone(LT_TZ));
        if (!$histOverall && (!$histDt || $histDt->format('Y-m-d') !== $histDate)) { $histDt = clone $histToday; $histDate = $histDt->format('Y-m-d'); }
        $histLabel = $histOverall ? 'Overall History' : $histDt->format('F j, Y');
        $histYest  = (clone $histToday)->modify('-1 day');
        /* Overall reads every saved ticket. Date mode keeps the existing monthly/date behavior. */
        if ($histOverall) {
            $histTickets = lt_tickets_load();
        } else {
            $histTickets = array_filter(lt_tickets_load_file(lt_month_file($histDate)), function ($t) use ($histDate) {
                return ($t['date'] ?? '') === $histDate;
            });
        }
        usort($histTickets, function ($a, $b) { return (int)$b['no'] <=> (int)$a['no']; }); /* newest first */
        $shown = array_values($histTickets); ?>
     <style>
      /* Professional ticket-history panel */
      .lt-hist-head{display:flex;align-items:center;gap:12px;margin:0 0 18px;padding:0 0 14px;border-bottom:1px solid #e2e8f0;color:#0f172a;font-size:clamp(21px,2.3vw,28px);font-weight:850;letter-spacing:.045em}
      .lt-hist-head:before{content:"";display:block;width:5px;height:31px;flex:0 0 5px;border-radius:8px;background:linear-gradient(180deg,#16a34a,#047857);box-shadow:0 3px 10px #16a34a30}
      .lt-hist-toolbar{padding:18px;background:linear-gradient(135deg,#fff 0%,#f8fafc 100%);border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 8px 24px #0f172a08}
      .lt-hist-form{display:flex;gap:10px;flex-wrap:wrap;align-items:end}
      .lt-hist-date-field{display:flex;flex-direction:column;gap:7px;min-width:min(100%,240px);flex:1}
      .lt-hist-date-field label{color:#334155;font-size:12px;font-weight:800;letter-spacing:.075em;text-transform:uppercase}
      .lt-hist-form input[type=date]{box-sizing:border-box;width:100%;min-height:44px;padding:10px 12px;font-size:15px;font-weight:600;color:#0f172a;background:#fff;border:1px solid #cbd5e1;border-radius:10px;outline:none;transition:border-color .18s,box-shadow .18s}
      .lt-hist-form input[type=date]:focus{border-color:#16a34a;box-shadow:0 0 0 4px #16a34a1c}
      .lt-hist-form .lt-btn{min-height:44px;border-radius:10px;font-weight:800;letter-spacing:.035em}
      .lt-hist-form .lt-btn.is-loading{opacity:.7;pointer-events:none}
      .lt-hist-quick{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0 0}
      .lt-hist-quick .lt-btn{padding:8px 13px;min-height:36px;border-radius:9px;font-size:11px;font-weight:800;letter-spacing:.04em}
      .lt-hist-showing{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:18px 0 12px;padding:13px 16px;color:#14532d;background:linear-gradient(110deg,#f0fdf4,#f8fafc);border:1px solid #bbf7d0;border-radius:12px;font-size:12px;font-weight:850;letter-spacing:.065em;text-transform:uppercase}
      .lt-hist-showing:before{content:"";width:9px;height:9px;display:inline-block;border-radius:50%;background:#16a34a;box-shadow:0 0 0 4px #16a34a1a}
      .lt-hist-fade{animation:none!important;opacity:1!important;transform:none!important}
      @keyframes ltHistFade{from{opacity:1;transform:none}to{opacity:1;transform:none}}
      .lt-hist-empty{box-sizing:border-box;position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:9px;width:100%;max-width:none;min-height:245px;margin:0;padding:30px 22px;text-align:center;overflow:hidden;background:radial-gradient(circle at 50% 0%,#f0fdf4 0%,#fff 62%);border:1px solid #dbe5df;border-radius:18px;box-shadow:0 12px 28px #0f172a08}
      .lt-hist-empty:before{content:"";display:flex;align-items:center;justify-content:center;width:66px;height:66px;margin-bottom:3px;border-radius:20px;background:#dcfce7;color:#15803d;box-shadow:inset 0 0 0 1px #bbf7d0}
      .lt-hist-empty:after{content:"";position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,#16a34a,#86efac,#16a34a)}
      .lt-hist-empty b{display:block;margin:0;color:#0f172a;font-size:18px;font-weight:850;letter-spacing:.055em}
      .lt-hist-empty .lt-empty-icon{display:none}
      .lt-hist-empty .lt-empty-message{max-width:470px;color:#64748b;font-size:14px;line-height:1.65}
      .lt-hist-empty .lt-empty-date{display:inline-block;margin-top:3px;padding:5px 10px;color:#166534;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:999px;font-size:12px;font-weight:800}
      .lt-hist-table-wrap{overflow-x:auto;border:1px solid #e2e8f0;border-radius:13px;box-shadow:0 8px 24px #0f172a08}
      .lt-hist-table-wrap .lt-t{margin:0}
      .lt-hist-table-wrap .lt-t th{position:static!important;top:auto!important;z-index:auto!important;white-space:nowrap}
      .lt-hist-table-wrap .lt-t td{vertical-align:middle}
      .lt-hist-table-wrap .lt-t td:nth-child(1){font-weight:850;color:#166534;white-space:nowrap}
      .lt-hist-table-wrap .lt-t td:nth-child(3){font-weight:850;color:#0f172a;white-space:nowrap}
      .lt-hist-table-wrap .lt-t td:nth-child(5){font-variant-numeric:tabular-nums;font-weight:800;white-space:nowrap}
      .lt-hist-table-wrap .lt-t td:last-child{min-width:260px}
      .lt-hist-table-wrap .lt-t td:last-child .lt-btn{display:inline-flex;align-items:center;justify-content:center;margin:2px 2px 2px 0;padding:7px 10px;min-height:32px;border-radius:8px;font-size:11px;font-weight:800;text-decoration:none}
      .lt-hist-table-wrap .lt-t tr:hover td{background:#f8fafc}
      .lt-hist-table-wrap .lt-t td:last-child form{display:inline-block}
      @media(max-width:640px){.lt-hist-toolbar{padding:13px}.lt-hist-form{align-items:stretch}.lt-hist-date-field{min-width:100%}.lt-hist-form>.lt-btn{width:100%}.lt-hist-quick{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.lt-hist-quick .lt-btn{text-align:center}.lt-hist-showing{font-size:11px;padding:11px 12px}.lt-hist-empty{min-height:220px;padding:24px 15px}}
      @media (prefers-reduced-motion:reduce){.lt-hist-fade{animation:none}.lt-hist-form input[type=date]{transition:none}}
     </style>
     <h2 class="lt-hist-head">TICKET HISTORY</h2>
     <div class="lt-hist-toolbar">
      <form method="get" class="lt-hist-form" id="ltHistForm"><input type="hidden" name="tab" value="history">
       <div class="lt-hist-date-field">
        <label for="ltHistDate">Select a date to review</label>
        <input type="date" id="ltHistDate" name="history_date" value="{{ $histDate }}" required>
       </div>
       <button class="lt-btn" id="ltHistBtn" type="submit">VIEW HISTORY</button>
      </form>
      <div class="lt-hist-quick" aria-label="Quick history filters">
       <a class="lt-btn g" href="{{ $self }}?tab=history&history_date={{ $histToday->format('Y-m-d') }}">TODAY</a>
       <a class="lt-btn g" href="{{ $self }}?tab=history&history_date={{ $histYest->format('Y-m-d') }}">YESTERDAY</a>
       <a class="lt-btn g" href="{{ $self }}?tab=history&history_date=overall">OVERALL HISTORY</a>
      </div>
     </div>
     <script>
     (function(){
        var f = document.getElementById('ltHistForm'), b = document.getElementById('ltHistBtn');
        if (!f || !b) { return; }
        f.addEventListener('submit', function(){ b.classList.add('is-loading'); b.textContent = 'LOADING...'; });
        window.addEventListener('pageshow', function(){ b.classList.remove('is-loading'); b.textContent = 'VIEW HISTORY'; });
     })();
     </script>
     <div class="lt-hist-showing">SHOWING TICKETS FOR: {{ strtoupper($histLabel) }}</div>
     @if ($histOverall)
      <div class="ov-cards" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin:12px 0">
       <?php $overallTotal=0; foreach ($shown as $or) { $overallTotal += (int)($or['totals']['total'] ?? 0); } ?>
       <div style="background:#f2f6f1;border:1px solid #cfd9cc;border-radius:8px;padding:10px;text-align:center"><b style="display:block;font-size:22px">{!! count($shown) !!}</b><span style="font-size:12px;text-transform:uppercase">Loading tickets</span></div>
       <div style="background:#f2f6f1;border:1px solid #cfd9cc;border-radius:8px;padding:10px;text-align:center"><b style="display:block;font-size:22px">{{ number_format($overallTotal) }} L</b><span style="font-size:12px;text-transform:uppercase">Overall total loaded</span></div>
      </div>
     @endif
     @if (!$shown)
      <div class="lt-hist-empty lt-hist-fade" role="status" aria-live="polite">
       <span class="lt-empty-icon" aria-hidden="true"></span>
       <b>NO TICKETS FOUND</b>
       <div class="lt-empty-message">
        No loading tickets have been recorded for this date.
        <div class="lt-empty-date">{{ $histLabel }}</div>
       </div>
       <div class="lt-empty-message">Choose another date, or use <strong>Overall History</strong> to review all saved tickets.</div>
      </div>
     @else
     <div class="lt-hist-fade lt-hist-table-wrap"><table class="lt-t"><tr><th>Ticket</th><th>Date</th><th>Plate</th><th>Driver</th><th>Total (L)</th><th>Actions</th></tr>
     @foreach ($shown as $r)
      <tr><td>#{{ $r['no'] }}</td><td>{{ $r['date_label'] }}</td><td>{{ $r['plate'] }}</td><td>{{ $r['driver'] }}</td><td>{{ number_format($r['totals']['total']) }}</td>
       <td>
        <a class="lt-btn g"
           href="{{ $self }}?view=ticket&no={!! (int)$r['no'] !!}"
           target="_blank">VIEW</a>

        <a class="lt-btn"
           href="{{ $self }}?view=ticket&no={!! (int)$r['no'] !!}&print=1"
           target="_blank">PRINT</a>

        <a class="lt-btn g"
           href="{{ $self }}?view=ticket&no={!! (int)$r['no'] !!}&pdf=1"
           target="_blank">PDF</a>

        <a class="lt-btn"
           href="{{ $self }}?view=dr&no={!! (int)$r['no'] !!}">DR</a>

        <a class="lt-btn"
           href="{{ $self }}?view=wc&no={!! (int)$r['no'] !!}">WC</a>

        @if ($canManage)
            <form method="post"
                  style="display:inline"
                  onsubmit="return confirm('Are you sure you want to DELETE Loading Ticket #{!! (int)$r['no'] !!}? This cannot be undone.');">

                <input type="hidden"
                       name="csrf"
                       value="{{ $csrf }}">

                <input type="hidden"
                       name="action"
                       value="ticket_delete">

                <input type="hidden"
                       name="ticket_no"
                       value="{!! (int)$r['no'] !!}">
                <input type="hidden" name="history_date" value="{{ $histDate }}">

                <button type="submit"
                        class="lt-btn r">
                    DELETE
                </button>

            </form>
        @endif
    </td></tr>
     @endforeach</table></div>
     @endif

    @elseif ($tab === 'topup' || $tab === 'tuhistory')<?php lt_topup_init(); $trucks = lt_trucks_load(); $show = (string)($_GET['show'] ?? '');
        $canTopup = lt_can_manage() || app_is_admin() || app_is_operator(); $tuNow = lt_now(); $tuToday = $tuNow->format('Y-m-d');
        $tuTom = (clone $tuNow)->modify('+1 day')->format('Y-m-d'); $tuDef = (clone $tuNow)->modify('+7 days')->format('Y-m-d');
        $tuTz = new DateTimeZone(LT_TZ);
        $tuD = function ($v, $f = 'M j, Y') { $v = (string)$v; return $v === '' ? '-' : date($f, strtotime($v)); };
        $tuL = function ($n) { return number_format((int)$n) . ' L'; };
        $tuPill = function (array $t) {
            $s = (string)($t['status'] ?? '');
            if ($s === 'SUSPENDED') { return '<span class="tu-pill suspended">Suspended</span><span class="tu-until">until ' . h(date('M j, Y', strtotime((string)($t['sanction']['until_date'] ?? '')))) . '</span>'; }
            return '<span class="tu-pill ' . ($s === 'BANNED' ? 'banned' : ($s === 'ACTIVE' ? 'active' : 'inactive')) . '">' . h(ucfirst(strtolower($s))) . '</span>';
        }; ?>
     <style>
      .tu{--forest:#1f4d33;--forest-2:#12301f;--ink:#12261b;--muted:#5b7064;--line:#d9e5dd;--surface:#fff;--surface-2:#f3f7f4;--red:#b3343a;--gray:#6a6f6c;--focus:#2f8f5b;--ok-bg:#d9f4e1;--ok-ink:#13602f;--warn-bg:#fff0cc;--warn-ink:#7a4800;--bad-bg:#fbe1e3;--bad-ink:#8e1e25;--tint:#e9f6ee;--overlay:rgba(10,24,16,.5);color:var(--ink)}
      .tu *{box-sizing:border-box}.tu button,.tu input,.tu select,.tu textarea{font:inherit;color:inherit}.tu :focus-visible{outline:2px solid var(--focus);outline-offset:2px}
      .tu-toolbar{display:grid;gap:12px;margin:0 0 16px}.tu-trow{display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end}
      .tu-search{flex:1 1 260px;max-width:300px;display:flex;align-items:center;gap:8px;border:1px solid var(--line);border-radius:999px;padding:0 14px;height:40px;background:var(--surface)}
      .tu-search svg{width:16px;height:16px;flex:none;color:var(--muted)}.tu-search input{border:0;background:transparent;width:100%;min-width:0;outline:none}
      .tu-search:focus-within{border-color:var(--focus);box-shadow:0 0 0 2px rgba(47,143,91,.3)}
      .tu-meta{margin-left:auto;color:var(--muted);font-size:13px}
      .tu-btn{font-weight:800;font-size:12px;letter-spacing:.03em;text-transform:uppercase;border:0;border-radius:4px;padding:0 14px;height:32px;cursor:pointer;color:#fff!important;display:inline-flex;align-items:center;justify-content:center;gap:6px;white-space:nowrap;text-decoration:none;background:var(--forest)}
      .tu-btn.lg{height:40px;padding:0 18px;font-size:13px}.tu-btn.danger{background:var(--red)}.tu-btn.gray{background:var(--gray)}
      .tu-btn.ghost{background:transparent;color:var(--ink)!important;border:1px solid var(--line)}.tu-btn:hover:not(:disabled){filter:brightness(1.12)}.tu-btn:disabled{opacity:.4;cursor:not-allowed}
      .tu-wrap{overflow-x:auto;border-radius:8px;border:1px solid var(--line)}
      table.tu-grid{width:100%;border-collapse:collapse;min-width:960px}
      .tu-grid thead th{background:linear-gradient(90deg,var(--forest-2),var(--forest));color:#fff;font-weight:800;font-size:11.5px;letter-spacing:.06em;text-transform:uppercase;text-align:left;padding:13px 12px;white-space:nowrap;border:0}
      .tu-grid td{padding:12px;border:0;border-top:1px solid var(--line);vertical-align:middle;font-weight:500;font-size:13.5px;text-transform:uppercase;letter-spacing:.01em}
      .tu-grid tbody tr:nth-child(even) td{background:var(--surface-2)}.tu-grid td.num,.tu-grid th.num{text-align:right}.tu-grid td b{font-weight:800}
      .tu-nums{font-variant-numeric:tabular-nums}.tu-vol{color:var(--ok-ink);font-weight:800}.tu-zero{color:var(--muted)}
      .tu-actions{display:flex;gap:6px;flex-wrap:nowrap}
      .tu-empty{text-align:center;color:var(--muted);padding:36px 12px!important;text-transform:none!important}
      .tu-prove{display:block;margin-top:4px;font-weight:800;font-size:11px;letter-spacing:.04em;text-transform:uppercase;color:var(--bad-ink)}
      .tu-pill{display:inline-block;font-weight:800;font-size:11.5px;letter-spacing:.06em;padding:3px 9px;border-radius:4px;text-transform:uppercase}
      .tu-pill.active{background:var(--ok-bg);color:var(--ok-ink)}.tu-pill.suspended{background:var(--warn-bg);color:var(--warn-ink)}.tu-pill.banned{background:var(--bad-bg);color:var(--bad-ink)}.tu-pill.inactive{background:#e5e7eb;color:#4b5563}
      .tu-until{display:block;font-size:11.5px;color:var(--warn-ink);margin-top:3px;text-transform:none;font-weight:600}
      .tu-back{display:inline-flex;align-items:center;gap:6px;background:none;border:0;cursor:pointer;font-weight:800;font-size:13px;letter-spacing:.04em;text-transform:uppercase;color:var(--forest)!important;padding:4px 0;margin-bottom:12px;text-decoration:none}.tu-back svg{width:16px;height:16px}
      .tu-head{display:flex;align-items:center;gap:14px;margin-bottom:18px}.tu-icon{width:48px;height:48px;border-radius:14px;background:var(--ok-bg);color:var(--ok-ink);display:grid;place-items:center;flex:none}.tu-icon svg{width:24px;height:24px}
      .tu-head h2{margin:0;font-weight:800;font-size:26px;letter-spacing:.01em;text-transform:uppercase}.tu-head p{margin:2px 0 0;color:var(--muted);font-size:12.5px}
      .tu-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(176px,1fr));gap:12px;margin-bottom:20px}
      .tu-card{border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:var(--surface-2);min-width:0}
      .tu-card small{display:block;font-weight:700;font-size:11px;letter-spacing:.07em;text-transform:uppercase;color:var(--muted);margin-bottom:6px}.tu-card strong{font-weight:800;font-size:15px;text-transform:uppercase;overflow-wrap:anywhere}.tu-card strong.soft{font-weight:600;text-transform:none}
      .tu-notice{border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:13.5px}.tu-notice.warn{background:var(--warn-bg);color:var(--warn-ink)}.tu-notice.bad{background:var(--bad-bg);color:var(--bad-ink)}
      .tu-sec{display:flex;align-items:baseline;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:0 0 10px}.tu-sec h3{margin:0;font-weight:800;font-size:17px;text-transform:uppercase;letter-spacing:.03em}.tu-sec span{color:var(--muted);font-size:13px}
      table.tu-comp{border-collapse:separate;border-spacing:0;width:100%}.tu-comp th,.tu-comp td{padding:11px 12px;text-align:left;border:0;border-bottom:1px solid var(--line);min-width:92px;font-size:14px}
      .tu-comp thead th{font-weight:700;background:var(--surface);color:var(--ink)}.tu-comp tbody td{font-weight:500}.tu-comp tbody tr:last-child td{border-bottom:0}
      .tu-comp .rowh{position:sticky;left:0;z-index:1;min-width:150px;background:linear-gradient(90deg,var(--forest-2),var(--forest));color:#fff;font-weight:800;font-size:11.5px;letter-spacing:.06em;text-transform:uppercase}
      .tu-comp tbody tr:nth-child(even) td:not(.rowh){background:var(--surface-2)}.tu-comp .cap{font-weight:800}.tu-comp td.has{background:var(--tint)!important}.tu-comp td.entry{padding:7px 8px}
      .tu-amt{display:flex;align-items:center;border:1px solid var(--line);border-radius:6px;background:var(--surface);overflow:hidden}.tu-amt:focus-within{border-color:var(--focus);box-shadow:0 0 0 2px rgba(47,143,91,.3)}
      .tu-amt input{width:100%;min-width:0;border:0;background:transparent;padding:8px 4px 8px 10px;outline:none;font-variant-numeric:tabular-nums;font-weight:700}.tu-amt span{padding:0 9px 0 2px;color:var(--muted);font-size:12px;font-weight:700}
      .tu-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin:18px 0 14px}
      .tu-stat{border:1px solid var(--line);border-radius:10px;padding:12px 14px;background:var(--surface)}.tu-stat small{display:block;font-weight:700;font-size:11px;letter-spacing:.07em;text-transform:uppercase;color:var(--muted)}
      .tu-stat strong{display:block;font-size:24px;font-weight:800;margin-top:2px;font-variant-numeric:tabular-nums}.tu-stat.hl{background:var(--tint);border-color:#a9d3b8}.tu-stat.hl strong{color:var(--ok-ink)}
      .tu-btnrow{display:flex;gap:8px;flex-wrap:wrap}.tu-totalline{margin:14px 0 0;font-size:14px}.tu-totalline b{font-size:15px}
      .tu-chips{display:flex;flex-wrap:wrap;gap:5px}.tu-chip{font-weight:700;font-size:12px;background:var(--tint);color:var(--ok-ink);border-radius:4px;padding:2px 7px;text-transform:none;white-space:nowrap}.tu-chip b{font-weight:800}
      .tu-filters{display:grid;gap:12px;margin-bottom:16px}.tu-frow{display:flex;flex-wrap:wrap;gap:10px;align-items:center}.tu-frow.fields{align-items:flex-end}.tu-frow.fields .tu-field{flex:1 1 150px}
      .tu-qchips{display:flex;flex-wrap:wrap;gap:6px}.tu-qchip{font-weight:700;font-size:13px;padding:6px 12px;border-radius:999px;border:1px solid var(--line);background:var(--surface);cursor:pointer}.tu-qchip[aria-pressed="true"]{background:var(--forest);border-color:var(--forest);color:#fff}
      .tu-seg{display:inline-flex;border:1px solid var(--line);border-radius:8px;overflow:hidden}.tu-seg button{border:0;background:var(--surface);padding:0 14px;height:40px;font-weight:700;font-size:13.5px;cursor:pointer}.tu-seg button[aria-pressed="true"]{background:var(--forest);color:#fff}
      .tu-field.tu-inl select{height:40px;padding:0 10px;min-width:150px}.tu-toolbar .tu-field.tu-inl{flex:0 1 auto}
      .tu-field{display:flex;flex-direction:column;gap:5px;min-width:0}.tu-field label{font-weight:700;font-size:11.5px;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}
      .tu-field input,.tu-field textarea,.tu-field select{border:1px solid var(--line);background:var(--surface);border-radius:6px;padding:9px 11px;width:100%;min-width:0}.tu-field textarea{resize:vertical;min-height:64px}
      .tu-bar{height:5px;border-radius:3px;background:var(--line);margin-top:5px;min-width:100px;overflow:hidden}.tu-bar i{display:block;height:100%;background:var(--focus)}
      .tu-th-sub{opacity:.75;font-weight:700}.tu-pager{display:flex;gap:8px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin-top:12px;color:var(--muted);font-size:13px}
      .tu-overlay{position:fixed;inset:0;z-index:9999;background:var(--overlay);display:grid;place-items:center;padding:16px}.tu-overlay[hidden]{display:none}
      .tu-modal{background:var(--surface);border-radius:12px;width:100%;max-width:480px;max-height:100%;overflow:auto;padding:22px;border:1px solid var(--line);box-shadow:0 20px 60px rgba(0,0,0,.3)}
      .tu-modal h2{margin:0 0 4px;font-size:22px;font-weight:800;text-transform:uppercase;letter-spacing:.01em}.tu-modal .who{margin:0 0 16px;color:var(--muted);font-size:13.5px}.tu-modal .tu-btnrow{justify-content:flex-end;margin-top:18px}
      .tu-choices{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px}.tu-choice{position:relative}.tu-choice input{position:absolute;opacity:0;inset:0;cursor:pointer;margin:0}
      .tu-choice div{border:2px solid var(--line);border-radius:10px;padding:12px;height:100%}.tu-choice b{display:block;font-size:16px;text-transform:uppercase;letter-spacing:.02em}.tu-choice span{font-size:12.5px;color:var(--muted)}
      .tu-field[hidden]{display:none}.tu-choice input:checked + div{border-color:var(--red);background:var(--bad-bg)}.tu-choice input:focus-visible + div{outline:2px solid var(--focus);outline-offset:2px}
      .tu-stack{display:grid;gap:12px}.tu-hint{font-size:12.5px;color:var(--muted);margin:0}.tu-err{color:var(--bad-ink);font-size:12.5px;margin:0}.tu-lbl{font-weight:700;font-size:11.5px;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px}
      @media (max-width:560px){.tu-choices{grid-template-columns:1fr}.tu-meta{margin-left:0;width:100%}}
     </style>
     <div class="tu">
     @if ($tab === 'tuhistory')<?php
        $thM = (string)($_GET['mode'] ?? 'entries'); if (!in_array($thM, ['entries', 'trucks'], true)) { $thM = 'entries'; }
        $thR = (string)($_GET['range'] ?? 'all'); if (!in_array($thR, ['all', 'today', '7d', 'month', 'custom'], true)) { $thR = 'all'; }
        $thFrom = lt_expiry_norm($_GET['from'] ?? ''); $thTo = lt_expiry_norm($_GET['to'] ?? '');
        if ($thR === 'all') { $thFrom = ''; $thTo = ''; } elseif ($thR === 'today') { $thFrom = $tuToday; $thTo = $tuToday; }
        elseif ($thR === '7d') { $thFrom = (clone $tuNow)->modify('-6 days')->format('Y-m-d'); $thTo = ''; } elseif ($thR === 'month') { $thFrom = $tuNow->format('Y-m-01'); $thTo = ''; }
        $thF = ['q' => trim((string)($_GET['q'] ?? '')), 'account' => trim((string)($_GET['account'] ?? '')), 'from' => $thFrom, 'to' => $thTo, 'min' => (int)preg_replace('/\D/', '', (string)($_GET['min'] ?? '')), 'sort' => (string)($_GET['sort'] ?? 'new')];
        if (!in_array($thF['sort'], ['new', 'old', 'high', 'low'], true)) { $thF['sort'] = 'new'; }
        $thPer = 50; $thPage = max(1, (int)($_GET['page'] ?? 1));
        $thRes = lt_topup_hist_search($thF, $thM, $thPer, ($thPage - 1) * $thPer);
        $thPages = max(1, (int)ceil($thRes['count'] / $thPer)); if ($thM === 'entries' && $thPage > $thPages) { $thPage = $thPages; $thRes = lt_topup_hist_search($thF, $thM, $thPer, ($thPage - 1) * $thPer); }
        $thAcc = lt_topup_accounts();
        $thQs = function (int $pg) use ($thF, $thM, $thR) { $a = ['tab' => 'tuhistory', 'mode' => $thM, 'range' => $thR, 'q' => $thF['q'], 'account' => $thF['account'], 'from' => $thF['from'], 'to' => $thF['to'], 'min' => $thF['min'] ?: '', 'sort' => $thF['sort']]; $a = array_filter($a, function ($v) { return $v !== '' && $v !== null; }); if ($pg > 1) { $a['page'] = $pg; } return http_build_query($a); };
        $thAny = $thF['q'] !== '' || $thF['account'] !== '' || $thF['from'] !== '' || $thF['to'] !== '' || $thF['min'] > 0;
        $thMax = 1; foreach ($thRes['rows'] as $r0) { if ($thM === 'trucks' && (int)$r0['tot'] > $thMax) { $thMax = (int)$r0['tot']; } } ?>
     <form method="get" id="thForm" class="tu-filters"><input type="hidden" name="tab" value="tuhistory"><input type="hidden" name="range" id="thRange" value="{{ $thR }}">
      <div class="tu-frow"><div class="tu-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="thSearch" name="q" type="search" aria-label="Search top up history" placeholder="Search Plate, Driver or Hauler" value="{{ $thF['q'] }}" maxlength="100" autocomplete="off"></div>
       <div class="tu-seg" role="group" aria-label="View"><button type="submit" name="mode" value="entries" aria-pressed="{{ $thM === 'entries' ? 'true' : 'false' }}">Entries</button><button type="submit" name="mode" value="trucks" aria-pressed="{{ $thM === 'trucks' ? 'true' : 'false' }}">By truck</button></div>
       <span class="tu-meta">{{ number_format($thRes['count']) }} {{ $thRes['count'] === 1 ? 'entry' : 'entries' }} &middot; {{ $tuL($thRes['sum']) }} topped up</span></div>
      <div class="tu-frow"><div class="tu-qchips" role="group" aria-label="Date range">@foreach (['all' => 'All time', 'today' => 'Today', '7d' => 'Last 7 days', 'month' => 'This month'] as $rk => $rl)<button type="button" class="tu-qchip" data-range="{{ $rk }}" aria-pressed="{{ $thR === $rk ? 'true' : 'false' }}">{{ $rl }}</button>@endforeach</div></div>
      <div class="tu-frow fields">
       <div class="tu-field"><label for="thFrom">From</label><input type="date" id="thFrom" name="from" value="{{ $thFrom }}"></div>
       <div class="tu-field"><label for="thTo">To</label><input type="date" id="thTo" name="to" value="{{ $thTo }}"></div>
       <div class="tu-field"><label for="thAccount">Account</label><select id="thAccount" name="account"><option value="">All accounts</option>@foreach ($thAcc as $ac)<option value="{{ $ac }}"{!! $thF['account'] === $ac ? ' selected' : '' !!}>{{ $ac }}</option>@endforeach</select></div>
       <div class="tu-field"><label for="thMin">Min top up per entry (L)</label><input id="thMin" name="min" inputmode="numeric" placeholder="0" value="{{ $thF['min'] > 0 ? $thF['min'] : '' }}"></div>
       @if ($thM === 'entries')<div class="tu-field"><label for="thSort">Sort by</label><select id="thSort" name="sort">@foreach (['new' => 'Newest first', 'old' => 'Oldest first', 'high' => 'Most total top up', 'low' => 'Least total top up'] as $sk => $sl)<option value="{{ $sk }}"{!! $thF['sort'] === $sk ? ' selected' : '' !!}>{{ $sl }}</option>@endforeach</select></div>@endif
       <a class="tu-btn ghost lg" href="{{ $self }}?tab=tuhistory&mode={{ $thM }}">Reset</a></div>
     </form>
     <div class="tu-wrap"><table class="tu-grid" style="min-width:860px">
     @if ($thM === 'trucks')
      <thead><tr><th>Rank</th><th>Plate Number</th><th>Account</th><th>Driver</th><th class="num">Entries</th><th>Total Top Up</th><th>Last Top Up</th></tr></thead><tbody>
      @foreach ($thRes['rows'] as $ri => $g)
       <tr><td><b>#{{ $ri + 1 }}</b></td><td><b>{{ $g['plate'] }}</b></td><td>{{ $g['account'] !== '' ? $g['account'] : '-' }}</td><td>{{ $g['driver'] !== '' ? $g['driver'] : '-' }}</td><td class="num tu-nums">{{ (int)$g['n'] }}</td>
        <td><span class="tu-vol tu-nums">+{{ $tuL($g['tot']) }}</span><div class="tu-bar"><i style="width:{!! max(4, (int)round($g['tot'] / $thMax * 100)) !!}%"></i></div></td><td>{{ $tuD($g['last_at'], 'M j, Y, g:i A') }}</td></tr>
      @endforeach
      @if (!$thRes['rows'])<tr><td colspan="7" class="tu-empty">No top ups match these filters.</td></tr>@endif
     @else
      <thead><tr><th>Date &amp; Time</th><th>Plate Number</th><th>Account</th><th>Driver</th><th>Compartments</th><th class="num">Total Top Up</th></tr></thead><tbody>
      @foreach ($thRes['rows'] as $h)
       <tr><td>{{ $tuD($h['created_at'], 'M j, Y, g:i A') }}</td><td><b>{{ $h['plate'] }}</b></td><td>{{ $h['account'] !== '' ? $h['account'] : '-' }}</td><td>{{ $h['driver'] !== '' ? $h['driver'] : '-' }}</td>
        <td><div class="tu-chips">@foreach ($h['items'] as $it)<span class="tu-chip">C{{ (int)$it['comp_no'] }} <b>+{{ $tuL($it['volume']) }}</b></span>@endforeach</div></td><td class="num tu-vol tu-nums">+{{ $tuL($h['total']) }}</td></tr>
      @endforeach
      @if (!$thRes['rows'])<tr><td colspan="6" class="tu-empty">{{ $thAny ? 'No top ups match these filters.' : 'No top ups recorded yet.' }}</td></tr>@endif
     @endif
     </tbody></table></div>
     @if ($thM === 'entries' && $thPages > 1)
     <div class="tu-pager"><span>Page {!! (int)$thPage !!} of {!! (int)$thPages !!}</span><span>
      @if ($thPage > 1)<a class="tu-btn ghost" href="{{ $self }}?{{ $thQs($thPage - 1) }}">&laquo; Previous</a>@endif
      @if ($thPage < $thPages) <a class="tu-btn ghost" href="{{ $self }}?{{ $thQs($thPage + 1) }}">Next &raquo;</a>@endif</span></div>
     @endif
     <script>
     (function(){var f=document.getElementById('thForm'),rg=document.getElementById('thRange'),q=document.getElementById('thSearch'),t;
      var KEY='tuhSearchFocus';
      try{if(sessionStorage.getItem(KEY)){sessionStorage.removeItem(KEY);q.focus();var l=q.value.length;q.setSelectionRange(l,l);}}catch(e){}
      document.querySelectorAll('.tu-qchip').forEach(function(b){b.addEventListener('click',function(){rg.value=b.dataset.range;f.submit();});});
      ['thFrom','thTo'].forEach(function(id){document.getElementById(id).addEventListener('change',function(){rg.value='custom';f.submit();});});
      ['thAccount','thMin','thSort'].forEach(function(id){var el=document.getElementById(id);if(el){el.addEventListener('change',function(){f.submit();});}});
      document.getElementById('thMin').addEventListener('input',function(e){var v=e.target.value.replace(/\D/g,'').slice(0,6);if(v!==e.target.value){e.target.value=v;}});
      q.addEventListener('input',function(){clearTimeout(t);t=setTimeout(function(){try{sessionStorage.setItem(KEY,'1');}catch(e){}f.submit();},500);});
     })();
     </script>
     @elseif ($show !== '' && isset($trucks[$show]))<?php $tr = $trucks[$show]; $tuP = lt_plate($tr['plate']); $tuTodayAll = lt_topup_today(); $tuDayC = $tuTodayAll[$tuP]['comps'] ?? []; $tuDayT = (int)($tuTodayAll[$tuP]['total'] ?? 0); $tuCaps = lt_active($tr); $tuSanc = $tr['sanction'] ?? null;
        /* One truck = one plate: every driver of this plate goes in the driver dropdown (drivers that cannot load are listed but disabled). */
        $tuPlateRows = []; foreach ($trucks as $tx2) { if (lt_plate($tx2['plate']) === $tuP) { $tuPlateRows[] = $tx2; } }
        $tuOk = false; foreach ($tuPlateRows as $tx2) { if ($tx2['status'] === 'ACTIVE') { $tuOk = true; break; } } ?>
     <a class="tu-back" href="{{ $self }}?tab=topup"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>Back to Top Up</a>
     <div class="tu-head"><div class="tu-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7.5" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/></svg></div><div><h2>Truck {{ $tr['plate'] }}</h2><p>Vehicle profile and top up activity</p></div></div>
     @if (!$tuOk)<div class="tu-notice {!! $tr['status'] === 'BANNED' ? 'bad' : 'warn' !!}">This truck {{ lt_block_reason($tr) }} Top ups cannot be recorded until it is reactivated.@if (trim((string)($tuSanc['reason'] ?? '')) !== '') Reason on file: {{ $tuSanc['reason'] }}@endif</div>@endif
     <div class="tu-cards">
      <div class="tu-card"><small>Account</small><strong>{{ $tr['account'] }}</strong></div>
      <div class="tu-card"><small>Hauler</small><strong>{{ $tr['hauler'] }}</strong></div>
      <div class="tu-card"><small>Hauler address</small><strong>{{ ($tr['hauler_address'] ?? '') !== '' ? $tr['hauler_address'] : '-' }}</strong></div>
      <div class="tu-card"><small>Driver{!! ($canTopup && $tuOk && count($tuPlateRows) > 1) ? ' *' : '' !!}</small>@if ($canTopup && $tuOk && count($tuPlateRows) > 1)<select id="tuDriver" name="driver_key" form="tuForm" required class="tu-drv" style="width:100%;min-width:0;border:1px solid var(--line);border-radius:6px;padding:8px 10px;background:var(--surface);font-weight:700;text-transform:uppercase"><option value="">-- Select driver --</option>@foreach ($tuPlateRows as $tx2)<option value="{{ $tx2['key'] }}"{!! $tx2['status'] !== 'ACTIVE' ? ' disabled' : '' !!}>{{ $tx2['driver'] !== '' ? $tx2['driver'] : '(no driver)' }}{!! $tx2['status'] !== 'ACTIVE' ? ' - ' . h($tx2['status']) : '' !!}</option>@endforeach</select>@else @if ($canTopup && $tuOk)<input type="hidden" id="tuDriver" name="driver_key" form="tuForm" value="{{ $tuPlateRows[0]['key'] }}" data-name="{{ $tuPlateRows[0]['driver'] }}">@endif<strong>{{ implode(', ', array_filter(array_map(function ($x) { return $x['driver']; }, $tuPlateRows))) }}</strong>@endif</div>
      <div class="tu-card"><small>Seal count</small><strong>{{ $tr['seals'] !== '' ? $tr['seals'] : '-' }}</strong></div>
      <div class="tu-card"><small>Truck status</small>{!! $tuPill($tr) !!}</div>
      <div class="tu-card"><small>Compartments</small><strong>{!! (int)$tr['n'] !!}</strong></div>
      @foreach (LT_TRUCK_DOCS as $dk => $dl)<?php $dExp = $tr[$dk . '_expiry'] ?? ''; ?>
       <div class="tu-card"><small>{{ $dl }}</small><strong class="soft">{{ $dExp !== '' ? date('M d, Y', strtotime($dExp)) : 'No expiry date' }}</strong></div>
      @endforeach
     </div>
     <div class="tu-sec"><h3>Top up per compartment</h3><span>Fill only the compartments that received a top up. The daily totals reset at midnight and every entry stays in Top Up History.</span></div>
     <form method="post" id="tuForm" autocomplete="off"><input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="topup_record"><input type="hidden" name="truck_key" value="{{ $tr['key'] }}">
      <div class="tu-wrap"><table class="tu-comp"><thead><tr><th class="rowh">Compartment</th><?php foreach ($tuCaps as $i => $c) { echo '<th>' . (int)$i . '</th>'; } ?></tr></thead><tbody>
       <tr><td class="rowh">Capacity (L)</td><?php foreach ($tuCaps as $c) { echo '<td class="cap tu-nums">' . h(number_format($c)) . '</td>'; } ?></tr>
       <tr><td class="rowh">Top up today (L)</td><?php foreach ($tuCaps as $i => $c) { $v = (int)($tuDayC[$i] ?? 0); echo '<td class="tu-nums' . ($v ? '' : ' tu-zero') . '">' . ($v ? '+' . h(number_format($v)) : '0') . '</td>'; } ?></tr>
       @if ($canTopup && $tuOk)<tr><td class="rowh">New top up (L)</td><?php foreach ($tuCaps as $i => $c) { echo '<td class="entry" id="cell-' . (int)$i . '"><div class="tu-amt"><input class="tu-in" name="topup[' . (int)$i . ']" inputmode="numeric" autocomplete="off" placeholder="0" aria-label="New top up in compartment ' . (int)$i . ', liters"><span>L</span></div></td>'; } ?></tr>@endif
      </tbody></table></div>
      <p class="tu-totalline">Total volume: <b class="tu-nums">{{ number_format(array_sum($tuCaps)) }} L</b></p>
      @if ($canTopup && $tuOk)<p class="tu-totalline"><label for="tuTicket">Loading ticket: </label><select id="tuTicket" name="ticket_no" style="border:1px solid var(--line);border-radius:6px;padding:8px 10px;background:var(--surface);font-weight:700">@foreach (lt_topup_tickets($tuP) as $tk9)<option value="{!! (int)$tk9['ticket_no'] !!}">#{!! (int)$tk9['ticket_no'] !!}{{ !empty($tk9['ticket_date']) ? ' - ' . date('M j, Y', strtotime($tk9['ticket_date'])) : '' }}</option>@endforeach<option value="0">No ticket</option></select></p>@endif
      <div class="tu-summary">
       <div class="tu-stat hl"><small>New top up (this entry)</small><strong id="sNew">0 L</strong></div>
       <div class="tu-stat"><small>Compartments topped up</small><strong id="sCount">0</strong></div>
       <div class="tu-stat"><small>Total top up today</small><strong id="sAll" data-base="{!! (int)$tuDayT !!}">{{ number_format($tuDayT) }} L</strong></div>
      </div>
      @if ($canTopup && $tuOk)<div class="tu-btnrow"><button type="submit" class="tu-btn lg" id="tuRecord" disabled>Record Top Up</button><button type="button" class="tu-btn ghost lg" id="tuClear">Clear</button></div>@endif
     </form>
     @if ($canTopup && $tuOk)<script>
     (function(){var f=document.getElementById('tuForm'),ins=[].slice.call(document.querySelectorAll('.tu-in')),btn=document.getElementById('tuRecord'),drv=document.getElementById('tuDriver'),plate={!! json_encode((string)$tr['plate']) !!};
      function fmt(n){return n.toLocaleString('en-US');}
      function dn(){return drv.tagName==='SELECT'?drv.options[drv.selectedIndex].text.trim():(drv.dataset.name||'');}
      function val(i){var v=parseInt(i.value,10);return v>0?v:0;}
      function sum(){var t=0,n=0;ins.forEach(function(i){var v=val(i),c=document.getElementById('cell-'+i.name.replace(/\D/g,''));if(v>0){t+=v;n++;}if(c){c.classList.toggle('has',v>0);}});return {t:t,n:n};}
      function calc(){var s=sum(),all=document.getElementById('sAll');document.getElementById('sNew').textContent=fmt(s.t)+' L';document.getElementById('sCount').textContent=s.n;all.textContent=fmt(parseInt(all.dataset.base,10)+s.t)+' L';btn.disabled=s.t===0||!drv.value;}
      ins.forEach(function(i){i.addEventListener('input',function(){var v=i.value.replace(/\D/g,'').slice(0,5);if(v!==i.value){i.value=v;}calc();});});
      drv.addEventListener('change',calc);calc();
      document.getElementById('tuClear').addEventListener('click',function(){ins.forEach(function(i){i.value='';});calc();});
      /* Enter in a field never saves: only the Record Top Up button does, and it asks first */
      f.addEventListener('keydown',function(e){if(e.key==='Enter'&&e.target.tagName!=='BUTTON'){e.preventDefault();}});
      f.addEventListener('submit',function(e){var lines=[];
       if(!drv.value){e.preventDefault();alert('Select the driver for this top up.');drv.focus();return;}
       ins.forEach(function(i){if(val(i)>0){lines.push('Compartment '+i.name.replace(/\D/g,'')+':  +'+fmt(val(i))+' L');}});
       if(!lines.length){e.preventDefault();return;}
       var tk=document.getElementById('tuTicket');lines.push(tk.value==='0'?'No loading ticket':'Loading ticket '+tk.options[tk.selectedIndex].text);
       if(!confirm('Record this top up for truck '+plate+(dn()?' / '+dn():'')+'?\n\n'+lines.join('\n')+'\n\nTotal: '+fmt(sum().t)+' L')){e.preventDefault();}});
     })();
     </script>@endif
     @else<?php $sq = trim((string)($_GET['q'] ?? '')); $tuTodayAll = lt_topup_today(); $cnt = 0;
        $fSt = strtoupper(trim((string)($_GET['status'] ?? ''))); if (!in_array($fSt, ['ACTIVE', 'SUSPENDED', 'BANNED', 'INACTIVE'], true)) { $fSt = ''; }
        $fTd = (string)($_GET['today'] ?? ''); if (!in_array($fTd, ['with', 'none'], true)) { $fTd = ''; }
        $fAc = trim((string)($_GET['account'] ?? '')); $tuAccs = []; foreach ($trucks as $tx0) { if (trim((string)$tx0['account']) !== '') { $tuAccs[(string)$tx0['account']] = (string)$tx0['account']; } } natcasesort($tuAccs); $tuAccs = array_values($tuAccs);
        $fMo = (int)($_GET['month'] ?? 0); if ($fMo < 1 || $fMo > 12) { $fMo = 0; }
        $fYr = (int)($_GET['year'] ?? 0); if ($fYr < 2000 || $fYr > 2100) { $fYr = 0; }
        $tuYears = lt_topup_years(); if ($fYr && !in_array($fYr, $tuYears, true)) { $tuYears[] = $fYr; rsort($tuYears); }
        $tuCounts = lt_topup_counts($fYr, $fMo); $tuOverall = lt_topup_overall($fYr, $fMo);
        $tuLargest = lt_topup_largest();
        $tuMonths = [1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'];
        $tuPeriod = ($fMo || $fYr) ? trim(($fMo ? $tuMonths[$fMo] : '') . ' ' . ($fYr ?: '')) : 'All time';
        $tuFiltered = $sq !== '' || $fSt !== '' || $fTd !== '' || $fAc !== '' || $fMo || $fYr;
        /* One row per truck (plate), however many drivers it has. */
        $tuGroups = []; foreach ($trucks as $tx1) { $tuGroups[lt_plate($tx1['plate'])][] = $tx1; }
        $tuSx = lt_sanctions_scan(); ?>
     <form method="get" class="tu-toolbar" role="search"><input type="hidden" name="tab" value="topup"><div class="tu-trow"><div class="tu-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input name="q" type="search" aria-label="Search trucks" placeholder="Search Plate, Driver or Hauler" value="{{ $sq }}" maxlength="100" autocomplete="off"></div>
      <button class="tu-btn lg">Search</button></div>
      <div class="tu-trow"><div class="tu-field tu-inl"><label for="tuFSt">Status</label><select id="tuFSt" name="status"><option value="">All status</option>@foreach (['ACTIVE' => 'Active', 'SUSPENDED' => 'Suspended', 'BANNED' => 'Banned', 'INACTIVE' => 'Inactive'] as $sk => $sl)<option value="{{ $sk }}"{!! $fSt === $sk ? ' selected' : '' !!}>{{ $sl }}</option>@endforeach</select></div>
      <div class="tu-field tu-inl"><label for="tuFAc">Account</label><select id="tuFAc" name="account"><option value="">All accounts</option>@foreach ($tuAccs as $ac)<option value="{{ $ac }}"{!! strcasecmp($fAc, $ac) === 0 ? ' selected' : '' !!}>{{ $ac }}</option>@endforeach</select></div>
      <div class="tu-field tu-inl"><label for="tuFTd">Top up today</label><select id="tuFTd" name="today"><option value="">All trucks</option><option value="with"{!! $fTd === 'with' ? ' selected' : '' !!}>Topped up today</option><option value="none"{!! $fTd === 'none' ? ' selected' : '' !!}>No top up today</option></select></div>
      <div class="tu-field tu-inl"><label for="tuFMo">Top ups: month</label><select id="tuFMo" name="month"><option value="">All months</option>@foreach ($tuMonths as $mk => $ml)<option value="{{ $mk }}"{!! $fMo === $mk ? ' selected' : '' !!}>{{ $ml }}</option>@endforeach</select></div>
      <div class="tu-field tu-inl"><label for="tuFYr">Top ups: year</label><select id="tuFYr" name="year"><option value="">All years</option>@foreach ($tuYears as $yk)<option value="{{ $yk }}"{!! $fYr === $yk ? ' selected' : '' !!}>{{ $yk }}</option>@endforeach</select></div>
      @if ($tuFiltered)<a class="tu-btn ghost lg" href="{{ $self }}?tab=topup">&times; Clear</a>@endif
      <span class="tu-meta">Total Top Up Volume is the overall volume of every top up recorded for the truck. Every entry stays in Top Up History.</span></div></form>
     <script>(function(){['tuFSt','tuFAc','tuFTd','tuFMo','tuFYr'].forEach(function(id){var el=document.getElementById(id);if(el){el.addEventListener('change',function(){el.form.submit();});}});})();</script>
     <div class="tu-wrap"><table class="tu-grid"><thead><tr><th>#</th><th>Plate Number</th><th>Account</th><th>Hauler</th><th>Driver</th><th class="num">Total Volume</th><th class="num">Total Top Up Volume <span class="tu-th-sub">&middot; {{ ($fMo || $fYr) ? $tuPeriod : 'Overall' }}</span></th><th class="num">Times Topped Up <span class="tu-th-sub">&middot; {{ $tuPeriod }}</span></th><th>Status</th><th>Actions</th></tr></thead><tbody>
     @foreach ($tuGroups as $tuPk => $tuRows)<?php
        $tr = $tuRows[0]; $tuDrv = []; $tuHasSt = []; $tuOk = false; $tuActRow = null;
        foreach ($tuRows as $tx3) { $dn3 = trim((string)$tx3['driver']); if ($dn3 !== '' && !isset($tuDrv[strtoupper($dn3)])) { $tuDrv[strtoupper($dn3)] = $dn3; } $tuHasSt[(string)$tx3['status']] = true; if ($tx3['status'] === 'ACTIVE' && !$tuOk) { $tuOk = true; $tuActRow = $tx3; } }
        if ($sq !== '') { $hay = strtolower($tr['plate'] . ' ' . implode(' ', $tuDrv) . ' ' . $tr['hauler'] . ' ' . $tr['account']); $nq = strtolower($sq); if (strpos($hay, $nq) === false && strpos(str_replace(' ', '', $hay), str_replace(' ', '', $nq)) === false) { continue; } }
        $tuV = (int)($tuTodayAll[$tuPk]['total'] ?? 0);
        if (($fSt !== '' && !isset($tuHasSt[$fSt])) || ($fAc !== '' && strcasecmp((string)$tr['account'], $fAc) !== 0) || ($fTd === 'with' && $tuV <= 0) || ($fTd === 'none' && $tuV > 0)) { continue; }
        $cnt++; $tuPillRow = $tuActRow ?: $tr;
        /* Tolerance is 0.1% of the truck capacity, per transaction: one top up over it (not equal) = subject to proving. Status only. */
        $tuProve = ($tuLargest[$tuPk] ?? 0) * 1000 > array_sum(lt_active($tr)) && ($tuLargest[$tuPk] ?? 0) > 0;
        /* Driver-only sanctions: the truck stays Active, the note under the status says which driver cannot load. */
        $tuDrvNote = '';
        if ($tuOk) { foreach ($tuRows as $tx3) { if (in_array($tx3['status'], ['SUSPENDED', 'BANNED'], true) && (($tx3['sanction']['scope'] ?? '') === 'DRIVER')) { $tuDrvNote .= '<span class="tu-until">Driver ' . h($tx3['driver']) . ' ' . ($tx3['status'] === 'BANNED' ? 'banned' : 'suspended until ' . h(date('M j, Y', strtotime((string)($tx3['sanction']['until_date'] ?? ''))))) . '</span>'; } } }
        /* Sanctions that Reactivate can lift on this truck: the truck itself and / or any of its drivers */
        $tuSL = [];
        if (isset($tuSx['truck'][$tuPk])) { $sr = $tuSx['truck'][$tuPk]; $tuSL[] = ['value' => 'TRUCK', 'label' => 'Truck ' . $tr['plate'], 'state' => (string)$sr['sanction'], 'until' => !empty($sr['until_date']) ? date('M j, Y', strtotime($sr['until_date'])) : '', 'reason' => (string)($sr['reason'] ?? '')]; }
        foreach ($tuDrv as $du3 => $dn3) { if (isset($tuSx['driver'][$du3])) { $sr = $tuSx['driver'][$du3]; $tuSL[] = ['value' => 'DRIVER:' . $dn3, 'label' => 'Driver ' . $dn3, 'state' => (string)$sr['sanction'], 'until' => !empty($sr['until_date']) ? date('M j, Y', strtotime($sr['until_date'])) : '', 'reason' => (string)($sr['reason'] ?? '')]; } }
        /* NOV driver dropdown: every driver of this plate; default = the driver of the last saved top up, else the first active one */
        $tuNovD = []; $tuNovDef = '';
        foreach ($tuRows as $tx3) { $tuNovD[] = ['key' => (string)$tx3['key'], 'name' => (string)$tx3['driver'], 'state' => (string)$tx3['status']]; }
        if (count($tuRows) > 1) { $lastD = strtoupper(trim(lt_topup_last_driver($tr['plate']))); if ($lastD !== '') { foreach ($tuRows as $tx3) { if (strtoupper(trim((string)$tx3['driver'])) === $lastD) { $tuNovDef = (string)$tx3['key']; break; } } } }
        if ($tuNovDef === '') { $tuNovDef = (string)(($tuActRow ?: $tr)['key']); } ?>
      <tr><td><b>#{{ $cnt }}</b></td><td><b>{{ $tr['plate'] }}</b></td><td>{{ $tr['account'] }}</td><td>{{ $tr['hauler'] }}</td><td>{!! implode('<br>', array_map('h', $tuDrv)) !!}</td>
       <td class="num tu-vol tu-nums">{{ number_format(array_sum(lt_active($tr))) }} L</td><td class="num tu-nums {!! ($tuOverall[$tuPk] ?? 0) ? 'tu-vol' : 'tu-zero' !!}">{{ number_format($tuOverall[$tuPk] ?? 0) }} L</td><td class="num tu-nums {!! ($tuCounts[$tuPk] ?? 0) ? 'tu-vol' : 'tu-zero' !!}">{{ number_format($tuCounts[$tuPk] ?? 0) }}</td><td>{!! $tuPill($tuPillRow) !!}@if ($tuProve)<span class="tu-prove">- Subject to proving tank loading</span>@endif{!! $tuDrvNote !!}</td>
       <td><div class="tu-actions">@if ($tuOk)<a class="tu-btn" href="{{ $self }}?tab=topup&show={!! urlencode($tuPillRow['key']) !!}">Top Up</a>@else<button type="button" class="tu-btn" disabled title="Truck is {{ strtolower($tr['status']) }}">Top Up</button>@endif
        @if ($canNov)@if ($tuOk)<button type="button" class="tu-btn danger tu-act" data-act="nov" data-key="{{ $tuPillRow['key'] }}" data-plate="{{ $tr['plate'] }}" data-hauler="{{ $tr['hauler'] }}" data-drivers="{{ json_encode($tuNovD) }}" data-default="{{ $tuNovDef }}" title="Notice of Violation">NOV</button>@endif @if ($tuSL)<button type="button" class="tu-btn gray tu-act" data-act="react" data-key="{{ $tuPillRow['key'] }}" data-plate="{{ $tr['plate'] }}" data-sanctions="{{ json_encode($tuSL) }}">Reactivate</button>@endif @endif</div></td></tr>
     @endforeach
     @if ($cnt === 0)<tr><td colspan="10" class="tu-empty">{{ $tuFiltered ? 'No trucks match these filters.' : 'No trucks yet.' }}</td></tr>@endif
     </tbody></table></div>
     <p class="tu-hint" style="margin-top:10px">Showing {!! (int)$cnt !!} of {!! (int)count($tuGroups) !!} truck(s)</p>
     @if ($canNov)
     <div class="tu-overlay" id="tuOverlay" hidden><div class="tu-modal" role="dialog" aria-modal="true" aria-labelledby="tuMTitle">
      <form method="post" id="novForm" hidden><input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="truck_nov"><input type="hidden" name="truck_key" class="tu-key">
       <h2 id="tuMTitle">Notice of Violation</h2><p class="who" id="novWho"></p>
       <div class="tu-stack"><div><div class="tu-lbl">Apply to</div><div class="tu-choices">
        <label class="tu-choice"><input type="checkbox" name="nov_truck" id="novTruck" value="1" checked><div><b>Truck</b><span>Blocks every driver of this plate.</span></div></label>
        <label class="tu-choice"><input type="checkbox" name="nov_driver_on" id="novDriverOn" value="1"><div><b>Driver</b><span>Blocks this driver on any truck.</span></div></label></div>
        <p class="tu-err" id="novTgtErr" hidden>Choose the truck, the driver, or both.</p></div>
        <div class="tu-field" id="novDrvBox" hidden><label for="novDriver">Driver</label><select name="nov_driver" id="novDriver"></select></div>
        <div><div class="tu-lbl">Action</div><div class="tu-choices">
        <label class="tu-choice"><input type="radio" name="nov_type" value="SUSPENDED" checked><div><b>Suspend</b><span>Temporary, lifted on a date you choose.</span></div></label>
        <label class="tu-choice"><input type="radio" name="nov_type" value="BANNED"><div><b>Ban</b><span>Permanent until someone reactivates it.</span></div></label></div></div>
        <div class="tu-field" id="novSus"><label for="novUntil">Suspended until</label><input type="date" name="until_date" id="novUntil" min="{{ $tuTom }}" value="{{ $tuDef }}"><p class="tu-hint">The truck can load again after this date. You can also lift it earlier with Reactivate.</p><p class="tu-err" id="novErr" hidden>Pick a date after today.</p></div>
        <p class="tu-hint" id="novBan" hidden>The truck is banned with no end date. It can still be reactivated later from the Top Up list.</p>
        <div class="tu-field"><label for="novReason">Violation details (optional)</label><textarea name="reason" id="novReason" maxlength="255" placeholder="What happened during loading?"></textarea></div></div>
       <div class="tu-btnrow"><button type="button" class="tu-btn ghost lg tu-close">Cancel</button><button type="submit" class="tu-btn danger lg">Issue NOV</button></div></form>
      <form method="post" id="reactForm" hidden><input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="truck_reactivate"><input type="hidden" name="truck_key" class="tu-key">
       <h2>Reactivate truck</h2><p class="who" id="reactWho"></p><div class="tu-stack" id="reactList"></div><p class="tu-err" id="reactErr" hidden>Choose what to reactivate.</p><p class="tu-hint" style="margin-top:10px">Reactivating returns it to Active so it can load and receive top ups again.</p>
       <div class="tu-btnrow"><button type="button" class="tu-btn ghost lg tu-close">Cancel</button><button type="submit" class="tu-btn lg">Reactivate</button></div></form>
     </div></div>
     <script>
     (function(){var ov=document.getElementById('tuOverlay'),nf=document.getElementById('novForm'),rf=document.getElementById('reactForm');if(!ov){return;}
      function close(){ov.hidden=true;nf.hidden=true;rf.hidden=true;}
      function esc(s){return String(s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
      function drvOn(){return document.getElementById('novDriverOn').checked;}
      function drvMode(){var on=drvOn(),sel=document.getElementById('novDriver');document.getElementById('novDrvBox').hidden=!on;sel.disabled=!on;sel.required=on;}
      function mode(){var sus=nf.querySelector('input[name=nov_type]:checked').value==='SUSPENDED';document.getElementById('novSus').hidden=!sus;document.getElementById('novBan').hidden=sus;document.getElementById('novUntil').disabled=!sus;}
      document.querySelectorAll('.tu-act').forEach(function(b){b.addEventListener('click',function(){
       ov.querySelectorAll('.tu-key').forEach(function(k){k.value=b.dataset.key;});
       if(b.dataset.act==='nov'){document.getElementById('novWho').innerHTML='Truck <b>'+esc(b.dataset.plate)+'</b> &middot; '+esc(b.dataset.hauler);
        var ds=JSON.parse(b.dataset.drivers||'[]'),sel=document.getElementById('novDriver');
        sel.innerHTML=ds.map(function(d){return '<option value="'+esc(d.key)+'"'+(d.key===b.dataset.default?' selected':'')+'>'+esc(d.name||'(no driver)')+(d.state!=='ACTIVE'?' - '+esc(d.state):'')+'</option>';}).join('');
        document.getElementById('novTruck').checked=true;document.getElementById('novDriverOn').checked=false;document.getElementById('novTgtErr').hidden=true;drvMode();
        nf.querySelector('input[name=nov_type][value=SUSPENDED]').checked=true;document.getElementById('novReason').value='';document.getElementById('novUntil').value={!! json_encode($tuDef) !!};document.getElementById('novErr').hidden=true;mode();
        rf.hidden=true;nf.hidden=false;ov.hidden=false;document.getElementById('novUntil').focus();}
       else{var sl=JSON.parse(b.dataset.sanctions||'[]');
        document.getElementById('reactWho').innerHTML='Truck <b>'+esc(b.dataset.plate)+'</b>';
        document.getElementById('reactList').innerHTML=sl.map(function(x){var was=x.state==='BANNED'?'banned with no end date':'suspended until '+x.until;return '<label class="tu-choice"><input type="checkbox" name="lift[]" value="'+esc(x.value)+'" checked><div><b>'+esc(x.label)+'</b><span>Currently '+esc(was)+'.'+(x.reason?' Reason on file: '+esc(x.reason)+'.':'')+'</span></div></label>';}).join('');
        document.getElementById('reactErr').hidden=true;
        nf.hidden=true;rf.hidden=false;ov.hidden=false;rf.querySelector('.tu-btn:not(.ghost)').focus();}});});
      nf.querySelectorAll('input[name=nov_type]').forEach(function(r){r.addEventListener('change',mode);});
      document.getElementById('novDriverOn').addEventListener('change',drvMode);
      ov.querySelectorAll('.tu-close').forEach(function(b){b.addEventListener('click',close);});
      ov.addEventListener('click',function(e){if(e.target===ov){close();}});
      document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!ov.hidden){close();}});
      nf.addEventListener('keydown',function(e){if(e.key==='Enter'&&e.target.tagName!=='TEXTAREA'&&e.target.tagName!=='BUTTON'){e.preventDefault();}});
      nf.addEventListener('submit',function(e){var t=nf.querySelector('input[name=nov_type]:checked').value,u=document.getElementById('novUntil').value;
       if(!document.getElementById('novTruck').checked&&!drvOn()){e.preventDefault();document.getElementById('novTgtErr').hidden=false;return;}
       document.getElementById('novTgtErr').hidden=true;
       if(t==='SUSPENDED'&&(!u||u<={!! json_encode($tuToday) !!})){e.preventDefault();document.getElementById('novErr').hidden=false;document.getElementById('novUntil').focus();return;}
       var tg=[];if(document.getElementById('novTruck').checked){tg.push('this truck');}if(drvOn()){var so=document.getElementById('novDriver');tg.push('driver '+so.options[so.selectedIndex].text.trim());}
       if(!confirm(t==='BANNED'?'Ban '+tg.join(' and ')+'? It stays banned until someone reactivates it.':'Suspend '+tg.join(' and ')+' until '+u+'?')){e.preventDefault();}});
      rf.addEventListener('submit',function(e){if(!rf.querySelector('input[name="lift[]"]:checked')){e.preventDefault();document.getElementById('reactErr').hidden=false;return;}if(!confirm('Reactivate the selected item(s) now? They will be allowed to load again.')){e.preventDefault();}});
     })();
     </script>
     @endif
     @endif
     </div>
    @else<?php $trucks = lt_trucks_load(); $sq = lt_plate($_GET['q'] ?? '');
        $edit = (string)($_GET['edit'] ?? '');
        $show = (string)($_GET['show'] ?? ''); $isNew = !empty($_GET['new']); ?>@if (($edit !== '' && $canManage) || ($edit === '' && $isNew && $canAddTruck))<?php $tr = $edit !== '' ? ($trucks[$edit] ?? null) : null; ?><?php if ($edit !== '' && !$tr) { echo '<div class="lt-msg err">Truck not found.</div>'; }
            else { $tr = $tr ?: ['plate' => '', 'account' => '', 'hauler' => '', 'hauler_address' => '', 'driver' => '', 'n' => 7, 'caps' => array_fill(1, 12, 0), 'status' => 'ACTIVE', 'seals' => '', 'expiry' => '', 'or_expiry' => '', 'or_file' => null, 'cr_expiry' => '', 'cr_file' => null, 'cal_expiry' => '', 'cal_file' => null]; ?>
     <h3>{!! $edit !== '' ? 'EDIT TRUCK' : 'ADD TRUCK' !!}</h3>
     <form method="post" enctype="multipart/form-data" id="ltTruckForm"><input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="truck_save"><input type="hidden" name="orig" value="{{ $edit }}">
      <div class="lt-grid">
       <div><label>Plate Number <span class="ltq" style="color:#b91c1c">*</span></label><input name="plate" value="{{ $tr['plate'] }}" required maxlength="15" placeholder="Plate number"></div>
       <div><label>Account Name <span class="ltq" style="color:#b91c1c">*</span></label><input name="account" value="{{ $tr['account'] }}" required maxlength="80" placeholder="Account name"></div>
       <div><label>Hauler Name <span class="ltq" style="color:#b91c1c">*</span></label><input name="hauler" value="{{ $tr['hauler'] }}" required maxlength="80" placeholder="Hauler name"></div>
       <div><label>Hauler Address <span style="color:#b91c1c">*</span></label><input name="hauler_address" value="{{ $tr['hauler_address'] ?? '' }}" required maxlength="150" placeholder="Hauler address"></div>
       <div class="lt-driver-list" style="grid-column:1/-1"><label>Driver Name(s) <span class="ltq" style="color:#b91c1c">*</span></label><div id="ltDriverFields"><div class="lt-driver-row"><input name="driver[]" value="{{ $tr['driver'] }}" maxlength="80" placeholder="Driver name" required><input type="hidden" name="driver_orig[]" value="{{ $edit }}"></div>@if ($edit !== '')@foreach ($trucks as $dk5 => $dx5)@if ($dk5 !== $edit && lt_plate($dx5['plate']) === lt_plate($tr['plate']))<div class="lt-driver-row" style="display:flex;gap:8px;align-items:center;margin-top:8px;flex-wrap:wrap"><input name="driver[]" value="{{ $dx5['driver'] }}" maxlength="80" placeholder="Driver name" style="width:280px;max-width:100%;min-width:0;flex:0 1 280px"><input type="hidden" name="driver_orig[]" value="{{ $dk5 }}"><button type="button" class="lt-btn r" onclick="this.closest('.lt-driver-row').remove()">REMOVE</button></div>@endif @endforeach @endif</div><button type="button" class="lt-btn g" id="ltAddDriver">+ ADD DRIVER</button><small style="display:block;color:#64748b;margin-top:5px">Add every driver who may use this plate number. Driver names can change while the truck plate stays the same. Select the actual driver when creating each loading ticket.</small></div>
       <div><label>Seals <span class="ltq" style="color:#b91c1c">*</span></label><input name="seals" value="{{ $tr['seals'] }}" inputmode="numeric" maxlength="6" required placeholder="Seals"></div>
       <div><label>Number of Compartments <span class="ltq" style="color:#b91c1c">*</span></label><select name="n" id="tn"><?php for ($i = 1; $i <= 12; $i++) { echo '<option' . ($i === (int)$tr['n'] ? ' selected' : '') . '>' . $i . '</option>'; } ?></select></div>
       <div><label>Status</label><select name="status"><option{!! $tr['status'] === 'ACTIVE' ? ' selected' : '' !!}>ACTIVE</option><option{!! $tr['status'] === 'INACTIVE' ? ' selected' : '' !!}>INACTIVE</option></select></div>
      </div><h4>Compartment capacities (liters) <span class="ltq" style="color:#b91c1c">*</span></h4><div class="lt-grid">
      <?php for ($i = 1; $i <= 12; $i++) { echo '<div><label>Compartment ' . $i . ' <span class="ltq" style="color:#b91c1c">*</span></label><input type="number" min="0" max="100000" step="1" class="tc" data-i="' . $i . '" name="cap[' . $i . ']" required placeholder="Liters" value="' . ($tr['caps'][$i] > 0 ? (int)$tr['caps'][$i] : '') . '"></div>'; } ?>
      </div><p>Total volume: <b id="tsum">0</b> L</p>
      <style>.lt-docs{display:grid;gap:12px;margin:6px 0 16px}.lt-doc{border:1px solid #dbe3dd;border-radius:8px;padding:14px 16px;background:#fff}.lt-doc small{display:block;margin-top:6px;color:#64748b;font-size:12px;font-weight:normal}.lt-doc small label{display:inline;font-size:12px;font-weight:normal;margin-left:8px}.lt-doc small label input{display:inline-block;width:auto;padding:0;margin-right:3px}.lt-doc input[type=file]{padding:6px}</style>
      <h4>Certificates and documents</h4>
      <div class="lt-docs">
      @foreach (LT_TRUCK_DOCS as $dk => $dl)
       <?php $dRef = $tr[$dk . '_file'] ?? null; ?>
       <div class="lt-doc lt-grid">
        <div><label>{{ $dl }} expiry date</label><?php $dxVal = (string)($tr[$dk . '_expiry'] ?? ''); $dxToday = lt_now()->format('Y-m-d'); $dxMin = (new DateTime($dxToday))->modify('+1 day')->format('Y-m-d'); ?><input type="date" name="{{ $dk }}_expiry" value="{{ $dxVal }}" data-orig="{{ $dxVal }}"{!! ($dxVal === '' || $dxVal > $dxToday) ? ' min="' . $dxMin . '"' : '' !!} onchange="if(this.value&&this.value<='{{ $dxToday }}'&&this.value!==this.dataset.orig){alert('Expiry date must be later than today.');this.value=this.dataset.orig||'';}"></div>
        <div><label>{{ $dk === 'cal' ? 'Calibration' : strtoupper($dk) }} file upload</label><input type="file" name="{{ $dk }}_file" class="lt-docfile" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
         @if ($dRef)<small>Current file: <a target="_blank" href="{{ $self }}?view=truckdoc&key={{ urlencode($edit) }}&doc={{ $dk }}&inline=1">{{ $dRef['name'] }}</a><label><input type="checkbox" name="remove_{{ $dk }}_file" value="1"> Remove</label></small>@else<small>No file uploaded</small>@endif
        </div>
       </div>
      @endforeach
      </div>
      <button class="lt-btn" id="ltSaveBtn">SAVE</button> <a class="lt-btn g" href="{{ $self }}?tab=trucks">CANCEL</a></form>
     <script>(function(){var list=document.getElementById('ltDriverFields'),add=document.getElementById('ltAddDriver');if(list&&add){add.addEventListener('click',function(){var row=document.createElement('div');row.className='lt-driver-row';row.style.cssText='display:flex;gap:8px;align-items:center;margin-top:8px;flex-wrap:wrap';var input=document.createElement('input');input.name='driver[]';input.maxLength=80;input.placeholder='Additional driver name (optional)';input.style.cssText='width:280px;max-width:100%;min-width:0;flex:0 1 280px';var rm=document.createElement('button');rm.type='button';rm.className='lt-btn r';rm.textContent='REMOVE';rm.addEventListener('click',function(){row.remove()});var ho=document.createElement('input');ho.type='hidden';ho.name='driver_orig[]';ho.value='';row.appendChild(input);row.appendChild(ho);row.appendChild(rm);list.appendChild(row);input.focus()})}var b=document.getElementById('ltSaveBtn');if(!b||!b.form){return;}var t=0;function reset(){clearTimeout(t);b.classList.remove('is-loading');b.disabled=false;b.textContent='SAVE';}b.form.addEventListener('submit',function(){setTimeout(function(){b.classList.add('is-loading');b.textContent='SAVING...';b.disabled=true;},0);t=setTimeout(reset,15000);});window.addEventListener('pageshow',reset);})();</script>
     <script>(function(){var n=document.getElementById('tn'),c=document.querySelectorAll('.tc');function u(){var s=0,k=parseInt(n.value,10);c.forEach(function(e){var on=parseInt(e.getAttribute('data-i'),10)<=k;e.disabled=!on;e.required=on;var q=e.parentNode.querySelector('.ltq');if(q){q.style.visibility=on?'visible':'hidden';}if(on){s+=parseInt(e.value,10)||0;}});document.getElementById('tsum').textContent=s.toLocaleString('en-US');}n.addEventListener('change',u);c.forEach(function(e){e.addEventListener('input',u);});u();})();</script>
     <script>(function(){var f=document.getElementById('ltTruckForm');if(!f){return;}
function lbl(e){var l=e.closest('div')&&e.closest('div').querySelector('label');var t=l?l.textContent.replace('*','').replace(/\s+/g,' ').trim():'This field';if(e.name.indexOf('driver')===0){t='Driver Name';}return t;}
f.querySelectorAll('input[required]').forEach(function(e){e.addEventListener('invalid',function(){e.setCustomValidity(lbl(e)+' is required.');});e.addEventListener('input',function(){e.setCustomValidity('');});});
f.addEventListener('input',function(e){if(e.target&&e.target.name&&e.target.name.indexOf('driver')===0){e.target.setCustomValidity('');}});
f.querySelectorAll('.lt-docfile').forEach(function(e){e.addEventListener('change',function(){if(e.files[0]&&e.files[0].size>5242880){alert('The file must be 5 MB or smaller.');e.value='';}});});})();</script>
     <?php } ?>@elseif ($show !== '' && isset($trucks[$show]))<?php $tr = $trucks[$show]; $tkPlateDrivers = []; foreach ($trucks as $tx5) { if (lt_plate($tx5['plate']) === lt_plate($tr['plate']) && trim((string)$tx5['driver']) !== '') { $tkPlateDrivers[] = (string)$tx5['driver']; } } ?>
     <div class="lt-truck-heading">
      <span class="lt-truck-avatar" aria-hidden="true"><svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v10H3z"/><path d="M14 10h4l3 3v4h-7z"/><circle cx="7.5" cy="18" r="1.8"/><circle cx="17.5" cy="18" r="1.8"/></svg></span>
      <div><h3>TRUCK {{ $tr['plate'] }}</h3><p class="lt-truck-subtitle">Vehicle profile and loading activity</p></div>
     </div>
     @if ($canManage)<form method="post" style="display:inline-block;margin:0 0 12px" onsubmit="return confirm('Are you sure? {!! $tkRows ? 'This truck has history and will be set to INACTIVE instead of deleting history.' : 'The truck will be permanently removed.' !!}');"><input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="truck_delete"><input type="hidden" name="truck_key" value="{{ $tr['key'] }}"><button class="lt-btn r">DELETE / DEACTIVATE TRUCK</button></form>@endif
     <div class="lt-truck-facts">
      <div class="lt-truck-fact"><span>Account</span><b>{{ $tr['account'] }}</b></div>
      <div class="lt-truck-fact"><span>Hauler</span><b>{{ $tr['hauler'] }}</b></div>
      <div class="lt-truck-fact"><span>Hauler Address</span><b>{{ ($tr['hauler_address'] ?? '') !== '' ? $tr['hauler_address'] : '-' }}</b></div>
      <div class="lt-truck-fact"><span>{{ count($tkPlateDrivers) > 1 ? 'Drivers' : 'Driver' }}</span><b>{!! implode('<br>', array_map('h', $tkPlateDrivers)) !!}</b></div>
      <div class="lt-truck-fact"><span>Seal Count</span><b>{{ $tr['seals'] !== '' ? $tr['seals'] : '-' }}</b></div>
      <div class="lt-truck-fact"><span>Truck Status</span><b><span class="lt-status-pill" style="{!! $tr['status'] === 'ACTIVE' ? 'background:#dcfce7;color:#166534' : 'background:#fee2e2;color:#991b1b' !!}">{{ $tr['status'] }}</span></b></div>
      <div class="lt-truck-fact"><span>Compartments</span><b>{!! (int)$tr['n'] !!}</b></div>
      @foreach (LT_TRUCK_DOCS as $dk => $dl)
       <?php $dRef = $tr[$dk . '_file'] ?? null; $dExp = $tr[$dk . '_expiry'] ?? ''; ?>
       <div class="lt-truck-fact"><span>{{ $dl }}</span><b>{{ $dExp !== '' ? date('M d, Y', strtotime($dExp)) : 'No expiry date' }}@if ($dRef) &middot; <a target="_blank" href="{{ $self }}?view=truckdoc&key={{ urlencode($tr['key']) }}&doc={{ $dk }}&inline=1">View file</a>@endif</b></div>
      @endforeach
     </div>
     <table class="lt-t"><tr><th>Compartment</th><?php foreach (lt_active($tr) as $i => $c) { echo '<td>' . $i . '</td>'; } ?></tr>
     <tr><th>Capacity (L)</th><?php foreach (lt_active($tr) as $c) { echo '<td>' . h(number_format($c)) . '</td>'; } ?></tr></table>
     <p>Total volume: <b>{{ number_format(array_sum(lt_active($tr))) }} L</b></p>
     <?php $tkPlate = lt_plate($tr['plate']); $tkDriver = lt_text($tr['driver'], 80); $tkRows = [];
        $sumP = ['R95' => 0, 'R91' => 0, 'ADO' => 0]; $sumAll = 0;
        foreach (lt_tickets_load() as $tx) {
            if (lt_plate($tx['plate'] ?? '') !== $tkPlate) { continue; }
            $tkRows[] = $tx;
            foreach (['R95', 'R91', 'ADO'] as $pc) { $sumP[$pc] += (int)($tx['totals'][$pc] ?? 0); }
            $sumAll += (int)($tx['totals']['total'] ?? 0);
        }
        usort($tkRows, function ($a, $b) { return strcmp((string)($b['created_at'] ?? $b['date'] ?? ''), (string)($a['created_at'] ?? $a['date'] ?? '')); });
        $tkFirst = $tkRows ? (string)($tkRows[count($tkRows) - 1]['date'] ?? '') : ''; $tkLast = $tkRows ? (string)($tkRows[0]['date'] ?? '') : '';
        $pName = ['R95' => 'R95', 'R91' => 'R91', 'ADO' => 'Biodiesel']; ?>
     <style>.ov-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin:12px 0}.ov-cards div{background:#f2f6f1;border:1px solid #cfd9cc;border-radius:8px;padding:10px;text-align:center}.ov-cards b{display:block;font-size:22px;color:#143d24}.ov-cards span{font-size:12px;color:#555;text-transform:uppercase;letter-spacing:.05em}</style>
     <h3 style="margin-top:20px">OVERALL VIEW / SUMMARY</h3>
     <div class="ov-cards">
      <div><b>{!! count($tkRows) !!}</b><span>Loading tickets</span></div>
      <div><b>{{ number_format($sumAll) }} L</b><span>Total quantity loaded</span></div>
      <?php foreach ($sumP as $pc => $pv) { echo '<div><b>' . h(number_format($pv)) . ' L</b><span>' . h($pName[$pc]) . '</span></div>'; } ?>
     </div>
     <div class="lt-history-title"><h4>Loading Ticket History</h4><span class="lt-truck-subtitle">Latest activity and saved loading records</span></div>
     <div id="ovWrap" style="overflow-x:auto"><table class="lt-t" id="ovTable"><tr><th>Ticket No.</th><th>Date</th><th>Time</th><th>Products loaded</th><th>Total (L)</th><th>Seals</th><th>Authority</th><th>Status</th><th>Actions</th></tr>
     @foreach ($tkRows as $tx)<?php $parts = []; foreach (['R95', 'R91', 'ADO'] as $pc) { $pv = (int)($tx['totals'][$pc] ?? 0); if ($pv > 0) { $parts[] = $pName[$pc] . ' ' . number_format($pv) . ' L'; } }
        $tm = ''; $ca = (string)($tx['created_at'] ?? ''); if (strlen($ca) > 10) { try { $tm = (new DateTime($ca, new DateTimeZone(LT_TZ)))->format('h:i A'); } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } $tm = ''; } }
        $sl = trim((string)($tx['seals_qty'] ?? '')); if ($sl !== '' && (($tx['seals_start'] ?? '') !== '' || ($tx['seals_end'] ?? '') !== '')) { $sl .= ' (' . ($tx['seals_start'] ?? '') . ' - ' . ($tx['seals_end'] ?? '') . ')'; } ?>
      <tr data-no="{!! (int)$tx['no'] !!}"><td>#{!! (int)$tx['no'] !!}</td><td>{{ $tx['date'] ?? '' }}</td><td>{{ $tm }}</td><td>{{ implode(' · ', $parts) }}</td><td>{{ number_format((int)($tx['totals']['total'] ?? 0)) }}</td><td>{{ $sl !== '' ? $sl : '-' }}</td><td>{{ (string)($tx['authority_control_no'] ?? $tx['authority'] ?? '') ?: '-' }}</td><td>{{ strtoupper((string)($tx['status'] ?? 'COMPLETED')) }}</td>
       <td class="lt-actions"><a class="lt-btn g" target="_blank" href="{{ $self }}?view=ticket&amp;no={!! (int)$tx['no'] !!}">VIEW</a>
       @if ($canManage)<form method="post" style="display:inline-block;margin:0" onsubmit="return confirm('Are you sure you want to delete this record? Loading Ticket #{!! (int)$tx['no'] !!} will be removed and its tank deduction restored.');"><input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="ticket_delete"><input type="hidden" name="ticket_no" value="{!! (int)$tx['no'] !!}"><input type="hidden" name="return_truck" value="{{ $tr['key'] }}"><button class="lt-btn r">DELETE</button></form>@endif</td></tr>
     @endforeach<?php if (!$tkRows) { echo '<tr><td colspan="9" class="lt-empty">No loading tickets recorded for this truck yet.</td></tr>'; } ?></table></div>
     <p style="margin-top:14px"><a class="lt-btn g" href="{{ $self }}?tab=trucks">BACK</a>
     </p>
     @else
     <div class="lt-row"><form method="get" class="lt-search-form" id="ltSearchForm" role="search"><input type="hidden" name="tab" value="trucks">
      <label class="lt-search"><svg class="lt-search-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21"/></svg>
       <input name="q" id="ltSearchQ" type="search" placeholder="Search Plate, Driver or Hauler" aria-label="Search Plate, Driver or Hauler" value="{{ $sq }}" maxlength="100" autocomplete="off" autocapitalize="characters" spellcheck="false"></label>
      <button class="lt-btn" id="ltSearchGo">SEARCH</button>
      <button type="button" class="lt-btn g" id="ltClear" data-active="{!! $sq !== '' ? '1' : '0' !!}" data-href="{{ $self }}?tab=trucks"{!! $sq === '' ? ' hidden' : '' !!}>&times; CLEAR</button></form>
      <?php if ($canAddTruck) { echo '<a class="lt-btn" href="' . h($self) . '?tab=trucks&new=1">ADD TRUCK</a>'; } ?></div><br>
     <div id="ltResults" class="lt-results{!! $sq !== '' ? ' lt-rise' : '' !!}" style="overflow-x:auto"><table class="lt-t"><tr><th>#</th><th>Plate Number</th><th>Account</th><th>Hauler</th><th>Driver</th><th>Compartments</th><th>Seals</th><th class="lt-total-volume">Total Volume</th><th>Status</th><th>Actions</th></tr>
     <?php $cnt = 0; $tkGroups = []; foreach ($trucks as $tx4) { $tkGroups[lt_plate($tx4['plate'])][] = $tx4; } ?>@foreach ($tkGroups as $tkPk => $tkRowsG)<?php
    $tr = $tkRowsG[0]; $tkDrv = []; $tkAct = null;
    foreach ($tkRowsG as $tx4) { if (!isset($tkDrv[$tx4['key']])) { $tkDrv[$tx4['key']] = (string)$tx4['driver']; } if ($tkAct === null && $tx4['status'] === 'ACTIVE') { $tkAct = $tx4; } }
    $tkStatus = $tkAct ? 'ACTIVE' : (string)$tr['status'];
    if ($sq !== '') {
    $q = trim($sq);

    $plate  = (string)($tr['plate'] ?? '');
    $hauler = (string)($tr['hauler'] ?? '');
    $driver = implode(' ', $tkDrv);

    $plateCompact = str_replace(' ', '', $plate);
    $qCompact      = str_replace(' ', '', $q);

    $found =
        stripos($plate, $q) !== false ||
        stripos($plateCompact, $qCompact) !== false ||
        stripos($hauler, $q) !== false ||
        stripos($driver, $q) !== false;

    if (!$found) {
        continue;
    }
} $cnt++; ?>
      <tr><td>#{{ $cnt }}</td><td>{{ $tr['plate'] }}{!! lt_expiry_badge($tr) !!}</td><td>{{ $tr['account'] }}</td><td>{{ $tr['hauler'] }}</td><td>{!! implode('<br>', array_map('h', array_filter($tkDrv, function ($d) { return $d !== ''; }))) !!}</td><td>{{ $tr['n'] }}</td><td>{{ trim((string)($tr['seals'] ?? '')) !== '' ? $tr['seals'] : '-' }}</td>
       <td class="lt-total-volume">{{ number_format(array_sum(lt_active($tr)), 0, '.', ',') . ' L' }}</td><td>{{ $tkStatus }}</td>
       <td class="lt-actions">
        <a class="lt-btn g"
   href="{{ $self }}?tab=trucks&show={!! urlencode($tr['key']) !!}">
    VIEW
</a>
       @if ($canManage)
        <a class="lt-btn"
   href="{{ $self }}?tab=trucks&edit={!! urlencode($tr['key']) !!}">
    EDIT
</a>
        <form method="post" style="display:inline-block;margin:0;" onsubmit="return confirm('Are you sure you want to delete this truck?');">
         <input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="truck_delete"><input type="hidden"
       name="truck_key"
       value="{{ $tr['key'] }}">
         <button class="lt-btn r">DELETE</button></form>
       @endif</td></tr>
     @endforeach<?php if ($cnt === 0) { echo '<tr><td colspan="10" class="lt-empty"><span role="status">NO TRUCK FOUND</span></td></tr>'; } ?></table></div>
<script>
(function () {
    var f = document.getElementById('ltSearchForm'); if (!f) { return; }
    var i = document.getElementById('ltSearchQ'), go = document.getElementById('ltSearchGo'), cl = document.getElementById('ltClear'), r = document.getElementById('ltResults');
    var active = cl.getAttribute('data-active') === '1', label = go.textContent, tm = 0;
    function ss(k, v) { try { if (v === null) { sessionStorage.removeItem(k); } else { sessionStorage.setItem(k, v); } } catch (e) {} }
    function sg(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } }
    function sync() {                                   /* CLEAR is visible while a search term exists */
        var has = i.value.trim() !== '';
        if ((has || active) && cl.hidden) { cl.hidden = false; cl.classList.remove('lt-pop'); void cl.offsetWidth; cl.classList.add('lt-pop'); }
        else if (!has && !active) { cl.hidden = true; }
    }
    function reset() { clearTimeout(tm); go.classList.remove('is-loading'); go.disabled = false; go.textContent = label; }
    i.addEventListener('input', sync);
    f.addEventListener('submit', function () {          /* normal GET submit (Enter or SEARCH) is untouched; only the button state changes */
        ss('lt_anim', '1');
        setTimeout(function () { go.classList.add('is-loading'); go.textContent = 'SEARCHING...'; go.disabled = true; }, 0);
        tm = setTimeout(reset, 15000);                  /* safety: never stay stuck */
    });
    cl.addEventListener('click', function () {
        i.value = '';
        if (active) {                                   /* restore the full truck list */
            ss('lt_anim', '1'); if (r) { r.classList.add('lt-out'); }
            setTimeout(function () { window.location.href = cl.getAttribute('data-href'); }, 120);
        } else { sync(); i.focus(); }
    });
    window.addEventListener('pageshow', function () { reset(); if (r) { r.classList.remove('lt-out'); } });
    if (sg('lt_anim') === '1') { ss('lt_anim', null); if (r && !r.classList.contains('lt-rise')) { r.classList.add('lt-rise'); } }
})();
</script>
     @endif
    @endif
    </div></div>
@endsection