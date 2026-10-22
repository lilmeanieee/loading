<?php
/* Migrated from recent_load_store.php - original logic kept as-is (exit/session/paths adapted for Laravel). */
/* RECENT LOAD STORE - one row per completed loading ticket, PERMANENT HISTORY (date-filterable).
   - loading_ticket.php is the source of truth: it calls rls_record() once when a ticket completes.
   - Duplicate protection: ticket_id is unique; repeated calls / refresh / polling never add a second row.
   - HISTORY (changed): rows are NEVER purged when the calendar day changes. Every row keeps the actual loading date ('date', Y-m-d),
     loading time ('time', H:i:s, zone RLS_TZ) and unix time ('ts') of the moment its ticket was completed, plus its stored load total.
     The planner filters these rows by date in the browser (Overall / one specific date). Rows saved by the old "today only" version
     have 'day' + 'ts' but no 'date' / 'time': both are derived from them on read (nothing is invented, nothing is rewritten).
     Only rls_remove_ticket() (ticket deleted in loading_ticket.php) removes a row.
   - Same lorry loading twice = two tickets = two rows (never combined).
   - Storage is a small PHP-guarded file, so it cannot be downloaded through the browser.
   - PHASE (added): every row remembers the phase (1 or 2) that was active when its ticket was completed, and for Phase 1 the physical
     tanks that were used (Mogas / Ethanol / Diesel / CME / Tank 9 role) plus the Ethanol and CME litres taken from those tanks.
     Tank 9 role (cfg['t9']) can be MOGAS, ETHANOL, DIESEL or CME - it is stored exactly as it was when the ticket was completed.
     Rows are stored once and never recalculated from the current configuration. Rows saved before this update have no phase: they keep
     working and are returned with phase = null (no phase is invented for them). */

if (!defined('RLS_TZ'))   define('RLS_TZ', 'Asia/Manila');                       // day boundary (midnight in this zone)
require_once __DIR__ . '/database.php';
if (!defined('RLS_FILE')) define('RLS_FILE', 'MYSQL');

const RLS_GUARD = "<?php http_response_code(403); exit; ?>\n";

function rls_today_key(): string {
    return (new DateTime('now', new DateTimeZone(RLS_TZ)))->format('Y-m-d');
}

/* Accepts 3000, "3000", "3,000", "3,000 L", 3000.0 ; anything invalid/negative becomes 0 */
function rls_qty($v): int {
    $s = preg_replace('/[^0-9.\-]/', '', str_replace(',', '', (string)$v));
    return (is_numeric($s) && (float)$s > 0) ? (int)round((float)$s) : 0;
}

/* Locked read (and optional write) of the store. $fn receives the rows array and returns
   the rows to save, or null for "no change". Returns the rows as they stand afterwards. */
function rls_io(?callable $fn = null): array {
    $db=pafuel_db();$rows=[];foreach($db->query("SELECT data_json FROM recent_loads ORDER BY id") as $r){$x=json_decode($r['data_json'],true);if(is_array($x))$rows[]=$x;}
    if(!$fn)return $rows; $new=$fn($rows); if(is_array($new)){ $ownTx=!$db->inTransaction(); if($ownTx)$db->beginTransaction(); try{$db->exec('DELETE FROM recent_loads');$st=$db->prepare("INSERT INTO recent_loads(ticket_id,load_date,data_json,source_hash) VALUES(?,?,?,?)");foreach($new as $x){$j=json_encode($x,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);$st->execute([$x['ticket']??null,$x['date']??($x['day']??null),$j,hash('sha256',$j)]);} if($ownTx)$db->commit();}catch(Throwable $e){ if ($e instanceof \PfExit) { throw $e; }if($ownTx&&$db->inTransaction())$db->rollBack();throw $e;}} return $new;
}

/* CALL THIS ONCE FROM loading_ticket.php WHEN A TICKET IS SUCCESSFULLY COMPLETED.
   $t = ['ticket_id'=>, 'plate'=>, 'hauler'=>, 'biodiesel'=>, 'r95'=>, 'r91'=>,
         'e22'=>, 'e23'=>, 'c24'=>, 'c25'=>]   (product quantities + ACTUAL source-tank deductions of that ticket;
   the physical LOAD is always the sum of all seven, so source litres are never counted twice.
   Saved rows are never recalculated when the blend / source configuration changes later.)
   PHASE 1 extras (all optional): 'phase' => 1|2, 'cfg' => the ticket's phase_cfg (mogas/ethanol/diesel/cme tank numbers, t9, used),
   'date' => 'Y-m-d' and 'time' => 'H:i:s' of the ticket (the ticket's own loading date; falls back to now).
   'x_eth' / 'x_cme' => litres taken from the physical Ethanol / CME tank (Phase 1 has no fixed E22.. C25 tanks; the seven fields above
   stay 0 for those litres). The LOAD of such a row = biodiesel(diesel) + r95 + r91 + x_eth + x_cme.
   Returns true if a new row was stored, false if it was a duplicate / empty load. */
