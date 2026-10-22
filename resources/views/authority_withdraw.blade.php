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
#totalVol{color:#087b56;font-size:22px;font-weight:900;font-variant-numeric:tabular-nums}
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
</style>

<h2>{!! !empty($_GET['edit']) && $isNew ? "Edit Authority to Withdraw" : ($isNew ? "Create Authority to Withdraw" : "My Authority Requests") !!}</h2>
<p style="margin:-10px 0 20px;color:#64748b;font-size:14px;line-height:1.6">{!! $isNew ? "Complete the request details, add the products and truck information, then submit it to Admin for review." : "Track your submissions, check review status, and open, edit, or print requests that are still eligible for changes." !!}</p>
@if ($isNew)<?php $old = $_SESSION['auth_old'] ?? []; unset($_SESSION['auth_old']);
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
            $old['comp_product'] = []; $old['comp_cap'] = [];
            foreach (($candidate['compartments'] ?? []) as $co) { $old['comp_product'][$co['n']] = $co['product'] ?? 'X'; $old['comp_cap'][$co['n']] = $co['capacity'] ?? ''; }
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
    $oldJs = ['driver' => (string)($old['driver'] ?? ''), 'comp_product' => (array)($old['comp_product'] ?? []), 'comp_cap' => (array)($old['comp_cap'] ?? [])]; ?>
<form method="post" enctype="multipart/form-data" id="authForm" autocomplete="off">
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
<div class="card"><h3>HEADER</h3><div class="grid">
 <div><label>Company Name</label><input name="company_name" maxlength="80" value="{!! $v('company_name') !!}"></div>
 <div><label>Company Address</label><input name="company_address" maxlength="100" value="{!! $v('company_address') !!}"></div>
 <div><label>Date of Pick-up *</label><input type="date" name="pickup_date" required value="{!! $v('pickup_date', auth_today()) !!}"></div>
 <div><label>Control No. *</label><input name="control_no" maxlength="30" required placeholder="e.g. 2026-062" value="{!! $v('control_no', substr(auth_today(), 0, 4) . '-') !!}"></div>
</div></div>

<div class="card"><h3>RECIPIENT</h3><div class="grid">
 <div><label>Attention *</label><input name="attention" maxlength="80" required value="{!! $v('attention') !!}"></div>
 <div><label>Address</label><input name="address" maxlength="100" value="{!! $v('address') !!}"></div>
 <div><label>To</label><input name="to" maxlength="60" value="{!! $v('to') !!}"></div>
 <div><label>Thru</label><input name="thru" maxlength="60" value="{!! $v('thru') !!}"></div>
</div></div>


<div class="card"><h3>AUTHORIZATION</h3><div class="grid">
  <div style="max-width:350px;width:100%;">
    <label>Authorized Person (Mr.) *</label>
    <input name="authorized_person" maxlength="60" required
           value="{!! $v('authorized_person') !!}"
           style="width:100%;max-width:350px;">
  </div>
</div></div>


<div class="card"><h3>PRODUCTS</h3>
<p style="font-size:12px;color:#555;margin-top:0">Enter the requested volume only for the products you need. Leave the others blank.</p>
<?php $soPrefix = 'SO' . (new DateTime('now', new DateTimeZone(AUTH_TZ)))->format('Y-m-'); /* e.g. SO2026-10- (follows the current month) */ ?>
@foreach (AUTH_PRODUCTS as $code => $info)
 <div class="rowline p"><div><b>{{ $info['full'] }}</b></div><input name="so_no[{{ $code }}]" maxlength="30" placeholder="S.O. No. (e.g. {{ $soPrefix }}123)" class="so-in" data-code="{{ $code }}" value="{!! $pv('so_no', $code) !!}"><input name="volume[{{ $code }}]" data-code="{{ $code }}" class="vol" inputmode="numeric" placeholder="Total Volume Liters" value="{!! $pv('volume', $code) !!}"></div>
