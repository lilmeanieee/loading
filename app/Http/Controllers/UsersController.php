<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PDO;
use Throwable;

class UsersController extends LegacyController
{
    protected array $libs = ['common_lib', 'registration_lib'];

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

            /* Registration requests table (created on first use, like the presence table). */
            try { reg_ensure_table(); } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                error_log('PA FUEL registration table setup: ' . $e->getMessage());
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!app_csrf_ok()) { http_response_code(400); pf_exit('Invalid request.'); }
                $a = (string)($_POST['action'] ?? '');
                $me = strtolower((string)$_SESSION['user_id']);
                if ($a === 'save') {
                    $orig = strtolower(trim((string)($_POST['orig'] ?? '')));
                    $un = app_clean((string)($_POST['username'] ?? ''), 30); $name = strtoupper(app_clean((string)($_POST['name'] ?? ''), 60));
                    $role = (string)($_POST['role'] ?? ''); if (!in_array($role, app_assignable_roles(), true)) { $role = 'operator'; }
                    $status = (($_POST['status'] ?? '') === 'INACTIVE') ? 'INACTIVE' : 'ACTIVE';
                    $email = trim((string)($_POST['email'] ?? ''));
                    $pw = (string)($_POST['password'] ?? '');
                    $res = app_users_locked(function () use ($orig, $un, $name, $role, $status, $email, $pw, $me) {
                        if (!preg_match('/^[A-Za-z0-9_.\-]{3,30}$/', $un)) { return 'Username must be 3-30 letters/numbers (._- allowed).'; }
                        if ($name === '') { return 'Full name is required.'; }
                        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { return 'Please enter a valid email address.'; }
                        $users = app_users_load(); $k = strtolower($un); $oldRole = ''
                        ;
                        if ($orig !== '' && (($users[$orig]['role'] ?? '') === 'developer') && !app_is_developer_mode()) { return 'Access denied.'; }
                        if ($orig !== '' && $orig === $me && (($users[$orig]['role'] ?? '') === 'developer') && $role !== 'developer') { return 'You cannot remove your own Developer role.'; }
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
                        if (($users[$k]['role'] ?? '') === 'developer' && !app_is_developer_mode()) { return 'Access denied.'; }
                        if ($k === $me) { return 'You cannot delete your own account.'; }
                        unset($users[$k]);
                        $admins = 0; foreach ($users as $x) { if ($x['role'] === 'admin' && $x['status'] === 'ACTIVE') { $admins++; } }
                        if ($admins < 1) { return 'At least one active administrator is required.'; }
                        $db=pafuel_db(); $db->beginTransaction(); try { $st=$db->prepare('DELETE FROM users WHERE LOWER(username)=LOWER(?)'); $st->execute([$k]); $db->commit(); } catch(Throwable $e) { if ($e instanceof \PfExit) { throw $e; } if($db->inTransaction())$db->rollBack(); throw $e; } sec_audit('USER_DELETED','SUCCESS',$me,['target_type'=>'user','target_id'=>$k]); return 'ok';
                    });
                    if ($res === 'ok') { app_flash('User deleted.'); } else { app_flash($res, 'err'); }
                    app_go('users.php');
                }

                /* ---- Registration requests: approve (assign role + username) / reject (with reason) / remove ---- */
                if ($a === 'approve_request') {
                    $rid = (int)($_POST['rid'] ?? 0);
                    $un = app_clean((string)($_POST['username'] ?? ''), 30);
                    $role = (string)($_POST['role'] ?? '');
                    $res = app_users_locked(function () use ($rid, $un, $role, $me) {
                        $r = reg_get($rid);
                        if (!$r) { return 'Request not found.'; }
                        if ($r['status'] !== 'PENDING') { return 'This request is not waiting for review.'; }
                        if (!array_key_exists($role, reg_roles())) { return 'Please assign a role to the new account.'; }
                        if (!preg_match('/^[A-Za-z0-9_.\-]{3,30}$/', $un)) { return 'Username must be 3-30 letters/numbers (._- allowed).'; }
                        $users = app_users_load();
                        if (isset($users[strtolower($un)])) { return 'That username is already taken. Please choose another one.'; }
                        $db = pafuel_db(); $db->beginTransaction();
                        try {
                            $db->prepare('INSERT INTO users(username,password_hash,role,full_name,email,status) VALUES(?,?,?,?,?,?)')
                               ->execute([$un, $r['password_hash'], $role, strtoupper(app_clean((string)$r['full_name'], 60)), $r['email'], 'ACTIVE']);
                            $db->prepare("UPDATE account_requests SET status='APPROVED', reviewed_at=NOW(), reviewed_by=?, assigned_role=?, assigned_username=?, reject_reason=NULL WHERE id=?")
                               ->execute([$me, $role, $un, $rid]);
                            $db->commit();
                        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } if ($db->inTransaction()) { $db->rollBack(); } throw $e; }
                        sec_audit('ACCOUNT_REQUEST_APPROVED', 'SUCCESS', $me, ['target_type' => 'user', 'target_id' => $un, 'role' => $role]);
                        sec_audit('USER_CREATED', 'SUCCESS', $me, ['target_type' => 'user', 'target_id' => $un, 'role' => $role]);
                        return 'ok';
                    });
                    if ($res !== 'ok') { app_flash($res, 'err'); app_go('users.php?tab=requests'); }
                    $r = reg_get($rid);
                    $roleLabel = explode(' — ', (string)(reg_roles()[$role] ?? $role))[0];
                    $mailed = !sec_local_skip_otp() && reg_mail_notice((string)$r['email'], 'PA FUEL 118 - Your account was approved',
                        'Hello ' . $r['full_name'] . ",\r\n\r\nYour PA FUEL 118 account request has been approved.\r\n\r\nRole: " . $roleLabel . "\r\nSign in with your email address (" . $r['email'] . ') or your username (' . $un . ") and the password you chose when you registered.\r\n");
                    app_flash('Account approved for ' . $r['full_name'] . ' as ' . $roleLabel . '.' . ($mailed ? ' A notification email was sent.' : ' No notification email was sent, so please let them know they can sign in.'));
                    app_go('users.php?tab=requests');
                }
                if ($a === 'reject_request') {
                    $rid = (int)($_POST['rid'] ?? 0);
                    $reason = app_clean((string)($_POST['reason'] ?? ''), 300);
                    $r = reg_get($rid);
                    if (!$r || $r['status'] !== 'PENDING') { app_flash('This request is not waiting for review.', 'err'); app_go('users.php?tab=requests'); }
                    if (function_exists('mb_strlen') ? mb_strlen($reason) < 3 : strlen($reason) < 3) { app_flash('Please enter a reason for rejecting the request.', 'err'); app_go('users.php?tab=requests'); }
                    pafuel_db()->prepare("UPDATE account_requests SET status='REJECTED', reviewed_at=NOW(), reviewed_by=?, reject_reason=?, assigned_role=NULL, assigned_username=NULL WHERE id=?")->execute([$me, $reason, $rid]);
                    sec_audit('ACCOUNT_REQUEST_REJECTED', 'SUCCESS', $me, ['target_type' => 'registration', 'target_id' => (string)$rid]);
                    $mailed = !sec_local_skip_otp() && reg_mail_notice((string)$r['email'], 'PA FUEL 118 - Your account request was not approved',
                        'Hello ' . $r['full_name'] . ",\r\n\r\nYour PA FUEL 118 account request was not approved.\r\n\r\nReason: " . $reason . "\r\n\r\nIf you think this is a mistake, you can submit a new request or contact an administrator.\r\n");
                    app_flash('Request from ' . $r['full_name'] . ' was rejected.' . ($mailed ? ' A notification email was sent.' : ''));
                    app_go('users.php?tab=requests&rf=rejected');
                }
                if ($a === 'delete_request') {
                    $rid = (int)($_POST['rid'] ?? 0);
                    pafuel_db()->prepare("DELETE FROM account_requests WHERE id=? AND status<>'PENDING'")->execute([$rid]);
                    app_flash('Request removed.');
                    app_go('users.php?tab=requests&rf=' . urlencode(strtolower((string)($_POST['rf'] ?? 'all'))));
                }
                app_go('users.php');
            }
            $users = app_users_load();
            if (!app_is_developer_mode()) { $users = array_filter($users, fn ($u) => ($u['role'] ?? '') !== 'developer'); }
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

            /* ---- Registration requests tab ---- */
            $tab = (($_GET['tab'] ?? '') === 'requests') ? 'requests' : 'accounts';
            $rf = strtolower((string)($_GET['rf'] ?? 'pending'));
            if (!in_array($rf, ['pending', 'rejected', 'approved', 'unverified', 'all'], true)) { $rf = 'pending'; }
            $regCounts = ['pending' => 0, 'rejected' => 0, 'approved' => 0, 'unverified' => 0];
            $regRows = [];
            $regRoles = reg_roles();
            try {
                foreach (pafuel_db()->query('SELECT status, COUNT(*) AS n FROM account_requests GROUP BY status') as $c) {
                    $regCounts[strtolower((string)$c['status'])] = (int)$c['n'];
                }
                if ($tab === 'requests') {
                    if ($rf === 'all') { $q = pafuel_db()->query('SELECT * FROM account_requests ORDER BY created_at DESC, id DESC LIMIT 300'); }
                    else { $q = pafuel_db()->prepare('SELECT * FROM account_requests WHERE status=? ORDER BY created_at DESC, id DESC LIMIT 300'); $q->execute([strtoupper($rf)]); }
                    $regRows = $q->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($regRows as $i => $rr) { if ($rr['status'] === 'PENDING') { $regRows[$i]['suggest'] = trim((string)($rr['requested_username'] ?? '')) !== '' ? (string)$rr['requested_username'] : reg_suggest_username((string)$rr['email']); } }
                }
            } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL registration list: ' . $e->getMessage()); }

            $pfPre .= app_flash_html();
            return $this->page('users', get_defined_vars(), 'Users', 'users');
        });
    }
}
