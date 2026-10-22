<?php
/* Migrated from reset_lib.php - original logic kept as-is (exit/session/paths adapted for Laravel). */
function pr_json(array $a): void { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($a); pf_exit(); }
function pr_throttle(string $key,int $max,int $win,bool $add):bool {
    /* Password recovery has its own small persistent limiter in app_kv for compatibility. */
    try{$db=pafuel_db();$st=$db->prepare('SELECT value_json FROM app_kv WHERE k=? LIMIT 1');$st->execute(['reset_throttle']);$row=$st->fetch();$d=$row?json_decode($row['value_json'],true):[];if(!is_array($d))$d=[];$now=time();$d[$key]=array_values(array_filter($d[$key]??[],fn($t)=>$t>$now-$win));$ok=count($d[$key])<$max;if($add){$d[$key][]=$now;$j=json_encode($d);$u=$db->prepare('INSERT INTO app_kv(k,value_json) VALUES(?,?) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json)');$u->execute(['reset_throttle',$j]);}return $ok;}catch(Throwable $e){ if ($e instanceof \PfExit) { throw $e; }error_log('PA FUEL reset throttle failure: '.$e->getMessage());return true;}
}
function pr_target(array $users, string $username): string {
    $key = strtolower(trim($username));
    if ($key === '' || !isset($users[$key])) return '';
    $u = $users[$key];
    if (strtolower((string)($u['role'] ?? '')) !== 'admin' || ($u['status'] ?? '') !== 'ACTIVE') return '';
    if (!filter_var($u['email'] ?? '', FILTER_VALIDATE_EMAIL)) return '';
    return $key;
}
function pr_mask_email(string $email): string {
    $parts = explode('@', $email, 2);
    if (count($parts) !== 2) return '***';
    $local = $parts[0];
    $visible = function_exists('mb_substr') ? mb_substr($local, 0, 1) : substr($local, 0, 1);
    return $visible . str_repeat('*', max(3, min(8, (function_exists('mb_strlen') ? mb_strlen($local) : strlen($local)) - 1))) . '@' . $parts[1];
}
function pr_mail(string $to,string $code){return sec_mail_code($to,'PA FUEL 118 - Password Reset Verification Code',$code,'password reset')?true:'fail';}
