<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="shortcut icon" type="image/webp" href="assets/logo1.webp">
<title>Login - {{ APP_NAME }}</title>
<style>
:root{
  --g-900:#0b2415;
  --g-800:#143d24;
  --g-700:#1c5232;
  --g-600:#2a6b42;
  --g-500:#3b8558;
  --gold:#d9a72b;
  --ink:#16261c;
  --muted:#5f6f65;
  --line:#d5ddd8;
  --bg-soft:#f3f6f4;
  --ease-out:cubic-bezier(.22,.9,.3,1);
}
*{box-sizing:border-box}
html,body{height:100%}
input,button{font-family:inherit}
body{
  margin:0;min-height:100vh;overflow-x:hidden;position:relative;
  display:flex;align-items:center;justify-content:center;padding:24px 12px;
  font-family:Barlow,Bahnschrift,'Segoe UI',Roboto,Arial,sans-serif;
  color:var(--ink);
  background:
    radial-gradient(1100px 620px at 12% 8%,rgba(59,133,88,.42),transparent 60%),
    radial-gradient(900px 560px at 92% 92%,rgba(217,167,43,.14),transparent 62%),
    radial-gradient(700px 500px at 85% 10%,rgba(42,107,66,.35),transparent 60%),
    linear-gradient(155deg,#0b2415 0%,#143d24 48%,#0e2f1c 100%);
}

/* ---------- Background decoration (CSS/SVG only) ---------- */
.bg{position:fixed;inset:0;z-index:0;pointer-events:none;overflow:hidden}
.bg .rings{
  position:absolute;width:1200px;height:1200px;left:-380px;top:-420px;border-radius:50%;
  background:repeating-radial-gradient(circle at center,transparent 0,transparent 46px,rgba(255,255,255,.035) 47px,rgba(255,255,255,.035) 48px);
  animation:drift 90s linear infinite;
}
.bg .rings.two{left:auto;right:-460px;top:auto;bottom:-520px;width:1300px;height:1300px;animation-duration:120s;animation-direction:reverse}
.bg .glow{
  position:absolute;left:50%;top:46%;width:720px;height:720px;transform:translate(-50%,-50%);
  background:radial-gradient(circle,rgba(255,255,255,.10),transparent 65%);border-radius:50%;
}
.bg svg.wave{position:absolute;left:-5%;width:110%;bottom:0;height:46vh;min-height:260px}
.bg svg.wave path{animation:sway 18s ease-in-out infinite alternate}
.bg svg.wave path:nth-child(2){animation-duration:24s}
.bg svg.wave path:nth-child(3){animation-duration:30s}
@keyframes drift{to{transform:rotate(360deg)}}
@keyframes sway{from{transform:translateX(-1.5%)}to{transform:translateX(1.5%)}}

/* Floating particles: transform + opacity only, small fixed count */
.bg .dots{position:absolute;inset:0}
.bg .dots i{
  position:absolute;left:var(--x);bottom:-12px;width:var(--s);height:var(--s);border-radius:50%;
  background:rgba(255,255,255,.55);opacity:0;
  animation:floatUp var(--t) linear var(--d) infinite;
  will-change:transform,opacity;
}
.bg .dots i:nth-child(3n){background:rgba(217,167,43,.7)}
@keyframes floatUp{
  0%{transform:translate3d(0,0,0);opacity:0}
  12%{opacity:.28}
  85%{opacity:.18}
  100%{transform:translate3d(var(--dx,20px),-105vh,0);opacity:0}
}


/* ---------- Fuel station illustration ---------- */
.bg .scene{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center bottom}
.bg::after{content:"";position:absolute;inset:0;background:radial-gradient(ellipse at center,rgba(6,16,12,.55),transparent 62%)}
.bg .dots i{background:rgba(46,204,113,.7)}
.bg .dots i:nth-child(3n){background:rgba(31,169,113,.75)}
@media (max-width:700px){.bg .scene{object-position:60% bottom}}

/* ---------- Card ---------- */
.card{
  position:relative;z-index:1;width:100%;max-width:430px;
  background:rgba(255,255,255,.97);
  border:1px solid rgba(255,255,255,.55);
  border-radius:18px;
  box-shadow:0 30px 70px -20px rgba(0,0,0,.55),0 8px 24px rgba(0,0,0,.25);
  padding:0 34px 22px;overflow:hidden;
  animation:cardIn .6s var(--ease-out) backwards;
  transition:filter .3s ease,box-shadow .3s ease;
}
.card:hover{box-shadow:0 34px 76px -20px rgba(0,0,0,.6),0 10px 26px rgba(0,0,0,.26)}
.card.has-error{animation:cardIn .6s var(--ease-out) backwards,cardShake .45s ease-in-out .65s}
@keyframes cardIn{
  from{opacity:0;transform:translateY(18px) scale(.97)}
  to{opacity:1;transform:translateY(0) scale(1)}
}
@keyframes cardShake{
  0%,100%{transform:translateX(0)}
  20%{transform:translateX(-5px)}
  40%{transform:translateX(4px)}
  60%{transform:translateX(-3px)}
  80%{transform:translateX(2px)}
}
.card::before{
  content:"";display:block;height:5px;margin:0 -34px 26px;
  background:linear-gradient(90deg,var(--g-800),var(--g-500) 55%,var(--gold));
}
.status{
  position:absolute;top:16px;right:16px;display:inline-flex;align-items:center;gap:6px;
  font-size:10px;letter-spacing:.12em;font-weight:700;color:var(--g-700);
  background:var(--bg-soft);border:1px solid var(--line);border-radius:999px;padding:4px 9px;
}
.status svg{width:8px;height:8px;fill:var(--g-500)}

.brand{text-align:center;margin-bottom:22px}
.brand img{
  width:96px;max-width:38vw;height:auto;display:block;margin:6px auto 12px;
  filter:drop-shadow(0 0 10px rgba(59,133,88,.35));
  animation:logoIn .7s var(--ease-out) .12s backwards,logoGlow 4.5s ease-in-out 1.2s 2;
}
@keyframes logoGlow{50%{filter:drop-shadow(0 0 16px rgba(59,133,88,.5))}}
@keyframes logoIn{
  from{opacity:0;transform:scale(.88);filter:drop-shadow(0 0 0 rgba(59,133,88,0))}
  to{opacity:1;transform:scale(1);filter:drop-shadow(0 0 10px rgba(59,133,88,.35))}
}
.brand .name{font-family:Oswald,Bahnschrift,'Arial Narrow',sans-serif;margin:0;font-size:30px;line-height:1;letter-spacing:.14em;font-weight:800;color:var(--g-800);animation:riseIn .55s var(--ease-out) .32s backwards}
.brand .title{margin:8px 0 0;font-size:13px;letter-spacing:.24em;font-weight:700;color:var(--ink);animation:riseIn .55s var(--ease-out) .42s backwards}
.brand .rule{width:44px;height:3px;border-radius:3px;background:var(--gold);margin:12px auto 10px;animation:ruleIn .5s var(--ease-out) .52s backwards}
.brand .sub{margin:0;font-size:14px;color:var(--muted);letter-spacing:.04em}
@keyframes riseIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
@keyframes ruleIn{from{opacity:0;transform:scaleX(.3)}to{opacity:1;transform:scaleX(1)}}

/* ---------- Alert ---------- */
.err{
  display:flex;align-items:flex-start;gap:10px;background:#fdecec;border:1px solid #e3a3a3;color:#8a1f1f;
  border-radius:10px;padding:11px 13px;margin-bottom:16px;font-size:14px;line-height:1.35;
  animation:errIn .4s ease-out .55s backwards;
}
@keyframes errIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}
.err svg{flex:0 0 20px;width:20px;height:20px;margin-top:1px}

