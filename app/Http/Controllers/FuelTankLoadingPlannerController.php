<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Throwable;

class FuelTankLoadingPlannerController extends LegacyController
{
    protected array $libs = ['common_lib', 'tank_store', 'recent_load_store'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            app_require_login();
            $plannerCanEdit = app_is_admin() || app_is_fuel_operations_analyst();
            $plannerReadOnly = !$plannerCanEdit;
            $plannerCanView = $plannerCanEdit || app_is_monitoring_officer();
            if (!$plannerCanView) {
                http_response_code(403);
                sec_audit('UNAUTHORIZED_ACCESS','FAILED');
                pf_exit('Access denied.');
            }

            /* ---- JSON endpoints (no page reload needed) ---- */
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                header('Content-Type: application/json; charset=utf-8');
                if (!app_csrf_ok()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'Invalid request token. Reload the page.']); pf_exit(); }
                $act = (string)($_POST['action'] ?? '');

                /* Monitoring Officers may inspect/switch the local configuration view, but must never change stored planner data. */
                if (app_is_monitoring_officer() && in_array($act, ['set_phase', 'save_phase1', 'save_tank'], true)) {
                    http_response_code(403);
                    sec_audit('UNAUTHORIZED_ACCESS', 'FAILED');
                    echo json_encode(['ok' => false, 'error' => 'View-only access. Please contact an Administrator to make changes.']);
                    pf_exit();
                }

            if ($act === 'set_phase') {
                try {
                    $err = tks_set_phase($_POST['phase'] ?? '');
                } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                    error_log(
                        '[PA FUEL 118 phase switch] ' .
                        get_class($e) . ': ' .
                        $e->getMessage() .
                        ' in ' . $e->getFile() .
                        ':' . $e->getLine()
                    );

                    http_response_code(500);
                    echo json_encode([
                        'ok' => false,
                        'error' => 'Phase switch failed: ' . $e->getMessage()
                    ]);
                    pf_exit();
                }

                echo json_encode($err === ''
                    ? ['ok' => true, 'state' => tks_state(), 'loads' => rls_all()]
                    : ['ok' => false, 'error' => $err]);
                pf_exit();
            }

                if ($act === 'save_phase1') {          /* Phase 1 tank selection + Tank 9 role + blend %; validated again in tank_store.php */
                    $in = ['mogas' => $_POST['mogas'] ?? '', 'ethanol' => $_POST['ethanol'] ?? '', 'diesel' => $_POST['diesel'] ?? '',
                           'cme' => $_POST['cme'] ?? '', 't9' => $_POST['t9'] ?? ''];
                    if (array_key_exists('pct', $_POST)) { $in['pct'] = $_POST['pct']; }
                    try { $err = tks_p1_save($in); } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } $err = 'Could not save. Please try again.'; }
                    echo json_encode($err === '' ? ['ok' => true, 'state' => tks_state(), 'loads' => rls_all()] : ['ok' => false, 'error' => $err]);
                    pf_exit();
                }
                if ($act !== 'save_tank') { echo json_encode(['ok' => false, 'error' => 'Unknown action.']); pf_exit(); }
                try {
                    $blend = null;   /* only present when the edit box of a product tank (18/20/21) was saved */
                    if (isset($_POST['prod_pct']) || isset($_POST['src_pct']) || isset($_POST['sources']) || isset($_POST['source'])) {
                        $blend = ['prod' => $_POST['prod_pct'] ?? '', 'src' => $_POST['src_pct'] ?? '', 'sources' => (array)($_POST['sources'] ?? ($_POST['source'] ?? []))];
                    }
                    $err = tks_set((string)($_POST['tank'] ?? ''), $_POST['safe'] ?? '', $_POST['current'] ?? '', $blend, isset($_POST['unp']) ? $_POST['unp'] : null);
                } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } $err = 'Could not save. Please try again.'; }
                echo json_encode($err === '' ? ['ok' => true, 'state' => tks_state(), 'loads' => rls_all()] : ['ok' => false, 'error' => $err]);
                pf_exit();
            }
            if (isset($_GET['json'])) {
                   /* read-only request: do not hold the session lock */
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store');
                echo json_encode(['ok' => true, 'state' => tks_state(), 'loads' => rls_all()]); pf_exit();
            }


            /* Default Recent Loads date uses PHP's configured server timezone. */
            $plannerToday = date('Y-m-d');
            $tanks = tks_tanks();
            $tksInit = tks_state(); $tksPhase = (int)$tksInit['phase'];
            $tksCol = ['R91' => TKS_COLOR_R91, 'R95' => TKS_COLOR_R95, 'ETH' => TKS_COLOR_ETHANOL, 'DSL' => TKS_COLOR_BIODIESEL, 'CME' => TKS_COLOR_CME];
            $cfg = [];
            foreach ($tanks as $k => $t) { $cfg[$k] = ['tank' => $t['tank'], 'label' => $t['label'], 'color' => $t['color'], 'cap' => $t['capacity'], 'kind' => $t['kind']]; }
            return $this->page('fuel_tank_loading_planner', get_defined_vars(), 'Fuel Tank ', 'planner');
        });
    }
}
