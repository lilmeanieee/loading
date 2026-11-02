<style>
.pfd-ov{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(14,38,22,.46);-webkit-backdrop-filter:blur(3px);backdrop-filter:blur(3px);opacity:0;transition:opacity .18s ease}
.pfd-ov.is-in{opacity:1}
.pfd-box{width:min(430px,100%);max-height:calc(100vh - 40px);display:flex;flex-direction:column;background:#fff;border-radius:16px;box-shadow:0 24px 70px rgba(12,40,22,.35);overflow:hidden;transform:translateY(14px) scale(.97);transition:transform .24s cubic-bezier(.22,1,.36,1);font:14px/1.5 system-ui,'Segoe UI',Arial,sans-serif;color:#1d2b22}
.pfd-ov.is-in .pfd-box{transform:none}
.pfd-bar{flex:0 0 5px;background:linear-gradient(90deg,#42a83d,#b0ef78)}
.pfd-ov.t-error .pfd-bar{background:linear-gradient(90deg,#c62828,#ef8a8a)}
.pfd-ov.t-warn .pfd-bar{background:linear-gradient(90deg,#d99a1f,#f6d37a)}
.pfd-ov.t-ask .pfd-bar{background:linear-gradient(90deg,#2f7d4a,#8fd0a0)}
.pfd-body{display:flex;gap:14px;align-items:flex-start;padding:22px 24px 6px;overflow:auto}
.pfd-ico{flex:0 0 42px;width:42px;height:42px;border-radius:50%;display:grid;place-items:center;background:#e6f5e8;color:#2e7d32}
.pfd-ico svg{width:23px;height:23px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.pfd-ov.t-error .pfd-ico{background:#fdeaea;color:#c62828}
.pfd-ov.t-warn .pfd-ico{background:#fff4d6;color:#b26a00}
.pfd-ov.t-ask .pfd-ico{background:#e4f3ea;color:#2f7d4a}
.pfd-ov.is-danger .pfd-ico{background:#fdeaea;color:#c62828}
.pfd-ov.is-danger .pfd-bar{background:linear-gradient(90deg,#c62828,#ef8a8a)}
.pfd-txt{min-width:0;flex:1}
.pfd-title{margin:2px 0 6px;font-size:17px;font-weight:700;color:#143d24;line-height:1.3}
.pfd-msg{margin:0;white-space:pre-line;overflow-wrap:anywhere;color:#44564a}
.pfd-foot{display:flex;justify-content:flex-end;gap:10px;padding:18px 24px 22px}
.pfd-btn{appearance:none;border:1px solid transparent;border-radius:10px;padding:10px 20px;min-width:92px;font:700 13px/1 system-ui,'Segoe UI',Arial,sans-serif;letter-spacing:.02em;cursor:pointer;transition:transform .12s ease,box-shadow .2s ease,background .2s ease}
.pfd-btn:active{transform:scale(.97)}
.pfd-btn:focus-visible{outline:3px solid rgba(66,168,61,.45);outline-offset:2px}
.pfd-ok{background:linear-gradient(180deg,#2f8f3f,#1e6b2e);color:#fff;box-shadow:0 6px 16px rgba(30,107,46,.28)}
.pfd-ok:hover{box-shadow:0 8px 20px rgba(30,107,46,.38)}
.pfd-ov.t-error .pfd-ok,.pfd-ov.is-danger .pfd-ok{background:linear-gradient(180deg,#d23a3a,#a82020);box-shadow:0 6px 16px rgba(168,32,32,.28)}
.pfd-ov.t-warn .pfd-ok{background:linear-gradient(180deg,#e0a526,#b97c0c);box-shadow:0 6px 16px rgba(185,124,12,.28)}
.pfd-cancel{background:#f1f5f2;color:#3b4d41;border-color:#d7e0d9}
.pfd-cancel:hover{background:#e6ece7}
@media (max-width:480px){.pfd-foot{flex-direction:column-reverse}.pfd-btn{width:100%}}
@media (prefers-reduced-motion:reduce){.pfd-ov,.pfd-box,.pfd-btn{transition:none!important}}
</style>
<script>
/* Styled replacement for the browser's alert() / confirm() popups (all pages). Also available as pfAlert(msg) and pfConfirm(msg) -> Promise. */
(function () {
  if (window.__pfDialogs) { return; }
  window.__pfDialogs = true;

  var nativeConfirm = window.confirm.bind(window);
  var queue = [], busy = false;

  var ICONS = {
    ok: '<path d="M20 6 9 17l-5-5"/>',
    error: '<circle cx="12" cy="12" r="9"/><path d="m15 9-6 6M9 9l6 6"/>',
    warn: '<path d="M12 3 2 20h20z"/><path d="M12 10v5M12 18h.01"/>',
    ask: '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 0 1 5 .5c0 1.7-2.5 2-2.5 3.5M12 17h.01"/>'
  };

  function kindOf(msg) {
    var s = String(msg);
    if (/not generated|could not|couldn't|failed|error|invalid|denied|not allowed|already exists|unable/i.test(s)) { return 'error'; }
    if (/success|created|saved|submitted|approved|deleted|sent/i.test(s)) { return 'ok'; }
    return 'warn';
  }
  var TITLES = { ok: 'Success', error: 'Something went wrong', warn: 'Please check', ask: 'Please confirm' };

  function el(tag, cls, html) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (html != null) { n.innerHTML = html; }
    return n;
  }

  function open(job) {
    var prev = document.activeElement;
    var isAsk = job.mode === 'confirm';
    var danger = isAsk && /delete|remove|decline|reject|clear|discard|cannot be undone|can't be undone/i.test(job.msg);
    var type = isAsk ? 'ask' : (job.type || kindOf(job.msg));

    var ov = el('div', 'pfd-ov t-' + type + (danger ? ' is-danger' : ''));
    var box = el('div', 'pfd-box');
    box.setAttribute('role', isAsk ? 'alertdialog' : 'dialog');
    box.setAttribute('aria-modal', 'true');
    var titleId = 'pfd-t' + Date.now(), msgId = 'pfd-m' + Date.now();
    box.setAttribute('aria-labelledby', titleId);
    box.setAttribute('aria-describedby', msgId);

    var icon = (danger ? 'warn' : type);
    var title = job.title || (danger ? 'Are you sure?' : TITLES[type]);

    box.appendChild(el('div', 'pfd-bar'));
    var body = el('div', 'pfd-body');
    body.appendChild(el('div', 'pfd-ico', '<svg viewBox="0 0 24 24" aria-hidden="true">' + ICONS[icon] + '</svg>'));
    var txt = el('div', 'pfd-txt');
    var h = el('h2', 'pfd-title'); h.id = titleId; h.textContent = title;
    var p = el('p', 'pfd-msg'); p.id = msgId; p.textContent = String(job.msg);
    txt.appendChild(h); txt.appendChild(p); body.appendChild(txt); box.appendChild(body);

    var foot = el('div', 'pfd-foot');
    var cancel = null;
    if (isAsk) {
      cancel = el('button', 'pfd-btn pfd-cancel'); cancel.type = 'button'; cancel.textContent = job.cancelText || 'Cancel';
      foot.appendChild(cancel);
    }
    var ok = el('button', 'pfd-btn pfd-ok'); ok.type = 'button';
    ok.textContent = job.okText || (isAsk ? (danger ? 'Yes, continue' : 'Confirm') : 'OK');
    foot.appendChild(ok); box.appendChild(foot); ov.appendChild(box);

    var done = false;
    function close(result) {
      if (done) { return; }
      done = true;
      document.removeEventListener('keydown', onKey, true);
      ov.classList.remove('is-in');
      setTimeout(function () {
        if (ov.parentNode) { ov.parentNode.removeChild(ov); }
        if (!document.querySelector('.pfd-ov')) { document.documentElement.style.overflow = ''; }
        if (prev && prev.focus && document.contains(prev)) { try { prev.focus(); } catch (e) {} }
        job.resolve(result);
        busy = false; next();
      }, 160);
    }
    function onKey(e) {
      if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(false); return; }
      if (e.key === 'Tab') {
        var f = [cancel, ok].filter(Boolean), i = f.indexOf(document.activeElement);
        e.preventDefault();
        f[(i + (e.shiftKey ? f.length - 1 : 1)) % f.length].focus();
      }
    }
    ok.addEventListener('click', function () { close(true); });
    if (cancel) { cancel.addEventListener('click', function () { close(false); }); }
    ov.addEventListener('mousedown', function (e) { if (e.target === ov) { close(false); } });
    document.addEventListener('keydown', onKey, true);

    document.documentElement.style.overflow = 'hidden';
    document.body.appendChild(ov);
    void ov.offsetWidth;
    ov.classList.add('is-in');
    (danger && cancel ? cancel : ok).focus();
  }

  function next() {
    if (busy || !queue.length) { return; }
    busy = true;
    var job = queue.shift();
    if (document.body) { open(job); } else { busy = false; queue.unshift(job); document.addEventListener('DOMContentLoaded', next, { once: true }); }
  }

  function show(job) {
    return new Promise(function (resolve) {
      job.resolve = resolve;
      queue.push(job);
      /* Open on the next tick so code that runs right after alert() (for example focusing the bad field) finishes first. */
      setTimeout(next, 0);
    });
  }

  window.pfAlert = function (msg, opts) { opts = opts || {}; return show({ mode: 'alert', msg: msg, title: opts.title, okText: opts.okText, type: opts.type }); };
  window.pfConfirm = function (msg, opts) { opts = opts || {}; return show({ mode: 'confirm', msg: msg, title: opts.title, okText: opts.okText, cancelText: opts.cancelText }); };

  window.alert = function (msg) { window.pfAlert(msg === undefined ? '' : msg); };

  /* confirm() must answer immediately, a styled dialog cannot. So the first call cancels the action, shows the dialog and,
     if the person confirms, repeats the same click / form submit once with the answer already "yes". */
  window.confirm = function (msg) {
    var ev = window.event, target = ev && ev.target;
    if (!ev || !target || !target.nodeType || (ev.type !== 'submit' && ev.type !== 'click')) { return nativeConfirm(msg); }
    if (target.__pfOk) { target.__pfOk = false; return true; }
    var type = ev.type, submitter = ev.submitter || null;
    window.pfConfirm(msg).then(function (yes) {
      if (!yes) { return; }
      target.__pfOk = true;
      try {
        if (type === 'submit') {
          if (target.requestSubmit) { target.requestSubmit(submitter || undefined); } else { target.submit(); }
        } else {
          target.click();
        }
      } finally {
        setTimeout(function () { target.__pfOk = false; }, 0);
      }
    });
    return false;
  };
})();
</script>