function rls_record(array $t): bool {
    $bio = rls_qty($t['biodiesel'] ?? 0);
    $r95 = rls_qty($t['r95'] ?? 0);
    $r91 = rls_qty($t['r91'] ?? 0);
    $e22 = rls_qty($t['e22'] ?? 0); $e23 = rls_qty($t['e23'] ?? 0);
    $c24 = rls_qty($t['c24'] ?? 0); $c25 = rls_qty($t['c25'] ?? 0);
    $xe = rls_qty($t['x_eth'] ?? 0); $xc = rls_qty($t['x_cme'] ?? 0);
    if ($bio + $r95 + $r91 + $e22 + $e23 + $c24 + $c25 + $xe + $xc <= 0) return false;

    /* phase + the physical tanks used at the time of the load (whitelisted, stored as they were) */
    $phase = null;
    if (isset($t['phase']) && ((string)$t['phase'] === '1' || (string)$t['phase'] === '2')) { $phase = (int)$t['phase']; }
    $cfg = null;
    if ($phase !== null && is_array($t['cfg'] ?? null)) {
        $c = $t['cfg']; $cfg = [];
        foreach (['mogas', 'ethanol', 'diesel', 'cme', 'r95', 'r91', 'biodiesel'] as $f) {
            if (isset($c[$f]) && !is_array($c[$f]) && (int)$c[$f] > 0) { $cfg[$f] = (int)$c[$f]; }
        }
        /* Tank 9 role at the time of the load: ONE of the four Phase 1 roles (was DIESEL / ETHANOL only) */
        $t9 = is_string($c['t9'] ?? null) ? strtoupper(trim($c['t9'])) : '';
        if (in_array($t9, ['MOGAS', 'ETHANOL', 'DIESEL', 'CME'], true)) { $cfg['t9'] = $t9; }
        foreach (['used'] as $f) {
            if (is_array($c[$f] ?? null)) {
                $cfg[$f] = [];
                foreach (['mogas', 'ethanol', 'diesel', 'cme'] as $g) { $cfg[$f][$g] = (isset($c[$f][$g]) && (int)$c[$f][$g] > 0) ? (int)$c[$f][$g] : null; }
            }
        }
    }

    /* product -> source split of this ticket (display only; never used for LOAD or inventory).
       Accepts ['product'=>'R95','source'=>'E22','qty'=>2000] and stores it compactly as p / s / q. */
    $uses = [];
    foreach ((array)($t['uses'] ?? []) as $u) {
        $p = strtoupper(trim((string)($u['product'] ?? ($u['p'] ?? ''))));
        $sk = strtoupper(trim((string)($u['source'] ?? ($u['s'] ?? ''))));
        $q = rls_qty($u['qty'] ?? ($u['q'] ?? 0));
        if ($q > 0 && in_array($p, ['R95', 'R91', 'ADO'], true) && in_array($sk, ['E22', 'E23', 'C24', 'C25'], true)) {
            $uses[] = ['p' => $p, 's' => $sk, 'q' => $q];
        }
    }

    $plate  = strtoupper(trim((string)($t['plate'] ?? '')));
    $hauler = strtoupper(trim((string)($t['hauler'] ?? '')));
    $tid    = trim((string)($t['ticket_id'] ?? ''));
    $now    = new DateTime('now', new DateTimeZone(RLS_TZ));
    $ts     = $now->getTimestamp();
    /* LOADING DATE / TIME = the date the operator set ON THE TICKET (optional 'date' Y-m-d, 'time' H:i[:s]); kept forever.
       Only when the caller gives none (or an invalid one) the moment of saving is used. */
    $date = trim((string)($t['date'] ?? ''));
    $dd = DateTime::createFromFormat('!Y-m-d', $date, new DateTimeZone(RLS_TZ));
    if (!$dd || $dd->format('Y-m-d') !== $date) { $date = $now->format('Y-m-d'); }
    $time = trim((string)($t['time'] ?? ''));
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time)) { $time = $now->format('H:i:s'); }
    elseif (strlen($time) === 5) { $time .= ':00'; }
    $load   = $bio + $r95 + $r91 + $e22 + $e23 + $c24 + $c25 + $xe + $xc;
    $added  = false;

    rls_io(function (array $rows) use (&$added, $bio, $r95, $r91, $e22, $e23, $c24, $c25, $plate, $hauler, $tid, $date, $time, $ts, $load, $uses, $xe, $xc, $phase, $cfg) {
        // (no purge: earlier days stay in the history)
        // fingerprint: ticket id when available, otherwise identical content within 15 seconds
        $key = $tid !== '' ? 'T' . $tid : 'F' . md5("$plate|$hauler|$bio|$r95|$r91|$e22|$e23|$c24|$c25|$xe|$xc");
        foreach ($rows as $r) {
            if (($r['key'] ?? '') === $key && ($tid !== '' || $ts - (int)($r['ts'] ?? 0) < 15)) return $rows;
        }
        $rows[] = ['key' => $key, 'ticket' => $tid, 'day' => $date, 'date' => $date, 'time' => $time, 'ts' => $ts, 'load' => $load,
                   'plate' => $plate, 'hauler' => $hauler, 'bio' => $bio, 'r95' => $r95, 'r91' => $r91,
                   'e22' => $e22, 'e23' => $e23, 'c24' => $c24, 'c25' => $c25, 'uses' => $uses,
                   'phase' => $phase, 'cfg' => $cfg, 'xe' => $xe, 'xc' => $xc];
        $added = true;
        return $rows;
    });
    return $added;
}

