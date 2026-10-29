<?php
/* Migrated from security.php - original logic kept as-is (exit/session/paths adapted for Laravel). */
/* PA FUEL 118 security layer. Server-side only. */

const SEC_OTP_TTL = 600;
const SEC_OTP_MAX_TRIES = 5;
const SEC_OTP_RESEND = 10;
const SEC_REAUTH_AFTER = 3600;
const SEC_IDLE_TIMEOUT = 28800;
const SEC_ABSOLUTE_TIMEOUT = 86400;

/* LOCAL DEVELOPMENT ONLY: true only when the browser is on the same machine (127.0.0.1 / ::1) AND database/config.local.php has 'skip_otp' => true.
   On the real hosting server this is always false, so the email verification stays fully enforced. */
function sec_local_skip_otp(): bool {
    if (!in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true)) { return false; }
    /* Laravel: set PAFUEL_SKIP_OTP_LOCAL=true in .env (localhost only) instead of database/config.local.php 'skip_otp'. */
    return filter_var(env('PAFUEL_SKIP_OTP_LOCAL', false), FILTER_VALIDATE_BOOLEAN);
}
function sec_now(): int { return time(); }
function sec_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }
function sec_ua(): string { return substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500); }
function sec_user_id(): ?string { $v = $_SESSION['user_id'] ?? null; return $v !== null && $v !== '' ? (string)$v : null; }
function sec_json($v): string { $j = json_encode($v, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); return $j === false ? '{}' : substr($j, 0, 4000); }

