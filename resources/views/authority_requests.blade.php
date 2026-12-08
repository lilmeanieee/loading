@extends('layouts.app')
@section('content')
{!! $pfPre ?? '' !!}@if ($req)<?php $noPlate = trim((string)$req['plate_no']) === ''; $pending = $req['status'] === 'Pending Review';
    $comps = $req['compartments'] ?? []; $tno = (int)($req['loading_ticket_no'] ?? 0); $cots = auth_cot_lines($req);
    /* Notice of Violation: any suspension / ban in force on this plate (truck) or on this driver */
    $novItems = [];
    try { if (function_exists('lt_sanctions_scan')) { $sx = lt_sanctions_scan(); $pk = lt_plate((string)$req['plate_no']); $dk = strtoupper(lt_text((string)($req['driver'] ?? ''), 80));
        if ($pk !== '' && isset($sx['truck'][$pk])) { $novItems[] = ['who' => 'Truck', 'name' => $pk, 'row' => $sx['truck'][$pk]]; }
        if ($dk !== '' && isset($sx['driver'][$dk])) { $novItems[] = ['who' => 'Driver', 'name' => trim((string)$req['driver']), 'row' => $sx['driver'][$dk]]; } } }
    catch (Throwable $e) { $novItems = []; }
    $novShow = $novItems && $tno === 0 && $req['status'] !== 'Declined';
    $novTitle = count($novItems) > 1 ? 'The truck and the driver both have a violation' : ($novItems && $novItems[0]['who'] === 'Truck' ? 'The truck has a violation' : 'The driver has a violation'); ?>
<h2>Authority to Withdraw {{ implode(', ', array_filter(array_column((array)($req['companies'] ?? [['control_no' => $req['control_no']]]), 'control_no'))) }} <span class="pill {{ auth_status_class($req['status']) }}">{{ $req['status'] }}</span></h2>
@if ($novShow)<div role="alert" style="background:#fef2f2;border:2px solid #dc2626;border-left-width:8px;border-radius:10px;padding:14px 18px;margin:0 0 16px;color:#7f1d1d;box-shadow:0 4px 14px #dc262622">
 <div style="font-weight:900;font-size:16px;letter-spacing:.3px;margin-bottom:4px">&#9888; NOTICE OF VIOLATION &mdash; {{ $novTitle }}</div>
 <div style="font-size:13px;margin-bottom:10px">Please review before approving this Authority to Withdraw. Loading Tickets cannot be created for a suspended or banned truck or driver.</div>
 @foreach ($novItems as $nv)<?php $nr = $nv['row']; $isBan = (string)$nr['sanction'] === 'BANNED'; ?>
 <div style="background:#fff;border:1px solid #fca5a5;border-radius:8px;padding:10px 14px;margin-top:8px;display:flex;flex-wrap:wrap;gap:6px 28px;align-items:center">
  <span style="background:{!! $isBan ? '#b91c1c' : '#d97706' !!};color:#fff;font-weight:800;font-size:12px;padding:4px 10px;border-radius:999px">{{ $isBan ? 'BANNED' : 'SUSPENDED' }}</span>
  <span><b>{{ $nv['who'] }}:</b> {{ $nv['name'] }}</span>
  <span><b>Effective:</b> {{ !empty($nr['created_at']) ? date('M j, Y g:i A', strtotime((string)$nr['created_at'])) : '-' }}</span>
  <span><b>{{ $isBan ? 'Duration:' : 'Suspended until:' }}</b> {{ $isBan ? 'No end date (until reactivated)' : (!empty($nr['until_date']) ? date('M j, Y', strtotime((string)$nr['until_date'])) : '-') }}</span>
  @if (!empty($nr['reason']))<span><b>Reason:</b> {{ $nr['reason'] }}</span>@endif
  @if (!empty($nr['created_by']))<span><b>Issued by:</b> {{ $nr['created_by'] }}</span>@endif
 </div>
 @endforeach
