<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="shortcut icon" type="image/webp" href="assets/logo1.webp">
<title>Request an account - {{ APP_NAME }}</title>
<style>
:root{--g-900:#0b2415;--g-800:#143d24;--g-700:#1c5232;--g-600:#2a6b42;--g-500:#3b8558;--gold:#d9a72b;--ink:#16261c;--muted:#5f6f65;--line:#d5ddd8;--bg-soft:#f3f6f4;--ease-out:cubic-bezier(.22,.9,.3,1)}
*{box-sizing:border-box}
html,body{height:100%}
input,button,textarea{font-family:inherit}
body{margin:0;min-height:100vh;overflow-x:hidden;position:relative;display:flex;align-items:flex-start;justify-content:center;padding:28px 12px;font-family:Barlow,Bahnschrift,'Segoe UI',Roboto,Arial,sans-serif;color:var(--ink);
  background:radial-gradient(1100px 620px at 12% 8%,rgba(59,133,88,.42),transparent 60%),radial-gradient(900px 560px at 92% 92%,rgba(217,167,43,.14),transparent 62%),radial-gradient(700px 500px at 85% 10%,rgba(42,107,66,.35),transparent 60%),linear-gradient(155deg,#0b2415 0%,#143d24 48%,#0e2f1c 100%);background-attachment:fixed}
.bg{position:fixed;inset:0;z-index:0;pointer-events:none;overflow:hidden}
.bg .scene{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center bottom}
.bg::after{content:"";position:absolute;inset:0;background:radial-gradient(ellipse at center,rgba(6,16,12,.55),transparent 62%)}

.card{position:relative;z-index:1;width:100%;max-width:460px;margin:auto 0;background:rgba(255,255,255,.97);border:1px solid rgba(255,255,255,.55);border-radius:18px;box-shadow:0 30px 70px -20px rgba(0,0,0,.55),0 8px 24px rgba(0,0,0,.25);padding:0 34px 24px;overflow:hidden;animation:cardIn .6s var(--ease-out) backwards}
@keyframes cardIn{from{opacity:0;transform:translateY(18px) scale(.97)}to{opacity:1;transform:none}}
.card::before{content:"";display:block;height:5px;margin:0 -34px 24px;background:linear-gradient(90deg,var(--g-800),var(--g-500) 55%,var(--gold))}
.brand{text-align:center;margin-bottom:16px}
.brand img{width:72px;max-width:30vw;height:auto;display:block;margin:2px auto 8px;filter:drop-shadow(0 0 10px rgba(59,133,88,.35))}
.brand .name{font-family:Oswald,Bahnschrift,'Arial Narrow',sans-serif;margin:0;font-size:24px;line-height:1;letter-spacing:.14em;font-weight:700;color:var(--g-800)}

.steps{display:flex;align-items:center;gap:6px;margin:0 0 6px}
.steps i{flex:1;height:4px;border-radius:4px;background:#dfe7e2}
.steps i.on{background:linear-gradient(90deg,var(--g-600),var(--g-500))}
.kicker{margin:0 0 14px;font-size:11px;font-weight:800;letter-spacing:.18em;color:var(--g-600);text-transform:uppercase}
h2{margin:0 0 6px;font-family:Oswald,Bahnschrift,sans-serif;font-size:23px;letter-spacing:.04em;color:var(--g-800)}
.lead{margin:0 0 18px;font-size:14px;line-height:1.5;color:var(--muted)}

.err,.info{display:flex;align-items:flex-start;gap:10px;border-radius:10px;padding:11px 13px;margin-bottom:14px;font-size:14px;line-height:1.35}
.err{background:#fdecec;border:1px solid #e3a3a3;color:#8a1f1f;animation:shake .4s ease-in-out}
.info{background:#ecfdf5;border:1px solid #a7f3d0;color:#047857}
.dev{margin-bottom:14px;padding:9px 12px;border:1px dashed #d9a72b;background:#fff8e1;border-radius:10px;font-size:12.5px;color:#6b4e00}
.dev b{font-size:15px;letter-spacing:.2em}
@keyframes shake{0%,100%{transform:translateX(0)}25%{transform:translateX(-5px)}50%{transform:translateX(5px)}75%{transform:translateX(-3px)}}

.field{margin-bottom:13px}
.field label{display:block;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--g-800);margin-bottom:6px}
.field .hint{margin-top:5px;font-size:12px;color:var(--muted)}
.control{position:relative}
.control input{width:100%;height:48px;padding:0 14px;font-size:16px;color:var(--ink);background:#fff;border:1.5px solid var(--line);border-radius:12px;outline:none;transition:border-color .2s,box-shadow .2s}
.control input::placeholder{color:#8a978f}
.control input:hover{border-color:#b5c2ba}
.control input:focus{border-color:var(--g-500);box-shadow:0 0 0 4px rgba(59,133,88,.20),0 0 14px rgba(59,133,88,.18)}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.showpw{display:inline-flex;align-items:center;gap:8px;margin:0 0 16px;font-size:13px;color:var(--muted);cursor:pointer;user-select:none}
.showpw input{width:16px;height:16px;accent-color:var(--g-700)}

.btn{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:center;gap:10px;width:100%;height:52px;border:0;border-radius:12px;cursor:pointer;background:linear-gradient(180deg,var(--g-700),var(--g-800));background-color:#143d24;color:#fff;font-size:15px;font-weight:800;letter-spacing:.2em;box-shadow:0 8px 18px -6px rgba(20,61,36,.65);transition:transform .15s,box-shadow .15s,filter .15s}
.btn:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 14px 24px -8px rgba(20,61,36,.7);filter:brightness(1.08)}
.btn:active{transform:translateY(1px) scale(.99)}
.btn:disabled{cursor:not-allowed;opacity:.8}
.btn:focus-visible,.link:focus-visible,.showpw input:focus-visible,.code:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
.btn.ghost{background:#fff;color:var(--g-700);border:1.5px solid var(--line);box-shadow:none;height:46px;font-size:13px}
.btn.ghost:hover:not(:disabled){background:var(--bg-soft);transform:none;filter:none;box-shadow:none}
.actions{display:grid;gap:10px;margin-top:6px}
form{margin:0}

.code{width:100%;height:60px;text-align:center;font-size:28px;font-weight:800;letter-spacing:.5em;padding:0 0 0 .5em;color:var(--g-800);border:2px solid var(--line);border-radius:12px;background:#f7faf8;outline:none;transition:border-color .15s,box-shadow .15s}
.code:focus{border-color:var(--g-500);box-shadow:0 0 0 4px rgba(59,133,88,.18);background:#fff}
.mailbox{display:flex;align-items:center;gap:12px;padding:11px 14px;margin:0 0 16px;border:1px solid #cce5d4;border-radius:12px;background:#f1f9f3;color:var(--g-800)}
.mailbox small{display:block;font-size:10px;letter-spacing:.15em;color:var(--muted);font-weight:700;margin-bottom:2px}
.mailbox strong{font-size:14px;overflow-wrap:anywhere}
.link{background:none;border:0;padding:6px;cursor:pointer;font-size:13px;font-weight:700;color:var(--g-600);text-decoration:underline;border-radius:6px}
.link:hover{color:var(--g-800)}
.link:disabled{opacity:.5;cursor:not-allowed;text-decoration:none}
.center{text-align:center}

.wait{display:flex;align-items:center;gap:10px;margin:0 0 6px}
.wait .pulse{width:12px;height:12px;border-radius:50%;background:var(--gold);box-shadow:0 0 0 0 rgba(217,167,43,.6);animation:pulse 1.8s infinite}
.wait.bad .pulse{background:#c0392b;animation:none}
@keyframes pulse{70%{box-shadow:0 0 0 12px rgba(217,167,43,0)}100%{box-shadow:0 0 0 0 rgba(217,167,43,0)}}
.tl{list-style:none;margin:16px 0 20px;padding:0}
.tl li{position:relative;display:flex;gap:12px;padding:0 0 16px 0;font-size:14px;line-height:1.45;color:var(--ink)}
.tl li:last-child{padding-bottom:0}
.tl li::before{content:"";position:absolute;left:13px;top:28px;bottom:2px;width:2px;background:#dfe7e2}
.tl li:last-child::before{display:none}
.tl .n{flex:0 0 28px;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;background:#eef2ee;color:#6b7a71;border:2px solid #dfe7e2}
.tl .done .n{background:var(--g-600);border-color:var(--g-600);color:#fff}
.tl .now .n{background:#fff8e1;border-color:var(--gold);color:#8a5a00}
.tl .t b{display:block;font-size:14px;color:var(--g-800)}
.tl .t span{display:block;color:var(--muted);font-size:13px}
.tl .upcoming .t b,.tl .upcoming .t span{color:#8a978f}
.reason{margin:0 0 14px;padding:10px 12px;border-radius:10px;background:#fdecec;border:1px solid #e3a3a3;color:#8a1f1f;font-size:14px}
.signin{margin-top:16px;text-align:center;font-size:14px;color:var(--muted)}
.signin a{font-weight:700;color:var(--g-700)}
@media (max-width:520px){body{padding:14px 0}.card{width:93%;padding:0 20px 20px;border-radius:16px}.card::before{margin:0 -20px 20px}.row2{grid-template-columns:1fr}.code{font-size:24px;letter-spacing:.4em;padding-left:.4em}}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}}
</style>
</head>
<body>
<div class="bg" aria-hidden="true"><img class="scene" src="assets/fuel0103.svg" alt="" decoding="async"></div>

<main class="card">
  <div class="brand">
    <img src="assets/logo.webp" alt="PA FUEL logo">
    <p class="name">PA FUEL 118</p>
  </div>

  <div class="steps" aria-hidden="true"><i class="on"></i><i class="{{ $step >= 2 ? 'on' : '' }}"></i><i class="{{ $step >= 3 ? 'on' : '' }}"></i></div>
  <p class="kicker">Step {{ $step }} of 3</p>

  @if ($err !== '')<div class="err" role="alert">{{ $err }}</div>@endif
  @if ($info !== '')<div class="info" role="status">{{ $info }}</div>@endif

  {{-- ============ STEP 1: request an account ============ --}}
  @if ($step === 1)
  <h2>Request an account</h2>
  <p class="lead">Enter your details. An administrator must approve your account before you can use the system.</p>
  <form method="post" id="regForm" autocomplete="on">
    <input type="hidden" name="csrf" value="{{ $csrf }}">
    <input type="hidden" name="action" value="submit">
    <div class="field"><label for="rName">Full name</label><div class="control"><input id="rName" name="name" type="text" maxlength="60" value="{{ $old['name'] }}" autocomplete="name" required autofocus></div></div>
    <div class="field"><label for="rUser">Username</label><div class="control"><input id="rUser" name="username" type="text" maxlength="30" pattern="[A-Za-z0-9_.\-]{3,30}" value="{{ $old['username'] }}" autocomplete="username" autocapitalize="none" spellcheck="false" required></div><div class="hint">3-30 characters: letters, numbers, periods, underscores, hyphens.</div></div>
    <div class="field"><label for="rEmail">Email</label><div class="control"><input id="rEmail" name="email" type="email" maxlength="190" value="{{ $old['email'] }}" placeholder="example@gmail.com" autocomplete="email" required></div><div class="hint">A verification code will be sent to this address.</div></div>
    <div class="row2">
      <div class="field"><label for="rPw">Password</label><div class="control"><input id="rPw" name="password" type="password" minlength="6" autocomplete="new-password" required></div></div>
      <div class="field"><label for="rCf">Confirm password</label><div class="control"><input id="rCf" name="confirm" type="password" minlength="6" autocomplete="new-password" required></div></div>
    </div>
    <label class="showpw"><input type="checkbox" id="showPw"> Show passwords</label>
    <div class="field"><label for="rAccess">Role / what you need to access</label><div class="control"><input id="rAccess" name="access" type="text" maxlength="300" value="{{ $old['access'] }}" placeholder="e.g. Operator - creating loading tickets" required></div><div class="hint">The administrator uses this to decide which role to assign you.</div></div>
    <div class="actions"><button class="btn" type="submit" id="goBtn">CONTINUE</button></div>
  </form>
  <p class="signin">Already have an account? <a href="login.php">Sign in</a></p>

  {{-- ============ STEP 2: verify the email ============ --}}
  @elseif ($step === 2)
  <h2>Verify your account</h2>
  <p class="lead">Enter the 6-digit verification code we sent to your email. The code expires in 10 minutes.</p>
  <div class="mailbox"><span aria-hidden="true">✉</span><span><small>CODE SENT TO</small><strong>{{ $row['email'] }}</strong></span></div>
  @if ($devCode !== '')<div class="dev">Local development mode: email sending is skipped. Your code is <b>{{ $devCode }}</b></div>@endif
  <form method="post" id="verifyForm">
    <input type="hidden" name="csrf" value="{{ $csrf }}">
    <input type="hidden" name="action" value="verify">
    <input class="code" id="rCode" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="••••••" autocomplete="one-time-code" aria-label="Verification code" required autofocus>
    <div class="actions"><button class="btn" type="submit" id="vBtn">VERIFY CODE</button></div>
  </form>
  <div class="actions" style="grid-template-columns:1fr 1fr;margin-top:10px">
    <form method="post"><input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="resend"><button class="btn ghost" type="submit" id="resendBtn" data-wait="{{ (int)$resendWait }}" {!! $resendWait > 0 ? 'disabled' : '' !!}>RESEND CODE</button></form>
    <form method="post"><input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="restart"><button class="btn ghost" type="submit">CHANGE EMAIL</button></form>
  </div>

  {{-- ============ STEP 3: waiting for admin approval ============ --}}
  @else
  @php $st3 = (string)$row['status']; @endphp
  @if ($st3 === 'REJECTED')
  <div class="wait bad"><span class="pulse" aria-hidden="true"></span><h2 style="margin:0">Request not approved</h2></div>
  <p class="lead">Your email ({{ $row['email'] }}) was verified, but the administrator did not approve this request.</p>
  @if (!empty($row['reject_reason']))<div class="reason"><b>Reason:</b> {{ $row['reject_reason'] }}</div>@endif
  @elseif ($st3 === 'APPROVED')
  <div class="wait"><span class="pulse" aria-hidden="true" style="background:#2a6b42;animation:none"></span><h2 style="margin:0">Account approved</h2></div>
  <p class="lead">Your account has been approved. You can now sign in with your email address{{ !empty($row['assigned_username']) ? ' or the username ' . $row['assigned_username'] : '' }}.</p>
  @else
  <div class="wait"><span class="pulse" aria-hidden="true"></span><h2 style="margin:0">Waiting for admin approval</h2></div>
  <p class="lead">Your email ({{ $row['email'] }}) is verified. You cannot login yet until an administrator approves your account.</p>
  @endif

  <ol class="tl">
    <li class="done"><span class="n">1</span><span class="t"><b>Account details sent</b></span></li>
    <li class="done"><span class="n">2</span><span class="t"><b>Email verified</b></span></li>
    <li class="{{ $st3 === 'PENDING' ? 'now' : 'done' }}"><span class="n">3</span><span class="t"><b>Admin review</b><span>The administrator assigns your role and activates your account, or rejects the request with a reason.</span></span></li>
    <li class="{{ $st3 === 'APPROVED' ? 'done' : 'upcoming' }}"><span class="n">4</span><span class="t"><b>You sign in and see the dashboard for your role</b></span></li>
  </ol>
  <form method="post"><input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="finish"><div class="actions"><button class="btn" type="submit">BACK TO SIGN IN</button></div></form>
  @if ($st3 === 'REJECTED')<form method="post" class="center" style="margin-top:8px"><input type="hidden" name="csrf" value="{{ $csrf }}"><input type="hidden" name="action" value="restart"><button class="link" type="submit">Submit a new request</button></form>@endif
  @endif
</main>

<script>
(function(){
  var sp=document.getElementById('showPw');
  if(sp){sp.addEventListener('change',function(){['rPw','rCf'].forEach(function(id){var e=document.getElementById(id);if(e)e.type=sp.checked?'text':'password';});});}
  var code=document.getElementById('rCode');
  if(code){code.addEventListener('input',function(){code.value=code.value.replace(/\D/g,'').slice(0,6);});}
  function busy(f,b,t){if(!f||!b)return;f.addEventListener('submit',function(){setTimeout(function(){b.disabled=true;b.textContent=t;},0);});}
  busy(document.getElementById('regForm'),document.getElementById('goBtn'),'PLEASE WAIT...');
  busy(document.getElementById('verifyForm'),document.getElementById('vBtn'),'VERIFYING...');
  window.addEventListener('pageshow',function(){var g=document.getElementById('goBtn'),v=document.getElementById('vBtn');if(g){g.disabled=false;g.textContent='CONTINUE';}if(v){v.disabled=false;v.textContent='VERIFY CODE';}});
  var rb=document.getElementById('resendBtn');
  if(rb){var left=parseInt(rb.getAttribute('data-wait')||'0',10)||0;
    function paint(){rb.disabled=left>0;rb.textContent=left>0?'RESEND CODE ('+left+'s)':'RESEND CODE';}
    paint();
    if(left>0){var end=Date.now()+left*1000,t=setInterval(function(){left=Math.max(0,Math.ceil((end-Date.now())/1000));paint();if(!left)clearInterval(t);},250);}}
})();
</script>
</body>
</html>
