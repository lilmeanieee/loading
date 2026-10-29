<!doctype html><html><head><meta charset="utf-8"><title>Loading Ticket {{ $t['no'] }} - {{ $t['plate'] }}</title>
    <script src="assets/html2pdf.bundle.min.js"></script>
    <style>
    @page{size:A4;margin:6mm}
    *{box-sizing:border-box}
    html,body{margin:0;padding:0}
    body{background:#777;font-family:Bahnschrift,'Bahnschrift Light','Segoe UI',Arial,sans-serif}
    .bar{background:#222;color:#fff;padding:8px 12px;text-align:center;font-size:14px}
    .bar{font-family:Bahnschrift,'Bahnschrift Light','Segoe UI',Arial,sans-serif}.bar a,.bar button{font-family:inherit;margin:0 6px;padding:6px 14px;font-size:14px;cursor:pointer;background:#fff;color:#000;border:0;border-radius:3px;text-decoration:none}
    .bar button:disabled{opacity:.6;cursor:wait}
    /* ---- Offline UI animation system (local CSS only: no fonts, icons, libraries or network) ---- */
    .bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:8px 10px}
    .bar .lt-btn{position:relative;display:inline-block;margin:0;min-height:34px;min-width:36px;padding:7px 14px;line-height:1.2;text-align:center;border-radius:5px;background:#fff;color:#000;font-weight:bold;letter-spacing:.2px;box-shadow:0 1px 2px rgba(0,0,0,.35);transition:transform .18s ease-out,box-shadow .18s ease-out,filter .18s ease-out;-webkit-tap-highlight-color:transparent;user-select:none}
    .bar .lt-btn.lt-dr{background:#1f4d2e;color:#fff}.bar .lt-btn.lt-wc{background:#8a5a00;color:#fff}.bar .lt-btn.lt-close{background:#c62828;color:#fff}
    @media (hover:hover){.bar .lt-btn:hover{transform:translateY(-2px);box-shadow:0 7px 14px -4px rgba(0,0,0,.6);filter:brightness(1.08)}}
    .bar .lt-btn:active,.bar .lt-btn.is-pressed{transform:scale(.96);box-shadow:0 1px 2px rgba(0,0,0,.4);filter:brightness(.94);transition-duration:.08s}
    .bar .lt-btn:focus-visible{outline:2px solid #7dd3fc;outline-offset:2px}
    .bar .lt-btn:disabled{opacity:.75;cursor:progress;transform:none;box-shadow:none;filter:none}
    #savePdfBtn:disabled::before{content:"";display:inline-block;width:11px;height:11px;margin-right:7px;vertical-align:-1px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:lt-spin .7s linear infinite}
    @keyframes lt-spin{to{transform:rotate(360deg)}}
    #zoomLevel{display:inline-block;min-width:52px;text-align:center;font-weight:bold;font-variant-numeric:tabular-nums}
    #zoomLevel.zoom-tick{animation:lt-tick .22s ease-out}
    @keyframes lt-tick{0%{opacity:.25;transform:translateY(4px) scale(.94)}100%{opacity:1;transform:none}}
    @media (prefers-reduced-motion:reduce){.bar .lt-btn,#zoomLevel{transition:none!important}#zoomLevel.zoom-tick{animation:none}}
    .sheet{width:198mm;height:283mm;margin:10px auto;background:#fff;overflow:hidden}
    .cut{
        height:10mm;
        border-top:0;
        position:relative;
    }

    .cut::before{
        content:"";
        position:absolute;
        top:50%;
        left:0;
        width:100%;
        border-top:1px dashed #000;
    }
    .tk{
        height:138mm;
        padding:1.5mm 2mm;
        font:9.5px/1.2 Bahnschrift,'Bahnschrift Light','Segoe UI',Arial,sans-serif;
        color:#000;
        overflow:hidden;
        -webkit-print-color-adjust:exact;
        print-color-adjust:exact;
    }

    .tk table{
        width:100%;
        border-collapse:collapse;
        table-layout:fixed;
    }

    .tk td,.tk th{
        border:1px solid #000;
        padding:1px 3px;
        vertical-align:middle;
        font-weight:normal;
        overflow:hidden;
        white-space:nowrap;
    }

    .tk th{
        font-size:8px;
        text-align:left;
        font-weight:bold;
    }

    .tk .nb{
        border:0;
    }

    .tk .ctr{
        text-align:center;
    }

    .tk .rt{
        text-align:right;
        padding-right:4px;
    }

    .tk .tt{
        border:2px solid #000;
        text-align:center;
        font-size:14px;
        font-weight:bold;
        height:6mm;
        line-height:5.3mm;
        margin-bottom:1mm;
        position:relative;
    }

    .tk .tt .cp{
        position:absolute;
        right:4px;
        font-size:8px;
        letter-spacing:1px;
    }

    .tk .hd>tbody>tr>td{
        border:0;
        padding:0;
    }

    .hd .lg{
        width:14%;
        text-align:right;
        vertical-align:top;
    }

    .hd .lg img{
        height:20mm;
        width:auto;
    }

    .tk .f th{
        border:0;
    }

    .tk .f td,
    .tk .f th{
        height:4.2mm;
        font-size:9px;
    }

    .tk .pf{
        background:#d6284d;
        color:#fff;
        font-weight:bold;
        font-size:11px;
        text-align:center;
        border:0;
        height:4.5mm;
    }

    .tk .cm{
        margin:1.2mm 0;
    }

    .tk .cm th{
        font-size:8px;
        border:1px solid #000;
    }

    .tk .cm .r1 td,
    .tk .cm .r1 th{
        height:4mm;
        font-size:8.5px;
        text-align:center;
    }

    .tk .cm .r2 td{
        height:7mm;
        font-size:12px;
        font-weight:bold;
        text-align:center;
    }

    .tk .cm .r2 th{
        height:7mm;
        text-align:center;
        font-size:8px;
    }

    /* GRAY BOXES — UPPER TICKET ONLY */
    .sheet > .tk:first-child .cm .product-row td,
    .sheet > .tk:first-child .cm .volume-row td,
    .sheet > .tk:first-child .date-box,
    .sheet > .tk:first-child .loading-ticket-box,
    .sheet > .tk:first-child .driver-box,
    .sheet > .tk:first-child .seal-box,
    .sheet > .tk:first-child .valve-box,
    .sheet > .tk:first-child .compartment-box{
        background-color:#d9d9d9 !important;
        color:#000 !important;
    }

    .tk .cm .r1 th{
        text-align:center;
    }

    .tk .mid>tbody>tr>td{
        border:0;
        padding:0;
    }

    .tk .sm th{
        border:0;
        font-weight:normal;
        font-size:8.5px;
    }

    .tk .sm td{
        height:4.5mm;
        font-size:9px;
    }

    .tk .sm th{
        height:4.5mm;
    }

    .tk .sm .big{
        font-size:17px;
        font-weight:bold;
        text-align:center;
        border-width:2px;
    }

    .tk .ck th{
        font-size:8px;
    }

    .tk .ck td,
    .tk .ck th{
        height:4.5mm;
    }

    .tk .ck td{
        font-size:8.5px;
    }

    /* ONLY LOADING SAFETY CHECKLIST HEADER */
    .tk .ck tr:first-child th{
        background-color:#d9d9d9 !important;
        color:#000 !important;
        font-weight:bold;
    }

    .tk .bt{
        margin-top:1.5mm;
    }

    .tk .bt>tbody>tr>td{
        border:0;
        padding:0;
    }

    .tk .dc td,
    .tk .dc th{
        height:3.1mm;
        font-size:8.5px;
        padding:0 2px;
        line-height:1.1;
        text-align:center;
    }

    .tk .dc td:nth-child(2){
        text-align:left;
    }

    /* DOCUMENTARY REQUIREMENTS */
    .tk .dc .doc-header th{
        background-color:#F4B183 !important;
        color:#000 !important;
        font-weight:bold;
    }

    /* PPE */
    .tk .dc .ppe-header th{
        background-color:#A9D18E !important;
        color:#000 !important;
        font-weight:bold;
    }

    .tk .sg th{
        height:3.8mm;
        font-size:8px;
    }

    .tk .sg td{
        height:3.8mm;
        font-size:8px;
    }

    .tk .sg td.nm{
        height:6mm;
        font-weight:bold;
        font-size:8.5px;
    }

    .tk .sg td.ic{
        font-size:9px;
        font-weight:bold;
        text-align:center;
        height:auto;
    }

    @media print {
        body {
            background: #fff;
        }

        .bar {
            display: none;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .ticket-stage {
            width: 198mm !important;
            height: 283mm !important;
            margin: 0 auto !important;
        }

        .sheet {
            width: 198mm !important;
            height: 283mm !important;
            margin: 0 !important;
            transform: none !important;
        }
    }
    </style>@include('layouts.dialogs')</head><body>
  <div class="bar">
    Loading Ticket #{{ $t['no'] }} &nbsp;

    <button type="button" class="lt-btn" onclick="ticketZoomOut()" aria-label="Zoom out" title="Zoom out">−</button>
    <span id="zoomLevel">100%</span>
    <button type="button" class="lt-btn" onclick="ticketZoomIn()" aria-label="Zoom in" title="Zoom in">+</button>
    <button type="button" class="lt-btn" onclick="ticketZoomReset()" title="Reset zoom to 100%">100%</button>

    <button type="button" class="lt-btn" onclick="window.print()">PRINT LOADING TICKET</button>

    <button type="button" class="lt-btn" id="savePdfBtn" onclick="savePdf()">SAVE AS PDF</button>
    <a class="lt-btn lt-dr" href="{{ $self ?? basename(pf_self()) }}?view=dr&no={!! (int)$t['no'] !!}">DR</a>
    <a class="lt-btn lt-wc" href="{{ $self ?? basename(pf_self()) }}?view=wc&no={!! (int)$t['no'] !!}">WC</a>
<button type="button" class="lt-btn lt-close" onclick="ltPressThen(this,closeTicketPage)"> ✕ CLOSE</button>
  </div>
<div class="ticket-stage" id="ticketStage">
    <div class="sheet" id="sheet">
        {!! lt_render_ticket($t, true) !!}
        <div class="cut"></div>
        {!! lt_render_ticket($t, false) !!}
    </div>
</div>

    <script>
var ticketZoom = 1;
var ticketSheet = document.getElementById('sheet');
var ticketStage = document.getElementById('ticketStage');
var zoomLevel = document.getElementById('zoomLevel');

function applyTicketZoom(){
    if (!ticketSheet || !ticketStage) return;

    var h = ticketSheet.offsetHeight;

    ticketSheet.style.transform = 'scale(' + ticketZoom + ')';

    // Keep the ticket centered in the browser at every zoom level.
    ticketStage.style.width = '100%';
    ticketStage.style.height = (h * ticketZoom) + 'px';

    if (zoomLevel) {
        zoomLevel.textContent = Math.round(ticketZoom * 100) + '%';
    }
}

ticketSheet.addEventListener('wheel', function(e) {

    if (!e.ctrlKey) return;

    e.preventDefault();

    if (e.deltaY < 0) {
        ticketZoom += 0.10;
    } else {
        ticketZoom -= 0.10;
    }

    if (ticketZoom > 2) ticketZoom = 2;
    if (ticketZoom < 0.50) ticketZoom = 0.50;

    applyTicketZoom();

}, { passive: false });
function ticketZoomIn(){
    ticketZoom += 0.10;

    if (ticketZoom > 2) {
        ticketZoom = 2;
    }

    applyTicketZoom();
}

function ticketZoomOut(){
    ticketZoom -= 0.10;

    if (ticketZoom < 0.50) {
        ticketZoom = 0.50;
    }

    applyTicketZoom();
}

function ticketZoomReset(){
    ticketZoom = 1;

    if (ticketSheet) {
        ticketSheet.style.transform = 'scale(1)';
    }

    if (ticketStage) {
        ticketStage.style.width = '100%';
        ticketStage.style.height = ticketSheet.offsetHeight + 'px';
    }

    if (zoomLevel) {
        zoomLevel.textContent = '100%';
    }
}

window.addEventListener('load', function(){
    applyTicketZoom();
});
@if (!empty($_GET['created']) && !empty($_GET['no']))
window.addEventListener('load', function(){

    localStorage.setItem(
        'lt_created_ticket',
        '{!! (int)$t['no'] !!}'
    );

});
@endif
/* ================================================================
   SAVE AS PDF
   Generates a real PDF file from the ticket and downloads it
   directly — it no longer opens the browser's print dialog.
   ================================================================ */
function savePdf() {
    var btn = document.getElementById('savePdfBtn');
    var oldZoom = ticketZoom;

    // Render at 100% / true A4 size before capturing, then restore after.
    ticketZoom = 1;

    if (ticketSheet) {
        ticketSheet.style.transform = 'none';
    }

    if (ticketStage) {
        ticketStage.style.width = '198mm';
        ticketStage.style.height = '283mm';
    }

    if (zoomLevel) {
        zoomLevel.textContent = '100%';
    }

    if (btn) {
        btn.disabled = true;
        btn.textContent = 'GENERATING PDF...';
    }

    function restoreView() {
        ticketZoom = oldZoom;

        if (ticketSheet) {
            ticketSheet.style.transform = 'scale(' + ticketZoom + ')';
        }

        if (ticketStage) {
            var h = ticketSheet.offsetHeight;
            ticketStage.style.width = '100%';
            ticketStage.style.height = (h * ticketZoom) + 'px';
        }

        if (zoomLevel) {
            zoomLevel.textContent = Math.round(ticketZoom * 100) + '%';
        }

        if (btn) {
            btn.disabled = false;
            btn.textContent = 'SAVE AS PDF';
        }
    }

    setTimeout(function () {

        if (typeof html2pdf === 'undefined') {
            // Library failed to load (e.g. no internet access) - fall back to print.
            window.print();
            restoreView();
            return;
        }

        var opt = {
            margin: 0,
            filename: 'Loading-Ticket-{!! (int)$t['no'] !!}-{{ preg_replace('/[^A-Za-z0-9]+/', '-', (string)$t['plate']) }}.pdf',
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
        };

        html2pdf().set(opt).from(ticketSheet).save().then(function () {
            restoreView();
        }).catch(function (err) {
            alert('Could not generate the PDF. Please try again or use PRINT instead.');
            restoreView();
        });

    }, 300);
}

function closeTicketPage() {
    window.close();

    // If the browser does not allow window.close(),
    // go back to the previous page.
    setTimeout(function () {
        if (!window.closed) {
            history.back();
        }
    }, 200);
}


/* ---- UI animation helpers (new names only; nothing above is modified) ---- */
// CLOSE: show the press animation first, then run the existing closeTicketPage() unchanged.
function ltPressThen(el, fn) {
    el.classList.add('is-pressed');
    setTimeout(function () { el.classList.remove('is-pressed'); fn(); }, 140);
}
// Zoom percentage: smooth number transition. Observes the text the existing zoom code writes; no zoom function is changed.
(function () {
    var z = document.getElementById('zoomLevel');
    if (!z || !window.MutationObserver) { return; }
    var last = z.textContent;
    new MutationObserver(function () {
        if (z.textContent === last) { return; }
        last = z.textContent;
        z.classList.remove('zoom-tick'); void z.offsetWidth; z.classList.add('zoom-tick');
    }).observe(z, {childList: true, characterData: true, subtree: true});
})();

    <?php if ($auto) { echo 'window.addEventListener("load",function(){setTimeout(function(){window.print();},300);});'; } ?>
    <?php if (!empty($_GET['pdf'])) { echo 'window.addEventListener("load",function(){setTimeout(savePdf,600);});'; } ?>
    </script>
    </body></html>