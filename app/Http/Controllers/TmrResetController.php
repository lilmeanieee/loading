<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * TEMPORARY tool: clears test data before real data is entered. Admin only, and it does nothing
 * unless .env has TMR_ALLOW_RESET=true (remove that line, and this file and its routes, after testing).
 *  GET/POST /tmr_reset.php
 */
class TmrResetController extends LegacyController
{
    protected array $libs = ['common_lib', 'tank_store'];

    /* scope => [label, tables in the order they are cleared] */
    private const TMR = ['tmr_sale', 'tmr_receipt', 'tmr_transfer', 'tmr_sounding', 'tmr_event_files', 'tmr_event', 'tmr_tank_remark', 'tmr_daily_note'];
    private const LOADING = ['recent_loads', 'lt_docs', 'truck_topup_items', 'truck_topup_entries', 'truck_sanctions', 'loading_tickets', 'authority_requests'];

    public function show(Request $request)
    {
        $this->boot();
        require_once app_path('Support/Legacy/tmr_core.php');
        require_once app_path('Support/Legacy/tmr_files.php');
        return $this->run($request, function () {
            app_require_admin();
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-store');
            /* the setting: from the environment, or (if Laravel has the config cached) straight from the .env file */
            $allow = strtolower((string)(env('TMR_ALLOW_RESET') ?? getenv('TMR_ALLOW_RESET') ?: ($_ENV['TMR_ALLOW_RESET'] ?? '')));
            $envFile = base_path('.env');
            if ($allow !== 'true' && is_readable($envFile) && preg_match('/^\s*TMR_ALLOW_RESET\s*=\s*["\']?true["\']?\s*(#.*)?$/mi', (string)file_get_contents($envFile))) { $allow = 'true'; }
            if ($allow !== 'true') {
                http_response_code(404);
                echo '<p style="font-family:sans-serif;padding:24px">Reset is switched off. Add <b>TMR_ALLOW_RESET=true</b> to your .env file to turn it on.<br><br>'
                   . 'This app looked in: <b>' . h($envFile) . '</b> (' . (is_readable($envFile) ? 'file found' : 'file NOT found') . ').</p>';
                pf_exit();
            }
            $db = pafuel_db();
            $count = function (string $t) use ($db): int { try { return (int)$db->query("SELECT COUNT(*) FROM `$t`")->fetchColumn(); } catch (\Throwable $e) { return 0; } };
            $msg = '';

            if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                $scope = (string)($_POST['scope'] ?? '');
                if (!app_csrf_ok()) { $msg = 'Session expired. Reload the page.'; }
                elseif (!in_array($scope, ['tmr', 'all'], true)) { $msg = 'Choose what to clear.'; }
                elseif (empty($_POST['backup'])) { $msg = 'Confirm that you made a backup first.'; }
                elseif (trim((string)($_POST['confirm'] ?? '')) !== 'RESET') { $msg = 'Type RESET (capital letters) to confirm.'; }
                else {
                    $tables = $scope === 'all' ? array_merge(self::LOADING, self::TMR) : self::TMR;
                    $done = [];
                    $db->exec('SET FOREIGN_KEY_CHECKS = 0');
                    try {
                        $db->beginTransaction();
                        foreach ($tables as $t) {
                            try { $done[$t] = $db->exec("DELETE FROM `$t`"); } catch (\Throwable $e) { $done[$t] = 0; }
                        }
                        $db->commit();
                    } catch (\Throwable $e) {
                        if ($db->inTransaction()) { $db->rollBack(); }
                        $db->exec('SET FOREIGN_KEY_CHECKS = 1');
                        throw $e;
                    }
                    $db->exec('SET FOREIGN_KEY_CHECKS = 1');
                    /* attachments of the TMR entries (vessel documents) */
                    $files = 0;
                    if (is_dir(TMR_FILE_DIR)) {
                        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(TMR_FILE_DIR, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
                        foreach ($it as $f) {
                            if ($f->isDir()) { @rmdir($f->getPathname()); }
                            elseif ($f->getFilename() !== '.htaccess') { if (@unlink($f->getPathname())) { $files++; } }
                        }
                    }
                    sec_audit('TMR_TEST_DATA_RESET', 'SUCCESS', (string)($_SESSION['user_id'] ?? ''), ['target_type' => 'tmr', 'scope' => $scope, 'rows' => array_sum($done), 'files' => $files]);
                    $msg = 'Done. Removed ' . array_sum($done) . ' rows and ' . $files . ' attached files.';
                }
            }

            $row = function (string $t) use ($count): string { return '<tr><td>' . h($t) . '</td><td style="text-align:right">' . number_format($count($t)) . '</td></tr>'; };
            echo '<!doctype html><meta charset="utf-8"><title>Reset test data</title><body style="font-family:system-ui,sans-serif;max-width:760px;margin:30px auto;padding:0 16px;color:#1b2b24">';
            echo '<h1>Reset test data</h1>';
            if ($msg !== '') { echo '<p style="padding:12px;background:#fff6d6;border:1px solid #e6c84a;border-radius:6px"><b>' . h($msg) . '</b></p>'; }
            echo '<p><b>Make a database backup before using this</b> (phpMyAdmin → Export, or mysqldump). A reset cannot be undone.</p>';
            echo '<form method="post"><input type="hidden" name="csrf" value="' . h(app_csrf()) . '">';
            echo '<p><label><input type="radio" name="scope" value="tmr"> <b>TMR entries only</b>: soundings, vessel receipts, transfers, sales rows, remarks, attached vessel files. Tickets and ATLs stay.</label></p>';
            echo '<p><label><input type="radio" name="scope" value="all"> <b>TMR + loading side</b>: all of the above, plus loading tickets, authority requests (ATL / withdraw), DRs, top ups, truck sanctions and recent loads.</label></p>';
            echo '<p style="font-size:14px">Not touched: users, trucks, tank setup and calibration, daily thruput, Fuel Tank Loading volumes, messages, SCADA, the audit log. Loading ticket numbers start again from 1 (you can type the first number yourself when creating a ticket).</p>';
            echo '<table cellpadding="4" style="border-collapse:collapse;font-size:14px;width:100%"><tr><th align="left" colspan="2">Rows now</th></tr>';
            foreach (array_merge(self::TMR, self::LOADING) as $t) { echo $row($t); }
            echo '</table>';
            echo '<p><label><input type="checkbox" name="backup" value="1"> I made a backup of the database.</label></p>';
            echo '<p>Type <b>RESET</b>: <input name="confirm" autocomplete="off" style="padding:6px"> <button style="padding:8px 14px;background:#b3261e;color:#fff;border:0;border-radius:6px;font-weight:700">Clear data</button></p></form>';
            echo '<p><a href="tmr.php">Back to the TMR</a></p>';
            pf_exit();
        });
    }
}