<?php
/* =====================================================================
   BUILT-IN DR (DELIVERY RECEIPT) + WC (WITHDRAWAL CERTIFICATE) PRINT PAGES
   ---------------------------------------------------------------------
   Replaces the Word download. The pages are drawn in the browser with the
   SAME paper size, fonts and text positions as the Word templates, and are
   printed straight from the website.

   - One WC per truck/ticket. Company/Destination addresses of every company
     of the Authority are joined with " / ".
   - One DR per company/destination of the Authority (a truck with 3
     companies = 3 DRs), each with that company's ordered litres and SO#.
   - DR numbers are automatic (sequential, unique) and are reserved the
     first time a ticket's DR / WC page is opened, so the WC and its DRs
     always show the same numbers.
   - The names at the bottom (HEDDA LYNN C. LATORRE / MARY JOY LLENES) and
     every other field are editable; the last saved WC / DR supplies the
     defaults for the next one.

   Needs: common_lib, authority_lib, loading_ticket_lib (loaded before this).
   ===================================================================== */

/* First DR number ever issued (used only while no DR exists yet). Change if your running DR book starts elsewhere. */
const LD_DR_START = 1302;

const LD_DEFAULT_WC_LEFT  = 'HEDDA LYNN C. LATORRE';
const LD_DEFAULT_WC_RIGHT = 'MARY JOY LLENES';
const LD_DEFAULT_DR_SIGN  = 'MARY JOY LLENES';

/* Editable fields that may be saved, per document type, with their maximum length. */
const LD_DR_FIELDS = ['hauler' => 80, 'address' => 160, 'wc_no' => 30, 'signer' => 60];   /* quantities, seal# and SO# are locked (always from the ticket/Authority) */
const LD_WC_FIELDS = ['hauler' => 80, 'address' => 160, 'dest' => 400, 'left' => 60, 'right' => 60];   /* plate, surname and quantities are locked (always from the ticket) */

