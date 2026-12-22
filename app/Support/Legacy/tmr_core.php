<?php
/* =========================================================================
   PA FUEL 118 - TMR core (NEW normalized tables)
   Step 3: calculation helpers + the read side (tmr2_boot).
   Step 4: the ledger (book, actual, gain/loss) in PHP + saving a sounding. The first sounding of a tank becomes its opening balance.
   Step 5: tank movements: vessel receipt, tank-to-tank transfer (both legs share one tmr_transfer row), pigging / other in and out.
   Step 6: one month at a time (a new month starts with the first sounding dated in it and carries every tank's closing book forward
           as its opening balance), remarks and daily thruput (tmr2_set_note).
   Step 7a: Fuel Tank Loading Planner -> TMR: loading ticket sales (tmr2_record_ticket / tmr2_void_ticket) and a changed Current Volume in the
           planner (tmr2_planner_adjust, logged as PLANNER ADJUSTMENT). The planner's Safe Fill is shown in the TMR too.
   Step 7b: TMR -> Fuel Tank Loading Planner: after a sounding, receipt, transfer, pigging/other, ticket sale or ticket delete, the planner's
           Current Volume of every tank the TMR has started becomes the TMR book (tmr2_sync_planner).
   Start: tmr2_start_from_planner gives every tank that has no entry yet an opening balance equal to its Current Volume in the planner.
   Tables read: tmr_product, tmr_tank, tmr_tank_zone, tmr_calibration, tmr_event (+ tmr_sounding,
   tmr_receipt, tmr_sale, tmr_transfer), tmr_tank_remark, tmr_period_product.
   The old library (tmr_lib.php, tmr_old_* tables) is NOT used here. Loading tickets still call it until the sales step.
   All functions are prefixed tmr2_ so both libraries can live side by side.
   Loaded by TmrController after common_lib + tank_store.
   ========================================================================= */

require_once __DIR__ . '/tmr_files.php';      /* vessel receipt attachments (files on disk, path in tmr_event_files) */

const TMR2_GL_LIMIT_PCT = 0.2;

/* ---------------------------------------------------------------------------------------------
   MATH (same rules as the Excel TMR and tmr.js)
   --------------------------------------------------------------------------------------------- */

/* Table 54B volume correction factor: same constants, same rounding as the T54B sheets of the TMR. */
function tmr2_vcf(float $density, float $tempC): float {
    $bands = [[500, 346.4228, 0.4388, 0], [770.9, 346.4228, 0.4388, 0], [771, 2680.3206, -0.00336312, 1], [786.9, 2680.3206, -0.00336312, 1],
              [787, 594.5418, 0, 0], [838.4, 594.5418, 0, 0], [838.5, 186.9696, 0.4862, 0], [1075, 186.9696, 0.4862, 0]];
    $H = round($density / 2 * 1000) * 2;                 /* density rounded to the nearest 2 kg/m3 */
    $C = floor($tempC * 4 + 0.5) / 4 - 15;               /* temperature rounded to 0.25 C, minus 15 */
    $row = $bands[0];
    foreach ($bands as $b) { if ($b[0] <= $H) { $row = $b; } }
    $R = $row[3] ? $row[1] / ($H * $H) + $row[2] : $row[1] / ($H * $H) + $row[2] / $H;
    return round(exp(-$R * $C * (1 + 0.8 * $R * $C)), 4);
}

/* Dip (mm) -> litres (AIR): straight-line interpolation between the 10 mm rows of the calibration table.
   $cal = list of litres, index = dip / 10. */
function tmr2_volume_from_dip(array $cal, float $mm, ?int $tankNo = null): float {
    $n = count($cal);
    if ($n === 0) { return 0.0; }
    if (!($mm > 0)) { return 0.0; }                  /* 0 mm = an empty tank, counted as 0 L (as on the inventory sheet) */
    $i = (int)floor($mm / 10);
    if ($i >= $n - 1) { return (float)$cal[$n - 1]; }
    /* The certificate's "Average Liters per mm" box (what the inventory sheet uses): the row below + the table amount for the extra mm. */
    $extra = $mm - 10 * $i;
    if ($tankNo !== null && $extra > 0 && abs($extra - round($extra)) < 1e-9) {
        $pm = tmr2_permm()[$tankNo] ?? null;
        if ($pm && isset($pm[(int)round($extra)])) { return (float)($cal[$i] + $pm[(int)round($extra)]); }
    }
    return $cal[$i] + ($cal[$i + 1] - $cal[$i]) * $extra / 10;
}

/* [tank no => [1..9 extra mm => litres]] from tmr_calibration_permm. A tank with no rows keeps straight-line interpolation. */
function tmr2_permm(): array {
    static $out = null;
    if ($out !== null) { return $out; }
    $out = [];
    try {
        foreach (pafuel_db()->query('SELECT tank_no, extra_mm, litres FROM tmr_calibration_permm ORDER BY tank_no, extra_mm')->fetchAll(PDO::FETCH_NUM) as $r) { $out[(int)$r[0]][(int)$r[1]] = (int)$r[2]; }
    } catch (Throwable $e) { error_log('PA FUEL TMR permm: ' . $e->getMessage()); }
    return $out;
}

/* ---------------------------------------------------------------------------------------------
   READ SIDE: builds the same JSON the interface (tmr.js) already expects
   --------------------------------------------------------------------------------------------- */

/* Tank list: one entry per active tank, same keys as the old tank meta. */
function tmr2_tanks(): array {
    $db = pafuel_db();
    $zones = [];
    foreach ($db->query("SELECT tank_no, from_mm, to_mm, label FROM tmr_tank_zone ORDER BY tank_no, from_mm")->fetchAll(PDO::FETCH_ASSOC) as $z) {
        $zones[(int)$z['tank_no']][] = [(int)$z['from_mm'], (int)$z['to_mm'], (string)$z['label']];
    }
    $tanks = [];
    $sql = "SELECT t.tank_no, t.capacity_l, t.safe_fill_l, t.default_density, t.ref_height_mm, t.line_fill_l, t.hatch, t.roof_type, p.code
              FROM tmr_tank t JOIN tmr_product p ON p.product_id = t.product_id
             WHERE t.is_active = 1 ORDER BY t.tank_no";
    foreach ($db->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $no = (int)$r['tank_no'];
        $t = [
            'no' => $no, 'product' => (string)$r['code'], 'label' => (string)$r['code'], 'cert' => null, 'strapped' => null,
            'safeFill' => (int)$r['safe_fill_l'], 'capacity' => (int)$r['capacity_l'], 'density' => (float)$r['default_density'],
            'refCalib' => $r['ref_height_mm'] === null ? null : (int)$r['ref_height_mm'],
            'hatch' => (string)($r['hatch'] ?? ''), 'roof' => $r['roof_type'] === null ? 'Not stated' : (string)$r['roof_type'],
            'pipeline' => 0, 'lineFill' => (int)$r['line_fill_l'],
        ];
        if (!empty($zones[$no])) { $t['zones'] = $zones[$no]; }
        $tanks[] = $t;
    }
    return $tanks;
}

/* Calibration tables: tank no => list of litres (index = dip / 10). Stops with a clear message if a table has a gap. */
function tmr2_cal(): array {
    $cal = [];
    $st = pafuel_db()->query("SELECT tank_no, dip_mm, litres FROM tmr_calibration ORDER BY tank_no, dip_mm");
    while ($r = $st->fetch(PDO::FETCH_NUM)) {
        $no = (int)$r[0]; $dip = (int)$r[1];
        $have = isset($cal[$no]) ? count($cal[$no]) : 0;
        if ($dip !== $have * 10) { throw new RuntimeException('Calibration table of tank ' . $no . ' has a gap at ' . ($have * 10) . ' mm.'); }
        $cal[$no][] = (int)$r[2];
    }
    return $cal;
}

