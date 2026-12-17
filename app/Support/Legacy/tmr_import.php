<?php
/* =========================================================================
   PA FUEL 118 - TMR Excel import
   Reads the "TMR Import Template" workbook (sheets "Soundings" and "Movements") and saves every row through the same
   code the TMR screen uses (tmr2_add_entries), so every rule of the TMR (calibration, opening balance, month roll-over,
   book check, closed month) is applied exactly as when the entries are typed one by one.
   - All rows are checked first. If any row is invalid, NOTHING is saved and every problem is listed with its row number.
   - Rows are saved oldest first (date, then soundings before movements, then time).
   - Each row gets a fixed id made from its content, so uploading the same file (or the same row) again never duplicates it.
   Loaded by TmrController::import() after tmr_core.php.
   ========================================================================= */

const TMR_IMPORT_MAX_BYTES = 5242880;   /* 5 MB */
const TMR_IMPORT_MAX_ROWS  = 5000;      /* data rows per sheet */

/* ---------------------------------------------------------------------------------------------
   .xlsx READER (no Composer package): returns [sheet name => [row number => [column index => value]]]
   --------------------------------------------------------------------------------------------- */
function tmr_xlsx_col_index(string $ref): int {
    $s = preg_replace('/[^A-Z]/', '', strtoupper($ref)); $n = 0;
    for ($i = 0; $i < strlen($s); $i++) { $n = $n * 26 + (ord($s[$i]) - 64); }
    return $n - 1;
}

function tmr_xlsx_read(string $path): array {
    if (!class_exists('ZipArchive')) { throw new RuntimeException('The PHP "zip" extension is required to read Excel files.'); }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) { throw new RuntimeException('This is not a valid .xlsx file.'); }
    $get = function (string $name) use ($zip) { $d = $zip->getFromName($name); return $d === false ? null : $d; };
    $dom = function (string $xml) {
        $d = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $d->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors(); libxml_use_internal_errors($prev);
        return $ok ? $d : null;
    };
    $wbXml = $get('xl/workbook.xml');
    $wb = $wbXml === null ? null : $dom($wbXml);
    if (!$wb) { $zip->close(); throw new RuntimeException('This is not a valid .xlsx file.'); }

    $ss = [];
    $x = $get('xl/sharedStrings.xml');
    if ($x !== null && ($d = $dom($x))) {
        foreach ($d->getElementsByTagName('si') as $si) {
            $t = '';
            foreach ($si->getElementsByTagName('t') as $tn) { $t .= $tn->textContent; }
            $ss[] = $t;
        }
    }
    $rels = [];
    $rx = $get('xl/_rels/workbook.xml.rels');
    if ($rx !== null && ($d = $dom($rx))) {
        foreach ($d->getElementsByTagName('Relationship') as $r) { $rels[$r->getAttribute('Id')] = $r->getAttribute('Target'); }
    }

    $out = [];
    foreach ($wb->getElementsByTagName('sheet') as $sh) {
        $name = (string)$sh->getAttribute('name');
        $rid = $sh->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
        $target = $rels[$rid] ?? '';
        if ($target === '') { continue; }
        $file = $target[0] === '/' ? ltrim($target, '/') : 'xl/' . $target;
        $sx = $get($file);
        $sd = $sx === null ? null : $dom($sx);
        if (!$sd) { continue; }
        $rows = []; $auto = 0;
        foreach ($sd->getElementsByTagName('row') as $row) {
            $auto++;
            $rn = (int)$row->getAttribute('r'); if ($rn <= 0) { $rn = $auto; }
            $cells = []; $ac = -1;
            foreach ($row->getElementsByTagName('c') as $c) {
                $ac++;
                $ref = (string)$c->getAttribute('r');
                $ci = $ref !== '' ? tmr_xlsx_col_index($ref) : $ac;
                $t = (string)$c->getAttribute('t'); $val = null;
                $vN = $c->getElementsByTagName('v')->item(0);
                if ($t === 'inlineStr') {
                    $isN = $c->getElementsByTagName('is')->item(0); $s = '';
                    if ($isN) { foreach ($isN->getElementsByTagName('t') as $tn) { $s .= $tn->textContent; } }
                    $val = $s;
                } elseif ($vN) {
                    $raw = $vN->textContent;
                    if ($t === 's') { $val = $ss[(int)$raw] ?? ''; }
                    elseif ($t === 'str') { $val = $raw; }
                    elseif ($t === 'b') { $val = $raw === '1' ? 'TRUE' : 'FALSE'; }
                    elseif ($t === 'e') { $val = null; }
                    else { $val = is_numeric($raw) ? 0 + $raw : $raw; }
                }
                if ($val !== null && !(is_string($val) && trim($val) === '')) { $cells[$ci] = $val; }
            }
            if ($cells) { $rows[$rn] = $cells; }
            if (count($rows) > TMR_IMPORT_MAX_ROWS + 5) { $zip->close(); throw new RuntimeException('Sheet "' . $name . '" has more than ' . TMR_IMPORT_MAX_ROWS . ' rows. Split the file.'); }
        }
        $out[$name] = $rows;
    }
    $zip->close();
    return $out;
}

