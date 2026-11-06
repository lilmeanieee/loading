<?php
/* =========================================================================
   PA FUEL 118 - TMR (Tank Movement Report / book balance) library
   Tables (created automatically, MySQL via pafuel_db()):
     tmr_tank   one row per tank: meta JSON + calibration table JSON
     tmr_event  every TMR entry (sounding, receipt, transfer, pigging, sale). Sales with source=ticket are written by Loading Tickets.
     tmr_note   remarks and daily thruput typed on the Report page
   ========================================================================= */
/* Loaded by TmrController / LoadingTicketController after common_lib (pafuel_db, h, session helpers). */

function tmr_ensure(): void {
    static $done = false;
    if ($done) { return; }
    $db = pafuel_db();
    $db->exec("CREATE TABLE IF NOT EXISTS tmr_old_tank (no INT NOT NULL PRIMARY KEY, meta MEDIUMTEXT NOT NULL, cal MEDIUMTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS tmr_old_event (
        n BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        id VARCHAR(40) NOT NULL,
        tank INT NOT NULL,
        ev_date DATE NOT NULL,
        ev_type VARCHAR(20) NOT NULL,
        ticket_no INT NULL,
        voided TINYINT(1) NOT NULL DEFAULT 0,
        data MEDIUMTEXT NOT NULL,
        created_by VARCHAR(80) NOT NULL DEFAULT '',
        created_at DATETIME NOT NULL,
        UNIQUE KEY uq_tmr_old_event_id (id),
        KEY ix_tmr_old_event_tank (tank, ev_date),
        KEY ix_tmr_old_event_ticket (ticket_no)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS tmr_old_note (k VARCHAR(80) NOT NULL PRIMARY KEY, v TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
    if ((int)$db->query("SELECT COUNT(*) FROM tmr_old_tank")->fetchColumn() === 0) { tmr_seed(); }
}

/* Fill an empty TMR with the tank list, calibration tables and the October 2026 TMR entries. Runs once. */
function tmr_seed(): void {
    $file = __DIR__ . '/tmr_seed.php';
    if (!is_file($file)) { return; }
    $seed = require $file;
    if (!is_array($seed) || empty($seed['tanks'])) { return; }
    $db = pafuel_db();
    $db->beginTransaction();
    try {
        $st = $db->prepare("INSERT IGNORE INTO tmr_old_tank (no, meta, cal) VALUES (?,?,?)");
        foreach ($seed['tanks'] as $t) {
            $no = (int)$t['no'];
            $st->execute([$no, json_encode($t, JSON_UNESCAPED_UNICODE), json_encode($seed['cal'][(string)$no] ?? [])]);
        }
        $se = $db->prepare("INSERT IGNORE INTO tmr_old_event (id, tank, ev_date, ev_type, ticket_no, voided, data, created_by, created_at) VALUES (?,?,?,?,NULL,0,?,'import',NOW())");
        foreach ($seed['events'] as $e) {
            $se->execute([(string)$e['id'], (int)$e['tank'], (string)$e['date'], (string)$e['type'], json_encode($e, JSON_UNESCAPED_UNICODE)]);
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        error_log('PA FUEL TMR seed: ' . $e->getMessage());
    }
}

/* Table 54B volume correction factor (same constants as the hidden T54B sheets of the TMR). */
function tmr_vcf(float $density, float $tempC): float {
    $bands = [[500, 346.4228, 0.4388, 0], [770.9, 346.4228, 0.4388, 0], [771, 2680.3206, -0.00336312, 1], [786.9, 2680.3206, -0.00336312, 1],
              [787, 594.5418, 0, 0], [838.4, 594.5418, 0, 0], [838.5, 186.9696, 0.4862, 0], [1075, 186.9696, 0.4862, 0]];
    $H = round($density / 2 * 1000) * 2;
    $C = floor($tempC * 4 + 0.5) / 4 - 15;
    $row = $bands[0];
    foreach ($bands as $b) { if ($b[0] <= $H) { $row = $b; } }
    $R = $row[3] ? $row[1] / ($H * $H) + $row[2] : $row[1] / ($H * $H) + $row[2] / $H;
    return round(exp(-$R * $C * (1 + 0.8 * $R * $C)), 4);
}

function tmr_boot(): array {
    tmr_ensure();
    $db = pafuel_db();
    $tanks = []; $cal = [];
    foreach ($db->query("SELECT no, meta, cal FROM tmr_old_tank ORDER BY no") as $r) {
        $tanks[] = json_decode($r['meta'], true);
        $cal[(string)(int)$r['no']] = json_decode($r['cal'], true);
    }
    /* capacities must match the Fuel Tank Loading data: take them from tank_store.php when that tank exists there */
    $cap = []; $phase = [];
    try {
        require_once __DIR__ . '/tank_store.php';
        foreach (tks_tanks() as $k => $t) { $cap[(int)$t['tank']] = (int)$t['capacity']; $phase[(int)$t['tank']] = (int)($t['phase'] ?? 2); }
    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } /* keep the capacity stored with the tank */ }
    foreach ($tanks as &$t) {
        if (isset($cap[(int)$t['no']]) && $cap[(int)$t['no']] > 0) { $t['capacity'] = $cap[(int)$t['no']]; }
        $t['phase'] = $phase[(int)$t['no']] ?? null;      /* 1 / 2 as in Fuel Tank Loading; null = tank is not in either phase (shown under All tanks only) */
    }
    unset($t);
    $events = []; $max = '';
    foreach ($db->query("SELECT data, ev_date FROM tmr_old_event WHERE voided=0 ORDER BY n") as $r) {
        $e = json_decode($r['data'], true);
        if (!is_array($e)) { continue; }
        $events[] = $e;
        if ($e['type'] === 'sounding' && $r['ev_date'] > $max) { $max = $r['ev_date']; }
    }
    $notes = [];
    foreach ($db->query("SELECT k, v FROM tmr_old_note") as $r) { $notes[$r['k']] = $r['v']; }
    $today = date('Y-m-d');
    $report = $max !== '' ? $max : $today;
    $months = ['JANUARY','FEBRUARY','MARCH','APRIL','MAY','JUNE','JULY','AUGUST','SEPTEMBER','OCTOBER','NOVEMBER','DECEMBER'];
    $mm = (int)substr($report, 5, 2);
    return [
        'meta' => ['company' => 'PA FUEL 118', 'period' => $months[$mm - 1] . ' ' . substr($report, 0, 4), 'reportDate' => $report, 'today' => $today, 'glLimitPct' => 0.5],
        'tanks' => $tanks, 'cal' => $cal, 'events' => $events, 'notes' => (object)$notes,
    ];
}

const TMR_MANUAL_TYPES = ['sounding', 'receipt', 'transfer_in', 'transfer_out', 'pig_in', 'pig_out', 'other_in', 'other_out'];

/* Keep only known fields, with sane types and lengths. Returns [event, error]. */
function tmr_clean_event(array $e, array $tankNos): array {
    $type = (string)($e['type'] ?? '');
    if (!in_array($type, TMR_MANUAL_TYPES, true)) { return [null, 'Unknown entry type.']; }
    $tank = (int)($e['tank'] ?? 0);
    if (!in_array($tank, $tankNos, true)) { return [null, 'Unknown tank.']; }
    $date = (string)($e['date'] ?? '');
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) { return [null, 'Invalid date.']; }
    $out = ['id' => preg_replace('/[^A-Za-z0-9_-]/', '', (string)($e['id'] ?? '')), 'type' => $type, 'tank' => $tank, 'date' => $date];
    if ($out['id'] === '' || strlen($out['id']) > 40) { $out['id'] = 'e-' . bin2hex(random_bytes(6)); }
    $out['time'] = preg_match('/^\d{2}:\d{2}$/', (string)($e['time'] ?? '')) ? (string)$e['time'] : '';
    foreach (['volume', 'mm', 'temp', 'density', 'vcf', 'water', 'pipeline', 'refMeasured', 'qtyBefore', 'qtyRemain', 'qtyDischarge', 'openVol', 'closeVol'] as $k) {
        if (isset($e[$k]) && $e[$k] !== '' && is_numeric($e[$k]) && is_finite((float)$e[$k])) { $out[$k] = 0 + $e[$k]; }
    }
    foreach (['onDuty', 'label', 'vessel', 'voyage', 'supplier', 'etrd', 'wcBir', 'drBir', 'rr', 'dir'] as $k) {
        if (isset($e[$k]) && is_scalar($e[$k])) { $v = trim((string)$e[$k]); if ($v !== '') { $out[$k] = mb_substr($v, 0, 120); } }
    }
    if (isset($e['pair'])) { $out['pair'] = (int)$e['pair']; }
    if ($type === 'sounding') {
        if (!isset($out['mm']) || $out['mm'] <= 0) { return [null, 'Enter the dipstick reading (mm).']; }
        if (empty($out['onDuty'])) { return [null, 'Enter who took the reading (Inventory on duty).']; }
        foreach (['temp', 'density'] as $k) { if (!isset($out[$k]) || $out[$k] <= 0) { return [null, 'Missing ' . $k . '.']; } }
    } else {
        if (!isset($out['volume']) || $out['volume'] <= 0) { return [null, 'Enter the volume.']; }
    }
    return [$out, ''];
}

function tmr_add_entries(array $list, string $user): array {
    tmr_ensure();
    $db = pafuel_db();
    $tankNos = array_map('intval', $db->query("SELECT no FROM tmr_old_tank")->fetchAll(PDO::FETCH_COLUMN));
    $clean = [];
    foreach ($list as $e) {
        if (!is_array($e)) { return ['ok' => false, 'error' => 'Bad entry.']; }
        [$c, $err] = tmr_clean_event($e, $tankNos);
        if ($err !== '') { return ['ok' => false, 'error' => $err]; }
        $clean[] = $c;
    }
    if (!$clean || count($clean) > 4) { return ['ok' => false, 'error' => 'Nothing to save.']; }
    $db->beginTransaction();
    try {
        $st = $db->prepare("INSERT INTO tmr_old_event (id, tank, ev_date, ev_type, ticket_no, voided, data, created_by, created_at) VALUES (?,?,?,?,NULL,0,?,?,NOW())");
        foreach ($clean as $c) { $st->execute([$c['id'], $c['tank'], $c['date'], $c['type'], json_encode($c, JSON_UNESCAPED_UNICODE), $user]); }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        error_log('PA FUEL TMR add: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The entry could not be saved (duplicate or database error).'];
    }
    return ['ok' => true];
}

function tmr_set_note(string $k, string $v): void {
    tmr_ensure();
    if (!preg_match('/^[A-Za-z0-9:_.-]{1,80}$/', $k)) { throw new InvalidArgumentException('Bad note key.'); }
    pafuel_db()->prepare("INSERT INTO tmr_old_note (k, v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)")->execute([$k, mb_substr($v, 0, 500)]);
}

/* ---------------------------------------------------------------------------------------------
   LOADING TICKET CONNECTION (Step 7a)
   loading_ticket.php / LoadingTicketController.php still call these two names right after the planner deducts (or gives back) the tanks.
   They now hand over to tmr_core.php, which writes the NEW TMR tables. Never throw: a TMR problem must not stop a loading ticket.
   --------------------------------------------------------------------------------------------- */
function tmr_record_ticket(int $ticketNo, array $deduct, array $tk): void {
    require_once __DIR__ . '/tmr_core.php';
    tmr2_record_ticket($ticketNo, $deduct, $tk);
}

/* A deleted loading ticket puts its tank litres back, so its TMR sales leave the book. */
function tmr_void_ticket(int $ticketNo): void {
    require_once __DIR__ . '/tmr_core.php';
    tmr2_void_ticket($ticketNo);
}