/* ---------- Fields ---------- */
.field{margin-bottom:14px;animation:riseIn .5s var(--ease-out) backwards}
.field:nth-of-type(1){animation-delay:.5s}
.field:nth-of-type(2){animation-delay:.58s}
.field label{display:block;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--g-800);margin-bottom:6px}
.control{position:relative}
.control .ico{
  position:absolute;left:14px;top:50%;transform:translateY(-50%);width:20px;height:20px;
  stroke:var(--muted);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;pointer-events:none;transition:stroke .2s;
}
.control input{
  width:100%;height:50px;padding:0 14px 0 45px;font-size:16px;color:var(--ink);background:#fff;
  border:1.5px solid var(--line);border-radius:12px;outline:none;
  transition:border-color .2s,box-shadow .2s,background .2s;
}
.control input::placeholder{color:#8a978f}
.control input:hover{border-color:#b5c2ba}
.control input:focus{border-color:var(--g-500);box-shadow:0 0 0 4px rgba(59,133,88,.20),0 0 14px rgba(59,133,88,.18)}
.control:focus-within .ico{stroke:var(--g-500)}
.control.has-toggle input{padding-right:92px}
.toggle{
  position:absolute;right:6px;top:50%;transform:translateY(-50%);height:38px;min-width:44px;padding:0 10px;
  display:inline-flex;align-items:center;gap:6px;background:transparent;border:0;border-radius:8px;
  color:var(--g-700);font-size:13px;font-weight:700;cursor:pointer;transition:background .2s;
}
.toggle:hover{background:var(--bg-soft)}
.toggle svg{width:19px;height:19px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.toggle .off{display:none}
.toggle[aria-pressed="true"] .on{display:none}
.toggle[aria-pressed="true"] .off{display:inline}
.toggle:focus-visible,.check input:focus-visible+.box,.btn:focus-visible{outline:3px solid var(--gold);outline-offset:2px}

.check{display:inline-flex;align-items:center;gap:9px;margin:2px 0 18px;font-size:14px;color:var(--muted);cursor:pointer;user-select:none}
.check input{position:absolute;opacity:0;width:1px;height:1px}
.check .box{
  width:18px;height:18px;border:1.5px solid #9fb0a6;border-radius:5px;background:#fff;
  display:inline-flex;align-items:center;justify-content:center;transition:all .15s;
}
.check .box svg{width:12px;height:12px;stroke:#fff;fill:none;stroke-width:3;stroke-linecap:round;stroke-linejoin:round;opacity:0}
.check input:checked+.box{background:var(--g-800);border-color:var(--g-800)}
.check input:checked+.box svg{opacity:1}

/* ---------- Button ---------- */
.btn{
  position:relative;overflow:hidden;
  display:flex;align-items:center;justify-content:center;gap:10px;
  width:100%;height:52px;border:0;border-radius:12px;cursor:pointer;
  background:linear-gradient(180deg,var(--g-700),var(--g-800));background-color:#143d24;
  color:#fff;font-size:15px;font-weight:800;letter-spacing:.2em;
  box-shadow:0 8px 18px -6px rgba(20,61,36,.65);
  transition:transform .15s,box-shadow .15s,filter .15s;
}
.btn::after{
  content:"";position:absolute;top:0;left:-70%;width:45%;height:100%;
  background:linear-gradient(105deg,transparent,rgba(255,255,255,.28),transparent);
  transform:skewX(-20deg) translateX(0);opacity:0;pointer-events:none;
}
.btn:hover:not(:disabled)::after{opacity:1;animation:shine .7s ease-out}
@keyframes shine{from{transform:skewX(-20deg) translateX(0)}to{transform:skewX(-20deg) translateX(420%)}}
.btn:hover{transform:translateY(-2px);box-shadow:0 14px 24px -8px rgba(20,61,36,.7);filter:brightness(1.08)}
.btn:active{transform:translateY(1px) scale(.99);box-shadow:0 3px 8px -4px rgba(20,61,36,.7);filter:brightness(.96)}
.btn:disabled{cursor:not-allowed;opacity:.85;transform:none;box-shadow:none;filter:none}
.btn .spin{
  display:none;width:16px;height:16px;border-radius:50%;
  border:2.5px solid rgba(255,255,255,.35);border-top-color:#fff;
  animation:spin .7s linear infinite;
}
.btn.loading .spin{display:inline-block}
@keyframes spin{to{transform:rotate(360deg)}}

/* ---------- Notice + footer ---------- */
.notice{margin-top:20px;padding-top:16px;border-top:1px solid #e6ece8;text-align:center}
.notice .row{display:inline-flex;align-items:center;gap:7px;font-size:12px;font-weight:800;letter-spacing:.16em;color:var(--g-800)}
.notice .row svg{width:16px;height:16px;stroke:var(--gold);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.notice p{margin:5px 0 0;font-size:12px;color:var(--muted)}
.foot{margin-top:16px;text-align:center;font-size:11px;letter-spacing:.1em;color:#8a978f;line-height:1.6}

/* ---------- Responsive ---------- */
@media (max-width:520px){
  body{padding:14px 0}
  .card{width:93%;padding:0 20px 18px;border-radius:16px}
  .card::before{margin:0 -20px 22px}
  .brand .name{font-size:26px}
  .brand .title{font-size:12px;letter-spacing:.18em}
  .status{top:12px;right:12px}
}
@media (max-height:640px){
  .brand img{width:70px;margin-bottom:8px}
  .brand{margin-bottom:14px}
}
@media (prefers-reduced-motion:reduce){
  .bg .rings,.bg svg.wave path{animation:none}
  .bg .dots{display:none}
  *,*::before,*::after{animation:none !important;transition:none !important}
  .btn .spin{border-top-color:#fff}
}

/* ---------- Request-an-account link ---------- */
.signup{margin:16px 0 0;text-align:center;font-size:14px;color:var(--muted)}
.signup a{display:inline-block;padding:2px 3px;font-weight:700;color:var(--g-700);text-decoration:underline;text-underline-offset:3px;border-radius:5px;transition:color .2s}
.signup a:hover{color:var(--g-900)}
.signup a:focus-visible{outline:3px solid var(--gold);outline-offset:2px}

/* ---------- Network status + Forgot link ---------- */
.status.off{color:#8a4b00;background:#fff4e0;border-color:#e8c98a}
.status.off svg{fill:#c0392b}
.forgot{margin:-6px 0 8px;text-align:right}
.forgot button{background:none;border:0;padding:4px 3px;font-size:13px;font-weight:700;color:var(--g-600);cursor:pointer;border-radius:5px;transition:color .2s}
.forgot button:hover{color:var(--g-700);text-decoration:underline}
.forgot button:focus-visible{outline:3px solid var(--gold);outline-offset:2px}

/* ---------- Forgot Password modal ---------- */
body.modal-open #loginForm{filter:brightness(.7);pointer-events:none}
.mask{position:fixed;inset:0;z-index:20;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(6,20,11,.62);animation:maskIn .25s ease-out}
.mask[hidden]{display:none}
.mask.closing{animation:maskOut .22s ease-in forwards}
@keyframes maskIn{from{opacity:0}to{opacity:1}}
@keyframes maskOut{to{opacity:0}}
.dlg{position:relative;width:100%;max-width:400px;max-height:calc(100vh - 32px);max-height:calc(100dvh - 32px);overflow-y:auto;background:#fff;border-radius:16px;
  box-shadow:0 30px 70px -20px rgba(0,0,0,.6),0 8px 24px rgba(0,0,0,.3);outline:none;animation:dlgIn .3s var(--ease-out)}
.mask.closing .dlg{animation:dlgOut .22s ease-in forwards}
@keyframes dlgIn{from{opacity:0;transform:translateY(10px) scale(.96)}to{opacity:1;transform:none}}
@keyframes dlgOut{from{opacity:1;transform:none}to{opacity:0;transform:scale(.98)}}
.dlg::before{content:"";display:block;height:5px;background:linear-gradient(90deg,var(--g-800),var(--g-500) 55%,var(--gold))}
.dlg-body{padding:24px 28px 22px;text-align:center}
.dlg section[hidden]{display:none}
.rp-title{margin:0 0 10px;font-size:17px;letter-spacing:.14em;font-weight:800;color:var(--g-800)}
.rp-text{margin:0 0 18px;font-size:14px;line-height:1.5;color:var(--muted)}
.rp-msg{margin:0 0 14px;padding:10px 12px;border-radius:10px;font-size:13px;line-height:1.4;background:#fdecec;border:1px solid #e3a3a3;color:#8a1f1f;text-align:left;animation:errIn .3s ease-out}
.rp-msg[hidden]{display:none}
.rp-actions{display:grid;gap:8px;margin-top:6px}
.btn-link{height:40px;background:none;border:0;border-radius:8px;color:var(--g-700);font-size:13px;font-weight:800;letter-spacing:.14em;cursor:pointer;transition:background .2s}
.btn-link:hover:not(:disabled){background:var(--bg-soft)}
.btn-link:disabled{opacity:.5;cursor:not-allowed}
.btn-link:focus-visible,.rp-input:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
.rp-field{text-align:left;margin-bottom:12px}
.rp-field label{display:block;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--g-800);margin-bottom:6px}
.rp-input{width:100%;height:48px;padding:0 14px;font-size:16px;color:var(--ink);background:#fff;border:1.5px solid var(--line);border-radius:12px;outline:none;transition:border-color .2s,box-shadow .2s}
.rp-input:focus{border-color:var(--g-500);box-shadow:0 0 0 4px rgba(59,133,88,.20),0 0 14px rgba(59,133,88,.18)}
.rp-input.code{height:56px;text-align:center;font-size:28px;font-weight:800;letter-spacing:.5em;padding-left:.5em}
.rp-timer{margin:12px 0 14px;font-size:13px;font-weight:700;color:var(--g-700)}
.rp-timer.expired{color:#8a1f1f}
.rp-ok{width:72px;height:72px;margin:2px auto 14px;border-radius:50%;animation:okGlow 1.1s ease-out .4s 1}
.rp-ok svg{width:72px;height:72px;fill:none;stroke:var(--g-500);stroke-width:3;stroke-linecap:round;stroke-linejoin:round}
.rp-ok circle{stroke-dasharray:151;stroke-dashoffset:151;animation:draw .55s ease-out forwards}
.rp-ok path{stroke-dasharray:32;stroke-dashoffset:32;animation:draw .35s ease-out .5s forwards}
@keyframes draw{to{stroke-dashoffset:0}}
@keyframes okGlow{0%{box-shadow:0 0 0 0 rgba(59,133,88,.35)}100%{box-shadow:0 0 0 18px rgba(59,133,88,0)}}
@media (max-width:520px){.dlg-body{padding:20px 18px 18px}.rp-input.code{font-size:24px;letter-spacing:.4em}}
@media (prefers-reduced-motion:reduce){.rp-ok circle,.rp-ok path{stroke-dashoffset:0 !important}}
/* =====================================================================
   PA FUEL 118 - Security Drone (decorative; every rule is scoped to .pfd)
   It lives in <body> as an absolutely positioned overlay, so it takes no
   space in the login card and never changes its size or layout.
   Palette: #10271E forest, #17382A evergreen, #A3E635 lime, #65D69A emerald, #B8CFC0 sage
   ===================================================================== */
.pfd{
  --pfd-w:60px;--pfd-th:0;
  position:absolute;left:0;top:0;z-index:4;
  width:var(--pfd-w);height:calc(var(--pfd-w) * .636);
  line-height:0;pointer-events:none;user-select:none;-webkit-user-select:none;
  opacity:0;transition:opacity .7s ease;will-change:transform;
}
.pfd[data-ready]{opacity:1}
.pfd-tilt{position:absolute;left:0;top:0;width:100%;height:100%;transform:perspective(260px)}
.pfd-svg{display:block;width:100%;height:100%;overflow:visible}
.pfd-svg *{transform-box:view-box;transform-origin:0 0}
.pfd-shadow{
  position:absolute;left:50%;top:100%;width:66%;height:16%;margin-top:7px;border-radius:50%;
  background:radial-gradient(ellipse at center,rgba(3,10,6,.40),rgba(3,10,6,0) 70%);
  transform:translateX(-50%);opacity:.8;
}

/* rotors: perspective-flattened discs with spinning blades */
.pfd-spin{animation:pfdSpin .26s linear infinite}
.pfd[data-state="hover"] .pfd-spin{animation-duration:.36s}
@keyframes pfdSpin{to{transform:rotate(360deg)}}
.pfd-disc{opacity:calc(.10 + var(--pfd-th) * .16)}

/* propulsion: stronger while accelerating / cruising, restrained while hovering */
.pfd-thr{opacity:calc(.16 + var(--pfd-th) * .70)}
.pfd-flame{transform:scaleY(calc(.55 + var(--pfd-th) * 1.0))}

/* small lights */
.pfd-led{animation:pfdLed 2.6s ease-in-out infinite}
.pfd-nav{animation:pfdLed 1.9s ease-in-out infinite}
.pfd-nav.r{animation-delay:.95s}
@keyframes pfdLed{0%,100%{opacity:.55}50%{opacity:1}}
.pfd-strip{animation:pfdLed 3.2s ease-in-out infinite}

/* eyes */
.pfd-pupil{transform:translate(calc(var(--pfd-gx,0) * 1px),calc(var(--pfd-gy,0) * 1px));transition:transform .3s ease-out}
.pfd-eyeball{transition:transform .09s ease-in}
.pfd.pfd-blink .pfd-eyeball{transform:scaleY(.08)}
.pfd-glow{transition:opacity .35s ease;opacity:.85}

/* privacy shield: mechanical eyelids slide over the display */
.pfd-lid{transform:translateY(-30px);transition:transform .45s cubic-bezier(.22,.9,.3,1)}
.pfd[data-eyes="closed"] .pfd-lid{transform:translateY(0);transition-duration:.32s}
.pfd[data-eyes="closed"] .pfd-glow{opacity:0}
.pfd-ring{opacity:0;transition:opacity .4s ease}
.pfd[data-eyes="closed"] .pfd-ring{opacity:.65}
.pfd.pfd-react .pfd-ring{animation:pfdRing .75s ease-out}
@keyframes pfdRing{0%{opacity:1}100%{opacity:0}}
.pfd[data-eyes="closed"].pfd-react .pfd-ring{animation-name:pfdRingClosed}
@keyframes pfdRingClosed{0%{opacity:1}100%{opacity:.65}}

/* responsive: the drone gets smaller on small screens (flight range is computed in JS) */
@media (max-width:900px){.pfd{--pfd-w:52px}}
@media (max-width:520px){.pfd{--pfd-w:30px}}
@media (prefers-reduced-motion:reduce){
  .pfd *,.pfd *::before,.pfd *::after{animation:none !important;transition:none !important}
  .pfd{transition:none}
}
</style>
</head>
<body>

<div class="bg" aria-hidden="true">
  <img class="scene" src="assets/fuel0103.svg" alt="" decoding="async">
  <div class="dots">
    <i style="--x:6%;--s:3px;--t:38s;--d:0s;--dx:24px"></i>
    <i style="--x:14%;--s:2px;--t:44s;--d:-12s;--dx:-18px"></i>
    <i style="--x:23%;--s:4px;--t:52s;--d:-30s;--dx:30px"></i>
    <i style="--x:31%;--s:2px;--t:40s;--d:-5s;--dx:-22px"></i>
    <i style="--x:40%;--s:3px;--t:48s;--d:-22s;--dx:16px"></i>
    <i style="--x:49%;--s:2px;--t:56s;--d:-38s;--dx:-28px"></i>
    <i style="--x:58%;--s:4px;--t:42s;--d:-16s;--dx:20px"></i>
    <i style="--x:66%;--s:2px;--t:50s;--d:-8s;--dx:-16px"></i>
    <i style="--x:74%;--s:3px;--t:46s;--d:-27s;--dx:26px"></i>
    <i style="--x:82%;--s:2px;--t:54s;--d:-34s;--dx:-24px"></i>
    <i style="--x:89%;--s:3px;--t:41s;--d:-19s;--dx:18px"></i>
    <i style="--x:95%;--s:2px;--t:47s;--d:-3s;--dx:-20px"></i>
  </div>
</div>

<!-- PA FUEL 118 Security Drone (decorative, purely visual; overlay, takes no space in the card) -->
<div class="pfd" id="pfDrone" data-state="hover" data-eyes="open" aria-hidden="true">
  <div class="pfd-shadow"></div>
  <div class="pfd-tilt">
    <svg class="pfd-svg" viewBox="0 0 132 84" xmlns="http://www.w3.org/2000/svg" focusable="false" role="presentation">
      <defs>
        <linearGradient id="pfdShell" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#5f8a73"/><stop offset=".28" stop-color="#2c5b43"/><stop offset=".7" stop-color="#17382A"/><stop offset="1" stop-color="#0c1d15"/></linearGradient>
        <linearGradient id="pfdSheen" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".34"/><stop offset=".35" stop-color="#fff" stop-opacity=".06"/><stop offset=".7" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#B8CFC0" stop-opacity=".16"/></linearGradient>
        <linearGradient id="pfdPod" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4d7a63"/><stop offset=".5" stop-color="#17382A"/><stop offset="1" stop-color="#0b1a12"/></linearGradient>
        <linearGradient id="pfdArm" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#B8CFC0"/><stop offset=".45" stop-color="#5f7f6c"/><stop offset="1" stop-color="#1b3a2b"/></linearGradient>
        <linearGradient id="pfdScreen" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0f1f17"/><stop offset="1" stop-color="#040a07"/></linearGradient>
        <linearGradient id="pfdLidG" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2a5a42"/><stop offset=".6" stop-color="#17382A"/><stop offset="1" stop-color="#10271E"/></linearGradient>
        <radialGradient id="pfdIris" cx=".38" cy=".32" r=".85"><stop offset="0" stop-color="#d7fb8e"/><stop offset=".55" stop-color="#A3E635"/><stop offset="1" stop-color="#4f8f12"/></radialGradient>
        <radialGradient id="pfdEyeGlow"><stop offset="0" stop-color="#A3E635" stop-opacity=".55"/><stop offset="1" stop-color="#A3E635" stop-opacity="0"/></radialGradient>
        <radialGradient id="pfdAura"><stop offset="0" stop-color="#65D69A" stop-opacity=".26"/><stop offset="1" stop-color="#65D69A" stop-opacity="0"/></radialGradient>
        <radialGradient id="pfdThr"><stop offset="0" stop-color="#d7fb8e" stop-opacity=".95"/><stop offset=".5" stop-color="#A3E635" stop-opacity=".45"/><stop offset="1" stop-color="#65D69A" stop-opacity="0"/></radialGradient>
        <filter id="pfdSh" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="1.4" stdDeviation="1.3" flood-color="#000" flood-opacity=".5"/></filter>
        <clipPath id="pfdVisorClip"><rect x="40" y="32" width="52" height="28" rx="14"/></clipPath>
      </defs>

      <ellipse cx="66" cy="46" rx="62" ry="34" fill="url(#pfdAura)"/>

      <g filter="url(#pfdSh)">
        <!-- stabilizer arms -->
        <path d="M36 47Q28 44 24 38" fill="none" stroke="#0b1a12" stroke-width="6.4" stroke-linecap="round"/>
        <path d="M36 47Q28 44 24 38" fill="none" stroke="url(#pfdArm)" stroke-width="4.4" stroke-linecap="round"/>
        <path d="M96 47Q104 44 108 38" fill="none" stroke="#0b1a12" stroke-width="6.4" stroke-linecap="round"/>
        <path d="M96 47Q104 44 108 38" fill="none" stroke="url(#pfdArm)" stroke-width="4.4" stroke-linecap="round"/>
        <!-- rotor pods -->
        <ellipse cx="20" cy="34" rx="11" ry="7.4" fill="url(#pfdPod)" stroke="#08140d" stroke-width="1"/>
        <ellipse cx="112" cy="34" rx="11" ry="7.4" fill="url(#pfdPod)" stroke="#08140d" stroke-width="1"/>
        <ellipse cx="20" cy="30.4" rx="5.6" ry="2.2" fill="#08140d" stroke="#A3E635" stroke-width=".8"/>
        <ellipse cx="112" cy="30.4" rx="5.6" ry="2.2" fill="#08140d" stroke="#A3E635" stroke-width=".8"/>
        <circle class="pfd-nav" cx="11.5" cy="36.5" r="1.7" fill="#65D69A"/>
        <circle class="pfd-nav r" cx="120.5" cy="36.5" r="1.7" fill="#A3E635"/>

        <!-- hull -->
        <rect x="32" y="27" width="68" height="40" rx="20" fill="url(#pfdShell)" stroke="#08140d" stroke-width="1.2"/>
        <rect x="34.4" y="29.4" width="63.2" height="35.2" rx="17.6" fill="none" stroke="#B8CFC0" stroke-opacity=".22"/>
        <rect x="32" y="27" width="68" height="40" rx="20" fill="url(#pfdSheen)"/>
        <path d="M44 31.2Q66 25.4 88 31.2" fill="none" stroke="#B8CFC0" stroke-opacity=".55" stroke-width="1.1" stroke-linecap="round"/>
        <path d="M33.6 49H38M94 49H98.4" stroke="#A3E635" stroke-width="1.6" stroke-linecap="round" opacity=".85"/>
        <rect x="46" y="60.4" width="40" height="6" rx="3" fill="#08140d" opacity=".7"/>
        <rect class="pfd-strip" x="54" y="62.4" width="24" height="1.8" rx=".9" fill="#65D69A"/>

        <!-- mast + beacon -->
        <line x1="66" y1="27" x2="66" y2="18" stroke="#B8CFC0" stroke-width="1.6" stroke-linecap="round"/>
        <circle class="pfd-led" cx="66" cy="15.6" r="2.4" fill="#A3E635" stroke="#08140d" stroke-width=".7"/>
      </g>

      <!-- AI eye display -->
      <rect x="40" y="32" width="52" height="28" rx="14" fill="url(#pfdScreen)" stroke="#65D69A" stroke-opacity=".75" stroke-width="1"/>
      <path d="M46 35.4Q58 33 70 34L60 40Q52 38.4 44 43Q43.6 38.4 46 35.4Z" fill="#fff" opacity=".07"/>
      <g transform="translate(57 46)">
        <circle class="pfd-glow" r="12" fill="url(#pfdEyeGlow)"/>
        <circle r="7.6" fill="#07110b" stroke="#65D69A" stroke-opacity=".8" stroke-width=".8"/>
        <g class="pfd-eyeball"><circle r="6.6" fill="#0d1d14"/>
          <g class="pfd-pupil"><circle r="4.4" fill="url(#pfdIris)" stroke="#2e6a10" stroke-width=".4"/><circle r="1.9" fill="#04100a"/><circle cx="-1.4" cy="-1.6" r="1" fill="#fff"/></g>
        </g>
      </g>
      <g transform="translate(75 46)">
        <circle class="pfd-glow" r="12" fill="url(#pfdEyeGlow)"/>
        <circle r="7.6" fill="#07110b" stroke="#65D69A" stroke-opacity=".8" stroke-width=".8"/>
        <g class="pfd-eyeball"><circle r="6.6" fill="#0d1d14"/>
          <g class="pfd-pupil"><circle r="4.4" fill="url(#pfdIris)" stroke="#2e6a10" stroke-width=".4"/><circle r="1.9" fill="#04100a"/><circle cx="-1.4" cy="-1.6" r="1" fill="#fff"/></g>
        </g>
      </g>

      <!-- mechanical eyelids (privacy shield), clipped to the display -->
      <g clip-path="url(#pfdVisorClip)"><g class="pfd-lid">
        <rect x="40" y="32" width="52" height="28" rx="14" fill="url(#pfdLidG)" stroke="#A3E635" stroke-width="1.2"/>
        <path d="M44 38H88M44 43.5H88M44 49H88M44 54.5H88" stroke="#06110b" stroke-opacity=".45" stroke-width=".8"/>
        <path d="M44 33.6H80L66 60H44Z" fill="#fff" opacity=".07"/>
        <g transform="translate(66 46)">
          <circle class="pfd-glow2" r="11" fill="url(#pfdEyeGlow)" opacity=".7"/>
          <path d="M-4.4 -2.2V-5.4A4.4 4.4 0 0 1 4.4 -5.4V-2.2" fill="none" stroke="#A3E635" stroke-width="2.2" stroke-linecap="round"/>
          <rect x="-7.4" y="-2.6" width="14.8" height="11.6" rx="3" fill="#A3E635" stroke="#10271E" stroke-width=".8"/>
          <path d="M-5.4 -0.6H5.4" stroke="#fff" stroke-opacity=".45" stroke-width="1" stroke-linecap="round"/>
          <circle cy="2.6" r="1.7" fill="#10271E"/><rect x="-.8" y="3" width="1.6" height="3.4" rx=".8" fill="#10271E"/>
        </g>
      </g></g>
      <rect class="pfd-ring" x="38.5" y="30.5" width="55" height="31" rx="15.5" fill="none" stroke="#A3E635" stroke-width="1.4"/>

      <!-- thrusters -->
      <g transform="translate(52 67.5)">
        <path d="M-4 0H4L2.6 3.2H-2.6Z" fill="#08140d" stroke="#B8CFC0" stroke-opacity=".5" stroke-width=".6"/>
        <ellipse class="pfd-thr" cy="6.5" rx="6" ry="7.5" fill="url(#pfdThr)"/>
        <g class="pfd-flame"><ellipse class="pfd-thr" cy="6.5" rx="1.9" ry="4.2" fill="#d7fb8e"/></g>
      </g>
      <g transform="translate(80 67.5)">
        <path d="M-4 0H4L2.6 3.2H-2.6Z" fill="#08140d" stroke="#B8CFC0" stroke-opacity=".5" stroke-width=".6"/>
        <ellipse class="pfd-thr" cy="6.5" rx="6" ry="7.5" fill="url(#pfdThr)"/>
        <g class="pfd-flame"><ellipse class="pfd-thr" cy="6.5" rx="1.9" ry="4.2" fill="#d7fb8e"/></g>
      </g>

      <!-- rotors (drawn last: translucent discs with spinning blades) -->
      <g transform="translate(20 21.5) scale(1 .3)">
        <circle class="pfd-disc" r="17" fill="#A3E635" stroke="#65D69A" stroke-opacity=".5" stroke-width="1"/>
        <g class="pfd-spin"><rect x="-17" y="-2.2" width="34" height="4.4" rx="2.2" fill="#B8CFC0"/><rect x="-2.2" y="-17" width="4.4" height="34" rx="2.2" fill="#B8CFC0"/></g>
      </g>
      <g transform="translate(112 21.5) scale(1 .3)">
        <circle class="pfd-disc" r="17" fill="#A3E635" stroke="#65D69A" stroke-opacity=".5" stroke-width="1"/>
        <g class="pfd-spin"><rect x="-17" y="-2.2" width="34" height="4.4" rx="2.2" fill="#B8CFC0"/><rect x="-2.2" y="-17" width="4.4" height="34" rx="2.2" fill="#B8CFC0"/></g>
      </g>
    </svg>
  </div>
</div>

<form class="card{!! $err !== '' ? ' has-error' : '' !!}" method="post" id="loginForm" autocomplete="on">

  <div class="status" id="netStatus" role="status" aria-live="polite"><svg viewBox="0 0 8 8" aria-hidden="true"><circle cx="4" cy="4" r="4"/></svg><span id="netText">ONLINE</span></div>

  <div class="brand">
    <img src="assets/logo.webp" alt="PA FUEL logo">
    <h1 class="name">PA FUEL 118</h1>
    <p class="title">LOADING TICKET</p>
    <div class="rule"></div>
  </div>


  @if ($err !== '')
  <div class="err" role="alert">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="7.5" x2="12" y2="13"/><circle cx="12" cy="16.5" r=".6" fill="currentColor"/></svg>
    <span>{{ $err }}</span>
  </div>
  @endif

  <input type="hidden" name="csrf" value="{{ $csrf }}">

  <div class="field">
    <label for="username">Username or Email</label>
    <div class="control">
      <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.2 3.6-7 8-7s8 2.8 8 7"/></svg>
      <input id="username" name="username" type="text" placeholder="Username or email" autocomplete="username" autocapitalize="none" spellcheck="false" autofocus required>
    </div>
  </div>

  <div class="field">
    <label for="password">Password</label>
    <div class="control has-toggle">
      <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10.5" width="16" height="10.5" rx="2.5"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/><circle cx="12" cy="15.7" r="1" fill="currentColor"/></svg>
      <input id="password" type="password" name="password" placeholder="Password" autocomplete="current-password" required>
      <button type="button" class="toggle" id="pwToggle" aria-pressed="false" aria-controls="password" aria-label="Show password">
        <svg class="on" viewBox="0 0 24 24" aria-hidden="true"><path d="M1.5 12S5.5 5 12 5s10.5 7 10.5 7-4 7-10.5 7S1.5 12 1.5 12z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg class="off" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.9 17.9A10.6 10.6 0 0 1 12 19C5.5 19 1.5 12 1.5 12a19 19 0 0 1 4.6-5.4M9.9 5.2A9.7 9.7 0 0 1 12 5c6.5 0 10.5 7 10.5 7a19 19 0 0 1-2.2 3.2"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
        <span id="pwToggleText">Show</span>
      </button>
    </div>
  </div>

  <div class="forgot"><button type="button" id="forgotLink" aria-haspopup="dialog">Forgot Password?</button></div>

  <label class="check" for="remember">
    <input type="checkbox" id="remember">
    <span class="box"><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="4 12 10 18 20 6"/></svg></span>
    Remember username
  </label>

  <button class="btn" id="loginBtn" type="submit"><span class="spin" aria-hidden="true"></span><span class="lbl">LOGIN</span></button>

  <p class="signup">No account yet? <a href="register">Request an account</a></p>

  <div class="notice">
    <div class="row">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5 4.5 5.5v6c0 4.6 3.1 8.4 7.5 10 4.4-1.6 7.5-5.4 7.5-10v-6L12 2.5z"/><path d="M9 12l2.2 2.2L15.5 10"/></svg>
      AUTHORIZED PERSONNEL ONLY
    </div>
  </div>
</form>

<div class="mask" id="rpMask" hidden>
  <div class="dlg" id="rpDlg" role="dialog" aria-modal="true" aria-labelledby="tRequest" tabindex="-1">
    <div class="dlg-body">
      <div class="rp-msg" id="rpMsg" role="alert" hidden></div>

      <section data-view="request">
        <h2 class="rp-title" id="tRequest">FORGOT PASSWORD</h2>
        <p class="rp-text">Enter the username of an active Administrator account.</p>
        <div class="rp-field"><label for="rpUsername">Administrator Username</label><input class="rp-input" id="rpUsername" type="text" maxlength="100" autocomplete="username" placeholder="Enter username"></div>
        <div class="rp-actions">
          <button type="button" class="btn" id="rpLookup"><span class="spin" aria-hidden="true"></span><span class="lbl">CHECK USERNAME</span></button>
          <button type="button" class="btn-link" data-close>CANCEL</button>
        </div>
      </section>

      <section data-view="confirm" hidden>
        <h2 class="rp-title" id="tConfirm">CONFIRM REGISTERED EMAIL</h2>
        <p class="rp-text">This is the masked email registered to the Administrator account:</p>
        <p class="rp-email" id="rpEmail" style="font-weight:800;text-align:center;overflow-wrap:anywhere"></p>
        <p class="rp-text">A verification code will be sent only after you press Send Code.</p>
        <div class="rp-actions">
          <button type="button" class="btn" id="rpSend"><span class="spin" aria-hidden="true"></span><span class="lbl">SEND CODE</span></button>
          <button type="button" class="btn-link" id="rpBack">CHANGE USERNAME</button>
        </div>
      </section>

      <section data-view="offline" hidden>
        <h2 class="rp-title" id="tOffline">OFFLINE MODE</h2>
        <p class="rp-text">Internet connection is required for password recovery.</p>
        <div class="rp-actions">
          <button type="button" class="btn" id="rpRetry"><span class="lbl">TRY AGAIN</span></button>
          <button type="button" class="btn-link" data-close>CLOSE</button>
        </div>
      </section>

      <section data-view="verify" hidden>
        <h2 class="rp-title" id="tVerify">ENTER VERIFICATION CODE</h2>
        <p class="rp-text">Enter the 6-digit code sent to the authorized recovery email.</p>
        <label for="rpCode" class="sr" style="position:absolute;left:-9999px">Verification code</label>
        <input class="rp-input code" id="rpCode" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6" placeholder="______" autocomplete="one-time-code">
        <div class="rp-timer" id="rpTimer" aria-live="off">Code expires in 10:00</div>
        <div class="rp-actions">
          <button type="button" class="btn" id="rpVerify"><span class="spin" aria-hidden="true"></span><span class="lbl">VERIFY CODE</span></button>
          <button type="button" class="btn-link" id="rpResend">RESEND CODE</button>
        </div>
      </section>

      <section data-view="reset" hidden>
        <h2 class="rp-title" id="tReset">CREATE NEW PASSWORD</h2>
        <div class="rp-field"><label for="rpPw1">New Password</label><input class="rp-input" id="rpPw1" type="password" autocomplete="new-password"></div>
        <div class="rp-field"><label for="rpPw2">Confirm New Password</label><input class="rp-input" id="rpPw2" type="password" autocomplete="new-password"></div>
        <div class="rp-actions">
          <button type="button" class="btn" id="rpUpdate"><span class="spin" aria-hidden="true"></span><span class="lbl">UPDATE PASSWORD</span></button>
        </div>
      </section>

      <section data-view="success" hidden>
        <div class="rp-ok" aria-hidden="true"><svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="24"/><path d="M15 27l8 8 14-16"/></svg></div>
        <h2 class="rp-title" id="tDone">PASSWORD UPDATED</h2>
        <p class="rp-text">Your password has been successfully changed.</p>
        <div class="rp-actions"><button type="button" class="btn" id="rpDone"><span class="lbl">RETURN TO LOGIN</span></button></div>
      </section>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';
  var form = document.getElementById('loginForm');
  var user = document.getElementById('username');
  var pass = document.getElementById('password');
  var toggle = document.getElementById('pwToggle');
  var toggleText = document.getElementById('pwToggleText');
  var remember = document.getElementById('remember');
  var btn = document.getElementById('loginBtn');
  var lbl = btn.querySelector('.lbl');
  var KEY = 'pafuel_login_username';
  var submitting = false;

  function store(action, value) {
    try {
      if (action === 'get') { return window.localStorage.getItem(KEY); }
      if (action === 'set') { window.localStorage.setItem(KEY, value); }
      if (action === 'del') { window.localStorage.removeItem(KEY); }
    } catch (e) { /* storage unavailable: ignore */ }
    return null;
  }

  function setBusy(busy) {
    submitting = busy;
    btn.disabled = busy;
    btn.classList.toggle('loading', busy);
    btn.setAttribute('aria-busy', busy ? 'true' : 'false');
    lbl.textContent = busy ? 'SIGNING IN...' : 'LOGIN';
  }

  // Restore remembered username only (never the password)
  var saved = store('get');
  if (saved) {
    user.value = saved;
    remember.checked = true;
    pass.focus();
  }

  // Show / Hide password
  toggle.addEventListener('click', function () {
    var show = pass.type === 'password';
    pass.type = show ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
    toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    toggleText.textContent = show ? 'Hide' : 'Show';
    pass.focus();
  });

  // Save/clear the username on submit; normal PHP submission continues
  form.addEventListener('submit', function (e) {
    if (submitting) { e.preventDefault(); return; } // block double submission
    if (remember.checked) { store('set', user.value.trim()); } else { store('del'); }
    setTimeout(function () { setBusy(true); }, 0);
  });

  // Reset the button if the page is restored from the back/forward cache
  window.addEventListener('pageshow', function () {
    setBusy(false);
  });
})();
</script>
<script>
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };
  var form = $('loginForm'), csrf = form.querySelector('input[name=csrf]').value;
  var link = $('forgotLink'), mask = $('rpMask'), dlg = $('rpDlg'), msg = $('rpMsg');
  var netStatus = $('netStatus'), netText = $('netText');
  var codeIn = $('rpCode'), timer = $('rpTimer'), verifyBtn = $('rpVerify'), resendBtn = $('rpResend');
  var view = 'request', closing = false, expAt = 0, coolAt = 0, tm = null, checkedUsername = '';
  var TITLES = {request: 'tRequest', confirm: 'tConfirm', offline: 'tOffline', verify: 'tVerify', reset: 'tReset', success: 'tDone'};

  // Connection indicator (never blocks normal login)
  function net() {
    var on = navigator.onLine;
    netStatus.classList.toggle('off', !on);
    netText.textContent = on ? 'ONLINE' : 'OFFLINE';
  }
  window.addEventListener('online', net); window.addEventListener('offline', net); net();

  function setMsg(t) { msg.textContent = t || ''; msg.hidden = !t; }
  function busy(btn, on) {
    btn.disabled = on; btn.classList.toggle('loading', on);
    btn.setAttribute('aria-busy', on ? 'true' : 'false');
  }
  function show(name) {
    view = name; setMsg('');
    Array.prototype.forEach.call(dlg.querySelectorAll('section'), function (s) { s.hidden = s.getAttribute('data-view') !== name; });
    dlg.setAttribute('aria-labelledby', TITLES[name]);
    var f = {request: 'rpUsername', confirm: 'rpSend', offline: 'rpRetry', verify: 'rpCode', reset: 'rpPw1', success: 'rpDone'}[name];
    $(f).focus();
  }

  function api(action, data) {
    var fd = new FormData(); fd.append('csrf', csrf); fd.append('reset_action', action);
    for (var k in data) { fd.append(k, data[k]); }
    var ac = ('AbortController' in window) ? new AbortController() : null;
    var to = ac ? setTimeout(function () { ac.abort(); }, 30000) : 0;   // bounded wait: never spins forever
    return fetch('login.php', {method: 'POST', body: fd, credentials: 'same-origin', cache: 'no-store', signal: ac ? ac.signal : undefined})
      .then(function (r) { clearTimeout(to); return r.json().catch(function () { return {ok: false, msg: 'Unexpected server response.'}; }); })
      .catch(function () { clearTimeout(to); return {ok: false, netfail: true}; });
  }
  function fail(r) {
    if (r.offline || (r.netfail && !navigator.onLine)) { show('offline'); return; }
    if (r.netfail) { setMsg('Unable to complete the request. Please try again.'); return; }
    if (r.restart) { show('request'); }
    setMsg(r.msg || 'Something went wrong. Please try again.');
    if (r.expired) { expAt = 0; tick(); }
  }

  // Countdown (display only; server enforces expiry)
  function two(n) { return (n < 10 ? '0' : '') + n; }
  function tick() {
    var s = Math.max(0, Math.ceil((expAt - Date.now()) / 1000));
    var c = Math.max(0, Math.ceil((coolAt - Date.now()) / 1000));
    if (s > 0) { timer.textContent = 'Code expires in ' + two(Math.floor(s / 60)) + ':' + two(s % 60); timer.classList.remove('expired'); verifyBtn.disabled = false; }
    else { timer.textContent = 'This verification code has expired.'; timer.classList.add('expired'); verifyBtn.disabled = true; }
    resendBtn.disabled = c > 0;
    resendBtn.textContent = c > 0 ? 'RESEND CODE (' + c + 's)' : 'RESEND CODE';
    if (s <= 0 && c <= 0) { clearInterval(tm); tm = null; }
  }
  function startTimer(exp, cool) {
    expAt = Date.now() + exp * 1000; coolAt = Date.now() + cool * 1000;
    codeIn.value = ''; clearInterval(tm); tick(); tm = setInterval(tick, 1000);
  }

  function lookupUsername(btn) {
    if (!navigator.onLine) { show('offline'); return; }
    var username = $('rpUsername').value.trim();
    if (!username) { setMsg('Please enter your administrator username.'); $('rpUsername').focus(); return; }
    setMsg(''); busy(btn, true);
    api('lookup', {username: username}).then(function (r) {
      busy(btn, false);
      if (r.ok) { checkedUsername = username; $('rpEmail').textContent = r.email; show('confirm'); return; }
      checkedUsername = ''; fail(r);
    });
  }
  function sendCode(btn) {
    if (!navigator.onLine) { show('offline'); return; }
    if (!checkedUsername) { show('request'); setMsg('Please check the administrator username first.'); return; }
    setMsg(''); busy(btn, true);
    api('send', {username: checkedUsername}).then(function (r) {
      busy(btn, false);
      if (r.ok) { startTimer(r.expires_in, r.cooldown); show('verify'); return; }
      if (r.cooldown && view === 'verify') { coolAt = Date.now() + r.cooldown * 1000; if (!tm) { tm = setInterval(tick, 1000); } tick(); }
      fail(r);
    });
  }

  function open() {
    if (!mask.hidden) { return; }
    form.inert = true; document.body.classList.add('modal-open');
    mask.hidden = false; show(navigator.onLine ? 'request' : 'offline');
  }
  function closeModal(focusEl) {
    if (mask.hidden || closing) { return; }
    closing = true;
    if (view === 'verify' || view === 'reset' || view === 'confirm' || view === 'request') { api('cancel', {}); }
    mask.classList.add('closing');
    setTimeout(function () {
      mask.hidden = true; mask.classList.remove('closing'); closing = false;
      document.body.classList.remove('modal-open'); form.inert = false;
      clearInterval(tm); tm = null;
      codeIn.value = ''; $('rpPw1').value = ''; $('rpPw2').value = ''; $('rpUsername').value = ''; $('rpEmail').textContent = ''; checkedUsername = ''; setMsg('');
      (focusEl || link).focus();
    }, 230);
  }

  link.addEventListener('click', open);
  Array.prototype.forEach.call(dlg.querySelectorAll('[data-close]'), function (b) { b.addEventListener('click', function () { closeModal(); }); });
  $('rpLookup').addEventListener('click', function () { lookupUsername(this); });
  $('rpSend').addEventListener('click', function () { sendCode(this); });
  $('rpBack').addEventListener('click', function () { checkedUsername = ''; show('request'); });
  resendBtn.addEventListener('click', function () { sendCode(this); });
  $('rpRetry').addEventListener('click', function () {
    if (navigator.onLine) { show('request'); } else { setMsg('Internet connection is required for password recovery.'); }
  });
  codeIn.addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 6); });
  verifyBtn.addEventListener('click', function () {
    var btn = this;
    if (codeIn.value.length !== 6) { setMsg('Enter the 6-digit verification code.'); codeIn.focus(); return; }
    setMsg(''); busy(btn, true);
    api('verify', {code: codeIn.value}).then(function (r) {
      busy(btn, false);
      if (r.ok) { clearInterval(tm); tm = null; show('reset'); return; }
      codeIn.value = ''; fail(r); if (view === 'verify') { codeIn.focus(); }
    });
  });
  $('rpUpdate').addEventListener('click', function () {
    var btn = this, p1 = $('rpPw1').value, p2 = $('rpPw2').value;
    if (!p1) { setMsg('Password cannot be empty.'); $('rpPw1').focus(); return; }
    if (p1 !== p2) { setMsg('Passwords do not match.'); $('rpPw2').focus(); return; }
    setMsg(''); busy(btn, true);
    api('reset', {password: p1, confirm: p2}).then(function (r) {
      busy(btn, false);
      $('rpPw1').value = ''; $('rpPw2').value = '';
      if (r.ok) { show('success'); } else { fail(r); }
    });
  });
  $('rpDone').addEventListener('click', function () {
    closeModal($('username'));
  });
  $('rpUsername').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('rpLookup').click(); } });
  codeIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); if (!verifyBtn.disabled) { verifyBtn.click(); } } });
  ['rpPw1', 'rpPw2'].forEach(function (id) { $(id).addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('rpUpdate').click(); } }); });

  // ESC closes; Tab stays inside the modal
  document.addEventListener('keydown', function (e) {
    if (mask.hidden) { return; }
    if (e.key === 'Escape') { e.preventDefault(); closeModal(view === 'success' ? $('username') : null); return; }
    if (e.key !== 'Tab') { return; }
    var els = Array.prototype.filter.call(dlg.querySelectorAll('button,input'), function (x) { return !x.disabled && x.offsetParent !== null; });
    if (!els.length) { return; }
    var first = els[0], last = els[els.length - 1];
    if (e.shiftKey && (document.activeElement === first || document.activeElement === dlg)) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  });
})();
</script>
<script>
/* PA FUEL 118 - Security Drone controller.
   Purely visual. It only reads which element has focus (username / password /
   the Show-Hide button) and never reads, stores, logs or sends any field value.
   It does not touch the form, its fields or the existing handlers. */
