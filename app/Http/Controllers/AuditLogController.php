<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PDO;

class AuditLogController extends LegacyController
{
    protected array $libs = ['common_lib'];

    public function index(Request $request)
    {
        $this->boot();
        require_once app_path('Support/Legacy/pages/audit_log.php');
        return $this->run($request, function () use ($request) {
            $pfPre = '';

            app_require_admin();

            $db = pafuel_db();

            $q      = trim((string)($_GET['q'] ?? ''));
            $action = trim((string)($_GET['action'] ?? ''));
            $user   = trim((string)($_GET['user'] ?? ''));
            $status = trim((string)($_GET['status'] ?? ''));
            $from   = trim((string)($_GET['from'] ?? ''));
            $to     = trim((string)($_GET['to'] ?? ''));
            $page   = max(1, (int)($_GET['page'] ?? 1));
            $per    = 50;

            $where = [];
            $args  = [];

            if ($q !== '') {
                $where[] = '(username LIKE ? OR action LIKE ? OR ip_address LIKE ? OR target_type LIKE ? OR target_id LIKE ? OR metadata_json LIKE ?)';
                $needle = '%' . $q . '%';
                array_push($args, $needle, $needle, $needle, $needle, $needle, $needle);
            }
            if ($action !== '') {
                $where[] = 'action = ?';
                $args[] = $action;
            }
            if ($user !== '') {
                $where[] = 'username = ?';
                $args[] = $user;
            }
            if (in_array($status, ['SUCCESS', 'FAILED'], true)) {
                $where[] = 'status = ?';
                $args[] = $status;
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
                $where[] = 'event_time >= ?';
                $args[] = $from . ' 00:00:00';
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
                $where[] = 'event_time <= ?';
                $args[] = $to . ' 23:59:59';
            }
            if ($from !== '' && $to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) && $from > $to) {
                [$from, $to] = [$to, $from];
                // Rebuild the date conditions in a predictable order after correcting the range.
                $where = [];
                $args = [];
                if ($q !== '') {
                    $where[] = '(username LIKE ? OR action LIKE ? OR ip_address LIKE ? OR target_type LIKE ? OR target_id LIKE ? OR metadata_json LIKE ?)';
                    $needle = '%' . $q . '%';
                    array_push($args, $needle, $needle, $needle, $needle, $needle, $needle);
                }
                if ($action !== '') { $where[] = 'action = ?'; $args[] = $action; }
                if ($user !== '') { $where[] = 'username = ?'; $args[] = $user; }
                if (in_array($status, ['SUCCESS', 'FAILED'], true)) { $where[] = 'status = ?'; $args[] = $status; }
                $where[] = 'event_time >= ?'; $args[] = $from . ' 00:00:00';
                $where[] = 'event_time <= ?'; $args[] = $to . ' 23:59:59';
            }

            $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

            $st = $db->prepare('SELECT COUNT(*) FROM security_audit_log' . $w);
            $st->execute($args);
            $total = (int)$st->fetchColumn();

            $pages = max(1, (int)ceil($total / $per));
            $page = min($page, $pages);
            $offset = ($page - 1) * $per;

            $st = $db->prepare(
                'SELECT id, event_time, username, action, status, ip_address, user_agent, target_type, target_id, metadata_json
     FROM security_audit_log' . $w . ' ORDER BY event_time DESC, id DESC LIMIT ' . $per . ' OFFSET ' . $offset
            );
            $st->execute($args);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);

            $acts = $db->query("SELECT DISTINCT action FROM security_audit_log WHERE action IS NOT NULL AND action <> '' ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
            $users = $db->query("SELECT DISTINCT username FROM security_audit_log WHERE username IS NOT NULL AND username <> '' ORDER BY username")->fetchAll(PDO::FETCH_COLUMN);

            // Summary cards respect the selected filters, so the counts match the current view.
            $today = date('Y-m-d');
            $summarySql = 'SELECT COUNT(*) AS total,
    SUM(CASE WHEN status = \'SUCCESS\' THEN 1 ELSE 0 END) AS success_count,
    SUM(CASE WHEN status = \'FAILED\' THEN 1 ELSE 0 END) AS failed_count,
    SUM(CASE WHEN event_time >= ? AND event_time < ? THEN 1 ELSE 0 END) AS today_count
    FROM security_audit_log' . $w;
            $summaryArgs = array_merge([$today . ' 00:00:00', date('Y-m-d', strtotime($today . ' +1 day')) . ' 00:00:00'], $args);
            $sum = $db->prepare($summarySql);
            $sum->execute($summaryArgs);
            $stats = $sum->fetch(PDO::FETCH_ASSOC) ?: [];
            $statTotal = (int)($stats['total'] ?? 0);
            $statSuccess = (int)($stats['success_count'] ?? 0);
            $statFailed = (int)($stats['failed_count'] ?? 0);
            $statToday = (int)($stats['today_count'] ?? 0);


            $pfPre .= app_flash_html();
            return $this->page('audit_log', get_defined_vars(), 'Audit Log', 'audit');
        });
    }
}
