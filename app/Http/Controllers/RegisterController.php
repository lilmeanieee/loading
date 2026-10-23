<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Public "Request an account" flow:
 *   step 1  details  ->  step 2  email verification code  ->  step 3  waiting for administrator approval.
 * The request is stored in account_requests; the Users page (admin) approves / rejects it.
 */
class RegisterController extends LegacyController
{
    protected array $libs = ['common_lib', 'registration_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            app_init();
            if (!empty($_SESSION['user_id'])) { app_go('dashboard.php'); }
            reg_ensure_table();
            $db = pafuel_db();

            $err = ''; $info = '';
            $old = ['name' => '', 'username' => '', 'email' => '', 'access' => ''];

            $row = null;
            $rid = (int)($_SESSION['reg_id'] ?? 0);
            if ($rid > 0) {
                $row = reg_get($rid);
                if (!$row) { unset($_SESSION['reg_id'], $_SESSION['reg_dev_code']); }
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!app_csrf_ok()) {
                    $err = 'Your session expired. Please reload the page and try again.';
                } else {
                    $a = (string)($_POST['action'] ?? '');

                    /* ---- Step 1: submit details, send the verification code ---- */
                    if ($a === 'submit') {
                        $name = app_clean((string)($_POST['name'] ?? ''), 60);
                        $uname = app_clean((string)($_POST['username'] ?? ''), 30);
                        $email = strtolower(trim((string)($_POST['email'] ?? '')));
                        $pw = (string)($_POST['password'] ?? '');
                        $cf = (string)($_POST['confirm'] ?? '');
                        $access = app_clean((string)($_POST['access'] ?? ''), 300);
                        $old = ['name' => $name, 'username' => $uname, 'email' => $email, 'access' => $access];

                        if (reg_len($name) < 2) { $err = 'Please enter your full name.'; }
                        elseif (!preg_match('/^[A-Za-z0-9_.\-]{3,30}$/', $uname)) { $err = 'Username must be 3-30 letters/numbers (._- allowed).'; }
                        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) { $err = 'Please enter a valid email address.'; }
                        elseif (strlen($pw) < 6) { $err = 'Password must be at least 6 characters.'; }
                        elseif ($pw !== $cf) { $err = 'Passwords do not match.'; }
                        elseif (reg_len($access) < 3) { $err = 'Please enter your role or what you need to access in the system.'; }
                        elseif (sec_is_throttled('reg', sec_ip()) > 0) { $err = 'Too many requests. Please wait a moment before trying again.'; }
                        else {
                            $st = $db->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email)=?');
                            $st->execute([$email]);
                            $st2 = $db->prepare("SELECT (SELECT COUNT(*) FROM users WHERE LOWER(username)=?) + (SELECT COUNT(*) FROM account_requests WHERE LOWER(requested_username)=? AND email<>? AND status IN ('UNVERIFIED','PENDING'))");
                            $st2->execute([strtolower($uname), strtolower($uname), $email]);
                            if ((int)$st->fetchColumn() > 0) {
                                $err = 'An account with this email already exists. Please sign in instead.';
                            } elseif ((int)$st2->fetchColumn() > 0) {
                                $err = 'That username is already taken. Please choose another one.';
                            } else {
                                $st = $db->prepare('SELECT id,status FROM account_requests WHERE email=? ORDER BY id DESC LIMIT 1');
                                $st->execute([$email]);
                                $ex = $st->fetch();
                                if ($ex && $ex['status'] === 'PENDING') {
                                    $err = 'A request for this email is already waiting for administrator approval.';
                                } else {
                                    sec_record_rate_event('reg', sec_ip());
                                    $hash = password_hash($pw, PASSWORD_DEFAULT);
                                    if ($ex && in_array($ex['status'], ['UNVERIFIED', 'REJECTED'], true)) {
                                        $id = (int)$ex['id'];
                                        $db->prepare("UPDATE account_requests SET full_name=?, requested_username=?, password_hash=?, requested_access=?, status='UNVERIFIED', requester_ip=?, created_at=NOW(), verified_at=NULL, reviewed_at=NULL, reviewed_by=NULL, assigned_role=NULL, assigned_username=NULL, reject_reason=NULL WHERE id=?")
                                            ->execute([$name, $uname, $hash, $access, sec_ip(), $id]);
                                    } else {
                                        $db->prepare("INSERT INTO account_requests(full_name,email,requested_username,password_hash,requested_access,status,requester_ip,created_at) VALUES(?,?,?,?,?, 'UNVERIFIED', ?, NOW())")
                                            ->execute([$name, $email, $uname, $hash, $access, sec_ip()]);
                                        $id = (int)$db->lastInsertId();
                                    }
                                    [$sent, $m, $dev] = reg_issue_code($id, $email);
                                    if ($sent) {
                                        $_SESSION['reg_id'] = $id;
                                        if ($dev !== '') { $_SESSION['reg_dev_code'] = $dev; } else { unset($_SESSION['reg_dev_code']); }
                                        sec_audit('REGISTRATION_REQUESTED', 'SUCCESS', null, ['target_type' => 'registration', 'target_id' => (string)$id]);
                                        app_go('register');
                                    }
                                    $err = $m;
                                }
                            }
                        }
                    }

