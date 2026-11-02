@extends('layouts.app')
@section('content')
{!! $pfPre ?? '' !!}

<style id="pf-authority-pro">
:root{--pf-ink:#14243a;--pf-muted:#64748b;--pf-line:#dce5ef;--pf-blue:#1457d9;--pf-blue2:#0b3b91;--pf-green:#07845b;--pf-red:#c62828;--pf-surface:#fff;--pf-bg:#f4f7fb}
body{background:var(--pf-bg)}
main,.main,.container{max-width:1480px}
h2{font-size:clamp(24px,2.3vw,32px);font-weight:850;letter-spacing:-.7px;color:var(--pf-ink);margin:10px 0 22px;line-height:1.2}
h2:after{content:"";display:block;width:64px;height:4px;border-radius:8px;margin-top:12px;background:linear-gradient(90deg,var(--pf-blue),#22c55e)}
h3{font-size:15px!important;letter-spacing:.55px;color:#15355b!important;font-weight:850!important;margin:0 0 18px!important;display:flex;align-items:center;gap:10px}
h3:before{content:"";width:4px;height:21px;border-radius:6px;background:linear-gradient(180deg,#2876f0,#13a879);display:inline-block;flex:0 0 4px}
.card{background:var(--pf-surface)!important;border:1px solid #e1e8f0!important;border-radius:16px!important;padding:22px!important;margin:0 0 18px!important;box-shadow:0 7px 22px rgba(15,35,65,.055)!important}
.card:hover{box-shadow:0 10px 28px rgba(15,35,65,.075)!important}
label{display:block;font-size:12px!important;font-weight:800!important;letter-spacing:.25px;color:#41536b!important;margin:0 0 7px!important}
#authForm input:not([type=file]),#authForm select,#authForm textarea{border:1px solid #cbd7e5!important;border-radius:9px!important;background:#fbfdff!important;color:#14243a!important;min-height:43px!important;height:43px!important;padding:10px 12px!important;font-size:14px!important;box-shadow:0 1px 2px rgba(15,23,42,.025);transition:border-color .18s,box-shadow .18s,background .18s}
#authForm input:not([type=file]):focus,#authForm select:focus,#authForm textarea:focus{outline:none!important;border-color:#4285f4!important;background:#fff!important;box-shadow:0 0 0 4px rgba(66,133,244,.13)!important}
#authForm input[readonly]{background:#eef4fb!important;color:#3b5069!important;font-weight:750!important}
#authForm .grid{gap:17px!important}
#authForm .rowline.p{display:grid;grid-template-columns:minmax(150px,1.05fr) minmax(160px,1fr) minmax(150px,.8fr);gap:12px;align-items:center;padding:11px 12px;margin:0 0 8px;border:1px solid #e4ebf3;border-radius:12px;background:linear-gradient(110deg,#fbfdff,#f7faff)}
#authForm .rowline.p>div{font-size:13px;color:#233c5b}
#authForm .rowline.p input{width:100%;min-width:0}
#authForm .prodSel{border-radius:9px!important;min-width:120px;padding-right:26px!important}
#authForm .at,#authForm .t,.card table{border-collapse:separate!important;border-spacing:0;width:100%;font-size:13px}
#authForm .at th,#authForm .t th,.card table th{background:#eef4fb!important;color:#28415f!important;font-weight:850!important;text-transform:uppercase;font-size:11px;letter-spacing:.45px;padding:12px 11px!important;border-top:1px solid #dce6f1;border-bottom:1px solid #dce6f1;text-align:left}
#authForm .at th:first-child,#authForm .t th:first-child,.card table th:first-child{border-radius:8px 0 0 8px}
#authForm .at th:last-child,#authForm .t th:last-child,.card table th:last-child{border-radius:0 8px 8px 0}
#authForm .at td,#authForm .t td,.card table td{padding:11px!important;border-bottom:1px solid #e8edf4;vertical-align:middle}
#authForm .at tbody tr:hover td,.card table tbody tr:hover td{background:#f8fbff}
#authForm .at .r,#authForm .t .r{text-align:right;font-variant-numeric:tabular-nums}
.btn,button.btn{border:1px solid transparent!important;border-radius:9px!important;min-height:40px;padding:10px 16px!important;font-weight:800!important;font-size:12px!important;letter-spacing:.25px;box-shadow:0 3px 8px rgba(20,87,217,.13);transition:transform .15s,box-shadow .15s,filter .15s;cursor:pointer}
.btn:hover,button.btn:hover{transform:translateY(-1px);box-shadow:0 6px 14px rgba(20,87,217,.17);filter:brightness(1.03)}
.btn:not(.g):not(.r){background:linear-gradient(135deg,#1768e8,#1048b5)!important;color:#fff!important}
.btn.g{background:#eef4fa!important;color:#27415f!important;border-color:#d8e2ed!important;box-shadow:none}
.btn.r{background:linear-gradient(135deg,#e74747,#b91c1c)!important;color:#fff!important;box-shadow:0 3px 8px rgba(185,28,28,.13)}
.btn.sm{min-height:32px;padding:7px 10px!important;font-size:11px!important;border-radius:7px!important}
#authForm input[type=file]{display:block;width:100%;padding:14px;border:1px dashed #aabbd0;border-radius:11px;background:#f8fbff;color:#43546a}
#totalVol,.coTotal{color:#087b56;font-size:22px;font-weight:900;font-variant-numeric:tabular-nums}
#cotPreview{padding:12px 14px;background:#f6f9fd;border:1px dashed #c8d7e7;border-radius:10px;color:#263f5e;line-height:1.8}
#allocMsg .msg,#plateMsg .warn{border-radius:10px;padding:12px 14px!important;line-height:1.55}
.pill{display:inline-flex;align-items:center;gap:5px;padding:5px 10px!important;border-radius:999px!important;font-size:11px!important;font-weight:850!important;white-space:nowrap}
.msg,.warn{border-radius:10px!important}
#authForm .card>p{line-height:1.55}
body>footer{margin-top:30px}
@media(max-width:760px){
 .card{padding:15px!important;border-radius:13px!important}
 #authForm .rowline.p{grid-template-columns:1fr;gap:7px;padding:12px}
 #authForm .rowline.p>div{margin-bottom:1px}
 #authForm .grid{grid-template-columns:1fr!important}
 #authForm .at{min-width:560px}
 h2{margin-bottom:16px}
 .btn,button.btn{padding:9px 12px!important}
}
@media(prefers-reduced-motion:reduce){*,*:before,*:after{transition:none!important;animation:none!important;scroll-behavior:auto!important}}
/* ===== Companies box (tabs) ===== */
#coBox .co-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:0 0 20px;padding:0 0 14px;border-bottom:1px solid #e4ebf3}
#coBox .co-tabs{display:flex;flex-wrap:wrap;gap:8px;flex:1 1 280px;min-width:0}
#coBox .co-tab{display:inline-flex;align-items:center;gap:8px;max-width:230px;min-height:38px;padding:7px 12px;border:1px solid #d8e2ed;border-radius:10px;background:#eef4fa;color:#27415f;font-size:12px;font-weight:800;letter-spacing:.2px;cursor:pointer;transition:background .15s,border-color .15s,box-shadow .15s}
#coBox .co-tab:hover{background:#e4eefb}
#coBox .co-tab:focus-visible{outline:2px solid #1457d9;outline-offset:2px}
#coBox .co-tab.on{background:#fff;border-color:#1457d9;color:#0b3b91;box-shadow:0 0 0 3px rgba(20,87,217,.11)}
#coBox .co-tab.bad{background:#fdeaea;border-color:#e03131;color:#b42318}
#coBox .co-tab.bad.on{background:#fff5f5;box-shadow:0 0 0 3px rgba(224,49,49,.16)}
#coBox .co-tab-l{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0}
#coBox .co-dot{flex:0 0 auto;width:16px;height:16px;border-radius:50%;background:#e03131;color:#fff;font-size:11px;line-height:16px;text-align:center}
#coBox .co-x{flex:0 0 auto;width:22px;height:22px;padding:0;border:0;border-radius:6px;background:transparent;color:inherit;font-size:18px;line-height:20px;cursor:pointer}
#coBox .co-x:hover{background:rgba(185,28,28,.14);color:#b91c1c}
#coBox .co-panel[hidden]{display:none}
#coBox .co-panel h3.co-h2{margin-top:26px!important}
#authForm .co-panel input.pf-bad{border-color:#e03131!important;background:#fff6f6!important;box-shadow:0 0 0 3px rgba(224,49,49,.12)!important}
button.btn:disabled{opacity:.5;cursor:not-allowed;transform:none}
.co-modal{position:fixed;inset:0;z-index:10000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(15,25,40,.5)}
.co-modal[hidden]{display:none}
.co-modal-box{width:min(420px,100%);padding:22px;border-radius:14px;background:#fff;box-shadow:0 20px 50px rgba(15,35,65,.28)}
.co-modal-box h4{margin:0 0 8px;font-size:17px;color:#14243a}
.co-modal-box p{margin:0 0 18px;font-size:14px;line-height:1.55;color:#41536b}
.co-modal-act{display:flex;justify-content:flex-end;gap:8px}
@media(max-width:760px){#coBox .co-tab{max-width:100%}#coBox .co-bar .btn{width:100%}}
</style>

<h2>{!! !empty($_GET['edit']) && $isNew ? "Edit Authority to Withdraw" : ($isNew ? "Create Authority to Withdraw" : "My Authority Requests") !!}</h2>
<p style="margin:-10px 0 20px;color:#64748b;font-size:14px;line-height:1.6">{!! $isNew ? "Complete the request details, add the products and truck information, then submit it for review. The compartment allocation is done by the Operator when the Loading Ticket is created." : "Track your submissions, check review status, and open, edit, or print requests that are still eligible for changes." !!}</p>
@if ($isNew)<?php $old = $_SESSION['auth_old'] ?? []; unset($_SESSION['auth_old']); $fromPost = !empty($old);   /* true when a rejected submission is being restored */
    $editId = trim((string)($_GET['edit'] ?? ''));
    $editing = false;
    if ($editId !== '') {
        $candidate = auth_find(auth_load(), $editId);
        if ($candidate && strcasecmp((string)($candidate['staff_user'] ?? ''), $me) === 0 &&
            in_array((string)($candidate['status'] ?? ''), ['Pending Review','Declined'], true)) {
            $editing = true;
            if (!$old) { $old = $candidate;
            $old['so_no'] = []; $old['volume'] = [];
            foreach (($candidate['products'] ?? []) as $pr) { $old['so_no'][$pr['code']] = $pr['so_no'] ?? ''; $old['volume'][$pr['code']] = $pr['volume'] ?? ''; }
            $old['plate_no'] = $candidate['plate_no'] ?? ''; $old['driver'] = $candidate['driver'] ?? '';
            $old['hauling_company'] = $candidate['hauling_company'] ?? ''; $old['total_seals'] = $candidate['total_seals'] ?? '';
            $old['destination'] = $candidate['destination'] ?? '';
            }
        }
    }
    if ($editId !== '' && !$editing) { app_flash('That request cannot be edited because it is missing, belongs to another staff account, or has already been approved.','err'); app_go('authority_withdraw.php'); }
    $v = function (string $k, string $def = '') use ($old): string { return h(is_array($old[$k] ?? null) ? $def : ($old[$k] ?? $def)); };
    $pv = function (string $k, string $code) use ($old): string { $a = $old[$k] ?? []; return h(is_array($a) && isset($a[$code]) && !is_array($a[$code]) ? $a[$code] : ''); };
    $plates = auth_registered_plates();
    $soPrefix = 'SO' . (new DateTime('now', new DateTimeZone(AUTH_TZ)))->format('Y-m-'); /* e.g. SO2026-10- (follows the current month) */
    /* Companies (tabs). Each = company_name, company_address, pickup_date, control_no, so_no[code], volume[code] (the same shape the form posts). */
    $coForm = function (array $c): array {
        $so = []; $vol = [];
        foreach ((array)($c['products'] ?? []) as $pr) {
            $k = (string)($pr['code'] ?? auth_code_from_name((string)($pr['product'] ?? '')) ?? '');
            if ($k !== '') { $so[$k] = $pr['so_no'] ?? ''; $vol[$k] = $pr['volume'] ?? ''; }
        }
        return ['company_name' => (string)($c['company_name'] ?? ''), 'company_address' => (string)($c['company_address'] ?? ''),
                'pickup_date' => (string)($c['pickup_date'] ?? ''), 'control_no' => (string)($c['control_no'] ?? ''), 'so_no' => $so, 'volume' => $vol];
    };
    $blankCo = ['company_name' => '', 'company_address' => '', 'pickup_date' => auth_today(), 'control_no' => substr(auth_today(), 0, 4) . '-', 'so_no' => [], 'volume' => []];
    $cos = [];
    if ($fromPost && is_array($old['companies'] ?? null)) { foreach ($old['companies'] as $c) { if (is_array($c)) { $cos[] = $c; } } }
    elseif ($editing && isset($candidate)) {
        $src = !empty($candidate['companies']) ? array_values((array)$candidate['companies']) : [$candidate];   /* older requests have a single company */
        foreach ($src as $c) { if (is_array($c)) { $cos[] = $coForm($c); } }
    }
    if (!$cos) { $cos = [$blankCo]; }
    $cos = array_values($cos);
    $coPanel = function ($i, array $c, bool $on) use ($soPrefix) {
        $i = h((string)$i); $so = (array)($c['so_no'] ?? []); $vol = (array)($c['volume'] ?? []);
        $val = function ($k) use ($c) { return h(is_array($c[$k] ?? null) ? '' : (string)($c[$k] ?? '')); };
        $pv = function (array $a, string $code) { return h(isset($a[$code]) && !is_array($a[$code]) ? (string)$a[$code] : ''); };
        ob_start(); ?>
<div class="co-panel" role="tabpanel" data-i="<?= $i ?>"<?= $on ? '' : ' hidden' ?>>
<h3>HEADER</h3><div class="grid">
 <div><label>Company/Destination Name *</label><input name="companies[<?= $i ?>][company_name]" maxlength="80" value="<?= $val('company_name') ?>"></div>
 <div><label>Company/Destination Address *</label><input name="companies[<?= $i ?>][company_address]" maxlength="100" value="<?= $val('company_address') ?>"></div>
 <div><label>Date of Pick-up *</label><input type="date" name="companies[<?= $i ?>][pickup_date]" value="<?= $val('pickup_date') ?>"></div>
 <div><label>Control No. *</label><input name="companies[<?= $i ?>][control_no]" maxlength="30" placeholder="e.g. 2026-062" value="<?= $val('control_no') ?>"></div>
</div>
<h3 class="co-h2">PRODUCTS</h3>
<p style="font-size:12px;color:#555;margin-top:0">Enter the requested volume only for the products you need. Leave the others blank.</p>
<?php foreach (AUTH_PRODUCTS as $code => $info) { ?>
 <div class="rowline p"><div><b><?= h($info['full']) ?></b></div><input name="companies[<?= $i ?>][so_no][<?= h($code) ?>]" maxlength="30" placeholder="S.O. No. * (e.g. <?= h($soPrefix) ?>123)" class="so-in" data-code="<?= h($code) ?>" value="<?= $pv($so, $code) ?>"><input name="companies[<?= $i ?>][volume][<?= h($code) ?>]" data-code="<?= h($code) ?>" class="vol" inputmode="numeric" placeholder="Total Volume Liters" value="<?= $pv($vol, $code) ?>"></div>
<?php } ?>
<p style="margin:12px 0 0"><b>TOTAL: <span class="coTotal">0</span> L</b></p>
</div>
<?php return ob_get_clean(); };
    $oldJs = ['driver' => (string)($old['driver'] ?? '')]; ?>
<form method="post" enctype="multipart/form-data" id="authForm" autocomplete="off" novalidate>
<style>
#authForm input:not([type=file]),#authForm select{min-height:34px;height:34px;max-width:100%;padding:6px 9px;font-size:14px;border:1px solid #cbd5cb;border-radius:5px;box-sizing:border-box}
#authForm .rowline.p input{height:34px;min-width:0;width:100%}
#authForm .prodSel{font-weight:700;min-width:110px}
#authForm .prodSel{font-weight:700;border-width:2px;background:#fff!important;color:#111!important;transition:border-color .18s ease,box-shadow .18s ease}
#authForm .prodSel.pf-prod-r95{border-color:#dc2626!important;box-shadow:0 0 0 1px #dc262622}
#authForm .prodSel.pf-prod-r91{border-color:#16a34a!important;box-shadow:0 0 0 1px #16a34a22}
#authForm .prodSel.pf-prod-diesel{border-color:#ca8a04!important;box-shadow:0 0 0 1px #ca8a0422}
#authForm .prodSel.pf-prod-ethanol{border-color:#2563eb!important;box-shadow:0 0 0 1px #2563eb22}
#authForm .prodSel.pf-prod-noload{border-color:#111!important;box-shadow:0 0 0 1px #1112}
#authForm .prodSel.pf-prod-r95,#authForm .prodSel.pf-prod-r91,#authForm .prodSel.pf-prod-diesel,#authForm .prodSel.pf-prod-ethanol,#authForm .prodSel.pf-prod-noload{animation:pfAuthBorderPulse 2.4s ease-in-out infinite}
@keyframes pfAuthBorderPulse{0%,100%{box-shadow:0 0 0 1px #00000008}50%{box-shadow:0 0 0 3px #00000012}}
@media(prefers-reduced-motion:reduce){#authForm .prodSel{animation:none!important;transition:none!important}}
#authForm .prodSel option{font-weight:700;background:#fff;color:#111}

@media(max-width:700px){#authForm .rowline.p{grid-template-columns:1fr;gap:6px}#authForm input:not([type=file]),#authForm select{width:100%;max-width:100%}}
/* Slightly more compact, balanced fields for the Create/Edit form */
#authForm .grid{gap:13px 15px!important}
#authForm input:not([type=file]),#authForm select{
  width:100%;min-width:0;max-width:100%;box-sizing:border-box;
  min-height:38px!important;height:38px!important;padding:8px 10px!important;
  font-size:13px!important;border-radius:8px!important;
}
#authForm input[type=date]{padding-right:8px!important}
#authForm input[readonly]{height:38px!important}
#authForm .rowline.p{gap:10px;padding:9px 10px;margin-bottom:7px;border-radius:10px}
#authForm .rowline.p input{height:36px!important;min-height:36px!important;padding:7px 9px!important;font-size:13px!important}
#authForm .prodSel{min-width:0!important}
#authForm label{margin-bottom:5px!important;font-size:11.5px!important}
#authForm .card{padding:19px!important}
#authForm textarea{min-height:78px!important;height:auto!important;resize:vertical}
#authForm input[type=file]{padding:11px!important}
@media(max-width:760px){
  #authForm .grid{gap:11px!important}
  #authForm .card{padding:15px!important}
  #authForm .rowline.p input{height:38px!important;min-height:38px!important}
}
</style>
<input type="hidden" name="csrf" value="{{ app_csrf() }}"><input type="hidden" name="authority_action" value="{!! !empty($editing) ? "edit" : "create" !!}"><input type="hidden" name="edit_id" value="{{ $editing ? $editId : "" }}">
<div class="card" id="coBox">
<div class="co-bar">
 <div class="co-tabs" id="coTabs" role="tablist" aria-label="Companies"></div>
 <button type="button" class="btn sm" id="addCo">+ ADD COMPANY</button>
</div>
<div id="coPanels"><?php foreach ($cos as $i => $c) { echo $coPanel($i, $c, $i === 0); } ?></div>
<p id="allTotalWrap" style="margin:16px 0 0;display:none"><b>ALL COMPANIES TOTAL: <span id="totalVol">0</span> L</b></p>
</div>
<template id="coTpl"><?php echo $coPanel('__i__', $blankCo, true); ?></template>

<div class="card"><h3>HAULING INFORMATION</h3><div class="grid">
 <div><label>Plate # <span style="color:#b91c1c">*</span></label><input name="plate_no" id="plate" list="plateList" maxlength="20" required value="{!! $v('plate_no') !!}"><datalist id="plateList"><?php foreach ($plates as $pl) { echo '<option value="' . h($pl) . '">'; } ?></datalist></div>
 <div><label>Driver</label><select name="driver" id="driverSel" style="display:none" disabled></select><input name="driver" id="driverTxt" maxlength="80" value="{!! $v('driver') !!}"></div>
 <div><label>Hauling Company</label><input name="hauling_company" id="hauler" maxlength="80" value="{!! $v('hauling_company') !!}"></div>
 <div><label>Capacity (total, L)</label><input id="capTotal" readonly><div id="capHint" style="font-size:11.5px;font-weight:700;margin-top:5px"></div></div>
 <div><label>Total Seals</label><input name="total_seals" id="seals" maxlength="20" value="{!! $v('total_seals') !!}"></div>
 
</div>
<div id="plateMsg" style="margin-top:8px"></div></div>

<div class="card"><h3>SUPPORTING DOCUMENTS (optional)</h3>
<input type="file" name="docs[]" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
<p style="font-size:12px;color:#555;margin-bottom:0">PDF, DOC, DOCX, JPG, JPEG or PNG &middot; up to {!! AUTH_MAX_FILES !!} files &middot; 5 MB each. You can submit without uploading anything.</p></div>

<button class="btn">{!! !empty($editing) ? "SAVE CHANGES & RESUBMIT FOR REVIEW" : "SUBMIT FOR REVIEW" !!}</button> <a class="btn g" href="authority_withdraw.php">CANCEL</a>
</form>
<div class="co-modal" id="coModal" hidden><div class="co-modal-box" role="dialog" aria-modal="true" aria-labelledby="coModalT">
 <h4 id="coModalT">Remove this company?</h4><p id="coModalMsg"></p>
 <div class="co-modal-act"><button type="button" class="btn g sm" id="coModalNo">CANCEL</button><button type="button" class="btn r sm" id="coModalYes">YES, REMOVE</button></div>
</div></div>
<script>
var PRODS = {!! json_encode(array_map(function ($p) { return ['name' => $p['name'], 'label' => $p['label']]; }, AUTH_PRODUCTS)) !!};
var OLD = {!! json_encode($oldJs) !!};
var CODES = Object.keys(PRODS), truck = null, comps = [];   /* truck = matched registered truck (capacities locked) ; comps = [{n,cap,prod}] */
function $(i){return document.getElementById(i);}
function fmt(n){return Number(n).toLocaleString('en-US');}
function esc(s){return String(s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
function pint(v){v=String(v).replace(/[, ]/g,'');return /^\d+$/.test(v)?parseInt(v,10):0;}
function requested(){var r={};CODES.forEach(function(c){r[c]=0;});[].forEach.call(document.querySelectorAll('#coPanels .vol'),function(i){var c=i.getAttribute('data-code');if(c in r){r[c]+=pint(i.value);}});return r;}   /* all companies together: the truck is allocated for the total */
function render(){
  var r=requested(),tot=0;CODES.forEach(function(c){tot+=r[c];});
  $('totalVol').textContent=fmt(tot);
  var cps=coPanels();
  cps.forEach(function(p){var t=0;[].forEach.call(p.querySelectorAll('.vol'),function(i){t+=pint(i.value);});var e=p.querySelector('.coTotal');if(e){e.textContent=fmt(t);}});
  $('allTotalWrap').style.display=cps.length>1?'':'none';
  var cs=0;comps.forEach(function(x){cs+=x.cap;});$('capTotal').value=cs>0?fmt(cs):'';
  var capHint=$('capHint');
  if(capHint){
    if(cs>0&&tot>0){
      if(tot===cs){var ft=fitCheck();if(ft.ok){capHint.style.color='#166534';capHint.textContent='\u2713 Total volume matches the truck capacity and every compartment can be filled.';}else{capHint.style.color='#b42318';capHint.textContent=ft.short;}}
      else{capHint.style.color='#b42318';capHint.textContent=(tot<cs?'Short by ':'Over by ')+fmt(Math.abs(cs-tot))+' L - the total volume must equal the truck capacity.';}
    }else{capHint.textContent='';}
  }
}
/* Compartment allocation is done by the Operator on the Loading Ticket. comps only keeps the registered truck's capacities for the total Capacity field. */
function build(){render();}
function setLocked(on){
  $('hauler').readOnly = on;
}
/* an expired / soon-to-expire truck is only flagged; it can still be used */
function expFlag(m){
  if(!m||(m.exp_state!=='expired'&&m.exp_state!=='soon')){return '';}
  var bad=m.exp_state==='expired';
  return '<div class="warn" style="margin-top:8px;'+(bad?'background:#fde5e5;border-color:#e3a3a3;color:#7a1f1f':'')+'"><b>Truck '+esc(m.plate)+' '+esc(m.exp_label)+'.</b> You can still use this truck; please remind the owner to renew.</div>';
}
function applyTruck(m){
  truck=m;$('hauler').value=m.hauler;$('seals').value=m.seals;setLocked(true);
  comps=m.caps.map(function(c){return {n:c.n,cap:c.cap};});
  build();
}
function clearTruck(){if(truck){comps=[];$('hauler').value='';$('seals').value='';}truck=null;comps=[];setLocked(false);$('driverSel').style.display='none';$('driverSel').disabled=true;$('driverTxt').style.display='';$('driverTxt').disabled=false;build();}
function lookup(){
  var pl=$('plate').value.trim(),msg=$('plateMsg');
  if(pl===''){msg.innerHTML='';clearTruck();return;}
  fetch('authority_withdraw.php?truck='+encodeURIComponent(pl),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(d){
    if(!d.found){
      clearTruck();
      msg.innerHTML='<div class="warn">'+(d.inactive?'Truck is INACTIVE and cannot be loaded. ':'Truck/Plate Number not found. ')+'The Plate # is required: please enter a valid registered truck.</div>';
      return;
    }
    msg.innerHTML='';
    var sel=$('driverSel'),txt=$('driverTxt');txt.style.display='none';txt.disabled=true;sel.disabled=false;sel.style.display='';
    sel.innerHTML=d.matches.length>1?'<option value="">-- select driver --</option>':'';
    d.matches.forEach(function(m,i){var o=document.createElement('option');o.value=m.driver;o.textContent=m.driver;if(OLD.driver&&OLD.driver.toLowerCase()===m.driver.toLowerCase()){o.selected=true;}sel.appendChild(o);});
    sel.onchange = function() {
      var m = d.matches.filter(function(x) { return x.driver === sel.value; })[0];
      if (!sel.value || !m) {
        truck = null; comps = [];
        $('hauler').value = ''; $('seals').value = '';
        setLocked(false); build();
        msg.innerHTML = '<div class="warn">This plate has more than one driver on record. Select the driver.</div>';
        return;
      }
      applyTruck(m);
      msg.innerHTML = '<div style="background:#dcfce7;color:#166534;border:1px solid #86efac;padding:10px 14px;border-radius:8px;font-weight:700;">&#10003; Driver Selected: ' + esc(m.driver) + '</div>' + expFlag(m);
    };
    if(d.matches.length===1){applyTruck(d.matches[0]);msg.innerHTML=expFlag(d.matches[0]);}
    else{var pre=d.matches.filter(function(x){return OLD.driver&&x.driver.toLowerCase()===OLD.driver.toLowerCase();})[0];if(pre){applyTruck(pre);msg.innerHTML=expFlag(pre);}else{truck=null;comps=[];build();msg.innerHTML='<div class="warn">This plate has more than one driver on record. Select the driver.</div>';}}
  }).catch(function(){msg.innerHTML='<div class="warn">Could not look up the truck. The server will check the plate when you submit.</div>';});
}
$('plate').addEventListener('change',function(){lookup();});
$('plate').addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();lookup();}});
/* ===== Companies (tabs): each tab = one Header + Products ===== */
var CO_MAX={!! (int)AUTH_MAX_COMPANIES !!}, coNext={!! (int)count($cos) !!}, coTried=false, coAsk=null, coLast=null, SOP={!! json_encode($soPrefix) !!};
function pd(v){return parseInt(String(v).replace(/\D/g,''),10)||0;}
function coPanels(){return [].slice.call(document.querySelectorAll('#coPanels .co-panel'));}
function coByI(i){return coPanels().filter(function(p){return p.getAttribute('data-i')===String(i);})[0];}
function coField(p,k){return p.querySelector('[name$="]['+k+']"]');}
function coName(p,idx){var f=coField(p,'company_name'),n=f?f.value.trim():'';return n||('Company '+(idx+1));}
function coTabs(){
  var ps=coPanels(),h='';
  ps.forEach(function(p,idx){
    var on=!p.hidden,bad=p.classList.contains('bad'),nm=esc(coName(p,idx));
    h+='<div class="co-tab'+(on?' on':'')+(bad?' bad':'')+'" role="tab" tabindex="0" aria-selected="'+(on?'true':'false')+'" data-i="'+esc(p.getAttribute('data-i'))+'" title="'+nm+(bad?' - information missing':'')+'">'
      +'<span class="co-tab-l">'+nm+'</span>'+(bad?'<span class="co-dot" aria-hidden="true">!</span>':'')
      +(idx>0?'<button type="button" class="co-x" aria-label="Remove '+nm+'" title="Remove company">&times;</button>':'')+'</div>';
  });
  $('coTabs').innerHTML=h;
  $('addCo').disabled=ps.length>=CO_MAX;
  $('addCo').title=ps.length>=CO_MAX?'Maximum of '+CO_MAX+' companies':'';
}
function coShow(p){coPanels().forEach(function(x){x.hidden=(x!==p);});coTabs();}
function coAdd(){
  if(coPanels().length>=CO_MAX){return;}
  var d=document.createElement('div');d.innerHTML=$('coTpl').innerHTML.replace(/__i__/g,coNext++);
  var p=d.firstElementChild;$('coPanels').appendChild(p);
  if(coTried){coCheck();}
  coShow(p);render();
  var f=coField(p,'company_name');if(f){f.focus();}
}
function coRemove(p){
  var idx=coPanels().indexOf(p),wasOn=!p.hidden;
  p.parentNode.removeChild(p);
  var left=coPanels();
  if(coTried){coCheck();}
  if(wasOn){coShow(left[Math.max(0,idx-1)]);}else{coTabs();}
  render();
}
function coAskRemove(p,trigger){
  coAsk=p;coLast=trigger||null;
  $('coModalMsg').innerHTML='Remove <b>'+esc(coName(p,coPanels().indexOf(p)))+'</b>? The header and product information entered for this company will be discarded.';
  $('coModal').hidden=false;$('coModalNo').focus();
}
function coCloseModal(){$('coModal').hidden=true;coAsk=null;if(coLast&&document.body.contains(coLast)){coLast.focus();}coLast=null;}
/* Checks every tab. Tabs that still miss information turn red (only after the user tried to submit). Returns the messages + the first bad tab. */
function coCheck(){
  var ps=coPanels(),msgs=[],first=null,cnt={};
  ps.forEach(function(p){var f=coField(p,'control_no'),v=f?f.value.trim().toLowerCase():'';if(v){cnt[v]=(cnt[v]||0)+1;}});
  ps.forEach(function(p,idx){
    var miss=[],nm=coField(p,'company_name'),ad=coField(p,'company_address'),pk=coField(p,'pickup_date'),cn=coField(p,'control_no'),pv=pk?pk.value.trim():'',cv=cn?cn.value.trim():'',bNm=!(nm&&nm.value.trim()),bAd=!(ad&&ad.value.trim()),bPk=pv==='',bCn=false,bVol=true;
    if(bNm){miss.push('Company Name is required.');}
    if(bAd){miss.push('Company Address is required.');}
    if(bPk){miss.push('Date of Pick-up is required.');}
    if(cv===''){bCn=true;miss.push('Control No. is required.');}
    else if(/^\d{4}-$/.test(cv)){bCn=true;miss.push('Please type the control number after '+cv+'.');}
    else if(cnt[cv.toLowerCase()]>1){bCn=true;miss.push('Control No. '+cv+' is used by more than one company.');}
    [].forEach.call(p.querySelectorAll('.vol'),function(i){if(pd(i.value)>0){bVol=false;}});
    if(bVol){miss.push('Enter the requested volume for at least one product.');}
      var bSo=[];
    [].forEach.call(p.querySelectorAll('.rowline'),function(r){
      var v=r.querySelector('input.vol'),s=r.querySelector('input.so-in');
      if(!v||!s){return;}
      var bad=pd(v.value)>0&&(s.value.trim()===''||/^SO\d{4}-\d{2}-$/i.test(s.value.trim()));   /* empty or only the SO2026-10- prefix */
      s.classList.toggle('pf-bad',coTried&&bad);
      if(bad){bSo.push(PRODS[v.getAttribute('data-code')].name);}
    });
    if(bSo.length){miss.push('S.O. No. is required for '+bSo.join(', ')+'.');}
    if(nm){nm.classList.toggle('pf-bad',coTried&&bNm);}
    if(ad){ad.classList.toggle('pf-bad',coTried&&bAd);}
    if(pk){pk.classList.toggle('pf-bad',coTried&&bPk);}
    if(cn){cn.classList.toggle('pf-bad',coTried&&bCn);}
    [].forEach.call(p.querySelectorAll('.vol'),function(i){i.classList.toggle('pf-bad',coTried&&bVol);});
    p.classList.toggle('bad',coTried&&miss.length>0);
    if(miss.length){msgs.push('Company '+(idx+1)+(coName(p,idx)!=='Company '+(idx+1)?' ('+coName(p,idx)+')':'')+': '+miss.join(' '));if(!first){first=p;}}
  });
  return {msgs:msgs,first:first};
}
$('addCo').addEventListener('click',coAdd);
$('coTabs').addEventListener('click',function(e){
  var t=e.target.closest?e.target.closest('.co-tab'):null;if(!t){return;}
  var p=coByI(t.getAttribute('data-i'));if(!p){return;}
  var x=e.target.closest('.co-x');
  if(x){coAskRemove(p,x);}else{coShow(p);}
});
$('coTabs').addEventListener('keydown',function(e){
  var t=e.target;if(!t.classList||!t.classList.contains('co-tab')){return;}
  if(e.key==='Enter'||e.key===' '){e.preventDefault();var p=coByI(t.getAttribute('data-i'));if(p){coShow(p);var n=document.querySelector('#coTabs .co-tab.on');if(n){n.focus();}}}
});
$('coModalNo').addEventListener('click',coCloseModal);
$('coModalYes').addEventListener('click',function(){
  var p=coAsk;coLast=null;coCloseModal();
  if(p&&p.parentNode){coRemove(p);var t=document.querySelector('#coTabs .co-tab.on');if(t){t.focus();}}
});
$('coModal').addEventListener('click',function(e){if(e.target===$('coModal')){coCloseModal();}});
document.addEventListener('keydown',function(e){
  if($('coModal').hidden){return;}
  if(e.key==='Escape'){coCloseModal();}
  else if(e.key==='Tab'){var a=document.activeElement;if(e.shiftKey&&a===$('coModalNo')){e.preventDefault();$('coModalYes').focus();}else if(!e.shiftKey&&a===$('coModalYes')){e.preventDefault();$('coModalNo').focus();}}
});
/* S.O. No. is EMPTY for products not used. The current-month prefix (e.g. SO2026-10-) is inserted only when the product is used
   (a volume is typed, or the S.O. box is clicked). The whole box stays fully editable. A prefix with no number is cleared. Works for every tab. */
$('authForm').addEventListener('focusin',function(e){
  var t=e.target;if(!t.classList||!t.classList.contains('so-in')){return;}
  if(t.value.trim()===''){t.value=SOP;}
  setTimeout(function(){var n=t.value.length;try{t.setSelectionRange(n,n);}catch(x){}},0);
});
$('authForm').addEventListener('focusout',function(e){
  var t=e.target;if(!t.classList||!t.classList.contains('so-in')){return;}
  var v=t.closest('.rowline').querySelector('input.vol');
  if(/^SO\d{4}-\d{2}-$/i.test(t.value.trim())&&!(v&&pd(v.value)>0)){t.value='';}
});
$('authForm').addEventListener('input',function(e){
  var t=e.target;if(!t.classList){return;}
  if(t.classList.contains('vol')){
    var so=t.closest('.rowline').querySelector('input.so-in');
    if(so&&pd(t.value)>0&&so.value.trim()===''){so.value=SOP;}
    render();
  }
  if(/\[company_name\]$/.test(t.name||'')){coTabs();}
  if(coTried){coCheck();coTabs();}
});
/* ===== Whole-compartment fit (same rule as the server): every compartment is completely full with ONE product for ONE company ===== */
function coGroups(){
  var ps=coPanels(),g=[];
  CODES.forEach(function(code){ps.forEach(function(p,idx){
    var v=p.querySelector('.vol[data-code="'+code+'"]'),n=v?pd(v.value):0;
    if(n>0){g.push({p:code,c:idx,v:n,name:PRODS[code].name+(ps.length>1?' ('+coName(p,idx)+')':'')});}
  });});
  return g;
}
function canMake(caps,v){
  var reach={0:true};
  caps.forEach(function(c){var add=[];Object.keys(reach).forEach(function(x){x=+x;if(x+c<=v){add.push(x+c);}});add.forEach(function(x){reach[x]=true;});});
  return !!reach[v];
}
function fitCheck(){
  var caps=comps.map(function(x){return x.cap;}),g=coGroups(),sum=0,tot=0;
  caps.forEach(function(c){sum+=c;});g.forEach(function(x){tot+=x.v;});
  if(!caps.length||!g.length||tot!==sum){return {ok:true,skip:true};}   /* a total that differs from the capacity is reported by the capacity check */
  var multi=coPanels().length>1,list=comps.map(function(x){return '#'+x.n+' '+fmt(x.cap)+' L';}).join(', ');
  var tail='\n\nEvery compartment must be completely full with one product'+(multi?' for one company':'')+' (it cannot be left empty, partly filled'+(multi?' or shared between companies':'')+'), so each volume must be a sum of whole compartments.\n\nTruck compartments: '+list+'.';
  var bad=[];g.forEach(function(x){if(!canMake(caps,x.v)){bad.push(x.name+' '+fmt(x.v)+' L');}});
  if(bad.length){return {ok:false,short:'Cannot be loaded in whole compartments: '+bad.join('; ')+'.',msg:'These volumes cannot be loaded into the truck compartments:\n'+bad.join('\n')+tail};}
  var rem=g.map(function(x){return x.v;}),n=caps.length,failed={},nodes=0;
  function solve(i){
    if(i===n){return true;}
    if(++nodes>400000){return false;}
    var sig=i+':'+rem.join(',');
    if(failed[sig]){return false;}
    for(var k=0;k<rem.length;k++){
      if(rem[k]<caps[i]){continue;}
      rem[k]-=caps[i];
      if(solve(i+1)){return true;}
      rem[k]+=caps[i];
    }
    failed[sig]=true;return false;
  }
  if(!solve(0)){return {ok:false,short:'These volumes cannot all be loaded together in this truck - each volume must be a sum of whole compartments.',msg:'These volumes cannot all be loaded together in this truck.'+tail};}
  return {ok:true};
}
function fitAlert(msg){
  if(window.pfAlert){pfAlert(msg,{type:'error',title:'Volumes do not fit the truck compartments'});}else{alert(msg);}
}
function capMismatch(all,cap){
  var msg='ALL COMPANIES TOTAL ('+fmt(all)+' L) must equal the truck Capacity ('+fmt(cap)+' L).\n\n'+(all<cap?'Short by ':'Over by ')+fmt(Math.abs(cap-all))+' L. Adjust the requested volumes so they add up to the truck capacity.';
  if(window.pfAlert){pfAlert(msg,{type:'error',title:'Total does not match truck capacity'});}else{alert(msg);}
}
$('authForm').addEventListener('submit',function(e){
  coTried=true;var c=coCheck();
  if(c.msgs.length){e.preventDefault();coShow(c.first);alert(c.msgs.join('\n'));return;}   /* red tabs show where information is missing */
  coTabs();
  if($('plate').value.trim()===''){e.preventDefault();alert('Plate # is required.');$('plate').focus();return;}
  var capSum=0;comps.forEach(function(x){capSum+=x.cap;});
  var allSum=0,rq=requested();CODES.forEach(function(k){allSum+=rq[k];});
  if(capSum>0&&allSum!==capSum){e.preventDefault();capMismatch(allSum,capSum);return;}
  var ft=fitCheck();
  if(!ft.ok){e.preventDefault();fitAlert(ft.msg);return;}
});
coTabs();
(function(){
  /* restore a rejected submission / editing */
  build();
  if($('plate').value.trim()){lookup();}
})();
</script>
@else<?php $mine = array_values(array_filter(auth_load(), function ($it) use ($me) { return strtolower((string)($it['staff_user'] ?? '')) === strtolower($me); }));
    usort($mine, function ($a, $b) { return strcmp((string)$b['created_at'], (string)$a['created_at']); }); ?>
<div class="card"><a class="btn" href="authority_withdraw.php?new=1">NEW AUTHORITY TO WITHDRAW</a><br><br>
@if (!$mine)<p>You have not submitted any Authority to Withdraw yet.</p>@else
<div style="overflow-x:auto"><table class="t">
<tr><th>Control No.</th><th>Submitted</th><th>Pick-up</th><th>Company</th><th>Total (L)</th><th>Plate #</th><th>Status</th><th></th></tr>
@foreach ($mine as $it)
<?php $coList = !empty($it['companies']) ? array_values((array)$it['companies']) : [$it]; ?>
<tr><td>{!! implode('<br>', array_map(function ($c) { return h((string)($c['control_no'] ?? '')); }, $coList)) !!}</td><td>{{ auth_fmt_dt($it['created_at']) }}</td><td>{{ date('M d, Y', strtotime($it['pickup_date'])) }}</td>
<td>{!! implode('<br>', array_map(function ($c) { return h((string)($c['company_name'] ?? '') !== '' ? (string)$c['company_name'] : '-'); }, $coList)) !!}</td><td>{{ auth_fmt_liters($it['total_volume']) }}</td><td>{{ $it['plate_no'] !== '' ? $it['plate_no'] : '-' }}</td>
<td><span class="pill {{ auth_status_class($it['status']) }}">{{ $it['status'] }}</span>
@if ($it['status'] === 'Declined')<div style="margin-top:4px;font-size:12px;color:#a33"><b>Reason:</b> {{ $it['decline_reason'] }}</div>@endif</td>
<td><a class="btn sm" href="authority_doc.php?id={{ urlencode($it['id']) }}" target="_blank">VIEW / PRINT</a>
@if (in_array((string)($it['status'] ?? ''), ['Pending Review','Declined'], true))
<a class="btn g sm" href="authority_withdraw.php?new=1&amp;edit={{ urlencode($it['id']) }}">EDIT</a>
<form method="post" style="display:inline" onsubmit="return confirm('Delete this authority request? This cannot be undone.')"><input type="hidden" name="csrf" value="{{ app_csrf() }}"><input type="hidden" name="authority_action" value="delete"><input type="hidden" name="edit_id" value="{{ $it['id'] }}"><button class="btn r sm" type="submit">DELETE</button></form>
@endif
@foreach (($it['documents'] ?? []) as $i => $dc) <a class="btn g sm" href="authority_file.php?id={{ urlencode($it['id']) }}&amp;n={!! (int)$i !!}">{{ $dc['name'] }}</a>@endforeach</td></tr>
@endforeach</table></div>@endif</div>
@endif
@endsection