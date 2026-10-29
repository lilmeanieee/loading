<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Throwable;

class UserPresenceController extends LegacyController
{
    protected array $libs = ['common_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            app_init();

            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                header('Allow: POST');
                echo json_encode(['ok' => false]);
                pf_exit();
            }

            $username = trim((string)($_SESSION['user_id'] ?? ''));
            if ($username === '') {
                http_response_code(401);
                echo json_encode(['ok' => false]);
                pf_exit();
            }

            // Heartbeats update online presence but MUST NOT refresh last_activity;
            // otherwise a background tab would prevent the inactivity timeout forever.
            $now = time();
            $started = (int)($_SESSION['session_started_at'] ?? $now);
            $lastActivity = (int)($_SESSION['last_activity'] ?? $started);
            $expired = ($now - $lastActivity > SEC_IDLE_TIMEOUT) || ($now - $started > SEC_ABSOLUTE_TIMEOUT);

            if ($expired) {
                $reason = ($now - $lastActivity > SEC_IDLE_TIMEOUT) ? 'idle_timeout' : 'absolute_timeout';
                sec_audit('SESSION_TIMEOUT', 'SUCCESS', $username, ['reason' => $reason]);
                try {
                    $st = pafuel_db()->prepare('DELETE FROM user_presence WHERE LOWER(username)=LOWER(?)');
                    $st->execute([$username]);
                } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }}
                $_SESSION = [];
                if (true) pf_session_destroy();
                http_response_code(401);
                echo json_encode(['ok' => false, 'expired' => true]);
                pf_exit();
            }

            // Do not allow disabled/deleted accounts to remain online.
            try {
                $users = app_users_load();
                $key = strtolower($username);
                if (!isset($users[$key]) || ($users[$key]['status'] ?? 'INACTIVE') !== 'ACTIVE') {
                    try {
                        $st = pafuel_db()->prepare('DELETE FROM user_presence WHERE LOWER(username)=LOWER(?)');
                        $st->execute([$username]);
                    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }}
                    $_SESSION = [];
                    if (true) pf_session_destroy();
                    http_response_code(401);
                    echo json_encode(['ok' => false]);
                    pf_exit();
                }
            } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                http_response_code(503);
                echo json_encode(['ok' => false]);
                pf_exit();
            }

                        if (($_POST['active'] ?? '') === '1') { sec_touch_activity(); }   /* the browser saw the user move / click / type since the last heartbeat */
            $page = basename((string)($_POST['page'] ?? ''));
            try {
                $db = pafuel_db();
                $db->exec("CREATE TABLE IF NOT EXISTS user_presence (username VARCHAR(30) NOT NULL PRIMARY KEY, last_seen DATETIME NOT NULL, current_page VARCHAR(120) NOT NULL DEFAULT '', INDEX idx_user_presence_last_seen (last_seen)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                $st = $db->prepare("INSERT INTO user_presence (username, last_seen, current_page) VALUES (?, NOW(), ?) ON DUPLICATE KEY UPDATE last_seen=NOW(), current_page=VALUES(current_page)");
                $st->execute([$username, substr($page, 0, 120)]);
                echo json_encode(['ok' => true]);
            } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                error_log('PA FUEL presence heartbeat: ' . $e->getMessage());
                http_response_code(503);
                echo json_encode(['ok' => false]);
            }
            return null;
        });
    }
}
