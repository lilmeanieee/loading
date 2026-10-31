<?php
/* Migrated from common.php (helpers + layout data) - original logic kept as-is (exit/session/paths adapted for Laravel). */
date_default_timezone_set('Asia/Manila');

const APP_NAME = 'PA FUEL 118';
define('APP_DATA', storage_path('app/pafuel'));   // was __DIR__ . '/data'
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/security.php';

if (!function_exists('h')) { function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
function app_csrf(): string { if (empty($_SESSION['app_csrf'])) { $_SESSION['app_csrf'] = bin2hex(random_bytes(32)); } return $_SESSION['app_csrf']; }
function app_csrf_ok(): bool { $ok=isset($_POST['csrf'], $_SESSION['app_csrf']) && is_string($_POST['csrf']) && hash_equals($_SESSION['app_csrf'], (string)$_POST['csrf']); if(!$ok && $_SERVER['REQUEST_METHOD']==='POST') sec_audit('CSRF_FAILURE','FAILED'); return $ok; }
function app_flash(string $m, string $t = 'ok'): void { $_SESSION['app_flash'] = [$t, $m]; }
function app_flash_html(): string {
    if (empty($_SESSION['app_flash'])) { return ''; }
    $f = $_SESSION['app_flash']; unset($_SESSION['app_flash']);
    return '<div class="pf-toast pf-toast-' . h($f[0]) . '" role="status" aria-live="polite">' . h($f[1]) . '</div><style>.pf-toast{position:fixed;z-index:99999;top:18px;right:18px;max-width:min(360px,calc(100vw - 36px));padding:12px 16px;border-radius:9px;box-shadow:0 8px 28px #0002;font:600 14px/1.4 system-ui,Arial;animation:pfToastIn .22s ease-out both}.pf-toast-ok{background:#e6f5e8;color:#185b2b;border:1px solid #8bc99a}.pf-toast-err{background:#fff0f0;color:#8b1e1e;border:1px solid #e5a2a2}@keyframes pfToastIn{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:translateY(0)}}@keyframes pfToastOut{to{opacity:0;transform:translateY(-8px)}}.pf-toast.pf-toast-hide{animation:pfToastOut .25s ease-in both}</style><script>setTimeout(function(){var n=document.querySelector(".pf-toast");if(n){n.classList.add("pf-toast-hide");setTimeout(function(){n.remove()},260)}},3000);</script>';
}
function app_go(string $url): void { header('Location: ' . $url); pf_exit(); }

/* ---- Users: username|password_hash|role|full name|status ---- */
function app_init(): void {
    try {
        $db = pafuel_db();
        $n = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($n === 0) {
            throw new RuntimeException('The users table exists but contains no accounts. Import database/laragon_import.sql into pa_fuel_118, or restore your users table from backup.');
        }
    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
        error_log('PA FUEL initialization failure: ' . $e->getMessage());
        http_response_code(500);
        $isLocal = in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true);
        if ($isLocal) {
            $detail = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            pf_exit('<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>PA FUEL 118 - Local Setup Error</title><body style="font:16px Segoe UI,Arial,sans-serif;background:#f2f4f1;padding:24px;color:#222"><main style="max-width:760px;margin:6vh auto;background:#fff;padding:26px;border-radius:10px;border:1px solid #ddd"><h2 style="color:#a22">PA FUEL 118 could not start</h2><p><b>Local diagnostic:</b></p><pre style="white-space:pre-wrap;background:#f7f7f7;padding:14px;border-radius:6px">' . $detail . '</pre><h3>Check these items</h3><ol><li>Start MySQL in Laragon.</li><li>Open phpMyAdmin and confirm the database is named <code>pa_fuel_118</code>.</li><li>Import <code>jan3/database/laragon_import.sql</code> into the database. The file itself creates/selects <code>pa_fuel_118</code>.</li><li>Confirm <code>database/config.local.php</code> matches your local MySQL host, username, password, and database name.</li><li>Refresh this page. If it still fails, use the diagnostic message above to identify the missing table or connection issue.</li></ol><p style="color:#666;font-size:13px">Detailed errors are shown only for requests coming from this computer. Remote visitors still receive a generic error.</p></main></body></html>');
        }
        pf_exit('The system is temporarily unavailable. Please contact an administrator.');
    }
}
function app_users_load(): array {
    $allowedRoles = ['admin', 'staff', 'operator', 'monitoring_officer', 'fuel_operations_analyst', 'developer'];
    $out=[];
    foreach (pafuel_db()->query("SELECT username,password_hash,role,full_name,email,status FROM users ORDER BY username") as $r) {
        $role = strtolower((string)$r['role']);
        if (!in_array($role, $allowedRoles, true)) { $role = 'operator'; }
        $out[strtolower($r['username'])] = ['username'=>$r['username'],'hash'=>$r['password_hash'],'role'=>$role,'name'=>$r['full_name'],'email'=>(string)($r['email']??''),'status'=>($r['status']==='INACTIVE'?'INACTIVE':'ACTIVE')];
    }
    return $out;
}
function app_users_save(array $users): void {
    $db=pafuel_db(); $db->beginTransaction(); try { $st=$db->prepare("INSERT INTO users(username,password_hash,role,full_name,email,status) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),role=VALUES(role),full_name=VALUES(full_name),email=VALUES(email),status=VALUES(status)"); foreach($users as $u){$st->execute([$u['username'],$u['hash'],$u['role'],$u['name'],$u['email']??'',$u['status']]);} $db->commit(); } catch(Throwable $e){ if ($e instanceof \PfExit) { throw $e; }$db->rollBack();throw $e;}
}
function app_users_locked(callable $fn) { return $fn(); }
function app_clean(string $s, int $max = 60): string {
    $s = trim(preg_replace('/[\x00-\x1F|]+/', ' ', $s));
    return function_exists('mb_substr') ? mb_substr($s, 0, $max) : substr($s, 0, $max);
}