/* One stored row -> the array the planner uses. LOAD is always computed here from the stored quantities (the stored 'load' is only a record).
   Phase, physical tank configuration ('cfg') and product->source split ('uses') are returned exactly as they were saved. */
function rls_row_out(array $r): array {
    $tz = new DateTimeZone(RLS_TZ); $ts = (int)($r['ts'] ?? 0);
    $date = (string)($r['date'] ?? ($r['day'] ?? ''));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $date = $ts > 0 ? (new DateTime('@' . $ts))->setTimezone($tz)->format('Y-m-d') : ''; }
    $time = (string)($r['time'] ?? '');
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) { $time = $ts > 0 ? (new DateTime('@' . $ts))->setTimezone($tz)->format('H:i:s') : ''; }
    $b = (int)($r['bio'] ?? 0); $p = (int)($r['r95'] ?? 0); $u = (int)($r['r91'] ?? 0);
    $e22 = (int)($r['e22'] ?? 0); $e23 = (int)($r['e23'] ?? 0); $c24 = (int)($r['c24'] ?? 0); $c25 = (int)($r['c25'] ?? 0);
    $xe = (int)($r['xe'] ?? 0); $xc = (int)($r['xc'] ?? 0);
    $ph = $r['phase'] ?? null; $ph = ($ph === 1 || $ph === 2) ? $ph : null;   /* rows saved before the phase update: null, never invented */
    return ['ticket' => (string)($r['ticket'] ?? ''), 'date' => $date, 'time' => $time, 'ts' => $ts,
            'plate' => (string)($r['plate'] ?? ''), 'hauler' => (string)($r['hauler'] ?? ''),
            'bio' => $b, 'r95' => $p, 'r91' => $u, 'e22' => $e22, 'e23' => $e23, 'c24' => $c24, 'c25' => $c25,
            'xe' => $xe, 'xc' => $xc, 'phase' => $ph, 'cfg' => is_array($r['cfg'] ?? null) ? $r['cfg'] : null,
            'uses' => is_array($r['uses'] ?? null) ? $r['uses'] : [],   /* rows saved before this change have none */
            'load' => $b + $p + $u + $e22 + $e23 + $c24 + $c25 + $xe + $xc];   /* source litres are part of the load, not on top of it */
}

/* ALL completed loads (every day), NEWEST loading date/time first, ready for display. */
function rls_all(): array {
    try { $rows = rls_io(); } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } return []; }
    $out = [];
    foreach ($rows as $r) { if (is_array($r)) { $out[] = rls_row_out($r); } }
    usort($out, function ($a, $b) {
        return [$b['date'], $b['time'], (int)$b['ticket'], $b['ts']] <=> [$a['date'], $a['time'], (int)$a['ticket'], $a['ts']];
    });
    return $out;
}

/* Distinct loading dates (Y-m-d) that really exist in the history, newest first. */
function rls_dates(): array {
    $d = [];
    foreach (rls_all() as $r) { if ($r['date'] !== '') { $d[$r['date']] = true; } }
    $k = array_keys($d); rsort($k);
    return $k;
}

/* Completed loads of ONE date (Y-m-d), newest first. Kept for callers that still want "today": rls_day(rls_today_key()). */
function rls_day(string $date): array {
    return array_values(array_filter(rls_all(), fn($r) => $r['date'] === $date));
}
function rls_today(): array { return rls_day(rls_today_key()); }

/* Removes ONLY the row(s) of one ticket (matched by ticket id, any day). Every other row is kept.
   Safe to call twice: the second call finds nothing and changes nothing. Returns number of rows removed. */
function rls_remove_ticket($ticketId): int {
    $tid = trim((string)$ticketId);
    if ($tid === '') return 0;
    $removed = 0;
    rls_io(function (array $rows) use ($tid, &$removed) {
        $keep = [];
        foreach ($rows as $r) {
            if ((string)($r['ticket'] ?? '') === $tid || (string)($r['key'] ?? '') === 'T' . $tid) { $removed++; continue; }
            $keep[] = $r;
        }
        return $removed > 0 ? $keep : null;                  /* null = leave the file untouched */
    });
    return $removed;
}