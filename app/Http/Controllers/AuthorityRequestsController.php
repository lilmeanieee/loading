<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Throwable;

class AuthorityRequestsController extends LegacyController
{
    protected array $libs = ['common_lib', 'authority_lib', 'loading_ticket_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            $pfPre = '';

            app_require_authority_review();

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!app_csrf_ok()) { http_response_code(400); pf_exit('Invalid request.'); }
                $act = (string)($_POST['action'] ?? '');
                $id  = (string)($_POST['id'] ?? '');
                $reason = app_clean((string)($_POST['reason'] ?? ''), 500);
                if (!in_array($act, ['approve', 'decline'], true)) { app_go('authority_requests.php'); }
                $adminU = (string)$_SESSION['user_id']; $adminN = (string)$_SESSION['name'];
                $back = 'authority_requests.php?id=' . urlencode($id);

                if ($act === 'decline' && $reason === '') { app_flash('Please enter the reason for declining.', 'err'); app_go($back); }
                $res = auth_locked(function () use ($act, $id, $reason, $adminU, $adminN) {
                    $items = auth_load();
                    foreach ($items as $k => $it) {
                        if (($it['id'] ?? '') !== $id) { continue; }
                        if (($it['status'] ?? '') !== 'Pending Review') { return ['err', 'This request was already ' . strtolower((string)$it['status']) . '.']; }
                        $it['reviewed_by'] = $adminU; $it['reviewed_by_name'] = $adminN;
                        if ($act === 'approve') { $it['status'] = 'Approved'; $it['approved_at'] = auth_now(); }
                        else { $it['status'] = 'Declined'; $it['declined_at'] = auth_now(); $it['decline_reason'] = $reason; }
                        $items[$k] = $it; auth_save($items);
                        return [$act, 'Authority to Withdraw ' . $it['control_no'] . ($act === 'approve' ? ' approved.' : ' declined.')];
                    }
                    return ['err', 'Request not found.'];
                });
                if ($res[0] === 'approve') {
                    /* Approval ONLY changes the status. No ticket, no inventory deduction, no print page.
                       The Admin continues on the existing Loading Ticket CREATE page, pre-filled from this Authority. */
                    $fresh = auth_find(auth_load(), $id);
                    app_go($fresh ? auth_create_url($fresh) : $back);
                }
                if ($res[0] !== 'err') sec_audit($res[0] === 'approve' ? 'AUTHORITY_APPROVED' : 'AUTHORITY_DECLINED','SUCCESS',$adminU,['target_type'=>'authority','target_id'=>$id]); app_flash($res[1], $res[0] === 'err' ? 'err' : 'ok');
                app_go('authority_requests.php');
            }

            $items = auth_load();
            $id = (string)($_GET['id'] ?? '');
            $req = $id !== '' ? auth_find($items, $id) : null;
            if ($req && empty($req['admin_seen_at'])) {   /* opened = read; the request itself is kept and its status is untouched */
                try {
                    auth_locked(function () use ($id) {
                        $all = auth_load();
                        foreach ($all as $k => $it) { if (($it['id'] ?? '') === $id && empty($it['admin_seen_at'])) { $all[$k]['admin_seen_at'] = auth_now(); $all[$k]['admin_seen_by'] = (string)($_SESSION['user_id'] ?? ''); auth_save($all); break; } }
                    });
                    $req['admin_seen_at'] = auth_now();
                } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL authority seen-mark: ' . $e->getMessage()); }
            }
             $pfPre .= auth_styles(); $pfPre .= '<style>