/* ---- Session ---- */
function app_login(array $u): void {
    pf_session_regenerate();
    $_SESSION['user_id'] = $u['username']; $_SESSION['username'] = $u['username'];
    $_SESSION['name'] = $u['name']; $_SESSION['role'] = $u['role'];
    $_SESSION['security_verified_at'] = time();
    $_SESSION['session_started_at'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['app_csrf'] = bin2hex(random_bytes(32));
        $_SESSION['app_csrf'] = bin2hex(random_bytes(32));
    unset($_SESSION['view_as']);
    // Mark the account online immediately after authentication (including successful OTP).
    try {
        $db = pafuel_db();
        $db->exec("CREATE TABLE IF NOT EXISTS user_presence (username VARCHAR(30) NOT NULL PRIMARY KEY, last_seen DATETIME NOT NULL, current_page VARCHAR(120) NOT NULL DEFAULT '', INDEX idx_user_presence_last_seen (last_seen)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $st = $db->prepare("INSERT INTO user_presence (username, last_seen, current_page) VALUES (?, NOW(), ?) ON DUPLICATE KEY UPDATE last_seen=NOW(), current_page=VALUES(current_page)");
        $st->execute([(string)$u['username'], 'dashboard.php']);
    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL presence login update: ' . $e->getMessage()); }
}

/* ---- Developer role ---- */
const APP_VIEW_AS_ROLES = ['admin', 'operator', 'staff', 'monitoring_officer', 'fuel_operations_analyst'];
function app_is_real_developer(): bool { return ($_SESSION['real_role'] ?? '') === 'developer'; }
function app_is_developer_mode(): bool { return ($_SESSION['role'] ?? '') === 'developer'; }
function app_assignable_roles(): array { return array_merge(APP_VIEW_AS_ROLES, app_is_developer_mode() ? ['developer'] : []); }
function app_is_admin(): bool { return in_array($_SESSION['role'] ?? '', ['admin', 'developer'], true); }
function app_is_staff(): bool { return ($_SESSION['role'] ?? '') === 'staff'; }
function app_is_operator(): bool { return ($_SESSION['role'] ?? '') === 'operator'; }
function app_is_monitoring_officer(): bool { return ($_SESSION['role'] ?? '') === 'monitoring_officer'; }
function app_is_fuel_operations_analyst(): bool { return ($_SESSION['role'] ?? '') === 'fuel_operations_analyst'; }
function app_is_readonly_monitor(): bool { return app_is_monitoring_officer() || app_is_fuel_operations_analyst(); }
/* Staff and monitoring roles are restricted to an explicit allowlist on the server. */
const APP_MONITORING_PAGES = ['dashboard.php', 'switch_role.php', 'history.php', 'messages.php', 'account.php', 'logout.php', 'reauth.php', 'fuel_tank_loading_planner.php', 'scada.php', 'scada_data.php', 'live_status.php'];
const APP_ANALYST_PAGES = ['dashboard.php', 'switch_role.php', 'history.php', 'messages.php', 'account.php', 'logout.php', 'reauth.php', 'fuel_tank_loading_planner.php', 'scada.php', 'scada_data.php', 'live_status.php'];
/* Staff may open ONLY these scripts (Authority to Withdraw, Change Password, Logout). Everything else is refused server-side. */
const APP_STAFF_PAGES = [
    'dashboard.php',
    'switch_role.php',
    'authority_withdraw.php',
    'authority_doc.php',
    'authority_file.php',
    'messages.php',
    'account.php',
    'logout.php'
];
function app_require_login(): void {
    app_init();
    if (empty($_SESSION['user_id'])) { app_go('login.php'); }
    if (!sec_session_valid()) {
        $expiredUser = (string)($_SESSION['user_id'] ?? '');
        $started = (int)($_SESSION['session_started_at'] ?? time());
        $lastActivity = (int)($_SESSION['last_activity'] ?? $started);
        $reason = (time() - $lastActivity > SEC_IDLE_TIMEOUT) ? 'idle_timeout' : 'absolute_timeout';
        if ($expiredUser !== '') {
            sec_audit('SESSION_TIMEOUT', 'SUCCESS', $expiredUser, ['reason' => $reason]);
            try { $st = pafuel_db()->prepare('DELETE FROM user_presence WHERE LOWER(username)=LOWER(?)'); $st->execute([$expiredUser]); } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }}
        }
        $_SESSION=[]; if(true) pf_session_destroy(); app_go('login.php?expired=1');
    }
    if (sec_needs_reauth() && basename((string)(pf_script_name() ?? '')) !== 'reauth.php') {
        if (sec_is_poll()) {   /* background polling must not redirect or email a code while nobody is at the screen */
            http_response_code(401); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => false, 'reauth' => true]); pf_exit();
        }
        $_SESSION['reauth_return'] = basename((string)(pf_script_name() ?? 'dashboard.php')) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
        app_go('reauth.php');
    }
    $users = app_users_load(); $k = strtolower((string)$_SESSION['user_id']);
    if (!isset($users[$k]) || $users[$k]['status'] !== 'ACTIVE') { pf_session_destroy(); app_go('login.php'); }
        $_SESSION['real_role'] = $users[$k]['role'];
    $viewAs = (string)($_SESSION['view_as'] ?? '');
    $_SESSION['role'] = ($users[$k]['role'] === 'developer' && in_array($viewAs, APP_VIEW_AS_ROLES, true)) ? $viewAs : $users[$k]['role'];
    if ($users[$k]['role'] !== 'developer') { unset($_SESSION['view_as']); }
    $_SESSION['name'] = $users[$k]['name']; $_SESSION['email'] = $users[$k]['email'] ?? '';
    $currentPage = basename((string)(pf_script_name() ?? ''));
    if ($_SESSION['role'] === 'staff' && !in_array($currentPage, APP_STAFF_PAGES, true)) {
        app_go('authority_withdraw.php');   /* staff are confined to the Authority to Withdraw module */
    }
    if (app_is_monitoring_officer() && !in_array($currentPage, APP_MONITORING_PAGES, true)) {
        app_go('dashboard.php');
    }
    if (app_is_fuel_operations_analyst() && !in_array($currentPage, APP_ANALYST_PAGES, true)) {
        app_go('dashboard.php');
    }
}
function app_require_history_view(): void {
    app_require_login();
    if (!app_is_admin() && !app_is_readonly_monitor()) {
        http_response_code(403); sec_audit('UNAUTHORIZED_ACCESS','FAILED'); pf_exit('Access denied.');
    }
}
/* Authority to Withdraw review (approve / decline): Admin and Operator. */
function app_require_authority_review(): void {
    app_require_login();
    if (!app_is_admin() && !app_is_operator()) { http_response_code(403); sec_audit('UNAUTHORIZED_ACCESS','FAILED'); pf_exit('Access denied.'); }
}
function app_require_staff(): void {
    app_require_login();
    if (!app_is_staff() && !app_is_developer_mode())  { http_response_code(403); sec_audit('UNAUTHORIZED_ACCESS','FAILED'); pf_exit('Access denied.'); }
}
function app_require_admin(): void {
    app_require_login();
    if (!app_is_admin()) { http_response_code(403); sec_audit('UNAUTHORIZED_ACCESS','FAILED'); pf_exit('Access denied.'); }
}