                    /* ---- Step 2: verify the code ---- */
                    elseif ($a === 'verify') {
                        if (!$row || $row['status'] !== 'UNVERIFIED') {
                            $err = 'Please start your request again.';
                        } else {
                            $in = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
                            if (strlen($in) !== 6) {
                                $err = 'Enter the 6-digit verification code.';
                            } else {
                                $st = $db->prepare('SELECT code_hash,code_salt,code_attempts,(code_expires_at < NOW()) AS expired FROM account_requests WHERE id=? LIMIT 1');
                                $st->execute([(int)$row['id']]);
                                $c = $st->fetch();
                                if (!$c || $c['code_hash'] === null) { $err = 'Please request a new verification code.'; }
                                elseif ((int)$c['expired'] === 1) { $err = 'This verification code has expired. Please request a new one.'; }
                                elseif ((int)$c['code_attempts'] >= SEC_OTP_MAX_TRIES) { $err = 'Too many incorrect attempts. Please request a new code.'; }
                                elseif (hash_equals((string)$c['code_hash'], hash_hmac('sha256', $in, (string)$c['code_salt']))) {
                                    $db->prepare("UPDATE account_requests SET status='PENDING', verified_at=NOW(), code_hash=NULL, code_salt=NULL, code_expires_at=NULL WHERE id=?")->execute([(int)$row['id']]);
                                    unset($_SESSION['reg_dev_code']);
                                    sec_audit('REGISTRATION_VERIFIED', 'SUCCESS', null, ['target_type' => 'registration', 'target_id' => (string)$row['id']]);
                                    app_go('register');
                                } else {
                                    $db->prepare('UPDATE account_requests SET code_attempts=code_attempts+1 WHERE id=?')->execute([(int)$row['id']]);
                                    $left = max(0, SEC_OTP_MAX_TRIES - (int)$c['code_attempts'] - 1);
                                    $err = $left > 0 ? 'Incorrect verification code. ' . $left . ' attempt(s) left.' : 'Too many incorrect attempts. Please request a new code.';
                                }
                            }
                        }
                    }

                    /* ---- Step 2: resend the code ---- */
                    elseif ($a === 'resend') {
                        if (!$row || $row['status'] !== 'UNVERIFIED') {
                            $err = 'Please start your request again.';
                        } else {
                            $st = $db->prepare('SELECT TIMESTAMPDIFF(SECOND, code_sent_at, NOW()) FROM account_requests WHERE id=? LIMIT 1');
                            $st->execute([(int)$row['id']]);
                            $age = $st->fetchColumn();
                            $wait = ($age === null || $age === false) ? 0 : SEC_OTP_RESEND - (int)$age;
                            if ($wait > 0) { $err = 'Please wait ' . $wait . ' second(s) before requesting another code.'; }
                            elseif (sec_is_throttled('reg', sec_ip()) > 0) { $err = 'Too many requests. Please wait a moment before trying again.'; }
                            else {
                                sec_record_rate_event('reg', sec_ip());
                                [$sent, $m, $dev] = reg_issue_code((int)$row['id'], (string)$row['email']);
                                if ($sent) {
                                    if ($dev !== '') { $_SESSION['reg_dev_code'] = $dev; }
                                    $info = 'A new verification code was sent to ' . $row['email'] . '.';
                                } else { $err = $m; }
                            }
                        }
                    }

                    /* ---- Start over / change email ---- */
                    elseif ($a === 'restart') {
                        if ($row && $row['status'] === 'UNVERIFIED') {
                            $db->prepare("DELETE FROM account_requests WHERE id=? AND status='UNVERIFIED'")->execute([(int)$row['id']]);
                        }
                        unset($_SESSION['reg_id'], $_SESSION['reg_dev_code']);
                        app_go('register');
                    }

                    /* ---- Back to sign in ---- */
                    elseif ($a === 'finish') {
                        unset($_SESSION['reg_id'], $_SESSION['reg_dev_code']);
                        app_go('login.php');
                    }
                }
                if ($rid > 0) { $row = reg_get($rid); }   // reflect any change made above
            }

            /* ---- What to show ---- */
            $step = 1;
            if ($row) {
                $step = ($row['status'] === 'UNVERIFIED') ? 2 : 3;
            }
            $resendWait = 0; $devCode = '';
            if ($step === 2) {
                $st = $db->prepare('SELECT TIMESTAMPDIFF(SECOND, code_sent_at, NOW()) FROM account_requests WHERE id=? LIMIT 1');
                $st->execute([(int)$row['id']]);
                $age = $st->fetchColumn();
                $resendWait = ($age === null || $age === false) ? 0 : max(0, SEC_OTP_RESEND - (int)$age);
                if (sec_local_skip_otp()) { $devCode = (string)($_SESSION['reg_dev_code'] ?? ''); }
            }
            $csrf = app_csrf();
            return $this->page('register', get_defined_vars());
        });
    }
}