/* Every TMR entry that is not voided, in the old JSON shape (null fields are left out). */
function tmr2_events(?string $month = null): array {
    $sql = "SELECT e.event_id, e.tank_no, e.event_date, e.event_time, e.seq_no, e.type_code, e.temp_c, e.density, e.vcf, e.volume_l,
                   e.particulars, e.on_duty, e.open_vol_l, e.close_vol_l, e.ext_key,
                   s.dip_mm, s.ref_height_mm AS s_ref, s.water_l, s.line_fill_l AS s_line,
                   r.vessel, r.voyage_no, r.supplier, r.etrd_bir, r.wc_bir, r.dr_bir, r.rr_no, r.qty_before_l, r.qty_remain_l, r.qty_discharge_l,
                   k.ticket_no, k.customer_name, k.plate_no, k.driver, k.authority_no, k.blend_role, k.is_provisional,
                   tr.from_tank_no, tr.to_tank_no
              FROM tmr_event e
              LEFT JOIN tmr_sounding s ON s.event_id = e.event_id
              LEFT JOIN tmr_receipt  r ON r.event_id = e.event_id
              LEFT JOIN tmr_sale     k ON k.event_id = e.event_id
              LEFT JOIN tmr_transfer tr ON tr.transfer_id = e.transfer_id
             WHERE e.voided_at IS NULL
             ORDER BY e.event_id";
    if ($month !== null) {                                  /* only that month's rows (month = first day, YYYY-MM-01) */
        $sql = str_replace('WHERE e.voided_at IS NULL', 'WHERE e.voided_at IS NULL AND e.event_date >= ? AND e.event_date <= LAST_DAY(?)', $sql);
    }
    $st = pafuel_db()->prepare($sql);
    $st->execute($month !== null ? [$month, $month] : []);
    $events = [];
    $allRows = $st->fetchAll(PDO::FETCH_ASSOC);
    $fileMap = tmr_files_map(array_column(array_filter($allRows, function ($x) { return (string)$x['type_code'] === 'receipt'; }), 'event_id'));
    foreach ($allRows as $r) {
        $type = (string)$r['type_code'];
        $e = [
            'id' => ($r['ext_key'] !== null && $r['ext_key'] !== '') ? (string)$r['ext_key'] : 'e' . $r['event_id'],
            'type' => $type, 'tank' => (int)$r['tank_no'], 'date' => (string)$r['event_date'],
            'time' => $r['event_time'] !== null ? substr((string)$r['event_time'], 0, 5) : '',
        ];
        if ($r['seq_no'] !== null) { $e['seq'] = (int)$r['seq_no']; }
        foreach ([['temp_c', 'temp'], ['density', 'density'], ['vcf', 'vcf'], ['volume_l', 'volume'], ['open_vol_l', 'openVol'], ['close_vol_l', 'closeVol']] as $m) {
            if ($r[$m[0]] !== null) { $e[$m[1]] = (float)$r[$m[0]]; }
        }
        if ($r['particulars'] !== null) { $e['label'] = (string)$r['particulars']; }
        if ($r['on_duty'] !== null) { $e['onDuty'] = (string)$r['on_duty']; }
        if ($type === 'sounding') {
            $e['mm'] = (int)$r['dip_mm'];
            if ($r['s_ref'] !== null) { $e['refMeasured'] = (int)$r['s_ref']; }
            $e['water'] = (float)$r['water_l'];
            $e['pipeline'] = (int)$r['s_line'];
        }
        foreach ([['vessel', 'vessel'], ['voyage_no', 'voyage'], ['supplier', 'supplier'], ['etrd_bir', 'etrd'], ['wc_bir', 'wcBir'], ['dr_bir', 'drBir'], ['rr_no', 'rr']] as $m) {
            if ($r[$m[0]] !== null && $r[$m[0]] !== '') { $e[$m[1]] = (string)$r[$m[0]]; }
        }
        foreach ([['qty_before_l', 'qtyBefore'], ['qty_remain_l', 'qtyRemain'], ['qty_discharge_l', 'qtyDischarge']] as $m) {
            if ($r[$m[0]] !== null) { $e[$m[1]] = (float)$r[$m[0]]; }
        }
        if ($type === 'sale') {
            $e['source'] = $r['ticket_no'] !== null ? 'ticket' : 'manual';
            if ($r['ticket_no'] !== null) { $e['ticket'] = (int)$r['ticket_no']; }
            foreach ([['customer_name', 'customer'], ['plate_no', 'plate'], ['driver', 'driver'], ['authority_no', 'authority'], ['blend_role', 'role']] as $m) {
                if ($r[$m[0]] !== null && $r[$m[0]] !== '') { $e[$m[1]] = (string)$r[$m[0]]; }
            }
            $e['provisional'] = (int)$r['is_provisional'] === 1;
        }
        if ($r['from_tank_no'] !== null || $r['to_tank_no'] !== null) {          /* transfer legs: "pair" = the tank on the other side */
            $other = $type === 'transfer_out' ? $r['to_tank_no'] : $r['from_tank_no'];
            if ($other !== null) { $e['pair'] = (int)$other; }
        }
        if ($type === 'receipt' && !empty($fileMap[(int)$r['event_id']])) { $e['files'] = $fileMap[(int)$r['event_id']]; }
        $events[] = $e;
    }
    return $events;
}

/* The month being worked on (first day, YYYY-MM-01) = the month of the latest entry of any kind, or null when there are no entries yet. */
function tmr2_current_month(): ?string {
    $r = pafuel_db()->query("SELECT MAX(event_date) AS d FROM tmr_event WHERE voided_at IS NULL")->fetch(PDO::FETCH_ASSOC);
    return ($r && $r['d'] !== null) ? tmr2_month_start((string)$r['d']) : null;
}

/* '2026-11-17' -> '2026-11-01' */
function tmr2_month_start(string $date): string { return substr($date, 0, 7) . '-01'; }

/* '2026-11-01' -> 'NOVEMBER 2026' */
function tmr2_month_label(string $monthStart): string {
    $months = ['JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE', 'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER'];
    return $months[(int)substr($monthStart, 5, 2) - 1] . ' ' . substr($monthStart, 0, 4);
}

/* Daily G/L tab: Status (key = tt:TANK, a tank tag) and Remarks (key = dr:DATE:TANK). The table is created on first use. */
function tmr2_daily_note_table(PDO $db): void {
    $db->exec('CREATE TABLE IF NOT EXISTS tmr_daily_note (note_key VARCHAR(80) PRIMARY KEY, note_value VARCHAR(255) NOT NULL, updated_by VARCHAR(60) NOT NULL, updated_at DATETIME NOT NULL)');
}

/* Remarks (key = tank no) and daily thruput (key = thru:PRODUCT) for the report month. */
function tmr2_notes(string $reportDate): array {
    $db = pafuel_db();
    $month = substr($reportDate, 0, 7) . '-01';
    $notes = [];
    $st = $db->prepare("SELECT tank_no, remark FROM tmr_tank_remark WHERE period_month = ?");
    $st->execute([$month]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $notes[(string)(int)$r['tank_no']] = (string)$r['remark']; }
    $st = $db->prepare("SELECT p.code, pp.daily_thruput_l FROM tmr_period_product pp JOIN tmr_product p ON p.product_id = pp.product_id WHERE pp.period_month = ?");
    $st->execute([$month]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $notes['thru:' . $r['code']] = (string)(int)$r['daily_thruput_l']; }
    tmr2_daily_note_table($db);
    $st = $db->prepare("SELECT note_key, note_value FROM tmr_daily_note WHERE note_key LIKE 'tt:%' OR note_key LIKE 'fc:%' OR note_key LIKE ?");
    $st->execute(['dr:' . substr($reportDate, 0, 7) . '-%']);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $notes[$r['note_key']] = (string)$r['note_value']; }
    return $notes;
}

/* Capacity and Safe Fill must match the Fuel Tank Loading Planner: take them from tank_store.php when that tank exists there (same rule as before),
   and add the phase (1 / 2 as in Fuel Tank Loading; null = in neither phase, shown under All tanks only). */
function tmr2_apply_tank_store(array $tanks): array {
    $cap = []; $phase = []; $safe = [];
    try {
        require_once __DIR__ . '/tank_store.php';
        $pl = tks_load()['tanks'];
        foreach (tks_tanks() as $k => $t) { $cap[(int)$t['tank']] = (int)$t['capacity']; $phase[(int)$t['tank']] = (int)($t['phase'] ?? 2); $safe[(int)$t['tank']] = (int)($pl[$k]['safe'] ?? 0); }
    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } /* keep the capacity stored with the tank */ }
    foreach ($tanks as &$t) {
        if (isset($cap[$t['no']]) && $cap[$t['no']] > 0) { $t['capacity'] = $cap[$t['no']]; }
        if (($safe[$t['no']] ?? 0) > 0) { $t['safeFill'] = $safe[$t['no']]; }      /* Safe Fill is typed in the planner; the TMR shows the same number */
        $t['phase'] = $phase[$t['no']] ?? null;
    }
    unset($t);
    return $tanks;
}

/* Fills the Log columns of ticket sales from their source records, at read time (so older sales are filled too, no new columns):
   Customer = the ticket's Hauling Company, Gantry = Gantry / Bay, Authority + S.O. = the Authority of the ticket, DR = lt_docs.
   A lookup that fails leaves the column blank; it never stops the TMR page. */