function ld_init(): void {
    static $done = false;
    if ($done) { return; }
    $done = true;
    pafuel_db()->exec("CREATE TABLE IF NOT EXISTS lt_docs (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        ticket_no INT NOT NULL,
        doc_type VARCHAR(2) NOT NULL,
        co_idx INT NOT NULL DEFAULT 0,
        dr_no INT NULL,
        data_json MEDIUMTEXT NULL,
        printed_at DATETIME NULL,
        updated_by VARCHAR(80) NULL,
        updated_at DATETIME NULL,
        UNIQUE KEY uq_ltdocs_row (ticket_no, doc_type, co_idx),
        UNIQUE KEY uq_ltdocs_drno (doc_type, dr_no)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    /* older installs: add the "printed" marker column */
    if (!pafuel_db()->query("SHOW COLUMNS FROM lt_docs LIKE 'printed_at'")->fetch()) {
        pafuel_db()->exec("ALTER TABLE lt_docs ADD COLUMN printed_at DATETIME NULL");
    }
}

/* Dashboard "Recent Activity" status per ticket number: [no => 'LOADING TICKET CREATED' | 'COMPLETED'].
   COMPLETED only after the WC and every DR of the ticket were PRINTED (print button pressed). */
function ld_status_map(array $nos): array {
    $out = [];
    foreach ($nos as $n) { $out[(int)$n] = 'LOADING TICKET CREATED'; }
    if (!$out) { return $out; }
    try {
        ld_init();
        $ids = array_keys($out);
        $st  = pafuel_db()->prepare("SELECT ticket_no, doc_type, COUNT(*) AS n, SUM(printed_at IS NOT NULL) AS p FROM lt_docs WHERE ticket_no IN (" . implode(',', array_fill(0, count($ids), '?')) . ") GROUP BY ticket_no, doc_type");
        $st->execute($ids);
        $c = [];
        foreach ($st->fetchAll() as $r) { $c[(int)$r['ticket_no']][(string)$r['doc_type']] = [(int)$r['n'], (int)$r['p']]; }
        foreach ($ids as $no) {
            $dr = $c[$no]['DR'] ?? [0, 0];
            $wc = $c[$no]['WC'] ?? [0, 0];
            if ($dr[0] > 0 && $dr[1] >= $dr[0] && $wc[1] >= 1) { $out[$no] = 'COMPLETED'; }
        }
    } catch (Throwable $e) {
        if ($e instanceof \PfExit) { throw $e; }
        error_log('PA FUEL ld_status_map: ' . $e->getMessage());
    }
    return $out;
}

/* Companies/destinations of the Authority that created the ticket, in tab order.
   [['name','address','so','qty'=>[ADO,R91,R95,ETHANOL]], ...]  Empty array for manual tickets (no Authority). */
function ld_companies(array $t): array {
    $out = [];
    $authId = trim((string)($t['authority_id'] ?? ''));
    if ($authId === '' || !function_exists('auth_load') || !function_exists('auth_find')) { return $out; }
    try {
        $req = auth_find(auth_load(), $authId);
        if (!is_array($req)) { return $out; }
        $cos = !empty($req['companies']) ? array_values((array)$req['companies']) : [$req];
        foreach ($cos as $co) {
            $qty = ['ADO' => 0, 'R91' => 0, 'R95' => 0, 'ETHANOL' => 0];
            $so = '';
            foreach ((array)($co['products'] ?? []) as $p) {
                $code = $p['code'] ?? (function_exists('auth_code_from_name') ? auth_code_from_name((string)($p['product'] ?? '')) : null);
                if ($code !== null && isset($qty[$code])) { $qty[$code] += (int)($p['volume'] ?? 0); }
                if ($so === '') {
                    $cand = trim((string)($p['so_no'] ?? ''));
                    if ($cand !== '') { $so = trim((string)preg_replace('/^(?:SO#|SO)+/i', '', $cand)); }
                }
            }
            $addr = trim((string)($co['company_address'] ?? ''));
            if ($addr === '') { $addr = trim((string)($req['destination'] ?? '')); }
            $out[] = ['name' => trim((string)($co['company_name'] ?? '')), 'address' => $addr, 'so' => $so, 'qty' => $qty];
        }
    } catch (Throwable $e) {
        if ($e instanceof \PfExit) { throw $e; }
        error_log('PA FUEL DR/WC authority lookup: ' . $e->getMessage());
    }
    return $out;
}

/* Hauler address: saved on the ticket, else read from the truck record (older tickets). */
function ld_hauler_address(array $t): string {
    $a = trim((string)($t['hauler_address'] ?? ''));
    if ($a !== '') { return $a; }
    try {
        $plate  = lt_plate((string)($t['plate'] ?? ''));
        $driver = strtoupper(trim((string)($t['driver'] ?? '')));
        foreach (lt_trucks_load() as $tk) {
            if (lt_plate((string)$tk['plate']) === $plate && strtoupper(trim((string)$tk['driver'])) === $driver) {
                return trim((string)($tk['hauler_address'] ?? ''));
            }
        }
    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } }
    return '';
}

/* Most recently saved document of a type (for the "same as last time" defaults). */
function ld_last_saved(string $type): array {
    $st = pafuel_db()->prepare("SELECT data_json FROM lt_docs WHERE doc_type=? AND data_json IS NOT NULL ORDER BY updated_at DESC, id DESC LIMIT 1");
    $st->execute([$type]);
    $j = $st->fetchColumn();
    $d = $j ? json_decode((string)$j, true) : null;
    return is_array($d) ? $d : [];
}

function ld_clean(string $v, int $max): string {
    $v = trim((string)preg_replace('/[\x00-\x1F\x7F|]+/u', ' ', $v));
    $v = (string)preg_replace('/\s+/u', ' ', $v);
    $v = function_exists('mb_strtoupper') ? mb_strtoupper($v, 'UTF-8') : strtoupper($v);
    return function_exists('mb_substr') ? mb_substr($v, 0, $max, 'UTF-8') : substr($v, 0, $max);
}

/* "DR#1302" / "DR#1302/1303/1304" label for the WC. */
function ld_dr_label(array $nums): string {
    $nums = array_values(array_filter(array_map('intval', $nums)));
    return $nums ? 'DR#' . implode('/', $nums) : 'DR#';
}