/* ---------------------------------------------------------------------------------------------
   CELL HELPERS
   --------------------------------------------------------------------------------------------- */
function tmr_imp_norm(string $h): string { return preg_replace('/[^a-z0-9]/', '', strtolower($h)); }

/* Excel date (serial number) or text (YYYY-MM-DD, M/D/YYYY, 5 Nov 2026 ...) -> 'Y-m-d' or null */
function tmr_imp_date($v): ?string {
    if ($v === null || $v === '') { return null; }
    if (is_int($v) || is_float($v)) {
        if ($v < 20000 || $v > 90000) { return null; }
        $d = new DateTime('1899-12-30');
        $d->modify('+' . (int)floor($v) . ' days');
        return $d->format('Y-m-d');
    }
    $s = trim((string)$v);
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $s, $m)) { return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]) : null; }
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $s, $m)) { return checkdate((int)$m[1], (int)$m[2], (int)$m[3]) ? sprintf('%04d-%02d-%02d', $m[3], $m[1], $m[2]) : null; }
    $ts = strtotime($s);
    return $ts ? date('Y-m-d', $ts) : null;
}

/* Excel time (fraction of a day) or text (HH:MM, H:MM AM) -> 'HH:MM', '' when empty, false when invalid */
function tmr_imp_time($v) {
    if ($v === null || $v === '') { return ''; }
    if (is_int($v) || is_float($v)) {
        $mins = (int)round(($v - floor($v)) * 1440) % 1440;
        return sprintf('%02d:%02d', intdiv($mins, 60), $mins % 60);
    }
    $s = trim((string)$v);
    if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?\s*([AaPp][Mm])?$/', $s, $m)) {
        $h = (int)$m[1]; $i = (int)$m[2];
        if (!empty($m[3])) { $pm = strtolower($m[3]) === 'pm'; if ($h === 12) { $h = $pm ? 12 : 0; } elseif ($pm) { $h += 12; } }
        if ($h > 23 || $i > 59) { return false; }
        return sprintf('%02d:%02d', $h, $i);
    }
    return false;
}

/* number cell -> [value|null, ok]; '' / empty is null + ok */
function tmr_imp_num($v): array {
    if ($v === null || $v === '') { return [null, true]; }
    if (is_int($v) || is_float($v)) { return [(float)$v, true]; }
    $s = str_replace([',', ' '], '', trim((string)$v));
    if ($s === '') { return [null, true]; }
    return is_numeric($s) ? [(float)$s, true] : [null, false];
}

function tmr_imp_txt($v): string {
    if ($v === null) { return ''; }
    if (is_float($v) && floor($v) == $v) { return (string)(int)$v; }
    return trim((string)$v);
}

/* column map: header row -> [field key => column index]. Unknown headers are ignored; "*" and units in the header do not matter. */
function tmr_imp_colmap(array $headerRow, array $aliases): array {
    $map = [];
    foreach ($headerRow as $ci => $h) {
        $h = preg_split('/\R/', (string)$h)[0];          /* a second line in the header (like "mm/dd/yyyy") is only a hint */
        $n = tmr_imp_norm($h);
        foreach ($aliases as $key => $names) { if (!isset($map[$key]) && in_array($n, $names, true)) { $map[$key] = $ci; break; } }
    }
    return $map;
}

/* The gray sample rows of the template start with "e.g." / "Example" in the Date cell: they are never imported. */
function tmr_imp_is_example($dateCell): bool { return is_string($dateCell) && preg_match('/^\s*(e\.g\.?|example)/i', $dateCell) === 1; }