function tmr2_add_ticket_details(array $events): array {
    $nos = [];
    foreach ($events as $e) { if (!empty($e['ticket'])) { $nos[(int)$e['ticket']] = (int)$e['ticket']; } }
    if (!$nos) { return $events; }
    $rows = function (string $sql, array $args): array {
        try { $st = pafuel_db()->prepare($sql); $st->execute(array_values($args)); return $st->fetchAll(PDO::FETCH_ASSOC); }
        catch (Throwable $e) { error_log('PA FUEL TMR ticket details: ' . $e->getMessage()); return []; }
    };
    $marks = function (array $a): string { return implode(',', array_fill(0, count($a), '?')); };

    $tickets = []; $authIds = [];
    foreach ($rows('SELECT ticket_no, data_json FROM loading_tickets WHERE ticket_no IN (' . $marks($nos) . ')', $nos) as $r) {
        $t = json_decode((string)$r['data_json'], true);
        if (!is_array($t)) { continue; }
        $tickets[(int)$r['ticket_no']] = $t;
        if (!empty($t['authority_id'])) { $authIds[(string)$t['authority_id']] = (string)$t['authority_id']; }
    }
    $auths = [];
    if ($authIds) {
        foreach ($rows('SELECT request_id, data_json FROM authority_requests WHERE request_id IN (' . $marks($authIds) . ')', $authIds) as $r) {
            $a = json_decode((string)$r['data_json'], true);
            if (is_array($a)) { $auths[(string)$r['request_id']] = $a; }
        }
    }
    $drs = [];                                                   /* ticket no => company index => DR number */
    foreach ($rows("SELECT ticket_no, co_idx, dr_no FROM lt_docs WHERE doc_type = 'DR' AND ticket_no IN (" . $marks($nos) . ') ORDER BY co_idx', $nos) as $r) {
        $drs[(int)$r['ticket_no']][(int)$r['co_idx']] = (int)$r['dr_no'];
    }
    /* Top ups linked to these tickets, split onto the tanks the same way the ticket blended that compartment.
       Display only (a truck shortage): it never changes a tank balance, the totals or GL %. */
    $short = [];                                                 /* ticket no => tank no => liters */
    foreach ($rows('SELECT e.ticket_no, i.comp_no, SUM(i.volume) v FROM truck_topup_entries e JOIN truck_topup_items i ON i.entry_id = e.id WHERE e.ticket_no IN (' . $marks($nos) . ') GROUP BY e.ticket_no, i.comp_no', $nos) as $r) {
        $no = (int)$r['ticket_no']; $v = (int)$r['v'];
        $comp = null;
        foreach ((array)($tickets[$no]['blend']['comps'] ?? []) as $c) { if ((int)($c['comp'] ?? 0) === (int)$r['comp_no']) { $comp = $c; break; } }
        if (!$comp || (int)($comp['load'] ?? 0) < 1) { continue; }
        foreach ((array)($tickets[$no]['blend']['lines'] ?? []) as $ln) {
            if (($ln['product'] ?? '') !== $comp['product']) { continue; }
            $src = (int)round($v * (int)$comp['source_qty'] / (int)$comp['load']);
            $main = (int)$ln['product_tank'];
            $short[$no][$main] = ($short[$no][$main] ?? 0) + $v - $src;
            $total = array_sum(array_column((array)($ln['sources'] ?? []), 'qty'));
            $left = $src;
            foreach (array_values((array)($ln['sources'] ?? [])) as $k => $s) {
                $part = $k === count($ln['sources']) - 1 || $total < 1 ? $left : (int)round($src * (int)$s['qty'] / $total);
                $short[$no][(int)$s['tank']] = ($short[$no][(int)$s['tank']] ?? 0) + $part;
                $left -= $part;
            }
        }
    }
    $names = ['R95' => 'PREMIUM R95', 'R91' => 'UNLEADED R91', 'ADO' => 'DIESEL'];

    foreach ($events as &$e) {
        $no = (int)($e['ticket'] ?? 0);
        if (!isset($tickets[$no])) { continue; }
        $t = $tickets[$no];

        /* which products this tank gave on this ticket (as the product tank, or as the Ethanol / CME source) */
        $codes = [];
        foreach ((array)($t['blend']['lines'] ?? []) as $ln) {
            $used = [(int)($ln['product_tank'] ?? 0)];
            foreach ((array)($ln['sources'] ?? []) as $s) { $used[] = (int)($s['tank'] ?? 0); }
            if (in_array((int)$e['tank'], $used, true)) { $codes[(string)$ln['product']] = (string)$ln['product']; }
        }

        /* Control No., S.O. No. and company index: only for the companies that take those products */
        $ctl = []; $so = []; $cis = [];
        $req = $auths[(string)($t['authority_id'] ?? '')] ?? null;
        if ($req) {
            $cos = !empty($req['companies']) ? array_values((array)$req['companies']) : [$req];
            foreach ($cos as $ci => $co) {
                foreach ((array)($co['products'] ?? []) as $p) {
                    $code = (string)($p['code'] ?? '');
                    if ($code === '') { $n = strtoupper((string)($p['product'] ?? '')); $code = strpos($n, 'R95') !== false ? 'R95' : (strpos($n, 'R91') !== false ? 'R91' : 'ADO'); }   /* older requests */
                    if ((int)($p['volume'] ?? 0) < 1 || ($codes && !isset($codes[$code]))) { continue; }
                    $cis[$ci] = true;
                    $c = trim((string)($co['control_no'] ?? $req['control_no'] ?? ''));
                    if ($c !== '') { $ctl[$c] = $c; }
                    $s = trim((string)($p['so_no'] ?? ''));
                    if ($s !== '') { $so[$s] = $s; }
                }
            }
        }

        $customer = trim((string)($t['hauler'] ?? ''));
        if ($customer !== '') { $e['customer'] = $customer; }
        $gantry = trim((string)($t['gantry_bc'] ?? ''));
        if ($gantry !== '') { $e['gantry'] = $gantry; }
        $authority = $ctl ? implode(', ', $ctl) : trim((string)($t['authority_control_no'] ?? ''));
        if ($authority === '') { $authority = trim((string)($t['authority'] ?? '')); }
        if ($authority !== '') { $e['authority'] = $authority; }
        if ($so) { $e['so'] = implode(', ', $so); }
        $dr = $cis ? array_intersect_key($drs[$no] ?? [], $cis) : ($drs[$no] ?? []);
        if ($dr) { $e['dr'] = implode('/', $dr); }
        foreach ($codes as $code) { $e['products'][] = $names[$code] ?? $code; }
        if (!empty($short[$no][(int)$e['tank']])) { $e['topup'] = $short[$no][(int)$e['tank']]; }
    }
    unset($e);
    return $events;
}

/* Everything the TMR page needs. Same shape as the old tmr_boot(), so tmr.js does not change. */
function tmr2_boot(): array {
    $tanks = tmr2_tanks();
    if (!$tanks) { throw new RuntimeException('The TMR tank setup is empty. Run tmr_step2_tank_data.sql first.'); }
    $cal = tmr2_cal();
    foreach ($tanks as $t) {
        if (empty($cal[$t['no']])) { throw new RuntimeException('Tank ' . $t['no'] . ' has no calibration table.'); }
    }
    $tanks = tmr2_apply_tank_store($tanks);
    $today = date('Y-m-d');
    $events = tmr2_events(tmr2_current_month() ?? tmr2_month_start($today));      /* one month at a time, like one Excel workbook */
    $report = '';                                           /* report date = latest entry of the month, of any type (else today) */
    foreach ($events as $e) { if ($e['date'] > $report) { $report = $e['date']; } }
    if ($report === '') { $report = $today; }
    $months = ['JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE', 'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER'];
    $mm = (int)substr($report, 5, 2);
    $calOut = [];
    foreach ($cal as $no => $list) { $calOut[(string)$no] = $list; }
    return [
        'meta' => ['company' => 'PA FUEL 118', 'period' => $months[$mm - 1] . ' ' . substr($report, 0, 4), 'reportDate' => $report, 'today' => $today, 'glLimitPct' => TMR2_GL_LIMIT_PCT],
        'tanks' => $tanks, 'cal' => (object)$calOut, 'permm' => (object)tmr2_permm(), 'events' => tmr2_add_ticket_details($events), 'prevEvents' => tmr2_events(date('Y-m-01', strtotime(substr($report, 0, 7) . '-01 -1 month'))),   /* for Month vs last */
        'notes' => (object)tmr2_notes($report),
    ];
}


/* ---------------------------------------------------------------------------------------------
   STEP 4: LEDGER (PHP port of buildLedger in tmr.js, same rules as the Excel sheets)
   --------------------------------------------------------------------------------------------- */

const TMR2_TYPE_ORDER = ['opening' => 0, 'sounding' => 1, 'sale' => 2, 'transfer_out' => 2, 'pig_out' => 2, 'other_out' => 2,
                         'receipt' => 3, 'transfer_in' => 3, 'pig_in' => 3, 'other_in' => 3];
const TMR2_IN_TYPES  = ['receipt', 'transfer_in', 'pig_in', 'other_in'];
const TMR2_OUT_TYPES = ['sale', 'transfer_out', 'pig_out', 'other_out'];

/* Same-day order: date, Excel row (seq), time, opening < sounding < outgoing < incoming, then the order they were saved. */
function tmr2_sort_events(array $events): array {
    $rows = [];
    foreach (array_values($events) as $i => $e) { $rows[] = [$e, $i]; }
    usort($rows, function ($a, $b) {
        $x = $a[0]; $y = $b[0];
        return strcmp((string)$x['date'], (string)$y['date'])
            ?: (($x['seq'] ?? 1e9) <=> ($y['seq'] ?? 1e9))
            ?: strcmp((string)($x['time'] ?? ''), (string)($y['time'] ?? ''))
            ?: ((TMR2_TYPE_ORDER[$x['type']] ?? 9) <=> (TMR2_TYPE_ORDER[$y['type']] ?? 9))
            ?: ($a[1] <=> $b[1]);
    });
    return array_column($rows, 0);
}

/* Litres per mm around a dip level (local slope of the calibration table). */
function tmr2_slope_at(array $cal, float $mm): float {
    $n = count($cal);
    if ($n < 2) { return 0.0; }
    $i = min(max(0, (int)floor($mm / 10)), $n - 2);
    return ($cal[$i + 1] - $cal[$i]) / 10;
}

/* One tank's ledger. $tank = entry of tmr2_tanks(), $cal = that tank's calibration list, $events = tmr2_events() shape.
   Book rolls forward with every movement; every sounding compares the measured volume with the book, records the gain/loss,
   then restarts the book from the measured number (exactly what the Excel sheet does). */