</div>@endif
@if ($noPlate && $pending)<div class="warn"><b>Warning:</b> there is no Plate Number recorded for this Authority to Withdraw. You can still approve it, but the Loading Ticket cannot be completed until the truck is known.</div>@endif
@if ($pending)<div class="warn"><b>Note:</b> Staff do not allocate compartments. The Operator allocates the products per compartment when the Loading Ticket is created from this Authority.</div>@endif
<div class="card"><div class="kv">
 <b>Control No.</b><span>{{ $req['control_no'] }}</span>
 <b>Staff</b><span>{{ $req['staff_name'] }} ({{ $req['staff_user'] }})</span>
 <b>Date</b><span>{{ auth_fmt_dt($req['created_at']) }}</span>
 <b>Company</b><span>{{ trim($req['company_name'] . ' ' . $req['company_address']) }}</span>
 <b>Pick-up Date</b><span>{{ date('F d, Y', strtotime($req['pickup_date'])) }}</span>
 <b>Attention</b><span>{{ $req['attention'] }}</span>
 <b>Address</b><span>{{ $req['address'] }}</span>
 <b>To</b><span>{{ $req['to'] }}</span>
 <b>Thru</b><span>{{ $req['thru'] }}</span>
 <b>Authorized Person</b><span>{{ $req['authorized_person'] }}</span>
 <b>Hauling Company</b><span>{{ $req['hauling_company'] }}</span>
 <b>Plate #</b><span>{!! $noPlate ? '<i style="color:#a33">None recorded</i>' : h($req['plate_no']) !!}</span>
 <b>Driver</b><span>{{ $req['driver'] ?? '' }}</span>
 <b>Capacity</b><span>{{ $req['capacity'] !== '' ? auth_fmt_liters($req['capacity']) . ' L' : '' }}</span>
 <b>Total Seals</b><span>{{ $req['total_seals'] }}</span>
 <b>Destination</b><span>{{ $req['destination'] }}</span>
</div></div>
@if (count((array)($req['companies'] ?? [])) > 1)
<div class="card"><h3>COMPANIES</h3>
@foreach ($req['companies'] as $ci => $co)
<h4 style="margin:{{ $ci ? '18px' : '0' }} 0 6px">Company {{ $ci + 1 }}: {{ trim(($co['company_name'] ?? '') . ' ' . ($co['company_address'] ?? '')) }}</h4>
<div class="kv" style="margin-bottom:8px"><b>Control No.</b><span>{{ $co['control_no'] ?? '' }}</span><b>Pick-up Date</b><span>{{ date('F d, Y', strtotime($co['pickup_date'] ?? 'now')) }}</span></div>
<div style="overflow-x:auto"><table class="t"><tr><th>S.O. No.</th><th>Product Name</th><th>Volume Liters</th></tr>
@foreach ((array)($co['products'] ?? []) as $p)<tr><td>{{ $p['so_no'] ?? '' }}</td><td>{{ AUTH_PRODUCTS[$p['code'] ?? '']['name'] ?? ($p['product'] ?? '') }}</td><td>{{ auth_fmt_liters($p['volume'] ?? 0) }}</td></tr>@endforeach
<tr><th>&nbsp;</th><th>TOTAL</th><th>{{ auth_fmt_liters($co['total_volume'] ?? 0) }}</th></tr></table></div>
@endforeach</div>
@endif
<div class="card"><h3>PRODUCTS{{ count((array)($req['companies'] ?? [])) > 1 ? ' (ALL COMPANIES - TOTAL FOR THE TRUCK)' : '' }}</h3><div style="overflow-x:auto"><table class="t">
<tr><th>S.O. No.</th><th>Product Name</th><th>Volume Liters</th></tr>
@foreach ($req['products'] as $p)<?php $productCode = $p['code'] ?? auth_code_from_name((string)($p['product'] ?? ''));
    $productName = $productCode !== null && isset(AUTH_PRODUCTS[$productCode])
        ? AUTH_PRODUCTS[$productCode]['name']
        : (string)($p['product'] ?? ''); ?>
<tr>
    <td>{{ $p['so_no'] }}</td>
    <td>{{ $productName }}</td>
    <td>{{ auth_fmt_liters($p['volume']) }}</td>
</tr>
@endforeach
<tr><th>&nbsp;</th><th>TOTAL</th><th>{{ auth_fmt_liters($req['total_volume']) }}</th></tr></table></div></div>
@if ($comps || !empty($req['remarks']))
<div class="card"><h3>COMPARTMENT ALLOCATION</h3>
@if ($comps)
<div style="overflow-x:auto"><table class="at"><tr><th>Compartment</th><th class="r">Capacity</th><th>Product</th><th class="r">Allocated Volume</th></tr>
@foreach ($comps as $c)<?php $productCode = strtoupper((string)($c['product'] ?? 'X'));
$productStyle = ''; ?><tr><td>{!! (int)$c['number'] !!}</td><td class="r">{{ auth_fmt_liters($c['capacity']) }} L</td><td>{{ $productCode === 'X' ? 'NO LOAD' : (AUTH_PRODUCTS[$productCode]['label'] ?? $c['product_label']) }}</td><td class="r">{!! $c['product'] === 'X' ? '-' : h(auth_fmt_liters($c['allocated_volume'])) . ' L' !!}</td></tr>@endforeach</table></div>

