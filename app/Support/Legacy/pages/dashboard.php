<?php
/* Page-level helper functions/constants moved out of dashboard.php */

/* =========================================================
   LOAD TICKETS
   CHANGED: tickets now live in one text file per calendar month
   (e.g. "September 1 2026.txt") instead of a single loading_tickets.txt.
   This reads every monthly file, oldest to newest, plus the old
   loading_tickets.txt as a fallback in case it hasn't been migrated yet.
   ========================================================= */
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

function pf_ticket_time(array $t): string {
    $raw = (string)($t['created_at'] ?? '');
    if ($raw !== '' && strlen($raw) > 10) {
        try {
            $d = new DateTime($raw, new DateTimeZone('Asia/Manila'));
            return $d->format('h:i A');
        } catch (Exception $e) { if ($e instanceof \PfExit) { throw $e; } /* fall through */ }
    }
    return '';
}

function pf_ticket_products(array $t): string {
    $names = ['R95' => 'R95', 'R91' => 'R91', 'ADO' => 'Biodiesel'];
    $parts = [];
    foreach ($names as $k => $label) {
        $v = (int)($t['totals'][$k] ?? 0);
        if ($v > 0) { $parts[] = $label . ' — ' . number_format($v) . ' L'; }
    }
    if (!$parts) {
        $tot = (int)($t['totals']['total'] ?? 0);
        if ($tot > 0) { $parts[] = number_format($tot) . ' L'; }
    }
    return implode(' · ', $parts);
}