function tmr2_ledger(array $tank, array $cal, array $events): array {
    $mine = [];
    foreach ($events as $e) { if ((int)$e['tank'] === (int)$tank['no']) { $mine[] = $e; } }
    $mine = tmr2_sort_events($mine);
    $book = ['air' => 0.0, 'c15' => 0.0];
    $rows = [];
    $sum = ['opening' => ['air' => 0.0, 'c15' => 0.0], 'received' => ['air' => 0.0, 'c15' => 0.0], 'dispatched' => ['air' => 0.0, 'c15' => 0.0],
            'glAir' => 0.0, 'gl15' => 0.0, 'soundings' => 0, 'lastSounding' => null, 'lastDeflection' => 0, 'lastMm' => null];
    foreach ($mine as $ev) {
        $f = isset($ev['vcf']) ? (float)$ev['vcf'] : (isset($ev['temp']) ? tmr2_vcf((float)($ev['density'] ?? $tank['density']), (float)$ev['temp']) : 1.0);
        $row = ['ev' => $ev, 'vcf' => $f];
        $type = $ev['type'];
        if ($type === 'opening') {
            $book = ['air' => (float)$ev['volume'], 'c15' => (float)$ev['volume'] * $f];
            $sum['opening'] = $book;
        } elseif (in_array($type, TMR2_OUT_TYPES, true)) {
            $v = (float)$ev['volume'];
            $row['disp'] = ['air' => $v, 'c15' => $v * $f];
            $book['air'] -= $v; $book['c15'] -= $v * $f;
            $sum['dispatched']['air'] += $v; $sum['dispatched']['c15'] += $v * $f;
        } elseif (in_array($type, TMR2_IN_TYPES, true)) {
            $v = (float)$ev['volume'];
            $row['rec'] = ['air' => $v, 'c15' => $v * $f];
            $book['air'] += $v; $book['c15'] += $v * $f;
            $sum['received']['air'] += $v; $sum['received']['c15'] += $v * $f;
        } elseif ($type === 'sounding') {
            $actualAir = tmr2_volume_from_dip($cal, (float)$ev['mm'], (int)$tank['no']) + (float)($ev['pipeline'] ?? $tank['pipeline'] ?? 0) - (float)($ev['water'] ?? 0);
            $row['actual'] = ['air' => $actualAir, 'c15' => $actualAir * $f];
            $row['book'] = $book;
            $row['gl'] = ['air' => $actualAir - $book['air'], 'c15' => $actualAir * $f - $book['c15']];
            $row['deflection'] = (isset($ev['refMeasured']) && $tank['refCalib'] !== null) ? $tank['refCalib'] - $ev['refMeasured'] : 0;
            $sum['glAir'] += $row['gl']['air']; $sum['gl15'] += $row['gl']['c15'];
            $sum['soundings']++; $sum['lastSounding'] = $ev['date']; $sum['lastDeflection'] = $row['deflection']; $sum['lastMm'] = $ev['mm'];
            $book = ['air' => $actualAir, 'c15' => $actualAir * $f];     /* the sheet restarts the book from the measured number */
        }
        if (!isset($row['book'])) { $row['book'] = $book; }
        $row['adjusted'] = $book;
        $rows[] = $row;
    }
    $handled = $sum['opening']['air'] + $sum['received']['air'];         /* the TMR SUMMARY sheet works in AIR litres */
    $deflEffect = abs($sum['lastDeflection']) * tmr2_slope_at($cal, (float)($sum['lastMm'] ?? 0));
    return ['tank' => $tank, 'rows' => $rows, 'end' => $book, 'summary' => array_merge($sum, [
        'gl15' => $sum['glAir'], 'gl15True' => $sum['gl15'], 'handled15' => $handled, 'deflEffect' => $deflEffect,
        'glAfterDeflection' => $sum['glAir'] + $deflEffect, 'glPct' => $handled ? ($sum['glAir'] / $handled) * 100 : 0,
        'inventory' => $book['air'], 'ullage' => $tank['capacity'] - $book['air'],
    ])];
}

/* ---------------------------------------------------------------------------------------------
   STEP 4: SAVING A SOUNDING
   --------------------------------------------------------------------------------------------- */

/* Check one sounding sent by the page, with the same rules the sounding form applies. Returns [entry, error]. */
function tmr2_clean_sounding(array $e, array $tanks, array $cal): array {
    $tank = (int)($e['tank'] ?? 0);
    if (!isset($tanks[$tank])) { return [null, 'Unknown tank.']; }
    $date = (string)($e['date'] ?? '');
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) { return [null, 'Invalid date.']; }
    $time = preg_match('/^\d{2}:\d{2}$/', (string)($e['time'] ?? '')) ? (string)$e['time'] : '';
    $num = function ($k) use ($e) { return (isset($e[$k]) && $e[$k] !== '' && is_numeric($e[$k]) && is_finite((float)$e[$k])) ? 0 + $e[$k] : null; };
    $mm = $num('mm');
    $maxDip = (count($cal[$tank]) - 1) * 10;
    if ($mm === null || $mm < 0) { return [null, 'Enter the dipstick reading (mm).']; }      /* 0 mm = an empty tank, which is a real reading */
    if ($mm > $maxDip) { return [null, 'The calibration table for Tank ' . $tank . ' stops at ' . number_format($maxDip) . ' mm. Check the reading.']; }
    $temp = $num('temp');
    if ($temp === null || $temp < -20 || $temp > 80) { return [null, 'Enter a valid temperature.']; }
    $density = $num('density');
    if ($density === null || $density < 0.5 || $density > 1.1) { return [null, 'Density should be between 0.500 and 1.100.']; }
    $vcf = $num('vcf');
    if ($vcf === null) { $vcf = tmr2_vcf((float)$density, (float)$temp); }      /* not typed: Table 54B */
    if ($vcf < 0.9 || $vcf > 1.1) { return [null, 'VCF should be between 0.9000 and 1.1000.']; }
    $ref = $num('refMeasured');
    $water = $num('water') ?? 0; $line = $num('pipeline') ?? 0;
    if ($water < 0 || $line < 0) { return [null, 'Water and line fill cannot be negative.']; }
    $duty = mb_strtoupper(trim((string)($e['onDuty'] ?? '')));
    $duty = mb_substr(preg_replace('/[\x00-\x1F]+/', ' ', $duty), 0, 40);
    if ($duty === '') { return [null, 'Enter who took the reading (Inventory on duty).']; }
    $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($e['id'] ?? ''));
    if ($id === '' || strlen($id) > 40) { $id = 'e-' . bin2hex(random_bytes(6)); }
    return [['id' => $id, 'tank' => $tank, 'date' => $date, 'time' => $time, 'mm' => (int)round($mm), 'temp' => (float)$temp, 'density' => (float)$density,
             'vcf' => (float)$vcf, 'ref' => $ref === null ? null : (int)round($ref), 'water' => (float)$water, 'line' => (int)round($line), 'duty' => $duty], ''];
}

/* Check one movement sent by the page (receipt, transfer leg, pigging, other). Returns [entry, error]. */
function tmr2_clean_movement(array $e, array $tanks): array {
    $type = (string)($e['type'] ?? '');
    if (!in_array($type, ['receipt', 'transfer_in', 'transfer_out', 'pig_in', 'pig_out', 'other_in', 'other_out'], true)) { return [null, 'Unknown entry type.']; }
    $tank = (int)($e['tank'] ?? 0);
    if (!isset($tanks[$tank])) { return [null, 'Unknown tank.']; }
    $date = (string)($e['date'] ?? '');
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) { return [null, 'Invalid date.']; }
    $time = preg_match('/^\d{2}:\d{2}$/', (string)($e['time'] ?? '')) ? (string)$e['time'] : '';
    $num = function ($k) use ($e) { return (isset($e[$k]) && $e[$k] !== '' && is_numeric($e[$k]) && is_finite((float)$e[$k])) ? 0 + $e[$k] : null; };
    $txt = function ($k, $max) use ($e) { $v = isset($e[$k]) && is_scalar($e[$k]) ? trim((string)$e[$k]) : ''; return $v === '' ? null : mb_substr(preg_replace('/[\x00-\x1F]+/', ' ', $v), 0, $max); };
    $volume = $num('volume');
    if ($volume === null || $volume <= 0) { return [null, 'Enter the volume.']; }
    $temp = $num('temp');
    if ($temp === null || $temp < -20 || $temp > 80) { return [null, 'Enter a valid temperature.']; }
    $density = $num('density');
    if ($density === null || $density < 0.5 || $density > 1.1) { return [null, 'Density should be between 0.500 and 1.100.']; }
    $vcf = $num('vcf');
    if ($vcf === null) { $vcf = tmr2_vcf((float)$density, (float)$temp); }
    if ($vcf < 0.9 || $vcf > 1.1) { return [null, 'VCF should be between 0.9000 and 1.1000.']; }
    $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($e['id'] ?? ''));
    if ($id === '' || strlen($id) > 40) { $id = 'e-' . bin2hex(random_bytes(6)); }
    $c = ['id' => $id, 'type' => $type, 'tank' => $tank, 'date' => $date, 'time' => $time, 'volume' => (float)$volume, 'temp' => (float)$temp,
          'density' => (float)$density, 'vcf' => (float)$vcf, 'label' => $txt('label', 120), 'duty' => ($v = $txt('onDuty', 40)) === null ? null : mb_strtoupper($v),
          'pair' => isset($e['pair']) ? (int)$e['pair'] : null, 'openVol' => $num('openVol'), 'closeVol' => $num('closeVol')];
    if ($type === 'receipt') {
        $c['vessel'] = $txt('vessel', 80); $c['voyage'] = $txt('voyage', 40); $c['supplier'] = $txt('supplier', 80);
        $c['etrd'] = $txt('etrd', 40); $c['wcBir'] = $txt('wcBir', 40); $c['drBir'] = $txt('drBir', 40); $c['rr'] = $txt('rr', 40);
        $qb = $num('qtyBefore'); $qr = $num('qtyRemain');
        if ($qb !== null && $qb < 0 || $qr !== null && $qr < 0) { return [null, 'Quantities cannot be negative.']; }
        if ($qb !== null && $qr !== null && $qr > $qb) { return [null, 'Qty remaining on board cannot be more than Qty before discharge.']; }
        $c['qtyBefore'] = $qb; $c['qtyRemain'] = $qr; $c['qtyDischarge'] = ($qb !== null && $qr !== null) ? $qb - $qr : null;
        if ($c['label'] === null) { $c['label'] = 'VESSEL' . ($c['vessel'] !== null ? ' - ' . mb_strtoupper($c['vessel']) : ''); }
    } elseif (in_array($type, ['pig_in', 'pig_out'], true) && $c['label'] === null) {
        $c['label'] = 'CARGOLINE PIGGING';
    }
    return [$c, ''];
}