<h4 style="margin:12px 0 4px">COT# / REMARKS</h4><div class="cot">{!! $cots ? implode('<br>', array_map('h', $cots)) : '&nbsp;' !!}</div>
@elseif (!empty($req['remarks']))
<p style="color:#555">This Authority was saved before compartment allocation existed (free-text COT lines).</p><div class="cot">
<?php foreach ($req['remarks'] as $i => $r) { echo h(($i + 1) . '- ' . ($r['liters'] !== null ? auth_fmt_liters($r['liters']) . ' L = ' : '') . strtoupper((string)$r['text'])) . '<br>'; } ?></div>
@endif</div>
@endif
<div class="card"><h3>SUPPORTING DOCUMENTS</h3>
<?php if (empty($req['documents'])) { echo '<p>No supporting document uploaded.</p>'; } else { foreach ($req['documents'] as $i => $dc) {
    $u = 'authority_file.php?id=' . urlencode($req['id']) . '&n=' . (int)$i; ?>
 <p>{{ $dc['name'] }} ({{ number_format($dc['size'] / 1024, 0) }} KB)
 @if (in_array($dc['ext'], ['pdf', 'png', 'jpg', 'jpeg'], true))<a class="btn g sm" target="_blank" href="{{ $u }}&amp;view=1">VIEW</a> @endif
 <a class="btn sm" href="{{ $u }}">DOWNLOAD</a></p>
<?php } ?><?php } ?></div>
@if (!$pending)
<div class="card"><div class="kv">
@if ($req['status'] === 'Approved')<b>Approved by</b><span>{{ $req['reviewed_by_name'] }} ({{ $req['reviewed_by'] }})</span><b>Approved on</b><span>{{ auth_fmt_dt($req['approved_at']) }}</span>
@else<b>Declined by</b><span>{{ $req['reviewed_by_name'] }} ({{ $req['reviewed_by'] }})</span><b>Declined on</b><span>{{ auth_fmt_dt($req['declined_at']) }}</span><b>Reason</b><span>{{ $req['decline_reason'] }}</span>@endif
</div></div>
@endif
@if ($req['status'] === 'Approved')<?php $tno = auth_existing_ticket($req); ?>
<div class="card"><h3>LOADING TICKET</h3>
@if ($tno > 0)
 <div class="msg ok">Loading Ticket #{!! $tno !!} has already been created from this Authority{!! !empty($req['loading_ticket_created_at']) ? ' (' . h(auth_fmt_dt($req['loading_ticket_created_at'])) . ')' : '' !!}.</div>
 <a class="btn" href="loading_ticket.php?view=ticket&amp;no={!! $tno !!}" target="_blank">OPEN LOADING TICKET #{!! $tno !!}</a>
@else
 <p>Loading Ticket: <b>Not yet created.</b> Approving does not create a ticket or touch the inventory.</p>
 @if ($noPlate)<div class="warn">This Authority has no Plate Number. Please select or enter the correct truck before creating the Loading Ticket.</div>@endif
 <a class="btn" href="{{ auth_create_url($req) }}"@if ($noPlate) onclick="return confirm('No plate number — are you sure you want to create this Authority Load ticket?');"@endif>CREATE TICKET</a>
@endif</div>
@endif
<div class="card">
<a class="btn g" href="authority_requests.php">BACK</a> <a class="btn g" target="_blank" href="authority_doc.php?id={{ urlencode($req['id']) }}">VIEW / PRINT DOCUMENT</a>
@if ($pending)<?php $msg = $noPlate ? 'Are you sure you want to approve this Authority to Withdraw? There is no Plate Number recorded.' : 'Are you sure you want to approve this Authority to Withdraw? You will then be taken to the Loading Ticket create page; no ticket is created yet.';
    if ($novItems) { $msg = 'WARNING: ' . implode(' and ', array_map(function ($nv) { return strtolower($nv['who']) . ' ' . $nv['name'] . ' is ' . ((string)$nv['row']['sanction'] === 'BANNED' ? 'BANNED' : 'SUSPENDED'); }, $novItems)) . ' (Notice of Violation).' . "\n\n" . $msg; } ?>
 <form method="post" style="display:inline" onsubmit="return confirm({{ json_encode($msg) }});">
  <input type="hidden" name="csrf" value="{{ app_csrf() }}"><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="{{ $req['id'] }}">
  <button class="btn">CONFIRM / APPROVE</button></form>
 <button type="button" class="btn r" onclick="document.getElementById('decl').style.display='block';this.style.display='none'">DECLINE</button>
 <form method="post" id="decl" style="display:none;margin-top:14px" onsubmit="return confirm('Are you sure you want to decline this Authority to Withdraw request?');">
  <input type="hidden" name="csrf" value="{{ app_csrf() }}"><input type="hidden" name="action" value="decline"><input type="hidden" name="id" value="{{ $req['id'] }}">
  <div class="grid" style="grid-template-columns:1fr"><div><label>Please enter the reason for declining this Authority to Withdraw request.</label><textarea name="reason" rows="3" maxlength="500" required></textarea></div></div><br>
  <button class="btn r">DECLINE REQUEST</button></form>
