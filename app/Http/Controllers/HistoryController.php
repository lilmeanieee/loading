<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DateTime;
use DateTimeZone;

class HistoryController extends LegacyController
{
    protected array $libs = ['common_lib', 'tank_store'];

    public function index(Request $request)
    {
        $this->boot();
        require_once app_path('Support/Legacy/pages/history.php');
        return $this->run($request, function () use ($request) {
            app_require_history_view();

            $tickets = pafuel_load_all_tickets();

            /* PHASE VIEW: '1', '2' or 'all'. Default = the active phase. Works together with the selected date. */
            $activePhase = tks_active_phase();
            $phaseView = (string)($_GET['phase'] ?? '');
            if (!in_array($phaseView, ['1', '2', 'all'], true)) { $phaseView = (string)$activePhase; }
            $phaseViewLabel = $phaseView === 'all' ? 'ALL PHASES' : 'PHASE ' . $phaseView;

            /* HISTORY VIEW: one date, one month, a custom date range, or overall history. */
            $tz = new DateTimeZone('Asia/Manila');
            $now = new DateTime('now', $tz);
            $viewMode = strtolower(trim((string)($_GET['view'] ?? '')));
            if (!in_array($viewMode, ['date', 'month', 'range', 'overall'], true)) { $viewMode = 'date'; }

            /* SPECIFIC DATE: any valid YYYY-MM-DD (any month / year); invalid or empty = today in Asia/Manila. */
            $selectedDate = trim((string)($_GET['date'] ?? ''));
            $selDt = DateTime::createFromFormat('!Y-m-d', $selectedDate, $tz);
            if (!$selDt || $selDt->format('Y-m-d') !== $selectedDate) {
                $selectedDate = $now->format('Y-m-d');
                $selDt = DateTime::createFromFormat('!Y-m-d', $selectedDate, $tz);
            }
            $dateLabel = strtoupper($selDt->format('F j, Y'));   /* e.g. SEPTEMBER 30, 2026 */

            /* MONTH: YYYY-MM; invalid or empty = current month. */
            $selectedMonth = trim((string)($_GET['month'] ?? ''));
            $selMo = DateTime::createFromFormat('!Y-m', $selectedMonth, $tz);
            if (!$selMo || $selMo->format('Y-m') !== $selectedMonth) {
                $selectedMonth = $now->format('Y-m');
                $selMo = DateTime::createFromFormat('!Y-m', $selectedMonth, $tz);
            }
            $monthLabel = strtoupper($selMo->format('F Y'));    /* e.g. OCTOBER 2026 */

            /* CUSTOM DATE RANGE: inclusive start and end dates, validated in Asia/Manila. */
            $rangeFrom = trim((string)($_GET['from'] ?? ''));
            $rangeTo = trim((string)($_GET['to'] ?? ''));
            $rangeFromDt = DateTime::createFromFormat('!Y-m-d', $rangeFrom, $tz);
            $rangeToDt = DateTime::createFromFormat('!Y-m-d', $rangeTo, $tz);
            if (!$rangeFromDt || $rangeFromDt->format('Y-m-d') !== $rangeFrom) {
                $rangeFrom = $now->format('Y-m-01');
                $rangeFromDt = DateTime::createFromFormat('!Y-m-d', $rangeFrom, $tz);
            }
            if (!$rangeToDt || $rangeToDt->format('Y-m-d') !== $rangeTo) {
                $rangeTo = $now->format('Y-m-d');
                $rangeToDt = DateTime::createFromFormat('!Y-m-d', $rangeTo, $tz);
            }
            /* Keep the date range in chronological order if the dates are entered backwards. */
            if ($rangeFrom > $rangeTo) {
                $tmp = $rangeFrom;
                $rangeFrom = $rangeTo;
                $rangeTo = $tmp;
                $rangeFromDt = DateTime::createFromFormat('!Y-m-d', $rangeFrom, $tz);
                $rangeToDt = DateTime::createFromFormat('!Y-m-d', $rangeTo, $tz);
            }
            $rangeLabel = strtoupper($rangeFromDt->format('M j, Y') . ' – ' . $rangeToDt->format('M j, Y'));


            /* SEARCH (OVERALL HISTORY only). Read-only: it only decides which rows are shown, tickets are never modified. */
            $searchQ = $viewMode === 'overall' ? trim((string)($_GET['q'] ?? '')) : '';
            if (function_exists('mb_substr')) { $searchQ = mb_substr($searchQ, 0, 100); } else { $searchQ = substr($searchQ, 0, 100); }
            $searchNeedle = ltrim($searchQ, '#');
            $hr_contains = function (string $hay, string $needle): bool {
                return function_exists('mb_stripos') ? (mb_stripos($hay, $needle) !== false) : (stripos($hay, $needle) !== false);
            };

            /* Labels that follow the active view (title, totals rows, empty message, export). */
            if ($viewMode === 'date') {
                $scopeLabel = $dateLabel;   $totalWord = 'DAILY TOTAL';   $totalRowLabel = $dateLabel . ' — DAILY TOTAL';
                $reportTitle = $dateLabel . ' — TOTAL LOADING';
                $emptyMsg = 'No loading tickets found for ' . hr_full_date_plain($selectedDate) . '.';
                $fileScope = $selectedDate;
            } elseif ($viewMode === 'month') {
                $scopeLabel = $monthLabel;  $totalWord = 'MONTH TOTAL';   $totalRowLabel = $monthLabel . ' — MONTH TOTAL';
                $reportTitle = $monthLabel . ' — TOTAL LOADING';
                $emptyMsg = 'No loading tickets found for ' . $monthLabel . '.';
                $fileScope = $selectedMonth;
            } elseif ($viewMode === 'range') {
                $scopeLabel = $rangeLabel;  $totalWord = 'DATE RANGE TOTAL';   $totalRowLabel = $rangeLabel . ' — DATE RANGE TOTAL';
                $reportTitle = $rangeLabel . ' — TOTAL LOADING';
                $emptyMsg = 'No loading tickets found from ' . hr_full_date_plain($rangeFrom) . ' to ' . hr_full_date_plain($rangeTo) . '.';
                $fileScope = $rangeFrom . '_to_' . $rangeTo;
            } else {
                $scopeLabel = 'OVERALL';
                $totalWord = $searchQ !== '' ? 'SEARCH TOTAL' : 'OVERALL TOTAL';
                $totalRowLabel = $totalWord;
                $reportTitle = 'OVERALL LOADING HISTORY';
                $emptyMsg = $searchQ !== '' ? 'No loading tickets match your search.' : 'No loading tickets found.';
                $fileScope = $searchQ !== '' ? 'SEARCH' : 'OVERALL';
            }

            /* Query parameters that describe the ACTIVE view (used by the phase buttons and the export link). */
            $viewQuery = ['view' => $viewMode];
            if ($viewMode === 'date') { $viewQuery['date'] = $selectedDate; }
            if ($viewMode === 'month') { $viewQuery['month'] = $selectedMonth; }
            if ($viewMode === 'range') { $viewQuery['from'] = $rangeFrom; $viewQuery['to'] = $rangeTo; }
            if ($viewMode === 'overall' && $searchQ !== '') { $viewQuery['q'] = $searchQ; }

            /* Totals of the FINAL filtered records (view + phase + search). */
            $summary = [
                'total'   => 0,
                'R91'     => 0,
                'R95'     => 0,
                'ADO'     => 0,
                'ETHANOL' => 0,
                'tickets' => 0,
            ];

            $dateTickets = [];   /* the final filtered records: totals, Total by Plate, the table and the Excel export all use this one list */
            $plateSummary = [];

            foreach ($tickets as $t) {
                $date = (string)($t['date'] ?? '');

                /* 1) view filter on the ticket's own date (YYYY-MM-DD) */
                if ($viewMode === 'date' && $date !== $selectedDate) {
                    continue;
                }
                if ($viewMode === 'month' && substr($date, 0, 7) !== $selectedMonth) {
                    continue;
                }
                if ($viewMode === 'range' && ($date < $rangeFrom || $date > $rangeTo)) {
                    continue;
                }
                /* 2) phase filter */
                if (!hr_phase_match($t, $phaseView)) {
                    continue;
                }
                /* 3) search (OVERALL HISTORY only): ticket no, plate, driver, account, hauler, date, prepared by */
                if ($searchNeedle !== '') {
                    $hay = implode(' | ', [
                        (string)($t['no'] ?? ''), (string)($t['plate'] ?? ''), (string)($t['driver'] ?? ''), (string)($t['account'] ?? ''),
                        (string)($t['hauler'] ?? ''), $date, (string)($t['date_label'] ?? ''), (string)($t['prepared_by'] ?? ''),
                    ]);
                    if (!$hr_contains($hay, $searchNeedle)) { continue; }
                }

                $tot = is_array($t['totals'] ?? null) ? $t['totals'] : [];

                $r91 = (int)($tot['R91'] ?? 0);
                $r95 = (int)($tot['R95'] ?? 0);
                $ado = (int)($tot['ADO'] ?? 0);
                $ethanol = (int)($tot['ETHANOL'] ?? 0);
                $total = (int)($tot['total'] ?? ($r91 + $r95 + $ado + $ethanol));

                $summary['tickets']++;
                $summary['R91'] += $r91;
                $summary['R95'] += $r95;
                $summary['ADO'] += $ado;
                $summary['ETHANOL'] += $ethanol;
                $summary['total'] += $total;

                $t['_r91'] = $r91;
                $t['_r95'] = $r95;
                $t['_ado'] = $ado;
                $t['_ethanol'] = $ethanol;
                $t['_total'] = $total;
                $dateTickets[] = $t;

                /* ---- By plate ---- */
                $plate = trim((string)($t['plate'] ?? '')) ?: 'N/A';
                $plateKey = strtoupper($plate);

                if (!isset($plateSummary[$plateKey])) {
                    $plateSummary[$plateKey] = [
                        'plate' => $plate,
                        'driver' => (string)($t['driver'] ?? ''),
                        'trips' => 0,
                        'R91' => 0,
                        'R95' => 0,
                        'ADO' => 0,
                        'ETHANOL' => 0,
                        'total' => 0,
                    ];
                }

                $plateSummary[$plateKey]['trips']++;
                $plateSummary[$plateKey]['R91'] += $r91;
                $plateSummary[$plateKey]['R95'] += $r95;
                $plateSummary[$plateKey]['ADO'] += $ado;
                $plateSummary[$plateKey]['ETHANOL'] += $ethanol;
                $plateSummary[$plateKey]['total'] += $total;

            }

            /* Newest first. */
            usort($dateTickets, function ($a, $b) {
                $ad = (string)($a['date'] ?? '');
                $bd = (string)($b['date'] ?? '');
                if ($ad !== $bd) return strcmp($bd, $ad);

                return strcmp(
                    (string)($b['created_at'] ?? ''),
                    (string)($a['created_at'] ?? '')
                );
            });

            uksort($plateSummary, function ($a, $b) use ($plateSummary) {
                return strcasecmp($plateSummary[$a]['plate'], $plateSummary[$b]['plate']);
            });

            /* Months that really exist in the ticket history (for the MONTH selector), newest first. */
            $availableMonths = [];
            foreach ($tickets as $t) {
                if (preg_match('/^(\d{4}-\d{2})-\d{2}$/', (string)($t['date'] ?? ''), $mm)) { $availableMonths[$mm[1]] = true; }
            }
            if ($viewMode === 'month') { $availableMonths[$selectedMonth] = true; }   /* keep the displayed month selectable even if it has no tickets */
            $availableMonths = array_keys($availableMonths);
            rsort($availableMonths);

            /* =========================================================
               EXPORT DETAILED TICKET HISTORY TO EXCEL
               No Composer / no PhpSpreadsheet required.
               Exports EXACTLY the final filtered records shown on screen (view + phase + search): same rows, same totals.
               ========================================================= */
            if (isset($_GET['export']) && $_GET['export'] === 'excel') {

                $exportRows = $dateTickets;
                $exportTotals = $summary;
                $exportTotalLabel = $totalRowLabel;
                $phaseSuffix = $phaseView === 'all' ? '_ALL' : '_PHASE' . $phaseView;
                $filename = 'Loading_History_' . $fileScope . $phaseSuffix . '.xls';   /* fileScope is built only from a validated date / month or the fixed words OVERALL / SEARCH */

                header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Pragma: no-cache');
                header('Expires: 0');

                echo "\xEF\xBB\xBF";

                echo '<table border="1">';

                echo '<tr>';
                echo '<th>Ticket</th>';
                echo '<th>Phase</th>';
                echo '<th>Date</th>';
                echo '<th>Time</th>';
                echo '<th>Plate No.</th>';
                echo '<th>Driver</th>';
                echo '<th>Account</th>';
                echo '<th>Hauler</th>';
                echo '<th>R91</th>';
                echo '<th>R95</th>';
                echo '<th>Biodiesel</th>';
                echo '<th>Ethanol</th>';
                echo '<th>Total L</th>';
                echo '<th>Prepared By</th>';
                echo '</tr>';

                foreach ($exportRows as $r) {

                    echo '<tr>';

                    echo '<td>' . htmlspecialchars($r['no'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
                    echo '<td>' . htmlspecialchars(hr_phase_text($r), ENT_QUOTES, 'UTF-8') . '</td>';
                    echo '<td>' . htmlspecialchars(hr_date($r['date'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
                    echo '<td>' . htmlspecialchars(hr_time($r), ENT_QUOTES, 'UTF-8') . '</td>';
                    echo '<td>' . htmlspecialchars($r['plate'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
                    echo '<td>' . htmlspecialchars($r['driver'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
                    echo '<td>' . htmlspecialchars($r['account'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
                    echo '<td>' . htmlspecialchars($r['hauler'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';

                    echo '<td>' . (int)($r['_r91'] ?? 0) . '</td>';
                    echo '<td>' . (int)($r['_r95'] ?? 0) . '</td>';
                    echo '<td>' . (int)($r['_ado'] ?? 0) . '</td>';
                    echo '<td>' . (int)($r['_ethanol'] ?? 0) . '</td>';
                    echo '<td>' . (int)($r['_total'] ?? 0) . '</td>';

                    echo '<td>' . htmlspecialchars($r['prepared_by'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';

                    echo '</tr>';
                }

                echo '<tr>';
                echo '<th colspan="8">' . htmlspecialchars($exportTotalLabel . ' (' . $phaseViewLabel . ')', ENT_QUOTES, 'UTF-8') . '</th>';
                echo '<th>' . (int)$exportTotals['R91'] . '</th>';
                echo '<th>' . (int)$exportTotals['R95'] . '</th>';
                echo '<th>' . (int)$exportTotals['ADO'] . '</th>';
                echo '<th>' . (int)$exportTotals['ETHANOL'] . '</th>';
                echo '<th>' . (int)$exportTotals['total'] . '</th>';
                echo '<th></th>';
                echo '</tr>';

                echo '</table>';

                pf_exit();
            }
            return $this->page('history', get_defined_vars(), 'History', 'history');
        });
    }
}
