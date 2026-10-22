@extends('layouts.app')
@section('content')


<style>
:root{--ph1:{{ TKS_COLOR_PHASE1 }};--ph2:{{ TKS_COLOR_PHASE2 }}}   /* same phase colours as the Fuel Tank Loading Planner */
.history-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:16px}
.history-head h2{margin:0}
.month-box{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.month-box label{font-size:13px;font-weight:bold}
.month-box select{padding:8px 10px;border:1px solid #ccc;border-radius:4px;background:#fff;min-width:180px}
.stat-label{font-size:12px;font-weight:bold;color:#666;text-transform:uppercase}
.stat-value{font-size:25px!important;margin-top:5px}
.stat-sub{font-size:12px;color:#777;margin-top:3px}
.report-title{font-size:18px;font-weight:bold;color:#143d24;margin:0 0 4px}
.report-sub{font-size:12px;color:#777;margin:0}
.table-wrap{overflow-x:auto}
.t th,.t td{white-space:nowrap}
.num{text-align:right!important}
.total-row td{font-weight:bold;background:#eef2ec}
.section-title{margin:4px 0 10px;font-size:17px;color:#143d24}
.empty{padding:25px;text-align:center;color:#777}
.product-r91{color:#16803c!important;font-weight:bold}
.product-r95{color:#d62828!important;font-weight:bold}
.product-diesel{color:#d4a900!important;font-weight:bold}
.product-ethanol{color:#1769aa!important;font-weight:bold}
.ph-badge{display:inline-block;padding:2px 9px;border-radius:999px;color:#fff;font-size:10.5px;font-weight:bold;letter-spacing:.5px;white-space:nowrap}
.ph-b1{background:var(--ph1)}.ph-b2{background:var(--ph2)}.ph-b0{background:#9ca3af}
.ph-tanks{margin-top:3px;font-size:10.5px;font-weight:bold;color:#555;white-space:nowrap}
.ph-view{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:0 0 12px}
.ph-view .lbl{font-size:12px;font-weight:bold;color:#666;margin-right:2px}
.ph-view a{padding:6px 14px;border:1px solid #cdd4ce;border-radius:999px;background:#fff;color:#374151;font-size:12px;font-weight:bold;text-decoration:none}
.ph-view a.on{background:#143d24;border-color:#143d24;color:#fff}
/* VIEW RECORDS OF: PHASE 1 / PHASE 2 links use the planner's phase colours for text, border, hover and active state */
.ph-view a.ph-l1{--c:var(--ph1)}.ph-view a.ph-l2{--c:var(--ph2)}
.ph-view a.ph-l1,.ph-view a.ph-l2{color:var(--c);border-color:var(--c)}
.ph-view a.ph-l1:hover,.ph-view a.ph-l2:hover{background:color-mix(in srgb,var(--c) 12%,#fff)}
.ph-view a.ph-l1.on,.ph-view a.ph-l2.on{background:var(--c);border-color:var(--c);color:#fff}
.ph-view a.ph-l1.on:hover,.ph-view a.ph-l2.on:hover{background:var(--c);filter:brightness(1.12)}
@media(max-width:700px){
    .stat-value{font-size:21px!important}
    .history-head{align-items:flex-start}
}

/* =========================================================
   PA FUEL 118 PROFESSIONAL HISTORY UI
   Presentation only — existing filters, calculations and exports stay intact.
   ========================================================= */
:root{
    --hr-ink:#172033;
    --hr-muted:#687386;
    --hr-line:#e3e9f1;
    --hr-surface:#ffffff;
    --hr-soft:#f4f7fb;
    --hr-green:#087443;
    --hr-green-dark:#075c37;
    --hr-shadow:0 10px 30px rgba(19,34,57,.07);
}
body{background:#f3f6fb}
.history-hero{
    position:relative;isolation:isolate;overflow:hidden;
    display:flex;align-items:center;justify-content:space-between;gap:22px;
    margin:0 0 22px;padding:27px 30px;border:1px solid rgba(255,255,255,.14);
    border-radius:20px;color:#fff;
    background:linear-gradient(120deg,#0b2d25 0%,#0b6141 58%,#087f70 100%);
    box-shadow:0 16px 36px rgba(7,76,53,.18)
}
.history-hero:before,.history-hero:after{
    content:"";position:absolute;z-index:-1;border-radius:50%;pointer-events:none
}
.history-hero:before{width:280px;height:280px;right:8%;top:-170px;border:1px solid rgba(255,255,255,.16);box-shadow:0 0 0 28px rgba(255,255,255,.035),0 0 0 58px rgba(255,255,255,.025)}
.history-hero:after{width:180px;height:180px;right:-55px;bottom:-115px;background:rgba(255,255,255,.07)}
.history-hero-copy{position:relative;z-index:1;min-width:0}
.history-kicker{display:flex;align-items:center;gap:8px;margin:0 0 9px;color:#b9f4d8;font-size:11px;font-weight:800;letter-spacing:1.8px;text-transform:uppercase}
.history-kicker:before{content:"";display:inline-block;width:23px;height:2px;background:#7ee7b4;border-radius:3px}
.history-hero h1{margin:0;color:#fff;font-size:clamp(25px,3vw,35px);line-height:1.15;font-weight:850;letter-spacing:-.7px}
.history-hero p{max-width:690px;margin:10px 0 0;color:rgba(255,255,255,.78);font-size:13px;line-height:1.65}
.history-hero-mark{display:flex;align-items:center;justify-content:center;flex:0 0 76px;width:76px;height:76px;border:1px solid rgba(255,255,255,.25);border-radius:21px;background:rgba(255,255,255,.11);box-shadow:inset 0 1px rgba(255,255,255,.16);font-size:34px;backdrop-filter:blur(8px)}
.ph-view{gap:8px;margin:0 0 13px;align-items:center}
.ph-view .lbl{color:#687386;font-size:10px;font-weight:850;letter-spacing:1px}
.ph-view a{padding:8px 14px;border-radius:10px;border-color:#dbe3ec;background:#fff;color:#344054;font-size:11px;letter-spacing:.2px;transition:transform .18s ease,box-shadow .18s ease,background .18s ease}
.ph-view a:hover{transform:translateY(-1px);box-shadow:0 5px 14px rgba(16,24,40,.08)}
.ph-view a.on{background:#172b3b;border-color:#172b3b;box-shadow:0 4px 10px rgba(23,43,59,.13)}
.ph-view a.ph-l1.on{background:var(--ph1);border-color:var(--ph1)}
.ph-view a.ph-l2.on{background:var(--ph2);border-color:var(--ph2)}
.history-head{padding:0 1px 13px;align-items:flex-end}
.history-head h2{color:var(--hr-ink);font-size:24px;font-weight:850;letter-spacing:-.45px}
.month-box{gap:9px}
.month-box label{color:#475467;font-size:10px;font-weight:850;letter-spacing:.75px}
.month-box input[type="date"],.month-box input[type="text"],.month-box select{
    min-height:40px!important;padding:9px 12px!important;border:1px solid #d8e0e9!important;border-radius:10px!important;
    background:#fff!important;color:#172033!important;outline:none;box-shadow:0 1px 2px rgba(16,24,40,.03);
    transition:border-color .18s ease,box-shadow .18s ease
}
.month-box input:focus,.month-box select:focus{border-color:#0b9464!important;box-shadow:0 0 0 3px rgba(11,148,100,.12)!important}
.month-box button,.month-box .btn{min-height:40px;border-radius:10px!important;padding:9px 15px!important;font-size:11px;font-weight:800;letter-spacing:.3px}
.card{
    border:1px solid var(--hr-line)!important;border-radius:16px!important;background:var(--hr-surface)!important;
    box-shadow:var(--hr-shadow)!important
}
.report-title{color:var(--hr-ink);font-size:15px;letter-spacing:.15px}
.report-title .ph-badge{padding:5px 10px;font-size:9px;letter-spacing:.65px}
.cards{gap:13px!important;margin:0 0 18px}
.cards>.card{position:relative;overflow:hidden;min-width:0;padding:18px 19px!important;transition:transform .2s ease,box-shadow .2s ease}
.cards>.card:hover{transform:translateY(-2px);box-shadow:0 15px 32px rgba(19,34,57,.10)!important}
.cards>.card:before{content:"";position:absolute;left:0;top:0;bottom:0;width:3px;background:#0b9464;opacity:.85}
.cards>.card:nth-child(2):before{background:#16803c}
.cards>.card:nth-child(3):before{background:#d62828}
.cards>.card:nth-child(4):before{background:#d4a900}
.cards>.card:nth-child(5):before{background:#1769aa}
.cards>.card:nth-child(6):before{background:#64748b}
.stat-label{color:#667085;font-size:10px;letter-spacing:.8px}
.stat-value{display:block;color:var(--hr-ink);font-size:clamp(21px,2vw,27px)!important;font-weight:850;letter-spacing:-.6px;line-height:1.25;font-variant-numeric:tabular-nums}
.stat-sub{color:#7a8495;font-size:11px}
.section-title{color:var(--hr-ink);font-size:16px;font-weight:850;letter-spacing:-.2px;margin:2px 0 14px}
.table-wrap{border:1px solid #e7ecf2;border-radius:12px}
.t{width:100%;border-collapse:separate!important;border-spacing:0!important}
.t th{position:sticky;top:0;z-index:1;padding:12px 13px!important;background:#f3f6fa!important;color:#536174!important;border-bottom:1px solid #dfe6ee!important;font-size:10px!important;font-weight:850!important;letter-spacing:.55px;text-transform:uppercase}
.t td{padding:12px 13px!important;border-bottom:1px solid #edf0f4!important;color:#344054;font-size:12px!important;vertical-align:middle}
.t tbody tr:last-child td,.t tr:last-child td{border-bottom:0!important}
.t tr:not(.total-row):hover td{background:#f8fbff}
.t td b{color:#172033}
.t .num{font-variant-numeric:tabular-nums}
.total-row td{background:#eaf5ee!important;color:#155d3b!important;border-top:1px solid #d1e8d9!important;font-weight:850!important}
.total-row td:first-child{border-radius:0 0 0 10px}
.empty{padding:30px!important;color:#7b8797!important;font-size:12px!important}
.ph-badge{padding:4px 9px;font-size:9px;letter-spacing:.6px}
.ph-tanks{color:#687386;font-size:10px}
a.btn{border-radius:8px!important;transition:transform .16s ease,filter .16s ease;white-space:nowrap}
a.btn:hover{transform:translateY(-1px);filter:brightness(1.04)}
/* Keep the export action prominent without changing its destination. */
a[href*="export=excel"]{display:inline-flex;align-items:center;gap:7px;padding:10px 15px!important;border-radius:10px!important;box-shadow:0 5px 12px rgba(33,115,70,.15)}
@media(max-width:800px){
    .history-hero{padding:22px;border-radius:16px}
    .history-hero-mark{flex-basis:58px;width:58px;height:58px;border-radius:16px;font-size:27px}
    .history-head{align-items:flex-start}
    .month-box{width:100%}
    .month-box input[type="text"]{width:100%!important}
    .cards{grid-template-columns:repeat(2,minmax(0,1fr))!important}
    .t th,.t td{padding:10px!important}
}
@media(max-width:520px){
    .history-hero{padding:19px;gap:12px}
    .history-hero-mark{flex-basis:45px;width:45px;height:45px;border-radius:13px;font-size:22px}
    .history-hero h1{font-size:24px}
    .history-hero p{font-size:12px}
    .ph-view{align-items:flex-start}
    .ph-view .lbl{width:100%;margin-bottom:2px}
    .ph-view a{padding:7px 10px;font-size:10px}
    .history-head h2{font-size:21px}
    .cards{grid-template-columns:1fr 1fr!important;gap:9px!important}
    .cards>.card{padding:14px 13px!important}
    .stat-value{font-size:19px!important}
    .stat-label{font-size:9px}
    .card{padding:13px!important}
}

</style>




<div class="ph-view">
    <span class="lbl">HISTORY VIEW:</span>
    @foreach (['date' => 'SPECIFIC DATE', 'month' => 'MONTH', 'range' => 'DATE RANGE', 'overall' => 'OVERALL HISTORY'] as $vm => $vl)<?php $vq = ['view' => $vm, 'phase' => $phaseView];
        if ($vm === 'date') { $vq['date'] = $selectedDate; }
        if ($vm === 'month') { $vq['month'] = $selectedMonth; }
        if ($vm === 'range') { $vq['from'] = $rangeFrom; $vq['to'] = $rangeTo; } ?>
        <a class="{!! $viewMode === $vm ? 'on' : '' !!}" href="?{{ http_build_query($vq) }}">{{ $vl }}</a>
    @endforeach
</div>

<div class="ph-view">
    <span class="lbl">VIEW RECORDS OF:</span>
    @foreach (['1' => 'PHASE 1', '2' => 'PHASE 2', 'all' => 'ALL'] as $pv => $pl)<?php $pq = $viewQuery + ['phase' => $pv]; ?>
        <a class="{!! (string)$pv === '1' ? 'ph-l1 ' : ((string)$pv === '2' ? 'ph-l2 ' : '') !!}{!! $phaseView === (string)$pv ? 'on' : '' !!}" href="?{{ http_build_query($pq) }}">{{ $pl }}</a>
    @endforeach
</div>

<div class="history-head">
    <div>
        <h2>Loading History</h2>
    </div>

    <form method="get" class="month-box">
        <input type="hidden" name="view" value="{{ $viewMode }}">
        <input type="hidden" name="phase" value="{{ $phaseView }}">
@if ($viewMode === 'date')
        <label for="date">SELECT DATE:</label>
        <input
            type="date"
            id="date"
            name="date"
            value="{{ $selectedDate }}"
            required
            onchange="if(this.value){this.form.submit()}"
            style="padding:8px 10px;border:1px solid #ccc;border-radius:4px;background:#fff;min-width:170px"
        >
        <noscript><button class="btn" type="submit">VIEW</button></noscript>
@elseif ($viewMode === 'month')
        <label for="month">SELECT MONTH:</label>
        <select id="month" name="month" onchange="this.form.submit()">
            @foreach ($availableMonths as $m)<?php $mdt = DateTime::createFromFormat('!Y-m', $m); ?>
                <option value="{{ $m }}" {!! $m === $selectedMonth ? 'selected' : '' !!}>{{ $mdt ? strtoupper($mdt->format('F Y')) : $m }}</option>
            @endforeach
        </select>
        <noscript><button class="btn" type="submit">VIEW</button></noscript>
@elseif ($viewMode === 'range')
        <label for="from">FROM:</label>
        <input type="date" id="from" name="from" value="{{ $rangeFrom }}" required>
        <label for="to">TO:</label>
        <input type="date" id="to" name="to" value="{{ $rangeTo }}" min="{{ $rangeFrom }}" required>
        <button class="btn" type="submit">SEARCH LOADS</button>
        <script>
        (function(){
            var from=document.getElementById('from'), to=document.getElementById('to');
            if(from && to){ from.addEventListener('change',function(){to.min=from.value;if(to.value && to.value<from.value)to.value=from.value;}); }
        })();
        </script>
@else
        <label for="q">SEARCH HISTORY:</label>
        <input
            type="text"
            id="q"
            name="q"
            value="{{ $searchQ }}"
            maxlength="100"
            placeholder="Search ticket / plate / driver / account / hauler..."
            autocomplete="off"
            style="padding:8px 10px;border:1px solid #ccc;border-radius:4px;background:#fff;width:340px;max-width:100%"
        >
        <button class="btn" type="submit">SEARCH</button>
        @if ($searchQ !== '')
            <a class="btn" href="?view=overall&phase={{ $phaseView }}">CLEAR</a>
        @endif
@endif
    </form>
</div>

<div class="card" style="padding:12px 16px">
    <div class="report-title">{{ $reportTitle }} <span class="ph-badge {!! $phaseView === '1' ? 'ph-b1' : ($phaseView === '2' ? 'ph-b2' : 'ph-b0') !!}" style="vertical-align:middle">{{ $phaseViewLabel }}</span></div>
</div>

<!-- TOTALS OF THE FINAL FILTERED RECORDS -->
<div class="cards">
    <div class="card">
        <div class="stat-label">Total Load</div>
        <b class="stat-value">{!! hr_num($summary['total']) !!} L</b>
        <div class="stat-sub">{!! hr_num($summary['tickets']) !!} ticket(s)</div>
    </div>
    <div class="card">
        <div class="stat-label product-r91">R91 — Unleaded</div>
<b class="stat-value product-r91">{!! hr_num($summary['R91']) !!} L</b>
    </div>
    <div class="card">
        <div class="stat-label product-r95">R95 — Premium</div>
<b class="stat-value product-r95">{!! hr_num($summary['R95']) !!} L</b>
    </div>
    <div class="card">
        <div class="stat-label product-diesel">BioDiesel</div>
<b class="stat-value product-diesel">{!! hr_num($summary['ADO']) !!} L</b>
    </div>
    <div class="card">
        <div class="stat-label product-ethanol">Ethanol</div>
<b class="stat-value product-ethanol">{!! hr_num($summary['ETHANOL']) !!} L</b>
    </div>
    <div class="card">
        <div class="stat-label">Tickets</div>
        <b class="stat-value">{!! hr_num($summary['tickets']) !!}</b>
    </div>
</div>

<!-- TOTAL BY PLATE -->
<div class="card">
    <h3 class="section-title">Total by Plate</h3>
    <div class="table-wrap">
        <table class="t">
            <tr>
                <th>Plate No.</th>
                <th>Driver</th>
                <th class="num">Trips</th>
               <th class="num product-r91">R91</th>
<th class="num product-r95">R95</th>
<th class="num product-diesel">Biodiesel</th>
<th class="num product-ethanol">Ethanol</th>
                <th class="num">Total Load</th>
            </tr>
            @if (!$plateSummary)
                <tr><td colspan="8" class="empty">No loading records for this filter.</td></tr>
            @else
                @foreach ($plateSummary as $p)
                    <tr>
                        <td><b>{{ $p['plate'] }}</b></td>
                        <td>{{ $p['driver'] }}</td>
                        <td class="num">{!! hr_num($p['trips']) !!}</td>
                        <td class="num product-r91">{!! hr_num($p['R91']) !!}</td>
<td class="num product-r95">{!! hr_num($p['R95']) !!}</td>
<td class="num product-diesel">{!! hr_num($p['ADO']) !!}</td>
<td class="num product-ethanol">{!! hr_num($p['ETHANOL']) !!}</td>
                        <td class="num"><b>{!! hr_num($p['total']) !!}</b></td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="2">{{ $totalWord }}</td>
                    <td class="num">{!! hr_num($summary['tickets']) !!}</td>
                    <td class="num">{!! hr_num($summary['R91']) !!}</td>
                    <td class="num">{!! hr_num($summary['R95']) !!}</td>
                    <td class="num">{!! hr_num($summary['ADO']) !!}</td>
                    <td class="num">{!! hr_num($summary['ETHANOL']) !!}</td>
                    <td class="num">{!! hr_num($summary['total']) !!}</td>
                </tr>
            @endif
        </table>
    </div>
</div>

<!-- DETAILED HISTORY -->
<div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:10px">
    <h3 class="section-title" style="margin:0">
        Detailed Ticket History — {{ $scopeLabel }}{!! $searchQ !== '' ? ' — SEARCH: ' . h($searchQ) : '' !!}
    </h3>

    <a
        class="btn"
        href="?{{ http_build_query($viewQuery + ['phase' => $phaseView, 'export' => 'excel']) }}"
        style="background:#217346;color:#fff;font-weight:bold"
    >
        EXPORT EXCEL
    </a>
</div>

    <div class="table-wrap">
        <table class="t">
            <tr>
                <th>Ticket</th>
                <th>Phase</th>
                <th>Date</th>
                <th>Time</th>
                <th>Plate No.</th>
                <th>Driver</th>
                <th>Account</th>
                <th>Hauler</th>
                <th class="num">R91</th>
                <th class="num">R95</th>
                <th class="num">Biodiesel</th>
                <th class="num">Ethanol</th>
                <th class="num">Total L</th>
                <th>Prepared By</th>
                <th>Action</th>
            </tr>
            @if (!$dateTickets)
                <tr><td colspan="15" class="empty">{{ $emptyMsg }}</td></tr>
            @else
                @foreach ($dateTickets as $r)
                    <tr>
                        <td><b>{{ $r['no'] }}</b></td>
                        <td>{!! hr_phase_badge($r) !!}{!! hr_tank_html($r) !!}</td>
                        <td>{{ hr_date($r['date'] ?? '') }}</td>
                        <td>{{ hr_time($r) }}</td>
                        <td><b>{{ $r['plate'] ?? '' }}</b></td>
                        <td>{{ $r['driver'] ?? '' }}</td>
                        <td>{{ $r['account'] ?? '' }}</td>
                        <td>{{ $r['hauler'] ?? '' }}</td>
                        <td class="num product-r91">{!! hr_num($r['_r91']) !!}</td>
<td class="num product-r95">{!! hr_num($r['_r95']) !!}</td>
<td class="num product-diesel">{!! hr_num($r['_ado']) !!}</td>
<td class="num product-ethanol">{!! hr_num($r['_ethanol']) !!}</td>
                        <td class="num"><b>{!! hr_num($r['_total']) !!}</b></td>
                        <td>{{ $r['prepared_by'] ?? '' }}</td>
                        <td>
                            <a class="btn" href="loading_ticket.php?view=ticket&no={!! (int)$r['no'] !!}" target="_blank">VIEW</a>
                        </td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="8">{{ $totalRowLabel }}</td>
                    <td class="num">{!! hr_num($summary['R91']) !!}</td>
                    <td class="num">{!! hr_num($summary['R95']) !!}</td>
                    <td class="num">{!! hr_num($summary['ADO']) !!}</td>
                    <td class="num">{!! hr_num($summary['ETHANOL']) !!}</td>
                    <td class="num">{!! hr_num($summary['total']) !!}</td>
                    <td colspan="2"></td>
                </tr>
            @endif
        </table>
    </div>
</div>
@endsection
