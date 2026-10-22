<?php
/* Page-level helper functions/constants moved out of live_status.php */

function live_ticket_products(array $t): string {
    $parts = [];
    foreach ([['R95','R95'],['R91','R91'],['ADO','Biodiesel']] as $p) {
        $v = (int)($t['totals'][$p[0]] ?? 0);
        if ($v > 0) $parts[] = $p[1] . ' — ' . number_format($v) . ' L';
    }
    if (!$parts) {
        $v = (int)($t['totals']['total'] ?? 0);
        if ($v > 0) $parts[] = number_format($v) . ' L';
    }
    return implode(' · ', $parts);
}
