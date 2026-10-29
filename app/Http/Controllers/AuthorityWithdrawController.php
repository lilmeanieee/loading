<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class AuthorityWithdrawController extends LegacyController
{
    protected array $libs = ['common_lib', 'authority_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            $pfPre = '';

            app_require_staff();

            $me = (string)$_SESSION['user_id'];

            /* Truck lookup for the form (staff only; returns just what the form needs). Capacities come from Truck Management. */
            if (isset($_GET['truck'])) {
                header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
                $out = ['found' => false, 'inactive' => false, 'matches' => []];
                auth_lt();
                [$matches, $inactive] = auth_trucks_for_plate(lt_plate((string)$_GET['truck']));
                foreach ($matches as $t) {
                    $caps = []; foreach (lt_active($t) as $n => $c) { $caps[] = ['n' => (int)$n, 'cap' => (int)$c]; }
                    $ex = lt_truck_expiry($t); $out['matches'][] = ['plate' => $t['plate'], 'driver' => $t['driver'], 'hauler' => $t['hauler'], 'seals' => (string)$t['seals'], 'caps' => $caps, 'exp_state' => $ex['state'], 'exp_label' => $ex['label']];
                }
                $out['found'] = count($out['matches']) > 0; $out['inactive'] = $inactive;
                echo json_encode($out); pf_exit();
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!app_csrf_ok()) { http_response_code(400); pf_exit('Invalid request.'); }
                $action = (string)($_POST['authority_action'] ?? 'create');
                $editId = trim((string)($_POST['edit_id'] ?? ''));
                if ($action === 'delete') {
                    try {
                        auth_locked(function () use ($editId, $me) {
                            $items = auth_load(); $found = false;
                            foreach ($items as $i => $it) {
                                if (($it['id'] ?? '') !== $editId || strcasecmp((string)($it['staff_user'] ?? ''), $me) !== 0) continue;
                                if (!in_array((string)($it['status'] ?? ''), ['Pending Review','Declined'], true)) throw new RuntimeException('Only requests not yet approved can be deleted.');
                                foreach (($it['documents'] ?? []) as $dc) { $f = AUTH_UPLOAD_DIR . '/' . basename((string)($dc['stored'] ?? '')); if (is_file($f)) @unlink($f); }
                                unset($items[$i]); auth_save(array_values($items)); $found = true; break;
                            }
                            if (!$found) throw new RuntimeException('Request not found or you do not have permission to delete it.');
                        });
                        app_flash('Authority request deleted.','ok');
                    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } app_flash($e->getMessage(),'err'); }
                    app_go('authority_withdraw.php');
                }
                $items = auth_load();
                if ($action === 'edit') {
                    $existing = auth_find($items, $editId);
                    if (!$existing || strcasecmp((string)($existing['staff_user'] ?? ''), $me) !== 0 ||
                        !in_array((string)($existing['status'] ?? ''), ['Pending Review','Declined'], true)) {
                        app_flash('Only your own requests that have not been approved can be edited.','err');
                        app_go('authority_withdraw.php');
                    }
                    $itemsForValidation = array_values(array_filter($items, function($it) use ($editId) { return (string)($it['id'] ?? '') !== $editId; }));
                    [$d, $err] = auth_validate_form($_POST, $itemsForValidation);
                    if (!$err) { [$newDocs, $err] = auth_collect_uploads('docs'); } else { $newDocs = []; }
                    if ($err) {
                        $_SESSION['auth_old'] = $_POST;
                        app_flash($err, 'err'); app_go('authority_withdraw.php?new=1&edit='.rawurlencode($editId));
                    }
                    try {
                        auth_locked(function () use ($d, $newDocs, $editId, $me) {
                            $items = auth_load(); $found = false;
                            foreach ($items as &$it) {
                                if (($it['id'] ?? '') !== $editId || strcasecmp((string)($it['staff_user'] ?? ''), $me) !== 0) continue;
                                if (!in_array((string)($it['status'] ?? ''), ['Pending Review','Declined'], true)) throw new RuntimeException('This request has already been approved and cannot be edited.');
                                $meta = $it;
                                foreach ($d as $k => $v) $it[$k] = $v;
                                foreach (['attention','address','to','thru','authorized_person'] as $rk) { if (($d[$rk] ?? '') === '') { $it[$rk] = (string)($meta[$rk] ?? ''); } }   /* removed from the form: keep what an older request already has */
                                $it['documents'] = array_merge((array)($meta['documents'] ?? []), $newDocs);
                                $it['id'] = $meta['id']; $it['staff_user'] = $meta['staff_user']; $it['staff_name'] = $meta['staff_name'];
                                $it['created_at'] = $meta['created_at']; $it['status'] = 'Pending Review';
                                $it['reviewed_by'] = ''; $it['reviewed_by_name'] = ''; $it['approved_at'] = ''; $it['declined_at'] = ''; $it['decline_reason'] = '';
                                $it['loading_ticket_no'] = 0; $it['loading_ticket_created_at'] = '';
                                $found = true; break;
                            }
                            unset($it);
                            if (!$found) throw new RuntimeException('Request not found.');
                            auth_save($items);
                        });
                        unset($_SESSION['auth_old']);
                        sec_audit('AUTHORITY_REQUEST_EDITED','SUCCESS',$me,['target_type'=>'authority','target_id'=>$editId]);
                        app_flash('Authority request updated and sent back for review.','ok');
                        app_go('authority_withdraw.php');
                    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                        foreach ($newDocs as $dc) { $f=AUTH_UPLOAD_DIR.'/'.basename((string)($dc['stored'] ?? '')); if(is_file($f)) @unlink($f); }
                        $_SESSION['auth_old'] = $_POST;
                        app_flash($e->getMessage(),'err'); app_go('authority_withdraw.php?new=1&edit='.rawurlencode($editId));
                    }
                }
                [$d, $err] = auth_validate_form($_POST, $items);
                $stored = [];
                if (!$err) { [$stored, $err] = auth_collect_uploads('docs'); }
                if ($err) {
                    $_SESSION['auth_old'] = $_POST;
                    app_flash($err, 'err'); app_go('authority_withdraw.php?new=1');
                }
                try {
                    $control = auth_locked(function () use ($d, $stored, $me) {
                        $items = auth_load();
                        $dupCtl = auth_dup_control($items, $d); if ($dupCtl !== null) { throw new RuntimeException('DUP:' . $dupCtl); }
                        $d['id'] = bin2hex(random_bytes(8)); $d['staff_user'] = $me;
                        $d['staff_name'] = (string)$_SESSION['name']; $d['created_at'] = auth_now();
                        $d['documents'] = $stored; $d['status'] = 'Pending Review';
                        $d['reviewed_by'] = ''; $d['reviewed_by_name'] = ''; $d['approved_at'] = ''; $d['declined_at'] = ''; $d['decline_reason'] = '';
                        $d['loading_ticket_no'] = 0; $d['loading_ticket_created_at'] = '';
                        $items[] = $d; auth_save($items); return implode(', ', array_column($d['companies'], 'control_no'));
                    });
                } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                    \Illuminate\Support\Facades\Log::error('PA FUEL authority save failed', ['message' => $e->getMessage(), 'where' => $e->getFile() . ':' . $e->getLine()]);
                    foreach ($stored as $s) { @unlink(AUTH_UPLOAD_DIR . '/' . $s['stored']); }
                    $_SESSION['auth_old'] = $_POST;
                    app_flash(strpos($e->getMessage(), 'DUP:') === 0 ? 'Control No. ' . substr($e->getMessage(), 4) . ' already exists. Please enter a different Control No.' : 'Could not save the request. Please try again.', 'err');
                    app_go('authority_withdraw.php?new=1');
                }
                unset($_SESSION['auth_old']);
                sec_audit('AUTHORITY_REQUEST_CREATED','SUCCESS',$me,['target_type'=>'authority','target_id'=>$control]);
                app_flash('Authority to Withdraw ' . $control . ' submitted. Status: Pending Review.');
                app_go('authority_withdraw.php');
            }

            $isNew = !empty($_GET['new']);
             $pfPre .= auth_styles(); $pfPre .= app_flash_html(); 
            return $this->page('authority_withdraw', get_defined_vars(), 'Authority to Withdraw', 'authority');
        });
    }
}