function sec_audit(string $action, string $status='SUCCESS', ?string $user=null, array $meta=[]): void {
    try {
        $db = pafuel_db();
        $safe = [];
        foreach ($meta as $k=>$v) {
            if (!is_scalar($v) && $v !== null) continue;
            $k = preg_replace('/[^A-Za-z0-9_.-]/', '_', (string)$k);
            $v = substr((string)$v, 0, 500);
            if (preg_match('/pass(word)?|otp|secret|token|credential|authorization|cookie/i', $k)) continue;
            $safe[$k] = $v;
        }
        $st = $db->prepare('INSERT INTO security_audit_log(event_time,user_id,username,action,status,ip_address,user_agent,target_type,target_id,metadata_json) VALUES(NOW(),?,?,?,?,?,?,?,?,?)');
        $uid = $user ?: sec_user_id();
        $uname = $uid;
        if ($uid !== null && function_exists('app_users_load')) {
            try { $us=app_users_load(); $k=strtolower($uid); if(isset($us[$k])) $uname=$us[$k]['username']; } catch(Throwable $e) { if ($e instanceof \PfExit) { throw $e; }}
        }
        $st->execute([$uid, $uname, substr($action,0,100), substr($status,0,30), sec_ip(), sec_ua(), isset($safe['target_type'])?$safe['target_type']:null, isset($safe['target_id'])?$safe['target_id']:null, sec_json($safe)]);
    } catch(Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL audit failure: '.$e->getMessage()); }
}

function sec_rate_row(string $key): array {
    $db=pafuel_db(); $st=$db->prepare('SELECT failures,window_start,cooldown_until FROM security_throttles WHERE throttle_key=? LIMIT 1'); $st->execute([$key]);
    $r=$st->fetch(); return $r ?: ['failures'=>0,'window_start'=>0,'cooldown_until'=>0];
}
function sec_cooldown_remaining(string $key): int {
    $r=sec_rate_row($key); return max(0,(int)$r['cooldown_until']-sec_now());
}
function sec_throttle_key(string $type,string $subject=''): string { return strtolower(substr($type.':'.hash('sha256',$subject),0,150)); }
function sec_is_throttled(string $type,string $subject=''): int {
    $keys=[sec_throttle_key($type,$subject)];
    if($type==='login') $keys[] = sec_throttle_key('login_ip',sec_ip());
    $max=0; foreach($keys as $k) $max=max($max,sec_cooldown_remaining($k)); return $max;
}
function sec_record_failure(string $type,string $subject=''): int {
    $db=pafuel_db(); $keys=[sec_throttle_key($type,$subject)]; if($type==='login')$keys[]=sec_throttle_key('login_ip',sec_ip()); $now=sec_now(); $maxCool=0;
    foreach($keys as $key){$r=sec_rate_row($key);$window=(int)$r['window_start'];$fail=(int)$r['failures'];if($window<=0||$window<$now-900){$window=$now;$fail=0;}$fail++;$cool=0;if($fail>=5){$step=floor(($fail-5)/5);$cool=min(3600,60*(2**$step));}$until=$cool>0?$now+$cool:(int)$r['cooldown_until'];$st=$db->prepare('INSERT INTO security_throttles(throttle_key,failures,window_start,cooldown_until,updated_at) VALUES(?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE failures=VALUES(failures),window_start=VALUES(window_start),cooldown_until=VALUES(cooldown_until),updated_at=NOW()');$st->execute([$key,$fail,$window,$until]);$maxCool=max($maxCool,$cool);}
    if($maxCool>0) sec_audit('ACCOUNT_COOLDOWN','FAILED',null,['type'=>$type,'cooldown_seconds'=>$maxCool]); return $maxCool;
}
function sec_record_rate_event(string $type,string $subject=''): int {
    $db=pafuel_db(); $key=sec_throttle_key($type,$subject); $now=sec_now(); $r=sec_rate_row($key); $window=(int)$r['window_start']; $count=(int)$r['failures'];
    if($window<=0||$window<$now-3600){$window=$now;$count=0;} $count++; $baseCooldown = ($type === 'otp_send') ? 0 : 60; $cool=($baseCooldown>0 && $count>=5)?min(3600,$baseCooldown*(2**floor(($count-5)/5))):0; $until=$cool>0?$now+$cool:(int)$r['cooldown_until'];
    $st=$db->prepare('INSERT INTO security_throttles(throttle_key,failures,window_start,cooldown_until,updated_at) VALUES(?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE failures=VALUES(failures),window_start=VALUES(window_start),cooldown_until=VALUES(cooldown_until),updated_at=NOW()'); $st->execute([$key,$count,$window,$until]); return $cool;
}
function sec_record_success(string $type,string $subject=''): void {
    try{$db=pafuel_db();$keys=[sec_throttle_key($type,$subject)];if($type==='login')$keys[]=sec_throttle_key('login_ip',sec_ip());$st=$db->prepare('DELETE FROM security_throttles WHERE throttle_key=?');foreach($keys as $k)$st->execute([$k]);}catch(Throwable $e){ if ($e instanceof \PfExit) { throw $e; }error_log('PA FUEL throttle reset failure: '.$e->getMessage());}
}

function sec_user_email(string $username): string {
    $st=pafuel_db()->prepare('SELECT email FROM users WHERE LOWER(username)=LOWER(?) AND status="ACTIVE" LIMIT 1'); $st->execute([$username]); $v=$st->fetchColumn(); return filter_var($v,FILTER_VALIDATE_EMAIL)?(string)$v:'';
}
function sec_smtp_config(): array {
    $cfg=[]; $cf=__DIR__.'/database/config.php'; if(is_file($cf)){try{$x=require $cf;if(is_array($x))$cfg=$x;}catch(Throwable $e){ if ($e instanceof \PfExit) { throw $e; }}}
    return [
        'host'=>(string)(env('PAFUEL_SMTP_HOST') ?: ($cfg['smtp_host'] ?? 'smtp.gmail.com')),
        'port'=>(int)(env('PAFUEL_SMTP_PORT') ?: ($cfg['smtp_port'] ?? 587)),
        'user'=>(string)(env('PAFUEL_SMTP_USER') ?: ($cfg['smtp_user'] ?? '')),
        'pass'=>(string)(env('PAFUEL_SMTP_PASS') ?: ($cfg['smtp_pass'] ?? '')),
        'from'=>(string)(env('PAFUEL_SMTP_FROM') ?: ($cfg['smtp_from'] ?? env('PAFUEL_SMTP_USER') ?: ($cfg['smtp_user'] ?? ''))),
        'name'=>(string)(env('PAFUEL_SMTP_FROM_NAME') ?: ($cfg['smtp_from_name'] ?? APP_NAME)),
    ];
}
function sec_mail_code(string $to,string $subject,string $code,string $purpose): bool {
    $c=sec_smtp_config(); if($c['user']===''||$c['pass']===''||!filter_var($to,FILTER_VALIDATE_EMAIL)) return false;
    $fp=@stream_socket_client('tcp://'.$c['host'].':'.$c['port'],$en,$es,5,STREAM_CLIENT_CONNECT,stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>$c['host']]]));
    if(!$fp)return false; stream_set_timeout($fp,8);
    $read=function()use($fp){$o='';while(($l=fgets($fp,515))!==false){$o.=$l;if(strlen($l)<4||($l[3]??' ')===' ')break;}return $o;};
    $cmd=function($s,$expect)use($fp,$read){if($s!==null)fwrite($fp,$s."\r\n");return substr($read(),0,3)===(string)$expect;};
    $ok=$cmd(null,220)&&$cmd('EHLO pafuel.local',250)&&$cmd('STARTTLS',220)&&@stream_socket_enable_crypto($fp,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)&&$cmd('EHLO pafuel.local',250)&&$cmd('AUTH LOGIN',334)&&$cmd(base64_encode($c['user']),334)&&$cmd(base64_encode($c['pass']),235)&&$cmd('MAIL FROM:<'.$c['from'].'>',250)&&$cmd('RCPT TO:<'.$to.'>',250)&&$cmd('DATA',354);
    if ($ok) {
        $text = 'Your PA FUEL 118 verification code is: ' . $code . "\r\n\r\nThis code expires in " . (SEC_OTP_TTL/60) . " minutes. Purpose: " . $purpose . ".\r\n\r\nIf you did not request this code, ignore this email.\r\n";
        $fromName = $c['name'] !== '' ? $c['name'] . ' ' : '';
        $msg = 'Date: ' . date('r') . "\r\nFrom: " . $fromName . '<' . $c['from'] . ">\r\nTo: <" . $to . ">\r\nSubject: " . preg_replace('/[\r\n]/', '', $subject) . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n" . $text;
        fwrite($fp, $msg . "\r\n.\r\n"); $ok = $cmd(null,250);
    }
    @fwrite($fp, "QUIT\r\n"); @fclose($fp); return $ok;
}
function sec_send_otp(string $username,string $purpose): array {
    $u=strtolower(trim($username)); $email=sec_user_email($u); $now=sec_now();
    if(sec_is_throttled('otp_send',$u.':'.sec_ip())>0) return [false,'Please wait before requesting another verification code.'];
    $db=pafuel_db(); $st=$db->prepare('SELECT id,TIMESTAMPDIFF(SECOND, sent_at, UTC_TIMESTAMP()) AS age_seconds FROM security_otp_challenges WHERE LOWER(username)=LOWER(?) AND purpose=? AND used_at IS NULL ORDER BY id DESC LIMIT 1'); $st->execute([$u,$purpose]);$old=$st->fetch();
    if($old && $old['age_seconds'] !== null && (int)$old['age_seconds'] < SEC_OTP_RESEND)return [false,'Please wait before requesting another verification code.'];
    if($email==='')return [false,'Verification email is not configured for this account.'];
    $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);$salt=bin2hex(random_bytes(16));$hash=hash_hmac('sha256',$code,$salt);$sessionHash=hash('sha256',session_id());
    $db->beginTransaction();try{$db->prepare('UPDATE security_otp_challenges SET used_at=NOW() WHERE LOWER(username)=LOWER(?) AND purpose=? AND used_at IS NULL')->execute([$u,$purpose]);$db->prepare('INSERT INTO security_otp_challenges(username,purpose,code_hash,code_salt,expires_at,attempts,max_attempts,sent_at,session_hash,request_ip,user_agent) VALUES(?,?,?, ?,UTC_TIMESTAMP() + INTERVAL 600 SECOND,0,?,UTC_TIMESTAMP(), ?, ?, ?)')->execute([$u,$purpose,$hash,$salt,SEC_OTP_MAX_TRIES,$sessionHash,sec_ip(),sec_ua()]);$id=(int)$db->lastInsertId();$db->commit();}catch(Throwable $e){ if ($e instanceof \PfExit) { throw $e; }if($db->inTransaction())$db->rollBack();error_log('PA FUEL OTP create failure: '.$e->getMessage());return [false,'Unable to start verification. Please try again.'];}
    if(!sec_mail_code($email,'PA FUEL 118 - Verification Code',$code,$purpose)){try{$db->prepare('UPDATE security_otp_challenges SET used_at=NOW() WHERE id=?')->execute([$id]);}catch(Throwable $e){ if ($e instanceof \PfExit) { throw $e; }}return [false,'The verification code could not be sent. Please try again later.'];}
    sec_record_rate_event('otp_send',$u.':'.sec_ip()); sec_audit('OTP_SENT','SUCCESS',$u,['purpose'=>$purpose]);
    return [true,''];
}
function sec_verify_otp(string $username,string $purpose,string $code): array {
    $u=strtolower(trim($username));$code=preg_replace('/\D/','',$code);if(strlen($code)!==6)return [false,'Enter the 6-digit verification code.'];
    $db=pafuel_db();$st=$db->prepare('SELECT * FROM security_otp_challenges WHERE LOWER(username)=LOWER(?) AND purpose=? AND used_at IS NULL ORDER BY id DESC LIMIT 1');$st->execute([$u,$purpose]);$r=$st->fetch();
    if(!$r){sec_audit('OTP_EXPIRED','FAILED',$u,['purpose'=>$purpose]);return [false,'This verification code is invalid or expired.'];}
    if((string)$r['expires_at'] !== '' && (new DateTimeImmutable('now', new DateTimeZone('UTC'))) > (new DateTimeImmutable((string)$r['expires_at'], new DateTimeZone('UTC')))){sec_audit('OTP_EXPIRED','FAILED',$u,['purpose'=>$purpose]);return [false,'This verification code has expired.'];}
    if((int)$r['attempts'] >= (int)$r['max_attempts'])return [false,'Too many incorrect attempts. Please request a new code.'];
    $calc=hash_hmac('sha256',$code,(string)$r['code_salt']);
    if(!hash_equals((string)$r['code_hash'],$calc)){ $db->prepare('UPDATE security_otp_challenges SET attempts=attempts+1 WHERE id=?')->execute([(int)$r['id']]);sec_record_failure('otp', $u.':'.sec_ip());sec_audit('OTP_FAILED','FAILED',$u,['purpose'=>$purpose]);$left=max(0,(int)$r['max_attempts']-(int)$r['attempts']-1);if($left<=0){$db->prepare('UPDATE security_otp_challenges SET used_at=NOW() WHERE id=?')->execute([(int)$r['id']]);return [false,'Too many incorrect attempts. Please request a new code.'];}return [false,'Incorrect verification code.'];}
    $db->prepare('UPDATE security_otp_challenges SET used_at=NOW() WHERE id=?')->execute([(int)$r['id']]);sec_record_success('otp',$u.':'.sec_ip());sec_audit($purpose==='login'?'OTP_SUCCESS':'SESSION_REAUTH','SUCCESS',$u,['purpose'=>$purpose]);return [true,''];
}
/* RE-VERIFICATION (emailed code) after SEC_REAUTH_AFTER seconds (1 hour) of INACTIVITY - not 1 hour after the last login/verification.
   Activity = a real page request by the user, or a heartbeat the browser flags active=1 after the user moved / clicked / typed.
   Background polling (live_status.php, user_presence.php, messages.php?unread, any fetch/XHR) is NOT activity, otherwise an idle open tab would never ask for the code. */