@endif</div>
@else<?php $f = (string)($_GET['f'] ?? 'all'); if (!in_array($f, ['pending', 'all'], true)) { $f = 'pending'; }
    $list = array_values(array_filter($items, function ($it) use ($f) { return $f === 'all' || ($it['status'] ?? '') === 'Pending Review'; }));
    usort($list, function ($a, $b) { return strcmp((string)$b['created_at'], (string)$a['created_at']); }); ?>
<h2>Authority to Load</h2>
@if (auth_pending_count() > 0)<div class="warn" style="background:#fde5e5;border-color:#d99;color:#7a1f1f"><span class="auth-badge" style="margin:0 6px 0 0">{!! (int)auth_pending_count() !!}</span><b>Please review new Authority submission{!! auth_pending_count() === 1 ? '' : 's' !!}.</b> Click REVIEW on a highlighted row.</div>@endif
<div class="card"><a class="btn{!! $f === 'all' ? '' : ' g' !!}" href="authority_requests.php?f=all">ALL / HISTORY</a>
 <a class="btn{!! $f === 'pending' ? '' : ' g' !!}" href="authority_requests.php?f=pending">PENDING ({!! (int)auth_pending_count() !!})</a><br><br>
@if (!$list)<p>{!! $f === 'pending' ? 'No pending Authority requests.' : 'No Authority requests yet.' !!}</p>@else
<div style="overflow-x:auto"><table class="t">
<tr><th>Control No.</th><th>Staff</th><th>Created</th><th>Pick-up</th><th>Company</th><th>Hauling Co.</th><th>Plate #</th><th>Total (L)</th><th>Docs</th><th>Status</th><th>Ticket</th><th></th></tr>
@foreach ($list as $it)<?php $tn = (int)($it['loading_ticket_no'] ?? 0); ?>
<tr{!! ($it['status'] === 'Pending Review' && empty($it['admin_seen_at'])) ? ' style="background:#fff6f6"' : '' !!}><td>{!! implode('<br>', array_map(function ($c) { return h((string)($c['control_no'] ?? '')); }, !empty($it['companies']) ? array_values((array)$it['companies']) : [$it])) !!}{!! ($it['status'] === 'Pending Review' && empty($it['admin_seen_at'])) ? ' <span class="auth-badge" style="margin-left:4px">NEW</span>' : '' !!}</td><td>{{ $it['staff_name'] }}</td><td>{{ auth_fmt_dt($it['created_at']) }}</td><td>{{ date('M d, Y', strtotime($it['pickup_date'])) }}</td>
<td>{!! implode('<br>', array_map(function ($c) { return h((string)($c['company_name'] ?? '') !== '' ? (string)$c['company_name'] : '-'); }, !empty($it['companies']) ? array_values((array)$it['companies']) : [$it])) !!}</td><td>{{ $it['hauling_company'] }}</td><td>{!! trim((string)$it['plate_no']) === '' ? '<i style="color:#a33">none</i>' : h($it['plate_no']) !!}</td>
<td>{{ auth_fmt_liters($it['total_volume']) }}</td><td>{!! !empty($it['documents']) ? 'Yes (' . count($it['documents']) . ')' : 'No' !!}</td>
<td><span class="pill {{ auth_status_class($it['status']) }}">{{ $it['status'] }}</span></td>
<td>{!! $tn > 0 ? '#' . $tn : ($it['status'] === 'Approved' ? '<i style="color:#a33">not yet</i>' : '') !!}</td>
<td><a class="btn sm" href="authority_requests.php?id={{ urlencode($it['id']) }}">{!! $it['status'] === 'Pending Review' ? 'PLEASE REVIEW' : 'OPEN' !!}</a></td></tr>
@endforeach</table></div>@endif</div>
@endif
@endsection