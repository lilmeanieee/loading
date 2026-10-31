<!doctype html><html><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">

<!-- FAVICON -->
<link rel="icon" type="image/webp" href="assets/logo1.webp">
<link rel="shortcut icon" type="image/webp" href="assets/logo1.webp">

<title>{{ $pfTitle }} - {{ APP_NAME }}</title>
<style>
*{box-sizing:border-box}input,select,button,textarea{font-family:inherit}body{margin:0;font-family:Bahnschrift,'Bahnschrift Light','Segoe UI',Arial,sans-serif;background:#f2f4f1;color:#222}
.app{display:flex;min-height:100vh}
/* ===== Sidebar (Modern Enterprise Green) - every rule is scoped to .side / .side-overlay ===== */
.side{--sb-bg:#101411;--sb-surface:#151A16;--sb-hover:#1C2820;--sb-text:#F4F7F4;--sb-muted:#A4AEA6;--sb-head:#7F9486;--sb-line:rgba(255,255,255,.10);--sb-green:#43B978;--sb-active:rgba(67,185,120,.12);--sb-active-line:rgba(67,185,120,.45);--sb-glow:rgba(67,185,120,.14);
width:256px;flex-shrink:0;position:sticky;top:0;height:100vh;display:flex;flex-direction:column;overflow:hidden;background:var(--sb-bg);color:var(--sb-text);border-right:1px solid var(--sb-line);z-index:50;transition:width .27s cubic-bezier(.4,0,.2,1)}
.side-brand{display:flex;align-items:center;justify-content:center;position:relative;padding:14px 10px 10px;min-height:84px;background:var(--sb-surface);border-bottom:1px solid var(--sb-line)}
.side-brand img{display:block;width:64px;height:auto;transition:width .27s cubic-bezier(.4,0,.2,1)}
.side-collapse{position:absolute;top:8px;right:8px;width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;padding:0;border:1px solid transparent;border-radius:8px;background:transparent;color:var(--sb-muted);cursor:pointer;transition:background-color .18s ease,color .18s ease}
.side-collapse:hover{background:var(--sb-hover);color:var(--sb-green)}
.side-collapse svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;transition:transform .27s ease}
.side-nav{flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;padding:6px 10px 12px;scrollbar-width:thin;scrollbar-color:rgba(255,255,255,.14) transparent}
.side-h{display:flex;align-items:center;gap:10px;margin:16px 8px 5px;font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--sb-head);white-space:nowrap}
.side-h::after{content:"";flex:1;height:1px;background:var(--sb-line)}
.side-grp:first-child .side-h{margin-top:10px}
.side-h span{transition:opacity .2s ease}
.side-link{position:relative;display:flex;align-items:center;gap:12px;min-height:42px;margin:2px 0;padding:0 17px;border:1px solid transparent;border-radius:9px;background:transparent;color:var(--sb-muted);font-size:14px;line-height:1.2;text-decoration:none;overflow:hidden;transition:background-color .18s ease,color .18s ease,border-color .18s ease,box-shadow .18s ease}
.side-link::before{content:"";position:absolute;left:-1px;top:50%;width:3px;height:22px;margin-top:-11px;border-radius:0 3px 3px 0;background:var(--sb-green);transform:scaleY(0);opacity:0;transition:transform .2s ease,opacity .2s ease}
.side-ico{flex:0 0 18px;width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;color:#86918A;transition:transform .18s ease,color .18s ease}
.side-label{flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;transition:opacity .2s ease}
.side-link:hover{background:var(--sb-hover);color:var(--sb-text);box-shadow:0 1px 6px var(--sb-glow)}
.side-link:hover .side-ico{color:var(--sb-green);transform:translateX(2px)}
.side-link.on{background:var(--sb-active);border-color:var(--sb-active-line);color:var(--sb-text);font-weight:600}
.side-link.on::before{transform:scaleY(1);opacity:1}
.side-link.on .side-ico{color:var(--sb-green)}
.side-link.on:hover .side-ico{transform:none}
.side-link:focus-visible,.side-collapse:focus-visible{outline:2px solid var(--sb-green);outline-offset:-2px}
.side .auth-badge{margin-left:auto;flex:0 0 auto;font-weight:700}
.side-foot{padding:10px;background:var(--sb-surface);border-top:1px solid var(--sb-line)}
.side-user{display:flex;align-items:center;gap:12px;min-height:46px;padding:0 0 0 11px;overflow:hidden}
.side-avatar{flex:0 0 34px;width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:var(--sb-active);border:1px solid var(--sb-active-line);color:var(--sb-green);font-size:14px;font-weight:700}
.side-who{min-width:0;line-height:1.25;transition:opacity .2s ease}
.side-who b{display:block;font-size:13px;color:var(--sb-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.side-who small{display:block;font-size:11px;color:var(--sb-muted);letter-spacing:.04em}
.side-foot form{margin:4px 0 0}
.side-foot button.side-link{width:100%;cursor:pointer;font:inherit;font-size:14px;text-align:left}
.side-overlay{display:none}
.pf-menu-btn{display:none;align-items:center;justify-content:center;width:40px;height:38px;padding:0;border-radius:9px;background:#fff;border:1px solid #d3dbd4;color:#143d24;cursor:pointer}
.pf-menu-btn svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}
.pf-tb-title{display:flex;align-items:center;gap:10px;min-width:0}
@media(min-width:801px){
.app.is-collapsed .side{width:76px}
.app.is-collapsed .side-brand img{width:36px}
.app.is-collapsed .side-collapse{top:auto;bottom:-1px;right:auto;position:static;margin:0}
.app.is-collapsed .side-brand{flex-direction:column;gap:6px;padding:12px 10px 8px;min-height:84px}
.app.is-collapsed .side-collapse svg{transform:rotate(180deg)}
.app.is-collapsed .side-label,.app.is-collapsed .side-who{opacity:0}
.app.is-collapsed .side-h span{width:0;overflow:hidden;opacity:0}
.app.is-collapsed .side-h{margin-left:14px;margin-right:14px;gap:0}
.app.is-collapsed .side-link .auth-badge{position:absolute;top:4px;right:6px;margin:0;min-width:16px;padding:0 4px;font-size:10px;line-height:16px}
}
.main{flex:1;padding:18px;min-width:0}.msg{padding:10px 12px;margin:0 0 12px;border-radius:4px}.msg.ok{background:#e3f4e6;border:1px solid #9c9}.msg.err{background:#fde5e5;border:1px solid #d99}
.card{background:#fff;border:1px solid #ddd;border-radius:6px;padding:16px;margin-bottom:16px}.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:16px}
.cards .card{margin:0;text-align:center}.cards b{display:block;font-size:28px;color:#143d24}
table.t{width:100%;border-collapse:collapse}.t th,.t td{border:1px solid #ccc;padding:6px 8px;text-align:left}.t th{background:#eef2ec}
.btn{display:inline-block;padding:8px 16px;border:0;border-radius:4px;background:#1f4d2e;color:#fff;cursor:pointer;text-decoration:none;font-size:14px}.btn.g{background:#666}.auth-badge{display:inline-block;min-width:20px;padding:1px 6px;margin-left:6px;border-radius:10px;background:#d32f2f;color:#fff;font-size:12px;font-weight:bold;text-align:center;line-height:18px}.btn.r{background:#a33}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px}.grid label{display:block;font-size:12px;font-weight:bold;margin-bottom:3px}.grid input,.grid select{width:100%;padding:7px}
@media(max-width:800px){
.side{position:fixed;left:0;top:0;bottom:0;height:100vh;height:100dvh;width:min(84vw,280px);transform:translateX(-100%);visibility:hidden;transition:transform .26s cubic-bezier(.4,0,.2,1),visibility 0s linear .26s;box-shadow:none}
.side-collapse{display:none}
.app.nav-open .side{transform:none;visibility:visible;transition:transform .26s cubic-bezier(.4,0,.2,1),visibility 0s;box-shadow:6px 0 24px rgba(0,0,0,.35)}
.side-overlay{display:block;position:fixed;inset:0;z-index:40;background:rgba(8,12,9,.55);opacity:0;pointer-events:none;transition:opacity .26s ease}
.app.nav-open .side-overlay{opacity:1;pointer-events:auto}
.side-link{min-height:46px}
.pf-menu-btn{display:inline-flex}
body.pf-nav-lock{overflow:hidden}
.main{padding:12px;overflow-x:hidden}.card{padding:12px}.grid{grid-template-columns:1fr}.t{font-size:12px}.t th,.t td{padding:5px}.main table{display:block;max-width:100%;overflow-x:auto}.btn{min-height:38px}.pf-topbar{position:relative}}
@media(prefers-reduced-motion:reduce){.side,.side *,.side::before,.side-overlay{transition:none!important}.side-link:hover .side-ico{transform:none}}
/* ===== Light Ocean Glassmorphism + Botanical Emerald accents ===== */
.side{
 --sb-bg:rgba(232,249,247,.82);--sb-surface:rgba(255,255,255,.48);--sb-hover:rgba(65,184,145,.13);
 --sb-text:#173d3a;--sb-muted:#547875;--sb-head:#648e87;--sb-line:rgba(58,132,124,.16);
 --sb-green:#168b62;--sb-active:rgba(48,177,126,.13);--sb-active-line:rgba(33,157,107,.28);--sb-glow:rgba(59,180,144,.12);
 position:sticky;top:0;align-self:flex-start;height:100vh;height:100dvh;isolation:isolate;overflow:hidden;
 background:linear-gradient(155deg,rgba(244,255,253,.96) 0%,rgba(220,246,242,.92) 42%,rgba(211,239,234,.94) 100%);
 color:var(--sb-text);border-right:1px solid rgba(91,164,153,.22);
 box-shadow:10px 0 35px rgba(35,103,96,.08),inset -1px 0 rgba(255,255,255,.8);
 -webkit-backdrop-filter:blur(24px) saturate(135%);backdrop-filter:blur(24px) saturate(135%);
}
.side::before,.side::after{content:"";position:absolute;z-index:-1;pointer-events:none;border-radius:50%;filter:blur(2px)}
.side::before{width:245px;height:245px;top:110px;left:-135px;background:radial-gradient(circle,rgba(111,218,208,.25),rgba(111,218,208,0) 72%)}
.side::after{width:220px;height:260px;right:-150px;bottom:70px;background:radial-gradient(ellipse,rgba(116,201,143,.19),rgba(116,201,143,0) 72%)}
.side-brand{position:relative;background:linear-gradient(135deg,rgba(255,255,255,.72),rgba(228,249,244,.32));border-bottom:1px solid rgba(74,151,139,.17)}
.side-brand::after{content:"";position:absolute;right:17px;bottom:13px;width:23px;height:12px;border-radius:100% 0 100% 0;background:linear-gradient(135deg,#7ecb91,#218e66);opacity:.24;transform:rotate(-34deg);pointer-events:none}
.side-brand img{filter:drop-shadow(0 4px 10px rgba(43,111,94,.12))}
.side-collapse{border-color:rgba(69,145,132,.13);background:rgba(255,255,255,.36);color:#4f8178}
.side-collapse:hover{background:rgba(255,255,255,.8);color:#13885f;box-shadow:0 4px 14px rgba(45,142,113,.12)}
.side-collapse:focus-visible{outline-color:#168b62}
.side-nav{position:relative;padding:9px 10px 14px;scrollbar-color:rgba(59,151,127,.3) transparent}
.side-h{
    color:#000000 !important;
    font-weight:700 !important;
    letter-spacing:.14em;
    font-size:11px;
}
.side-h::after{background:linear-gradient(90deg,rgba(70,155,134,.22),rgba(70,155,134,.035))}
.side-link{min-height:43px;margin:3px 0;padding:0 14px;border-radius:12px;color:var(--sb-muted);border-color:transparent;transition:background .24s ease,color .24s ease,border-color .24s ease,box-shadow .24s ease,transform .24s ease}
.side-link::before{left:0;width:3px;background:linear-gradient(180deg,#69c98b,#168b62);box-shadow:0 0 10px rgba(36,155,103,.18)}
.side-ico{color:#69958b}
.side-link:hover{background:linear-gradient(105deg,rgba(255,255,255,.78),rgba(192,235,224,.36));border-color:rgba(85,165,143,.16);box-shadow:inset 0 1px rgba(255,255,255,.9),0 5px 16px rgba(44,120,102,.07);transform:translateX(2px)}
.side-link.on{background:linear-gradient(105deg,rgba(255,255,255,.82),rgba(182,233,212,.52));border-color:rgba(44,153,108,.24);color:#174c3d;box-shadow:inset 0 1px rgba(255,255,255,.9),0 5px 16px rgba(44,120,102,.06)}
.side-link.on .side-ico,.side-link:hover .side-ico{color:#168b62}
.side-link:focus-visible{outline:2px solid #168b62;outline-offset:-2px}
.side-foot{position:relative;background:linear-gradient(145deg,rgba(255,255,255,.66),rgba(224,246,240,.44));border-top:1px solid rgba(74,151,139,.18);padding:12px 10px 10px}
.side-user{padding:7px 8px;margin-bottom:5px;border:1px solid rgba(87,158,140,.15);border-radius:13px;background:rgba(255,255,255,.48);box-shadow:inset 0 1px rgba(255,255,255,.85)}
.side-avatar{background:linear-gradient(145deg,rgba(135,213,159,.32),rgba(89,188,161,.17));border-color:rgba(42,151,104,.25);color:#18764f;box-shadow:0 0 15px rgba(68,173,127,.07)}
.side-who b{color:#214c43}.side-who small{color:#62857c}
.side-foot button.side-link{border:1px solid rgba(87,158,140,.12);border-radius:11px}
.side-foot button.side-link:hover{background:rgba(255,231,231,.66);border-color:rgba(207,113,113,.2)}
.side-foot button.side-link:hover .side-ico{color:#b85b5b}
.side .auth-badge{box-shadow:0 2px 7px rgba(163,35,35,.14)}
@media(max-width:800px){.app.nav-open .side{box-shadow:12px 0 36px rgba(27,87,77,.18)}}
@media(prefers-reduced-motion:reduce){.side-link{transition:none!important}.side-link:hover{transform:none}}
/* ===== Leaf-Green Liquid Glass Sidebar Animation ===== */
.side{
 --sb-bg:rgba(205,231,194,.90);
 --sb-surface:rgba(222,241,213,.72);
 --sb-hover:rgba(91,164,70,.20);
 --sb-text:#183c22;
 --sb-muted:#42694a;
 --sb-head:#47764d;
 --sb-line:rgba(53,112,49,.23);
 --sb-green:#469b3b;
 --sb-active:rgba(94,177,69,.24);
 --sb-active-line:rgba(64,143,52,.46);
 --sb-glow:rgba(74,153,58,.19);
 background:linear-gradient(145deg,rgba(224,243,215,.97) 0%,rgba(202,229,190,.96) 46%,rgba(184,216,169,.96) 100%);
 border-right:1px solid rgba(83,155,69,.25);
 box-shadow:10px 0 38px rgba(35,83,31,.15),inset -1px 0 rgba(255,255,255,.72);
 -webkit-backdrop-filter:blur(26px) saturate(145%);
 backdrop-filter:blur(26px) saturate(145%);
 transition:width .48s cubic-bezier(.22,1,.36,1),transform .38s cubic-bezier(.22,1,.36,1),box-shadow .35s ease;
}
.side::before{
 width:290px;height:310px;top:95px;left:-155px;
 background:radial-gradient(ellipse,rgba(137,224,99,.34) 0%,rgba(137,224,99,.12) 38%,transparent 72%);
 animation:pfLeafLiquidA 11s ease-in-out infinite alternate;
}
.side::after{
 width:270px;height:310px;right:-165px;bottom:55px;
 background:radial-gradient(ellipse,rgba(66,177,87,.24) 0%,rgba(164,226,123,.13) 42%,transparent 73%);
 animation:pfLeafLiquidB 13s ease-in-out infinite alternate;
}
@keyframes pfLeafLiquidA{0%{transform:translate3d(0,0,0) scale(1) rotate(0deg)}50%{transform:translate3d(28px,32px,0) scale(1.12) rotate(12deg)}100%{transform:translate3d(10px,68px,0) scale(.94) rotate(-8deg)}}
@keyframes pfLeafLiquidB{0%{transform:translate3d(0,0,0) scale(1) rotate(0deg)}55%{transform:translate3d(-26px,-30px,0) scale(1.13) rotate(-10deg)}100%{transform:translate3d(-8px,-62px,0) scale(.96) rotate(9deg)}}
.side-brand{background:linear-gradient(135deg,rgba(236,249,229,.88),rgba(190,224,177,.66));border-bottom-color:rgba(78,145,65,.20)}
.side-brand::after{background:linear-gradient(135deg,#b1ef7a,#45a943);opacity:.55;filter:drop-shadow(0 0 8px rgba(88,185,71,.3));animation:pfLeafBreathe 4s ease-in-out infinite}
@keyframes pfLeafBreathe{0%,100%{transform:rotate(-34deg) scale(1);opacity:.38}50%{transform:rotate(-24deg) scale(1.16);opacity:.72}}
.side-collapse{border-color:rgba(85,150,69,.22);background:rgba(255,255,255,.48);color:#427746;transition:background .28s ease,color .28s ease,box-shadow .32s ease,transform .32s cubic-bezier(.22,1,.36,1)}
.side-collapse:hover{background:rgba(255,255,255,.92);color:#328c36;box-shadow:0 5px 18px rgba(72,156,54,.20);transform:scale(1.06)}
.side-collapse svg{transition:transform .48s cubic-bezier(.22,1,.36,1)}
.side-nav{scrollbar-color:rgba(87,164,68,.38) transparent}
.side-h{color:#3f7946!important}
.side-h::after{background:linear-gradient(90deg,rgba(79,157,61,.30),rgba(79,157,61,.035))}
.side-link{color:#527457;border-color:transparent;transition:background .34s ease,color .30s ease,border-color .34s ease,box-shadow .38s ease,transform .38s cubic-bezier(.22,1,.36,1)}
.side-link::before{background:linear-gradient(180deg,#b0ef78,#42a83d);box-shadow:0 0 14px rgba(76,178,55,.32);transition:transform .38s cubic-bezier(.22,1,.36,1),opacity .28s ease}
.side-ico{color:#6b9b65;transition:transform .38s cubic-bezier(.22,1,.36,1),color .28s ease}
.side-link:hover{background:linear-gradient(110deg,rgba(255,255,255,.84),rgba(183,235,158,.48));border-color:rgba(83,163,66,.24);box-shadow:inset 0 1px rgba(255,255,255,.95),0 7px 20px rgba(66,132,49,.12);transform:translateX(3px)}
.side-link:hover .side-ico{color:#389c3e;transform:translateX(3px) rotate(-3deg)}
.side-link.on{background:linear-gradient(110deg,rgba(255,255,255,.88),rgba(151,210,128,.70));border-color:rgba(76,158,59,.38);color:#245b2b;box-shadow:inset 0 1px rgba(255,255,255,.95),0 6px 20px rgba(67,142,49,.13)}
.side-link.on .side-ico,.side-link:hover .side-ico{color:#389c3e}
.side-foot{background:linear-gradient(145deg,rgba(255,255,255,.76),rgba(218,245,204,.58));border-top-color:rgba(78,145,65,.21)}
.side-user{border-color:rgba(82,155,66,.22);background:rgba(255,255,255,.58);box-shadow:inset 0 1px rgba(255,255,255,.95),0 4px 14px rgba(71,137,54,.05)}
.side-avatar{background:linear-gradient(145deg,rgba(177,235,133,.58),rgba(98,194,90,.24));border-color:rgba(67,155,58,.34);color:#327d35;box-shadow:0 0 18px rgba(88,185,71,.12)}
.side-who b{color:#285332}.side-who small{color:#5b825b}
.side-foot button.side-link:hover{background:rgba(255,235,230,.76);border-color:rgba(207,113,113,.25)}
@media(min-width:801px){.app.is-collapsed .side{width:76px}.app.is-collapsed .side-label,.app.is-collapsed .side-who{transition:opacity .18s ease}.app.is-collapsed .side-link{justify-content:flex-start}.app.is-collapsed .side-link:hover{transform:translateX(1px)}}
@media(max-width:800px){.side{transition:transform .38s cubic-bezier(.22,1,.36,1),visibility 0s linear .38s,box-shadow .35s ease}.app.nav-open .side{transition:transform .38s cubic-bezier(.22,1,.36,1),visibility 0s,box-shadow .35s ease}}
@media(prefers-reduced-motion:reduce){.side::before,.side::after,.side-brand::after{animation:none!important}.side,.side *,.side::before,.side::after,.side-overlay{transition:none!important}.side-link:hover,.side-collapse:hover{transform:none!important}}
/* ===== Fixed sidebar fix: the glass theme above had overridden position:sticky with position:relative (sidebar scrolled away) and also overrode the mobile off-canvas position:fixed. Restore both; content scrolls independently. ===== */
@media(min-width:801px){.app{align-items:flex-start}.side{position:sticky;top:0;align-self:flex-start;height:100vh;height:100dvh}.main{flex:1 1 0;min-width:0;max-width:100%}}
@media(max-width:800px){.side{position:fixed;top:0;left:0;bottom:0;align-self:auto;height:100vh;height:100dvh;width:min(84vw,280px)}.main{width:100%;min-width:0;max-width:100%}}
.side-view{margin:0 0 8px;padding:8px 10px 10px;border:1px solid rgba(82,155,66,.22);border-radius:12px;background:rgba(255,255,255,.58);box-shadow:inset 0 1px rgba(255,255,255,.95)}
.side-view.is-viewing{border-color:#d9a441;background:rgba(255,246,214,.82)}
.side-view-l{display:block;margin:0 0 5px;font-size:10.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#3f7946}
.side-view.is-viewing .side-view-l{color:#8a5a00}
.side-view-sel{display:block;width:100%;padding:8px 10px;border:1px solid rgba(76,158,59,.38);border-radius:9px;background:#fff;color:#245b2b;font:600 13px/1.2 system-ui,'Segoe UI',Arial,sans-serif;cursor:pointer}
.side-view-sel:focus{outline:2px solid rgba(76,158,59,.45);outline-offset:1px}
@media(min-width:801px){.app.is-collapsed .side-view{display:none}}
</style>@include('layouts.dialogs')</head><body><div class="app"><script>try{if(localStorage.getItem('pfSideCollapsed')==='1')document.querySelector('.app').classList.add('is-collapsed')}catch(e){}</script><aside class="side" id="pfSide" aria-label="Main navigation">
<div class="side-leaf-drift" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
<div class="side-brand"><img src="assets/logo.webp" alt="PA FUEL 118" width="64" height="82"><button type="button" class="side-collapse" id="pfCollapse" aria-label="Collapse sidebar" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg></button></div>
<nav class="side-nav" aria-label="Primary">
@foreach ($pfNavGroups as $gName => $gItems)
<div class="side-grp" role="group" aria-label="{{ $gName }}"><div class="side-h"><span>{{ $gName }}</span></div>
@foreach ($gItems as $l)
<?php $isTmr = strpos((string)$l[1], 'tmr.php#') === 0; $on = ($l[0] === $pfActive) && !$isTmr; ?>
<a class="side-link{{ $on ? ' on' : '' }}" href="{{ $l[1] }}"{!! $isTmr ? ' data-tmrnav="' . e(substr((string)$l[1], 8)) . '"' : '' !!}{!! $on ? ' aria-current="page"' : '' !!}>{!! $pfSvg($l[0]) !!}<span class="side-label">{{ $l[2] }}</span>{!! ($l[0] === 'authority_admin' ? '<span class="auth-badge" id="authBadge"' . ((int)$l[3] > 0 ? '' : ' style="display:none"') . '>' . (int)$l[3] . '</span>' : '') . ($l[0] === 'users' && (int)($l[3] ?? 0) > 0 ? '<span class="auth-badge" id="regBadge">' . (int)$l[3] . '</span>' : '') . ($l[0] === 'messages' ? '<span class="auth-badge" id="pfSidebarMessageBadge"' . ($pfUnreadMessages > 0 ? '' : ' style="display:none"') . '>' . ($pfUnreadMessages > 99 ? '99+' : $pfUnreadMessages) . '</span>' : '') !!}</a>
@endforeach
</div>
@endforeach

</nav>
<div class="side-foot"><div class="side-user"><span class="side-avatar" aria-hidden="true">{{ $pfUInit }}</span><span class="side-who"><b>{{ $pfUName }}</b><small>{{ $pfURole }}</small></span></div>
@if (!empty($pfViewAs))
<form method="post" action="switch_role.php" class="side-view{{ $pfViewAs['current'] !== 'developer' ? ' is-viewing' : '' }}" id="pfViewAsForm"><input type="hidden" name="csrf" value="{{ app_csrf() }}"><label for="pfViewAs" class="side-view-l">Viewing as</label><select name="view_as" id="pfViewAs" class="side-view-sel" onchange="this.form.submit()">@foreach ($pfViewAs['options'] as $roleKey => $roleLabel)<option value="{{ $roleKey }}"{!! $roleKey === $pfViewAs['current'] ? ' selected' : '' !!}>{{ $roleLabel }}</option>@endforeach</select></form>
@endif
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="{{ app_csrf() }}"><button type="submit" class="side-link">{!! $pfSvg('logout') !!}<span class="side-label">Logout</span></button></form></div></aside><div class="side-overlay" id="pfOverlay" aria-hidden="true"></div><main class="main">
<div class="pf-topbar"><span class="pf-tb-title"><button type="button" class="pf-menu-btn" id="pfMenuBtn" aria-label="Open navigation" aria-controls="pfSide" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><span>{{ $pfTitle }}</span></span><div class="pf-message-wrap"><button type="button" class="pf-message-link" id="pfMessageToggle" aria-label="Open message notifications" title="Messages" aria-expanded="false">✉@if ($pfUnreadMessages>0)<b id="pfMessageBadge">{!! $pfUnreadMessages>99?'99+':$pfUnreadMessages !!}</b>@endif</button><div class="pf-message-pop" id="pfMessagePop" hidden><div class="pf-pop-head">Messages <span class="auth-badge" id="pfPopCount"{!! $pfUnreadMessages>0?'':' style="display:none"' !!}>{!! $pfUnreadMessages>99?'99+':$pfUnreadMessages !!}</span></div><div id="pfPopItems">{!! pf_unread_popup_items($pfDb ?? null, (string)($_SESSION['user_id'] ?? '')) !!}</div><a class="pf-pop-open" href="messages.php">Open messages</a></div></div></div>
<style>.pf-topbar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:-4px 0 14px;padding:0 0 10px;border-bottom:1px solid #d9dfd9;font-size:15px;font-weight:700;color:#143d24}.pf-message-wrap{position:relative}.pf-message-link{position:relative;display:inline-flex;align-items:center;justify-content:center;width:40px;height:38px;border-radius:9px;background:#fff;border:1px solid #d3dbd4;color:#143d24;text-decoration:none;font-size:21px;box-shadow:0 1px 3px #0000000d;cursor:pointer}.pf-message-link b{position:absolute;right:-5px;top:-5px;min-width:18px;height:18px;padding:0 4px;border-radius:12px;background:#c62828;color:#fff;font:700 11px/18px Arial;text-align:center}.pf-message-pop{position:absolute;right:0;top:45px;width:min(340px,calc(100vw - 28px));background:#fff;border:1px solid #d3dbd4;border-radius:10px;box-shadow:0 10px 30px #0002;z-index:10000;color:#222;font-size:13px;overflow:hidden}.pf-pop-head{padding:12px 14px;font-weight:700;background:#f4f6f3;border-bottom:1px solid #e2e6e1}.pf-pop-item{display:block;padding:10px 14px;color:#222;text-decoration:none;border-bottom:1px solid #eee}.pf-pop-item:hover,.pf-pop-open:hover{background:#f4f8f3}.pf-pop-item strong,.pf-pop-item span,.pf-pop-item small{display:block}.pf-pop-item span{margin-top:3px;overflow-wrap:anywhere}.pf-pop-item small{margin-top:4px;color:#777}.pf-pop-empty{padding:14px;color:#666}.pf-pop-open{display:block;padding:11px 14px;color:#17472a;font-weight:700;text-decoration:none}.pf-message-pop[hidden]{display:none!important}@media(max-width:800px){.main{padding:12px}.pf-topbar{margin-top:0}} </style>
<script>window.pfSetUnread=function(n,html){n=Math.max(0,Number(n)||0);var t=document.getElementById('pfMessageToggle'),b=document.getElementById('pfMessageBadge'),c=document.getElementById('pfPopCount'),it=document.getElementById('pfPopItems'),s=document.getElementById('pfSidebarMessageBadge'),v=n>99?'99+':String(n);if(t){if(n>0){if(!b){b=document.createElement('b');b.id='pfMessageBadge';t.appendChild(b);}b.textContent=v;}else if(b&&b.parentNode){b.parentNode.removeChild(b);}}if(s){s.textContent=v;s.style.display=n>0?'inline-block':'none';}if(c){c.textContent=v;c.style.display=n>0?'':'none';}if(it&&typeof html==='string')it.innerHTML=html;};</script>
<script>(function(){var b=document.getElementById('pfMessageToggle'),p=document.getElementById('pfMessagePop');if(!b||!p)return;b.addEventListener('click',function(e){e.stopPropagation();p.hidden=!p.hidden;b.setAttribute('aria-expanded',p.hidden?'false':'true');});document.addEventListener('click',function(e){if(!p.contains(e.target)&&e.target!==b){p.hidden=true;b.setAttribute('aria-expanded','false');}});document.addEventListener('keydown',function(e){if(e.key==='Escape'){p.hidden=true;b.setAttribute('aria-expanded','false');}});})();</script>
<script>(function(){var app=document.querySelector('.app'),side=document.getElementById('pfSide');if(!app||!side)return;var btn=document.getElementById('pfMenuBtn'),ov=document.getElementById('pfOverlay'),col=document.getElementById('pfCollapse'),mq=window.matchMedia('(max-width:800px)'),open=false;
function setOpen(o,restore){if(o===open)return;open=o;app.classList.toggle('nav-open',o);document.body.classList.toggle('pf-nav-lock',o);if(btn)btn.setAttribute('aria-expanded',o?'true':'false');if(o){var f=side.querySelector('.side-link.on')||side.querySelector('.side-link');if(f)f.focus();}else if(restore&&btn){btn.focus();}}
function tips(){var c=app.classList.contains('is-collapsed');if(col){col.setAttribute('aria-pressed',c?'true':'false');col.setAttribute('aria-label',c?'Expand sidebar':'Collapse sidebar');}side.querySelectorAll('.side-link').forEach(function(a){var l=a.querySelector('.side-label');if(c&&l)a.setAttribute('title',l.textContent);else a.removeAttribute('title');});}
if(btn)btn.addEventListener('click',function(){setOpen(!open,true);});
if(ov)ov.addEventListener('click',function(){setOpen(false,true);});
side.addEventListener('click',function(e){if(e.target.closest&&e.target.closest('a.side-link')&&mq.matches)setOpen(false,false);});
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&open)setOpen(false,true);});
var onMq=function(){if(!mq.matches)setOpen(false,false);};if(mq.addEventListener)mq.addEventListener('change',onMq);else if(mq.addListener)mq.addListener(onMq);
if(col)col.addEventListener('click',function(){app.classList.toggle('is-collapsed');try{localStorage.setItem('pfSideCollapsed',app.classList.contains('is-collapsed')?'1':'0');}catch(e){}tips();});
tips();})();</script>

@yield('content')

<script>
/* Global live Authority notification for Admin.  The page itself never needs a manual refresh. */
(function(){
  var isAdmin = {!! app_is_admin() ? 'true' : 'false' !!};
  if (!isAdmin) return;
  var last = null, baseTitle = document.title;
  var badge = document.getElementById('authBadge');
  var toast = document.createElement('div');
  toast.style.cssText='position:fixed;right:20px;bottom:20px;z-index:9999;display:none;background:#143d24;color:#fff;padding:14px 18px;border-radius:8px;border-left:5px solid #d32f2f;box-shadow:0 8px 30px rgba(0,0,0,.25);font:14px Segoe UI,Arial,sans-serif;max-width:340px';
  document.body.appendChild(toast);
  function poll(){
    fetch('live_status.php?_='+Date.now(),{credentials:'same-origin',cache:'no-store'})
      .then(function(r){return r.ok?r.json():null;}).then(function(d){
        if(!d||!d.ok) return;
        var n=Number(d.pending_authority||0);
        if(badge){
          badge.textContent=n;
          badge.style.display=n>0?'inline-block':'none';
        }
        document.title = (n>0?'('+n+') ':'')+baseTitle.replace(/^\(\d+\)\s*/,'');
        if(last!==null && n>last){
          toast.innerHTML='<span style="display:inline-block;min-width:20px;padding:0 6px;border-radius:10px;background:#d32f2f;text-align:center;font-weight:700">'+n+'</span> <b>Authority to Load</b><br>Please review new Authority submission.<br><a href="authority_requests.php" style="color:#d9b76a;font-weight:700;text-decoration:underline">Review now</a>';
          toast.style.display='block';
          setTimeout(function(){toast.style.display='none';},10000);
          try{ if('Notification' in window && Notification.permission==='granted') new Notification('PA FUEL 118 - Authority to Load', {body:'Please review new Authority submission.'}); }catch(e){}
          if(/authority_requests\.php$/.test(location.pathname) && !/[?&]id=/.test(location.search)) { setTimeout(function(){location.reload();},1500); }
        }
        last=n;
      }).catch(function(){});
  }
  poll(); setInterval(poll,4000);
})();
</script>
@if (!empty($_SESSION['user_id']))
<script>
/* Keep a short-lived heartbeat so User Management can show who is actually online. */
(function(){
  var busy=false,active=false;
  /* real user activity (not background polling) keeps the 1-hour inactivity window alive on the server */
  ['mousemove','mousedown','keydown','scroll','touchstart','click'].forEach(function(ev){document.addEventListener(ev,function(){active=true;},{passive:true,capture:true});});
  function heartbeat(){
    if(busy) return;
    busy=true;
    var wasActive=active; active=false;
    var page=(location.pathname.split('/').pop() || 'dashboard.php').slice(0,120);
    fetch('user_presence.php',{method:'POST',credentials:'same-origin',cache:'no-store',keepalive:true,headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:'page='+encodeURIComponent(page)+(wasActive?'&active=1':'')})
      .then(function(r){if(r.status===401){location.href='login.php?expired=1';}})
      .catch(function(){})
      .then(function(){busy=false;});
  }
  heartbeat();
  setInterval(heartbeat,20000);
  document.addEventListener('visibilitychange',function(){if(!document.hidden){active=true;heartbeat();}});
})();
</script>
<script>
/* Live unread-message badge on every page except messages.php (that page polls for itself). */
(function(){
  if(!window.pfSetUnread||/messages\.php$/.test(location.pathname)) return;
  var busy=false,g='';
  function go(){
    if(document.hidden||busy) return; busy=true;
    fetch('messages.php?unread=1&g='+encodeURIComponent(g)+'&_='+Date.now(),{credentials:'same-origin',cache:'no-store',headers:{'X-Requested-With':'fetch'}})
      .then(function(r){if(r.redirected||!r.ok) throw 0; return r.json();})
      .then(function(d){if(d&&d.ok){g=d.g||g; window.pfSetUnread(d.unread,d.pop);}})
      .catch(function(){})
      .then(function(){busy=false;});
  }
  setInterval(go,15000);
  document.addEventListener('visibilitychange',function(){if(!document.hidden) go();});
})();
</script>
@endif
</main></div></body></html>