(function () {
  'use strict';
  var root = document.getElementById('pfDrone');
  var card = document.getElementById('loginForm');
  var user = document.getElementById('username');
  var pass = document.getElementById('password');
  var toggle = document.getElementById('pwToggle');
  if (!root || !card || !user || !pass || !toggle) { return; }
  if (root.getAttribute('data-bound') === '1') { return; }   // never bind twice
  root.setAttribute('data-bound', '1');

  var tilt = root.querySelector('.pfd-tilt');
  var shadow = root.querySelector('.pfd-shadow');
  var mq = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  function reduced() { return !!(mq && mq.matches); }
  function clamp(v, a, b) { return v < a ? a : (v > b ? b : v); }
  function sm(c, t, dt, tau) { return c + (t - c) * (1 - Math.exp(-dt / tau)); }
  function rnd(a, b) { return a + Math.random() * (b - a); }

  /* ------------------------------------------------------------------ */
  /* Patrol path: a closed rounded loop around the card, kept clear of   */
  /* the card's controls and inside the page.                            */
  /* ------------------------------------------------------------------ */
  var PX = [], PY = [], PS = [], PLEN = 0;
  var rx = 30, ry = 19, keep = null, cardCx = 0, cardCy = 0;
  var VMAX = 360;                                  // px/s cruising speed limit

  function roundedRect(l, t, r, b, c) {
    var pts = [], st = 8;
    function line(x0, y0, x1, y1) {
      var n = Math.max(1, Math.round(Math.hypot(x1 - x0, y1 - y0) / st)), i;
      for (i = 0; i < n; i++) { pts.push([x0 + (x1 - x0) * i / n, y0 + (y1 - y0) * i / n]); }
    }
    function arc(cx, cy, a0, a1) {
      var n = Math.max(2, Math.round(c * Math.abs(a1 - a0) / st)), i, a;
      for (i = 0; i < n; i++) { a = a0 + (a1 - a0) * i / n; pts.push([cx + c * Math.cos(a), cy + c * Math.sin(a)]); }
    }
    line(l + c, t, r - c, t); arc(r - c, t + c, -Math.PI / 2, 0);
    line(r, t + c, r, b - c); arc(r - c, b - c, 0, Math.PI / 2);
    line(r - c, b, l + c, b); arc(l + c, b - c, Math.PI / 2, Math.PI);
    line(l, b - c, l, t + c); arc(l + c, t + c, Math.PI, 1.5 * Math.PI);
    return pts;
  }

  function build() {
    var W = document.documentElement.clientWidth;
    var H = Math.max(document.body.offsetHeight, window.innerHeight);
    var pl = parseFloat(window.getComputedStyle(card).paddingLeft) || 20;
    var L = card.offsetLeft, T = card.offsetTop, CW = card.offsetWidth, CH = card.offsetHeight;
    rx = root.offsetWidth / 2; ry = root.offsetHeight / 2;
    keep = { l: L + pl - 1, r: L + CW - pl + 1, t: T + 3, b: T + CH - 3 };   // controls live inside this box
    cardCx = L + CW / 2; cardCy = T + CH / 2;
    var gx = Math.max(8, rx * 0.35), gy = 12;
    var rect = { l: L - rx - gx, t: T - ry - gy, r: L + CW + rx + gx, b: T + CH + ry + gy };
    var c = Math.max(8, Math.min(80, (rect.r - rect.l) / 4, (rect.b - rect.t) / 4));
    var bx0 = rx + 1, bx1 = W - rx - 1, by0 = ry + 1, by1 = H - ry - 1;
    var K = { l: keep.l - rx, r: keep.r + rx, t: keep.t - ry, b: keep.b + ry };

    function fix(p) {
      var x = p[0], y = p[1];
      if (x > K.l && x < K.r && y > K.t && y < K.b) {
        var d = [x - K.l, K.r - x, y - K.t, K.b - y];
        var o = [[K.l, y], [K.r, y], [x, K.t], [x, K.b]], bi = 0, bd = 1e12, i, ok, dd;
        for (i = 0; i < 4; i++) {
          ok = o[i][0] >= bx0 && o[i][0] <= bx1 && o[i][1] >= by0 && o[i][1] <= by1;
          dd = d[i] + (ok ? 0 : 1e6);
          if (dd < bd) { bd = dd; bi = i; }
        }
        x = o[bi][0]; y = o[bi][1];
      }
      return [clamp(x, bx0, Math.max(bx0, bx1)), clamp(y, by0, Math.max(by0, by1))];
    }

    var pts = roundedRect(rect.l, rect.t, rect.r, rect.b, c).map(fix), n = pts.length, pass, i, k, sx, sy;
    for (pass = 0; pass < 3; pass++) {                      // smooth the loop (closed)
      var nx = [];
      for (i = 0; i < n; i++) {
        sx = 0; sy = 0;
        for (k = -2; k <= 2; k++) { sx += pts[(i + k + n) % n][0]; sy += pts[(i + k + n) % n][1]; }
        nx.push([sx / 5, sy / 5]);
      }
      pts = nx;
    }
    pts = pts.map(fix);
    PX = []; PY = []; PS = []; PLEN = 0;
    for (i = 0; i < n; i++) {
      PX.push(pts[i][0]); PY.push(pts[i][1]); PS.push(PLEN);
      var j = (i + 1) % n;
      PLEN += Math.hypot(pts[j][0] - pts[i][0], pts[j][1] - pts[i][1]);
    }
  }

  function posAt(s) {                                      // -> [x, y]
    s = ((s % PLEN) + PLEN) % PLEN;
    var lo = 0, hi = PS.length - 1, mid;
    while (lo < hi) { mid = (lo + hi + 1) >> 1; if (PS[mid] <= s) { lo = mid; } else { hi = mid - 1; } }
    var j = (lo + 1) % PS.length, segEnd = (j === 0) ? PLEN : PS[j], seg = segEnd - PS[lo];
    var u = seg > 0 ? (s - PS[lo]) / seg : 0;
    return [PX[lo] + (PX[j] - PX[lo]) * u, PY[lo] + (PY[j] - PY[lo]) * u];
  }
  function nearestS(x, y) {
    var bi = 0, bd = 1e12, i, d;
    for (i = 0; i < PX.length; i++) { d = (PX[i] - x) * (PX[i] - x) + (PY[i] - y) * (PY[i] - y); if (d < bd) { bd = d; bi = i; } }
    return PS[bi];
  }

  /* ------------------------------------------------------------------ */
  /* Focus-driven behaviour (attention + privacy eyelids)                */
  /* ------------------------------------------------------------------ */
  var want = '', eyesClosed = false, holding = 0, holdTimer = 0, syncT = 0;
  function sync() {
    syncT = 0;
    var a = document.activeElement;
    want = (a === pass || a === toggle || holding) ? 'pass' : (a === user ? 'user' : '');
    var closed = want === 'pass';
    if (closed !== eyesClosed) { eyesClosed = closed; root.setAttribute('data-eyes', closed ? 'closed' : 'open'); }
  }
  function schedule() { if (!syncT) { syncT = setTimeout(sync, 0); } }       // lets focus settle first
  card.addEventListener('focusin', schedule);
  card.addEventListener('focusout', schedule);
  function hold() {                                        // Show/Hide button: Safari/touch do not focus buttons
    holding = 1; clearTimeout(holdTimer);
    holdTimer = setTimeout(function () { holding = 0; schedule(); }, 700);
    schedule();
  }
  toggle.addEventListener('pointerdown', hold);
  toggle.addEventListener('mousedown', hold);
  toggle.addEventListener('touchstart', hold);
  var kick = 0, reactT = 0;
  toggle.addEventListener('click', function () {           // small reaction to Show/Hide (the page's own handler runs as before)
    holding = 0; clearTimeout(holdTimer); schedule();
    kick = 9; root.classList.remove('pfd-react'); void root.offsetWidth; root.classList.add('pfd-react');
    clearTimeout(reactT); reactT = setTimeout(function () { root.classList.remove('pfd-react'); }, 800);
  });

  /* natural blinking at irregular intervals (never while the lids are closed) */
  var blinkT = 0;
  function blink() {
    if (!eyesClosed && !document.hidden) {
      root.classList.add('pfd-blink');
      setTimeout(function () { root.classList.remove('pfd-blink'); }, 130);
      if (Math.random() < 0.18) {
        setTimeout(function () { if (!eyesClosed) { root.classList.add('pfd-blink'); setTimeout(function () { root.classList.remove('pfd-blink'); }, 120); } }, 300);
      }
    }
    blinkT = setTimeout(blink, rnd(2200, 6500));
  }

  /* ------------------------------------------------------------------ */
  /* Flight controller                                                   */
  /* ------------------------------------------------------------------ */
  var mode = 'hover', S = 0, V = { v: 0 }, target = 0, dir = 1;
  var hoverUntil = 0, turnUntil = 0, hoverStart = 0, attendKey = '', aim = null, attendEnd = 0;
  var x = 0, y = 0, yaw = 0, pitch = 0, roll = 0, th = 0, lastV = 0, lastState = 'hover';
  var hoverOff = 0, hoverOffT = 0, nextGlance = 0, gxT = 0, gyT = 0, gxS = -99, gyS = -99;
  var last = 0, raf = 0, started = false;

  function smoothDamp(cur, tgt, vel, smooth, maxSpeed, dt) {
    var omega = 2 / smooth, xx = omega * dt, e = 1 / (1 + xx + 0.48 * xx * xx + 0.235 * xx * xx * xx);
    var change = cur - tgt, maxChange = maxSpeed * smooth;
    change = clamp(change, -maxChange, maxChange);
    var t = cur - change, temp = (vel.v + omega * change) * dt;
    vel.v = (vel.v - omega * temp) * e;
    var out = t + (change + temp) * e;
    if ((tgt - cur > 0) === (out > tgt)) { out = tgt; vel.v = (out - tgt) / dt; }
    return out;
  }

  function attendTarget(el) {                              // side lane of the loop next to a field
    var r = el.getBoundingClientRect();
    var fx = r.left + (window.pageXOffset || 0) + r.width / 2, fy = r.top + (window.pageYOffset || 0) + r.height / 2;
    var bestL = -1, bestR = -1, dL = 1e12, dR = 1e12, i, sc;
    for (i = 0; i < PX.length; i++) {
      sc = Math.abs(PY[i] - fy) + ((PX[i] > keep.l && PX[i] < keep.r) ? 400 : 0);
      if (PX[i] < cardCx) { if (sc < dL) { dL = sc; bestL = i; } } else { if (sc < dR) { dR = sc; bestR = i; } }
    }
    function unwrap(si) { var s1 = PS[si], k = Math.round((S - s1) / PLEN); return s1 + k * PLEN; }
    var a = unwrap(bestL), b = unwrap(bestR);
    aim = { x: fx, y: fy };
    return Math.abs(a - S) <= Math.abs(b - S) ? a : b;
  }

  function startPatrolLeg() {                                // direction (mostly one way round) was chosen when the hover ended
    target = S + dir * PLEN * rnd(0.14, 0.30);
    mode = 'travel';
  }
  function beginHover(now, brief) {
    mode = 'hover'; hoverStart = now;
    hoverUntil = now + (brief ? rnd(700, 1100) : rnd(2700, 3300));    // ~3 s pause
    hoverOffT = rnd(-7, 5); nextGlance = now + 950;
    dir = dir || 1;
  }

  function frame(now) {
    raf = requestAnimationFrame(frame);
    if (!PLEN) { return; }
    var dt = (now - last) / 1000; last = now;
    if (dt <= 0) { return; } if (dt > 0.05) { dt = 0.05; }
    var t = now / 1000;

    /* --- behaviour state machine --- */
    var key = want;
    if (key && key !== attendKey) {                         // focus moved to username/password: go and look at it
      attendKey = key; target = attendTarget(key === 'user' ? user : pass); mode = 'attend'; attendEnd = 0;
    } else if (!key && attendKey) {                         // focus left: resume patrolling after a moment
      attendKey = ''; aim = null; target = S; beginHover(now, true);
    }
    var arrived = Math.abs(target - S) < 2.5 && Math.abs(V.v) < 10;
    if (mode === 'hover') {
      if (now >= hoverUntil) { dir = (Math.random() < 0.18) ? -dir : dir; mode = 'turn'; turnUntil = now + rnd(450, 700); }
    } else if (mode === 'turn') {
      if (now >= turnUntil) { startPatrolLeg(); }
    } else if (mode === 'travel') {
      if (arrived) { beginHover(now, Math.random() < 0.15); }
    }
    if (mode === 'hover' || mode === 'turn') { target = S; }
    if (mode === 'attend' && arrived) {                      // watch the field for ~3 s, then carry on patrolling
      if (!attendEnd) { attendEnd = now + 3000; hoverStart = now; }
      else if (now >= attendEnd) { attendEnd = 0; mode = 'turn'; turnUntil = now + rnd(450, 700); }
    }

    S = smoothDamp(S, target, V, 0.42, VMAX, dt);

    /* --- position --- */
    var p = posAt(S), p1 = posAt(S + 4), p0 = posAt(S - 4);
    var tx = p1[0] - p0[0], ty = p1[1] - p0[1], tl = Math.hypot(tx, ty) || 1;
    var vx = tx / tl * V.v, vy = ty / tl * V.v;
    var speed = clamp(Math.abs(V.v) / VMAX, 0, 1);
    hoverOff = sm(hoverOff, hoverOffT, dt, 0.9);
    var amp = 1 - speed * 0.55;
    x = p[0] + Math.sin(t * 1.1 + 1.3) * 1.3 * amp;
    y = p[1] + hoverOff * (mode === 'travel' ? 0.3 : 1) + Math.sin(t * 1.7) * 2.4 * amp;

    /* --- orientation: turns toward travel direction, or toward the card / watched field --- */
    var yawT, pitchT, rollT;
    if (speed > 0.06) {
      yawT = clamp(vx / VMAX, -1, 1) * 30; pitchT = clamp(vy / VMAX, -1, 1) * 9; rollT = clamp(vx / VMAX, -1, 1) * 9;
    } else if (mode === 'turn') {
      var ang = Math.atan2(posAt(S + dir * 6)[1] - posAt(S)[1], posAt(S + dir * 6)[0] - posAt(S)[0]);
      yawT = Math.cos(ang) * 30; pitchT = Math.sin(ang) * 9; rollT = Math.cos(ang) * 6;
    } else {
      var fx = aim ? aim.x : cardCx;
      yawT = clamp((fx - x) / 140, -1, 1) * 22; pitchT = 0; rollT = 0;
    }
    kick = sm(kick, 0, dt, 0.35);
    yaw = sm(yaw, yawT, dt, 0.26); pitch = sm(pitch, pitchT, dt, 0.3); roll = sm(roll, rollT, dt, 0.3);

    /* --- gaze --- */
    var gx, gy;
    if (aim && (mode === 'attend')) {                       // watching the focused field
      gx = clamp((aim.x - x) / 50, -1, 1) * 2.4; gy = clamp((aim.y - y) / 50, -1, 1) * 1.8;
    } else if (speed > 0.06) {                              // looking where it is going
      gx = clamp(vx / 160, -1, 1) * 2.4; gy = clamp(vy / 160, -1, 1) * 1.6; nextGlance = now + 600;
    } else {                                                // pausing: look at the card first, then glance around
      if (now < hoverStart + 900) { gxT = clamp(((aim ? aim.x : cardCx) - x) / 120, -1, 1) * 2.4; gyT = clamp(((aim ? aim.y : cardCy) - y) / 120, -1, 1) * 1.6; }
      else if (now > nextGlance) { gxT = rnd(-2.3, 2.3); gyT = rnd(-1.1, 1.1); nextGlance = now + rnd(1100, 2300); }
      gx = gxT; gy = gyT;
    }
    if (Math.abs(gx - gxS) > 0.08 || Math.abs(gy - gyS) > 0.08) {
      gxS = gx; gyS = gy; root.style.setProperty('--pfd-gx', gx.toFixed(2)); root.style.setProperty('--pfd-gy', gy.toFixed(2));
    }

    /* --- propulsion + state --- */
    var acc = clamp(Math.abs(V.v - lastV) / dt / (VMAX * 2.2), 0, 1); lastV = V.v;
    th = sm(th, 0.12 + 0.55 * speed + 0.33 * acc, dt, 0.15);
    if (Math.abs(th - (root._th || 0)) > 0.012) { root._th = th; root.style.setProperty('--pfd-th', th.toFixed(3)); }
    var stn = speed > 0.07 ? 'fly' : 'hover';
    if (stn !== lastState) { lastState = stn; root.setAttribute('data-state', stn); }

    /* --- render --- */
    root.style.transform = 'translate3d(' + (x - rx).toFixed(2) + 'px,' + (y - ry).toFixed(2) + 'px,0)';
    tilt.style.transform = 'perspective(260px) rotateZ(' + (roll + kick).toFixed(2) + 'deg) rotateY(' + yaw.toFixed(2) + 'deg) rotateX(' + pitch.toFixed(2) + 'deg)';
    var lift = clamp((p[1] - y) / 10 + 0.0, -1, 1);
    shadow.style.transform = 'translateX(-50%) scale(' + (1 - lift * 0.12 - speed * 0.06).toFixed(3) + ',' + (1 - lift * 0.12).toFixed(3) + ')';
    shadow.style.opacity = (0.8 - speed * 0.2 + lift * 0.1).toFixed(2);
    if (!root.hasAttribute('data-ready')) { root.setAttribute('data-ready', ''); }
  }

  /* ------------------------------------------------------------------ */
  /* Lifecycle                                                           */
  /* ------------------------------------------------------------------ */
  function place() {                                       // static placement (reduced motion / before flight)
    var p = posAt(S);
    root.style.transform = 'translate3d(' + (p[0] - rx).toFixed(2) + 'px,' + (p[1] - ry).toFixed(2) + 'px,0)';
    tilt.style.transform = 'perspective(260px)';
    root.setAttribute('data-state', 'hover');
    root.setAttribute('data-ready', '');
  }
  function run() {
    if (raf || document.hidden) { return; }
    last = performance.now(); raf = requestAnimationFrame(frame);
  }
  function halt() { if (raf) { cancelAnimationFrame(raf); raf = 0; } }
  function refresh() {                                     // layout changed (resize, fonts, error message...)
    var hadPath = PLEN > 0, px = x, py = y;
    build();
    if (!hadPath) { S = PLEN * 0.08; target = S; V.v = 0; var q = posAt(S); x = q[0]; y = q[1]; beginHover(performance.now(), true); }
    else { S = nearestS(px, py); target = S; V.v = 0; if (mode === 'travel') { beginHover(performance.now(), true); } }
    if (attendKey) { target = attendTarget(attendKey === 'user' ? user : pass); mode = 'attend'; }
    if (reduced()) { halt(); place(); } else { run(); }
  }
  var rzT = 0;
  function queueRefresh() { clearTimeout(rzT); rzT = setTimeout(refresh, 120); }
  window.addEventListener('resize', queueRefresh);
  window.addEventListener('orientationchange', queueRefresh);
  window.addEventListener('load', queueRefresh);
  if (window.ResizeObserver) { try { new ResizeObserver(queueRefresh).observe(card); } catch (e) { /* ignore */ } }
  if (document.fonts && document.fonts.ready) { document.fonts.ready.then(queueRefresh); }
  document.addEventListener('visibilitychange', function () { if (document.hidden) { halt(); } else if (!reduced()) { run(); } });
  window.addEventListener('pageshow', function () { sync(); queueRefresh(); });
  if (mq) {
    var onMq = function () { if (reduced()) { halt(); if (PLEN) { place(); } } else if (PLEN) { run(); } };
    if (mq.addEventListener) { mq.addEventListener('change', onMq); } else if (mq.addListener) { mq.addListener(onMq); }
  }

  sync();
  refresh();
  blinkT = setTimeout(blink, rnd(1800, 3500));
  setTimeout(queueRefresh, 750);                           // card entrance animation / logo size settled
})();
</script>
</body>
</html>