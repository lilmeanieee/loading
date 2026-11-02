<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DateTime;
use DateTimeZone;
use Throwable;

class LiveStatusController extends LegacyController
{
    protected array $libs = ['common_lib', 'loading_docs_lib'];

    public function index(Request $request)
    {
        $this->boot();
        require_once app_path('Support/Legacy/pages/live_status.php');
        return $this->run($request, function () use ($request) {
            /* Lightweight background polling endpoint for PA FUEL 118.
               It lets logged-in users see new loads immediately without manually refreshing. */
            app_require_login();

            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');

            try {
                $tickets = [];
                foreach (pafuel_db()->query("SELECT data_json FROM loading_tickets ORDER BY COALESCE(ticket_date,'9999-12-31'), id") as $r) {
                    $x = json_decode($r['data_json'], true);
                    if (is_array($x) && isset($x['no'])) $tickets[] = $x;
                }

                $liveNow = new DateTime('now', new DateTimeZone('Asia/Manila'));
                $today = $liveNow->format('Y-m-d');
                $currentMonth = $liveNow->format('Y-m');
                $todayCount = 0; $todayVol = 0; $totalLoad = 0;
                $recent = [];

                foreach ($tickets as $t) {
                    $r95 = (int)($t['totals']['R95'] ?? 0);
                    $r91 = (int)($t['totals']['R91'] ?? 0);
                    $ado = (int)($t['totals']['ADO'] ?? 0);
                    $volume = (int)($t['totals']['total'] ?? ($r95 + $r91 + $ado));
                    $d = substr((string)(!empty($t['date']) ? $t['date'] : ($t['created_at'] ?? '')), 0, 10);
                    if ($d !== '' && substr($d, 0, 7) === $currentMonth) {
                        $totalLoad += $volume;
                    }
                    if ($d === $today) { $todayCount++; $todayVol += $volume; }
                }

                $rev = array_reverse($tickets);
                foreach ($rev as $t) {
                    $d = substr((string)(!empty($t['date']) ? $t['date'] : ($t['created_at'] ?? '')), 0, 10);
                    if ($d !== $today) continue;
                    $recent[] = [
                        'no' => (int)($t['no'] ?? 0),
                        'time' => (function($raw) {
                            if ($raw === '' || strlen($raw) <= 10) return '';
                            try { return (new DateTime($raw, new DateTimeZone('Asia/Manila')))->format('h:i A'); }
                            catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } return ''; }
                        })((string)($t['created_at'] ?? '')),
                        'plate' => (string)($t['plate'] ?? ''),
                        'products' => live_ticket_products($t),
                        'driver' => (string)($t['driver'] ?? ''),
                        'status' => strtoupper((string)($t['status'] ?? 'COMPLETED')),
                    ];
                    if (count($recent) >= 10) break;
                }

                $liveStatus = ld_status_map(array_column($recent, 'no'));
                foreach ($recent as $k => $rr) { $recent[$k]['status'] = $liveStatus[$rr['no']] ?? 'LOADING TICKET CREATED'; }

                $pending = 0;
                if (app_is_admin()) {
                    $pending = (int)pafuel_db()->query("SELECT COUNT(*) FROM authority_requests WHERE status='Pending Review'")->fetchColumn();
                }

                echo json_encode([
                    'ok' => true,
                    'server_time' => date('c'),
                    'today_count' => $todayCount,
                    'today_volume' => $todayVol,
                    'total_load' => $totalLoad,
                    'latest_ticket' => !empty($tickets) ? (int)($tickets[count($tickets)-1]['no'] ?? 0) : 0,
                    'recent_today' => $recent,
                    'pending_authority' => $pending,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                http_response_code(500);
                echo json_encode(['ok' => false]);
            }
            return null;
        });
    }
}