/* ---- Unread-message popup items (one entry per sender, newest first) ---- */
function pf_unread_popup_items($db, string $me): string {
    $empty = '<div class="pf-pop-empty">No unread messages.</div>';
    if (!$db || $me === '') { return $empty; }
    try {
        $st = $db->prepare("SELECT m.sender_username,m.message_body,m.attachment_path,m.created_at FROM app_messages m LEFT JOIN app_message_hidden h ON h.message_id=m.id AND h.username=? WHERE m.recipient_username=? AND m.read_at IS NULL AND m.unsent_at IS NULL AND h.message_id IS NULL ORDER BY m.created_at DESC, m.id DESC LIMIT 30");
        $st->execute([$me, $me]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } return $empty; }
    $seen = [];
    foreach ($rows as $r) {
        $k = strtolower((string)$r['sender_username']);
        if (!isset($seen[$k])) { $seen[$k] = $r; }
    }
    if (!$seen) { return $empty; }
    $out = ''; $i = 0;
    foreach ($seen as $r) {
        if (++$i > 5) { break; }
        $body = trim((string)$r['message_body']);
        $txt = $body !== '' ? (function_exists('mb_strimwidth') ? mb_strimwidth($body, 0, 70, '…', 'UTF-8') : substr($body, 0, 70)) : (!empty($r['attachment_path']) ? 'Sent a photo' : '');
        $out .= '<a class="pf-pop-item" href="messages.php?to=' . rawurlencode((string)$r['sender_username']) . '"><strong>' . h($r['sender_username']) . '</strong><span>' . h($txt) . '</span><small>' . h($r['created_at']) . '</small></a>';
    }
    return $out;
}