function tmr_imp_id(array $parts): string { return 'x' . substr(sha1(json_encode($parts)), 0, 24); }

/* ---------------------------------------------------------------------------------------------
   PARSE: sheet rows -> items [sheet, row, kind, date, time, entries]; plus a list of problems
   --------------------------------------------------------------------------------------------- */
function tmr_imp_parse(array $sheets, array &$errors): array {
    $items = [];
    $find = function (string $name) use ($sheets) { foreach ($sheets as $n => $r) { if (strcasecmp(trim($n), $name) === 0) { return [$n, $r]; } } return [null, null]; };

    /* ---- Soundings ---- */
    [$sn, $srows] = $find('Soundings');
    if ($srows !== null && $srows) {
        ksort($srows); $hdrRn = array_key_first($srows); $hdr = $srows[$hdrRn]; unset($srows[$hdrRn]);
        $al = ['date' => ['date'], 'time' => ['time'], 'tank' => ['tank', 'tankno', 'tanknumber'], 'mm' => ['dipmm', 'dip', 'dipstick', 'dipstickmm', 'dipreading'],
               'temp' => ['tempc', 'temp', 'temperature', 'temperaturec'], 'density' => ['density'], 'vcf' => ['vcf'], 'water' => ['waterl', 'water'],
               'line' => ['linefilll', 'linefill', 'pipeline', 'pipelinel'], 'ref' => ['refheightmm', 'refheight', 'refmeasured'],
               'duty' => ['onduty', 'inventoryonduty', 'takenby', 'duty']];
        $cm = tmr_imp_colmap($hdr, $al);
        $need = ['date' => 'Date', 'tank' => 'Tank', 'mm' => 'Dip (mm)', 'temp' => 'Temp (C)', 'density' => 'Density', 'duty' => 'On Duty'];
        $missing = [];
        foreach ($need as $k => $lbl) { if (!isset($cm[$k])) { $missing[] = $lbl; } }
        if ($missing) { $errors[] = 'Sheet "' . $sn . '": missing column(s): ' . implode(', ', $missing) . '.'; }
        else {
            foreach ($srows as $rn => $r) {
                $cell = function (string $k) use ($r, $cm) { return isset($cm[$k]) ? ($r[$cm[$k]] ?? null) : null; };
                $where = $sn . ' row ' . $rn . ': ';
                /* a row with nothing typed in it (only the automatic Liters formula) is not data */
                $typed = false;
                foreach (array_keys($cm) as $k) { if (trim((string)$cell($k)) !== '') { $typed = true; break; } }
                if (!$typed) { continue; }
                if (tmr_imp_is_example($cell('date'))) { continue; }
                $date = tmr_imp_date($cell('date'));
                if ($date === null) { $errors[] = $where . 'Date is missing or not a valid date.'; continue; }
                $time = tmr_imp_time($cell('time'));
                if ($time === false) { $errors[] = $where . 'Time must look like 14:30.'; continue; }
                $bad = '';
                $nums = [];
                foreach (['tank' => 'Tank', 'mm' => 'Dip (mm)', 'temp' => 'Temp (C)', 'density' => 'Density', 'vcf' => 'VCF', 'water' => 'Water (L)', 'line' => 'Line Fill (L)', 'ref' => 'Ref Height (mm)'] as $k => $lbl) {
                    [$val, $ok] = tmr_imp_num($cell($k));
                    if (!$ok) { $bad = $lbl . ' must be a number.'; break; }
                    $nums[$k] = $val;
                }
                if ($bad !== '') { $errors[] = $where . $bad; continue; }
                if ($nums['density'] !== null && $nums['density'] > 100) { $nums['density'] = $nums['density'] / 1000; }   /* 835 kg/m3 -> 0.835 */
                $duty = tmr_imp_txt($cell('duty'));
                $tank = $nums['tank'] === null ? 0 : (int)$nums['tank'];
                $e = ['type' => 'sounding', 'tank' => $tank, 'date' => $date, 'time' => $time, 'mm' => $nums['mm'], 'temp' => $nums['temp'], 'density' => $nums['density'],
                      'vcf' => $nums['vcf'], 'refMeasured' => $nums['ref'], 'water' => $nums['water'], 'pipeline' => $nums['line'], 'onDuty' => $duty];
                $e['id'] = tmr_imp_id(['s', $date, $time, $tank, $nums['mm'], $nums['temp'], $nums['density'], $nums['water'], $nums['line']]);
                $items[] = ['sheet' => $sn, 'row' => $rn, 'kind' => 'sounding', 'date' => $date, 'time' => $time, 'entries' => [$e]];
            }
        }
    }

    /* ---- Movements ---- */
    [$mn, $mrows] = $find('Movements');
    if ($mrows !== null && $mrows) {
        ksort($mrows); $hdrRn = array_key_first($mrows); $hdr = $mrows[$hdrRn]; unset($mrows[$hdrRn]);
        $al = ['date' => ['date'], 'time' => ['time'], 'type' => ['type', 'entrytype', 'movement'], 'tank' => ['tank', 'fromtank', 'tankno'], 'to' => ['totank'],
               'volume' => ['volumel', 'volume', 'qty'], 'temp' => ['tempc', 'temp', 'temperature', 'temperaturec'], 'density' => ['density'], 'vcf' => ['vcf'],
               'label' => ['remarks', 'remark', 'label', 'particulars'], 'duty' => ['onduty', 'inventoryonduty', 'takenby', 'duty'],
               'vessel' => ['vessel'], 'voyage' => ['voyageno', 'voyage'], 'supplier' => ['supplier'], 'etrd' => ['etrdbir', 'etrd'], 'wcBir' => ['wcbir'],
               'drBir' => ['drbir'], 'rr' => ['rrno', 'rr'], 'qtyBefore' => ['qtybeforel', 'qtybefore', 'qtybeforedischarge'], 'qtyRemain' => ['qtyremainl', 'qtyremain']];
        $cm = tmr_imp_colmap($hdr, $al);
        $need = ['date' => 'Date', 'type' => 'Type', 'tank' => 'Tank', 'volume' => 'Volume (L)', 'temp' => 'Temp (C)', 'density' => 'Density'];
        $missing = [];
        foreach ($need as $k => $lbl) { if (!isset($cm[$k])) { $missing[] = $lbl; } }
        if ($missing) { $errors[] = 'Sheet "' . $mn . '": missing column(s): ' . implode(', ', $missing) . '.'; }
        else {
            $types = ['receipt' => 'receipt', 'transfer' => 'transfer', 'pigin' => 'pig_in', 'pigout' => 'pig_out', 'otherin' => 'other_in', 'otherout' => 'other_out'];
            foreach ($mrows as $rn => $r) {
                $cell = function (string $k) use ($r, $cm) { return isset($cm[$k]) ? ($r[$cm[$k]] ?? null) : null; };
                $where = $mn . ' row ' . $rn . ': ';
                /* only the automatic VCF formula = not data */
                $typed = false;
                foreach (array_keys($cm) as $k) { if (trim((string)$cell($k)) !== '') { $typed = true; break; } }
                if (!$typed) { continue; }
                if (tmr_imp_is_example($cell('date'))) { continue; }
                $date = tmr_imp_date($cell('date'));
                if ($date === null) { $errors[] = $where . 'Date is missing or not a valid date.'; continue; }
                $time = tmr_imp_time($cell('time'));
                if ($time === false) { $errors[] = $where . 'Time must look like 14:30.'; continue; }
                $tk = tmr_imp_norm(tmr_imp_txt($cell('type')));
                if (!isset($types[$tk])) { $errors[] = $where . 'Type must be RECEIPT, TRANSFER, PIG IN, PIG OUT, OTHER IN or OTHER OUT.'; continue; }
                $type = $types[$tk];
                $bad = ''; $nums = [];
                foreach (['tank' => 'Tank', 'to' => 'To Tank', 'volume' => 'Volume (L)', 'temp' => 'Temp (C)', 'density' => 'Density', 'vcf' => 'VCF', 'qtyBefore' => 'Qty Before (L)', 'qtyRemain' => 'Qty Remain (L)'] as $k => $lbl) {
                    [$val, $ok] = tmr_imp_num($cell($k));
                    if (!$ok) { $bad = $lbl . ' must be a number.'; break; }
                    $nums[$k] = $val;
                }
                if ($bad !== '') { $errors[] = $where . $bad; continue; }
                if ($nums['density'] !== null && $nums['density'] > 100) { $nums['density'] = $nums['density'] / 1000; }
                $tank = $nums['tank'] === null ? 0 : (int)$nums['tank'];
                $to = $nums['to'] === null ? 0 : (int)$nums['to'];
                $base = ['date' => $date, 'time' => $time, 'volume' => $nums['volume'], 'temp' => $nums['temp'], 'density' => $nums['density'], 'vcf' => $nums['vcf'],
                         'label' => tmr_imp_txt($cell('label')), 'onDuty' => tmr_imp_txt($cell('duty'))];
                $idParts = ['m', $type, $date, $time, $tank, $to, $nums['volume'], $nums['temp'], $nums['density'], tmr_imp_txt($cell('rr')), tmr_imp_txt($cell('vessel'))];
                if ($type === 'transfer') {
                    if ($to <= 0) { $errors[] = $where . 'A TRANSFER needs the To Tank.'; continue; }
                    $id = tmr_imp_id($idParts);
                    $out = ['type' => 'transfer_out', 'tank' => $tank, 'pair' => $to, 'id' => $id . '-o'] + $base;
                    $in  = ['type' => 'transfer_in',  'tank' => $to,   'pair' => $tank, 'id' => $id . '-i'] + $base;
                    $items[] = ['sheet' => $mn, 'row' => $rn, 'kind' => 'transfer', 'date' => $date, 'time' => $time, 'entries' => [$out, $in]];
                    continue;
                }
                $e = ['type' => $type, 'tank' => $tank, 'id' => tmr_imp_id($idParts)] + $base;
                if ($type === 'receipt') {
                    $e += ['vessel' => tmr_imp_txt($cell('vessel')), 'voyage' => tmr_imp_txt($cell('voyage')), 'supplier' => tmr_imp_txt($cell('supplier')),
                           'etrd' => tmr_imp_txt($cell('etrd')), 'wcBir' => tmr_imp_txt($cell('wcBir')), 'drBir' => tmr_imp_txt($cell('drBir')), 'rr' => tmr_imp_txt($cell('rr')),
                           'qtyBefore' => $nums['qtyBefore'], 'qtyRemain' => $nums['qtyRemain']];
                }
                $items[] = ['sheet' => $mn, 'row' => $rn, 'kind' => 'move', 'date' => $date, 'time' => $time, 'entries' => [$e]];
            }
        }
    }
    if ($sn === null && $mn === null) { $errors[] = 'The workbook has no "Soundings" or "Movements" sheet. Use the TMR import template.'; }
    return $items;
}