@endforeach
<script>(function(){var P={!! json_encode($soPrefix) !!};
/* S.O. No. is EMPTY for products not used. The current-month prefix (e.g. SO2026-10-) is inserted only when the product is used
   (a volume is typed, or the S.O. box is clicked). The whole box stays fully editable (any year/month). A prefix with no number is cleared. */
document.querySelectorAll('input.so-in').forEach(function(e){
 var vol=document.querySelector('input.vol[data-code="'+e.getAttribute('data-code')+'"]');
 function fill(){if(e.value.trim()===''){e.value=P;}}
 e.addEventListener('focus',function(){fill();setTimeout(function(){var n=e.value.length;try{e.setSelectionRange(n,n);}catch(x){}},0);});
 e.addEventListener('blur',function(){if(/^SO\d{4}-\d{2}-$/i.test(e.value.trim())&&!(vol&&(parseInt(vol.value.replace(/\D/g,''),10)||0)>0)){e.value='';}});
 if(vol){vol.addEventListener('input',function(){if((parseInt(vol.value.replace(/\D/g,''),10)||0)>0){fill();}});}
});})();</script>
<p style="margin:12px 0 0"><b>TOTAL: <span id="totalVol">0</span> L</b></p>
</div>

<div class="card"><h3>HAULING INFORMATION</h3><div class="grid">
 <div><label>Plate #</label><input name="plate_no" id="plate" list="plateList" maxlength="20" value="{!! $v('plate_no') !!}"><datalist id="plateList"><?php foreach ($plates as $pl) { echo '<option value="' . h($pl) . '">'; } ?></datalist></div>
 <div><label>Driver</label><select name="driver" id="driverSel" style="display:none" disabled></select><input name="driver" id="driverTxt" maxlength="80" value="{!! $v('driver') !!}"></div>
 <div><label>Hauling Company</label><input name="hauling_company" id="hauler" maxlength="80" value="{!! $v('hauling_company') !!}"></div>
 <div><label>Capacity (total, L)</label><input id="capTotal" readonly></div>
 <div><label>Total Seals</label><input name="total_seals" id="seals" maxlength="20" value="{!! $v('total_seals') !!}"></div>
 <div><label>Destination</label><input name="destination" maxlength="80" value="{!! $v('destination') !!}"></div>
</div>
<div id="plateMsg" style="margin-top:8px"></div></div>

<div class="card"><h3>COMPARTMENT ALLOCATION</h3>
<p id="compHelp" style="font-size:12px;color:#555;margin-top:0"></p>
<table class="at" id="compTable"><thead><tr><th>Compartment</th><th class="r">Capacity</th><th>Product</th><th class="r">Allocated Volume</th><th id="thDel" style="width:40px"></th></tr></thead><tbody></tbody></table>
<button type="button" class="btn g sm" id="addComp" onclick="addManual()">+ ADD COMPARTMENT</button>
<h4 style="margin:16px 0 4px">PRODUCT TOTALS</h4>
<table class="at"><thead><tr><th>Product</th><th class="r">Requested</th><th class="r">Allocated</th><th class="r">Remaining</th></tr></thead><tbody id="sumBody"></tbody></table>
<div id="allocMsg"></div>
<h4 style="margin:16px 0 4px">COT# / REMARKS </h4>
<div class="cot" id="cotPreview" style="min-height:22px"></div>
</div>

<div class="card"><h3>SUPPORTING DOCUMENTS (optional)</h3>
<input type="file" name="docs[]" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
<p style="font-size:12px;color:#555;margin-bottom:0">PDF, DOC, DOCX, JPG, JPEG or PNG &middot; up to {!! AUTH_MAX_FILES !!} files &middot; 5 MB each. You can submit without uploading anything.</p></div>

