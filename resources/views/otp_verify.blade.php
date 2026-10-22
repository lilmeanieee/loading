<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" type="image/webp" href="assets/logo1.webp"><title>Verification - {{ APP_NAME }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&family=Barlow:wght@400;500;600&family=JetBrains+Mono:wght@700;800&display=swap" rel="stylesheet">
<style>
:root{--g9:#0e2c19;--g8:#143d24;--g6:#1f4d2e;--g5:#3b8558;--gold:#d9a72b;--ink:#16261c;--muted:#5f6f65;--line:#cbd6cf}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;background:radial-gradient(ellipse at 20% 0%,#1f5a35 0%,#143d24 45%,#0b2214 100%);font-family:'Barlow','Segoe UI',Roboto,Arial,sans-serif;color:var(--ink);-webkit-font-smoothing:antialiased}
.card{width:100%;max-width:440px;background:#fff;border-radius:18px;padding:30px 28px 24px;box-shadow:0 30px 70px -20px rgba(0,0,0,.6);animation:rise .5s ease-out both}
.top{height:5px;margin:-30px -28px 24px;border-radius:18px 18px 0 0;background:linear-gradient(90deg,var(--g8),var(--g5) 55%,var(--gold))}
img.logo{width:84px;max-width:34vw;height:auto;display:block;margin:2px auto 12px}
.brand{text-align:center;color:var(--g8);font-family:'Oswald','Bahnschrift','Arial Narrow',sans-serif;font-size:32px;font-weight:700;letter-spacing:.16em;line-height:1;text-transform:uppercase}
.rule{width:44px;height:3px;border-radius:3px;background:var(--gold);margin:12px auto 12px}
.kicker{text-align:center;font-family:'Oswald','Bahnschrift',sans-serif;font-weight:500;letter-spacing:.28em;font-size:13px;color:var(--g6);text-transform:uppercase}
.sub{text-align:center;color:var(--muted);font-size:15.5px;line-height:1.55;margin:10px 0 22px;font-weight:500}
.msg{padding:10px 12px;border-radius:9px;background:#fde5e5;border:1px solid #d99;color:#b91c1c;margin-bottom:14px;font-size:14px;font-weight:500}
.msg-success{background:#ecfdf5;border:1px solid #a7f3d0;color:#047857}.email-destination{display:flex;align-items:center;justify-content:center;gap:12px;padding:12px 14px;margin:-7px 0 18px;border:1px solid #cce5d4;border-radius:12px;background:#f1f9f3;color:var(--g8)}.email-icon{font-size:22px;color:var(--g5)}.email-destination small{display:block;font-size:10px;letter-spacing:.15em;color:var(--muted);font-weight:700;margin-bottom:3px}.email-destination strong{font-size:14px;overflow-wrap:anywhere}.email-check{display:grid;place-items:center;width:23px;height:23px;border-radius:50%;background:#d9fbe6;color:#15803d;font-weight:800}.msg:not(.msg-success){animation:otp-shake .38s ease-in-out}.success-screen{position:fixed;inset:0;z-index:99;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(8,29,17,.94);backdrop-filter:blur(10px);animation:fade-in .22s ease-out}.success-panel{width:100%;max-width:360px;text-align:center;color:#eaf7ee;background:linear-gradient(145deg,#143d24,#0e2c19);border:1px solid rgba(163,230,53,.35);border-radius:22px;padding:34px 24px;box-shadow:0 25px 80px rgba(0,0,0,.4)}.success-mark{width:94px;height:94px;margin:0 auto 20px;border-radius:50%;display:grid;place-items:center;background:rgba(101,214,154,.12);border:2px solid #65D69A;animation:pop-in .45s cubic-bezier(.2,.9,.25,1.3) both}.success-mark svg{width:60px;height:60px}.success-mark path{stroke-dasharray:70;stroke-dashoffset:70;animation:draw-check .5s .25s ease forwards}.success-panel h2{margin:0 0 8px;font-family:'Oswald',sans-serif;letter-spacing:.04em;color:#A3E635;font-size:25px}.success-panel p{margin:0;color:#c9dfd0;font-size:14px}.success-track{height:3px;background:rgba(184,207,192,.18);border-radius:4px;margin-top:24px;overflow:hidden}.success-track span{display:block;height:100%;width:0;background:#A3E635;animation:progress 1.05s linear forwards}@keyframes draw-check{to{stroke-dashoffset:0}}@keyframes pop-in{from{opacity:0;transform:scale(.65)}to{opacity:1;transform:scale(1)}}@keyframes fade-in{from{opacity:0}to{opacity:1}}@keyframes progress{to{width:100%}}@keyframes otp-shake{0%,100%{transform:translateX(0)}25%{transform:translateX(-5px)}50%{transform:translateX(5px)}75%{transform:translateX(-3px)}}
.otp{width:100%;height:64px;text-align:center;font-family:'JetBrains Mono',Consolas,'Courier New',monospace;font-size:30px;font-weight:800;letter-spacing:.5em;padding-left:.5em;color:var(--g8);border:2px solid var(--line);border-radius:12px;background:#f7faf8;transition:border-color .15s,box-shadow .15s}
.otp:focus{outline:0;border-color:var(--g5);box-shadow:0 0 0 4px rgba(59,133,88,.18);background:#fff}
.btn{width:100%;height:52px;border:0;border-radius:10px;background:linear-gradient(180deg,var(--g6),var(--g8));color:#fff;font-family:'Oswald','Bahnschrift',sans-serif;font-size:16px;font-weight:600;letter-spacing:.18em;cursor:pointer;margin-top:14px;transition:transform .12s,box-shadow .12s}
.btn:hover{transform:translateY(-1px);box-shadow:0 8px 18px -8px rgba(20,61,36,.8)}
.btn:disabled{opacity:.7;cursor:wait;transform:none}
.links{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px}
.links form{margin:0}
.links button{width:100%;border:1px solid var(--line);border-radius:9px;background:#fff;color:var(--g6);font-family:'Oswald','Bahnschrift',sans-serif;font-weight:500;font-size:13px;letter-spacing:.16em;cursor:pointer;padding:11px 8px;transition:background .15s}
.links button:hover{background:#eef4ef}
.small{text-align:center;color:#68766e;font-size:13px;margin-top:16px;line-height:1.5}
@keyframes rise{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
@media(max-width:420px){.brand{font-size:27px}.otp{font-size:26px;letter-spacing:.38em;padding-left:.38em}}
@media(prefers-reduced-motion:reduce){.card{animation:none}}

/* PA FUEL 118 premium OTP motion layer */
.email-destination{position:relative;overflow:hidden;animation:email-arrive .45s ease-out both}
.email-destination:before{content:"";position:absolute;inset:0 auto 0 0;width:3px;background:linear-gradient(180deg,#A3E635,#65D69A);transform:scaleY(0);transform-origin:top;animation:email-accent .45s .2s ease-out forwards}
.email-icon{display:inline-grid;place-items:center;animation:mail-bob 2.8s .5s ease-in-out infinite}
.email-check{animation:check-pop .38s .25s cubic-bezier(.2,.9,.25,1.3) both}
.logo{animation:logo-float 4s ease-in-out infinite;filter:drop-shadow(0 5px 10px rgba(20,61,36,.10))}
.otp{background:#f7faf8;background-image:none;caret-color:#1f7a43;box-shadow:inset 0 1px 2px rgba(14,44,25,.03);outline:none}
.otp:focus{border-color:#3b8558;box-shadow:0 0 0 3px rgba(59,133,88,.15),inset 0 1px 2px rgba(14,44,25,.03);animation:none}
.btn:disabled{display:inline-flex;align-items:center;justify-content:center;gap:9px}
.btn:disabled:before{content:"";width:14px;height:14px;border:2px solid rgba(255,255,255,.35);border-top-color:#A3E635;border-radius:50%;animation:otp-spin .7s linear infinite}
@keyframes email-arrive{from{opacity:0;transform:translateY(7px)}to{opacity:1;transform:translateY(0)}}
@keyframes email-accent{to{transform:scaleY(1)}}
@keyframes mail-bob{0%,100%{transform:translateY(0) rotate(0)}50%{transform:translateY(-2px) rotate(-3deg)}}
@keyframes check-pop{from{opacity:0;transform:scale(.55)}to{opacity:1;transform:scale(1)}}
@keyframes logo-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-2px)}}
@keyframes otp-focus{0%,100%{box-shadow:0 0 0 3px rgba(59,133,88,.10)}50%{box-shadow:0 0 0 4px rgba(59,133,88,.19)}}
@keyframes otp-spin{to{transform:rotate(360deg)}}
@media(prefers-reduced-motion:reduce){.card,.logo,.email-destination,.email-destination:before,.email-icon,.email-check,.otp:focus,.msg:not(.msg-success),.success-screen,.success-mark,.success-mark path,.success-track span,.btn:disabled:before{animation:none!important;transition:none!important}}

</style></head><body><main class="card"><div class="top"></div>
<img class="logo" src="assets/logo.webp" alt="PA FUEL 118 logo">
<div class="brand">PA FUEL 118</div><div class="rule"></div><div class="kicker">Security Verification</div>
<div class="sub">We've sent a 6-digit verification code to your registered email address. The code expires in 10 minutes.</div>
@if ($maskedEmail !== '')<div class="email-destination" aria-label="Verification code destination"><span class="email-icon" aria-hidden="true">✉</span><span><small>CODE SENT TO</small><strong>{{ $maskedEmail }}</strong></span><span class="email-check" aria-hidden="true">✓</span></div>@endif
@if ($msg!=='')<div class="msg{!! $ok ? ' msg-success' : '' !!}" role="alert">{{ $msg }}</div>@endif
<form method="post" id="otpForm"><input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="verify"><input id="otpInput" class="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="••••••" required autofocus><button class="btn" id="vbtn">VERIFY CODE</button></form>
<div class="links"><form method="post"><input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="resend"><button type="submit" id="resendBtn" {!! $otpWait>0 ? 'disabled' : '' !!}>RESEND CODE{!! $otpWait>0 ? ' ('.$otpWait.'s)' : '' !!}</button></form><form method="post" action="login.php"><input type="hidden" name="cancel" value="1"><button type="submit">CANCEL</button></form></div>
<div class="small" id="resendHint" data-wait="{!! (int)$otpWait !!}">A code is single-use and expires in 10 minutes. You can request another code every 10 seconds.</div></main>
@if ($verifiedSuccess)<div class="success-screen" role="status" aria-live="polite"><section class="success-panel"><div class="success-mark"><svg viewBox="0 0 64 64" aria-hidden="true"><path d="M14 33 L26 45 L50 20" fill="none" stroke="#A3E635" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg></div><h2>Verification Successful!</h2><p>Your identity is verified. Opening PA FUEL 118…</p><div class="success-track"><span></span></div></section></div><script>setTimeout(function(){window.location.replace('dashboard.php');},1100);</script>@endif
<script>(function(){var rf=document.querySelector('.links form'),rb=document.getElementById('resendBtn'),hint=document.getElementById('resendHint'),left=parseInt(hint.getAttribute('data-wait')||'0',10)||0;function paint(){rb.disabled=left>0;rb.textContent=left>0?'RESEND CODE ('+left+'s)':'RESEND CODE';}paint();if(left>0){var end=Date.now()+left*1000;var cd=setInterval(function(){left=Math.max(0,Math.ceil((end-Date.now())/1000));paint();if(left===0)clearInterval(cd);},200);}var f=document.getElementById('otpForm'),b=document.getElementById('vbtn'),i=f.otp;i.addEventListener('input',function(){i.value=i.value.replace(/\D/g,'').slice(0,6);});f.addEventListener('submit',function(){setTimeout(function(){b.disabled=true;b.textContent='VERIFYING...';},0);setTimeout(function(){b.disabled=false;b.textContent='VERIFY CODE';},15000);});window.addEventListener('pageshow',function(){b.disabled=false;b.textContent='VERIFY CODE';});})();</script></body></html>