/* PA FUEL 118 — Authority Review professional UI (presentation only) */
:root{--ar-ink:#172033;--ar-muted:#64748b;--ar-line:#e2e8f0;--ar-blue:#1266d6;--ar-blue2:#0b4fb3;--ar-surface:#fff;--ar-bg:#f4f7fb;--ar-green:#15803d;--ar-red:#b91c1c}
body{background:var(--ar-bg)!important;color:var(--ar-ink)}
h2{display:flex;align-items:center;flex-wrap:wrap;gap:12px;margin:24px 0 20px!important;font-size:clamp(22px,2.3vw,30px)!important;font-weight:850!important;letter-spacing:-.7px;color:#111c31}
h2:before{content:"";display:inline-block;width:5px;height:32px;border-radius:8px;background:linear-gradient(180deg,#35b6ff,#1266d6);box-shadow:0 3px 12px #1266d633}
h3{font-size:13px!important;font-weight:850!important;letter-spacing:.55px;color:#1e3a5f!important;margin:0 0 10px!important;padding-bottom:8px;border-bottom:1px solid #e9eef5}
h4{font-weight:800!important;color:#334155}
.card{background:linear-gradient(145deg,#fff,#fcfdff)!important;border:1px solid #e3eaf3!important;border-radius:14px!important;padding:clamp(12px,1.5vw,18px)!important;margin:0 0 12px!important;box-shadow:0 5px 16px rgba(24,48,86,.045)!important;overflow:hidden}
.kv{display:grid!important;grid-template-columns:minmax(100px,.22fr) minmax(0,1fr) minmax(100px,.22fr) minmax(0,1fr)!important;column-gap:12px!important;row-gap:0!important;align-items:stretch}
.kv>b{padding:7px 0;color:#64748b;font-size:10px;text-transform:uppercase;letter-spacing:.4px;border-bottom:1px solid #edf1f6;align-self:center}
.kv>span{padding:7px 0;color:#1e293b;font-size:12px;font-weight:650;overflow-wrap:anywhere;border-bottom:1px solid #edf1f6;align-self:center}
.kv>b:nth-child(4n+1){grid-column:1}
.kv>span:nth-child(4n+2){grid-column:2}
.kv>b:nth-child(4n+3){grid-column:3}
.kv>span:nth-child(4n+4){grid-column:4}
.kv>b:last-of-type,.kv>span:last-child{border-bottom:0}
@media(max-width:850px){.kv{grid-template-columns:minmax(95px,.35fr) minmax(0,1fr)!important;column-gap:12px!important}.kv>b:nth-child(n),.kv>span:nth-child(n){grid-column:auto}.kv>b{padding:6px 0;font-size:10px}.kv>span{padding:6px 0;font-size:12px}}
table.t,table.at{width:100%;border-collapse:separate!important;border-spacing:0!important;min-width:760px;background:#fff;border:1px solid var(--ar-line);border-radius:12px;overflow:hidden}
table.t th,table.at th{background:#f0f5fb!important;color:#3d5069!important;font-size:10px!important;text-transform:uppercase;letter-spacing:.45px;font-weight:850!important;padding:9px 10px!important;border-bottom:1px solid #dfe7f1!important;white-space:nowrap}
table.t td,table.at td{padding:9px 10px!important;border-bottom:1px solid #edf1f6!important;color:#334155;font-size:13px;vertical-align:middle}
table.t tr:last-child td,table.at tr:last-child td{border-bottom:0!important}
table.t tbody tr:hover,table.at tbody tr:hover{background:#f6faff}
table.t td:first-child{font-weight:800;color:#1e3a5f}
.btn{display:inline-flex!important;align-items:center;justify-content:center;gap:7px;min-height:40px;padding:10px 16px!important;border:1px solid transparent!important;border-radius:10px!important;background:linear-gradient(135deg,#1677e8,#0b55bd)!important;color:#fff!important;font-size:12px!important;font-weight:850!important;letter-spacing:.35px;text-decoration:none!important;box-shadow:0 4px 10px #1266d626;transition:transform .18s ease,box-shadow .18s ease,filter .18s ease;cursor:pointer;white-space:normal}
.btn:hover{transform:translateY(-1px);filter:brightness(1.04);box-shadow:0 7px 16px #1266d633}
.btn.g{background:#fff!important;color:#34445b!important;border-color:#d7e0ec!important;box-shadow:none!important}
.btn.g:hover{background:#f3f7fc!important;border-color:#b7c8dc!important}
.btn.r{background:linear-gradient(135deg,#e44848,#b91c1c)!important;color:#fff!important;box-shadow:0 4px 10px #b91c1c22}
.btn.sm{min-height:32px;padding:7px 11px!important;border-radius:8px!important;font-size:10px!important}
.pill{display:inline-flex;align-items:center;justify-content:center;padding:6px 11px;border-radius:999px;font-size:11px;font-weight:850;letter-spacing:.2px;border:1px solid #dbe5f1;background:#f1f5f9;color:#475569}
.auth-badge{display:inline-flex;align-items:center;padding:4px 8px;border-radius:999px;background:#dc2626;color:#fff;font-size:10px;font-weight:900;letter-spacing:.5px;box-shadow:0 3px 9px #dc262633}
.warn{border:1px solid #f4d28b!important;border-radius:12px!important;padding:14px 17px!important;margin:0 0 16px!important;background:#fff8e7!important;color:#875314!important;box-shadow:0 3px 10px #8c5b0b08}
.msg.ok{border-radius:12px!important;padding:14px 16px!important;background:#eaf8ef!important;border:1px solid #b7e4c7!important;color:#176534!important}
.cot{background:#f8fafc;border:1px dashed #cbd5e1;border-radius:12px;padding:15px;color:#334155;line-height:1.8;overflow-wrap:anywhere}
textarea{width:100%;max-width:100%;box-sizing:border-box;border:1px solid #cbd5e1!important;border-radius:12px!important;padding:12px 14px!important;background:#fbfdff!important;color:#172033!important;outline:none;transition:border-color .2s,box-shadow .2s}
textarea:focus{border-color:#3182ce!important;box-shadow:0 0 0 4px #3182ce20!important}
label{display:block;font-size:13px;font-weight:750;color:#334155;margin-bottom:8px}
.card p{color:#536278;line-height:1.65}
.card a:not(.btn){font-weight:700}
form[onsubmit] .btn{margin-top:4px}
@media(max-width:700px){
 h2{margin-top:16px!important;font-size:22px!important;gap:9px}
 h2:before{height:27px}
 .kv{grid-template-columns:1fr!important}
 .kv>b{padding:10px 0 2px;border-bottom:0;font-size:10px}
 .kv>span{padding:3px 0 11px;font-size:14px}
 .card{border-radius:14px!important;padding:16px!important}
 .btn{margin:3px 2px 3px 0}
}
@media(prefers-reduced-motion:reduce){.btn,textarea{transition:none}}
</style>
'; $pfPre .= app_flash_html();
            return $this->page('authority_requests', get_defined_vars(), 'Authority to Load', 'authority_admin');
        });
    }
}