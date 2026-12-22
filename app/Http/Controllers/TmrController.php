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
            $tmrBoot['import'] = 'tmr_import.php';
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
            if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { $out(['ok' => false, 'error' => 'The attached files are larger than the server allows in one save (limit ' . ini_get('post_max_size') . '). Attach fewer or smaller files.'], 413); }
            if (!app_csrf_ok()) { $out(['ok' => false, 'error' => 'Session expired. Reload the page.'], 403); }
            $payload = json_decode((string)($_POST['payload'] ?? '{}'), true);
            if (!is_array($payload)) { $out(['ok' => false, 'error' => 'Bad request.'], 400); }
            tmr_files_init();      /* the attachments table is created / updated here, before any TMR save opens its transaction */
            $user = (string)($_SESSION['user_id'] ?? '');
            try {
                switch ((string)($_POST['action'] ?? '')) {
                    case 'add_entries':
                        /* vessel receipt attachments: checked BEFORE the entry is saved, stored on disk after it is saved */
                        [$attFiles, $attErr] = tmr_files_validate('files');
                        if ($attErr !== null) { $out(['ok' => false, 'error' => $attErr], 422); }
                        $attId = '';
                        foreach ((array)($payload['entries'] ?? []) as $ent) { if (is_array($ent) && ($ent['type'] ?? '') === 'receipt') { $attId = (string)($ent['id'] ?? ''); break; } }
                        if ($attFiles && $attId === '') { $out(['ok' => false, 'error' => 'Files can only be attached to a vessel receipt.'], 422); }
                        $r = tmr2_add_entries((array)($payload['entries'] ?? []), $user);
                        if ($r['ok']) {
                            sec_audit('TMR_ENTRY_ADDED', 'SUCCESS', $user, ['target_type' => 'tmr', 'count' => count((array)$payload['entries'])]);
                            if ($attFiles) {
                                $q = pafuel_db()->prepare("SELECT event_id FROM tmr_event WHERE ext_key = ? AND type_code = 'receipt' AND voided_at IS NULL LIMIT 1");
                                $q->execute([$attId]); $eid = (int)$q->fetchColumn();
                                $ferr = $eid > 0 ? tmr_files_attach($eid, $attFiles, $user) : 'The vessel receipt could not be found.';
                                if ($ferr !== null) { $r['warn'] = trim(($r['warn'] ?? '') . ' The vessel receipt was saved, but its files were not: ' . $ferr); }
                                else {
                                    sec_audit('TMR_FILES_ADDED', 'SUCCESS', $user, ['target_type' => 'tmr', 'count' => count($attFiles)]);
                                    /* send the saved file links back so the page can show them without a reload */
                                    $r['filesFor'] = $attId;
                                    $r['files'] = tmr_files_map([$eid])[$eid] ?? [];
                                }
                            }
                        }
                        $out($r, $r['ok'] ? 200 : 422);
                        break;
                    case 'start_from_planner':
                        $r = tmr2_start_from_planner($user);
                        if ($r['ok']) { sec_audit('TMR_STARTED_FROM_PLANNER', 'SUCCESS', $user, ['target_type' => 'tmr', 'count' => count($r['started'])]); }
                        $out($r, $r['ok'] ? 200 : 500);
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

    /* GET /tmr_template.php: the import template, with the hidden "Calibration" sheet filled from the database
       so the Liters column converts Dip (mm) with the current tank tables. */
    public function template(Request $request)
    {
        $this->boot();
        require_once app_path('Support/Legacy/tmr_core.php');
        return $this->run($request, function () {
            app_require_admin();
            $cal = tmr2_cal();
            $tmp = tempnam(sys_get_temp_dir(), 'tmr');
            copy(public_path('assets/TMR_Import_Template.xlsx'), $tmp);
            /* one column per tank number (A = tank 1), one row per 10 mm */
            $last = $cal ? max(array_keys($cal)) : 0;
            $deep = $cal ? max(array_map('count', $cal)) : 0;
            $xml = '';
            for ($i = 0; $i < $deep; $i++) {
                $xml .= '<row r="' . ($i + 1) . '">';
                for ($no = 1; $no <= $last; $no++) {
                    if (!isset($cal[$no][$i])) { continue; }
                    $col = $no > 26 ? chr(64 + intdiv($no - 1, 26)) . chr(65 + ($no - 1) % 26) : chr(64 + $no);
                    $xml .= '<c r="' . $col . ($i + 1) . '"><v>' . (int)$cal[$no][$i] . '</v></c>';
                }
                $xml .= '</row>';
            }
            $zip = new \ZipArchive();
            if ($zip->open($tmp) !== true) { http_response_code(500); echo 'Could not build the template.'; pf_exit(); }
            $zip->addFromString('xl/worksheets/sheet3.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $xml . '</sheetData></worksheet>');
            /* the certificates' "Average Liters per mm" (1-9 extra mm): one column per tank, rows 1 to 9 */
            $pmXml = [];
            foreach (tmr2_permm() as $no => $list) {
                $col = $no > 26 ? chr(64 + intdiv($no - 1, 26)) . chr(65 + ($no - 1) % 26) : chr(64 + $no);
                foreach ($list as $mmx => $lit) { $pmXml[$mmx][] = '<c r="' . $col . $mmx . '"><v>' . (int)$lit . '</v></c>'; }
            }
            ksort($pmXml);
            $pmRows = '';
            foreach ($pmXml as $mmx => $cells) { $pmRows .= '<row r="' . $mmx . '">' . implode('', $cells) . '</row>'; }
            $zip->addFromString('xl/worksheets/sheet4.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $pmRows . '</sheetData></worksheet>');
            $zip->close();
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="TMR_Import_Template.xlsx"');
            header('Content-Length: ' . filesize($tmp));
            header('Cache-Control: no-store');
            readfile($tmp);
            @unlink($tmp);
            pf_exit();
        });
    }

    /* POST /tmr_import.php: upload the TMR import template (.xlsx). Every row is checked first; nothing is saved if any row is wrong. */
    public function import(Request $request)
    {
        $this->boot();
        require_once app_path('Support/Legacy/tmr_core.php');
        require_once app_path('Support/Legacy/tmr_import.php');
        return $this->run($request, function () use ($request) {
            app_require_admin();
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            $out = function (array $a, int $code = 200) { http_response_code($code); echo json_encode($a); pf_exit(); };
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { $out(['ok' => false, 'error' => 'POST only.'], 405); }
            if (!app_csrf_ok()) { $out(['ok' => false, 'error' => 'Session expired. Reload the page.'], 403); }
            $f = $_FILES['file'] ?? null;
            if (!is_array($f) || is_array($f['name'] ?? null) || (int)($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { $out(['ok' => false, 'error' => 'Choose the Excel file (.xlsx) to upload.'], 422); }
            if ((int)$f['error'] !== UPLOAD_ERR_OK) { $out(['ok' => false, 'error' => 'The file could not be uploaded (error ' . (int)$f['error'] . '). Maximum size is 5 MB.'], 422); }
            $tmp = (string)($f['tmp_name'] ?? ''); $size = (int)($f['size'] ?? 0);
            if (!is_uploaded_file($tmp)) { $out(['ok' => false, 'error' => 'Invalid upload.'], 422); }
            if ($size < 1 || $size > TMR_IMPORT_MAX_BYTES) { $out(['ok' => false, 'error' => 'The file must be between 1 byte and 5 MB.'], 422); }
            if (strtolower(pathinfo((string)($f['name'] ?? ''), PATHINFO_EXTENSION)) !== 'xlsx') { $out(['ok' => false, 'error' => 'Only .xlsx files are accepted. Use the TMR import template.'], 422); }
            $fh = fopen($tmp, 'rb'); $head = $fh ? (string)fread($fh, 4) : ''; if ($fh) { fclose($fh); }
            if (substr($head, 0, 2) !== 'PK') { $out(['ok' => false, 'error' => 'This is not a valid .xlsx file.'], 422); }
            $user = (string)($_SESSION['user_id'] ?? '');
            try {
                $r = tmr_import_run($tmp, $user);
                if (!empty($r['ok']) && (int)($r['processed'] ?? 0) > 0) { sec_audit('TMR_EXCEL_IMPORT', 'SUCCESS', $user, ['target_type' => 'tmr', 'count' => (int)($r['processed'] ?? 0)]); }
                elseif (!empty($r['partial'])) { sec_audit('TMR_EXCEL_IMPORT', 'PARTIAL', $user, ['target_type' => 'tmr', 'count' => (int)($r['processed'] ?? 0)]); }
                $out($r, !empty($r['ok']) ? 200 : 422);
            } catch (\PfExit $e) {
                throw $e;
            } catch (\InvalidArgumentException | \RuntimeException $e) {
                $out(['ok' => false, 'error' => $e->getMessage()], 422);
            } catch (\Throwable $e) {
                error_log('PA FUEL TMR import: ' . $e->getMessage());
                $out(['ok' => false, 'error' => 'Server error while importing.'], 500);
            }
        });
    }

    /* GET /tmr_file.php?id=<file id>: opens one attachment of a vessel receipt (login + role checked; never a public path). */
    public function file(Request $request)
    {
        $this->boot();
        require_once app_path('Support/Legacy/tmr_core.php');
        return $this->run($request, function () use ($request) {
            app_require_admin();
            $id = (int)($_GET['id'] ?? 0);
            if ($id < 1 || !tmr_files_stream($id)) {
                http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'File not found.';
            }
            pf_exit();
        });
    }
}