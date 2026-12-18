<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class LoadingTicketController extends LegacyController
{
    protected array $libs = ['common_lib', 'authority_lib', 'loading_ticket_lib', 'loading_docs_lib'];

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

                    /* DR / WC print pages: remember what the operator typed (WC#, names, addresses ...) so it is the default next time. */
                    if ($a === 'doc_save') {
                        header('Content-Type: application/json; charset=utf-8');
                        if (!(lt_can_manage() || app_is_admin() || app_is_operator())) { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'Not allowed.']); pf_exit(); }
                        $dsNo = (int)($_POST['no'] ?? 0);
                        if (!lt_ticket_get($dsNo)) { http_response_code(404); echo json_encode(['ok' => false, 'error' => 'Ticket not found.']); pf_exit(); }
                        $dsDocs = json_decode((string)($_POST['docs'] ?? '[]'), true);
                        try { $dsErr = ld_save($dsNo, (string)($_POST['type'] ?? ''), is_array($dsDocs) ? $dsDocs : [], lt_user(), array_map('intval', (array)json_decode((string)($_POST['printed'] ?? '[]'), true))); }
                        catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL doc_save: ' . $e->getMessage()); $dsErr = 'Could not save.'; }
                        echo json_encode($dsErr === '' ? ['ok' => true] : ['ok' => false, 'error' => $dsErr]);
                        pf_exit();
                    }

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
                                ' ' . lt_block_reason($selectedTruck),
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
                            [$compsA, $errsA] = auth_allocate_by_product(auth_req_volumes($authReq), $tCapsA, (array)($_POST['product'] ?? []), array_values((array)($authReq['companies'] ?? [])), !empty($authReq['full_load']));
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

                    /* ===== TOP UP / NOV =================================================== */
                    if ($a === 'topup_record' || $a === 'truck_nov' || $a === 'truck_reactivate') {
                        $tuKey = (string)($_POST['truck_key'] ?? '');
                        $tuBack = $a === 'topup_record' && $tuKey !== '' ? 'tab=topup&show=' . urlencode($tuKey) : 'tab=topup';
                        $tuTrucks = lt_trucks_load();
                        if ($tuKey === '' || !isset($tuTrucks[$tuKey])) { lt_flash('Truck not found.', 'err'); lt_redirect('tab=topup'); }
                        $tuTruck = $tuTrucks[$tuKey]; $tuPlate = lt_plate($tuTruck['plate']); $tuUser = lt_user();
                        $tuUid = (string)($_SESSION['user_id'] ?? '');
                        try {
                            if ($a === 'topup_record') {
                                if (!(lt_can_manage() || app_is_admin() || app_is_operator())) { lt_flash('You are not authorized to record a top up.', 'err'); lt_redirect($tuBack); }
                            } elseif (!lt_can_nov()) { lt_flash('Only an Administrator or Operator can issue a NOV or reactivate a truck.', 'err'); lt_redirect($tuBack); }

                            if ($a === 'topup_record') {
                                /* The driver is required: the dropdown posts the key of the chosen driver of this plate. */
                                $tuDrvKey = (string)($_POST['driver_key'] ?? '');
                                if ($tuDrvKey === '') { lt_flash('Select the driver for this top up.', 'err'); lt_redirect($tuBack); }
                                if (!isset($tuTrucks[$tuDrvKey]) || lt_plate($tuTrucks[$tuDrvKey]['plate']) !== $tuPlate) { lt_flash('The selected driver does not belong to truck ' . $tuPlate . '.', 'err'); lt_redirect($tuBack); }
                                $tuTruck = $tuTrucks[$tuDrvKey];
                                if ($tuTruck['status'] !== 'ACTIVE') { lt_flash('Truck ' . $tuPlate . ' / ' . $tuTruck['driver'] . ' ' . lt_block_reason($tuTruck) . ' Top ups cannot be recorded.', 'err'); lt_redirect($tuBack); }
                                $tuIn = (isset($_POST['topup']) && is_array($_POST['topup'])) ? $_POST['topup'] : [];
                                $tuCaps = lt_active($tuTruck); $tuRows = []; $tuErr = '';
                                foreach ($tuIn as $cn => $cv) {
                                    $cv = trim((string)$cv); if ($cv === '' || preg_match('/^0+$/', $cv)) { continue; }
                                    if (!isset($tuCaps[(int)$cn])) { $tuErr = 'Compartment ' . (int)$cn . ' does not exist on this truck.'; break; }
                                    if (!preg_match('/^\d{1,5}$/', $cv)) { $tuErr = 'Top up for compartment ' . (int)$cn . ' must be a whole number of liters (1 - 99,999).'; break; }
                                    if ((int)$cv > (int)$tuCaps[(int)$cn]) { $tuErr = 'Top up for compartment ' . (int)$cn . ' cannot be more than its capacity (' . number_format((int)$tuCaps[(int)$cn]) . ' L).'; break; }
                                    $tuRows[(int)$cn] = (int)$cv;
                                }
                                if ($tuErr === '' && !$tuRows) { $tuErr = 'Enter the top up liters for at least one compartment.'; }
                                if ($tuErr !== '') { lt_flash($tuErr, 'err'); lt_redirect($tuBack); }
                                ksort($tuRows);
                                $tuTicket = (int)($_POST['ticket_no'] ?? 0);
                                if ($tuTicket > 0 && !in_array($tuTicket, array_map('intval', array_column(lt_topup_tickets($tuPlate), 'ticket_no')), true)) { lt_flash('That loading ticket does not belong to truck ' . $tuPlate . '.', 'err'); lt_redirect($tuBack); }
                                lt_topup_record($tuTruck, $tuRows, $tuUser, $tuTicket);
                                sec_audit('TRUCK_TOPUP_RECORDED', 'SUCCESS', $tuUid, ['target_type' => 'truck', 'target_id' => $tuPlate, 'liters' => array_sum($tuRows)]);
                                lt_flash('Top up recorded: ' . number_format(array_sum($tuRows)) . ' L across ' . count($tuRows) . ' compartment' . (count($tuRows) === 1 ? '' : 's') . '.');
                            } elseif ($a === 'truck_nov') {
                                $tuType = strtoupper(trim((string)($_POST['nov_type'] ?? '')));
                                if (!in_array($tuType, ['SUSPENDED', 'BANNED'], true)) { lt_flash('Choose whether the truck is suspended or banned.', 'err'); lt_redirect($tuBack); }
                                /* Apply to the truck, the driver, or both. The driver is the one picked in the dropdown (a driver of this plate). */
                                $tuOnTruck = !empty($_POST['nov_truck']); $tuOnDriver = !empty($_POST['nov_driver_on']);
                                if (!$tuOnTruck && !$tuOnDriver) { lt_flash('Choose the truck, the driver, or both.', 'err'); lt_redirect($tuBack); }
                                $tuDrvName = '';
                                if ($tuOnDriver) {
                                    $tuDk = (string)($_POST['nov_driver'] ?? '');
                                    if ($tuDk === '' || !isset($tuTrucks[$tuDk]) || lt_plate($tuTrucks[$tuDk]['plate']) !== $tuPlate) { lt_flash('Select the driver for this NOV.', 'err'); lt_redirect($tuBack); }
                                    $tuDrvName = trim((string)$tuTrucks[$tuDk]['driver']);
                                    if ($tuDrvName === '') { lt_flash('This truck has no driver on file to sanction.', 'err'); lt_redirect($tuBack); }
                                }
                                $tuUntil = '';
                                if ($tuType === 'SUSPENDED') {
                                    $tuUntil = lt_expiry_norm($_POST['until_date'] ?? '');
                                    if ($tuUntil === '') { lt_flash('Select the date the suspension will be lifted.', 'err'); lt_redirect($tuBack); }
                                    if ($tuUntil <= lt_now()->format('Y-m-d')) { lt_flash('The suspension must last until a date later than today.', 'err'); lt_redirect($tuBack); }
                                }
                                $tuWhat = [];
                                if ($tuOnTruck) {
                                    lt_sanction_apply($tuPlate, (string)$tuTruck['driver'], $tuType, $tuUntil, (string)($_POST['reason'] ?? ''), $tuUser, 'TRUCK');
                                    sec_audit($tuType === 'BANNED' ? 'TRUCK_BANNED' : 'TRUCK_SUSPENDED', 'SUCCESS', $tuUid, ['target_type' => 'truck', 'target_id' => $tuPlate]);
                                    $tuWhat[] = 'truck ' . $tuPlate;
                                }
                                if ($tuOnDriver) {
                                    lt_sanction_apply($tuPlate, $tuDrvName, $tuType, $tuUntil, (string)($_POST['reason'] ?? ''), $tuUser, 'DRIVER');
                                    sec_audit($tuType === 'BANNED' ? 'DRIVER_BANNED' : 'DRIVER_SUSPENDED', 'SUCCESS', $tuUid, ['target_type' => 'driver', 'target_id' => $tuDrvName]);
                                    $tuWhat[] = 'driver ' . $tuDrvName;
                                }
                                $tuWhatTxt = implode(' and ', $tuWhat);
                                lt_flash($tuType === 'BANNED'
                                    ? 'NOV issued: ' . $tuWhatTxt . ' ' . (count($tuWhat) > 1 ? 'are' : 'is') . ' now BANNED. It can be reactivated at any time.'
                                    : 'NOV issued: ' . $tuWhatTxt . ' ' . (count($tuWhat) > 1 ? 'are' : 'is') . ' SUSPENDED until ' . date('M j, Y', strtotime($tuUntil)) . '.');
                            } else {
                                /* lift[] = 'TRUCK' and / or 'DRIVER:<name>' (a driver of this plate) */
                                $tuLift = (isset($_POST['lift']) && is_array($_POST['lift'])) ? $_POST['lift'] : ['TRUCK'];
                                $tuPlateDrivers = [];
                                foreach ($tuTrucks as $tuX) { if (lt_plate($tuX['plate']) === $tuPlate) { $tuPlateDrivers[strtoupper(trim((string)$tuX['driver']))] = trim((string)$tuX['driver']); } }
                                $tuDone = [];
                                foreach ($tuLift as $tuL) {
                                    $tuL = (string)$tuL;
                                    if ($tuL === 'TRUCK') {
                                        if (lt_sanction_lift($tuPlate, $tuUser)) { sec_audit('TRUCK_REACTIVATED', 'SUCCESS', $tuUid, ['target_type' => 'truck', 'target_id' => $tuPlate]); $tuDone[] = 'Truck ' . $tuPlate; }
                                    } elseif (strpos($tuL, 'DRIVER:') === 0) {
                                        $tuDn = strtoupper(trim(substr($tuL, 7)));
                                        if ($tuDn !== '' && isset($tuPlateDrivers[$tuDn]) && lt_sanction_lift($tuPlate, $tuUser, 'Reactivated', 'DRIVER', $tuPlateDrivers[$tuDn])) { sec_audit('DRIVER_REACTIVATED', 'SUCCESS', $tuUid, ['target_type' => 'driver', 'target_id' => $tuPlateDrivers[$tuDn]]); $tuDone[] = 'Driver ' . $tuPlateDrivers[$tuDn]; }
                                    }
                                }
                                if ($tuDone) { lt_flash(implode(' and ', $tuDone) . ' ' . (count($tuDone) > 1 ? 'were' : 'was') . ' reactivated.'); }
                                else { lt_flash('Truck ' . $tuPlate . ' has no active suspension or ban.', 'err'); }
                            }
                        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('[PA FUEL top up / NOV] ' . $e->getMessage()); lt_flash('Could not save. Please try again or contact the administrator.', 'err'); }
                        lt_redirect($tuBack);
                    }

                    if ($a === 'truck_save' || $a === 'truck_delete') {
                        /* Administrators manage trucks (add / edit / delete). Operators may only ADD a new truck. */
                        $tkIsNew = $a === 'truck_save' && (string)($_POST['orig'] ?? '') === '';
                        if (!(lt_can_manage() || ($tkIsNew && app_is_operator()))) { lt_flash('You are not authorized to manage trucks.', 'err'); lt_redirect('tab=trucks'); }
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
                        $haulerAddress = lt_text($_POST['hauler_address'] ?? '', 150);
                        $driverInput = (isset($_POST['driver']) && is_array($_POST['driver'])) ? $_POST['driver'] : [($_POST['driver'] ?? '')];
                        $drivers = [];
                        foreach ($driverInput as $driverValue) { $cleanDriver = lt_text($driverValue, 80); if ($cleanDriver !== '' && !in_array(strtolower($cleanDriver), array_map('strtolower', $drivers), true)) { $drivers[] = $cleanDriver; } }
                        $driver = $drivers[0] ?? '';
                        /* Editing: each driver input is paired with the key of the driver record it came from ('' = newly added). */
                        $drvOrigIn = (isset($_POST['driver_orig']) && is_array($_POST['driver_orig'])) ? array_values($_POST['driver_orig']) : [];
                        $drvPairs = []; $drvSeen = [];
                        foreach (array_values($driverInput) as $di => $dv) { $cd = lt_text($dv, 80); if ($cd === '' || isset($drvSeen[strtolower($cd)])) { continue; } $drvSeen[strtolower($cd)] = 1; $drvPairs[] = [$cd, (string)($drvOrigIn[$di] ?? '')]; }

                        $n = (int)($_POST['n'] ?? 0);

                        $seals = substr(
                            preg_replace('/\D/', '', (string)($_POST['seals'] ?? '')),
                            0,
                            6
                        );
                        /* Optional certificates: expiry date per document (OR / CR / Calibration). */
                        $docExp = []; $docExpErr = '';
                        /* The system does not accept an expiry date that is today or earlier (an unchanged date of an existing truck is kept as is). */
                        $expToday = lt_now()->format('Y-m-d'); $expOld = [];
                        try { if ($orig !== '') { $expAll = lt_trucks_load(); $expOld = $expAll[$orig] ?? []; } } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } }
                        foreach (LT_TRUCK_DOCS as $p => $lbl) {
                            $in = trim((string)($_POST[$p . '_expiry'] ?? ''));
                            $docExp[$p] = lt_expiry_norm($in);
                            if ($in !== '' && $docExp[$p] === '' && $docExpErr === '') { $docExpErr = $lbl . ' expiry date is not a valid date.'; }
                            elseif ($docExp[$p] !== '' && $docExp[$p] <= $expToday && $docExp[$p] !== lt_expiry_norm($expOld[$p . '_expiry'] ?? '') && $docExpErr === '') { $docExpErr = $lbl . ' expiry date must be later than today.'; }
                        }

                        $capIn = (
                            isset($_POST['cap']) && is_array($_POST['cap'])
                        ) ? $_POST['cap'] : [];

                        $back = 'tab=trucks&' .
                            ($orig !== ''
                                ? 'edit=' . urlencode($orig)
                                : 'new=1');

                        $err = null;
                        $caps = [];

                        if ($plate === '') {

                            $err = 'Plate Number is required.';

                        } elseif (!preg_match('/^[A-Z0-9][A-Z0-9 \-]{1,14}$/', $plate)) {

                            $err = 'Invalid plate number.';

                        } elseif ($account === '') {

                            $err = 'Account Name is required.';

                        } elseif ($hauler === '') {

                            $err = 'Hauler Name is required.';

                        } elseif ($haulerAddress === '') {

                            $err = 'Hauler Address is required.';

                        } elseif ($driver === '') {

                            $err = 'Driver Name is required (at least one driver). Additional drivers are optional.';

                        } elseif ($seals === '') {

                            $err = 'Seals is required.';

                        } elseif ($n < 1 || $n > 12) {

                            $err = 'Number of Compartments must be 1 to 12.';

                        } elseif ($docExpErr !== '') {

                            $err = $docExpErr;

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

                        /* Optional certificate files: validated now, moved to private storage only when the truck is saved. */
                        $docUp = [];
                        foreach (LT_TRUCK_DOCS as $p => $lbl) {
                            [$vf, $ve] = lt_truck_doc_store($p . '_file', $lbl);
                            if ($ve) { $err = $ve; break; }
                            $docUp[$p] = $vf;
                        }
                        if ($err) {
                            lt_flash($err, 'err');
                            lt_redirect($back);
                        }

                        $row = [
                            'plate'   => $plate,
                            'account' => $account,
                            'hauler'  => $hauler,
                            'hauler_address' => $haulerAddress,
                            'driver'  => $driver,
                            'n'       => $n,
                            'caps'    => $caps,
                            'status'  => (
                                ($_POST['status'] ?? '') === 'INACTIVE'
                                    ? 'INACTIVE'
                                    : 'ACTIVE'
                            ),
                            'seals'   => $seals,
                            'expiry'  => ''   /* derived below: earliest OR / CR / Calibration expiry (keeps the expiry flag working) */
                        ];

                        try {
                            $err = lt_locked(function () use ($orig, $row, $drivers, $docExp, $docUp, $drvPairs) {

                            $trucks = lt_trucks_load();
                            $before = $trucks;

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
                            if ($orig === '' && isset($trucks[$newKey])) {
                                return 'That plate number and driver combination already exists.';
                            }
                            /* Certificates: new upload replaces; "Remove" clears; otherwise the current file is kept. */
                            $oldRow = ($orig !== '' && isset($trucks[$orig])) ? $trucks[$orig] : [];
                            $moved = [];
                            $undo = function () use (&$moved) { foreach ($moved as $m) { @unlink(LT_TRUCKDOC_DIR . '/' . $m['stored']); } };
                            foreach (LT_TRUCK_DOCS as $p => $lbl) {
                                $row[$p . '_expiry'] = $docExp[$p];
                                if (!empty($docUp[$p])) {
                                    $ref = lt_truck_doc_move($docUp[$p]);
                                    if (!$ref) { $undo(); return 'Could not save the ' . $lbl . ' file.'; }
                                    $moved[] = $ref; $row[$p . '_file'] = $ref;
                                } elseif (!empty($_POST['remove_' . $p . '_file'])) {
                                    $row[$p . '_file'] = null;
                                } else {
                                    $row[$p . '_file'] = $oldRow[$p . '_file'] ?? null;
                                }
                            }
                            $exps = []; foreach (array_keys(LT_TRUCK_DOCS) as $p) { if ($row[$p . '_expiry'] !== '') { $exps[] = $row[$p . '_expiry']; } }
                            $row['expiry'] = $exps ? min($exps) : '';

                            if ($orig !== '') {
                                /* Edit: the drivers typed in the form replace every driver record of this truck (plate). */
                                $oldPlateE = lt_plate($oldRow['plate']); $oldKeysE = [];
                                foreach ($trucks as $kE => $tE) { if (lt_plate($tE['plate']) === $oldPlateE) { $oldKeysE[$kE] = $tE; } }
                                $usedE = []; foreach ($drvPairs as $pE) { if ($pE[1] !== '' && isset($oldKeysE[$pE[1]])) { $usedE[$pE[1]] = true; } }
                                $plannedE = [];
                                foreach ($drvPairs as $pE) {
                                    $nkE = lt_plate($row['plate']) . '|' . strtoupper(lt_text($pE[0], 80));
                                    if (isset($trucks[$nkE]) && !isset($oldKeysE[$nkE])) { $undo(); return 'Driver "' . $pE[0] . '" is already registered for that plate number.'; }
                                    $plannedE[$nkE] = $pE[0];
                                }
                                $histE = lt_tickets_load(); $keepE = [];
                                foreach ($oldKeysE as $kE => $tE) {
                                    unset($trucks[$kE]);
                                    if (isset($usedE[$kE])) { continue; }
                                    /* A driver removed from the list: kept as INACTIVE when it already has loading ticket history. */
                                    foreach ($histE as $hE) { if (lt_plate($hE['plate'] ?? '') === $oldPlateE && lt_text($hE['driver'] ?? '', 80) === lt_text($tE['driver'], 80)) { $nkK = lt_plate($row['plate']) . '|' . strtoupper(lt_text($tE['driver'], 80)); $keepE[$nkK] = array_merge($row, ['driver' => $tE['driver'], 'key' => $nkK, 'status' => 'INACTIVE']); break; } }
                                }
                                foreach ($plannedE as $nkE => $nmE) { $trucks[$nkE] = array_merge($row, ['driver' => $nmE, 'key' => $nkE]); }
                                foreach ($keepE as $nkK => $rK) { if (!isset($trucks[$nkK])) { $trucks[$nkK] = $rK; } }
                                $newKey = (string)array_key_first($plannedE);
                            } else {
                                $row['key'] = $newKey;
                                $trucks[$newKey] = $row;
                            }
                            foreach ($orig !== '' ? [] : array_slice($drivers, 1) as $extraDriver) {
                                $extraKey = lt_plate($row['plate']) . '|' . strtoupper(lt_text($extraDriver, 80));
                                if (isset($trucks[$extraKey])) {
                                    $undo();
                                    if ($orig !== '') { /* do not silently overwrite a pre-existing driver record */ return 'Driver "' . $extraDriver . '" is already registered for this truck.'; }
                                    return 'Driver "' . $extraDriver . '" is already registered for this truck.';
                                }
                                $extraRow = $row; $extraRow['driver'] = $extraDriver; $extraRow['key'] = $extraKey;
                                $trucks[$extraKey] = $extraRow;
                            }
                            /* Certificates belong to the truck (plate): keep every driver record of this plate in sync. */
                            foreach ($trucks as $k => $tr0) {
                                if ($k !== $newKey && lt_plate($tr0['plate']) === lt_plate($row['plate'])) {
                                    foreach (array_keys(LT_TRUCK_DOCS) as $p) { $trucks[$k][$p . '_expiry'] = $row[$p . '_expiry']; $trucks[$k][$p . '_file'] = $row[$p . '_file']; }
                                    $trucks[$k]['expiry'] = $row['expiry'];
                                }
                            }
                            lt_trucks_save($trucks);
                            lt_truck_docs_gc($before, $trucks);
                            if ($orig !== '' && !empty($oldRow['plate']) && lt_plate($oldRow['plate']) !== lt_plate($row['plate'])) {
                                $stillUsed = false;
                                foreach ($trucks as $t0) { if (lt_plate($t0['plate']) === lt_plate($oldRow['plate'])) { $stillUsed = true; break; } }
                                if (!$stillUsed) { lt_truck_plate_renamed((string)$oldRow['plate'], (string)$row['plate']); }   /* the NOV and the top up history follow the truck to its new plate */
                            }

                            return null;
                            });
                        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                            error_log('[PA FUEL 118 truck_save] ' . $e->getMessage());
                           $err = 'Could not save this truck. [' . $e->getMessage() . '] Existing truck and ticket records were not intentionally deleted.';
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

                            /* Delete works on the whole truck (plate): a driver with loading ticket history is set to INACTIVE instead of being deleted. */
                            $plate = lt_plate($trucks[$truckKey]['plate']);
                            $histD = lt_tickets_load(); $beforeDel = $trucks; $delD = []; $inaD = [];
                            foreach ($trucks as $kD => $tD) {
                                if (lt_plate($tD['plate']) !== $plate) { continue; }
                                $dD = lt_text($tD['driver'], 80); $hasD = false;
                                foreach ($histD as $hD) { if (lt_plate($hD['plate'] ?? '') === $plate && lt_text($hD['driver'] ?? '', 80) === $dD) { $hasD = true; break; } }
                                if ($hasD) { $trucks[$kD]['status'] = 'INACTIVE'; $inaD[] = $dD; } else { unset($trucks[$kD]); $delD[] = $dD; }
                            }
                            lt_trucks_save($trucks);
                            if ($delD) { lt_truck_docs_gc($beforeDel, $trucks); }
                            if ($inaD) { return 'Truck ' . $plate . ' has loading ticket history for ' . implode(', ', $inaD) . ', so ' . (count($inaD) > 1 ? 'those drivers were' : 'that driver was') . ' set to INACTIVE instead of deleted.' . ($delD ? ' The other drivers were deleted.' : ''); }
                            return 'Truck ' . $plate . ' was deleted.';
                        });

                        lt_flash($msg);
                        lt_redirect('tab=trucks');
                    }

                /* CLOSE MAIN POST ACTION BLOCK */
                }

                /* ===== Truck certificate file (OR / CR / Calibration) ================= */
                if (($_GET['view'] ?? '') === 'truckdoc') {
                    if (!(lt_can_manage() || app_is_admin() || app_is_operator())) { http_response_code(403); pf_exit('Not allowed.'); }
                    $tdTrucks = lt_trucks_load();
                    $tdTruck  = $tdTrucks[(string)($_GET['key'] ?? '')] ?? null;
                    $tdKind   = (string)($_GET['doc'] ?? '');
                    $tdRef    = ($tdTruck && isset(LT_TRUCK_DOCS[$tdKind])) ? ($tdTruck[$tdKind . '_file'] ?? null) : null;
                    $tdPath   = $tdRef ? LT_TRUCKDOC_DIR . '/' . $tdRef['stored'] : '';
                    if (!$tdRef || !is_file($tdPath)) { http_response_code(404); pf_exit('File not found.'); }
                    $tdTypes = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                                'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                    $tdExt    = strtolower((string)$tdRef['ext']);
                    $tdInline = in_array($tdExt, ['pdf', 'png', 'jpg', 'jpeg'], true) && !empty($_GET['inline']);
                    header('Content-Type: ' . ($tdTypes[$tdExt] ?? 'application/octet-stream'));
                    header('Content-Length: ' . filesize($tdPath));
                    header('Content-Disposition: ' . ($tdInline ? 'inline' : 'attachment') . '; filename="' . str_replace('"', '', auth_safe_name((string)$tdRef['name'])) . '"');
                    header('X-Content-Type-Options: nosniff');
                    header("Content-Security-Policy: sandbox; default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'");
                    header('Cache-Control: private, no-store');
                    readfile($tdPath);
                    pf_exit();
                }

                /* ===== DR / WC built-in print pages (same layout as the Word templates) =
                   The old Word download is still available with &fmt=docx. */
                if (in_array(($_GET['view'] ?? ''), ['dr', 'wc'], true) && (($_GET['fmt'] ?? '') !== 'docx')) {
                    $t = lt_ticket_get((int)($_GET['no'] ?? 0));
                    if (!$t) { http_response_code(404); pf_exit('Ticket not found.'); }
                    $docType = ($_GET['view'] === 'dr') ? 'DR' : 'WC';
                    $docState = ld_state($t);
                    $self = basename(pf_self());
                    $csrf = lt_csrf();
                    return $this->page('loading_doc_print', get_defined_vars());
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
                if (!in_array($tab, ['pending', 'create', 'history', 'trucks', 'topup', 'tuhistory'], true)) { $tab = 'pending'; }
                $flash = $_SESSION['lt_flash'] ?? null; unset($_SESSION['lt_flash']);
                $self = basename(pf_self());
                $canManage = lt_can_manage();
                $canNov = lt_can_nov();            /* NOV + Reactivate buttons on the Top Up tab */
                $canAddTruck = lt_can_manage() || app_is_operator();
                $csrf = lt_csrf();

    
            return $this->page('loading_ticket', get_defined_vars(), 'Loading Ticket', 'ticket');
        });
    }
}