function pf_layout_data(string $title, string $active = ''): array {
    $pfDb = null;
    /* Sidebar navigation, grouped. Visibility rules are unchanged: staff are confined to the Authority module
       (enforced server-side in app_require_login), only admins see the admin links. */
    $pend = 0; $regPend = 0;
    if (app_is_admin() || app_is_operator()) {
        try { require_once __DIR__ . '/authority_lib.php'; $pend = auth_pending_count(); } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } $pend = 0; }
    }
    if (app_is_admin()) {
        try { require_once __DIR__ . '/registration_lib.php'; $regPend = reg_pending_count(); } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } $regPend = 0; }
    }
    /* Count only messages that are still sent, unread, and visible to this account. */
    $pfUnreadMessages = 0;
    try {
        $pfDb = pafuel_db();
        $pfSt = $pfDb->prepare("SELECT COUNT(DISTINCT m.id) FROM app_messages m LEFT JOIN app_message_hidden h ON h.message_id=m.id AND h.username=? WHERE m.recipient_username=? AND m.read_at IS NULL AND m.unsent_at IS NULL AND h.message_id IS NULL");
        $pfSt->execute([(string)($_SESSION['user_id'] ?? ''), (string)($_SESSION['user_id'] ?? '')]);
        $pfUnreadMessages = (int)$pfSt->fetchColumn();
    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
        error_log('PA FUEL header unread count: '.$e->getMessage());
    }
    if (app_is_developer_mode()) {
        $navGroups = [
            'Workspace'      => [['dashboard', 'dashboard.php', 'Dashboard'], ['ticket', 'loading_ticket.php', 'Loading Ticket']],
            'Operations'     => [['planner', 'fuel_tank_loading_planner.php', 'Fuel Tank Loading'], ['scada', 'scada.php', 'SCADA Monitoring'], ['history', 'history.php', 'History'], ['authority_admin', 'authority_requests.php', 'Authority to Load', $pend], ['authority', 'authority_withdraw.php', 'Authority to Withdraw']],
            'TMR'            => [['tmr', 'tmr.php#tmr', 'TMR Dashboard'], ['tmr_tanks', 'tmr.php#tmr-tanks', 'Sounding & Movement'], ['tmr_log', 'tmr.php#tmr-log', 'Tank Log'], ['tmr_report', 'tmr.php#tmr-report', 'TMR Report']],
            'Administration' => [['users', 'users.php', 'Users', $regPend], ['audit', 'audit_log.php', 'Audit Log'], ['account', 'account.php', 'Change Password'], ['messages', 'messages.php', 'Messages']],
        ];
    } elseif (app_is_staff()) {
        $navGroups = [
            'Workspace'  => [['dashboard', 'dashboard.php', 'Dashboard']],
            'Operations' => [['authority', 'authority_withdraw.php', 'Authority to Withdraw']],
            'Account'    => [['account', 'account.php', 'Change Password'], ['messages', 'messages.php', 'Messages']],
        ];
    } elseif (app_is_monitoring_officer()) {
        $navGroups = [
            'Workspace'  => [['dashboard', 'dashboard.php', 'Dashboard']],
            'Operations' => [['planner', 'fuel_tank_loading_planner.php', 'Fuel Tank Loading'], ['scada', 'scada.php', 'SCADA Monitoring'], ['history', 'history.php', 'History']],
            'Account'    => [['account', 'account.php', 'Change Password'], ['messages', 'messages.php', 'Messages']],
        ];
    } elseif (app_is_fuel_operations_analyst()) {
        $navGroups = [
            'Workspace'  => [['dashboard', 'dashboard.php', 'Dashboard']],
            'Operations' => [['planner', 'fuel_tank_loading_planner.php', 'Fuel Tank Loading'], ['scada', 'scada.php', 'SCADA Monitoring'], ['history', 'history.php', 'History']],
            'Account'    => [['account', 'account.php', 'Change Password'], ['messages', 'messages.php', 'Messages']],
        ];
    } elseif (app_is_admin()) {
        $navGroups = [
            'Workspace'      => [['dashboard', 'dashboard.php', 'Dashboard'], ['ticket', 'loading_ticket.php', 'Loading Ticket']],
            'Operations'     => [['planner', 'fuel_tank_loading_planner.php', 'Fuel Tank Loading'], ['scada', 'scada.php', 'SCADA Monitoring'], ['history', 'history.php', 'History'], ['authority_admin', 'authority_requests.php', 'Authority to Load', $pend]],
            'TMR'            => [['tmr', 'tmr.php#tmr', 'TMR Dashboard'], ['tmr_tanks', 'tmr.php#tmr-tanks', 'Sounding & Movement'], ['tmr_log', 'tmr.php#tmr-log', 'Tank Log'], ['tmr_report', 'tmr.php#tmr-report', 'TMR Report']],
            'Administration' => [['users', 'users.php', 'Users', $regPend], ['audit', 'audit_log.php', 'Audit Log'], ['account', 'account.php', 'Change Password'], ['messages', 'messages.php', 'Messages']],
        ];
    } else {
        $navGroups = [
            'Workspace' => [['dashboard', 'dashboard.php', 'Dashboard'], ['ticket', 'loading_ticket.php', 'Loading Ticket'], ['authority_admin', 'authority_requests.php', 'Authority to Load', $pend]],
            'Account'   => [['account', 'account.php', 'Change Password'], ['messages', 'messages.php', 'Messages']],
        ];
    }
    /* Inline SVG icons (no icon library / network request). */
    $icons = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'ticket'    => '<path d="M3 9a2 2 0 0 0 0 6v3a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-3a2 2 0 0 1 0-6V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1z"/><path d="M14 5v14" stroke-dasharray="2 2.5"/>',
        'planner'   => '<ellipse cx="12" cy="5.5" rx="8" ry="3"/><path d="M4 5.5v13c0 1.7 3.6 3 8 3s8-1.3 8-3v-13"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
        'history'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'scada'     => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M7 12l3-3 3 2 4-4"/><path d="M8 20h8M12 16v4"/>',
        'authority' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="m9 14 2 2 4-4"/>',
        'users'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M18 14.6a6.5 6.5 0 0 1 3.5 5.4"/>',
        'audit'     => '<path d="M12 3 4 6v6c0 4.5 3.2 8 8 9 4.8-1 8-4.5 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'account'   => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'messages'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'tmr'        => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'tmr_tanks'  => '<path d="M5 6c0-1.7 3.1-3 7-3s7 1.3 7 3v12c0 1.7-3.1 3-7 3s-7-1.3-7-3z"/><path d="M5 6c0 1.7 3.1 3 7 3s7-1.3 7-3"/><path d="M12 12v5m0 0-2-2m2 2 2-2"/>',
        'tmr_log'    => '<path d="M8 6h12M8 12h12M8 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'tmr_report' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    ];
    $svg = function (string $k) use ($icons): string {
        $key = ($k === 'authority_admin') ? 'authority' : $k;
        return '<svg class="side-ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($icons[$key] ?? '') . '</svg>';
    };
    $uName = (string)($_SESSION['name'] ?? '');
    $uInit = strtoupper(function_exists('mb_substr') ? mb_substr(trim($uName) ?: '?', 0, 1, 'UTF-8') : substr(trim($uName) ?: '?', 0, 1));
       $uRole = app_is_real_developer() ? 'Developer' : (app_is_admin() ? 'Administrator' : (app_is_staff() ? 'Staff' : (app_is_monitoring_officer() ? 'Monitoring Officer' : (app_is_fuel_operations_analyst() ? 'Fuel Operations Analyst' : 'Operator'))));
        $pfViewAs = null;
    if (app_is_real_developer()) {
        $pfViewAs = ['current' => (string)($_SESSION['role'] ?? 'developer'), 'options' => [
            'admin' => 'Administrator', 'operator' => 'Operator', 'staff' => 'Staff',
            'monitoring_officer' => 'Monitoring Officer', 'fuel_operations_analyst' => 'Fuel Operations Analyst',
        ]];
    }
    return ['pfViewAs' => $pfViewAs, 'pfNavGroups' => $navGroups, 'pfSvg' => $svg, 'pfUName' => $uName, 'pfUInit' => $uInit, 'pfURole' => $uRole, 'pfUnreadMessages' => $pfUnreadMessages, 'pfDb' => $pfDb];}