/* Lowest and highest book balance (AIR) the tank's ledger ever reaches. [null, null] when it has no rows. */
function tmr2_bounds(array $tank, array $cal, array $events): array {
    $min = null; $max = null;
    foreach (tmr2_ledger($tank, $cal, $events)['rows'] as $r) {
        $a = $r['adjusted']['air'];
        $min = $min === null ? $a : min($min, $a);
        $max = $max === null ? $a : max($max, $a);
    }
    return [$min, $max];
}

/* The same checks the movement form makes before saving, but only for problems the NEW entries cause:
   not enough fuel, or more than the tank can hold. Going above safe fill is allowed and only produces a warning. */
function tmr2_book_check(array $tank, array $cal, array $before, array $after, string &$warn): string {
    [$bMin, $bMax] = tmr2_bounds($tank, $cal, $before);
    [$aMin, $aMax] = tmr2_bounds($tank, $cal, $after);
    $cap = (float)$tank['capacity'];
    if ($aMin !== null && $aMin < -0.01 && ($bMin === null || $bMin >= -0.01)) { return 'Not enough fuel in Tank ' . $tank['no'] . '.'; }
    if ($aMax !== null && $aMax > $cap + 0.01 && ($bMax === null || $bMax <= $cap + 0.01)) {
        return 'Tank ' . $tank['no'] . ' cannot hold that much. It would reach ' . number_format(round($aMax)) . ' L and its capacity is ' . number_format($cap) . ' L.';
    }
    $safe = (float)($tank['safeFill'] ?? 0);
    if ($safe > 0 && $aMax !== null && $aMax > $safe && $aMax <= $cap + 0.01 && ($bMax === null || $bMax <= $safe)) {
        $warn .= ($warn !== '' ? ' ' : '') . 'Tank ' . $tank['no'] . ' is now above its safe fill volume (' . number_format($safe) . ' L).';
    }
    return '';
}