/* Everything the print pages need for one ticket. Reserves the DR numbers (one per company) the first time it runs. */
function ld_state(array $t): array {
    ld_init();
    $db  = pafuel_db();
    $no  = (int)($t['no'] ?? 0);
    $cos = ld_companies($t);
    $n   = max(1, count($cos));

    /* ---- reserve DR numbers, one per company, under a lock so two operators never get the same number ---- */
    $db->query("SELECT GET_LOCK('lt_dr_alloc', 5)")->fetchColumn();
    try {
        $st = $db->prepare("SELECT co_idx, dr_no, data_json FROM lt_docs WHERE ticket_no=? AND doc_type='DR'");
        $st->execute([$no]);
        $rows = [];
        foreach ($st->fetchAll() as $r) { $rows[(int)$r['co_idx']] = $r; }
        for ($i = 0; $i < $n; $i++) {
            if (isset($rows[$i])) { continue; }
            $max  = (int)$db->query("SELECT COALESCE(MAX(dr_no),0) FROM lt_docs WHERE doc_type='DR'")->fetchColumn();
            $next = max($max + 1, LD_DR_START);
            $db->prepare("INSERT INTO lt_docs (ticket_no, doc_type, co_idx, dr_no) VALUES (?, 'DR', ?, ?)")->execute([$no, $i, $next]);
            $rows[$i] = ['co_idx' => $i, 'dr_no' => $next, 'data_json' => null];
        }
    } finally {
        $db->query("SELECT RELEASE_LOCK('lt_dr_alloc')")->fetchColumn();
    }

    $tz  = new DateTimeZone(LT_TZ);
    $dt  = DateTime::createFromFormat('!Y-m-d', (string)($t['date'] ?? ''), $tz);
    if (!$dt || $dt->format('Y-m-d') !== (string)($t['date'] ?? '')) { $dt = lt_now(); }

    $hauler   = (string)($t['hauler'] ?? '');
    $haddr    = ld_hauler_address($t);
    $tot      = (array)($t['totals'] ?? []);
    $sealS    = preg_replace('/\D/', '', (string)($t['comp_start'] ?? ''));
    $sealE    = preg_replace('/\D/', '', (string)($t['comp_end'] ?? ''));
    $seal     = ($sealS !== '' || $sealE !== '') ? $sealS . '-' . $sealE : '';

    /* ---- DR pages ---- */
    $lastDr   = ld_last_saved('DR');
    $drSigner = (string)($lastDr['signer'] ?? '') !== '' ? (string)$lastDr['signer'] : LD_DEFAULT_DR_SIGN;
    $drs = [];
    for ($i = 0; $i < $n; $i++) {
        $co  = $cos[$i] ?? null;
        $q   = $co ? $co['qty'] : ['ADO' => (int)($tot['ADO'] ?? 0), 'R91' => (int)($tot['R91'] ?? 0), 'R95' => (int)($tot['R95'] ?? 0), 'ETHANOL' => (int)($tot['ETHANOL'] ?? 0)];
        $def = [
            'date'    => dr_full_date_label($dt),
            'hauler'  => $hauler,
            'address' => $haddr,
            'q_ado'   => lt_qty_text((int)$q['ADO']),
            'q_r91'   => lt_qty_text((int)$q['R91']),
            'q_r95'   => lt_qty_text((int)$q['R95']),
            'q_eth'   => (int)$q['ETHANOL'] > 0 ? (string)(int)$q['ETHANOL'] : '',
            'seal'    => $seal,
            'wc_no'   => '',
            'so'      => $co ? (string)$co['so'] : '',
            'signer'  => $drSigner,
        ];
        $saved = $rows[$i]['data_json'] ? (json_decode((string)$rows[$i]['data_json'], true) ?: []) : [];
        $f = $def;
        foreach (LD_DR_FIELDS as $k => $_m) { if (array_key_exists($k, $saved)) { $f[$k] = (string)$saved[$k]; } }
        $drs[] = ['idx' => $i, 'dr_no' => (int)$rows[$i]['dr_no'], 'company' => $co ? $co['name'] : '', 'f' => $f];
    }

    /* ---- WC (one per ticket) ---- */
    $addrs = [];
    foreach ($cos as $co) { if ($co['address'] !== '' && !in_array($co['address'], $addrs, true)) { $addrs[] = $co['address']; } }
    $ado = (int)($tot['ADO'] ?? 0); $r91 = (int)($tot['R91'] ?? 0); $r95 = (int)($tot['R95'] ?? 0);
    $lastWc = ld_last_saved('WC');
    $wcDef = [
        'hauler'  => $hauler,
        'address' => $haddr,
        'plate'   => (string)($t['plate'] ?? ''),
        'surname' => wc_driver_surname((string)($t['driver'] ?? '')),
        'dest'    => implode(' / ', $addrs),
        'date'    => lt_date_label($dt),
        'q_ado'   => lt_qty_text($ado),
        'q_r91'   => lt_qty_text($r91),
        'q_r95'   => lt_qty_text($r95),
        'q_total' => lt_qty_text($ado + $r91 + $r95),   /* ETHANOL has no line on the WC and is not part of its total */
        'left'    => (string)($lastWc['left'] ?? '')  !== '' ? (string)$lastWc['left']  : LD_DEFAULT_WC_LEFT,
        'right'   => (string)($lastWc['right'] ?? '') !== '' ? (string)$lastWc['right'] : LD_DEFAULT_WC_RIGHT,
    ];
    $st = $db->prepare("SELECT data_json FROM lt_docs WHERE ticket_no=? AND doc_type='WC' AND co_idx=0");
    $st->execute([$no]);
    $wj = $st->fetchColumn();
    $wSaved = $wj ? (json_decode((string)$wj, true) ?: []) : [];
    $wf = $wcDef;
    foreach (LD_WC_FIELDS as $k => $_m) { if (array_key_exists($k, $wSaved)) { $wf[$k] = (string)$wSaved[$k]; } }

    /* WC# already saved on any DR of this ticket -> the DR page opens directly, no WC# prompt */
    $wcSaved = false;
    foreach ($drs as $d) { if (trim((string)($d['f']['wc_no'] ?? '')) !== '') { $wcSaved = true; break; } }

    return [
        'wc_saved' => $wcSaved,
        'drs'      => $drs,
        'wc'       => ['f' => $wf],
        'dr_label' => ld_dr_label(array_column($drs, 'dr_no')),
    ];
}

