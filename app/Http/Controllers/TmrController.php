<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * TMR (Tank Movement Report / book balance) - admin only.
 *  GET  /tmr.php      the console: Dashboard, Sounding & Movement, Tank Log, Report (Excel export)
 *  POST /tmr_api.php  saves entries / notes (JSON)
 * Dispatches are NOT typed here: LoadingTicketController writes them through tmr_record_ticket().
 *
 * The page READS from the new normalized tables (tmr_core.php).
 * Saving: soundings, tank movements and notes (remarks, daily thruput) all go to the new tables. Sales still come from the loading tickets (step 7).
 */
class TmrController extends LegacyController
{
    protected array $libs = ['common_lib', 'tank_store'];

    public function index(Request $request)
    {
        $this->boot();
        require_once app_path('Support/Legacy/tmr_core.php');
        return $this->run($request, function () use ($request) {
            app_require_admin();
            $tmrBoot = tmr2_boot();
            $tmrBoot['csrf'] = app_csrf();
            $tmrBoot['api'] = 'tmr_api.php';
            return $this->page('tmr', ['tmrBoot' => $tmrBoot], 'TMR', 'tmr');
        });
    }

    public function api(Request $request)
    {
        $this->boot();
        require_once app_path('Support/Legacy/tmr_core.php');
        return $this->run($request, function () use ($request) {
            app_require_admin();
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            $out = function (array $a, int $code = 200) { http_response_code($code); echo json_encode($a); pf_exit(); };
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { $out(['ok' => false, 'error' => 'POST only.'], 405); }
            if (!app_csrf_ok()) { $out(['ok' => false, 'error' => 'Session expired. Reload the page.'], 403); }
            $payload = json_decode((string)($_POST['payload'] ?? '{}'), true);
            if (!is_array($payload)) { $out(['ok' => false, 'error' => 'Bad request.'], 400); }
            $user = (string)($_SESSION['user_id'] ?? '');
            try {
                switch ((string)($_POST['action'] ?? '')) {
                    case 'add_entries':
                        $r = tmr2_add_entries((array)($payload['entries'] ?? []), $user);
                        if ($r['ok']) { sec_audit('TMR_ENTRY_ADDED', 'SUCCESS', $user, ['target_type' => 'tmr', 'count' => count((array)$payload['entries'])]); }
                        $out($r, $r['ok'] ? 200 : 422);
                        break;
                    case 'set_note':
                        tmr2_set_note((string)($payload['key'] ?? ''), (string)($payload['value'] ?? ''), $user);
                        $out(['ok' => true]);
                        break;
                    default:
                        $out(['ok' => false, 'error' => 'Unknown action.'], 400);
                }
            } catch (\PfExit $e) {
                throw $e;
            } catch (\InvalidArgumentException $e) {
                $out(['ok' => false, 'error' => $e->getMessage()], 422);
            } catch (\Throwable $e) {
                error_log('PA FUEL TMR api: ' . $e->getMessage());
                $out(['ok' => false, 'error' => 'Server error.'], 500);
            }
        });
    }
}