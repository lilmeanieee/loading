<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" type="image/webp" href="assets/logo1.webp">
<title>Authority to Withdraw {{ implode(', ', array_column($cos, 'control_no')) }}</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#e9ecef;font-family:Calibri,Carlito,'Segoe UI',Arial,sans-serif;color:#000}
.bar{background:#143d24;color:#fff;padding:10px 16px;display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.bar a,.bar button{background:#d9b76a;color:#143d24;border:0;border-radius:4px;padding:8px 14px;font-size:14px;cursor:pointer;text-decoration:none;font-family:inherit}
.bar span{margin-left:auto;font-size:13px}
.sheet+.sheet{margin-top:14px}#sheet.pdfmode{width:210mm}.pdfmode .sheet{margin:0;min-height:296mm}
.sheet{width:210mm;min-height:297mm;margin:14px auto;background:#fff;padding:12mm 14mm;box-shadow:0 0 6px rgba(0,0,0,.25)}
.co{text-align:center}.co h1{margin:0;font-size:26px;font-weight:normal}.co h2{margin:2px 0 0;font-size:21px;font-weight:normal}
.meta{width:58%;margin:18px 0 0 auto;font-size:16px;border-collapse:collapse}.meta td{padding:2px 4px}.meta td.l{text-align:right;width:45%}.meta td.v{border-bottom:1px solid #000}.meta tr+tr td.v{border-bottom:0}
.title{text-align:center;font-weight:bold;font-size:22px;margin:34px 0 26px;font-family:Arial,Helvetica,sans-serif}
.rec{font-size:16px;border-collapse:collapse}.rec td{padding:2px 0;vertical-align:top}.rec td.l{width:96px}
.auth{text-align:center;font-size:16px;margin:30px 0 14px;line-height:1.5}
table.pt{width:100%;border-collapse:collapse;font-size:16px;table-layout:fixed}
.pt th,.pt td{border:1px solid #000;padding:1px 4px;height:26px;overflow:hidden;white-space:nowrap}
.pt th{font-weight:bold;text-align:center}.pt td.c{text-align:center}.pt td.n{text-align:center}.pt td.rm{text-align:left}
.pt td.nb{border-top:0;border-bottom:0}
.pt tr.tot td{font-weight:bold;text-align:center}
.haul{margin-top:26px;font-size:16px;border-collapse:collapse}.haul td{padding:2px 0;vertical-align:top}.haul td.l{width:96px}.haul td.v{width:240px}
.sig{display:flex;justify-content:space-between;margin-top:42px;font-size:16px}
.sig div{width:44%}.sig .nm{margin-top:46px;text-align:center;min-height:22px}.sig .ln{border-top:1px solid #000;text-align:center;padding-top:2px}
@media print{.sheet+.sheet{page-break-before:always;break-before:page;margin-top:0}body{background:#fff}.bar{display:none}.sheet{margin:0;box-shadow:none;width:auto;min-height:0}@page{size:A4;margin:8mm}}
</style>@include('layouts.dialogs')</head><body>
<div class="bar"><button onclick="window.print()">PRINT</button><button id="pdfBtn" onclick="savePdf()">SAVE AS PDF</button><a href="{{ $back }}">BACK</a>
<span>{{ implode(', ', array_column($cos, 'control_no')) }} &middot; {{ $req['status'] }}</span></div>

<div id="sheet">
@foreach ($sheets as $sh)<?php $co = $sh['co']; $rows = $sh['rows']; $rems = $sh['rems']; $lines = $sh['lines']; ?>
<div class="sheet">
 <div class="co"><h1>{{ $co['company_name'] ?? '' }}</h1><h2>{{ $co['company_address'] ?? '' }}</h2></div>
 <table class="meta">
  <tr><td class="l">Date of Pick-up:</td><td class="v">{{ date('F d, Y', strtotime($co['pickup_date'] ?? $req['pickup_date'])) }}</td></tr>
  <tr><td class="l">Control No:</td><td class="v">{{ $co['control_no'] ?? $req['control_no'] }}</td></tr>
 </table>
 <div class="title">AUTHORITY TO WITHDRAW</div>
 <table class="rec">
  <tr><td class="l">Attention:</td><td>{!! $dash(strtoupper((string)$req['attention'])) !!}</td></tr>
  <tr><td class="l">Address:</td><td>{!! $dash(strtoupper((string)$req['address'])) !!}</td></tr>
  <tr><td class="l">To:</td><td>{!! $dash(strtoupper((string)$req['to'])) !!}</td></tr>
  <tr><td class="l">Thru:</td><td>{!! $dash(strtoupper((string)$req['thru'])) !!}</td></tr>
 </table>
 <div class="auth">This is to authorize Mr. <b><u>{{ $req['authorized_person'] }}</u></b><br>To withdraw the following products from your depot/terminal/warehouse.</div>
 <table class="pt">
  <colgroup><col style="width:21%"><col style="width:23%"><col style="width:15%"><col style="width:41%"></colgroup>
  <tr><th>S.O. No.</th><th>Product Name</th><th>Volume Liters</th><th>COT#/ Remarks</th></tr>
@for ($i = 0; $i < $lines; $i++)<?php $p = $rows[$i] ?? null; $r = $rems[$i] ?? null;
    $rt = $r !== null ? (string)$r : ''; ?>
  <tr><td class="c">{!! $p ? $dash((string)$p['so_no']) : '&nbsp;' !!}</td><td class="c"><?php $productCode = $p
        ? ($p['code'] ?? auth_code_from_name((string)($p['product'] ?? '')))
        : null;

    echo $p
        ? h($productCode !== null && isset(AUTH_PRODUCTS[$productCode])
            ? AUTH_PRODUCTS[$productCode]['name']
            : (string)($p['product'] ?? ''))
        : '&nbsp;'; ?></td><td class="c">{!! $p ? h(auth_fmt_liters($p['volume'])) : '&nbsp;' !!}</td><td class="rm">{!! $rt !== '' ? h($rt) : '&nbsp;' !!}</td></tr>
@endfor
  <tr class="tot"><td>&nbsp;</td><td>TOTAL</td><td>{{ auth_fmt_liters($sh['total']) }}</td><td>&nbsp;</td></tr>
 </table>
 <table class="haul">
  <tr><td class="l">Hauling Company:</td><td class="v" colspan="2">{!! $dash((string)$req['hauling_company']) !!}</td></tr>
  <tr><td class="l">Plate #:</td><td class="v"><b><u>{!! $dash((string)$req['plate_no']) !!}</u></b></td></tr>
  <tr><td class="l">Capacity:</td><td class="v">{!! $dash((string)$req['capacity']) !!}</td></tr>
  <tr><td class="l">Total Seals:</td><td class="v">{!! $dash((string)$req['total_seals']) !!}</td></tr>
  <tr><td class="l">Destination:</td><td class="v">{!! $dash((string)$req['destination']) !!}</td></tr>
 </table>
 <div class="sig">
  <div><div>Issued by:</div><div class="nm">{{ AUTH_ISSUED_BY_NAME }}</div><div class="ln">Customer Signature Over Printed Name</div></div>
  <div><div>Issued To:</div><div class="nm">{{ $req['authorized_person'] }}</div><div class="ln">Driver Signature Over Printed Name</div></div>
 </div>
</div>
@endforeach
</div>
<script src="assets/html2pdf.bundle.min.js"></script>
<script>
function savePdf(){
 var b=document.getElementById('pdfBtn');
 if(typeof html2pdf==='undefined'){window.print();return;}
 b.disabled=true;b.textContent='PREPARING...';var sh=document.getElementById('sheet');sh.classList.add('pdfmode');
 html2pdf().set({margin:0,filename:{!! json_encode($pdfName) !!},image:{type:'jpeg',quality:0.98},html2canvas:{scale:2,useCORS:true,backgroundColor:'#ffffff'},jsPDF:{unit:'mm',format:'a4',orientation:'portrait'},pagebreak:{mode:['css']}})
  .from(document.getElementById('sheet')).save().then(function(){sh.classList.remove('pdfmode');b.disabled=false;b.textContent='SAVE AS PDF';})
  .catch(function(){sh.classList.remove('pdfmode');b.disabled=false;b.textContent='SAVE AS PDF';alert('Could not generate the PDF. Please use PRINT instead.');});
}
</script>
</body></html>