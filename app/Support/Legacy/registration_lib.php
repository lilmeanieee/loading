<?php
/* Account registration (request an account -> verify email -> administrator approval).
   Requests live in their own table so the existing `users` table and login rules stay untouched:
   an account only appears in `users` after an administrator approves the request and assigns a role. */

function reg_ensure_table(): void
{
    static $done = false;
    if ($done) { return; }
    pafuel_db()->exec("CREATE TABLE IF NOT EXISTS account_requests (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(60) NOT NULL,
        email VARCHAR(190) NOT NULL,
        requested_username VARCHAR(30) NULL,
        password_hash VARCHAR(255) NOT NULL,
        requested_access VARCHAR(300) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'UNVERIFIED',
        code_hash VARCHAR(64) NULL,
        code_salt VARCHAR(32) NULL,
        code_expires_at DATETIME NULL,
        code_sent_at DATETIME NULL,
        code_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        requester_ip VARCHAR(45) NOT NULL DEFAULT '',
        created_at DATETIME NOT NULL,
        verified_at DATETIME NULL,
        reviewed_at DATETIME NULL,
        reviewed_by VARCHAR(30) NULL,
        assigned_role VARCHAR(30) NULL,
        assigned_username VARCHAR(30) NULL,
        reject_reason VARCHAR(300) NULL,
        KEY idx_account_requests_email (email),
        KEY idx_account_requests_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    try {
        $has = pafuel_db()->query("SHOW COLUMNS FROM account_requests LIKE 'requested_username'")->fetch();
        if (!$has) { pafuel_db()->exec("ALTER TABLE account_requests ADD COLUMN requested_username VARCHAR(30) NULL AFTER email"); }
    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL account_requests column check: ' . $e->getMessage()); }
    $done = true;
}

/* Same five roles the Users page already offers. */
function reg_roles(): array
{
    return [
        'operator'                => 'Operator — Create loading tickets',
        'staff'                   => 'Staff — Authority to Withdraw',
        'monitoring_officer'      => 'Monitoring Officer — Dashboard, History, Messages and SCADA Monitoring',
        'fuel_operations_analyst' => 'Fuel Operations Analyst — Dashboard, History, Messages, SCADA Monitoring and read-only Fuel Tank Loading Planner',
        'admin'                   => 'Administrator — Manage trucks and users',
    ];
}

function reg_len(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s); }

function reg_get(int $id): ?array
{
    $st = pafuel_db()->prepare('SELECT * FROM account_requests WHERE id=? LIMIT 1');
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function reg_pending_count(): int
{
    reg_ensure_table();
    return (int)pafuel_db()->query("SELECT COUNT(*) FROM account_requests WHERE status='PENDING'")->fetchColumn();
}

/* Username suggestion for the administrator (editable on approval): email local part, made unique. */
function reg_suggest_username(string $email): string
{
    $base = strtolower(preg_replace('/[^A-Za-z0-9_.\-]/', '', explode('@', $email)[0]));
    if (strlen($base) < 3) { $base = str_pad($base, 3, '0'); }
    $base = substr($base, 0, 26);
    $db = pafuel_db();
    $st = $db->prepare('SELECT COUNT(*) FROM users WHERE LOWER(username)=?');
    $name = $base; $i = 1;
    while (true) {
        $st->execute([$name]);
        if ((int)$st->fetchColumn() === 0) { return $name; }
        $name = $base . (++$i);
        if ($i > 999) { return $base . random_int(1000, 9999); }
    }
}

/* Create + store a fresh 6-digit code for a request, then email it.
   Returns [ok, message, devCode]. devCode is only filled on localhost when PAFUEL_SKIP_OTP_LOCAL=true
   (the same switch the login uses) so the page can be tested without SMTP. */
function reg_issue_code(int $id, string $email): array
{
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $salt = bin2hex(random_bytes(16));
    $hash = hash_hmac('sha256', $code, $salt);
    pafuel_db()->prepare('UPDATE account_requests SET code_hash=?, code_salt=?, code_expires_at=(NOW() + INTERVAL ' . (int)SEC_OTP_TTL . ' SECOND), code_sent_at=NOW(), code_attempts=0 WHERE id=?')
        ->execute([$hash, $salt, $id]);
    if (sec_local_skip_otp()) { return [true, '', $code]; }
    if (!sec_mail_code($email, 'PA FUEL 118 - Account Registration Code', $code, 'account registration')) {
        return [false, 'The verification code could not be sent. Please try again later.', ''];
    }
    return [true, '', ''];
}

/* Plain-text notification email (approval / rejection). Uses the same SMTP settings as the verification codes. */
function reg_mail_notice(string $to, string $subject, string $text): bool
{
    $c = sec_smtp_config();
    if ($c['user'] === '' || $c['pass'] === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) { return false; }
    $fp = @stream_socket_client('tcp://' . $c['host'] . ':' . $c['port'], $en, $es, 5, STREAM_CLIENT_CONNECT, stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $c['host']]]));
    if (!$fp) { return false; }
    stream_set_timeout($fp, 8);
    $read = function () use ($fp) { $o = ''; while (($l = fgets($fp, 515)) !== false) { $o .= $l; if (strlen($l) < 4 || ($l[3] ?? ' ') === ' ') break; } return $o; };
    $cmd = function ($s, $expect) use ($fp, $read) { if ($s !== null) fwrite($fp, $s . "\r\n"); return substr($read(), 0, 3) === (string)$expect; };
    $ok = $cmd(null, 220) && $cmd('EHLO pafuel.local', 250) && $cmd('STARTTLS', 220) && @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) && $cmd('EHLO pafuel.local', 250) && $cmd('AUTH LOGIN', 334) && $cmd(base64_encode($c['user']), 334) && $cmd(base64_encode($c['pass']), 235) && $cmd('MAIL FROM:<' . $c['from'] . '>', 250) && $cmd('RCPT TO:<' . $to . '>', 250) && $cmd('DATA', 354);
    if ($ok) {
        $fromName = $c['name'] !== '' ? $c['name'] . ' ' : '';
        $msg = 'Date: ' . date('r') . "\r\nFrom: " . $fromName . '<' . $c['from'] . ">\r\nTo: <" . $to . ">\r\nSubject: " . preg_replace('/[\r\n]/', '', $subject) . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n" . $text . "\r\n";
        fwrite($fp, $msg . "\r\n.\r\n");
        $ok = $cmd(null, 250);
    }
    @fwrite($fp, "QUIT\r\n"); @fclose($fp);
    return $ok;
}