<button class="btn">{!! !empty($editing) ? "SAVE CHANGES & RESUBMIT FOR REVIEW" : "SUBMIT FOR REVIEW" !!}</button> <a class="btn g" href="authority_withdraw.php">CANCEL</a>
</form>
<script>
var PRODS = {!! json_encode(array_map(function ($p) { return ['name' => $p['name'], 'label' => $p['label']]; }, AUTH_PRODUCTS)) !!};
var OLD = {!! json_encode($oldJs) !!};
var CODES = Object.keys(PRODS), truck = null, comps = [];   /* truck = matched registered truck (capacities locked) ; comps = [{n,cap,prod}] */
function $(i){return document.getElementById(i);}
function fmt(n){return Number(n).toLocaleString('en-US');}
function esc(s){return String(s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
function pint(v){v=String(v).replace(/[, ]/g,'');return /^\d+$/.test(v)?parseInt(v,10):0;}
function requested(){var r={};CODES.forEach(function(c){var i=document.querySelector('.vol[data-code="'+c+'"]');r[c]=i?pint(i.value):0;});return r;}
/* same rule as the server: each compartment takes min(capacity, litres still to allocate) for its product, in compartment order */
function compute(){
  var req=requested(),remain={},cap={},zero={},errs=[],tot=0;
  CODES.forEach(function(c){remain[c]=req[c];cap[c]=0;zero[c]=[];tot+=req[c];});
  comps.forEach(function(x){x.alloc=0;if(x.prod&&x.prod!=='X'&&PRODS[x.prod]){cap[x.prod]+=x.cap;x.alloc=Math.min(x.cap,remain[x.prod]);remain[x.prod]-=x.alloc;if(x.alloc<=0){zero[x.prod].push(x);}}});
  if(comps.length){
    CODES.forEach(function(c){
      if(req[c]===0&&cap[c]>0){errs.push(PRODS[c].name+' has no requested volume, but Compartment '+zero[c].map(function(z){return z.n;}).join(', ')+' is assigned to it. Set it to No Load.');}
      else if(remain[c]>0){errs.push(PRODS[c].name+' requires '+fmt(req[c])+' L but only '+fmt(cap[c])+' L of compartment capacity has been assigned (short by '+fmt(remain[c])+' L).');}
      else if(zero[c].length){var ex=0;zero[c].forEach(function(z){ex+=z.cap;});errs.push(PRODS[c].name+' is over-allocated by '+fmt(ex)+' L: Compartment '+zero[c].map(function(z){return z.n;}).join(', ')+' is not needed. Set it to No Load.');}
    });
  }
  return {req:req,remain:remain,errs:errs,total:tot};
}
function render(){
  var r=compute();
  $('totalVol').textContent=fmt(r.total);
  var rows='';CODES.forEach(function(c){var al=r.req[c]-r.remain[c];if(r.req[c]>0||al>0){rows+='<tr><td>'+esc(PRODS[c].name)+'</td><td class="r">'+fmt(r.req[c])+' L</td><td class="r">'+fmt(al)+' L</td><td class="r '+(comps.length&&r.remain[c]===0&&r.errs.length===0?'good':(comps.length?'bad':''))+'">'+fmt(r.remain[c])+' L</td></tr>';}});
  $('sumBody').innerHTML=rows||'<tr><td colspan="4">Enter a product volume above.</td></tr>';
  var cs=0;comps.forEach(function(x){cs+=x.cap;});$('capTotal').value=cs>0?fmt(cs):'';
  comps.forEach(function(x){var c=$('al'+x.n);if(c){c.textContent=(x.prod&&x.prod!=='X')?fmt(x.alloc)+' L':'-';}});
  var cot=[];comps.forEach(function(x){if(x.prod&&x.prod!=='X'&&x.alloc>0){cot.push(x.n+'- '+fmt(x.alloc)+' L = '+PRODS[x.prod].label);}});
  $('cotPreview').innerHTML=cot.length?cot.map(esc).join('<br>'):'<span style="color:#777"></span>';
  $('allocMsg').innerHTML=r.errs.length?'<div class="msg err">'+r.errs.map(esc).join('<br>')+'</div>':(comps.length&&r.total>0?'<div class="msg ok">Allocation matches the requested volume: '+fmt(r.total)+' L.</div>':'');
  return r;
}
function build(){
  var tb=document.querySelector('#compTable tbody'),h='',manual=!truck;
  comps.forEach(function(x){
    var opts='<option value="X"'+(x.prod==='X'||!x.prod?' selected':'')+'>No Load</option>';
    CODES.forEach(function(c){opts+='<option value="'+c+'"'+(x.prod===c?' selected':'')+'>'+esc(PRODS[c].name)+'</option>';});
    h+='<tr><td><b>'+x.n+'</b></td><td class="r">'+(manual?'<input name="comp_cap['+x.n+']" data-n="'+x.n+'" class="capIn" inputmode="numeric" value="'+x.cap+'" style="text-align:right">':fmt(x.cap)+' L')+'</td>'
      +'<td><select name="comp_product['+x.n+']" data-n="'+x.n+'" class="prodSel">'+opts+'</select></td><td class="r" id="al'+x.n+'">-</td>'
      +'<td>'+(manual?'<button type="button" class="btn r sm" onclick="delManual('+x.n+')">&times;</button>':'')+'</td></tr>';
  });
  tb.innerHTML=h||'<tr><td colspan="5" style="color:#777">'+(truck?'This truck has no active compartments.':'No compartments entered.')+'</td></tr>';
  $('thDel').style.display=manual?'':'none';$('addComp').style.display=manual?'':'none';
  [].forEach.call(tb.querySelectorAll('.prodSel'),function(s){function paint(){s.classList.remove('pf-prod-r95','pf-prod-r91','pf-prod-diesel','pf-prod-ethanol','pf-prod-noload');var v=(s.value||'').trim().toUpperCase();if(v==='R95')s.classList.add('pf-prod-r95');else if(v==='R91')s.classList.add('pf-prod-r91');else if(v==='ADO')s.classList.add('pf-prod-diesel');else if(v==='ETHANOL')s.classList.add('pf-prod-ethanol');else if(v==='X'||!v)s.classList.add('pf-prod-noload');s.style.borderWidth='2px';s.style.borderStyle='solid';s.style.fontWeight='700';Array.prototype.forEach.call(s.options,function(o){o.style.fontWeight='700';o.style.backgroundColor='#fff';o.style.color='#111';});}function update(){paint();var n=+s.getAttribute('data-n');comps.forEach(function(x){if(x.n===n){x.prod=s.value;}});render();}paint();s.addEventListener('change',update);s.addEventListener('input',update);});
  [].forEach.call(tb.querySelectorAll('.capIn'),function(i){i.oninput=function(){var n=+i.getAttribute('data-n');comps.forEach(function(x){if(x.n===n){x.cap=pint(i.value);}});render();};});
  $('compHelp').textContent=truck?'Capacities come from the registered truck. Choose a product for each compartment you will load; the loaded volume is calculated automatically (a compartment may be only partly filled).'
    :'No registered truck selected. Optional: enter each compartment\'s capacity and product. If you leave this empty the Admin will assign the compartments when the truck is known.';
  render();
}
function addManual(){if(truck||comps.length>={!! (int)AUTH_MAX_COMPS !!}){return;}var n=comps.length?comps[comps.length-1].n+1:1;comps.push({n:n,cap:0,prod:'X',alloc:0});build();}
function delManual(n){comps=comps.filter(function(x){return x.n!==n;});comps.forEach(function(x,i){x.n=i+1;});build();}
function setLocked(on){
  $('hauler').readOnly = on;
}
function applyTruck(m){
  truck=m;$('hauler').value=m.hauler;$('seals').value=m.seals;setLocked(true);
  var keep={};comps.forEach(function(x){keep[x.n]=x.prod;});
  comps=m.caps.map(function(c){var p=(OLD.comp_product&&OLD.comp_product[c.n])||keep[c.n]||'X';return {n:c.n,cap:c.cap,prod:p,alloc:0};});
  build();
}
function clearTruck(){if(truck){comps=[];$('hauler').value='';$('seals').value='';}truck=null;setLocked(false);$('driverSel').style.display='none';$('driverSel').disabled=true;$('driverTxt').style.display='';$('driverTxt').disabled=false;build();}
function lookup(){
  var pl=$('plate').value.trim(),msg=$('plateMsg');
  if(pl===''){msg.innerHTML='';clearTruck();return;}
  fetch('authority_withdraw.php?truck='+encodeURIComponent(pl),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(d){
    if(!d.found){
      clearTruck();
      msg.innerHTML='<div class="warn">'+(d.inactive?'Truck is INACTIVE and cannot be loaded. ':'Truck/Plate Number not found. ')+'You may continue without a Plate Number, or enter a valid registered truck. <button type="button" class="btn g sm" onclick="noPlate()">CONTINUE WITHOUT A PLATE NUMBER</button></div>';
      return;
    }
    msg.innerHTML='';
    var sel=$('driverSel'),txt=$('driverTxt');txt.style.display='none';txt.disabled=true;sel.disabled=false;sel.style.display='';
    sel.innerHTML=d.matches.length>1?'<option value="">-- select driver --</option>':'';
    d.matches.forEach(function(m,i){var o=document.createElement('option');o.value=m.driver;o.textContent=m.driver;if(OLD.driver&&OLD.driver.toLowerCase()===m.driver.toLowerCase()){o.selected=true;}sel.appendChild(o);});
    
sel.onchange = function() {
    var m = d.matches.filter(function(x) {
        return x.driver === sel.value;
    })[0];

    if (!sel.value || !m) {
        truck = null;
        comps = [];
        $('hauler').value = '';
        $('seals').value = '';
        setLocked(false);
        build();

        msg.innerHTML =
            '<div class="warn">' +
            'This plate has more than one driver on record. Select the driver.' +
            '</div>';
        return;
    }

    applyTruck(m);

    msg.innerHTML =
        '<div style="background:#dcfce7;color:#166534;' +
        'border:1px solid #86efac;padding:10px 14px;' +
        'border-radius:8px;font-weight:700;">' +
        '✓ Driver Selected: ' + esc(m.driver) +
        '</div>';
};
    if(d.matches.length===1){applyTruck(d.matches[0]);}
    else{var pre=d.matches.filter(function(x){return OLD.driver&&x.driver.toLowerCase()===OLD.driver.toLowerCase();})[0];if(pre){applyTruck(pre);}else{truck=null;comps=[];build();msg.innerHTML='<div class="warn">This plate has more than one driver on record. Select the driver.</div>';}}
  }).catch(function(){msg.innerHTML='<div class="warn">Could not look up the truck. You can still submit; the server will check the plate.</div>';});
}
function noPlate(){$('plate').value='';$('plateMsg').innerHTML='';clearTruck();}
$('plate').addEventListener('change',function(){OLD.comp_product={};lookup();});
$('plate').addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();OLD.comp_product={};lookup();}});
[].forEach.call(document.querySelectorAll('.vol'),function(i){i.oninput=render;});
$('authForm').addEventListener('submit',function(e){
  var r=compute();
  if(comps.length&&r.errs.length){e.preventDefault();alert(r.errs.join('\n'));}
});
(function(){
  /* restore a rejected submission */
  if(!$('plate').value.trim()){
    var ks=Object.keys(OLD.comp_cap||{}).map(Number).sort(function(a,b){return a-b;});
    ks.forEach(function(n){var c=pint(OLD.comp_cap[n]);if(c>0){comps.push({n:n,cap:c,prod:(OLD.comp_product&&OLD.comp_product[n])||'X',alloc:0});}});
    comps.forEach(function(x,i){x.n=i+1;});
    build();
  } else { build(); lookup(); }
})();
</script>
@else<?php $mine = array_values(array_filter(auth_load(), function ($it) use ($me) { return strtolower((string)($it['staff_user'] ?? '')) === strtolower($me); }));
    usort($mine, function ($a, $b) { return strcmp((string)$b['created_at'], (string)$a['created_at']); }); ?>
<div class="card"><a class="btn" href="authority_withdraw.php?new=1">NEW AUTHORITY TO WITHDRAW</a><br><br>
@if (!$mine)<p>You have not submitted any Authority to Withdraw yet.</p>@else
<div style="overflow-x:auto"><table class="t">
<tr><th>Control No.</th><th>Submitted</th><th>Pick-up</th><th>Authorized Person</th><th>Total (L)</th><th>Plate #</th><th>Status</th><th></th></tr>
@foreach ($mine as $it)
<tr><td>{{ $it['control_no'] }}</td><td>{{ auth_fmt_dt($it['created_at']) }}</td><td>{{ date('M d, Y', strtotime($it['pickup_date'])) }}</td>
<td>{{ $it['authorized_person'] }}</td><td>{{ auth_fmt_liters($it['total_volume']) }}</td><td>{{ $it['plate_no'] !== '' ? $it['plate_no'] : '-' }}</td>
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
