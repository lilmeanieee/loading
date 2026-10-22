@extends('layouts.app')
@section('content')
{!! $pfPre ?? '' !!}
<style>
.audit-page{--audit-ink:#172033;--audit-muted:#667085;--audit-line:#e6eaf0;--audit-panel:#fff;color:var(--audit-ink)}
.audit-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin:8px 0 20px;flex-wrap:wrap}
.audit-heading h2{margin:0 0 6px;font-size:25px;letter-spacing:-.4px}
.audit-subtitle{color:var(--audit-muted);font-size:13px;margin:0}
.audit-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:18px}
.audit-kpi{background:var(--audit-panel);border:1px solid var(--audit-line);border-radius:13px;padding:16px 18px;box-shadow:0 2px 8px rgba(16,24,40,.035);min-width:0}
.audit-kpi-label{font-size:12px;font-weight:700;color:var(--audit-muted);text-transform:uppercase;letter-spacing:.055em}
.audit-kpi-value{font-size:27px;font-weight:800;line-height:1.3;margin-top:7px;letter-spacing:-.5px}
.audit-kpi-note{font-size:12px;color:var(--audit-muted);margin-top:3px}
.audit-filter-card,.audit-table-card{background:var(--audit-panel);border:1px solid var(--audit-line);border-radius:11px;padding:13px 15px;margin-bottom:14px;box-shadow:0 2px 8px rgba(16,24,40,.035)}
.audit-section-title{font-size:14px;font-weight:800;margin:0 0 10px}
.audit-filters{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px 12px}
.audit-search-wide{grid-column:span 2}
.audit-filters label{display:block;font-size:11px;font-weight:750;color:#475467;margin-bottom:4px}
.audit-filters input,.audit-filters select{width:100%;min-width:0;box-sizing:border-box;height:35px;padding:6px 9px;border:1px solid #cfd6df;border-radius:6px;background:#fff;color:#1d2939;font-size:12px;outline:none}
.audit-filters input:focus,.audit-filters select:focus{border-color:#3567a8;box-shadow:0 0 0 3px rgba(53,103,168,.12)}
.audit-filter-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:11px}
.audit-filter-actions .btn{padding:8px 13px;font-size:12px;border-radius:6px}
.audit-table-wrap{overflow:auto;width:100%;border:1px solid var(--audit-line);border-radius:10px}
.audit-table{width:100%;min-width:1050px;border-collapse:separate;border-spacing:0;font-size:13px}
.audit-table th{background:#f8fafc;color:#475467;font-size:11px;text-transform:uppercase;letter-spacing:.055em;font-weight:800;text-align:left;padding:13px 12px;border-bottom:1px solid var(--audit-line);white-space:nowrap;position:sticky;top:0;z-index:1}
.audit-table td{padding:13px 12px;border-bottom:1px solid #edf0f4;vertical-align:top}
.audit-table tbody tr:last-child td{border-bottom:0}
.audit-table tbody tr:hover{background:#fafcff}
.audit-time{white-space:nowrap;font-variant-numeric:tabular-nums;color:#344054}
.audit-user{font-weight:750;color:#1d2939}
.audit-muted{color:var(--audit-muted);font-size:12px}
.audit-action{font-weight:750;color:#243b63;white-space:normal;min-width:140px}
.audit-module{display:inline-flex;align-items:center;border:1px solid #dbe4f0;background:#f5f8fc;color:#344b6b;border-radius:6px;padding:4px 7px;font-size:11px;font-weight:750;white-space:nowrap}
.audit-status{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:5px 9px;font-size:11px;font-weight:800;white-space:nowrap}
.audit-status:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.audit-status-success{background:#eaf8ef;color:#187443}
.audit-status-failed{background:#fff0ef;color:#b42318}
.audit-status-other{background:#f2f4f7;color:#475467}
.audit-target{font-weight:700;overflow-wrap:anywhere}
.audit-ip{font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:12px;color:#475467;white-space:nowrap}
.audit-detail-preview{max-width:230px;white-space:normal;overflow-wrap:anywhere;color:#475467;line-height:1.45}
.audit-view-btn{border:1px solid #cbd5e1;background:#fff;border-radius:7px;padding:6px 10px;font-size:12px;font-weight:750;cursor:pointer;color:#344054}
.audit-view-btn:hover{background:#f1f5f9}
.audit-empty{text-align:center;padding:36px 16px;color:var(--audit-muted)}
.audit-footer{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:16px;font-size:13px;color:var(--audit-muted)}
.audit-pagination{display:flex;gap:5px;align-items:center;flex-wrap:wrap}
.audit-pagination a{display:inline-flex;align-items:center;justify-content:center;min-width:34px;padding:7px 9px;border:1px solid var(--audit-line);border-radius:7px;text-decoration:none;color:#344054;font-weight:700;font-size:12px}
.audit-pagination a.current{background:#1d3557;border-color:#1d3557;color:#fff}
.audit-modal{display:none;position:fixed;inset:0;background:rgba(15,23,42,.58);z-index:100000;align-items:center;justify-content:center;padding:18px}
.audit-modal.open{display:flex}
.audit-modal-card{width:min(760px,100%);max-height:85vh;overflow:auto;background:#fff;border-radius:15px;box-shadow:0 24px 70px #0003}
.audit-modal-head{position:sticky;top:0;background:#fff;border-bottom:1px solid var(--audit-line);padding:17px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;z-index:2}
.audit-modal-head h3{margin:0;font-size:17px}
.audit-modal-close{border:0;background:#f2f4f7;border-radius:8px;padding:7px 11px;cursor:pointer;font-weight:800}
.audit-modal-body{padding:20px}
.audit-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.audit-detail-item{min-width:0;border:1px solid #e7ebf0;border-radius:9px;padding:11px 12px}
.audit-detail-label{font-size:11px;color:var(--audit-muted);text-transform:uppercase;letter-spacing:.05em;font-weight:800;margin-bottom:6px}
.audit-detail-value{font-size:13px;overflow-wrap:anywhere;white-space:pre-wrap}
.audit-json{background:#f8fafc;border:1px solid #e6eaf0;border-radius:9px;padding:13px;font:12px/1.55 ui-monospace,SFMono-Regular,Consolas,monospace;white-space:pre-wrap;overflow-wrap:anywhere;max-height:330px;overflow:auto}
@media(max-width:1000px){.audit-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.audit-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.audit-search-wide{grid-column:span 2}}
@media(max-width:560px){.audit-kpis{gap:8px}.audit-kpi{padding:12px}.audit-kpi-value{font-size:23px}.audit-filters{grid-template-columns:1fr}.audit-search-wide{grid-column:span 1}.audit-filter-card,.audit-table-card{padding:12px}.audit-detail-grid{grid-template-columns:1fr}.audit-heading h2{font-size:22px}}
</style>

<div class="audit-page">
    <div class="audit-heading">
        <div>
            <h2>Security &amp; Audit Log</h2>
            <p class="audit-subtitle">Review system activity, track record changes, and investigate failed actions.</p>
        </div>
    </div>

    <div class="audit-kpis">
        <div class="audit-kpi"><div class="audit-kpi-label">Matching Events</div><div class="audit-kpi-value">{!! number_format($statTotal) !!}</div><div class="audit-kpi-note">Based on current filters</div></div>
        <div class="audit-kpi"><div class="audit-kpi-label">Successful</div><div class="audit-kpi-value">{!! number_format($statSuccess) !!}</div><div class="audit-kpi-note">Recorded as SUCCESS</div></div>
        <div class="audit-kpi"><div class="audit-kpi-label">Failed</div><div class="audit-kpi-value">{!! number_format($statFailed) !!}</div><div class="audit-kpi-note">Recorded as FAILED</div></div>
        <div class="audit-kpi"><div class="audit-kpi-label">Events Today</div><div class="audit-kpi-value">{!! number_format($statToday) !!}</div><div class="audit-kpi-note">{{ date('F j, Y') }}</div></div>
    </div>

    <div class="audit-filter-card">
        <h3 class="audit-section-title">Filter activity</h3>
        <form method="get">
            <div class="audit-filters">
                <div class="audit-search-wide"><label for="audit-q">Keyword search</label><input id="audit-q" name="q" value="{{ $q }}" placeholder="User, action, IP, target, details"></div>
                <div><label for="audit-action">Action</label><select id="audit-action" name="action"><option value="">All actions</option>@foreach ($acts as $a)<option value="{{ $a }}"{!! $action === $a ? ' selected' : '' !!}>{{ audit_label((string)$a) }}</option>@endforeach</select></div>
                <div><label for="audit-user">User</label><select id="audit-user" name="user"><option value="">All users</option>@foreach ($users as $u)<option value="{{ $u }}"{!! $user === $u ? ' selected' : '' !!}>{{ $u }}</option>@endforeach</select></div>
                <div><label for="audit-status">Result</label><select id="audit-status" name="status"><option value="">All statuses</option><option value="SUCCESS"{!! $status === 'SUCCESS' ? ' selected' : '' !!}>Success</option><option value="FAILED"{!! $status === 'FAILED' ? ' selected' : '' !!}>Failed</option></select></div>
                <div><label for="audit-from">Date from</label><input id="audit-from" type="date" name="from" value="{{ $from }}"></div>
                <div><label for="audit-to">Date to</label><input id="audit-to" type="date" name="to" value="{{ $to }}"></div>
            </div>
            <div class="audit-filter-actions"><button class="btn" type="submit">Apply Filters</button><a class="btn g" href="audit_log.php">Reset</a></div>
        </form>
    </div>

    <div class="audit-table-card">
        <h3 class="audit-section-title">Activity history</h3>
        <div class="audit-table-wrap">
            <table class="audit-table">
                <thead><tr><th>Date &amp; Time</th><th>User</th><th>Action</th><th>Module</th><th>Target / Record</th><th>Result</th><th>IP Address</th><th>Details</th><th>View</th></tr></thead>
                <tbody>
                @foreach ($rows as $index => $r)<?php $details = audit_details($r['metadata_json'] ?? '');
                    $target = trim((string)($r['target_type'] ?? '') . ' ' . (string)($r['target_id'] ?? ''));
                    $rawStatus = strtoupper(trim((string)($r['status'] ?? '')));
                    $statusClass = $rawStatus === 'SUCCESS' ? 'audit-status-success' : ($rawStatus === 'FAILED' ? 'audit-status-failed' : 'audit-status-other');
                    $detailSummary = '';
                    foreach ($details as $dk => $dv) {
                        $detailSummary = (string)$dk . ': ' . audit_json_value($dv);
                        break;
                    }
                    $modalData = [
                        'time' => !empty($r['event_time']) ? date('M j, Y g:i:s A', strtotime((string)$r['event_time'])) : '—',
                        'user' => (string)($r['username'] ?: 'Unknown'),
                        'action' => audit_label((string)($r['action'] ?? '')),
                        'module' => audit_module($r),
                        'status' => $rawStatus !== '' ? $rawStatus : 'Unknown',
                        'ip' => (string)($r['ip_address'] ?? ''),
                        'target' => $target !== '' ? $target : '—',
                        'user_agent' => (string)($r['user_agent'] ?? ''),
                        'details' => $details,
                        'id' => (string)($r['id'] ?? ''),
                    ];
                    $jsonModal = json_encode($modalData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
                    <tr>
                        <td class="audit-time">{{ !empty($r['event_time']) ? date('M j, Y g:i:s A', strtotime((string)$r['event_time'])) : '—' }}</td>
                        <td><div class="audit-user">{{ $r['username'] ?: 'Unknown' }}</div><div class="audit-muted">User account</div></td>
                        <td class="audit-action">{{ audit_label((string)($r['action'] ?? '')) }}</td>
                        <td><span class="audit-module">{{ audit_module($r) }}</span></td>
                        <td><div class="audit-target">{{ $target !== '' ? $target : '—' }}</div></td>
                        <td><span class="audit-status {{ $statusClass }}">{{ $rawStatus !== '' ? audit_label($rawStatus) : 'Unknown' }}</span></td>
                        <td class="audit-ip">{{ ($r['ip_address'] ?? '') !== '' ? $r['ip_address'] : '—' }}</td>
                        <td><div class="audit-detail-preview">{{ $detailSummary !== '' ? mb_strimwidth($detailSummary, 0, 100, '…', 'UTF-8') : 'No additional details' }}</div></td>
                        <td><button class="audit-view-btn" type="button" data-audit="{{ $jsonModal ?: '{}' }}" onclick="auditOpen(this)">View details</button></td>
                    </tr>
                @endforeach
                @if (!$rows)<tr><td colspan="9" class="audit-empty">No audit records match your filters.<br><span class="audit-muted">Try changing the search terms or date range.</span></td></tr>@endif
                </tbody>
            </table>
        </div>

        <div class="audit-footer">
            <div>Showing <strong>{!! number_format(count($rows)) !!}</strong> of <strong>{!! number_format($total) !!}</strong> matching records &middot; Page {!! number_format($page) !!} of {!! number_format($pages) !!}</div>
            @if ($pages > 1)
                <nav class="audit-pagination" aria-label="Audit log pages">
                    @if ($page > 1)<?php $qs = $_GET; $qs['page'] = $page - 1; ?><a href="?{{ http_build_query($qs) }}" aria-label="Previous page">&lsaquo; Prev</a>@endif
                    @for ($i = 1; $i <= $pages; $i++)@if ($i === 1 || $i === $pages || abs($i - $page) <= 2)<?php $qs = $_GET; $qs['page'] = $i; ?><a class="{!! $i === $page ? 'current' : '' !!}" href="?{{ http_build_query($qs) }}"{!! $i === $page ? ' aria-current="page"' : '' !!}>{!! $i !!}</a>@elseif (abs($i - $page) === 3)<span class="audit-muted">…</span>@endif<!---->@endfor
                    @if ($page < $pages)<?php $qs = $_GET; $qs['page'] = $page + 1; ?><a href="?{{ http_build_query($qs) }}" aria-label="Next page">Next &rsaquo;</a>@endif
                </nav>
            @endif
        </div>
    </div>
</div>

<div class="audit-modal" id="audit-modal" role="dialog" aria-modal="true" aria-labelledby="audit-modal-title" onclick="if(event.target===this)auditClose()">
    <div class="audit-modal-card">
        <div class="audit-modal-head"><h3 id="audit-modal-title">Audit event details</h3><button type="button" class="audit-modal-close" onclick="auditClose()">Close ✕</button></div>
        <div class="audit-modal-body" id="audit-modal-body"></div>
    </div>
</div>
<script>
function auditEsc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch) {
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch];
    });
}
function auditOpen(button) {
    var data;
    try { data = JSON.parse(button.getAttribute('data-audit') || '{}'); } catch (e) { data = {}; }
    var body = document.getElementById('audit-modal-body');
    var fields = [
        ['Event ID', data.id], ['Date & Time', data.time], ['User', data.user],
        ['Action', data.action], ['Module', data.module], ['Status', data.status],
        ['IP Address', data.ip], ['Target / Record', data.target], ['User Agent', data.user_agent]
    ];
    var html = '<div class="audit-detail-grid">';
    fields.forEach(function(field) {
        html += '<div class="audit-detail-item"><div class="audit-detail-label">' + auditEsc(field[0]) +
            '</div><div class="audit-detail-value">' + auditEsc(field[1] || '—') + '</div></div>';
    });
    html += '</div><h4 style="margin:20px 0 9px">Recorded details</h4>';
    var detailText = JSON.stringify(data.details || {}, null, 2);
    html += '<pre class="audit-json">' + auditEsc(detailText === '{}' ? 'No additional details were recorded for this event.' : detailText) + '</pre>';
    body.innerHTML = html;
    document.getElementById('audit-modal').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function auditClose() {
    document.getElementById('audit-modal').classList.remove('open');
    document.body.style.overflow = '';
}
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') auditClose();
});
</script>
@endsection
