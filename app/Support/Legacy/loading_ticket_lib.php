<?php
/* Migrated from loading_ticket.php (library half, lines 1-1186) - original logic kept as-is (exit/session/paths adapted for Laravel). */
    /* =====================================================================
       PA FUEL LOADING TICKET SYSTEM  (single-file module, text-file storage)
       Drop this folder into your dashboard and link to loading_ticket.php.
       ---------------------------------------------------------------------
       EDIT THE CONFIG BLOCK BELOW TO MATCH YOUR EXISTING SYSTEM.
       ===================================================================== */
    require_once __DIR__ . '/common_lib.php';

    /* ---- CONFIG ---------------------------------------------------------- */
    const LT_LOGIN_KEYS   = ['user_id']; // any one set = logged in
    const LT_LOGIN_URL    = 'login.php';                                              // redirect if not logged in
    const LT_ROLE_KEY     = 'role';                                                   // $_SESSION key holding the role
    const LT_MANAGE_ROLES = ['admin', 'developer'];      // roles allowed to add/edit/delete trucks
    const LT_PHASE_SWITCH_ROLES = ['admin', 'developer']; // roles allowed to switch the active PHASE 1 / PHASE 2 (same rule as the Fuel Tank Loading Planner)
    const LT_HEADER_FILE  = '';
    const LT_FOOTER_FILE  = '';
    const LT_START_NUMBER = 1;    // first ticket number if no tickets exist yet (tickets then continue from the latest)
    const LT_TZ           = 'Asia/Manila';
    const LT_DATA_DIR     = APP_DATA;
    const LT_TRUCKDOC_DIR = APP_DATA . '/truck_docs';
    /* Optional truck certificates: key => label. Each has <key>_expiry (date) and <key>_file (uploaded document). */
    const LT_TRUCK_DOCS   = ['or' => 'Official Receipt (OR)', 'cr' => 'Certificate of Registration (CR)', 'cal' => 'Calibration certificate'];
    const LT_LOGO         = 'assets/logo.webp';
    const LT_DEFAULT_PREPARED = 'MJTL';  // Prepared by (Operating Assistant) - editable on the form
    const LT_DEFAULT_INSP1 = 'RJC';      // Inspected by O/OA
    const LT_DEFAULT_INSP2 = 'CCM';      // Inspected by O/OA
    const LT_DEFAULT_INSP3 = '';
    const LT_DEFAULT_VALVE_BOX = '1';
    const LT_FIRST_COMP_SEAL_START = 13314;         // Inspected by TS

    /* ---- DR (DELIVERY RECEIPT) CONFIG -------------------------------------
       Upload the master Word template "FORMAT FOR DR.docx" to the path
       below (create the folder if it does not exist yet). The file is
       NEVER modified - every DR request works on a temporary copy of it. */
    const LT_DR_TEMPLATE = PF_PUBLIC . '/assets/FORMAT_FOR_DR.docx';
    /* The DR's SO# is read from the SO already saved in the originating Authority.
       The Loading Ticket CREATE page does NOT add or ask for an SO field. */

    /* ---- WC (WITHDRAWAL CERTIFICATE) CONFIG -------------------------------
       Upload the master Word template "FORMAT FOR WITHDRAWAL CERTIFICATE.docx"
       to the path below (create the folder if it does not exist yet). The
       file is NEVER modified - every WC request works on a temporary copy,
       exactly like the DR above. */
    const LT_WC_TEMPLATE = PF_PUBLIC . '/assets/FORMAT_FOR_WITHDRAWAL_CERTIFICATE.docx';
    /* ---------------------------------------------------------------------- */

    /* ===== Helpers ======================================================== */
    function lt_logged_in(): bool { foreach (LT_LOGIN_KEYS as $k) { if (!empty($_SESSION[$k])) { return true; } } return false; }
    function lt_can_manage(): bool { return in_array(strtolower((string)($_SESSION[LT_ROLE_KEY] ?? '')), LT_MANAGE_ROLES, true); }
    function lt_can_switch_phase(): bool { return in_array(strtolower((string)($_SESSION[LT_ROLE_KEY] ?? '')), LT_PHASE_SWITCH_ROLES, true); }
    function lt_user(): string { foreach (['username', 'user', 'name'] as $k) { if (!empty($_SESSION[$k]) && is_string($_SESSION[$k])) { return $_SESSION[$k]; } } return ''; }
    function lt_csrf(): string { return app_csrf(); }
    function lt_csrf_ok(): bool { return app_csrf_ok(); }
    function lt_products(): array {
        return [
            'X'       => 'X - NO LOAD',
            'R95'     => 'R95 - PREMIUM',
            'R91'     => 'R91 - UNLEADED',
            'ADO'     => 'ADO - BIODIESEL',
            'ETHANOL' => 'ETHANOL'
        ];
    }
    function lt_plate($s): string { return strtoupper(trim(preg_replace('/\s+/', ' ', (string)$s))); }
    function lt_text($s, int $max = 80): string {
        $s = trim(preg_replace('/[\x00-\x1F|]+/', ' ', (string)$s));
        $s = strtoupper(preg_replace('/\s+/', ' ', $s));
        return function_exists('mb_substr') ? mb_substr($s, 0, $max) : substr($s, 0, $max);
    }
    function lt_now(): DateTime { return new DateTime('now', new DateTimeZone(LT_TZ)); }
    function lt_date_label(DateTime $d): string {
        $m = [1 => 'JAN.', 'FEB.', 'MAR.', 'APR.', 'MAY', 'JUNE', 'JULY', 'AUG.', 'SEPT.', 'OCT.', 'NOV.', 'DEC.'];
        return $m[(int)$d->format('n')] . ' ' . $d->format('j') . ', ' . $d->format('Y');
    }
    function lt_flash(string $msg, string $type = 'ok'): void { $_SESSION['lt_flash'] = [$type, $msg]; }
    function lt_redirect(string $q = ''): void { header('Location: ' . basename(pf_self()) . ($q !== '' ? '?' . $q : '')); pf_exit(); }

    /* ===== Text-file storage (safe writes) ================================ */
    function lt_file(string $n): string { return LT_DATA_DIR . '/' . $n; }
    function lt_init(): void {
        $db = pafuel_db();
        /* Persist compartment seal start/end as dedicated SQL columns as well as in data_json. */
        try {
            $ticketColumns = $db->query("SHOW COLUMNS FROM loading_tickets")->fetchAll(PDO::FETCH_ASSOC);
            $columnNames = array_map(static function ($column) { return (string)($column['Field'] ?? $column['field'] ?? ''); }, $ticketColumns);
            if (!in_array('comp_start', $columnNames, true)) $db->exec('ALTER TABLE loading_tickets ADD COLUMN comp_start VARCHAR(30) NULL');
            if (!in_array('comp_end', $columnNames, true)) $db->exec('ALTER TABLE loading_tickets ADD COLUMN comp_end VARCHAR(30) NULL');
        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
            error_log('[PA FUEL compartment seal columns migration] ' . $e->getMessage());
        }
        /* Truck expiry date (optional). Added automatically; existing trucks keep an empty date and are never flagged. */
        try {
            $truckColumns = $db->query("SHOW COLUMNS FROM trucks")->fetchAll(PDO::FETCH_ASSOC);
            $truckColumnNames = array_map(static function ($column) { return (string)($column['Field'] ?? $column['field'] ?? ''); }, $truckColumns);
            if (!in_array('expiry_date', $truckColumnNames, true)) $db->exec('ALTER TABLE trucks ADD COLUMN expiry_date DATE NULL');
            /* Hauler address (required for new/edited trucks; older trucks stay empty until edited). Used on the DR / WC. */
            if (!in_array('hauler_address', $truckColumnNames, true)) $db->exec('ALTER TABLE trucks ADD COLUMN hauler_address VARCHAR(150) NULL');
            /* Optional certificates: OR / CR / Calibration expiry date + uploaded file reference (JSON). */
            foreach (array_keys(LT_TRUCK_DOCS) as $dk) {
                if (!in_array($dk . '_expiry', $truckColumnNames, true)) $db->exec('ALTER TABLE trucks ADD COLUMN ' . $dk . '_expiry DATE NULL');
                if (!in_array($dk . '_file', $truckColumnNames, true)) $db->exec('ALTER TABLE trucks ADD COLUMN ' . $dk . '_file VARCHAR(400) NULL');
            }
        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
            error_log('[PA FUEL truck expiry column migration] ' . $e->getMessage());
        }
        /* Upgrade older localhost databases safely: multiple driver records may share one plate. */
        static $driversIndexChecked = false;
        if (!$driversIndexChecked) {
            $driversIndexChecked = true;
            try {
                $indexes = $db->query("SHOW INDEX FROM trucks")->fetchAll(PDO::FETCH_ASSOC);
                $oldPlateUnique = false;
                $newPlateDriverUnique = false;
                foreach ($indexes as $idx) {
                    $keyName = (string)($idx['Key_name'] ?? $idx['key_name'] ?? '');
                    $column = (string)($idx['Column_name'] ?? $idx['column_name'] ?? '');
                    $nonUnique = (int)($idx['Non_unique'] ?? $idx['non_unique'] ?? 1);
                    if ($keyName === 'uq_trucks_plate' && $column === 'plate' && $nonUnique === 0) $oldPlateUnique = true;
                    if ($keyName === 'uq_trucks_plate_driver') $newPlateDriverUnique = true;
                }
                if ($oldPlateUnique && !$newPlateDriverUnique) {
                    $db->exec('ALTER TABLE trucks DROP INDEX uq_trucks_plate, ADD UNIQUE KEY uq_trucks_plate_driver (plate, driver), ADD KEY idx_trucks_plate (plate)');
                }
            } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                /* Keep the page available; truck_save reports a clear error if the old index blocks multiple drivers. */
                error_log('[PA FUEL 118 driver index migration] ' . $e->getMessage());
            }
        }
    }
    function lt_locked(callable $fn) { return $fn(); }
    function lt_backup(string $name): void {}
    function lt_write_atomic(string $name, string $content): void { throw new RuntimeException('Direct text storage is disabled; use MySQL.'); }
    /* ===== Truck certificates (OR / CR / Calibration): optional expiry date + optional file ===== */
    function lt_truck_doc_cols(array $r): array {
        $o = [];
        foreach (array_keys(LT_TRUCK_DOCS) as $p) {
            $o[$p . '_expiry'] = lt_expiry_norm($r[$p . '_expiry'] ?? '');
            $f = json_decode((string)($r[$p . '_file'] ?? ''), true);
            $o[$p . '_file'] = (is_array($f) && !empty($f['stored']) && preg_match('/^[a-f0-9]{32}\.(pdf|doc|docx|jpg|jpeg|png)$/', (string)$f['stored']))
                ? ['stored' => (string)$f['stored'], 'name' => (string)($f['name'] ?? 'document'), 'size' => (int)($f['size'] ?? 0), 'ext' => (string)($f['ext'] ?? '')]
                : null;
        }
        return $o;
    }
    /* Validates ONE optional uploaded file (nothing is moved yet). Returns [validated|null, error|null]. */
    function lt_truck_doc_store(string $field, string $label): array {
        if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || is_array($_FILES[$field]['name'] ?? null)) { return [null, null]; }
        $f = $_FILES[$field]; $err = (int)($f['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) { return [null, null]; }
        if ($err !== UPLOAD_ERR_OK) { return [null, $label . ' file could not be uploaded (error ' . $err . '). Maximum size is 5 MB.']; }
        $tmp = (string)($f['tmp_name'] ?? ''); $size = (int)($f['size'] ?? 0);
        if (!is_uploaded_file($tmp)) { return [null, $label . ': invalid upload.']; }
        if ($size < 1 || $size > AUTH_MAX_FILE) { return [null, $label . ' file must be between 1 byte and 5 MB.']; }
        $safe = auth_safe_name((string)($f['name'] ?? ''));
        if (preg_match('/\.(php\d?|phtml|phar|exe|dll|bat|cmd|com|sh|js|jsx|html?|htaccess|vbs|ps1|jar|msi|scr|asp|aspx|cgi|pl|py)(\.|$)/i', $safe)) { return [null, $label . ': this file type is not allowed.']; }
        $ext = strtolower(pathinfo($safe, PATHINFO_EXTENSION));
        if (!isset(AUTH_ALLOWED[$ext])) { return [null, $label . ': only PDF, DOC, DOCX, JPG, JPEG and PNG files are allowed.']; }
        $fh = fopen($tmp, 'rb'); $head = $fh ? (string)fread($fh, 8) : ''; if ($fh) { fclose($fh); }
        $magic = AUTH_ALLOWED[$ext]['magic'];
        if (substr($head, 0, strlen($magic)) !== $magic) { return [null, $label . ': the file content does not match its type.']; }
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE); $mime = $fi ? (string)finfo_file($fi, $tmp) : ''; if ($fi) { finfo_close($fi); }
            if ($mime !== '' && !in_array($mime, AUTH_ALLOWED[$ext]['mimes'], true)) { return [null, $label . ': unexpected file type (' . $mime . ').']; }
        }
        return [['tmp' => $tmp, 'name' => $safe, 'ext' => $ext, 'size' => $size], null];
    }
    /* Moves a validated upload into the private truck_docs folder. Returns the stored reference or null. */
    function lt_truck_doc_move(array $v): ?array {
        if (!is_dir(LT_TRUCKDOC_DIR)) { @mkdir(LT_TRUCKDOC_DIR, 0775, true); }
        @file_put_contents(LT_TRUCKDOC_DIR . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        @file_put_contents(LT_TRUCKDOC_DIR . '/index.html', '');
        $stor = bin2hex(random_bytes(16)) . '.' . $v['ext'];
        if (!move_uploaded_file($v['tmp'], LT_TRUCKDOC_DIR . '/' . $stor)) { return null; }
        @chmod(LT_TRUCKDOC_DIR . '/' . $stor, 0640);
        return ['stored' => $stor, 'name' => $v['name'], 'size' => $v['size'], 'ext' => $v['ext']];
    }
    /* Deletes stored files that were referenced in $before but are no longer referenced by any truck in $after. */
    function lt_truck_docs_gc(array $before, array $after): void {
        $used = [];
        foreach ($after as $t) { foreach (array_keys(LT_TRUCK_DOCS) as $p) { if (!empty($t[$p . '_file']['stored'])) { $used[$t[$p . '_file']['stored']] = true; } } }
        foreach ($before as $t) {
            foreach (array_keys(LT_TRUCK_DOCS) as $p) {
                $s = (string)($t[$p . '_file']['stored'] ?? '');
                if ($s !== '' && !isset($used[$s]) && preg_match('/^[a-f0-9]{32}\.(pdf|doc|docx|jpg|jpeg|png)$/', $s)) { @unlink(LT_TRUCKDOC_DIR . '/' . $s); }
            }
        }
    }
    function lt_trucks_load(): array {
        $out=[]; $rows=pafuel_db()->query("SELECT * FROM trucks ORDER BY plate,driver");
        foreach($rows as $r){$caps=[];for($i=1;$i<=12;$i++)$caps[$i]=max(0,(int)$r['cap'.$i]);$plate=lt_plate($r['plate']);$driver=lt_text($r['driver']??'',80);$key=$plate.'|'.strtoupper($driver);$out[$key]=['key'=>$key,'plate'=>$plate,'account'=>$r['account'],'hauler'=>$r['hauler'],'hauler_address'=>lt_text($r['hauler_address']??'',150),'driver'=>$driver,'n'=>max(0,min(12,(int)$r['compartments'])),'caps'=>$caps,'status'=>trim($r['status'])==='INACTIVE'?'INACTIVE':'ACTIVE','seals'=>trim((string)($r['seals']??'')),'expiry'=>lt_expiry_norm($r['expiry_date']??'')]+lt_truck_doc_cols($r); } return lt_sanctions_overlay($out);
    }
    function lt_trucks_by_plate(array $trucks, string $plate): array { $plate=lt_plate($plate);$out=[];foreach($trucks as $t)if(lt_plate($t['plate'])===$plate)$out[]=$t;usort($out,fn($a,$b)=>strcasecmp($a['driver'],$b['driver']));return $out; }
    function lt_truck_find(array $trucks,string $plate,string $driver): ?array { $plate=lt_plate($plate);$driver=lt_text($driver,80);foreach($trucks as $t)if(lt_plate($t['plate'])===$plate&&strcasecmp(lt_text($t['driver'],80),$driver)===0)return $t;return null; }
    function lt_trucks_save(array $trucks): void {
        foreach ($trucks as $k => $t) { if (!in_array((string)($t['status'] ?? 'ACTIVE'), ['ACTIVE', 'INACTIVE'], true)) { $trucks[$k]['status'] = 'ACTIVE'; unset($trucks[$k]['sanction']); } }  /* SUSPENDED / BANNED live in truck_sanctions only */
        $db=pafuel_db();$db->beginTransaction();try{$db->exec('DELETE FROM trucks');$st=$db->prepare("INSERT INTO trucks(plate,account,hauler,driver,compartments,cap1,cap2,cap3,cap4,cap5,cap6,cap7,cap8,cap9,cap10,cap11,cap12,status,seals,raw_line) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");foreach($trucks as $t){$caps=[];for($i=1;$i<=12;$i++)$caps[]=$t['caps'][$i]??0;$raw=implode('|',array_merge([$t['plate'],$t['account'],$t['hauler'],$t['driver'],$t['n']],$caps,[$t['status'],$t['seals']??'']));$st->execute(array_merge([$t['plate'],$t['account'],$t['hauler'],$t['driver'],$t['n']],$caps,[$t['status'],$t['seals']??'',$raw]));}if(lt_trucks_has_expiry($db)){$ux=$db->prepare('UPDATE trucks SET expiry_date=? WHERE plate=? AND driver=?');foreach($trucks as $t){$ex=lt_expiry_norm($t['expiry']??'');$ux->execute([$ex!==''?$ex:null,$t['plate'],$t['driver']]);}}if(lt_trucks_has_column($db,'hauler_address')){$uh=$db->prepare('UPDATE trucks SET hauler_address=? WHERE plate=? AND driver=?');foreach($trucks as $t){$ha=lt_text($t['hauler_address']??'',150);$uh->execute([$ha!==''?$ha:null,$t['plate'],$t['driver']]);}}if(lt_trucks_has_column($db,'or_expiry')){$ud=$db->prepare('UPDATE trucks SET or_expiry=?,or_file=?,cr_expiry=?,cr_file=?,cal_expiry=?,cal_file=? WHERE plate=? AND driver=?');foreach($trucks as $t){$a=[];foreach(array_keys(LT_TRUCK_DOCS) as $p){$e=lt_expiry_norm($t[$p.'_expiry']??'');$f=$t[$p.'_file']??null;$a[]=$e!==''?$e:null;$a[]=is_array($f)?json_encode($f,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES):null;}$a[]=$t['plate'];$a[]=$t['driver'];$ud->execute($a);}}$db->commit();}catch(Throwable $e){ if ($e instanceof \PfExit) { throw $e; }$db->rollBack();throw $e;}}
    function lt_trucks_has_column(PDO $db, string $col): bool {
        static $cache = [];
        if (isset($cache[$col])) { return $cache[$col]; }
        try {
            foreach ($db->query('SHOW COLUMNS FROM trucks')->fetchAll(PDO::FETCH_ASSOC) as $c) { if ((string)($c['Field'] ?? $c['field'] ?? '') === $col) { return $cache[$col] = true; } }
        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } }
        return $cache[$col] = false;
    }
    /* ===== Truck expiry flag: a truck that is expired or about to expire is FLAGGED but can still be used ===== */
    function lt_expiry_norm($v): string {
        $v = substr(trim((string)$v), 0, 10); if ($v === '' || strpos($v, '0000') === 0) { return ''; }
        $d = DateTime::createFromFormat('!Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : '';
    }
    function lt_trucks_has_expiry(PDO $db): bool {
        static $has = null; if ($has !== null) { return $has; }
        try {
            foreach ($db->query('SHOW COLUMNS FROM trucks')->fetchAll(PDO::FETCH_ASSOC) as $c) { if ((string)($c['Field'] ?? $c['field'] ?? '') === 'expiry_date') { return $has = true; } }
        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } }
        return $has = false;
    }
    /* state: none (no date) | ok | soon (expires within $warn days, default 30) | expired (today or earlier) */
    function lt_truck_expiry(array $t, int $warn = 30): array {
        $e = lt_expiry_norm($t['expiry'] ?? '');
        if ($e === '') { return ['state' => 'none', 'days' => 0, 'date' => '', 'label' => '']; }
        $tz = new DateTimeZone(LT_TZ);
        $today = new DateTime('today', $tz); $d = DateTime::createFromFormat('!Y-m-d', $e, $tz);
        $days = (int)$today->diff($d)->format('%r%a'); $pretty = $d->format('M j, Y');
        /* expires TODAY or already past = RED flag */
        if ($days === 0) { return ['state' => 'expired', 'days' => 0, 'date' => $e, 'label' => 'EXPIRES TODAY (' . $pretty . ')']; }
        if ($days < 0) { return ['state' => 'expired', 'days' => $days, 'date' => $e, 'label' => 'EXPIRED ' . abs($days) . ' day' . (abs($days) === 1 ? '' : 's') . ' ago (' . $pretty . ')']; }
        if ($days <= $warn) { return ['state' => 'soon', 'days' => $days, 'date' => $e, 'label' => ($days === 0 ? 'EXPIRES TODAY' : 'EXPIRES IN ' . $days . ' day' . ($days === 1 ? '' : 's')) . ' (' . $pretty . ')']; }
        return ['state' => 'ok', 'days' => $days, 'date' => $e, 'label' => ''];
    }
    function lt_expiry_badge(array $t): string {
        $x = lt_truck_expiry($t); if ($x['state'] !== 'expired' && $x['state'] !== 'soon') { return ''; }
        $css = $x['state'] === 'expired' ? 'background:#fde5e5;color:#a33;border:1px solid #e3a3a3' : 'background:#fff3cd;color:#8a6d00;border:1px solid #e0b84c';
        return '<span style="display:inline-block;margin-left:6px;padding:1px 8px;border-radius:10px;font-size:11px;font-weight:700;white-space:nowrap;' . $css . '">' . htmlspecialchars($x['label'], ENT_QUOTES, 'UTF-8') . '</span>';
    }
    function lt_active(array $t): array {
        $o = [];
        for ($i = 1; $i <= min(12, (int)$t['n']); $i++) { if (($t['caps'][$i] ?? 0) > 0) { $o[$i] = (int)$t['caps'][$i]; } }
        return $o;
    }

    /* =====================================================================
       CHANGED: MONTHLY TICKET STORAGE
       Tickets are now stored one JSON object per line, split into one text
       file per calendar month (named after the ticket's own `date` field,
       NOT the server's current date), e.g. "September 1 2026.txt".
       All monthly files live inside LT_DATA_DIR, same as before.
       ===================================================================== */

    /** Full-month-name => month-number map, used to sort monthly files chronologically. */
    function lt_month_map(): array {
        return [
            'January' => 1, 'February' => 2, 'March' => 3, 'April' => 4,
            'May' => 5, 'June' => 6, 'July' => 7, 'August' => 8,
            'September' => 9, 'October' => 10, 'November' => 11, 'December' => 12,
        ];
    }

    /**
     * Returns the monthly ticket-file path for a given ticket date (Y-m-d).
     * lt_month_file('2026-09-15') => LT_DATA_DIR . '/September 1 2026.txt'
     */
    function lt_month_file(string $date): string {
        $dt = DateTime::createFromFormat('!Y-m-d', $date, new DateTimeZone(LT_TZ));
        if (!$dt) { $dt = lt_now(); }
        return LT_DATA_DIR . '/' . $dt->format('F') . ' 1 ' . $dt->format('Y') . '.txt';
    }

    /** Every existing monthly ticket file, sorted oldest -> newest. */
    function lt_month_files_all(): array { return []; }
    function lt_tickets_load_file(string $file): array {
        $db=pafuel_db(); $base=basename($file); $st=$db->prepare("SELECT data_json FROM loading_tickets WHERE source_file=? ORDER BY id"); $st->execute([$base]); $o=[]; while($r=$st->fetch()){ $x=json_decode($r['data_json'],true); if(is_array($x)) $o[]=$x; } return $o;
    }
    function lt_tickets_load(): array {
        $o=[]; foreach(pafuel_db()->query("SELECT data_json FROM loading_tickets ORDER BY COALESCE(ticket_date,'9999-12-31'), id") as $r){$x=json_decode($r['data_json'],true); if(is_array($x)&&isset($x['no'],$x['comps']))$o[]=$x;} return $o;
    }
    function lt_ticket_locate(int $no): ?array { $st=pafuel_db()->prepare("SELECT data_json,source_file FROM loading_tickets WHERE ticket_no=? LIMIT 1"); $st->execute([$no]); $r=$st->fetch(); if(!$r)return null; return ['ticket'=>json_decode($r['data_json'],true),'file'=>$r['source_file']]; }
    function lt_migrate_legacy(): void {}
    function lt_totals(array $comps): array {
        $t = [
            'total'   => 0,
            'R95'     => 0,
            'R91'     => 0,
            'ADO'     => 0,
            'ETHANOL' => 0
        ];

        foreach ($comps as $c) {

            $product = (string)($c['product'] ?? '');

            /* X = compartment not loaded */
            if ($product === 'X') {
                continue;
            }

            if (
                isset(lt_products()[$product]) &&
                is_numeric($c['volume'])
            ) {
                $volume = (int)$c['volume'];

                $t[$product] += $volume;
                $t['total'] += $volume;
            }
        }

        return $t;
    }
    /* Server-side validation + recalculation. Volumes come from the truck record, never from the browser. */
    function lt_build_ticket(array $truck, array $post): array {
        $prod = (isset($post['product']) && is_array($post['product'])) ? $post['product'] : [];
        $rem  = (isset($post['remarks']) && is_array($post['remarks'])) ? $post['remarks'] : [];

        $comps = [];

        foreach (lt_active($truck) as $i => $cap) {
            $p = strtoupper(trim((string)($prod[$i] ?? '')));

            if (!isset(lt_products()[$p])) {
                return [null, "Please select a product for Compartment $i."];
            }

            /*
             * X = compartment is not being loaded.
             * Do not count its capacity toward the ticket volume.
             */
            if ($p === 'X') {

                $comps[$i] = [
                    'n'       => $i,
                    'product' => 'X',
                    'volume'  => 'X',
                    'remarks' => 'X'
                ];

                continue;
            }

            $r = strtoupper(trim((string)($rem[$i] ?? '')));

            if (!in_array($r, ['TRUE', 'FALSE'], true)) {
                return [null, "Please enter/select remarks for Compartment $i."];
            }

            $comps[$i] = [
                'n'       => $i,
                'product' => $p,
                'volume'  => $cap,
                'remarks' => $r
            ];
        }

        if (!$comps) {
            return [null, 'This truck has no active compartments.'];
        }

        for ($i = 1; $i <= 12; $i++) {
            if (!isset($comps[$i])) {
                $comps[$i] = [
                    'n'       => $i,
                    'product' => 'X',
                    'volume'  => 'X',
                    'remarks' => 'X'
                ];
            }
        }

        ksort($comps);

        /* ---------------------------------------------------------------
           COMPARTMENT SEAL SEQUENCE

           COMPARTMENT SEALS = SEALS - VALVE BOX
           START = previous ticket's end, or manually entered first start
           END   = START + COMPARTMENT SEALS

           Example:
           Seals     = 15
           Valve Box = 1
           Compartment Seals = 14

           Start = 15998
           End   = 16012
           --------------------------------------------------------------- */

        $sealsQtyRaw = preg_replace('/\D/', '', (string)($post['seals_qty'] ?? ''));
        $valveBoxRaw = preg_replace('/\D/', '', (string)($post['valve_box'] ?? ''));

        $sealsQty = ($sealsQtyRaw !== '') ? (int)$sealsQtyRaw : 0;
        $valveBox = ($valveBoxRaw !== '') ? (int)$valveBoxRaw : 0;

        /* Compartment seals are AUTOMATIC */
        $compQty = $sealsQty - $valveBox;

        if ($sealsQty <= 0) {
            return [null, 'Please enter the number of Seals.'];
        }

        if ($valveBox < 0) {
            return [null, 'Please enter a valid Valve Box quantity.'];
        }

        if ($compQty <= 0) {
            return [null, 'Seals must be greater than Valve Box.'];
        }

        /* ---------------------------------------------------------------
           COMPARTMENT SEAL START

           Existing truck:
               Start defaults to previous ticket's Compartment Seal End

           First ticket for truck:
               Start defaults to LT_FIRST_COMP_SEAL_START

           The operator MAY edit the start number before saving.
           The value typed in the form is therefore accepted here.
           --------------------------------------------------------------- */

        $previousCompEnd = lt_previous_comp_end($truck['plate']);

      $defaultCompStart = ($previousCompEnd !== '')
    ? ((int)$previousCompEnd + 1)
    : (int)LT_FIRST_COMP_SEAL_START;

        /* Allow the operator to type/change the start number */
        $compStartRaw = preg_replace(
            '/\D/',
            '',
            (string)($post['comp_start'] ?? '')
        );

        if ($compStartRaw !== '') {
            $compStart = (int)$compStartRaw;
        } else {
            $compStart = $defaultCompStart;
        }

        if ($compStart <= 0) {
            return [null, 'Please enter a valid Compartment seal start number.'];
        }

        /* Default to the automatic calculation, but accept a manually edited end. */
        $compEndRaw = trim((string)($post['comp_end'] ?? ''));
        if ($compEndRaw !== '') {
            if (!preg_match('/^\d+$/', $compEndRaw)) {
                return [null, 'Please enter a valid Compartment seal end number.'];
            }
            $compEnd = (int)$compEndRaw;
        } else {
            $compEnd = $compStart + $compQty;
        }
        if ($compEnd <= 0) {
            return [null, 'Unable to calculate the Compartment seal end number.'];
        }

        $ds = trim((string)($post['date'] ?? ''));

        $dt = DateTime::createFromFormat(
            '!Y-m-d',
            $ds,
            new DateTimeZone(LT_TZ)
        );

        if (!$dt || $dt->format('Y-m-d') !== $ds) {
            return [null, 'Please enter a valid date.'];
        }

        $now = lt_now();

        return [[
            'no' => 0,

            'plate'   => $truck['plate'],
            'account' => $truck['account'],
            'hauler'  => $truck['hauler'],
            'hauler_address' => (string)($truck['hauler_address'] ?? ''),
            'driver'  => $truck['driver'],

            'authority' => lt_text($post['authority'] ?? '', 60),

            /* Main seals */
            'seals_qty'   => (string)$sealsQty,
            'seals_start' => lt_text($post['seals_start'] ?? '', 20),
            'seals_end'   => lt_text($post['seals_end'] ?? '', 20),

            /* Valve box */
            'valve_box' => (string)$valveBox,

            /* Compartment seal sequence */
            'comp_qty'   => (string)$compQty,
            'comp_start' => (string)$compStart,
            'comp_end'   => (string)$compEnd,

            'prepared_by' => lt_text($post['prepared_by'] ?? '', 30),
            'insp1'       => lt_text($post['insp1'] ?? '', 20),
            'insp2'       => lt_text($post['insp2'] ?? '', 20),
            'insp3'       => lt_text($post['insp3'] ?? '', 20),
            'ic_no'       => lt_text($post['ic_no'] ?? '', 40),
            'gantry_bc'   => lt_text($post['gantry_bc'] ?? '', 40),

            'date'       => $dt->format('Y-m-d'),
            'date_label' => lt_date_label($dt),
            'created_at' => $now->format('Y-m-d H:i:s'),
            'created_by' => lt_user(),

            'n'      => (int)$truck['n'],
            'comps'  => array_values($comps),
            'totals' => lt_totals($comps),

        ], null];
    }
    function lt_next_number(array $tickets): int {
        $max = 0; foreach ($tickets as $x) { $max = max($max, (int)$x['no']); }
        return max($max + 1, LT_START_NUMBER);
    }
    function lt_save_ticket(array $t, int $req = 0): array {
        return lt_locked(function () use ($t, $req) {
            $db = pafuel_db();
            $startedTransaction = false;
            try {
                if (!$db->inTransaction()) {
                    $db->beginTransaction();
                    $startedTransaction = true;
                }

                /* Calculate the next number from persisted online records. */
                $rows = $db->query("SELECT ticket_no FROM loading_tickets WHERE ticket_no IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
                $max = 0;
                foreach ($rows as $value) $max = max($max, (int)$value);
                $no = $req > 0 ? $req : max($max + 1, LT_START_NUMBER);
                $check = $db->prepare('SELECT id FROM loading_tickets WHERE ticket_no = ? LIMIT 1');
                $check->execute([$no]);
                if ($check->fetchColumn()) {
                    if ($startedTransaction) $db->rollBack();
                    return ['error' => 'Loading ticket number ' . $no . ' already exists. Reload the page and try again.'];
                }

                $t['no'] = $no;
                /* Preserve the operator-entered compartment end exactly; do not recalculate it. */
                $start = (int)preg_replace('/\D/', '', (string)($t['comp_start'] ?? '0'));
                $end = (int)preg_replace('/\D/', '', (string)($t['comp_end'] ?? '0'));
                if ($start <= 0 || $end <= 0) throw new RuntimeException('Invalid compartment seal start or end.');
                $t['comp_end'] = (string)$end;

                $json = json_encode($t, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($json === false) throw new RuntimeException('Could not encode loading ticket data.');
                $date = (string)($t['date'] ?? '');
                $hash = hash('sha256', $json);
                $source = $date !== '' ? date('F', strtotime($date)) . ' 1 ' . date('Y', strtotime($date)) . '.txt' : 'mysql';
                $st = $db->prepare("INSERT INTO loading_tickets(ticket_no,plate,account,hauler,driver,authority,ticket_date,date_label,created_at,created_by,phase,seals_qty,comp_qty,comp_start,comp_end,status,data_json,source_file,source_line,source_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $st->execute([$no, $t['plate'] ?? null, $t['account'] ?? null, $t['hauler'] ?? null, $t['driver'] ?? null, $t['authority'] ?? null, $date ?: null, $t['date_label'] ?? null, $t['created_at'] ?? null, $t['created_by'] ?? null, $t['phase'] ?? null, $t['seals_qty'] ?? null, $t['comp_qty'] ?? null, $t['comp_start'] ?? null, $t['comp_end'] ?? null, $t['status'] ?? null, $json, $source, 0, $hash]);

                /* Verify the row really exists in the hosting database before reporting success. */
                $verify = $db->prepare('SELECT data_json FROM loading_tickets WHERE ticket_no = ? LIMIT 1');
                $verify->execute([$no]);
                $savedJson = $verify->fetchColumn();
                if (!is_string($savedJson) || $savedJson === '') throw new RuntimeException('The database did not confirm the saved loading ticket.');
                if ($startedTransaction) $db->commit();
                return $t;
            } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                if ($startedTransaction && $db->inTransaction()) $db->rollBack();
                throw $e;
            }
        });
    }
    function lt_ticket_get(int $no): ?array {
        foreach (lt_tickets_load() as $t) { if ((int)$t['no'] === $no) { return $t; } }
        return null;
    }
    function lt_previous_comp_end(string $plate = ''): string {
        /* Use the most recently saved ticket across ALL trucks, not only the
           currently selected plate. Highest database ID is the newest save. */
        $db = pafuel_db();
        $st = $db->query("SELECT comp_end, data_json FROM loading_tickets ORDER BY id DESC");
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $end = preg_replace('/\D/', '', (string)($row['comp_end'] ?? ''));
            if ($end !== '') return $end;
            $ticket = json_decode((string)($row['data_json'] ?? ''), true);
            if (is_array($ticket)) {
                $end = preg_replace('/\D/', '', (string)($ticket['comp_end'] ?? ''));
                if ($end !== '') return $end;
            }
        }
        return '';
    }
    /* ===== Printable ticket (one copy) - modeled on the paper form ========= */
    function lt_render_ticket(array $t, bool $withDocs): string {
        $c = $t['comps']; $tot = $t['totals'];
        $g = function ($k) use ($t) { return h($t[$k] ?? ''); };
        $dash = function ($v) { return $v > 0 ? number_format($v) : '-'; };
        $allRem = 'TRUE'; foreach ($c as $x) { if ($x['remarks'] === 'FALSE') { $allRem = 'FALSE'; } }
        $sq = ($t['seals_qty'] ?? '') !== '' ? $t['seals_qty'] : ($t['seals'] ?? '');
        $ss = ($t['seals_start'] ?? '') !== '' ? h($t['seals_start']) : 'start';
        $se = ($t['seals_end'] ?? '') !== '' ? h($t['seals_end']) : 'end';
        $cs = ($t['comp_start'] ?? '') !== '' ? h($t['comp_start']) : 'start';
        $ce = ($t['comp_end'] ?? '') !== '' ? h($t['comp_end']) : 'end';
        $docs = ['Order slip and/or ATL', 'Calibration certificate', 'Fire permit'];
        $ppe = ['Safety shoes', 'Hard hat', 'Gloves - Cotton and Nitrile', 'Long sleeve t-shirt or jacket', 'Fall protection harness', 'Respirator'];
        $chk = ['Properly Parked', 'Wheel Chocks', 'Grounding Wire', 'Valves Closed', 'Fire Extinguisher'];
        ob_start(); ?>
    <div class="tk">
     <div class="tt">LOADING TICKET</div>
     <table class="hd"><tr>
      <td style="width:52%">
       <table class="f">
        <colgroup><col style="width:37%"><col></colgroup>
        <tr><td colspan="2" class="pf">PA FUEL 118</td></tr>
        <tr><th>LOADING TICKET</th><td class="ctr loading-ticket-box"><b><?= h($t['no']) ?></b></td></tr>
        <tr><th>NAME OF ACCOUNT:</th><td class="ctr"><?= $g('account') ?></td></tr>
        <tr><th>NAME OF HAULER:</th><td class="ctr"><?= $g('hauler') ?></td></tr>
       <tr><th>NAME OF DRIVER:</th><td class="ctr driver-box"><?= $g('driver') ?></td></tr>
        <tr><th>AUTHORITY TO LOAD:</th><td class="ctr"><?= $g('authority') ?></td></tr>
       </table>
      </td>
      <td style="width:34%;vertical-align:bottom">
       <table class="f">
        <colgroup><col style="width:28%"><col></colgroup>
        <tr><th style="text-align:right">DATE :</th><td class="ctr date-box"><b><?= $g('date_label') ?></b></td></tr>
        <tr><td colspan="2" class="nb" style="height:2mm"></td></tr>
        <tr><th style="text-align:right">PLATE # </th><td class="ctr"><?= $g('plate') ?></td></tr>
        <tr><td colspan="2" class="nb" style="height:2mm"></td></tr>
       </table>
      </td>
      <td class="lg"><img src="<?= h(LT_LOGO) ?>" alt="PA FUEL"></td>
     </tr></table>
     <table class="cm">
      <colgroup><col style="width:11%"><?php for ($i = 0; $i < 12; $i++) { echo '<col>'; } ?></colgroup>
      <tr class="r1"><td class="nb"></td><?php foreach ($c as $x) { echo '<td class="nb ctr">' . h($x['n']) . '</td>'; } ?></tr>
      <tr class="r1"><th>Compartment</th><?php foreach ($c as $x) { echo '<td>' . h($x['capacity'] ?? $x['volume']) . '</td>'; } ?></tr>
     <tr class="r2 product-row">
    <th>PRODUCT</th>
    <?php foreach ($c as $x) {
        $displayProduct = ($x['product'] === 'ETHANOL')
            ? 'ETHNOL'
            : $x['product'];

        echo '<td>' . h($displayProduct) . '</td>';
    } ?>
</tr>
      <tr class="r2 volume-row"><th>VOLUME<br>LITERS</th><?php foreach ($c as $x) { echo '<td>' . h($x['volume']) . '</td>'; } ?></tr>
      <tr class="r2"><th>REMARKS</th><?php foreach ($c as $x) { echo '<td>' . h($x['remarks']) . '</td>'; } ?></tr>
     </table>
     <table class="mid"><tr>
      <td style="width:50%">
       <table class="sm">
        <colgroup><col style="width:30%"><col style="width:20%"><col style="width:25%"><col style="width:25%"></colgroup>
     <tr>
    <th>SEALS:</th>
    <td class="ctr seal-box"><?= h($sq) ?></td>
    <td class="ctr seal-box"><?= $ss ?></td>
    <td class="ctr seal-box"><?= $se ?></td>
</tr>

<tr>
    <th>VALVE BOX:</th>
    <td class="ctr valve-box"><?= h(($t['valve_box'] ?? '') !== '' ? $t['valve_box'] : LT_DEFAULT_VALVE_BOX) ?></td>
</tr>

<tr>
    <th>COMPARTMENT:</th>
    <td class="ctr compartment-box"><?= $g('comp_qty') ?></td>
    <td class="ctr compartment-box"><?= $cs ?></td>
    <td class="ctr compartment-box"><?= $ce ?></td>
</tr>
        <tr><th>TOTAL VOLUME:</th><td class="rt"><?= h(number_format($tot['total'])) ?></td><td rowspan="4" class="big"><?= h($allRem) ?></td>
<td rowspan="4" class="nb"></td></tr>
        <tr><th>UNLEADED R91:</th><td class="rt"><?= h($dash($tot['R91'])) ?></td></tr>
        <tr><th>PREMIUM R95:</th><td class="rt"><?= h($dash($tot['R95'])) ?></td></tr>
       <tr><th>BIODIESEL:</th><td class="rt"><?= h($dash($tot['ADO'])) ?></td></tr>
<tr><th>ETHANOL:</th><td class="rt"><?= h($dash($tot['ETHANOL'] ?? 0)) ?></td><td colspan="2" class="nb"></td></tr>
       </table>
      </td>
      <td style="width:6%" class="nb"></td>
      <?php if ($withDocs): ?>
      <td style="vertical-align:top">
       <table class="ck">
        <colgroup><col style="width:52%"><col><col></colgroup>
        <tr><th>LOADING SAFETY CHECKLIST:</th><th class="ctr">YES</th><th class="ctr">NO</th></tr>
        <?php foreach ($chk as $x) { echo '<tr><td class="ctr">' . h($x) . '</td><td></td><td></td></tr>'; } ?>
        <tr><td class="ctr"><b>CCM/RJC</b></td><td colspan="2"></td></tr>
       </table>
      </td>
      <?php else: ?>
      <td style="width:44%;border:0;padding:0;"></td>
      <?php endif; ?>
     </tr></table>
    <?php ob_start(); ?>
       <table class="sg">
        <tr><th class="ctr">Prepared by:</th><th class="ctr">Loaded By:</th><th class="ctr">Accepted by:</th></tr>
        <tr><td class="ctr nm"><?= $g('prepared_by') ?></td><td class="ctr nm"><?= $g('driver') ?></td><td class="ctr nm"><?= $g('driver') ?></td></tr>
        <tr><td class="ctr">OPERATING ASSISTANT</td><td class="ctr">DRIVER</td><td class="ctr">Driver</td></tr>
       </table>
    <?php $sigA = ob_get_clean(); ob_start(); ?>
     <table class="sg">
    <colgroup>
        <col>
        <col>
        <col>
        <col style="width:15%">
        <col style="width:22%">
    </colgroup>

    <tr>
        <th class="ctr" colspan="3">Inspected by:</th>
        
    </tr>

    <tr>
        <td class="ctr nm"><?= $g('insp1') ?></td>
        <td class="ctr nm"><?= $g('insp2') ?></td>
        <td class="ctr nm"><?= $g('insp3') ?></td>
        <td class="ic ctr">GNTRY/BC :</td>
        <td class="ic ctr"><?= $g('gantry_bc') ?></td>
    </tr>

  <tr>
    <td class="ctr">O/OA</td>
    <td class="ctr">O/OA</td>
    <td class="ctr">TS</td>
    <td class="ic ctr">IC NO:</td>
    <td class="ic ctr"><?= $g('ic_no') ?></td>
</tr>
</table>
    <?php $sigB = ob_get_clean(); ?>
    <?php if ($withDocs): ?>
     <table class="bt"><tr>
      <td style="width:49%;vertical-align:top">
       <table class="dc">
        <colgroup><col style="width:7%"><col style="width:62%"><col style="width:18%"><col></colgroup>
        <tr class="doc-header">
        <th colspan="2">Documentary requirements for drivers:</th>
        <th class="ctr">YES</th>
        <th class="ctr">NO</th>
    </tr>
        <?php foreach ($docs as $i => $x) { echo '<tr><td class="ctr">' . ($i + 1) . '</td><td>' . h($x) . '</td><td></td><td></td></tr>'; } ?>
        <tr class="ppe-header">
        <th colspan="2" class="ctr">PPE</th>
        <th class="ctr">YES</th>
        <th class="ctr">NO</th>
    </tr>
        <?php foreach ($ppe as $i => $x) { echo '<tr><td class="ctr">' . ($i + 1) . '</td><td>' . h($x) . '</td><td></td><td></td></tr>'; } ?>
       </table>
      </td>
      <td style="width:2%" class="nb"></td>
      <td style="vertical-align:top"><?= $sigA ?><div style="height:2mm"></div><?= $sigB ?></td>
     </tr></table>
    <?php else: ?>
     <table class="bt"><tr>
      <td style="width:49%;vertical-align:top"><?= $sigA ?></td>
      <td style="width:2%" class="nb"></td>
      <td style="vertical-align:top"><?= $sigB ?></td>
     </tr></table>
    <?php endif; ?>
    </div>
    <?php return ob_get_clean();
    }

    /* =====================================================================
       DR (DELIVERY RECEIPT) GENERATION
       -----------------------------------------------------------------
       Builds a real Microsoft Word (.docx) file from the uploaded master
       template "FORMAT FOR DR.docx" (see LT_DR_TEMPLATE above), filling in
       only the dynamic values for the selected loading ticket.

       WHY THIS APPROACH:
       A .docx file is a ZIP package. word/document.xml inside it holds the
       visible text, split across many small <w:t> "runs" (this is normal -
       Word does this internally, especially after any manual editing).
       Nothing else in the package (page size, margins, orientation, fonts,
       styles, tab stops, spacing) is ever touched, so the physical DR
       paper size and layout from your template is preserved exactly.

       Requires only the "dom" and "zip" PHP extensions, both of which ship
       with PHP by default - no Composer, no Dompdf, no HTML redesign.
       ===================================================================== */

    /** "SEPTEMBER 26, 2026" style full-month-name date label, for the DR only. */
    function dr_full_date_label(DateTime $d): string {
        $m = [1 => 'JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE', 'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER'];
        return $m[(int)$d->format('n')] . ' ' . $d->format('j') . ', ' . $d->format('Y');
    }

    /** Quantity text shared by the DR and WC: the real loaded quantity, or "0000" when the product is zero / not loaded. */
    function lt_qty_text(int $qty): string {
        return $qty > 0 ? (string)$qty : '0000';
    }

    /**
     * Ordered [qty text, label] pairs for the DR. DIESEL, MOGAS R91 and MOGAS R95
     * are ALWAYS shown (the template's three lines), using the actual quantity from
     * the loading ticket or "0000" when not loaded. ETHANOL (no template line) is
     * added only when it was actually loaded.
     */
    function dr_product_lines(array $t): array {
        $tot = $t['totals'] ?? [];
        $out = [
            [lt_qty_text((int)($tot['ADO'] ?? 0)), 'DIESEL'],
            [lt_qty_text((int)($tot['R91'] ?? 0)), 'MOGAS R91'],
            [lt_qty_text((int)($tot['R95'] ?? 0)), 'MOGAS R95'],
        ];
        $eth = (int)($tot['ETHANOL'] ?? 0);
        if ($eth > 0) { $out[] = [(string)$eth, 'ETHANOL']; }
        return $out;
    }

    /** Concatenated visible text of a <w:p> paragraph (tabs are not part of <w:t> so they are not included here). */
    function dr_ptext(DOMElement $p, DOMXPath $xp): string {
        $s = '';
        foreach ($xp->query('.//w:t', $p) as $t) { $s .= $t->nodeValue; }
        return $s;
    }

    /** All <w:t> text runs of a paragraph, typed as DOMElement. */
    function dr_runs(DOMElement $p, DOMXPath $xp): array {
        $runs = [];
        foreach ($xp->query('.//w:t', $p) as $node) {
            if ($node instanceof DOMElement) { $runs[] = $node; }
        }
        return $runs;
    }

    /** Replace the text of one run and keep its spaces. */
    function dr_write_run(DOMElement $t, string $value): void {
        $t->nodeValue = '';
        $t->appendChild($t->ownerDocument->createTextNode($value));
        $t->setAttribute('xml:space', 'preserve');
    }

    /** Replace ALL text in a paragraph with one value. Only safe for paragraphs whose entire text IS the placeholder (no other fixed wording mixed in via tabs). */
    function dr_set_whole_text(DOMElement $p, DOMXPath $xp, string $value): void {
        $runs = dr_runs($p, $xp);
        if (!$runs) { return; }
        foreach ($runs as $i => $t) {
            if ($i === 0) { dr_write_run($t, $value); } else { $t->nodeValue = ''; }
        }
    }

    /** Replace only the LAST <w:t> run in a paragraph (used when the value is the final trailing run, e.g. "SO#2026"). */
    function dr_set_last_text(DOMElement $p, DOMXPath $xp, string $value): void {
        $runs = dr_runs($p, $xp);
        if (!$runs) { return; }
        dr_write_run($runs[count($runs) - 1], $value);
    }

    /** Replace exactly the run whose current trimmed text matches $matchText, leaving every other run (including tabs used for alignment) untouched. */
    function dr_set_named_text(DOMElement $p, DOMXPath $xp, string $matchText, string $value): bool {
        foreach (dr_runs($p, $xp) as $t) {
            if (trim((string)$t->nodeValue) === $matchText) {
                dr_write_run($t, $value);
                return true;
            }
        }
        return false;
    }

    /** A "<qty>LITERS<PRODUCT>" template line: merges the quantity runs and sets the trailing product-name run, keeping the LITERS run and all tab stops untouched. */
    function dr_set_product_line(DOMElement $p, DOMXPath $xp, string $qty, string $label): void {
        $nodes = dr_runs($p, $xp);
        if (!$nodes) { return; }

        $litIdx = null;
        foreach ($nodes as $i => $t) { if (trim((string)$t->nodeValue) === 'LITERS') { $litIdx = $i; break; } }
        if ($litIdx === null) { $litIdx = 1; } // safety fallback

        $first = true;
        for ($i = 0; $i < $litIdx; $i++) {
            if (!isset($nodes[$i])) { break; }
            if ($first) {
                dr_write_run($nodes[$i], ' ' . $qty);
                $first = false;
            } else {
                $nodes[$i]->nodeValue = '';
            }
        }

        dr_write_run($nodes[count($nodes) - 1], $label);
    }

    /** "SEAL#: 13750-13766WC#" style line: merges only the digit/dash runs between the fixed "SEAL#:" and "WC#" labels. */
    function dr_set_seal_range(DOMElement $p, DOMXPath $xp, string $range): void {
        $nodes = dr_runs($p, $xp);
        if (!$nodes) { return; }

        $prefixIdx = null; $suffixIdx = null;
        foreach ($nodes as $i => $t) {
            if (strpos((string)$t->nodeValue, 'SEAL#:') !== false) { $prefixIdx = $i; }
            if (strpos((string)$t->nodeValue, 'WC#') !== false) { $suffixIdx = $i; break; }
        }
        if ($prefixIdx === null) { return; }

        $startIdx = $prefixIdx + 1;
        $endIdx   = ($suffixIdx !== null) ? $suffixIdx - 1 : count($nodes) - 1;
        if ($startIdx > $endIdx) { return; }

        $first = true;
        for ($i = $startIdx; $i <= $endIdx; $i++) {
            if ($first) {
                dr_write_run($nodes[$i], $range);
                $first = false;
            } else {
                $nodes[$i]->nodeValue = '';
            }
        }
    }

    /**
     * Builds a temporary DR .docx for the given loading ticket, from the
     * master template. Returns the path of the generated temp file.
     * LT_DR_TEMPLATE is opened read-only via copy() and is never written to.
     */
    function dr_generate_docx(array $t): string {
        if (!class_exists('ZipArchive')) { throw new RuntimeException('The PHP "zip" extension is required to generate the DR.'); }
        if (!class_exists('DOMDocument')) { throw new RuntimeException('The PHP "dom" extension is required to generate the DR.'); }
        if (!is_file(LT_DR_TEMPLATE)) { throw new RuntimeException('DR template not found. Upload "FORMAT FOR DR.docx" to: ' . LT_DR_TEMPLATE); }

        $tmp = tempnam(sys_get_temp_dir(), 'dr_');
        if ($tmp === false) { throw new RuntimeException('Could not create a temporary file.'); }
        @rename($tmp, $tmp . '.docx');
        $tmp .= '.docx';

        if (!copy(LT_DR_TEMPLATE, $tmp)) {
            throw new RuntimeException('Could not create a working copy of the DR template.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmp) !== true) {
            @unlink($tmp);
            throw new RuntimeException('Could not open the DR template as a docx package.');
        }

        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            $zip->close(); @unlink($tmp);
            throw new RuntimeException('DR template is missing word/document.xml.');
        }

        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        if (!$dom->loadXML($xml)) {
            $zip->close(); @unlink($tmp);
            throw new RuntimeException('Could not parse the DR template XML.');
        }

        $xp = new DOMXPath($dom);
        $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        /* ---- Dynamic values, all sourced from the selected ticket only ---- */
        $dateDt = DateTime::createFromFormat('!Y-m-d', (string)($t['date'] ?? ''), new DateTimeZone(LT_TZ));
        if (!$dateDt) { $dateDt = lt_now(); }

        $newDate   = dr_full_date_label($dateDt);
        $newHauler = (string)($t['hauler'] ?? '');
        $newSo     = '';
        /*
         * The SO must come from the Authority that created this ticket.
         * Do not add SO to the Loading Ticket CREATE page and do not alter any
         * existing ticket data. The Authority stores SO per product row, so use
         * the first non-empty SO (the normal/single-SO Authority case). If more
         * than one product row contains the same SO, it is still written only once.
         */
        $authorityId = trim((string)($t['authority_id'] ?? ''));
        if ($authorityId !== '' && function_exists('auth_load') && function_exists('auth_find')) {
            try {
                $authReqForDr = auth_find(auth_load(), $authorityId);
                if (is_array($authReqForDr)) {
                    foreach ((array)($authReqForDr['products'] ?? []) as $authProduct) {
                      $candidateSo = trim((string)($authProduct['so_no'] ?? ''));
if ($candidateSo !== '') {
    $candidateSo = preg_replace('/^(?:SO#|SO)+/i', '', $candidateSo);
    $newSo = $candidateSo;
    break;
}
                    }
                }
            } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                /* Keep DR generation safe; an Authority lookup failure must not corrupt the template. */
                error_log('PA FUEL DR SO lookup: ' . $e->getMessage());
            }
        }
        $newPrep   = (string)($t['prepared_by'] ?? '');
        $sealStart = preg_replace('/\D/', '', (string)($t['comp_start'] ?? ''));
        $sealEnd   = preg_replace('/\D/', '', (string)($t['comp_end'] ?? ''));
        $sealRange = $sealStart . '-' . $sealEnd;

        $productLines = dr_product_lines($t);
        $productSlots = [];

        foreach ($xp->query('//w:p') as $p) {
            /** @var DOMElement $p */
            $text = dr_ptext($p, $xp);
            $trim = trim($text);

            if ($trim === 'SEPTEMBER 26, 2026') {
                dr_set_whole_text($p, $xp, $newDate);
            } elseif ($trim === 'MOTOLANE GAS STATION') {
                dr_set_named_text($p, $xp, 'MOTOLANE GAS STATION', $newHauler);
            } elseif (preg_match('/^\d+LITERS[A-Z0-9 ]+$/', $trim)) {
                $productSlots[] = $p;
            } elseif (strpos($text, 'SEAL#:') !== false) {
                dr_set_seal_range($p, $xp, $sealRange);
            } elseif (strpos($trim, 'SO#') === 0) {
                /* Keep the existing SO# label and template formatting; replace only its value. */
                if ($newSo !== '') {
                    dr_set_last_text($p, $xp, $newSo);
                }
            } elseif ($trim === 'MARY JOY LLENES') {
                // KEEP MARY JOY LLENES UNCHANGED
            }
            /* Everything else (the fixed checklist wording, headers, etc.) is left completely untouched. */
        }

        /* ---- Product lines: template has 3 example slots; show only what was actually loaded ---- */
        $n = count($productLines);
        $m = count($productSlots);

        for ($i = 0; $i < min($n, $m); $i++) {
            dr_set_product_line($productSlots[$i], $xp, $productLines[$i][0], $productLines[$i][1]);
        }

        if ($n < $m) {
            /* Fewer products than template slots: remove the unused example line(s) entirely. */
            for ($i = $n; $i < $m; $i++) {
                $productSlots[$i]->parentNode->removeChild($productSlots[$i]);
            }
        } elseif ($n > $m && $m > 0) {
            /* More products than template slots (e.g. all 4 product types loaded): clone the last slot's formatting for the extra line(s). */
            $anchor = $productSlots[$m - 1];
            for ($i = $m; $i < $n; $i++) {
                $clone = $anchor->cloneNode(true);
                $anchor->parentNode->insertBefore($clone, $anchor->nextSibling);
                dr_set_product_line($clone, $xp, $productLines[$i][0], $productLines[$i][1]);
                $anchor = $clone;
            }
        }

        $newXml = $dom->saveXML();
        $zip->deleteName('word/document.xml');
        $zip->addFromString('word/document.xml', $newXml);
        $zip->close();

        return $tmp;
    }

    /* =====================================================================
       WC (WITHDRAWAL CERTIFICATE) GENERATOR
       ---------------------------------------------------------------------
       Same approach as the DR generator above: copy the master template,
       parse word/document.xml as DOM, find the paragraph that CONTAINS the
       template's own example text (e.g. "MOTOLANE GAS STATION", "MAP 4944",
       "DIESEL"), and only rewrite the specific runs inside it that hold the
       dynamic value - address, "TAX PAID" (both places it appears), "CME 3%"
       and the two names at the bottom are matched explicitly below and
       deliberately left untouched.
       ===================================================================== */

    /** Surname / apelyido from the truck's driver field.
     *    "DELA CRUZ, JUAN" -> "DELA CRUZ"  (comma = "SURNAME, FIRST NAME")
     *    "JUAN DELA CRUZ"  -> "CRUZ"       (no comma = last word)
     *    "JAMERO"          -> "JAMERO"     (single word, used as-is)
     * Adjust this if your drivers are entered a different way. */
    function wc_driver_surname(string $fullName): string {
        $fullName = trim($fullName);
        if ($fullName === '') { return ''; }
        if (strpos($fullName, ',') !== false) {
            return trim(explode(',', $fullName, 2)[0]);
        }
        $words = preg_split('/\s+/', $fullName);
        return end($words);
    }

    /**
     * Finds the index (within $nodes, a list of <w:t> elements) of the LAST
     * run needed to spell out $label, by concatenating run text starting
     * from node 0. Used to skip past a label such as "MOGAS R91" that Word
     * has split across two runs ("MOGAS R9" + "1") before touching the
     * quantity that follows it.
     */
    function wc_label_end_index(array $nodes, string $label): ?int {
        $acc = '';
        foreach ($nodes as $i => $t) {
            $acc .= (string)$t->nodeValue;
            if (trim($acc) === $label) { return $i; }
            if (strlen(trim($acc)) > strlen($label)) { return null; }
        }
        return null;
    }

    /**
     * Replaces the run(s) of digits immediately after a paragraph's leading
     * $label with $value (which may be '' to show nothing). Everything
     * before the label and everything after the digit run - including any
     * static text like "CME 3%" or "TAX PAID" - is left completely alone.
     */
    function wc_set_quantity_line(DOMElement $p, DOMXPath $xp, string $label, string $value): void {
        $nodes = dr_runs($p, $xp);
        if (!$nodes) { return; }

        $labelEnd = wc_label_end_index($nodes, $label);
        if ($labelEnd === null) { return; }

        $start = $labelEnd + 1;
        $end = $start;
        while ($end < count($nodes) && preg_match('/^\d+$/', trim((string)$nodes[$end]->nodeValue))) {
            $end++;
        }
        $end--;
        if ($end < $start) { return; } // no digit run found right after the label - template may have changed

        $first = true;
        for ($i = $start; $i <= $end; $i++) {
            if ($first) {
                dr_write_run($nodes[$i], $value);
                $first = false;
            } else {
                $nodes[$i]->nodeValue = '';
            }
        }
    }

    /**
     * Blanks out only the run(s) that spell a paragraph's leading $label
     * (e.g. "MOGAS R91"), leaving every run after it - including static
     * text such as "TAX PAID" - completely untouched. Used when a product
     * was not loaded: the label (and, separately, its quantity via
     * wc_set_quantity_line) disappears, but anything else on the same
     * line stays exactly as printed.
     */
    function wc_clear_label(DOMElement $p, DOMXPath $xp, string $label): void {
        $nodes = dr_runs($p, $xp);
        if (!$nodes) { return; }

        $labelEnd = wc_label_end_index($nodes, $label);
        if ($labelEnd === null) { return; }

        for ($i = 0; $i <= $labelEnd; $i++) {
            $nodes[$i]->nodeValue = '';
        }
    }

    /** Appends $suffix to the run whose trimmed text exactly matches $matchText (e.g. turns "DR#" into "DR# 123"), leaving every other run untouched. */
    function wc_append_after_run(DOMElement $p, DOMXPath $xp, string $matchText, string $suffix): bool {
        foreach (dr_runs($p, $xp) as $t) {
            if (trim((string)$t->nodeValue) === $matchText) {
                $t->nodeValue = rtrim((string)$t->nodeValue) . $suffix;
                $t->setAttribute('xml:space', 'preserve');
                return true;
            }
        }
        return false;
    }

    /**
     * Builds a temporary WC .docx for the given loading ticket, from the
     * master template. Returns the path of the generated temp file.
     * LT_WC_TEMPLATE is opened read-only via copy() and is never written to.
     */
    function wc_generate_docx(array $t): string {
        if (!class_exists('ZipArchive')) { throw new RuntimeException('The PHP "zip" extension is required to generate the WC.'); }
        if (!class_exists('DOMDocument')) { throw new RuntimeException('The PHP "dom" extension is required to generate the WC.'); }
        // Accept either the system's underscore filename or the original Word filename with spaces.
        $wcTemplate = LT_WC_TEMPLATE;
        if (!is_file($wcTemplate)) {
            $wcTemplate = PF_PUBLIC . '/assets/FORMAT FOR WITHDRAWAL CERTIFICATE.docx';
        }
        if (!is_file($wcTemplate)) {
            throw new RuntimeException('WC template not found. Expected either assets/FORMAT_FOR_WITHDRAWAL_CERTIFICATE.docx or assets/FORMAT FOR WITHDRAWAL CERTIFICATE.docx.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'wc_');
        if ($tmp === false) { throw new RuntimeException('Could not create a temporary file.'); }
        @rename($tmp, $tmp . '.docx');
        $tmp .= '.docx';

        if (!copy($wcTemplate, $tmp)) {
            throw new RuntimeException('Could not create a working copy of the WC template.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmp) !== true) {
            @unlink($tmp);
            throw new RuntimeException('Could not open the WC template as a docx package.');
        }

        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            $zip->close(); @unlink($tmp);
            throw new RuntimeException('WC template is missing word/document.xml.');
        }

        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        if (!$dom->loadXML($xml)) {
            $zip->close(); @unlink($tmp);
            throw new RuntimeException('Could not parse the WC template XML.');
        }

        $xp = new DOMXPath($dom);
        $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        /* ---- Dynamic values, all sourced from the selected ticket only ---- */
        $newHauler  = (string)($t['hauler'] ?? '');
        $newPlate   = (string)($t['plate'] ?? '');
        $newSurname = wc_driver_surname((string)($t['driver'] ?? ''));
        $ticketNo   = (int)($t['no'] ?? 0);

        /* WC date follows the date saved with this ticket (new tickets default to today's Asia/Manila date). */
        $wcDateDt = DateTime::createFromFormat('!Y-m-d', (string)($t['date'] ?? ''), new DateTimeZone(LT_TZ));
        if (!$wcDateDt || $wcDateDt->format('Y-m-d') !== (string)($t['date'] ?? '')) {
            $wcDateDt = lt_now();
        }
        $wcDate = lt_date_label($wcDateDt);

        $tot = $t['totals'] ?? [];
        $ado = (int)($tot['ADO'] ?? 0);
        $r91 = (int)($tot['R91'] ?? 0);
        $r95 = (int)($tot['R95'] ?? 0);
        $total = $ado + $r91 + $r95; // ETHANOL has no line on this template and is not part of the WC total

        /* Same quantity logic as the DR: real quantity, or "0000" when not loaded. */
        $adoTxt   = lt_qty_text($ado);
        $r91Txt   = lt_qty_text($r91);
        $r95Txt   = lt_qty_text($r95);
        $totalTxt = lt_qty_text($total);

        foreach (iterator_to_array($xp->query('//w:p')) as $p) {
            /** @var DOMElement $p */
            $trim = trim(dr_ptext($p, $xp));

            if ($trim === 'MOTOLANE GAS STATION') {
                dr_set_named_text($p, $xp, 'MOTOLANE GAS STATION', $newHauler);
            } elseif (
                strpos($trim, 'MAP 4944') === 0 ||
                strpos($trim, 'KAE 1891') === 0 ||
                (strpos($trim, 'ANTOJO') !== false && preg_match('/[A-Z]{2,4}\\s*\\d{3,5}/', $trim))
            ) {
                /*
                 * Support both the older sample (MAP 4944 / JAMERO) and the
                 * currently supplied template (KAE 1891 / ANTOJO).
                 * Replace only the known sample-value runs. The address text
                 * on this same line remains manual and is left untouched.
                 */
                dr_set_named_text($p, $xp, 'MAP 4944', $newPlate);
                dr_set_named_text($p, $xp, 'KAE 1891', $newPlate);
                dr_set_named_text($p, $xp, 'JAMERO', $newSurname);
                dr_set_named_text($p, $xp, 'ANTOJO', $newSurname);

            } elseif (preg_match('/^(?:JAN\.?|FEB\.?|MAR\.?|APR\.?|MAY|JUNE?|JULY?|AUG\.?|SEPT?\.?|OCT\.?|NOV\.?|DEC\.?)\s+\d{1,2},\s*\d{4}$/i', $trim)) {
                // The template already has a date line: replace its text rather than adding a duplicate date.
                $dateNodes = dr_runs($p, $xp);
                if ($dateNodes) {
                    dr_write_run($dateNodes[0], $wcDate);
                    for ($di = 1; $di < count($dateNodes); $di++) { $dateNodes[$di]->nodeValue = ''; }
                }
            } elseif (strpos($trim, 'DIESEL') === 0) {
                // DIESEL line is never removed: only the quantity changes (0000 when not
                // loaded). "CME 3%" is static template text and always stays.
                wc_set_quantity_line($p, $xp, 'DIESEL', $adoTxt);
            } elseif (strpos($trim, 'MOGAS R91') === 0) {
                // Label stays; quantity is the real value or 0000. "TAX PAID" on this line is untouched.
                wc_set_quantity_line($p, $xp, 'MOGAS R91', $r91Txt);
            } elseif (strpos($trim, 'MOGAS R95') === 0) {
                wc_set_quantity_line($p, $xp, 'MOGAS R95', $r95Txt);
            } elseif (strpos($trim, 'TOTAL') === 0) {
                wc_set_quantity_line($p, $xp, 'TOTAL', $totalTxt);
            } elseif (strpos($trim, 'DR#') !== false) {
                // the "TAX PAID" text on this same line is left untouched
            } elseif ($trim === '//PUT ADDRESS') {
                // KEEP ADDRESS UNCHANGED - manual field per spec
            } elseif (strpos($trim, 'HEDDA LYNN') === 0) {
                // KEEP THE TWO BOTTOM NAMES UNCHANGED
            }
            /* Everything else (the company name heading, etc.) is left completely untouched. */
        }

        $newXml = $dom->saveXML();
        $zip->deleteName('word/document.xml');
        $zip->addFromString('word/document.xml', $newXml);
        $zip->close();

        return $tmp;
    }

    /* =====================================================================
       TOP UP + NOV (Notice of Violation)
       truck_topups    : liters added to a compartment (kept per plate = per vehicle)
       truck_sanctions : SUSPENDED (until a date) or BANNED (permanent, can be reactivated)
       trucks.status is never touched: lt_trucks_load() overlays the sanction on ACTIVE trucks,
       so any status other than ACTIVE already blocks loading everywhere.
       ===================================================================== */
    function lt_topup_init(): void {
        static $done = false; if ($done) { return; } $done = true;
        $db = pafuel_db();
        $db->exec("CREATE TABLE IF NOT EXISTS truck_sanctions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            plate VARCHAR(40) NOT NULL,
            scope VARCHAR(8) NOT NULL DEFAULT 'TRUCK',
            driver VARCHAR(80) NOT NULL DEFAULT '',
            sanction VARCHAR(12) NOT NULL,
            until_date DATE NULL,
            reason VARCHAR(255) NULL,
            created_by VARCHAR(60) NULL,
            created_at DATETIME NOT NULL,
            lifted_at DATETIME NULL,
            lifted_by VARCHAR(60) NULL,
            lift_note VARCHAR(120) NULL,
            KEY idx_sanctions_plate (plate)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        /* NOV can hit the truck (plate) and/or the driver: older installs get the new scope column (existing rows stay TRUCK). */
        try { if (!$db->query("SHOW COLUMNS FROM truck_sanctions LIKE 'scope'")->fetch()) { $db->exec("ALTER TABLE truck_sanctions ADD COLUMN scope VARCHAR(8) NOT NULL DEFAULT 'TRUCK' AFTER plate"); } }
        catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('[PA FUEL sanctions scope column] ' . $e->getMessage()); }
        /* One entry per "Record Top Up" click (who / when / which truck), and one item per compartment in that entry. */
        $fresh = !$db->query("SHOW TABLES LIKE 'truck_topup_entries'")->fetch();
        $db->exec("CREATE TABLE IF NOT EXISTS truck_topup_entries (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            plate VARCHAR(40) NOT NULL,
            driver VARCHAR(80) NOT NULL DEFAULT '',
            account VARCHAR(160) NOT NULL DEFAULT '',
            hauler VARCHAR(160) NOT NULL DEFAULT '',
            created_by VARCHAR(60) NULL,
            created_at DATETIME NOT NULL,
            KEY idx_tue_plate (plate),
            KEY idx_tue_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS truck_topup_items (
            entry_id INT UNSIGNED NOT NULL,
            comp_no TINYINT UNSIGNED NOT NULL,
            volume INT UNSIGNED NOT NULL,
            PRIMARY KEY (entry_id, comp_no)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        /* The loading ticket a top up belongs to (older entries stay empty). */
        if (!$db->query("SHOW COLUMNS FROM truck_topup_entries LIKE 'ticket_no'")->fetch()) { $db->exec('ALTER TABLE truck_topup_entries ADD COLUMN ticket_no INT NULL'); }
        /* First run only: carry over top ups saved by earlier versions (table truck_topups, which is left untouched). */
        if ($fresh) {
            try {
                if ($db->query("SHOW TABLES LIKE 'truck_topups'")->fetch()) {
                    $who = []; foreach (lt_trucks_load() as $t) { $k = lt_plate($t['plate']); if (!isset($who[$k])) { $who[$k] = [(string)$t['account'], (string)$t['hauler']]; } }
                    $groups = [];
                    foreach ($db->query("SELECT plate, driver, created_by, created_at, comp_no, volume FROM truck_topups ORDER BY created_at, id") as $r) {
                        $g = lt_plate($r['plate']) . '|' . $r['created_at'];
                        if (!isset($groups[$g])) { $groups[$g] = ['plate' => lt_plate($r['plate']), 'driver' => (string)$r['driver'], 'by' => (string)$r['created_by'], 'at' => (string)$r['created_at'], 'items' => []]; }
                        $groups[$g]['items'][(int)$r['comp_no']] = ($groups[$g]['items'][(int)$r['comp_no']] ?? 0) + (int)$r['volume'];
                    }
                    $db->beginTransaction();
                    $ie = $db->prepare("INSERT INTO truck_topup_entries (plate, driver, account, hauler, created_by, created_at) VALUES (?,?,?,?,?,?)");
                    $ii = $db->prepare("INSERT INTO truck_topup_items (entry_id, comp_no, volume) VALUES (?,?,?)");
                    foreach ($groups as $g) {
                        $ie->execute([$g['plate'], $g['driver'], $who[$g['plate']][0] ?? '', $who[$g['plate']][1] ?? '', $g['by'], $g['at']]);
                        $id = (int)$db->lastInsertId();
                        foreach ($g['items'] as $c => $v) { $ii->execute([$id, (int)$c, (int)$v]); }
                    }
                    $db->commit();
                }
            } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } if ($db->inTransaction()) { $db->rollBack(); } error_log('[PA FUEL top up migration] ' . $e->getMessage()); }
        }
    }
    /* Save one "Record Top Up": $items = [compNo => liters > 0]. Returns the entry id. */
    /* The truck's latest loading tickets, newest first (for the Top Up form and to check what it posts). */
    function lt_topup_tickets(string $plate): array {
        $st = pafuel_db()->prepare('SELECT ticket_no, ticket_date FROM loading_tickets WHERE plate = ? AND ticket_no IS NOT NULL ORDER BY ticket_no DESC LIMIT 10');
        $st->execute([lt_plate($plate)]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
    function lt_topup_record(array $truck, array $items, string $user, int $ticketNo = 0): int {
        lt_topup_init(); $db = pafuel_db(); $now = lt_now()->format('Y-m-d H:i:s');
        /* Double click / resend guard: the same user sending the same liters for the same plate within 15 seconds is the same entry. */
        $since = lt_now(); $since->modify('-15 seconds');
        $last = $db->prepare("SELECT id FROM truck_topup_entries WHERE plate = ? AND created_by = ? AND created_at >= ? AND COALESCE(ticket_no, 0) = ? ORDER BY id DESC LIMIT 1");
        $last->execute([lt_plate($truck['plate']), lt_text($user, 60), $since->format('Y-m-d H:i:s'), $ticketNo]);
        $lid = (int)$last->fetchColumn();
        if ($lid > 0) {
            $cur = []; $new = [];
            $li = $db->prepare("SELECT comp_no, volume FROM truck_topup_items WHERE entry_id = ?"); $li->execute([$lid]);
            foreach ($li->fetchAll() as $i) { $cur[(int)$i['comp_no']] = (int)$i['volume']; }
            foreach ($items as $c => $v) { $new[(int)$c] = (int)$v; }
            ksort($cur); ksort($new);
            if ($cur === $new) { return $lid; }
        }
        $db->beginTransaction();
        try {
            $db->prepare("INSERT INTO truck_topup_entries (plate, driver, account, hauler, created_by, created_at, ticket_no) VALUES (?,?,?,?,?,?,?)")
               ->execute([lt_plate($truck['plate']), lt_text((string)$truck['driver'], 80), lt_text((string)$truck['account'], 160), lt_text((string)$truck['hauler'], 160), lt_text($user, 60), $now, $ticketNo ?: null]);
            $id = (int)$db->lastInsertId(); $ii = $db->prepare("INSERT INTO truck_topup_items (entry_id, comp_no, volume) VALUES (?,?,?)");
            foreach ($items as $c => $v) { $ii->execute([$id, (int)$c, (int)$v]); }
            $db->commit();
        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } $db->rollBack(); throw $e; }
        return $id;
    }
    /* Today's top ups only (Manila time): [plate => ['total' => int, 'comps' => [compNo => liters]]]. Starts again every day. */
    /* [plate => liters of its LARGEST single top up, all time]. Compared with the truck's tolerance (0.1% of its capacity). */
    function lt_topup_largest(): array {
        $o = [];
        foreach (pafuel_db()->query('SELECT plate, MAX(total) v FROM (SELECT e.id, e.plate, SUM(i.volume) total FROM truck_topup_entries e JOIN truck_topup_items i ON i.entry_id = e.id GROUP BY e.id, e.plate) x GROUP BY plate') as $r) { $o[(string)$r['plate']] = (int)$r['v']; }
        return $o;
    }
    /* [plate => top up volume in liters] for a month and / or year (0 = any, so overall) */
    function lt_topup_overall(int $year = 0, int $month = 0): array {
        lt_topup_init(); $w = []; $a = [];
        if ($year > 0) { $w[] = 'YEAR(e.created_at) = ?'; $a[] = $year; }
        if ($month > 0) { $w[] = 'MONTH(e.created_at) = ?'; $a[] = $month; }
        $st = pafuel_db()->prepare('SELECT e.plate, SUM(i.volume) v FROM truck_topup_entries e JOIN truck_topup_items i ON i.entry_id = e.id' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' GROUP BY e.plate');
        $st->execute($a); $o = [];
        foreach ($st as $r) { $p = lt_plate($r['plate']); $o[$p] = ($o[$p] ?? 0) + (int)$r['v']; }
        return $o;
    }
    /* [plate => number of top ups recorded] for a month and / or year (0 = any): one "Record Top Up" click = one top up. */
    function lt_topup_counts(int $year = 0, int $month = 0): array {
        lt_topup_init(); $w = []; $a = [];
        if ($year > 0) { $w[] = 'YEAR(created_at) = ?'; $a[] = $year; }
        if ($month > 0) { $w[] = 'MONTH(created_at) = ?'; $a[] = $month; }
        $st = pafuel_db()->prepare('SELECT plate, COUNT(*) c FROM truck_topup_entries' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' GROUP BY plate');
        $st->execute($a); $o = [];
        foreach ($st as $r) { $p = lt_plate($r['plate']); $o[$p] = ($o[$p] ?? 0) + (int)$r['c']; }
        return $o;
    }
    /* Years that have top up entries (newest first); the current year is always listed. */
    function lt_topup_years(): array {
        lt_topup_init(); $y = [(int)lt_now()->format('Y')];
        foreach (pafuel_db()->query('SELECT DISTINCT YEAR(created_at) y FROM truck_topup_entries') as $r) { $y[] = (int)$r['y']; }
        $y = array_values(array_unique(array_filter($y))); rsort($y); return $y;
    }
    function lt_topup_today(): array {
        lt_topup_init(); $o = [];
        $st = pafuel_db()->prepare("SELECT e.plate, i.comp_no, SUM(i.volume) v FROM truck_topup_entries e JOIN truck_topup_items i ON i.entry_id = e.id WHERE e.created_at >= ? GROUP BY e.plate, i.comp_no");
        $st->execute([lt_now()->format('Y-m-d') . ' 00:00:00']);
        foreach ($st as $r) {
            $p = lt_plate($r['plate']); if (!isset($o[$p])) { $o[$p] = ['total' => 0, 'comps' => []]; }
            $o[$p]['comps'][(int)$r['comp_no']] = (int)$r['v']; $o[$p]['total'] += (int)$r['v'];
        }
        return $o;
    }
    /* Top Up History filters: q, account, from, to (Y-m-d), min (liters per entry). Returns [WHERE sql, args]. */
    function lt_topup_hist_where(array $f): array {
        $w = []; $a = [];
        $q = trim((string)($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $w[] = "(plate LIKE ? OR REPLACE(plate, ' ', '') LIKE ? OR driver LIKE ? OR hauler LIKE ? OR account LIKE ?)";
            array_push($a, $like, str_replace(' ', '', $like), $like, $like, $like);
        }
        if (trim((string)($f['account'] ?? '')) !== '') { $w[] = 'account = ?'; $a[] = (string)$f['account']; }
        if (lt_expiry_norm($f['from'] ?? '') !== '') { $w[] = 'created_at >= ?'; $a[] = $f['from'] . ' 00:00:00'; }
        if (lt_expiry_norm($f['to'] ?? '') !== '') { $w[] = 'created_at < ?'; $a[] = date('Y-m-d', strtotime($f['to'] . ' +1 day')) . ' 00:00:00'; }
        if ((int)($f['min'] ?? 0) > 0) { $w[] = 'total >= ?'; $a[] = (int)$f['min']; }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $a];
    }
    function lt_topup_hist_base(): string {
        return "(SELECT e.id, e.plate, e.driver, e.account, e.hauler, e.created_by, e.created_at, COALESCE(t.total, 0) AS total
                 FROM truck_topup_entries e LEFT JOIN (SELECT entry_id, SUM(volume) AS total FROM truck_topup_items GROUP BY entry_id) t ON t.entry_id = e.id) x";
    }
    /* mode 'entries': one row per Record Top Up (with its compartments), paged. mode 'trucks': one row per plate, ranked by total.
       Returns ['rows' => [...], 'count' => entries matching, 'sum' => liters matching]. */
    function lt_topup_hist_search(array $f, string $mode, int $limit, int $offset): array {
        lt_topup_init(); $db = pafuel_db(); [$where, $args] = lt_topup_hist_where($f); $base = lt_topup_hist_base();
        $c = $db->prepare("SELECT COUNT(*) c, COALESCE(SUM(total), 0) s FROM $base$where"); $c->execute($args); $cs = $c->fetch();
        $out = ['rows' => [], 'count' => (int)$cs['c'], 'sum' => (int)$cs['s']];
        if ($mode === 'trucks') {
            $st = $db->prepare("SELECT plate, COUNT(*) n, SUM(total) tot, MAX(created_at) last_at,
                SUBSTRING_INDEX(GROUP_CONCAT(account ORDER BY created_at DESC, id DESC SEPARATOR '||'), '||', 1) account,
                SUBSTRING_INDEX(GROUP_CONCAT(driver ORDER BY created_at DESC, id DESC SEPARATOR '||'), '||', 1) driver
                FROM $base$where GROUP BY plate ORDER BY tot DESC, n DESC, plate");
            $st->execute($args); $out['rows'] = $st->fetchAll(); return $out;
        }
        $sort = (string)($f['sort'] ?? 'new');
        $ord = $sort === 'old' ? 'created_at ASC, id ASC' : ($sort === 'high' ? 'total DESC, created_at DESC' : ($sort === 'low' ? 'total ASC, created_at DESC' : 'created_at DESC, id DESC'));
        $st = $db->prepare("SELECT * FROM $base$where ORDER BY $ord LIMIT " . (int)$limit . " OFFSET " . (int)$offset);
        $st->execute($args); $rows = $st->fetchAll();
        if ($rows) {
            $ids = array_map(function ($r) { return (int)$r['id']; }, $rows); $by = [];
            foreach ($db->query("SELECT entry_id, comp_no, volume FROM truck_topup_items WHERE entry_id IN (" . implode(',', $ids) . ") ORDER BY comp_no") as $i) { $by[(int)$i['entry_id']][] = $i; }
            foreach ($rows as $k => $r) { $rows[$k]['items'] = $by[(int)$r['id']] ?? []; }
        }
        $out['rows'] = $rows; return $out;
    }
    function lt_topup_accounts(): array {
        lt_topup_init(); $o = [];
        foreach (lt_trucks_load() as $t) { if (trim((string)$t['account']) !== '') { $o[(string)$t['account']] = (string)$t['account']; } }
        foreach (pafuel_db()->query("SELECT DISTINCT account FROM truck_topup_entries WHERE account <> ''") as $r) { $o[(string)$r['account']] = (string)$r['account']; }
        natcasesort($o); return array_values($o);
    }
    /* Is this sanction row in force today? BANNED: until lifted. SUSPENDED: until the chosen date (that day it is lifted). */
    function lt_sanction_in_force(array $r): bool {
        if (!empty($r['lifted_at'])) { return false; }
        if (($r['sanction'] ?? '') === 'BANNED') { return true; }
        $u = lt_expiry_norm($r['until_date'] ?? '');
        return $u !== '' && $u > lt_now()->format('Y-m-d');
    }
    function lt_sanction_state(array $r): string {
        if (!empty($r['lifted_at'])) { return 'LIFTED'; }
        if (lt_sanction_in_force($r)) { return (string)$r['sanction']; }
        return 'ENDED';
    }
    /* Open sanctions in force right now, split by scope: ['truck' => [plate => row], 'driver' => [DRIVER NAME (upper) => row]] */
    function lt_sanctions_scan(): array {
        lt_topup_init(); $o = ['truck' => [], 'driver' => []]; $ended = [];
        foreach (pafuel_db()->query("SELECT * FROM truck_sanctions WHERE lifted_at IS NULL ORDER BY id") as $r) {
            $isD = ($r['scope'] ?? 'TRUCK') === 'DRIVER';
            $k = $isD ? strtoupper(lt_text($r['driver'], 80)) : lt_plate($r['plate']); $b = $isD ? 'driver' : 'truck';
            if (lt_sanction_in_force($r)) { $o[$b][$k] = $r; } else { unset($o[$b][$k]); $ended[] = $r; }
        }
        if ($ended) { lt_sanctions_close_ended($ended); }
        return $o;
    }
    /* [plate => sanction row] for every plate that is suspended / banned right now */
    function lt_sanctions_active(): array { return lt_sanctions_scan()['truck']; }
    /* [DRIVER NAME (upper) => sanction row] for every driver that is suspended / banned right now */
    function lt_sanctions_active_drivers(): array { return lt_sanctions_scan()['driver']; }
    /* Last driver saved in a top up for this plate ('' if none): the default driver in the NOV form. */
    function lt_topup_last_driver(string $plate): string {
        lt_topup_init();
        $st = pafuel_db()->prepare("SELECT driver FROM truck_topup_entries WHERE plate = ? AND driver <> '' ORDER BY created_at DESC, id DESC LIMIT 1");
        $st->execute([lt_plate($plate)]);
        return (string)$st->fetchColumn();
    }
    /* A suspension whose date has come already lets the truck load again (lt_sanction_in_force). Here it is also CLOSED in the table
       (lifted_by SYSTEM, lifted_at = the end date) so the sanction history shows it ended by itself, and the audit log records it. */
    function lt_sanctions_close_ended(array $rows): void {
        try {
            $st = pafuel_db()->prepare("UPDATE truck_sanctions SET lifted_at = ?, lifted_by = 'SYSTEM', lift_note = 'Suspension ended automatically' WHERE id = ? AND lifted_at IS NULL");
            foreach ($rows as $r) {
                $u = lt_expiry_norm($r['until_date'] ?? '');
                $st->execute([($u !== '' ? $u : lt_now()->format('Y-m-d')) . ' 00:00:00', (int)$r['id']]);
                if ($st->rowCount() > 0 && function_exists('sec_audit')) { sec_audit('TRUCK_REACTIVATED_AUTO', 'SUCCESS', null, ($r['scope'] ?? 'TRUCK') === 'DRIVER' ? ['target_type' => 'driver', 'target_id' => (string)$r['driver']] : ['target_type' => 'truck', 'target_id' => lt_plate($r['plate'])]); }
            }
        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('[PA FUEL sanctions auto-close] ' . $e->getMessage()); }
    }
    /* A truck's plate was corrected / changed: its NOV history and its top up history follow it, so a ban cannot be dropped by renaming the plate. */
    function lt_truck_plate_renamed(string $old, string $new): void {
        $old = lt_plate($old); $new = lt_plate($new);
        if ($old === '' || $new === '' || $old === $new) { return; }
        try {
            lt_topup_init(); $db = pafuel_db();
            $db->prepare("UPDATE truck_sanctions SET plate = ? WHERE plate = ?")->execute([$new, $old]);
            $db->prepare("UPDATE truck_topup_entries SET plate = ? WHERE plate = ?")->execute([$new, $old]);
        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('[PA FUEL plate rename follow-up] ' . $e->getMessage()); }
    }
    function lt_sanctions_overlay(array $trucks): array {
        try {
            $sx = lt_sanctions_scan(); $st = $sx['truck']; $sd = $sx['driver'];
            foreach ($trucks as $k => $t) {
                if (($t['status'] ?? '') !== 'ACTIVE') { continue; }
                $p = lt_plate($t['plate'] ?? ''); $d = strtoupper(lt_text($t['driver'] ?? '', 80));
                if (isset($st[$p])) { $trucks[$k]['status'] = (string)$st[$p]['sanction']; $trucks[$k]['sanction'] = $st[$p]; }
                elseif ($d !== '' && isset($sd[$d])) { $trucks[$k]['status'] = (string)$sd[$d]['sanction']; $trucks[$k]['sanction'] = $sd[$d]; }
            }
        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('[PA FUEL sanctions] ' . $e->getMessage()); }
        return $trucks;
    }
    function lt_sanction_history(string $plate): array {
        lt_topup_init();
        $st = pafuel_db()->prepare("SELECT * FROM truck_sanctions WHERE plate = ? ORDER BY created_at DESC, id DESC");
        $st->execute([lt_plate($plate)]);
        return $st->fetchAll();
    }
    /* Issue a NOV on the TRUCK (plate) or on the DRIVER (that driver on any truck). A sanction still in force on the same target is closed first (so a suspension can be upgraded to a ban). */
    function lt_sanction_apply(string $plate, string $driver, string $type, string $until, string $reason, string $user, string $scope = 'TRUCK'): void {
        lt_topup_init(); $db = pafuel_db(); $now = lt_now()->format('Y-m-d H:i:s'); $plate = lt_plate($plate);
        $scope = $scope === 'DRIVER' ? 'DRIVER' : 'TRUCK'; $driver = lt_text($driver, 80);
        $db->beginTransaction();
        try {
            if ($scope === 'DRIVER') {
                $up = $db->prepare("UPDATE truck_sanctions SET lifted_at = ?, lifted_by = ?, lift_note = ? WHERE scope = 'DRIVER' AND driver = ? AND lifted_at IS NULL");
                $up->execute([$now, lt_text($user, 60), 'Replaced by a new NOV', $driver]);
            } else {
                $up = $db->prepare("UPDATE truck_sanctions SET lifted_at = ?, lifted_by = ?, lift_note = ? WHERE plate = ? AND scope = 'TRUCK' AND lifted_at IS NULL");
                $up->execute([$now, lt_text($user, 60), 'Replaced by a new NOV', $plate]);
            }
            $in = $db->prepare("INSERT INTO truck_sanctions (plate, scope, driver, sanction, until_date, reason, created_by, created_at) VALUES (?,?,?,?,?,?,?,?)");
            $in->execute([$plate, $scope, $driver, $type, $type === 'SUSPENDED' ? $until : null, $reason !== '' ? lt_text($reason, 255) : null, lt_text($user, 60), $now]);
            $db->commit();
        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } $db->rollBack(); throw $e; }
    }
    /* Reactivate: lift the open sanction on this plate (TRUCK) or on this driver (DRIVER). */
    function lt_sanction_lift(string $plate, string $user, string $note = 'Reactivated', string $scope = 'TRUCK', string $driver = ''): bool {
        lt_topup_init();
        if ($scope === 'DRIVER') {
            $st = pafuel_db()->prepare("UPDATE truck_sanctions SET lifted_at = ?, lifted_by = ?, lift_note = ? WHERE scope = 'DRIVER' AND driver = ? AND lifted_at IS NULL");
            $st->execute([lt_now()->format('Y-m-d H:i:s'), lt_text($user, 60), $note, lt_text($driver, 80)]);
            return $st->rowCount() > 0;
        }
        $st = pafuel_db()->prepare("UPDATE truck_sanctions SET lifted_at = ?, lifted_by = ?, lift_note = ? WHERE plate = ? AND scope = 'TRUCK' AND lifted_at IS NULL");
        $st->execute([lt_now()->format('Y-m-d H:i:s'), lt_text($user, 60), $note, lt_plate($plate)]);
        return $st->rowCount() > 0;
    }
    /* Who may issue a NOV and reactivate a truck: Administrators and Operators (every NOV / reactivation is audit-logged with the user).
       To make it Administrator-only again, change the body to: return lt_can_manage(); */
    function lt_can_nov(): bool { return lt_can_manage() || app_is_operator(); }
    /* Wording for "this truck cannot be loaded" */
    function lt_block_reason(array $t): string {
        $s = (string)($t['status'] ?? '');
        if ($s === 'SUSPENDED') { $u = lt_expiry_norm($t['sanction']['until_date'] ?? ''); return 'is SUSPENDED' . ($u !== '' ? ' until ' . date('M j, Y', strtotime($u)) : '') . ' and cannot be loaded.'; }
        if ($s === 'BANNED') { return 'is BANNED and cannot be loaded.'; }
        return 'is INACTIVE and cannot be loaded.';
    }
    /* Red alert for the Create Ticket tab when the truck cannot be loaded (same look as TRUCK NOT FOUND). */
    function lt_block_alert(array $t): string {
        $e = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
        $s = (string)($t['status'] ?? '');
        $title = $s === 'BANNED' ? 'TRUCK BANNED' : ($s === 'SUSPENDED' ? 'TRUCK SUSPENDED' : 'TRUCK INACTIVE');
        $why = trim((string)($t['sanction']['reason'] ?? ''));
        return '<div class="lt-msg err lt-no-truck-alert" role="alert" aria-live="assertive"><span class="lt-alert-icon" aria-hidden="true">'
             . '<svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 2.6 17.2A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg></span>'
             . '<span><strong class="lt-alert-title">' . $title . '</strong><p class="lt-alert-copy">Truck <span class="lt-plate-chip">' . $e($t['plate'] ?? '') . '</span> / ' . $e($t['driver'] ?? '') . ' '
             . $e(lt_block_reason($t)) . ($why !== '' ? ' Reason: ' . $e($why) : '') . ' A Loading Ticket cannot be created for this truck.</p></span></div>';
    }
    /* A plate with several drivers: a suspension / ban belongs to the plate, so one alert covers all of them ('' when the plate is not sanctioned). */
    function lt_block_alert_plate(array $matches): string {
        foreach ($matches as $m) { if (in_array((string)($m['status'] ?? ''), ['SUSPENDED', 'BANNED'], true) && (($m['sanction']['scope'] ?? 'TRUCK') !== 'DRIVER')) { return lt_block_alert($m); } }
        return '';
    }

    /* ===== TANK PLANNER INTEGRATION =====================================
       Shared storage/logic lives in tank_store.php (also used by
       fuel_tank_loading_planner.php). Ticket volumes are NOT changed here.
       recent_load_store.php feeds the per-lorry RECENT LOAD table (today only). */
    require_once __DIR__ . '/tank_store.php';
    require_once __DIR__ . '/recent_load_store.php';
    /* LT_LIB_ONLY: authority_lib.php loads this file only for its functions (trucks, ticket build/save). Nothing below runs, nothing is rendered. */