/* Insert one tmr_event row and return its id. $p keys: tank, date, time (HH:MM or ''), type, temp, density, vcf, volume, label, duty, transfer, open, close, key. */
function tmr2_put_event(PDO $db, array $p, string $user): int {
    static $st = null;
    if ($st === null) {
        $st = $db->prepare("INSERT INTO tmr_event (tank_no, event_date, event_time, seq_no, type_code, temp_c, density, vcf, volume_l, particulars, on_duty, transfer_id, open_vol_l, close_vol_l, ext_key, created_by, created_at)
                            VALUES (?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    }
    $st->execute([$p['tank'], $p['date'], ($p['time'] ?? '') === '' ? null : $p['time'] . ':00', $p['type'], $p['temp'], $p['density'], $p['vcf'],
                  $p['volume'] ?? null, $p['label'] ?? null, $p['duty'] ?? null, $p['transfer'] ?? null, $p['open'] ?? null, $p['close'] ?? null, $p['key'] ?? null, $user]);
    return (int)$db->lastInsertId();
}

/* A new month starts: every tank that has entries gets an opening balance on the 1st = the closing book of the old month
   (what the Excel does when you open next month's workbook). The old month is closed, and the daily thruput is carried over.
   $mem = the old month's events. Returns the new month's in-memory events (the openings). */
function tmr2_rollover(PDO $db, array $tanks, array $cal, array $mem, string $newMonth, string $prevMonth, string $user): array {
    $byTank = [];
    foreach ($mem as $e) { $byTank[$e['tank']][] = $e; }
    ksort($byTank);
    $new = [];
    foreach ($byTank as $no => $evs) {
        if (!isset($tanks[$no]) || empty($cal[$no])) { continue; }
        $L = tmr2_ledger($tanks[$no], $cal[$no], $evs);
        $vol = round(max(0.0, $L['end']['air']), 2);
        $last = null;
        foreach (tmr2_sort_events($evs) as $e) { if (isset($e['temp'], $e['density'])) { $last = $e; } }
        $temp = $last ? (float)$last['temp'] : 30.0;
        $dens = $last ? (float)$last['density'] : (float)$tanks[$no]['density'];
        $vcf = ($last && isset($last['vcf'])) ? (float)$last['vcf'] : tmr2_vcf($dens, $temp);
        tmr2_put_event($db, ['tank' => $no, 'date' => $newMonth, 'time' => '00:00', 'type' => 'opening', 'temp' => $temp, 'density' => $dens, 'vcf' => $vcf, 'volume' => $vol], $user);
        $new[] = ['id' => 'open-roll-' . $no, 'type' => 'opening', 'tank' => $no, 'date' => $newMonth, 'time' => '00:00', 'volume' => $vol, 'temp' => $temp, 'density' => $dens, 'vcf' => $vcf];
    }
    $db->prepare("INSERT IGNORE INTO tmr_period (period_month, status) VALUES (?, 'open')")->execute([$newMonth]);
    $db->prepare("UPDATE tmr_period SET status = 'closed', closed_by = ?, closed_at = NOW() WHERE period_month = ?")->execute([$user, $prevMonth]);
    $db->prepare("INSERT IGNORE INTO tmr_period_product (period_month, product_id, daily_thruput_l) SELECT ?, product_id, daily_thruput_l FROM tmr_period_product WHERE period_month = ?")->execute([$newMonth, $prevMonth]);
    return $new;
}

/* Save a remark (key = tank number) or a daily thruput (key = thru:PRODUCT) for the report month. An empty value removes it.
   Throws InvalidArgumentException with a message the page can show. */
function tmr2_set_note(string $key, string $value, string $user): void {
    $key = trim($key);
    if (!preg_match('/^[A-Za-z0-9:_.-]{1,80}$/', $key)) { throw new InvalidArgumentException('Bad note key.'); }
    $db = pafuel_db();
    if (($key === 'fc:lead' || $key === 'fc:safe') && $value !== '' && (!ctype_digit(trim($value)) || (int)$value > 60)) { throw new InvalidArgumentException('Enter 0 to 60 days.'); }
    if (preg_match('/^(fc:lead|fc:safe|tt:\d+|dr:\d{4}-\d{2}-\d{2}:\d+)$/', $key)) {
        tmr2_daily_note_table($db);
        $value = mb_substr(trim($value), 0, 255);
        if ($value === '') { $db->prepare('DELETE FROM tmr_daily_note WHERE note_key = ?')->execute([$key]); return; }
        $db->prepare('INSERT INTO tmr_daily_note (note_key, note_value, updated_by, updated_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE note_value = VALUES(note_value), updated_by = VALUES(updated_by), updated_at = NOW()')
           ->execute([$key, $value, mb_substr($user, 0, 60)]);
        return;
    }
    $month = tmr2_current_month() ?? tmr2_month_start(date('Y-m-d'));
    $db->prepare("INSERT IGNORE INTO tmr_period (period_month, status) VALUES (?, 'open')")->execute([$month]);
    $ps = $db->prepare("SELECT status FROM tmr_period WHERE period_month = ?");
    $ps->execute([$month]);
    $row = $ps->fetch(PDO::FETCH_ASSOC);
    if ($row && $row['status'] === 'closed') { throw new InvalidArgumentException(tmr2_month_label($month) . ' is closed.'); }
    $value = trim($value);
    if (strncmp($key, 'thru:', 5) === 0) {
        $q = $db->prepare("SELECT product_id FROM tmr_product WHERE code = ?");
        $q->execute([substr($key, 5)]);
        $pid = $q->fetchColumn();
        if ($pid === false) { throw new InvalidArgumentException('Unknown product.'); }
        if ($value === '') {
            $db->prepare("DELETE FROM tmr_period_product WHERE period_month = ? AND product_id = ?")->execute([$month, (int)$pid]);
            return;
        }
        if (!is_numeric($value) || (float)$value < 0 || (float)$value > 4000000000) { throw new InvalidArgumentException('Enter the daily thruput in litres.'); }
        $db->prepare("INSERT INTO tmr_period_product (period_month, product_id, daily_thruput_l) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE daily_thruput_l = VALUES(daily_thruput_l)")
           ->execute([$month, (int)$pid, (int)round((float)$value)]);
        return;
    }
    if (!ctype_digit($key)) { throw new InvalidArgumentException('Unknown note.'); }
    $q = $db->prepare("SELECT tank_no FROM tmr_tank WHERE tank_no = ?");
    $q->execute([(int)$key]);
    if ($q->fetchColumn() === false) { throw new InvalidArgumentException('Unknown tank.'); }
    if ($value === '') {
        $db->prepare("DELETE FROM tmr_tank_remark WHERE period_month = ? AND tank_no = ?")->execute([$month, (int)$key]);
        return;
    }
    $db->prepare("INSERT INTO tmr_tank_remark (period_month, tank_no, remark) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE remark = VALUES(remark)")
       ->execute([$month, (int)$key, mb_substr($value, 0, 255)]);
}

/* ---------------------------------------------------------------------------------------------
   STEP 7b: TMR -> FUEL TANK LOADING PLANNER
   --------------------------------------------------------------------------------------------- */

/* The planner's Current Volume of every tank the TMR has started this month becomes the TMR book (AIR litres, whole number, kept between
   0 and the tank's capacity). It writes the planner's own stored values directly, so it does NOT raise a PLANNER ADJUSTMENT back in the TMR.
   Call it only AFTER the TMR transaction is committed. Never throws. $only = tank numbers to limit it to (null = every started tank,
   which also heals any difference left from before). Tanks the TMR has not started (no entries this month), or that the planner does not have
   (Tanks 14 and 15), are left alone. Unpumpable load, safe fill and recent load are not touched. */
function tmr2_sync_planner(?array $only = null): void {
    try {
        require_once __DIR__ . '/tank_store.php';
        $cur = tmr2_current_month();
        if ($cur === null) { return; }
        $tks = tks_tanks();
        $keyOf = [];
        foreach ($tks as $k => $t) { $keyOf[(int)$t['tank']] = $k; }
        $tanks = [];
        foreach (tmr2_apply_tank_store(tmr2_tanks()) as $t) { $tanks[$t['no']] = $t; }
        $cal = tmr2_cal();
        $mem = tmr2_events($cur);
        $started = [];
        foreach ($mem as $e) { $started[(int)$e['tank']] = true; }
        $want = [];
        foreach (array_keys($started) as $no) {
            if ($only !== null && !in_array($no, array_map('intval', $only), true)) { continue; }
            if (!isset($keyOf[$no], $tanks[$no], $cal[$no])) { continue; }
            $book = tmr2_ledger($tanks[$no], $cal[$no], $mem)['end']['air'];
            $want[$keyOf[$no]] = (int)max(0, min((int)$tks[$keyOf[$no]]['capacity'], round($book)));
        }
        if (!$want) { return; }
        tks_locked(function () use ($want) {
            $d = tks_load(); $changed = false;
            foreach ($want as $k => $v) {
                if (isset($d['tanks'][$k]) && (int)$d['tanks'][$k]['current'] !== $v) { $d['tanks'][$k]['current'] = $v; $changed = true; }
            }
            if ($changed) { tks_write($d); }
        });
    } catch (Throwable $e) {
        if ($e instanceof \PfExit) { throw $e; }
        error_log('PA FUEL TMR -> planner sync: ' . $e->getMessage());
    }
}

/* Start the TMR from the Fuel Tank Loading planner: every tank that has NO entry this month gets an opening balance equal to its Current Volume
   in the planner (the book starts from the same number in both). This is a starting stock, not a dipstick reading: real soundings are typed later and
   the first one shows its difference to this number as gain/loss. Tanks that already have entries are not touched. Tanks at 0 L in the planner are
   skipped, so their first real sounding becomes their opening balance. Safe to press again: it only starts tanks that are not started yet. */
function tmr2_start_from_planner(string $user): array {
    $db = null;
    try {
        require_once __DIR__ . '/tank_store.php';
        $db = pafuel_db();
        $tks = tks_tanks();
        $pl = tks_load()['tanks'];
        $tanks = [];
        foreach (tmr2_apply_tank_store(tmr2_tanks()) as $t) { $tanks[$t['no']] = $t; }
        $cal = tmr2_cal();
        $nos = [];
        foreach ($tks as $t) { $nos[] = (int)$t['tank']; }
        $db->beginTransaction();
        tmr2_lock_tanks($db, $nos);
        [$cur, $mem] = tmr2_period_for_today($db, $tanks, $cal, $user);
        $today = date('Y-m-d');
        if ($cur === null) { $cur = tmr2_month_start($today); $mem = []; }
        $date = tmr2_month_start($today) === $cur ? $today : $cur;
        $has = [];
        foreach ($mem as $e) { $has[(int)$e['tank']] = true; }
        $started = []; $skipped = [];
        foreach ($tks as $k => $t) {
            $no = (int)$t['tank'];
            if (isset($has[$no]) || !isset($tanks[$no])) { continue; }
            $vol = (int)($pl[$k]['current'] ?? 0);
            if ($vol <= 0) { $skipped[] = $no; continue; }
            $dens = (float)$tanks[$no]['density']; $temp = 30.0;          /* placeholder reading until the first real sounding */
            tmr2_put_event($db, ['tank' => $no, 'date' => $date, 'time' => '00:00', 'type' => 'opening', 'temp' => $temp, 'density' => $dens,
                                 'vcf' => tmr2_vcf($dens, $temp), 'volume' => (float)$vol, 'label' => 'OPENING FROM FUEL TANK LOADING'], $user);
            $started[] = $no;
        }
        $db->prepare("INSERT IGNORE INTO tmr_period (period_month, status) VALUES (?, 'open')")->execute([$cur]);
        $db->commit();
        sort($started); sort($skipped);
        $msg = $started ? 'TMR started from Fuel Tank Loading: Tank ' . implode(', ', $started) . '.' : 'Every tank with a volume in Fuel Tank Loading is already started.';
        if ($skipped) { $msg .= ' Skipped (0 L in Fuel Tank Loading): Tank ' . implode(', ', $skipped) . '.'; }
        return ['ok' => true, 'started' => $started, 'skipped' => $skipped, 'msg' => $msg];
    } catch (Throwable $e) {
        if ($e instanceof \PfExit) { throw $e; }
        if ($db && $db->inTransaction()) { $db->rollBack(); }
        error_log('PA FUEL TMR start from planner: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Could not start the TMR from Fuel Tank Loading.'];
    }
}

/* ---------------------------------------------------------------------------------------------
   STEP 7a: FUEL TANK LOADING PLANNER -> TMR
   Nothing here ever throws: a TMR problem must never stop a loading ticket or a planner edit.
   --------------------------------------------------------------------------------------------- */

/* The tank's latest density / temperature / VCF among the given events. Sales and adjustments carry no reading of their own. */
function tmr2_latest_reading(array $events, int $tank): array {
    $mine = [];
    foreach ($events as $e) { if ((int)$e['tank'] === $tank && isset($e['temp'], $e['density'])) { $mine[] = $e; } }
    if (!$mine) { return ['temp' => null, 'density' => null, 'vcf' => null]; }
    $sorted = tmr2_sort_events($mine);
    $e = $sorted[count($sorted) - 1];
    return ['temp' => (float)$e['temp'], 'density' => (float)$e['density'],
            'vcf' => isset($e['vcf']) ? (float)$e['vcf'] : tmr2_vcf((float)$e['density'], (float)$e['temp'])];
}

/* Lock tank rows (lowest number first) so two writers cannot change the same tank's book at once. */
function tmr2_lock_tanks(PDO $db, array $nos): void {
    $nos = array_values(array_unique(array_map('intval', $nos)));
    sort($nos);
    $st = $db->prepare("SELECT tank_no FROM tmr_tank WHERE tank_no = ? FOR UPDATE");
    foreach ($nos as $no) { $st->execute([$no]); $st->fetchAll(); }
}

/* The month being worked on and its events. When today is already in a later month than the last entry, that month is started first
   (every tank's closing book carried forward), exactly as the first sounding of the month would do. [null, []] = the TMR has no entries yet. */
function tmr2_period_for_today(PDO $db, array $tanks, array $cal, string $user): array {
    $cur = tmr2_current_month();
    if ($cur === null) { return [null, []]; }
    $mem = tmr2_events($cur);
    $m = tmr2_month_start(date('Y-m-d'));
    if ($m > $cur) { $mem = tmr2_rollover($db, $tanks, $cal, $mem, $m, $cur, $user); $cur = $m; }
    return [$cur, $mem];
}

/* A loading ticket was applied to the planner: one SALES entry per tank that gave fuel, same litres the planner deducted.
   $deduct = planner tank key => litres, $tk = the saved ticket. A tank the TMR has not started yet (no sounding) is skipped.
   The ticket's litres are provisional: density / temperature / VCF are the tank's latest reading until the loading temperature is known. */
function tmr2_record_ticket(int $ticketNo, array $deduct, array $tk): void {
    $db = null;
    try {
        require_once __DIR__ . '/tank_store.php';
        $db = pafuel_db();
        $dup = $db->prepare("SELECT 1 FROM tmr_sale WHERE ticket_no = ? LIMIT 1");
        $dup->execute([$ticketNo]);
        if ($dup->fetch()) { return; }                                   /* already written for this ticket */
        $tks = tks_tanks();
        $hasProduct = false; $nos = [];
        foreach ($deduct as $k => $q) {
            if ((int)$q > 0 && isset($tks[$k])) { $nos[] = (int)$tks[$k]['tank']; if ($tks[$k]['kind'] !== 'source') { $hasProduct = true; } }
        }
        if (!$nos) { return; }
        $tanks = [];
        foreach (tmr2_apply_tank_store(tmr2_tanks()) as $t) { $tanks[$t['no']] = $t; }
        $cal = tmr2_cal();
        $user = (string)($_SESSION['user_id'] ?? '');
        $tx = function ($v, $max) { $v = trim((string)$v); return $v === '' ? null : mb_substr($v, 0, $max); };
        $db->beginTransaction();
        tmr2_lock_tanks($db, $nos);
        [$cur, $mem] = tmr2_period_for_today($db, $tanks, $cal, $user);
        if ($cur !== null) {
            $first = [];
            foreach ($mem as $e) { if (!isset($first[$e['tank']]) || $e['date'] < $first[$e['tank']]) { $first[$e['tank']] = $e['date']; } }
            $today = date('Y-m-d'); $now = date('H:i'); $i = 0;
            $insSale = $db->prepare("INSERT INTO tmr_sale (event_id, ticket_no, customer_name, plate_no, driver, authority_no, blend_role, is_provisional) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
            foreach ($deduct as $k => $q) {
                $q = (int)$q;
                if ($q <= 0 || !isset($tks[$k])) { continue; }
                $no = (int)$tks[$k]['tank'];
                if (!isset($first[$no]) || !isset($tanks[$no])) { continue; }         /* this tank has no sounding in the TMR yet */
                $r = tmr2_latest_reading($mem, $no);
                $role = $tks[$k]['kind'] === 'source' ? ($hasProduct ? 'blend' : 'direct') : 'product';
                $eid = tmr2_put_event($db, ['tank' => $no, 'date' => max($today, $first[$no]), 'time' => $now, 'type' => 'sale', 'temp' => $r['temp'], 'density' => $r['density'], 'vcf' => $r['vcf'],
                                            'volume' => (float)$q, 'label' => 'SALES', 'key' => 'tk' . $ticketNo . '-' . (++$i)], $user);
                $insSale->execute([$eid, $ticketNo, $tx($tk['customer'] ?? '', 120), $tx($tk['plate'] ?? '', 30), $tx($tk['driver'] ?? '', 80), $tx($tk['authority'] ?? '', 60), $role]);
            }
            $db->prepare("INSERT IGNORE INTO tmr_period (period_month, status) VALUES (?, 'open')")->execute([$cur]);
        }
        $db->commit();
        tmr2_sync_planner();                       /* the planner follows the TMR book */
    } catch (Throwable $e) {
        if ($e instanceof \PfExit) { throw $e; }
        if ($db && $db->inTransaction()) { $db->rollBack(); }
        error_log('PA FUEL TMR ticket record #' . $ticketNo . ': ' . $e->getMessage());
    }
}

/* A deleted loading ticket puts its litres back in the planner, so its SALES entries leave the book (they are voided, not erased).
   If a sale belongs to a month that is already closed, it stays and the litres are put back as an adjustment in the current month. */
function tmr2_void_ticket(int $ticketNo): void {
    $db = null;
    try {
        $db = pafuel_db();
        $user = (string)($_SESSION['user_id'] ?? '');
        $st = $db->prepare("SELECT e.event_id, e.tank_no, e.event_date, e.volume_l, e.temp_c, e.density, e.vcf
                              FROM tmr_event e JOIN tmr_sale k ON k.event_id = e.event_id WHERE k.ticket_no = ? AND e.voided_at IS NULL");
        $st->execute([$ticketNo]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) { return; }
        $cur = tmr2_current_month();
        $db->beginTransaction();
        foreach ($rows as $r) {
            if ($cur === null || tmr2_month_start((string)$r['event_date']) >= $cur) {
                $db->prepare("UPDATE tmr_event SET voided_at = NOW(), voided_by = ?, void_reason = ? WHERE event_id = ?")
                   ->execute([$user, 'Loading ticket #' . $ticketNo . ' deleted', (int)$r['event_id']]);
            } else {
                $today = date('Y-m-d');
                tmr2_put_event($db, ['tank' => (int)$r['tank_no'], 'date' => tmr2_month_start($today) === $cur ? $today : $cur, 'time' => date('H:i'), 'type' => 'other_in',
                                     'temp' => $r['temp_c'] !== null ? (float)$r['temp_c'] : null, 'density' => $r['density'] !== null ? (float)$r['density'] : null,
                                     'vcf' => $r['vcf'] !== null ? (float)$r['vcf'] : null, 'volume' => (float)$r['volume_l'], 'label' => 'TICKET #' . $ticketNo . ' DELETED'], $user);
            }
        }
        $db->commit();
        tmr2_sync_planner();                       /* the planner follows the TMR book */
    } catch (Throwable $e) {
        if ($e instanceof \PfExit) { throw $e; }
        if ($db && $db->inTransaction()) { $db->rollBack(); }
        error_log('PA FUEL TMR ticket void #' . $ticketNo . ': ' . $e->getMessage());
    }
}

/* Someone changed a tank's Current Volume in the planner (pencil icon). The TMR book follows: the difference between the new volume
   and the TMR book is logged as PLANNER ADJUSTMENT (Other in / Other out), so the Tank Log shows it. Gain/loss is not touched:
   it only comes from soundings. A tank the TMR has not started yet (no sounding) is skipped. */
function tmr2_planner_adjust(string $key, int $old, int $new): void {
    $db = null;
    try {
        if ($old === $new) { return; }
        require_once __DIR__ . '/tank_store.php';
        $tks = tks_tanks();
        if (!isset($tks[$key])) { return; }
        $no = (int)$tks[$key]['tank'];
        $db = pafuel_db();
        $tanks = [];
        foreach (tmr2_apply_tank_store(tmr2_tanks()) as $t) { $tanks[$t['no']] = $t; }
        if (!isset($tanks[$no])) { return; }
        $cal = tmr2_cal();
        $user = (string)($_SESSION['user_id'] ?? '');
        $db->beginTransaction();
        tmr2_lock_tanks($db, [$no]);
        [$cur, $mem] = tmr2_period_for_today($db, $tanks, $cal, $user);
        $first = null;
        foreach ($mem as $e) { if ((int)$e['tank'] === $no && ($first === null || $e['date'] < $first)) { $first = $e['date']; } }
        if ($cur !== null && $first !== null) {
            $book = tmr2_ledger($tanks[$no], $cal[$no], $mem)['end']['air'];
            $diff = $new - $book;
            if (abs($diff) >= 0.5) {
                $r = tmr2_latest_reading($mem, $no);
                tmr2_put_event($db, ['tank' => $no, 'date' => max(date('Y-m-d'), $first), 'time' => date('H:i'), 'type' => $diff > 0 ? 'other_in' : 'other_out',
                                     'temp' => $r['temp'], 'density' => $r['density'], 'vcf' => $r['vcf'], 'volume' => round(abs($diff), 2), 'label' => 'PLANNER ADJUSTMENT'], $user);
                $db->prepare("INSERT IGNORE INTO tmr_period (period_month, status) VALUES (?, 'open')")->execute([$cur]);
            }
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($e instanceof \PfExit) { throw $e; }
        if ($db && $db->inTransaction()) { $db->rollBack(); }
        error_log('PA FUEL TMR planner adjust ' . $key . ': ' . $e->getMessage());
    }
}

/* Save what the page sends: soundings, vessel receipts, tank-to-tank transfers, pigging / other in and out.
   Everything is checked and written inside ONE transaction with the tanks locked, so the book cannot change between the check and the save.
   The FIRST entry of a tank must be a sounding: it also writes the tank's opening balance (same litres, 00:00), so that day's gain/loss is 0. */
function tmr2_add_entries(array $list, string $user): array {
    if (!$list || count($list) > 4) { return ['ok' => false, 'error' => 'Nothing to save.']; }
    $db = pafuel_db();
    $tanks = [];
    foreach (tmr2_apply_tank_store(tmr2_tanks()) as $t) { $tanks[$t['no']] = $t; }
    $cal = tmr2_cal();

    /* 1. check every entry on its own; group the two legs of a transfer */
    $items = [];
    for ($i = 0; $i < count($list); $i++) {
        $e = $list[$i];
        if (!is_array($e)) { return ['ok' => false, 'error' => 'Bad entry.']; }
        $type = (string)($e['type'] ?? '');
        if ($type === 'sale') { return ['ok' => false, 'error' => 'Sales are written by the loading tickets.']; }
        if ($type === 'sounding') {
            [$c, $err] = tmr2_clean_sounding($e, $tanks, $cal);
            if ($err !== '') { return ['ok' => false, 'error' => $err]; }
            $items[] = ['kind' => 'sounding', 'c' => $c];
            continue;
        }
        [$c, $err] = tmr2_clean_movement($e, $tanks);
        if ($err !== '') { return ['ok' => false, 'error' => $err]; }
        if ($c['type'] === 'transfer_in') { return ['ok' => false, 'error' => 'A transfer needs both sides (from tank and to tank).']; }
        if ($c['type'] === 'transfer_out') {
            $in = null;
            if (isset($list[$i + 1]) && is_array($list[$i + 1])) { [$in, $err2] = tmr2_clean_movement($list[$i + 1], $tanks); if ($err2 !== '') { return ['ok' => false, 'error' => $err2]; } }
            if (!$in || $in['type'] !== 'transfer_in') { return ['ok' => false, 'error' => 'A transfer needs both sides (from tank and to tank).']; }
            if ($c['tank'] === $in['tank']) { return ['ok' => false, 'error' => 'Pick a different destination tank.']; }
            if ($c['pair'] !== $in['tank'] || $in['pair'] !== $c['tank']) { return ['ok' => false, 'error' => 'The two sides of the transfer do not match.']; }
            if (abs($c['volume'] - $in['volume']) > 0.001 || $c['date'] !== $in['date']) { return ['ok' => false, 'error' => 'Both sides of a transfer need the same volume and date.']; }
            if ($tanks[$c['tank']]['product'] !== $tanks[$in['tank']]['product']) { return ['ok' => false, 'error' => 'A transfer must stay within the same product.']; }
            $items[] = ['kind' => 'transfer', 'out' => $c, 'in' => $in];
            $i++;
            continue;
        }
        $items[] = ['kind' => 'move', 'c' => $c];
    }
    $involved = [];
    foreach ($items as $it) {
        foreach ($it['kind'] === 'transfer' ? [$it['out'], $it['in']] : [$it['c']] as $x) { $involved[$x['tank']] = true; }
    }
    $nos = array_keys($involved); sort($nos);

    /* 2. lock, check against the book as it is NOW, then write */
    $warn = '';
    $db->beginTransaction();
    try {
        $lock = $db->prepare("SELECT tank_no FROM tmr_tank WHERE tank_no = ? FOR UPDATE");
        foreach ($nos as $no) { $lock->execute([$no]); $lock->fetchAll(); }
        $curMonth = tmr2_current_month();                  /* the month being worked on */
        if ($curMonth !== null) {
            $ps = $db->prepare("SELECT status FROM tmr_period WHERE period_month = ?");
            $ps->execute([$curMonth]);
            $row = $ps->fetch(PDO::FETCH_ASSOC);
            if ($row && $row['status'] === 'closed') { throw new InvalidArgumentException(tmr2_month_label($curMonth) . ' is closed.'); }
        }
        $mem = $curMonth !== null ? tmr2_events($curMonth) : [];
        $first = [];
        $have = [];
        foreach ($mem as $m) {
            if (!isset($first[$m['tank']]) || $m['date'] < $first[$m['tank']]) { $first[$m['tank']] = $m['date']; }
        }
        $ids = [];                                         /* ids already saved (any month): the same entry sent twice is skipped */
        foreach ($items as $it) { foreach ($it['kind'] === 'transfer' ? [$it['out'], $it['in']] : [$it['c']] as $x) { $ids[] = $x['id']; } }
        $dq = $db->prepare("SELECT ext_key FROM tmr_event WHERE ext_key IN (" . implode(',', array_fill(0, count($ids), '?')) . ")");
        $dq->execute($ids);
        foreach ($dq->fetchAll(PDO::FETCH_COLUMN) as $k) { $have[$k] = true; }
        $insSnd = $db->prepare("INSERT INTO tmr_sounding (event_id, dip_mm, ref_height_mm, water_l, line_fill_l) VALUES (?, ?, ?, ?, ?)");
        $insRcv = $db->prepare("INSERT INTO tmr_receipt (event_id, vessel, voyage_no, supplier, etrd_bir, wc_bir, dr_bir, rr_no, qty_before_l, qty_remain_l, qty_discharge_l) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insTr = $db->prepare("INSERT INTO tmr_transfer (from_tank_no, to_tank_no, created_by, created_at) VALUES (?, ?, ?, NOW())");
        $startMsg = function (int $no) use ($first) { return 'Tank ' . $no . ' has no sounding yet. Take its first sounding first: it becomes the opening balance.'; };
        $memEv = function (array $c, string $type) { return ['id' => $c['id'], 'type' => $type, 'tank' => $c['tank'], 'date' => $c['date'], 'time' => $c['time'], 'volume' => $c['volume'] ?? null, 'temp' => $c['temp'], 'density' => $c['density'], 'vcf' => $c['vcf']]; };

        foreach ($items as $it) {
            $legs0 = $it['kind'] === 'transfer' ? [$it['out'], $it['in']] : [$it['c']];
            if (isset($have[$legs0[0]['id']]) || (count($legs0) === 2 && isset($have[$legs0[1]['id']]))) { continue; }
            $m = tmr2_month_start($legs0[0]['date']);
            if ($it['kind'] === 'sounding') {                                   /* only a sounding can start a new month */
                if ($curMonth !== null && $m > $curMonth) {
                    $mem = tmr2_rollover($db, $tanks, $cal, $mem, $m, $curMonth, $user);
                    $first = [];
                    foreach ($mem as $x) { $first[$x['tank']] = $x['date']; }
                    $warn .= ($warn !== '' ? ' ' : '') . tmr2_month_label($m) . ' started: every tank\'s closing book was carried forward as its opening balance. Reload the page.';
                    $curMonth = $m;
                }
                if ($curMonth === null) { $curMonth = $m; }
            } elseif ($curMonth === null) {
                throw new InvalidArgumentException($startMsg($legs0[0]['tank']));
            }
            if ($m < $curMonth) { throw new InvalidArgumentException(tmr2_month_label($m) . ' is already closed. Entries must be dated in ' . tmr2_month_label($curMonth) . '.'); }
            if ($m > $curMonth) { throw new InvalidArgumentException('The TMR is still in ' . tmr2_month_label($curMonth) . '. Take a sounding dated in ' . tmr2_month_label($m) . ' first: it starts the new month.'); }
            if ($it['kind'] === 'sounding') {
                $c = $it['c'];
                if (isset($have[$c['id']])) { continue; }                      /* the same entry sent twice (double click, retry): already saved */
                $no = $c['tank'];
                $actual = tmr2_volume_from_dip($cal[$no], (float)$c['mm'], (int)$no) + $c['line'] - $c['water'];
                if (!isset($first[$no])) {
                    tmr2_put_event($db, ['tank' => $no, 'date' => $c['date'], 'time' => $c['time'] === '' ? '' : '00:00', 'type' => 'opening', 'temp' => $c['temp'], 'density' => $c['density'], 'vcf' => $c['vcf'], 'volume' => round($actual, 2)], $user);
                    $mem[] = ['id' => 'open-new-' . $no, 'type' => 'opening', 'tank' => $no, 'date' => $c['date'], 'time' => $c['time'] === '' ? '' : '00:00', 'volume' => round($actual, 2), 'temp' => $c['temp'], 'density' => $c['density'], 'vcf' => $c['vcf']];
                    $first[$no] = $c['date'];
                    $warn .= ($warn !== '' ? ' ' : '') . 'First sounding of Tank ' . $no . ' saved as its opening balance. Reload the page to see the correct gain/loss.';
                } elseif ($c['date'] < $first[$no]) {
                    throw new InvalidArgumentException('Tank ' . $no . ' starts on ' . $first[$no] . '. A sounding cannot be dated before that.');
                }
                $eid = tmr2_put_event($db, ['tank' => $no, 'date' => $c['date'], 'time' => $c['time'], 'type' => 'sounding', 'temp' => $c['temp'], 'density' => $c['density'], 'vcf' => $c['vcf'], 'duty' => $c['duty'], 'key' => $c['id']], $user);
                $insSnd->execute([$eid, $c['mm'], $c['ref'], $c['water'], $c['line']]);
                $se = ['id' => $c['id'], 'type' => 'sounding', 'tank' => $no, 'date' => $c['date'], 'time' => $c['time'], 'mm' => $c['mm'], 'temp' => $c['temp'], 'density' => $c['density'], 'vcf' => $c['vcf'], 'water' => $c['water'], 'pipeline' => $c['line']];
                if ($c['ref'] !== null) { $se['refMeasured'] = $c['ref']; }
                $mem[] = $se; $have[$c['id']] = true;
                continue;
            }
            $legs = $it['kind'] === 'transfer' ? [$it['out'], $it['in']] : [$it['c']];
            if (isset($have[$legs[0]['id']]) || (count($legs) === 2 && isset($have[$legs[1]['id']]))) { continue; }   /* already saved */
            foreach ($legs as $c) {
                if (!isset($first[$c['tank']])) { throw new InvalidArgumentException($startMsg($c['tank'])); }
                if ($c['date'] < $first[$c['tank']]) { throw new InvalidArgumentException('Tank ' . $c['tank'] . ' starts on ' . $first[$c['tank']] . '. An entry cannot be dated before that.'); }
            }
            $after = $mem;
            foreach ($legs as $c) { $after[] = $memEv($c, $c['type']); }
            foreach ($legs as $c) {
                $err = tmr2_book_check($tanks[$c['tank']], $cal[$c['tank']], $mem, $after, $warn);
                if ($err !== '') { throw new InvalidArgumentException($err); }
            }
            $tid = null;
            if ($it['kind'] === 'transfer') {
                $insTr->execute([$it['out']['tank'], $it['in']['tank'], $user]);
                $tid = (int)$db->lastInsertId();
            }
            foreach ($legs as $c) {
                $eid = tmr2_put_event($db, ['tank' => $c['tank'], 'date' => $c['date'], 'time' => $c['time'], 'type' => $c['type'], 'temp' => $c['temp'], 'density' => $c['density'], 'vcf' => $c['vcf'],
                                            'volume' => $c['volume'], 'label' => $c['label'], 'duty' => $c['duty'], 'transfer' => $tid, 'open' => $c['openVol'], 'close' => $c['closeVol'], 'key' => $c['id']], $user);
                if ($c['type'] === 'receipt') {
                    $insRcv->execute([$eid, $c['vessel'], $c['voyage'], $c['supplier'], $c['etrd'], $c['wcBir'], $c['drBir'], $c['rr'], $c['qtyBefore'], $c['qtyRemain'], $c['qtyDischarge']]);
                }
                $have[$c['id']] = true;
            }
            $mem = $after;
        }
        if ($curMonth !== null) {
            $db->prepare("INSERT IGNORE INTO tmr_period (period_month, status) VALUES (?, 'open')")->execute([$curMonth]);
        }
        $db->commit();
    } catch (InvalidArgumentException $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        return ['ok' => false, 'error' => $e->getMessage()];
    } catch (Throwable $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        error_log('PA FUEL TMR add: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The entry could not be saved (database error).'];
    }
    $out = ['ok' => true];
    if ($warn !== '') { $out['warn'] = $warn; }
    tmr2_sync_planner();                                   /* the planner's Current Volume follows the TMR book (sounding, receipt, transfer ...) */
    try {                                                  /* server-side figures for the tanks just touched (never blocks the save) */
        $events = tmr2_events($curMonth);
        foreach ($nos as $no) {
            $L = tmr2_ledger($tanks[$no], $cal[$no], $events);
            $out['tanks'][(string)$no] = ['inventory' => round($L['summary']['inventory'], 2), 'glAir' => round($L['summary']['glAir'], 2), 'glPct' => round($L['summary']['glPct'], 4)];
        }
    } catch (Throwable $e) { error_log('PA FUEL TMR ledger: ' . $e->getMessage()); }
    return $out;
}