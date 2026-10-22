<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PDO;
use Throwable;

class UsersController extends LegacyController
{
    protected array $libs = ['common_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            $pfPre = '';

            app_require_admin();

            /* Lightweight live-presence feed for the administrator's Users page. */
            if (($_GET['presence'] ?? '') === '1') {
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                try {
                    $db = pafuel_db();
                    // Initialize the table before querying it, including for AJAX refresh requests.
                    $db->exec("CREATE TABLE IF NOT EXISTS user_presence (username VARCHAR(30) NOT NULL PRIMARY KEY, last_seen DATETIME NOT NULL, current_page VARCHAR(120) NOT NULL DEFAULT '', INDEX idx_user_presence_last_seen (last_seen)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                    $st = $db->query("SELECT LOWER(username) AS username FROM user_presence WHERE last_seen >= (NOW() - INTERVAL 120 SECOND)");
                    echo json_encode(['ok' => true, 'online' => array_column($st->fetchAll(PDO::FETCH_ASSOC), 'username')]);
                } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                    echo json_encode(['ok' => false, 'online' => []]);
                }
                pf_exit();
            }

            /* The presence table is created automatically the first time an administrator opens User Management. */
            try {
                pafuel_db()->exec("CREATE TABLE IF NOT EXISTS user_presence (username VARCHAR(30) NOT NULL PRIMARY KEY, last_seen DATETIME NOT NULL, current_page VARCHAR(120) NOT NULL DEFAULT '', INDEX idx_user_presence_last_seen (last_seen)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                error_log('PA FUEL presence table setup: ' . $e->getMessage());
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!app_csrf_ok()) { http_response_code(400); pf_exit('Invalid request.'); }
                $a = (string)($_POST['action'] ?? '');
                $me = strtolower((string)$_SESSION['user_id']);
                if ($a === 'save') {
                    $orig = strtolower(trim((string)($_POST['orig'] ?? '')));
                    $un = app_clean((string)($_POST['username'] ?? ''), 30); $name = strtoupper(app_clean((string)($_POST['name'] ?? ''), 60));
                    $role = (string)($_POST['role'] ?? ''); if (!in_array($role, ['admin', 'staff', 'operator', 'monitoring_officer', 'fuel_operations_analyst'], true)) { $role = 'operator'; }
                    $status = (($_POST['status'] ?? '') === 'INACTIVE') ? 'INACTIVE' : 'ACTIVE';
                    $email = trim((string)($_POST['email'] ?? ''));
                    $pw = (string)($_POST['password'] ?? '');
                    $res = app_users_locked(function () use ($orig, $un, $name, $role, $status, $email, $pw, $me) {
                        if (!preg_match('/^[A-Za-z0-9_.\-]{3,30}$/', $un)) { return 'Username must be 3-30 letters/numbers (._- allowed).'; }
                        if ($name === '') { return 'Full name is required.'; }
                        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { return 'Please enter a valid email address.'; }
                        $users = app_users_load(); $k = strtolower($un); $oldRole = '';
                        if ($orig === '') {
                            if (isset($users[$k])) { return 'Username already exists.'; }
                            if (strlen($pw) < 6) { return 'Password must be at least 6 characters.'; }
                            $users[$k] = ['username' => $un, 'hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => $role, 'name' => $name, 'email' => $email, 'status' => $status];
                        } else {
                            if (!isset($users[$orig])) { return 'User not found.'; }
                            if ($k !== $orig) { return 'Username cannot be changed.'; }
                            if ($pw !== '' && strlen($pw) < 6) { return 'Password must be at least 6 characters.'; }
                            $oldRole = isset($users[$orig]) ? $users[$orig]['role'] : ''; $u = $users[$orig]; $u['role'] = $role; $u['name'] = $name; $u['email'] = $email; $u['status'] = $status;
                            if ($pw !== '') { $u['hash'] = password_hash($pw, PASSWORD_DEFAULT); }
                            $users[$orig] = $u;
                            $admins = 0; foreach ($users as $x) { if ($x['role'] === 'admin' && $x['status'] === 'ACTIVE') { $admins++; } }
                            if ($admins < 1) { return 'At least one active administrator is required.'; }
                        }
                        app_users_save($users); sec_audit($orig === '' ? 'USER_CREATED' : 'USER_UPDATED','SUCCESS',$me,['target_type'=>'user','target_id'=>$un,'role'=>$role]); if ($orig !== '' && $oldRole !== $role) sec_audit('ROLE_CHANGED','SUCCESS',$me,['target_type'=>'user','target_id'=>$un,'old_role'=>$oldRole,'role'=>$role]); return null;
                    });
                    if ($res) { app_flash($res, 'err'); app_go('users.php?' . ($orig !== '' ? 'edit=' . urlencode($orig) : 'new=1')); }
                    app_flash('User saved.'); app_go('users.php');
                }
                if ($a === 'delete') {
                    $k = strtolower((string)($_POST['username'] ?? ''));
                    $res = app_users_locked(function () use ($k, $me) {
                        $users = app_users_load();
                        if (!isset($users[$k])) { return 'User not found.'; }
                        if ($k === $me) { return 'You cannot delete your own account.'; }
                        unset($users[$k]);
                        $admins = 0; foreach ($users as $x) { if ($x['role'] === 'admin' && $x['status'] === 'ACTIVE') { $admins++; } }
                        if ($admins < 1) { return 'At least one active administrator is required.'; }
                        $db=pafuel_db(); $db->beginTransaction(); try { $st=$db->prepare('DELETE FROM users WHERE LOWER(username)=LOWER(?)'); $st->execute([$k]); $db->commit(); } catch(Throwable $e) { if ($e instanceof \PfExit) { throw $e; } if($db->inTransaction())$db->rollBack(); throw $e; } sec_audit('USER_DELETED','SUCCESS',$me,['target_type'=>'user','target_id'=>$k]); return 'ok';
                    });
                    if ($res === 'ok') { app_flash('User deleted.'); } else { app_flash($res, 'err'); }
                    app_go('users.php');
                }
                app_go('users.php');
            }
            $users = app_users_load();
            $onlineUsers = [];
            try { $presenceStmt = pafuel_db()->query("SELECT LOWER(username) AS username FROM user_presence WHERE last_seen >= (NOW() - INTERVAL 120 SECOND)"); $onlineUsers = array_fill_keys(array_column($presenceStmt->fetchAll(PDO::FETCH_ASSOC), 'username'), true); } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } $onlineUsers = []; }
            $edit = strtolower((string)($_GET['edit'] ?? ''));
            $isNew = !empty($_GET['new']);
            $currentUser = strtolower((string)($_SESSION['user_id'] ?? ''));
            $totalUsers = count($users);
            $activeUsers = 0;
            $inactiveUsers = 0;
            $adminUsers = 0;
            foreach ($users as $item) {
                if (($item['status'] ?? 'ACTIVE') === 'ACTIVE') {
                    $activeUsers++;
                    if (($item['role'] ?? '') === 'admin') $adminUsers++;
                } else {
                    $inactiveUsers++;
                }
            }

            $pfPre .= app_flash_html();
            return $this->page('users', get_defined_vars(), 'Users', 'users');
        });
    }
}