/* ---------------------------------------------------------------------------------------------
   RUN: parse -> check every row with the TMR's own checks -> save oldest first
   Result: status = success (green) | nochange (yellow) | error (red), a title, a message and a list of specific details.
   --------------------------------------------------------------------------------------------- */
function tmr_imp_saved_ids(array $ids): array {
    $have = []; $db = pafuel_db();
    foreach (array_chunk($ids, 400) as $chunk) {
        $q = $db->prepare('SELECT ext_key FROM tmr_event WHERE ext_key IN (' . implode(',', array_fill(0, count($chunk), '?')) . ')');
        $q->execute($chunk);
        foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $k) { $have[$k] = true; }
    }
    return $have;
}

function tmr_import_run(string $path, string $user): array {
    @set_time_limit(300);
    $errors = [];
    $sheets = tmr_xlsx_read($path);
    $items = tmr_imp_parse($sheets, $errors);
    if (!$errors && !$items) {
        return ['ok' => true, 'status' => 'nochange', 'processed' => 0, 'title' => 'No changes made',
                'msg' => 'The file has no data rows to import.',
                'details' => ['Fill the Soundings and / or Movements sheet starting under the gray example rows (the example rows are skipped).', 'Make sure the sheet names were not changed.']];
    }

    /* check every row exactly like the TMR screen does (nothing is saved yet) */
    if (!$errors) {
        $tanks = [];
        foreach (tmr2_apply_tank_store(tmr2_tanks()) as $t) { $tanks[$t['no']] = $t; }
        $cal = tmr2_cal();
        foreach ($items as $it) {
            $where = $it['sheet'] . ' row ' . $it['row'] . ': ';
            if ($it['kind'] === 'sounding') {
                [, $err] = tmr2_clean_sounding($it['entries'][0], $tanks, $cal);
                if ($err !== '') { $errors[] = $where . $err; }
            } elseif ($it['kind'] === 'transfer') {
                [$o, $e1] = tmr2_clean_movement($it['entries'][0], $tanks);
                [$i, $e2] = tmr2_clean_movement($it['entries'][1], $tanks);
                if ($e1 !== '') { $errors[] = $where . $e1; }
                elseif ($e2 !== '') { $errors[] = $where . $e2; }
                elseif ($o['tank'] === $i['tank']) { $errors[] = $where . 'Pick a different destination tank.'; }
                elseif ($tanks[$o['tank']]['product'] !== $tanks[$i['tank']]['product']) { $errors[] = $where . 'A transfer must stay within the same product (' . $tanks[$o['tank']]['product'] . ' to ' . $tanks[$i['tank']]['product'] . ').'; }
            } else {
                [, $err] = tmr2_clean_movement($it['entries'][0], $tanks);
                if ($err !== '') { $errors[] = $where . $err; }
            }
        }
    }
    if ($errors) {
        $n = count($errors);
        return ['ok' => false, 'status' => 'error', 'title' => 'Import failed - nothing was saved',
                'error' => $n . ' problem' . ($n === 1 ? '' : 's') . ' found in the file. Fix them and upload again.',
                'errors' => array_slice($errors, 0, 40), 'more' => max(0, $n - 40)];
    }

    /* rows already saved by an earlier upload are skipped */
    $allIds = [];
    foreach ($items as $it) { foreach ($it['entries'] as $e) { $allIds[] = $e['id']; } }
    $have = tmr_imp_saved_ids($allIds);
    $todo = []; $skipped = [];
    foreach ($items as $it) {
        $isNew = false;
        foreach ($it['entries'] as $e) { if (!isset($have[$e['id']])) { $isNew = true; } }
        if ($isNew) { $todo[] = $it; } else { $skipped[$it['sheet']] = ($skipped[$it['sheet']] ?? 0) + 1; }
    }
    $skipTotal = array_sum($skipped);
    if (!$todo) {
        $d = [];
        foreach ($skipped as $sh => $c) { $d[] = $sh . ': ' . $c . ' row(s) are already saved in the TMR (same date, tank and values).'; }
        $d[] = 'To add new entries, put them in new rows with different values or dates.';
        return ['ok' => true, 'status' => 'nochange', 'processed' => 0, 'skipped' => $skipTotal, 'title' => 'No changes made',
                'msg' => 'Every row in this file was already imported before, so nothing was added.', 'details' => $d];
    }

    /* oldest first; on the same day soundings go first, then by time, then by file order */
    foreach ($todo as $k => $it) { $todo[$k]['_k'] = $k; }
    usort($todo, function ($a, $b) {
        $ka = [$a['date'], $a['kind'] === 'sounding' ? 0 : 1, $a['time'] === '' ? '00:00' : $a['time'], $a['_k']];
        $kb = [$b['date'], $b['kind'] === 'sounding' ? 0 : 1, $b['time'] === '' ? '00:00' : $b['time'], $b['_k']];
        return $ka <=> $kb;
    });

    $done = 0; $warns = []; $per = [];
    foreach ($todo as $it) {
        $r = tmr2_add_entries($it['entries'], $user);
        if (empty($r['ok'])) {
            return ['ok' => false, 'status' => 'error', 'partial' => true, 'processed' => $done,
                    'title' => $done > 0 ? 'Import stopped - some rows were saved' : 'Import failed - nothing was saved',
                    'error' => 'Stopped at ' . $it['sheet'] . ' row ' . $it['row'] . ': ' . (string)($r['error'] ?? 'could not be saved.'),
                    'errors' => $done > 0 ? [$done . ' row(s) were saved before the problem.', 'Fix the file and upload it again: rows already saved are skipped automatically.'] : ['Fix the row and upload the file again.']];
        }
        $done++; $per[$it['sheet']] = ($per[$it['sheet']] ?? 0) + 1;
        if (!empty($r['warn'])) { $warns[$r['warn']] = true; }
    }
    $d = [];
    foreach ($per as $sh => $c) { $d[] = $sh . ': ' . $c . ' row(s) imported.'; }
    if ($skipTotal) { $d[] = $skipTotal . ' row(s) were already saved and skipped.'; }
    return ['ok' => true, 'status' => 'success', 'processed' => $done, 'skipped' => $skipTotal, 'title' => 'Import successful',
            'msg' => $done . ' row(s) imported into the TMR.', 'details' => $d, 'warn' => implode(' ', array_keys($warns))];
}