<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class LoadingTicketController extends LegacyController
{
    protected array $libs = ['common_lib', 'authority_lib', 'loading_ticket_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
                /* ===== Boot =========================================================== */
                lt_init();
                app_require_login();

                /* ===== POST actions =================================================== */
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    if (!lt_csrf_ok()) { http_response_code(400); pf_exit('Invalid request. Reload the page and try again.'); }
                    $a = (string)($_POST['action'] ?? '');

                    /* PHASE SWITCH (Create Ticket page). Changes ONLY the active phase (tks_set_phase); tank volumes, Phase 1 / Phase 2 settings,
                       ledger and recent loads are not touched. Same function the Fuel Tank Loading Planner uses. */
                    if ($a === 'set_phase') {
                        header('Content-Type: application/json; charset=utf-8');
                        if (!lt_can_switch_phase()) { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'You are not authorized to switch the phase.']); pf_exit(); }
                        try { $err = tks_set_phase($_POST['phase'] ?? ''); } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('[PA FUEL 118 phase switch] ' . $e->getMessage()); $err = 'Phase switch failed while saving the active phase. Check the PHP error log and database table tank_planner.'; }
                        echo json_encode($err === '' ? ['ok' => true, 'phase' => tks_active_phase()] : ['ok' => false, 'error' => $err]);
                        pf_exit();
                    }

                    if ($a === 'generate') {
                        $plate  = lt_plate($_POST['plate'] ?? '');
                        $driver = lt_text($_POST['selected_driver'] ?? '', 80);
                        /* AUTHORITY MODE: the CREATE page was opened from an approved Authority to Withdraw (hidden authority_id). Absent for manual tickets. */
                        $authId = trim((string)($_POST['authority_id'] ?? ''));
                        $authQ  = $authId !== '' ? '&authority=' . urlencode($authId) : '';
                        $authReq = null; $authAlloc = []; $buildPost = $_POST;

                        $trucks = lt_trucks_load();

                        $selectedTruck = lt_truck_find(
                            $trucks,
                            $plate,
                            $driver
                        );

                        if (!$selectedTruck) {
                            lt_flash(
                                'Truck not found for plate ' . $plate .
                                ' and driver ' . $driver . '.',
                                'err'
                            );

                            lt_redirect('tab=create&plate=' . urlencode($plate) . $authQ);
                        }

                        if ($selectedTruck['status'] !== 'ACTIVE') {
                            lt_flash(
                                'Truck ' . $plate .
                                ' / ' . $driver .
                                ' is INACTIVE and cannot be loaded.',
                                'err'
                            );

                            lt_redirect('tab=create&plate=' . urlencode($plate) . $authQ);
                        }

                        if ($authId !== '') {
                            if (!app_is_admin() && !app_is_operator()) { lt_flash('Only an Administrator or Operator can create a Loading Ticket from an Authority to Withdraw.', 'err'); lt_redirect('tab=create'); }
                            $authReq = auth_find(auth_load(), $authId);
                            if (!$authReq || ($authReq['status'] ?? '') !== 'Approved') { lt_flash('The Authority to Withdraw was not found or is not approved.', 'err'); lt_redirect('tab=create'); }
                            $dupNo = auth_existing_ticket($authReq);
                            if ($dupNo > 0) { lt_flash('Loading Ticket #' . $dupNo . ' has already been created from this Authority.', 'err'); lt_redirect('tab=create' . $authQ); }
                            /* The Admin's selected compartment products are authoritative for this creation form.
                               Requested product volumes still come from the approved Authority, never from the browser.
                               Reallocate on the server every time so a changed dropdown selection is saved, while
                               enforcing the Authority's approved product totals and the selected truck's capacities. */
                            $tCapsA = lt_active($selectedTruck);
                            [$compsA, $errsA] = auth_allocate_by_product(auth_req_volumes($authReq), $tCapsA, (array)($_POST['product'] ?? []));
                            if ($errsA) { lt_flash('Ticket NOT saved. ' . implode(' ', $errsA), 'err'); lt_redirect('tab=create&plate=' . urlencode($plate) . '&driver=' . urlencode($driver) . $authQ); }
                            /* Use the standard Authority allocation calculation. Product dropdown changes determine
                               each compartment's calculated volume; no separate Actual Authority Load override. */
                            $authAlloc = [];
                            foreach ($compsA as $cA) {
                                $nA = (int)$cA['number'];
                                $pA = (string)$cA['product'];
                                $vA = (int)$cA['allocated_volume'];
                                if ($pA !== 'X' && $vA > 0) { $authAlloc[$nA] = ['p' => $pA, 'v' => $vA]; }
                            }
                            $buildPost['product'] = [];
                            foreach ($tCapsA as $nA => $capA) { $buildPost['product'][$nA] = isset($authAlloc[$nA]) ? $authAlloc[$nA]['p'] : 'X'; }
                            $buildPost['authority'] = trim((string)($_POST['authority'] ?? ''));
                        }

                        list($tk, $err) = lt_build_ticket(
                            $selectedTruck,
                            $buildPost
                        );
                        if (!$err && $authReq) {
                            /* physical size and actual loaded volume are separate: 'capacity' = truck compartment, 'volume' = what the Authority requested */
                            foreach ($tk['comps'] as $ci => $cc) {
                                if (($cc['product'] ?? 'X') === 'X') { continue; }
                                $tk['comps'][$ci]['capacity'] = (int)$cc['volume'];
                                $tk['comps'][$ci]['volume'] = (int)$authAlloc[(int)$cc['n']]['v'];
                            }
                            $tk['totals'] = lt_totals($tk['comps']);
                            if ((int)$tk['totals']['total'] !== (int)$authReq['total_volume']) { $err = 'The ticket total (' . auth_fmt_liters($tk['totals']['total']) . ' L) does not equal the Authority total (' . auth_fmt_liters($authReq['total_volume']) . ' L).'; }
                            $tk['source_type'] = 'authority'; $tk['authority_id'] = $authId; $tk['authority_control_no'] = (string)$authReq['control_no'];
                        }
                        if ($err) { lt_flash($err, 'err'); lt_redirect('tab=create&plate=' . urlencode($plate) . $authQ); }
                        $reqNo = min(999999999, (int)preg_replace('/\D/', '', (string)($_POST['ticket_no'] ?? '')));
                        /* ONE atomic step under the tank lock: (1) blend split + source-tank allocation + stock check,
                           (2) save the ticket WITH its blend/source audit data, (3) deduct inventory once for that ticket number.
                           If any stock check fails nothing is saved and nothing is deducted. The ticket's physical total is never changed. */
                        try {
                            $work = function () use ($tk, $reqNo) {
                                /* PHASE: the phase that is active RIGHT NOW (read under the tank lock) is the phase of this ticket. If the form was opened
                                   in another phase the ticket is refused, so a ticket can never be saved in a phase the operator did not see. */
                                $activePhase = tks_active_phase();
                                if (isset($_POST['phase']) && (int)$_POST['phase'] !== $activePhase) {
                                    return ['tank_errors' => ['The active phase was changed to PHASE ' . $activePhase . ' while this form was open. Reload the page and prepare the ticket again.']];
                                }
                                $plan = tks_plan($tk['comps']);
                                if ($plan['errors']) { return ['tank_errors' => $plan['errors']]; }
                                $tk['blend'] = $plan['blend'];                       /* audit: product tank, source tank(s), %, calculated + actual deduction */
                                $tk['phase'] = (int)$plan['phase'];                  /* the phase and the physical tanks used are saved WITH the ticket and never recalculated */
                                $tk['phase_cfg'] = $plan['phase_cfg'];
                                $saved = lt_save_ticket($tk, $reqNo);
                                if (isset($saved['error'])) { return ['save_error' => $saved['error']]; }
                                $applyErr = '';
                                try {
                                    $applied = tks_apply_locked((int)$saved['no'], $plan['deduct'], (int)$plan['phase']);
                                    /* TMR: the dispatch writes itself into the Tank Movement Report (one SALES row per tank that gave fuel). Never blocks the ticket. */
                                    if ($applied === 'applied') { require_once app_path('Support/Legacy/tmr_lib.php'); tmr_record_ticket((int)$saved['no'], (array)$plan['deduct'], $tk); }
                                }
                                catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } $applyErr = 'The tank update could not be completed.'; error_log('PA FUEL tank update: '.$e->getMessage()); }
                                return ['saved' => $saved, 'plan' => $plan, 'apply_error' => $applyErr];
                            };
                            if ($authReq) {
                                /* same lock order as always (tank -> ticket); the Authority lock is taken last so a ticket can be created ONCE per Authority */
                                $res = tks_locked(function () use ($work, $authId, $selectedTruck) {
                                    return auth_locked(function () use ($work, $authId, $selectedTruck) {
                                        $cur = auth_find(auth_load(), $authId);
                                        if (!$cur || ($cur['status'] ?? '') !== 'Approved') { return ['save_error' => 'The Authority to Withdraw is no longer approved.']; }
                                        $had = auth_existing_ticket($cur);
                                        if ($had > 0) { return ['save_error' => 'Loading Ticket #' . $had . ' has already been created from this Authority.']; }
                                        $r = $work();
                                        if (isset($r['saved'])) { try { auth_link_ticket($authId, (int)$r['saved']['no'], $selectedTruck); } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } /* the ticket itself also carries authority_id, so duplicates are still blocked */ } }
                                        return $r;
                                    });
                                });
                            } else {
                                $res = tks_locked($work);
                            }
                        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('[PA FUEL ticket save] ' . get_class($e) . ': ' . $e->getMessage()); lt_flash('Ticket was NOT saved. The online database rejected the save or could not be reached. Please contact the site administrator and check the hosting PHP error log.', 'err'); lt_redirect('tab=create&plate=' . urlencode($plate) . '&driver=' . urlencode($driver) . $authQ); }
                        if (isset($res['tank_errors'])) { lt_flash('Ticket NOT saved. ' . implode(' ', $res['tank_errors']), 'err'); lt_redirect('tab=create&plate=' . urlencode($plate) . '&driver=' . urlencode($driver) . $authQ); }
                        if (isset($res['save_error'])) { lt_flash($res['save_error'], 'err'); lt_redirect('tab=create&plate=' . urlencode($plate) . $authQ); }
                        unset($_SESSION['lt_actual_authority_load_old']); $saved = $res['saved']; sec_audit('TICKET_CREATED','SUCCESS',(string)($_SESSION['user_id']??''),['target_type'=>'ticket','target_id'=>(int)$saved['no'],'plate'=>$saved['plate']??'']); $dd = $res['plan']['deduct'];
                        if ($res['apply_error'] !== '') { lt_flash('Ticket saved, but the Tank Planner could not be updated: ' . $res['apply_error'], 'err'); }

                        /* RECENT LOAD table: one row per completed ticket (duplicate-safe by ticket number).
                           Uses the ACTUAL quantities of this ticket transaction (product portions + source-tank deductions). */
                        $uses = [];   /* SOURCE HISTORY for the planner: which product took how many litres from which source tank */
                        foreach (($res['plan']['blend']['lines'] ?? []) as $ln) {
                            foreach (($ln['sources'] ?? []) as $sr) { $uses[] = ['product' => $ln['product'], 'source' => $sr['key'], 'qty' => (int)$sr['qty']]; }
                        }
                        try {
                            $rlPhase = (int)($res['plan']['phase'] ?? 2);
                            $rl = [
                                'uses'      => $uses,
                                'ticket_id' => (int)$saved['no'],
                                'plate'     => $saved['plate'],
                                'hauler'    => $saved['hauler'],
                                'biodiesel' => (int)($dd['ADO'] ?? 0),   // ADO = BIODIESEL (Tank 18), product portion
                                'r95'       => (int)($dd['R95'] ?? 0),
                                'r91'       => (int)($dd['R91'] ?? 0),
                                'e22'       => (int)($dd['E22'] ?? 0),
                                'e23'       => (int)($dd['E23'] ?? 0),
                                'c24'       => (int)($dd['C24'] ?? 0),
                                'c25'       => (int)($dd['C25'] ?? 0),
                                'phase'     => $rlPhase,
                                'cfg'       => $res['plan']['phase_cfg'] ?? null,     // physical tanks used at the time of this load
                                'date'      => (string)($saved['date'] ?? ''),                         // the ticket's own loading date (e.g. Nov 3)
                                'time'      => substr((string)($saved['created_at'] ?? ''), 11, 8),   // time the ticket was created
                            ];
                            if ($rlPhase === 1) {
                                /* PHASE 1: R91 and R95 share ONE physical Mogas tank, so $dd['T6'] would be their sum. Each product keeps its own
                                   litres (from the plan lines); Ethanol / CME litres come from the physical tanks that were used. */
                                $rl['biodiesel'] = 0; $rl['r95'] = 0; $rl['r91'] = 0;
                                foreach (($res['plan']['blend']['lines'] ?? []) as $ln) {
                                    if ($ln['product'] === 'ADO') { $rl['biodiesel'] = (int)$ln['product_qty']; }
                                    if ($ln['product'] === 'R95') { $rl['r95'] = (int)$ln['product_qty']; }
                                    if ($ln['product'] === 'R91') { $rl['r91'] = (int)$ln['product_qty']; }
                                }
                                $pc = $res['plan']['phase_cfg'] ?? [];
                                $rl['x_eth'] = (int)($dd['T' . (int)($pc['ethanol'] ?? 0)] ?? 0);
                                $rl['x_cme'] = (int)($dd['T' . (int)($pc['cme'] ?? 0)] ?? 0);
                            }
                            rls_record($rl);
                        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } /* never block ticket creation because of the display table */ }

                        header('Location: ' . basename(pf_self()) . '?view=ticket&no=' . (int)$saved['no'] . '&created=1'); pf_exit();
                    }

                    if ($a === 'truck_save' || $a === 'truck_delete') {
                        if (!lt_can_manage()) { lt_flash('You are not authorized to manage trucks.', 'err'); lt_redirect('tab=trucks'); }
                    }
                    /* ===== DELETE LOADING TICKET ========================================= */
                    if ($a === 'ticket_delete') {

                        if (!lt_can_manage()) {
                            lt_flash('You are not authorized to delete loading tickets.', 'err');
                            lt_redirect('tab=history');
                        }

                        $ticketNo = (int)($_POST['ticket_no'] ?? 0);
                        if ($ticketNo <= 0) {
                            lt_flash('Invalid loading ticket number.', 'err');
                            lt_redirect('tab=history');
                        }

                        /* ONE protected operation. Lock order = tank lock, then ticket lock (same order as ticket creation).
                           1) validate + prepare everything in memory   2) write planner+ledger   3) write monthly file
                           4) remove Recent Load row.  Any failure puts every earlier write back. */
                        try {
                            $res = tks_locked(function () use ($ticketNo) {
                                return lt_locked(function () use ($ticketNo) {
                                    $loc=lt_ticket_locate($ticketNo); if(!$loc)return ['err'=>'Loading ticket #'.$ticketNo.' was not found (it may already be deleted). No tank volumes were changed.'];
                                    $rev=tks_reverse_locked($ticketNo);
                                    if(!empty($rev['reversed'])){ require_once app_path('Support/Legacy/tmr_lib.php'); tmr_void_ticket($ticketNo); }   /* TMR: the tank litres are back, so the SALES rows leave the book */
                                    /* Delete the actual ticket row.  Recent-load history is a secondary display store and must NEVER be allowed to make a valid ticket deletion fail. */
                                    $db=pafuel_db();
                                    $db->beginTransaction();
                                    try {
                                        $stDel=$db->prepare("DELETE FROM loading_tickets WHERE ticket_no=?");
                                        $stDel->execute([$ticketNo]);
                                        if ($stDel->rowCount() < 1) {
                                            throw new RuntimeException('Loading ticket #'.$ticketNo.' could not be deleted from the database.');
                                        }
                                        $db->commit();
                                    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                                        if ($db->inTransaction()) $db->rollBack();
                                        throw $e;
                                    }
                                    /* Remove the matching Recent Load row after the ticket is gone.  If an old/corrupt history row cannot be rewritten, keep the ticket deletion successful and log it. */
                                    try { rls_remove_ticket($ticketNo); } catch (Throwable $historyError) { if ($historyError instanceof \PfExit) { throw $historyError; }
                                        error_log('PA FUEL recent-load cleanup after ticket delete: '.$historyError->getMessage().' | ticket='.$ticketNo);
                                    }
                                    return ['ok'=>true,'reversed'=>$rev['reversed'],'restored'=>$rev['restored']];
                                });
                            });
                        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                            error_log('PA FUEL ticket delete: '.$e->getMessage().' | ticket='.$ticketNo);
                            lt_flash('Ticket #'.$ticketNo.' deletion failed: '.substr(preg_replace('/[\\r\\n]+/', ' ', $e->getMessage()), 0, 240), 'err');
                            lt_redirect('tab=history');
                        }

                        if (isset($res['err'])) {
                            lt_flash($res['err'], 'err');
                        } else {
                            sec_audit('TICKET_DELETED','SUCCESS',(string)($_SESSION['user_id']??''),['target_type'=>'ticket','target_id'=>$ticketNo]); $msg = 'Loading ticket #' . $ticketNo . ' was deleted.';
                            if ($res['reversed']) {
                                $parts = [];
                                foreach ($res['restored'] as $k => $q) { $parts[] = 'Tank ' . tks_tank_no($k) . ' +' . number_format($q) . ' L'; }
                                $msg .= $parts ? ' Tank inventory restored: ' . implode(', ', $parts) . '.' : ' Its tank deduction was 0 L.';
                            } else {
                                $msg .= ' No tank deduction was on record for it, so tank volumes were not changed.';
                            }
                            lt_flash($msg);
                        }
                        $rtk = (string)($_POST['return_truck'] ?? '');
                        if ($rtk !== '' && strlen($rtk) <= 120) { lt_redirect('tab=trucks&show=' . urlencode($rtk)); }
                        /* Keep the exact History view the user was using. In particular, deleting from OVERALL HISTORY must return to OVERALL HISTORY. */
                        $hd = trim((string)($_POST['history_date'] ?? ''));
                        if ($hd === 'overall') {
                            lt_redirect('tab=history&history_date=overall');
                        }
                        lt_redirect('tab=history' . (preg_match('/^\d{4}-\d{2}-\d{2}$/', $hd) ? '&history_date=' . $hd : ''));
                    }

                    if ($a === 'truck_save') {

                        $orig = (string)($_POST['orig'] ?? '');

                        $plate   = lt_plate($_POST['plate'] ?? '');
                        $account = lt_text($_POST['account'] ?? '');
                        $hauler  = lt_text($_POST['hauler'] ?? '');
                        $driverInput = (isset($_POST['driver']) && is_array($_POST['driver'])) ? $_POST['driver'] : [($_POST['driver'] ?? '')];
                        $drivers = [];
                        foreach ($driverInput as $driverValue) { $cleanDriver = lt_text($driverValue, 80); if ($cleanDriver !== '' && !in_array(strtolower($cleanDriver), array_map('strtolower', $drivers), true)) { $drivers[] = $cleanDriver; } }
                        $driver = $drivers[0] ?? '';

                        $n = (int)($_POST['n'] ?? 0);

                        $seals = substr(
                            preg_replace('/\D/', '', (string)($_POST['seals'] ?? '')),
                            0,
                            6
                        );
                        $expiryIn = trim((string)($_POST['expiry_date'] ?? ''));
                        $expiry   = lt_expiry_norm($expiryIn);

                        $capIn = (
                            isset($_POST['cap']) && is_array($_POST['cap'])
                        ) ? $_POST['cap'] : [];

                        $back = 'tab=trucks&' .
                            ($orig !== ''
                                ? 'edit=' . urlencode($orig)
                                : 'new=1');

                        $err = null;
                        $caps = [];

                        if (!preg_match('/^[A-Z0-9][A-Z0-9 \-]{1,14}$/', $plate)) {

                            $err = 'Invalid plate number.';

                        } elseif ($account === '' || $hauler === '' || $driver === '') {

                            $err = 'Account, hauler and the primary driver are required. Additional drivers are optional.';

                        } elseif ($expiryIn !== '' && $expiry === '') {

                            $err = 'Expiry Date is not a valid date.';

                        } elseif ($n < 1 || $n > 12) {

                            $err = 'Number of compartments must be 1 to 12.';

                        } else {

                            for ($i = 1; $i <= 12; $i++) {

                                $v = (int)($capIn[$i] ?? 0);

                                if ($i <= $n) {

                                    if ($v <= 0 || $v > 100000) {
                                        $err = "Capacity of Compartment $i must be greater than zero.";
                                        break;
                                    }

                                } else {
                                    $v = 0;
                                }

                                $caps[$i] = $v;
                            }
                        }

                        if ($err) {
                            lt_flash($err, 'err');
                            lt_redirect($back);
                        }

                        $row = [
                            'plate'   => $plate,
                            'account' => $account,
                            'hauler'  => $hauler,
                            'driver'  => $driver,
                            'n'       => $n,
                            'caps'    => $caps,
                            'status'  => (
                                ($_POST['status'] ?? '') === 'INACTIVE'
                                    ? 'INACTIVE'
                                    : 'ACTIVE'
                            ),
                            'seals'   => $seals,
                            'expiry'  => $expiry
                        ];

                        try {
                            $err = lt_locked(function () use ($orig, $row, $drivers) {

                            $trucks = lt_trucks_load();

                            /*
                             * UNIQUE RECORD = PLATE + DRIVER
                             *
                             * Same plate + different driver = ALLOWED
                             * Same plate + same driver = NOT ALLOWED
                             */

                            $newKey =
                                lt_plate($row['plate']) .
                                '|' .
                                strtoupper(lt_text($row['driver'], 80));

                            /* One truck row per registered driver; optional additional names become separate driver records. */
                            if ($orig !== '' && !isset($trucks[$orig])) {
                                return 'Truck to edit was not found.';
                            }
                            if ($orig !== '' && $newKey !== $orig && isset($trucks[$newKey])) {
                                return 'That plate number and driver combination already exists.';
                            }
                            if ($orig !== '') { unset($trucks[$orig]); }
                            $row['key'] = $newKey;
                            $trucks[$newKey] = $row;
                            foreach (array_slice($drivers, 1) as $extraDriver) {
                                $extraKey = lt_plate($row['plate']) . '|' . strtoupper(lt_text($extraDriver, 80));
                                if (isset($trucks[$extraKey])) {
                                    if ($orig !== '') { /* do not silently overwrite a pre-existing driver record */ return 'Driver "' . $extraDriver . '" is already registered for this truck.'; }
                                    return 'Driver "' . $extraDriver . '" is already registered for this truck.';
                                }
                                $extraRow = $row; $extraRow['driver'] = $extraDriver; $extraRow['key'] = $extraKey;
                                $trucks[$extraKey] = $extraRow;
                            }
                            lt_trucks_save($trucks);

                            return null;
                            });
                        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                            error_log('[PA FUEL 118 truck_save] ' . $e->getMessage());
                            $err = 'Could not save this truck. The database reported an error; check the PHP error log. Existing truck and ticket records were not intentionally deleted.';
                        }

                        if ($err) {
                            lt_flash($err, 'err');
                            lt_redirect($back);
                        }

                        sec_audit($orig === '' ? 'TRUCK_CREATED' : 'TRUCK_UPDATED','SUCCESS',(string)($_SESSION['user_id']??''),['target_type'=>'truck','target_id'=>$plate]); lt_flash('Truck saved.');
                        lt_redirect('tab=trucks');
                    }

                    if ($a === 'truck_delete') {

                        $truckKey = (string)($_POST['truck_key'] ?? '');

                        $msg = lt_locked(function () use ($truckKey) {

                            $trucks = lt_trucks_load();

                            if ($truckKey === '' || !isset($trucks[$truckKey])) {
                                return 'Truck not found.';
                            }

                            $truck = $trucks[$truckKey];

                            $plate  = lt_plate($truck['plate']);
                            $driver = lt_text($truck['driver'], 80);

                            foreach (lt_tickets_load() as $t) {

                                if (
                                    lt_plate($t['plate'] ?? '') === $plate &&
                                    lt_text($t['driver'] ?? '', 80) === $driver
                                ) {

                                    $trucks[$truckKey]['status'] = 'INACTIVE';

                                    lt_trucks_save($trucks);

                                    return
                                        'Truck ' . $plate .
                                        ' / ' . $driver .
                                        ' has loading ticket history, so it was set to INACTIVE instead of deleted.';
                                }
                            }

                            unset($trucks[$truckKey]);

                            lt_trucks_save($trucks);

                            return 'Truck ' . $plate . ' / ' . $driver . ' was deleted.';
                        });

                        lt_flash($msg);
                        lt_redirect('tab=trucks');
                    }

                /* CLOSE MAIN POST ACTION BLOCK */
                }

                /* ===== DR (Delivery Receipt) Word document ============================ */
                if (($_GET['view'] ?? '') === 'dr') {
                    $no = (int)($_GET['no'] ?? 0);
                    $t  = lt_ticket_get($no);
                    if (!$t) { http_response_code(404); pf_exit('Ticket not found.'); }

                    try {
                        $tmpFile = dr_generate_docx($t);
                    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                        http_response_code(500);
                        error_log('PA FUEL DR generation: '.$e->getMessage()); http_response_code(500); pf_exit('Could not generate the document. Please try again.');
                    }

                    $downloadName = 'DR 2026 - Loading Ticket ' . $no . '.docx';

                    /* Sent as a real file download (not echoed through the page buffer) so the .docx arrives byte-for-byte intact. */
                    return response()->download($tmpFile, $downloadName, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'Cache-Control' => 'private, max-age=0, must-revalidate', 'X-Content-Type-Options' => 'nosniff'])->deleteFileAfterSend(true);
                }

                /* ===== WC (Withdrawal Certificate) Word document ======================= */
                if (($_GET['view'] ?? '') === 'wc') {
                    $no = (int)($_GET['no'] ?? 0);
                    $t  = lt_ticket_get($no);
                    if (!$t) { http_response_code(404); pf_exit('Ticket not found.'); }

                    try {
                        $tmpFile = wc_generate_docx($t);
                    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                        http_response_code(500);
                        error_log('PA FUEL WC generation: '.$e->getMessage()); http_response_code(500); pf_exit('Could not generate the document. Please try again.');
                    }

                    $downloadName = 'WC - Loading Ticket ' . $no . '.docx';

                    /* Sent as a real file download (not echoed through the page buffer) so the .docx arrives byte-for-byte intact. */
                    return response()->download($tmpFile, $downloadName, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'Cache-Control' => 'private, max-age=0, must-revalidate', 'X-Content-Type-Options' => 'nosniff'])->deleteFileAfterSend(true);
                }

                /* ===== Ticket preview / print page (standalone A4 document) =========== */
                if (($_GET['view'] ?? '') === 'ticket') {
                    $t = lt_ticket_get((int)($_GET['no'] ?? 0));
                    if (!$t) { http_response_code(404); pf_exit('Ticket not found.'); }
                    $auto = !empty($_GET['print']);
                    return $this->page('loading_ticket_view', get_defined_vars());
                }


                /* ===== Dashboard-integrated pages ===================================== */
                $tab = (string)($_GET['tab'] ?? 'pending');
                if (!in_array($tab, ['pending', 'create', 'history', 'trucks'], true)) { $tab = 'pending'; }
                $flash = $_SESSION['lt_flash'] ?? null; unset($_SESSION['lt_flash']);
                $self = basename(pf_self());
                $canManage = lt_can_manage();
                $csrf = lt_csrf();

    
            return $this->page('loading_ticket', get_defined_vars(), 'Loading Ticket', 'ticket');
        });
    }
}