/* Saves the edited fields of the pages that were printed. $docs = [['idx'=>0,'f'=>[field=>value]], ...]. Returns an error string or ''. */
function ld_save(int $no, string $type, array $docs, string $user, array $printed = []): string {
    ld_init();
    $type = strtoupper($type);
    if (!in_array($type, ['DR', 'WC'], true)) { return 'Unknown document type.'; }
    $allowed = $type === 'DR' ? LD_DR_FIELDS : LD_WC_FIELDS;
    $db  = pafuel_db();
    $now = lt_now()->format('Y-m-d H:i:s');
    foreach ($docs as $d) {
        if (!is_array($d)) { continue; }
        $idx = $type === 'WC' ? 0 : (int)($d['idx'] ?? 0);
        $in  = is_array($d['f'] ?? null) ? $d['f'] : [];
        $clean = [];
        foreach ($allowed as $k => $max) { if (array_key_exists($k, $in) && !is_array($in[$k])) { $clean[$k] = ld_clean((string)$in[$k], $max); } }
        $json = json_encode($clean, JSON_UNESCAPED_UNICODE);
        if ($type === 'DR') {
            $st = $db->prepare("UPDATE lt_docs SET data_json=?, updated_by=?, updated_at=? WHERE ticket_no=? AND doc_type='DR' AND co_idx=?");
            $st->execute([$json, mb_substr($user, 0, 80), $now, $no, $idx]);
        } else {
            $st = $db->prepare("INSERT INTO lt_docs (ticket_no, doc_type, co_idx, dr_no, data_json, updated_by, updated_at) VALUES (?, 'WC', 0, NULL, ?, ?, ?)
                                ON DUPLICATE KEY UPDATE data_json=VALUES(data_json), updated_by=VALUES(updated_by), updated_at=VALUES(updated_at)");
            $st->execute([$no, $json, mb_substr($user, 0, 80), $now]);
        }
        /* PRINT button pressed for this page -> remember it (used for the dashboard status) */
        if (in_array($idx, $printed, true)) {
            $db->prepare("UPDATE lt_docs SET printed_at=? WHERE ticket_no=? AND doc_type=? AND co_idx=?")->execute([$now, $no, $type, $idx]);
        }
    }
    return '';
}