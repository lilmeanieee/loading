<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LoginController extends LegacyController
{
    protected array $libs = ['common_lib', 'reset_config', 'reset_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            app_init();
            if (!empty($_SESSION['user_id'])) { app_go('dashboard.php'); }


            // ---- Password recovery (AJAX/JSON). Only active Administrator accounts qualify. ----
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_action'])) {
                if (!app_csrf_ok()) { pr_json(['ok' => false, 'msg' => 'Session expired. Please reload the page.']); }
                $a = (string)$_POST['reset_action'];
                $now = time();
                $R = isset($_SESSION['pw_reset']) && is_array($_SESSION['pw_reset']) ? $_SESSION['pw_reset'] : null;

                if ($a === 'lookup' || $a === 'send') {
                    $username = trim((string)($_POST['username'] ?? ''));
                    if ($username === '' || strlen($username) > 100) {
                        pr_json(['ok' => false, 'msg' => 'Please enter your administrator username.']);
                    }
                    $users = app_users_load();
                    $key = strtolower($username);
                    $u = $users[$key] ?? null;
                    if (!$u || strtolower((string)($u['role'] ?? '')) !== 'admin' || ($u['status'] ?? '') !== 'ACTIVE') {
                        unset($_SESSION['pw_reset_target'], $_SESSION['pw_reset']);
                        pr_json(['ok' => false, 'msg' => 'Access denied. Only an active Administrator account can use password recovery.']);
                    }
                    $email = trim((string)($u['email'] ?? ''));
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        unset($_SESSION['pw_reset_target'], $_SESSION['pw_reset']);
                        pr_json(['ok' => false, 'msg' => 'No valid registered email address was found for this Administrator account. Please contact the system administrator.']);
                    }
                    if ($a === 'lookup') {
                        $_SESSION['pw_reset_target'] = $key;
                        pr_json(['ok' => true, 'email' => pr_mask_email($email)]);
                    }

                    // Sending is allowed only after a successful username lookup in this session.
                    if (strtolower((string)($_SESSION['pw_reset_target'] ?? '')) !== $key) {
                        pr_json(['ok' => false, 'msg' => 'Please verify the administrator username first.']);
                    }
                    $wait = PR_COOLDOWN - ($now - (int)($_SESSION['pw_last_send'] ?? 0));
                    if ($wait > 0) { pr_json(['ok' => false, 'msg' => 'Please wait ' . $wait . ' seconds before requesting another code.', 'cooldown' => $wait]); }
                    if (!pr_throttle('send', 5, 3600, false)) { pr_json(['ok' => false, 'msg' => 'Too many requests. Please try again later.']); }
                    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $salt = bin2hex(random_bytes(16));
                    $_SESSION['pw_last_send'] = $now;
                    pr_throttle('send', 5, 3600, true);
                    sec_audit('PASSWORD_RESET','REQUESTED',$key,['stage'=>'otp_send']);
                    unset($_SESSION['pw_reset']);
        
                    $r = pr_mail($email, $code);
        
                    if ($r !== true) { pr_json(['ok' => false, 'msg' => 'The verification code could not be sent. Please try again later.']); }
                    $_SESSION['pw_reset'] = ['state' => 'CODE_SENT', 'key' => $key, 'salt' => $salt,
                        'hash' => hash_hmac('sha256', $code, $salt), 'exp' => $now + PR_CODE_TTL, 'tries' => 0];
                    pr_json(['ok' => true, 'expires_in' => PR_CODE_TTL, 'cooldown' => PR_COOLDOWN]);
                }

                if ($a === 'verify') {
                    if (!$R || $R['state'] !== 'CODE_SENT') { pr_json(['ok' => false, 'restart' => true, 'msg' => 'Please request a new verification code.']); }
                    if ($now > $R['exp']) { sec_audit('PASSWORD_RESET','FAILED',null,['stage'=>'otp_expired']); unset($_SESSION['pw_reset']); pr_json(['ok' => false, 'expired' => true, 'msg' => 'This verification code has expired.']); }
                    if (!pr_throttle('fail', 15, 900, false)) { pr_json(['ok' => false, 'msg' => 'Too many incorrect attempts. Please try again later.']); }
                    $in = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
                    if (strlen($in) !== 6) { pr_json(['ok' => false, 'msg' => 'Enter the 6-digit verification code.']); }
                    if (hash_equals($R['hash'], hash_hmac('sha256', $in, $R['salt']))) {
                        pf_session_regenerate();
                        $_SESSION['pw_reset'] = ['state' => 'CODE_VERIFIED', 'key' => $R['key'], 'ok_until' => $now + 600];
                        pr_json(['ok' => true]);
                    }
                    pr_throttle('fail', 15, 900, true);
                    $R['tries']++;
                    if ($R['tries'] >= PR_MAX_TRIES) { unset($_SESSION['pw_reset']); pr_json(['ok' => false, 'restart' => true, 'msg' => 'Too many incorrect attempts. Please request a new code.']); }
                    $_SESSION['pw_reset'] = $R;
                    pr_json(['ok' => false, 'msg' => 'Incorrect verification code.']);
                }

                if ($a === 'reset') {
                    if (!$R || $R['state'] !== 'CODE_VERIFIED' || $now > (int)$R['ok_until']) {
                        unset($_SESSION['pw_reset']); pr_json(['ok' => false, 'restart' => true, 'msg' => 'Verification is required. Please request a new code.']);
                    }
                    $pw = (string)($_POST['password'] ?? ''); $cf = (string)($_POST['confirm'] ?? '');
                    if ($pw === '') { pr_json(['ok' => false, 'msg' => 'Password cannot be empty.']); }
                    if (strlen($pw) < 6) { pr_json(['ok' => false, 'msg' => 'New password must be at least 6 characters.']); }
                    if ($pw !== $cf) { pr_json(['ok' => false, 'msg' => 'Passwords do not match.']); }
                    $key = $R['key'];
                    $res = app_users_locked(function () use ($key, $pw) {
                        $users = app_users_load();
                        if (!isset($users[$key]) || strtolower((string)($users[$key]['role'] ?? '')) !== 'admin' || $users[$key]['status'] !== 'ACTIVE' || !filter_var($users[$key]['email'] ?? '', FILTER_VALIDATE_EMAIL)) { return 'Password recovery is unavailable for this account.'; }
                        $users[$key]['hash'] = password_hash($pw, PASSWORD_DEFAULT); app_users_save($users); return null;
                    });
                    if ($res) { pr_json(['ok' => false, 'msg' => $res]); }
                    unset($_SESSION['pw_reset'], $_SESSION['pw_reset_target']);
                    pr_json(['ok' => true]);
                }

                if ($a === 'cancel') { unset($_SESSION['pw_reset'], $_SESSION['pw_reset_target']); pr_json(['ok' => true]); }
                pr_json(['ok' => false, 'msg' => 'Invalid request.']);
            }
            $err = '';
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST['reset_action'])) {
                if (!app_csrf_ok() && empty($_POST['cancel'])) { $err = 'Session expired. Please try again.'; }
                elseif (!empty($_POST['cancel'])) { unset($_SESSION['login_pending']); }
                else {
                    $users = app_users_load(); $k = strtolower(trim((string)($_POST['username'] ?? '')));
                    /* Accounts created through "Request an account" can also sign in with their registered email (only when it identifies exactly one account). */
                    if ($k !== '' && strpos($k, '@') !== false && !isset($users[$k])) {
                        $byEmail = [];
                        foreach ($users as $uk => $uu) { if (strtolower((string)($uu['email'] ?? '')) === $k) { $byEmail[] = $uk; } }
                        if (count($byEmail) === 1) { $k = $byEmail[0]; }
                    }
                    $u = $users[$k] ?? null;
                    $cd = sec_is_throttled('login', $k . '|' . sec_ip());
                    if ($cd > 0) { $err = 'Too many attempts. Please wait before trying again.'; }
                    elseif ($u && $u['status'] === 'ACTIVE' && password_verify((string)($_POST['password'] ?? ''), $u['hash'])) {
                        if (sec_local_skip_otp()) {   /* localhost + config.local.php skip_otp only */
                            sec_record_success('login',$k.'|'.sec_ip()); app_login($u); sec_audit('LOGIN_SUCCESS','SUCCESS',$k,['mode'=>'local']); app_go('dashboard.php');
                        }
                        if (($u['email'] ?? '') === '' || !filter_var($u['email'], FILTER_VALIDATE_EMAIL)) {
                            sec_audit('LOGIN_FAILED','FAILED',$k,['reason'=>'missing_verification_email']);
                            $err = 'This account is not configured for email verification. Contact an administrator.';
                        } else {
                            [$sent,$sendErr] = sec_send_otp($k,'login');
                            if ($sent) { sec_record_success('login',$k.'|'.sec_ip()); $_SESSION['login_pending']=['username'=>$k,'started'=>time()]; app_go('otp_verify.php'); }
                            $err = $sendErr ?: 'Verification could not be started. Please try again later.';
                        }
                    } else {
                        sec_record_failure('login',$k.'|'.sec_ip());
                        sec_audit('LOGIN_FAILED','FAILED',null,['username_attempt'=>substr($k,0,100)]);
                        sleep(1); $err = 'Invalid username or password.';
                    }
                }
            }
            $csrf = app_csrf();
            return $this->page('login', get_defined_vars());
        });
    }
}