function sec_is_poll(): bool {
    $s = basename((string)(pf_script_name() ?? ''));
    return in_array($s, ['live_status.php', 'user_presence.php'], true) || ($s === 'messages.php' && isset($_GET['unread']));
}
function sec_background_request(): bool {
    if (sec_is_poll()) { return true; }
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) { return true; }
    $dest = strtolower((string)($_SERVER['HTTP_SEC_FETCH_DEST'] ?? ''));   /* fetch()/XHR send "empty"; page navigations send "document" */
    return $dest !== '' && !in_array($dest, ['document', 'iframe', 'frame'], true);
}
function sec_last_active(): int { return max((int)($_SESSION['reauth_last_active'] ?? 0), (int)($_SESSION['security_verified_at'] ?? 0)); }
function sec_needs_reauth(): bool {
    if (sec_local_skip_otp() || empty($_SESSION['user_id'])) { return false; }
    $now = sec_now();
    if (sec_last_active() < $now - SEC_REAUTH_AFTER) { return true; }            /* no activity for 1 hour */
    if (!sec_background_request()) { $_SESSION['reauth_last_active'] = $now; }    /* real request: slide the 1-hour window */
    return false;
}
/* Called when the browser reports real user activity (heartbeat with active=1). Never revives a window that has already expired. */
function sec_touch_activity(): void {
    if (empty($_SESSION['user_id'])) { return; }
    $now = sec_now();
    if (sec_last_active() >= $now - SEC_REAUTH_AFTER) { $_SESSION['reauth_last_active'] = $now; }
}
function sec_session_valid(): bool { $now=sec_now();if(empty($_SESSION['session_started_at']))$_SESSION['session_started_at']=$now;if($now-(int)($_SESSION['last_activity']??$now)>SEC_IDLE_TIMEOUT)return false;if($now-(int)$_SESSION['session_started_at']>SEC_ABSOLUTE_TIMEOUT)return false;$_SESSION['last_activity']=$now;return true; }
