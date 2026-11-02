@php
    /* Built-in DR / WC. Paper size and every text position below come from the Word templates (FORMAT FOR DR / FORMAT FOR WITHDRAWAL CERTIFICATE),
       measured in points from the top-left corner of the page, so the printout lands exactly where the Word printout did. ALL text is black. */
    $isDr  = ($docType === 'DR');
    $W     = $isDr ? 473.4425 : 530.1638;
    $H     = $isDr ? 598.1953 : 612;
    $tno   = (int)$t['no'];
    $pages = $isDr ? $docState['drs'] : [['idx' => 0, 'dr_no' => 0, 'company' => '', 'f' => $docState['wc']['f']]];
    $ed = function (string $k, $v, string $ph = '') {
        return '<span class="ed" contenteditable="true" spellcheck="false" data-f="' . e($k) . '" data-ph="' . e($ph) . '">' . e((string)$v) . '</span>';
    };
    $title = $isDr ? 'DELIVERY RECEIPT' : 'WITHDRAWAL CERTIFICATE';
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $docType }} - Loading Ticket {{ $tno }} - {{ $t['plate'] ?? '' }}</title>
<style>
    @page { size: {{ $W }}pt {{ $H }}pt; margin: 0; }
    *{box-sizing:border-box}
    html,body{margin:0;padding:0}
    body{background:#6b6b6b;font-family:Calibri,Carlito,'Segoe UI',Arial,sans-serif;color:#000}

    /* ---------- screen toolbar ---------- */
    .bar{position:sticky;top:0;z-index:10;background:#222;color:#fff;padding:8px 12px;font:14px/1.3 'Segoe UI',Arial,sans-serif;display:flex;flex-wrap:wrap;gap:8px 10px;align-items:center;justify-content:center}
    .bar .ttl{font-weight:bold;letter-spacing:.3px}
    .bar .btn{display:inline-block;padding:7px 14px;border:0;border-radius:5px;background:#fff;color:#000;font:bold 14px 'Segoe UI',Arial,sans-serif;cursor:pointer;text-decoration:none}
    .bar .btn.go{background:#1f4d2e;color:#fff}
    .bar .btn.alt{background:#8a5a00;color:#fff}
    .bar .btn.x{background:#c62828;color:#fff}
    .bar .btn:disabled{opacity:.6;cursor:wait}
    .bar .zl{display:inline-block;min-width:52px;text-align:center;font-weight:bold}
    .hint{background:#333;color:#ddd;text-align:center;padding:5px 10px;font:12px 'Segoe UI',Arial,sans-serif}
    .hint b{background:#fff7b0;color:#000;padding:0 4px}
    #msg{font-weight:bold;color:#9fe3a8}

    .gate{display:none;max-width:420px;margin:60px auto;background:#fff;border-radius:8px;padding:22px 24px;font:15px 'Segoe UI',Arial,sans-serif;box-shadow:0 4px 18px rgba(0,0,0,.5)}
    .gate h2{margin:0 0 6px;font-size:18px}
    .gate p{margin:0 0 14px;color:#444;font-size:13px}
    .gate input{width:100%;padding:10px 12px;font:bold 18px 'Segoe UI',Arial,sans-serif;text-transform:uppercase;border:2px solid #1f4d2e;border-radius:6px}
    .gate .err{color:#c62828;font-size:13px;min-height:18px;margin:6px 0}
    .gate .row{display:flex;gap:8px;justify-content:flex-end}
    .gate .btn{padding:9px 18px;border:0;border-radius:5px;font:bold 14px 'Segoe UI',Arial,sans-serif;cursor:pointer;text-decoration:none;background:#ddd;color:#000}
    .gate .btn.go{background:#1f4d2e;color:#fff}
    body.gated .gate{display:block}
    body.gated .stage,body.gated .hint,body.gated #printAll{display:none}
    .stage{padding:14px 0 40px;transform-origin:top center}
    .pgwrap{width:{{ $W }}pt;margin:0 auto 22px}
    .lbl{color:#fff;font:bold 13px 'Segoe UI',Arial,sans-serif;margin:0 0 5px;display:flex;gap:10px;align-items:center;justify-content:space-between}
    .lbl .btn{padding:4px 10px;font-size:12px;border:0;border-radius:4px;background:#1f4d2e;color:#fff;cursor:pointer;font-weight:bold}

    /* ---------- the paper ---------- */
    .pg{position:relative;width:{{ $W }}pt;height:{{ $H }}pt;background:#fff;color:#000;overflow:hidden;font-size:11pt;line-height:normal;box-shadow:0 2px 10px rgba(0,0,0,.5)}
    .pg .a{position:absolute;white-space:nowrap;color:#000;text-transform:uppercase}
    .pg .a.wrap{white-space:normal}
    .pg .s12{font-size:12pt}
    .pg .b12{font-size:12pt;font-weight:700}
    .pg .b16{font-size:16pt;font-weight:700}
    .pg .ed{color:#000;outline:none;background:#fff7b0;box-shadow:0 0 0 1px #d6c200;min-width:16px;display:inline}
    .pg .ed:focus{background:#fff3a0;box-shadow:0 0 0 2px #2d7ff9}
    .pg .ed:empty::before{content:attr(data-ph);color:#999;font-size:.8em}

    @media print{
        html,body{background:#fff!important}
        .bar,.hint,.lbl{display:none!important}
        .stage{padding:0;zoom:1!important;transform:none!important}
        .pgwrap{margin:0;width:{{ $W }}pt}
        .pg{box-shadow:none;height:{{ $H - 0.8 }}pt;break-after:page;page-break-after:always}
        .pgwrap:last-child .pg{break-after:auto;page-break-after:auto}
        .pg .ed,.pg .ed:focus{background:none!important;box-shadow:none!important;outline:none!important;min-width:0}
        .pg .ed:empty::before{content:''}
        *{-webkit-print-color-adjust:exact;print-color-adjust:exact}
    }
</style>
</head>
<body class="{{ ($isDr && empty($docState['wc_saved'])) ? 'gated' : '' }}">

<div class="bar">
    <span class="ttl">{{ $title }} &middot; LOADING TICKET #{{ $tno }} &middot; {{ $t['plate'] ?? '' }}</span>
    <button type="button" class="btn" onclick="zoomBy(-0.1)" title="Zoom out">&minus;</button>
    <span class="zl" id="zl">100%</span>
    <button type="button" class="btn" onclick="zoomBy(0.1)" title="Zoom in">+</button>
    <button type="button" class="btn" onclick="zoomSet(1)" title="Reset zoom">100%</button>
    <button type="button" class="btn go" id="printAll" onclick="printPages(allPages())">
        @if($isDr) PRINT {{ count($pages) > 1 ? 'ALL ' . count($pages) . ' DR' : 'DR' }} @else PRINT WC @endif
    </button>
    @if($isDr)
        <a class="btn alt" href="{{ $self }}?view=wc&amp;no={{ $tno }}">OPEN WC</a>
    @else
        <a class="btn alt" href="{{ $self }}?view=dr&amp;no={{ $tno }}">OPEN DR</a>
    @endif
    <a class="btn" href="{{ $self }}?view=ticket&amp;no={{ $tno }}">LOADING TICKET</a>
    <a class="btn" href="{{ $self }}?view={{ $isDr ? 'dr' : 'wc' }}&amp;no={{ $tno }}&amp;fmt=docx" title="Download the old Word file">WORD COPY</a>
    <button type="button" class="btn x" onclick="closePage()">&#10005; CLOSE</button>
    <span id="msg"></span>
</div>
<div class="hint">
    <b>Yellow fields</b> are editable &mdash; click and type. Quantities, seal#, SO#, plate and driver surname come from the ticket and cannot be edited. They are saved when you press PRINT and are used as the starting values next time.
    @if($isDr && count($pages) > 1) &nbsp;|&nbsp; This truck has {{ count($pages) }} companies/destinations, so there are {{ count($pages) }} DRs (one page each). @endif
</div>

@if($isDr && empty($docState['wc_saved']))
<div class="gate" id="gate">
    <h2>WC # for this DR</h2>
    <p>Loading Ticket #{{ $tno }} &middot; {{ $t['plate'] ?? '' }}. Type the WC number. It is put on {{ count($pages) > 1 ? 'all ' . count($pages) . ' DRs' : 'the DR' }} of this truck.</p>
    <input type="text" id="wcGate" maxlength="30" autocomplete="off" placeholder="WC #">
    <div class="err" id="wcErr"></div>
    <div class="row">
        <a class="btn" href="{{ $self }}?view=ticket&amp;no={{ $tno }}">BACK</a>
        <button type="button" class="btn go" onclick="confirmWc()">CONFIRM</button>
    </div>
</div>
@endif

<div class="stage" id="stage">
@foreach($pages as $pg)
    @php $f = $pg['f']; @endphp
    <div class="pgwrap" data-idx="{{ $pg['idx'] }}">
        <div class="lbl">
            <span>
                @if($isDr) DR# {{ $pg['dr_no'] }} @if($pg['company'] !== '') &middot; {{ $pg['company'] }} @endif
                @else WITHDRAWAL CERTIFICATE &middot; {{ $docState['dr_label'] }}
                @endif
            </span>
            @if($isDr && count($pages) > 1)
                <button type="button" class="btn" onclick="printPages([this.closest('.pgwrap')])">PRINT THIS DR ONLY</button>
            @endif
        </div>

        <div class="pg" data-idx="{{ $pg['idx'] }}">
        @if($isDr)
            {{-- ===================== DELIVERY RECEIPT (paper 473.44 x 598.20 pt) ===================== --}}
            <div class="a" style="left:324.1pt;top:110.83pt">{{ $f['date'] }}</div>
            <div class="a" style="left:108.1pt;top:133.33pt">{!! $ed('hauler', $f['hauler'], 'HAULER') !!}</div>
            <div class="a wrap" style="left:108.1pt;top:154.78pt;width:350pt">{!! $ed('address', $f['address'], 'HAULER ADDRESS') !!}</div>

            <div class="a s12" style="left:18.11pt;top:231.83pt">{{ $f['q_ado'] }}</div>
            <div class="a s12" style="left:72.1pt;top:231.83pt">LITERS</div>
            <div class="a s12" style="left:144.1pt;top:231.83pt">DIESEL</div>

            <div class="a s12" style="left:18.11pt;top:246.48pt">{{ $f['q_r91'] }}</div>
            <div class="a s12" style="left:72.1pt;top:246.48pt">LITERS</div>
            <div class="a s12" style="left:144.1pt;top:246.48pt">MOGAS R91</div>

            <div class="a s12" style="left:18.11pt;top:261.13pt">{{ $f['q_r95'] }}</div>
            <div class="a s12" style="left:72.1pt;top:261.13pt">LITERS</div>
            <div class="a s12" style="left:144.1pt;top:261.13pt">MOGAS R95</div>

            @if(($f['q_eth'] ?? '') !== '')
                <div class="a s12" style="left:18.11pt;top:275.78pt">{{ $f['q_eth'] }}</div>
                <div class="a s12" style="left:72.1pt;top:275.78pt">LITERS</div>
                <div class="a s12" style="left:144.1pt;top:275.78pt">ETHANOL</div>
            @endif

            <div class="a s12" style="left:72.1pt;top:296.53pt">* DISCHARGED VALVE DRAW-OFF QUALITY VERIFIED (DOME AND</div>
            <div class="a s12" style="left:72.1pt;top:318.48pt">DISCHARGED VALVE)</div>
            <div class="a s12" style="left:72.1pt;top:340.43pt">* QUANTITY CHECKED (VIA LEVEL GAUGE)</div>
            <div class="a s12" style="left:72.1pt;top:362.38pt">* TRUCK SEALED PROPERLY</div>

            <div class="a s12" style="left:72.1pt;top:406.28pt">SEAL#:</div>
            <div class="a s12" style="left:107.2pt;top:406.28pt">{{ $f['seal'] }}</div>
            <div class="a s12" style="left:288.1pt;top:406.28pt">WC#&nbsp;{!! $ed('wc_no', $f['wc_no'], 'TYPE WC#') !!}</div>
            <div class="a s12" style="left:72.1pt;top:428.23pt">SO#{{ $f['so'] }}</div>

            <div class="a s12" style="left:252.1pt;top:527.03pt">{!! $ed('signer', $f['signer']) !!}</div>
        @else
            {{-- ===================== WITHDRAWAL CERTIFICATE (paper 530.16 x 612 pt) ===================== --}}
            <div class="a" style="left:180.1pt;top:171.68pt">PA FUEL 118 CORPORATION</div>
            <div class="a" style="left:180.1pt;top:191.13pt">{!! $ed('hauler', $f['hauler'], 'HAULER') !!}</div>
            <div class="a wrap" style="left:180.1pt;top:210.58pt;width:340pt">{!! $ed('address', $f['address'], 'HAULER ADDRESS') !!}</div>

            <div class="a" style="left:108.1pt;top:249.48pt">{{ $f['plate'] }}</div>
            <div class="a" style="left:216.1pt;top:249.48pt">{{ $f['surname'] }}</div>
            <div class="a wrap" style="left:324.1pt;top:249.48pt;width:196pt">{!! $ed('dest', $f['dest'], 'COMPANY / DESTINATION ADDRESS') !!}</div>
            <div class="a" style="left:144.1pt;top:263.98pt">{{ $f['date'] }}</div>

            <div class="a" style="left:72.1pt;top:316.28pt">DIESEL</div>
            <div class="a" style="left:216.1pt;top:316.28pt">{{ $f['q_ado'] }}</div>
            <div class="a" style="left:326.59pt;top:316.28pt">CME 3%</div>

            <div class="a s12" style="left:72.1pt;top:339.53pt">MOGAS R91</div>
            <div class="a s12" style="left:216.1pt;top:339.53pt">{{ $f['q_r91'] }}</div>
            <div class="a b16" style="left:326.8pt;top:335.72pt">TAX PAID</div>

            <div class="a s12" style="left:72.1pt;top:361.28pt">MOGAS R95</div>
            <div class="a s12" style="left:216.1pt;top:361.28pt">{{ $f['q_r95'] }}</div>

            <div class="a b12" style="left:72.1pt;top:375.93pt">TOTAL</div>
            <div class="a b12" style="left:216.1pt;top:375.93pt">{{ $f['q_total'] }}</div>

            <div class="a b16" style="left:118.95pt;top:411.32pt">TAX PAID</div>
            <div class="a b16" style="left:288.1pt;top:411.32pt">{{ $docState['dr_label'] }}</div>

            <div class="a" style="left:108.1pt;top:526.78pt">{!! $ed('left', $f['left']) !!}</div>
            <div class="a" style="left:324.1pt;top:526.78pt">{!! $ed('right', $f['right']) !!}</div>
        @endif
        </div>
    </div>
@endforeach
</div>

<script>
(function () {
    var NO = {{ $tno }}, TYPE = {!! json_encode($docType) !!}, CSRF = {!! json_encode($csrf) !!}, SELF = {!! json_encode($self) !!};
    var stage = document.getElementById('stage'), zl = document.getElementById('zl'), msg = document.getElementById('msg');
    var zoom = 1, hidden = [];

    window.confirmWc = function () {
        var g = document.getElementById('wcGate'), v = g.value.replace(/\s+/g, ' ').trim().toUpperCase();
        if (!v) { document.getElementById('wcErr').textContent = 'Please type the WC number.'; g.focus(); return; }
        document.querySelectorAll('[data-f="wc_no"]').forEach(function (el) { el.textContent = v; });
        document.body.classList.remove('gated');
        save(allPages());   /* save the WC# right away so the next click on DR opens the full DR */
    };
    var gi = document.getElementById('wcGate');
    if (gi) {
        var first = document.querySelector('[data-f="wc_no"]');
        gi.value = first ? first.textContent.trim() : '';
        gi.focus();
        gi.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); confirmWc(); } });
    }

    window.zoomSet = function (z) { zoom = Math.max(0.4, Math.min(2.5, z)); stage.style.zoom = zoom; zl.textContent = Math.round(zoom * 100) + '%'; };
    window.zoomBy  = function (d) { zoomSet(Math.round((zoom + d) * 100) / 100); };
    window.allPages = function () { return Array.prototype.slice.call(document.querySelectorAll('.pgwrap')); };
    window.closePage = function () { if (window.opener || history.length <= 1) { window.close(); } else { history.back(); } };

    /* one-line editable fields: no Enter key, plain-text paste only */
    document.addEventListener('keydown', function (e) { if (e.target.classList && e.target.classList.contains('ed') && e.key === 'Enter') { e.preventDefault(); e.target.blur(); } });
    document.addEventListener('paste', function (e) {
        if (!(e.target.classList && e.target.classList.contains('ed'))) { return; }
        e.preventDefault();
        var txt = (e.clipboardData || window.clipboardData).getData('text').replace(/\s+/g, ' ');
        document.execCommand('insertText', false, txt);
    });

    function collect(wraps) {
        return wraps.map(function (w) {
            var f = {};
            w.querySelectorAll('[data-f]').forEach(function (el) { f[el.getAttribute('data-f')] = el.innerText.replace(/\s+/g, ' ').trim(); });
            return { idx: parseInt(w.getAttribute('data-idx'), 10) || 0, f: f };
        });
    }

    function save(wraps, printedWraps) {
        var fd = new FormData();
        fd.append('action', 'doc_save'); fd.append('csrf', CSRF); fd.append('no', NO); fd.append('type', TYPE);
        fd.append('docs', JSON.stringify(collect(wraps)));
        fd.append('printed', JSON.stringify((printedWraps || []).map(function (w) { return parseInt(w.getAttribute('data-idx'), 10) || 0; })));
        return fetch(SELF, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .catch(function () { return { ok: false }; });
    }

    window.printPages = function (wraps) {
        var btn = document.getElementById('printAll');
        btn.disabled = true; msg.textContent = 'Saving...';
        /* every edit is saved for the whole document set, so the next WC / DR starts from these values */
        save(allPages(), wraps).then(function (res) {
            msg.textContent = res && res.ok ? '' : 'Could not save your edits (printing anyway).';
            hidden = allPages().filter(function (w) { return wraps.indexOf(w) === -1; });
            hidden.forEach(function (w) { w.style.display = 'none'; });
            btn.disabled = false;
            setTimeout(function () { window.print(); }, 50);
        });
    };
    window.addEventListener('afterprint', function () { hidden.forEach(function (w) { w.style.display = ''; }); hidden = []; });
})();
</script>
</body>
</html>