<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Throwable;

class OtpVerifyController extends LegacyController
{
    protected array $libs = ['common_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            app_init();
            if (!empty($_SESSION['user_id'])) { app_go('dashboard.php'); }
            $pending = $_SESSION['login_pending'] ?? null;
            if (!is_array($pending) || empty($pending['username'])) { app_go('login.php'); }
            $user = strtolower((string)$pending['username']);
            $msg=''; $ok=false; $verifiedSuccess=false; $successRedirect='dashboard.php';
            $registeredUsers = app_users_load();
            $registeredEmail = (string)($registeredUsers[$user]['email'] ?? '');
            $maskedEmail = '';
            if (filter_var($registeredEmail, FILTER_VALIDATE_EMAIL)) {
                [$emailLocal, $emailDomain] = explode('@', $registeredEmail, 2);
                $localLen = strlen($emailLocal);
                $maskedLocal = $localLen <= 2 ? substr($emailLocal, 0, 1) . str_repeat('*', max(1, $localLen - 1)) : substr($emailLocal, 0, 1) . str_repeat('*', min(6, $localLen - 2)) . substr($emailLocal, -1);
                $maskedEmail = $maskedLocal . '@' . $emailDomain;
            }
            if ($_SERVER['REQUEST_METHOD']==='POST') {
                if (!app_csrf_ok()) { $msg='Your session expired. Please reload the page.'; }
                else {
                    $action=(string)($_POST['action']??'verify');
                    $cd=sec_is_throttled('otp',$user.':'.sec_ip());
                    if($cd>0){$msg='Too many attempts. Please wait before trying again.';}
                    elseif($action==='resend'){
                        [$sent,$err]=sec_send_otp($user,'login');
                        $msg=$sent ? ('Verification code sent successfully' . ($maskedEmail !== '' ? ' to ' . $maskedEmail : ' to your registered email address') . '.') : $err; if($sent) { $ok=true; sec_audit('OTP_RESEND','SUCCESS',$user,['purpose'=>'login']); }
                    } else {
                        [$valid,$err]=sec_verify_otp($user,'login',(string)($_POST['otp']??''));
                        if($valid){
                            $users=$registeredUsers;
                            if(!isset($users[$user])||$users[$user]['status']!=='ACTIVE'){unset($_SESSION['login_pending']);app_go('login.php');}
                            unset($_SESSION['login_pending']); app_login($users[$user]); sec_audit('LOGIN_SUCCESS','SUCCESS',$user); $verifiedSuccess=true;
                        } else { $msg=$err; }
                    }
                }
            }
            $csrf=app_csrf();
            $otpWait=0;
            try {
                $st=pafuel_db()->prepare('SELECT TIMESTAMPDIFF(SECOND, sent_at, UTC_TIMESTAMP()) AS age_seconds FROM security_otp_challenges WHERE LOWER(username)=LOWER(?) AND purpose=? ORDER BY id DESC LIMIT 1');
                $st->execute([$user,'login']); $last=$st->fetch();
                if($last && $last['age_seconds']!==null) $otpWait=max($otpWait,SEC_OTP_RESEND-(int)$last['age_seconds']);
                $otpWait=max($otpWait,sec_cooldown_remaining(sec_throttle_key('otp_send',$user.':'.sec_ip())));
            } catch(Throwable $e) { if ($e instanceof \PfExit) { throw $e; } $otpWait=0; }
            $otpWait=max(0,min(SEC_OTP_RESEND,(int)$otpWait));
            return $this->page('otp_verify', get_defined_vars());
        });
    }
}
