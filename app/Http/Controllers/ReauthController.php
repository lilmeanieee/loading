<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Throwable;

class ReauthController extends LegacyController
{
    protected array $libs = ['common_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            app_init();
            if (empty($_SESSION['user_id'])) app_go('login.php');
            if (!sec_session_valid()) { $_SESSION=[]; pf_session_destroy(); app_go('login.php?expired=1'); }
            $user=(string)$_SESSION['user_id'];$msg='';$verifiedSuccess=false;$successRedirect='dashboard.php';
            $registeredEmail = (string)($_SESSION['email'] ?? '');
            if (!filter_var($registeredEmail, FILTER_VALIDATE_EMAIL)) {
                try { $reauthUsers = app_users_load(); $registeredEmail = (string)($reauthUsers[strtolower($user)]['email'] ?? ''); }
                catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } $registeredEmail = ''; }
            }
            $maskedEmail = '';
            if (filter_var($registeredEmail, FILTER_VALIDATE_EMAIL)) {
                [$emailLocal, $emailDomain] = explode('@', $registeredEmail, 2);
                $localLen = strlen($emailLocal);
                $maskedLocal = $localLen <= 2 ? substr($emailLocal, 0, 1) . str_repeat('*', max(1, $localLen - 1)) : substr($emailLocal, 0, 1) . str_repeat('*', min(6, $localLen - 2)) . substr($emailLocal, -1);
                $maskedEmail = $maskedLocal . '@' . $emailDomain;
            }
            /* A session awaiting re-verification must not appear online. Presence resumes
               naturally when OTP succeeds and the user returns to an authenticated page. */
            try {
                $presenceDb = pafuel_db();
                $presenceDb->exec("CREATE TABLE IF NOT EXISTS user_presence (username VARCHAR(30) NOT NULL PRIMARY KEY, last_seen DATETIME NOT NULL, current_page VARCHAR(120) NOT NULL DEFAULT '', INDEX idx_user_presence_last_seen (last_seen)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                $presenceDelete = $presenceDb->prepare('DELETE FROM user_presence WHERE LOWER(username)=LOWER(?)');
                $presenceDelete->execute([$user]);
            } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                error_log('PA FUEL reauth presence clear: ' . $e->getMessage());
            }
            if ($_SERVER['REQUEST_METHOD']==='POST') {
                if(!app_csrf_ok()){$msg='Your session expired. Please reload the page.';}
                else{$action=(string)($_POST['action']??'verify');if($action==='send'){[$sent,$err]=sec_send_otp($user,'reauth');$msg=$sent ? ('Verification code sent successfully' . ($maskedEmail !== '' ? ' to ' . $maskedEmail : ' to your registered email address') . '.') : $err; if($sent) sec_audit('OTP_RESEND','SUCCESS',$user,['purpose'=>'reauth']);}else{[$valid,$err]=sec_verify_otp($user,'reauth',(string)($_POST['otp']??''));if($valid){$_SESSION['security_verified_at']=time();$_SESSION['last_activity']=time();$return=(string)($_SESSION['reauth_return']??'dashboard.php');unset($_SESSION['reauth_return']);if(!preg_match('/^[A-Za-z0-9_\-./?=&%]+$/',$return))$return='dashboard.php';$successRedirect=$return;$verifiedSuccess=true;} else {$msg=$err;}}}
            }
            if(empty($_SESSION['reauth_started'])){$_SESSION['reauth_started']=time();[$sent,$err]=sec_send_otp($user,'reauth');if(!$sent)$msg=$err;}
            $csrf=app_csrf();
            $otpWait=0;
            try {
                $st=pafuel_db()->prepare('SELECT UNIX_TIMESTAMP(sent_at) AS sent_ts FROM security_otp_challenges WHERE LOWER(username)=LOWER(?) AND purpose=? ORDER BY id DESC LIMIT 1');
                $st->execute([$user,'reauth']); $last=$st->fetch();
                if($last && $last['sent_ts']!==null) $otpWait=max($otpWait,SEC_OTP_RESEND-(time()-(int)$last['sent_ts']));
                $otpWait=max($otpWait,sec_cooldown_remaining(sec_throttle_key('otp_send',$user.':'.sec_ip())));
            } catch(Throwable $e) { if ($e instanceof \PfExit) { throw $e; } $otpWait=0; }
            $otpWait=max(0,min(SEC_OTP_RESEND,(int)$otpWait));
            return $this->page('reauth', get_defined_vars());
        });
    }
}
