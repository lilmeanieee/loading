<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DateTime;
use DateTimeZone;

class DashboardController extends LegacyController
{
    protected array $libs = ['common_lib', 'loading_docs_lib'];

    public function index(Request $request)
    {
        $this->boot();
        require_once app_path('Support/Legacy/pages/dashboard.php');
        return $this->run($request, function () use ($request) {
            $pfPre = '';
 
            app_require_login(); 

            $trucks = 0;
            $active = 0;
            $tickets = [];

            /* =========================================================
               LOAD TRUCKS
               ========================================================= */
            $trucks=(int)pafuel_db()->query("SELECT COUNT(*) FROM trucks")->fetchColumn();
            $active=(int)pafuel_db()->query("SELECT COUNT(*) FROM trucks WHERE status <> 'INACTIVE'")->fetchColumn();

            $tickets = pafuel_load_all_tickets();

            /* =========================================================
               CALCULATE DASHBOARD TOTALS
               ========================================================= */
            $pfDashboardNow = new DateTime('now', new DateTimeZone('Asia/Manila'));
            $today = $pfDashboardNow->format('Y-m-d');
            $currentMonth = $pfDashboardNow->format('Y-m');

            $todayCount = 0;
            $todayVol   = 0;

            $todayR95 = 0;
            $todayR91 = 0;
            $todayADO = 0;

            $totalR95 = 0;
            $totalR91 = 0;
            $totalADO = 0;

            $totalLoad = 0;

            foreach ($tickets as $t) {

                /* -----------------------------------------
                   PRODUCT VOLUMES FOR THIS TICKET
                   ----------------------------------------- */
                $r95 = (int)($t['totals']['R95'] ?? 0);
                $r91 = (int)($t['totals']['R91'] ?? 0);
                $ado = (int)($t['totals']['ADO'] ?? 0);

                /*
                 * Total volume for the ticket.
                 * This includes R95 + R91 + Biodiesel.
                 */
                $volume = (int)($t['totals']['total'] ?? ($r95 + $r91 + $ado));

                /* -----------------------------------------
                   CURRENT MONTH TOTAL ONLY (Asia/Manila)
                   ----------------------------------------- */
                $ticketDate = substr(
                    (string)($t['date'] ?? $t['created_at'] ?? ''),
                    0,
                    10
                );
                if ($ticketDate !== '' && substr($ticketDate, 0, 7) === $currentMonth) {
                    $totalLoad += $volume;
                }

                // Total R95 from ALL tickets
                $totalR95 += $r95;

                // Total R91 from ALL tickets
                $totalR91 += $r91;

                // Total Biodiesel from ALL tickets
                $totalADO += $ado;

                /* -----------------------------------------
                   TODAY ONLY
                   ----------------------------------------- */
                if ($ticketDate === $today) {

                    $todayCount++;
                    $todayVol += $volume;

                    // R95 loaded today
                    $todayR95 += $r95;

                    // R91 loaded today
                    $todayR91 += $r91;

                    // Biodiesel loaded today
                    $todayADO += $ado;
                }
            }
            /* =========================================================
               RECENT TICKETS
               ========================================================= */
            $recent = array_slice(array_reverse($tickets), 0, 10);

            /* Recent Activity list: TODAY ONLY (Asia/Manila).
               Tomorrow it starts empty again and only shows that day's tickets. */
            $recentToday = array_values(array_filter($recent, function ($t) use ($today) {
                $d = substr((string)($t['date'] ?? $t['created_at'] ?? ''), 0, 10);
                return $d === $today;
            }));

            /* Status follows what the operator did: ticket created -> LOADING TICKET CREATED; WC + all DRs printed -> COMPLETED */
            $pfStatus = ld_status_map(array_map(function ($t) { return (int)($t['no'] ?? 0); }, $recentToday));
            foreach ($recentToday as $k => $t) { $recentToday[$k]['status'] = $pfStatus[(int)($t['no'] ?? 0)] ?? 'LOADING TICKET CREATED'; }

            $defaultPw = false;

            /* =========================================================
               PAGE HEADER
               ========================================================= */


            $pfPre .= app_flash_html();

            /* =========================================================
               PRESENTATION HELPERS (display only - no data logic changed)
               ========================================================= */
            $pfTz = new DateTimeZone('Asia/Manila');
            $pfNow = new DateTime('now', $pfTz);
            $pfHour = (int)$pfNow->format('G');
            $pfGreeting = $pfHour < 12 ? 'Good morning' : ($pfHour < 18 ? 'Good afternoon' : 'Good evening');

            /* Logged-in user's display name: from existing account data, falls back to the login id */
            $pfUid = (string)($_SESSION['user_id'] ?? '');
            $pfName = '';
            foreach (['user_name', 'name', 'display_name', 'fullname', 'full_name'] as $k) {
                if (!empty($_SESSION[$k]) && is_string($_SESSION[$k])) { $pfName = $_SESSION[$k]; break; }
            }
            if ($pfName === '' && function_exists('app_users_load') && $pfUid !== '') {
                $pfUsers = app_users_load();
                $pfRec = $pfUsers[strtolower($pfUid)] ?? null;
                if (is_array($pfRec)) {
                    foreach (['name', 'display_name', 'full_name', 'fullname'] as $k) {
                        if (!empty($pfRec[$k]) && is_string($pfRec[$k])) { $pfName = $pfRec[$k]; break; }
                    }
                }
            }
            if ($pfName === '') { $pfName = $pfUid; }
            $pfFirst = trim($pfName);
            if ($pfFirst === '') { $pfFirst = 'there'; }
            $pfFirst = ucwords(strtolower($pfFirst));

            $inactive = max(0, $trucks - $active);

            /* New-ticket toast data (existing ?created= mechanism) */
            $createdTicket = (int)($_GET['created'] ?? 0);
            $toast = null;
            if ($createdTicket > 0) {
                $toast = ['no' => $createdTicket, 'plate' => '', 'products' => ''];
                foreach ($tickets as $t) {
                    if ((int)($t['no'] ?? 0) === $createdTicket) {
                        $toast['plate'] = (string)($t['plate'] ?? '');
                        $toast['products'] = pf_ticket_products($t);
                        break;
                    }
                }
            }

            /* Notification panel data: this user's own view (unread state is kept per user in this browser) */
            $latest = $recent[0] ?? null;
            $pfLatestNo = $latest ? (string)($latest['no'] ?? '') : '';
            $pfNotes = [];
            if ($defaultPw) {
                $pfNotes[] = ['t' => 'Security', 'm' => 'You are using the default password.', 'href' => 'account.php', 'link' => 'Change it'];
            }
            if ($latest) {
                $pfNotes[] = ['t' => 'Latest loading', 'm' => 'Ticket #' . $pfLatestNo . ' · ' . trim(($latest['plate'] ?? '') . ' ' . pf_ticket_products($latest)), 'href' => '', 'link' => ''];
            }
            $pfNotes[] = ['t' => 'Today', 'm' => $todayCount . ' loading ticket' . ($todayCount === 1 ? '' : 's') . ' · ' . number_format($todayVol) . ' L loaded', 'href' => '', 'link' => ''];
            return $this->page('dashboard', get_defined_vars(), 'Dashboard', 'dashboard');
        });
    }
}