<?php
/* Page-level helper functions/constants moved out of history.php */

/* Phase colours come from tank_store.php (the Loading Planner's own definition). Fallback = the same values, only used if an older tank_store.php is still installed. */
if (!defined('TKS_COLOR_PHASE1')) define('TKS_COLOR_PHASE1', '#4f46e5');

if (!defined('TKS_COLOR_PHASE2')) define('TKS_COLOR_PHASE2', '#00bcd4');

/* =========================================================
   PA FUEL LOADING SYSTEM - ADMIN HISTORY / MONTHLY REPORT
   Reads the existing loading_tickets.txt JSON records.
   ========================================================= */

/* CHANGED: tickets now live in one text file per calendar month
   (e.g. "September 1 2026.txt") instead of a single loading_tickets.txt.
   This reads every monthly file, oldest to newest, plus the old
   loading_tickets.txt as a fallback in case it hasn't been migrated yet. */
function pafuel_month_file_map(): array {
    return [
        'January' => 1, 'February' => 2, 'March' => 3, 'April' => 4,
        'May' => 5, 'June' => 6, 'July' => 7, 'August' => 8,
        'September' => 9, 'October' => 10, 'November' => 11, 'December' => 12,
    ];
}

function pafuel_load_all_tickets(): array {
    $out=[]; foreach(pafuel_db()->query("SELECT data_json FROM loading_tickets ORDER BY COALESCE(ticket_date,'9999-12-31'), id") as $r){$x=json_decode($r['data_json'],true); if(is_array($x)&&isset($x['no']))$out[]=$x;} return $out;
}

function hr_full_date_plain($date): string {
    $d = DateTime::createFromFormat('!Y-m-d', (string)$date);
    return $d ? $d->format('F j, Y') : (string)$date;
}

function hr_num($n): string {
    return number_format((int)$n);
}

/* ---- PHASE helpers. A ticket carries the phase it was created in ($t['phase'] = 1 or 2). Tickets saved before the phase
   update have none: they are never given a phase (null), they are only GROUPED with Phase 2 (the original system) for viewing. ---- */
function hr_ticket_phase(array $t): ?int {
    $p = $t['phase'] ?? null;
    return ((string)$p === '1' || (string)$p === '2') ? (int)$p : null;
}

function hr_phase_match(array $t, string $view): bool {
    if ($view === 'all') { return true; }
    $p = hr_ticket_phase($t);
    return $view === '1' ? ($p === 1) : ($p === 2 || $p === null);
}

function hr_phase_text(array $t): string {
    $p = hr_ticket_phase($t);
    return $p === null ? 'NO PHASE' : 'PHASE ' . $p;
}

function hr_phase_badge(array $t): string {
    $p = hr_ticket_phase($t);
    $cls = $p === 1 ? 'ph-b1' : ($p === 2 ? 'ph-b2' : 'ph-b0');
    return '<span class="ph-badge ' . $cls . '">' . h(hr_phase_text($t)) . '</span>';
}

/* Tanks that were used when the ticket was created (stored with the ticket; never rebuilt from the current configuration). */
function hr_tank_text(array $t): string {
    $c = $t['phase_cfg'] ?? null;
    if (!is_array($c) || hr_ticket_phase($t) !== 1) { return ''; }
    $u = is_array($c['used'] ?? null) ? $c['used'] : [];
    $parts = [];
    foreach (['mogas' => 'MOGAS', 'ethanol' => 'ETHANOL', 'diesel' => 'DIESEL', 'cme' => 'CME'] as $k => $lbl) {
        $n = (int)($u[$k] ?? 0);
        if ($n > 0) { $parts[] = $lbl . ' T' . $n; }
    }
    return implode(' · ', $parts);
}

function hr_tank_html(array $t): string {
    $x = hr_tank_text($t);
    if ($x === '') { return ''; }
    $c = $t['phase_cfg'];
    $tip = 'Mogas Tank ' . (int)($c['mogas'] ?? 0) . ', Ethanol Tank ' . (int)($c['ethanol'] ?? 0) . ', Diesel Tank ' . (int)($c['diesel'] ?? 0)
         . ', CME Tank ' . (int)($c['cme'] ?? 0) . ', Tank 9 = ' . (string)($c['t9'] ?? '');
    return '<div class="ph-tanks" title="' . h($tip) . '">' . h($x) . '</div>';
}

function hr_date($date): string {
    if (!$date) return '-';
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d ? $d->format('M d, Y') : $date;
}

function hr_time($ticket): string {
    $created = (string)($ticket['created_at'] ?? '');
    if ($created !== '') {
        $d = DateTime::createFromFormat('Y-m-d H:i:s', $created);
        if ($d) return $d->format('H:i');
    }
    return '-';
}

function hr_full_date($date): string {
    if (!$date) return '-';
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d ? $d->format('F j, Y') : $date;
}
