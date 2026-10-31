<?php
    /* =====================================================================
       PA FUEL LOADING TICKET SYSTEM  (single-file module, text-file storage)
       Drop this folder into your dashboard and link to loading_ticket.php.
       ---------------------------------------------------------------------
       EDIT THE CONFIG BLOCK BELOW TO MATCH YOUR EXISTING SYSTEM.
       ===================================================================== */
    require_once __DIR__ . '/common.php';

    /* ---- CONFIG ---------------------------------------------------------- */
    const LT_LOGIN_KEYS   = ['user_id']; // any one set = logged in
    const LT_LOGIN_URL    = 'login.php';                                              // redirect if not logged in
    const LT_ROLE_KEY     = 'role';                                                   // $_SESSION key holding the role
    const LT_MANAGE_ROLES = ['admin'];      // roles allowed to add/edit/delete trucks
    const LT_PHASE_SWITCH_ROLES = ['admin']; // roles allowed to switch the active PHASE 1 / PHASE 2 (same rule as the Fuel Tank Loading Planner)
    const LT_HEADER_FILE  = __DIR__ . '/layout_header.php';
    const LT_FOOTER_FILE  = __DIR__ . '/layout_footer.php';
    const LT_START_NUMBER = 1;    // first ticket number if no tickets exist yet (tickets then continue from the latest)
    const LT_TZ           = 'Asia/Manila';
    const LT_DATA_DIR     = APP_DATA;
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
    const LT_DR_TEMPLATE = __DIR__ . '/assets/FORMAT_FOR_DR.docx';
    /* The DR's SO# is read from the SO already saved in the originating Authority.
       The Loading Ticket CREATE page does NOT add or ask for an SO field. */

    /* ---- WC (WITHDRAWAL CERTIFICATE) CONFIG -------------------------------
       Upload the master Word template "FORMAT FOR WITHDRAWAL CERTIFICATE.docx"
       to the path below (create the folder if it does not exist yet). The
       file is NEVER modified - every WC request works on a temporary copy,
       exactly like the DR above. */
    const LT_WC_TEMPLATE = __DIR__ . '/assets/FORMAT_FOR_WITHDRAWAL_CERTIFICATE.docx';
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
    function lt_redirect(string $q = ''): void { header('Location: ' . basename($_SERVER['PHP_SELF']) . ($q !== '' ? '?' . $q : '')); exit; }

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
        } catch (Throwable $e) {
            error_log('[PA FUEL compartment seal columns migration] ' . $e->getMessage());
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
            } catch (Throwable $e) {
                /* Keep the page available; truck_save reports a clear error if the old index blocks multiple drivers. */
                error_log('[PA FUEL 118 driver index migration] ' . $e->getMessage());
            }
        }
    }
    function lt_locked(callable $fn) { return $fn(); }
    function lt_backup(string $name): void {}
    function lt_write_atomic(string $name, string $content): void { throw new RuntimeException('Direct text storage is disabled; use MySQL.'); }
    function lt_trucks_load(): array {
        $out=[]; $rows=pafuel_db()->query("SELECT plate,account,hauler,driver,compartments,cap1,cap2,cap3,cap4,cap5,cap6,cap7,cap8,cap9,cap10,cap11,cap12,status,seals FROM trucks ORDER BY plate,driver");
        foreach($rows as $r){$caps=[];for($i=1;$i<=12;$i++)$caps[$i]=max(0,(int)$r['cap'.$i]);$plate=lt_plate($r['plate']);$driver=lt_text($r['driver']??'',80);$key=$plate.'|'.strtoupper($driver);$out[$key]=['key'=>$key,'plate'=>$plate,'account'=>$r['account'],'hauler'=>$r['hauler'],'driver'=>$driver,'n'=>max(0,min(12,(int)$r['compartments'])),'caps'=>$caps,'status'=>trim($r['status'])==='INACTIVE'?'INACTIVE':'ACTIVE','seals'=>trim((string)($r['seals']??''))];} return $out;
    }
    function lt_trucks_by_plate(array $trucks, string $plate): array { $plate=lt_plate($plate);$out=[];foreach($trucks as $t)if(lt_plate($t['plate'])===$plate)$out[]=$t;usort($out,fn($a,$b)=>strcasecmp($a['driver'],$b['driver']));return $out; }
    function lt_truck_find(array $trucks,string $plate,string $driver): ?array { $plate=lt_plate($plate);$driver=lt_text($driver,80);foreach($trucks as $t)if(lt_plate($t['plate'])===$plate&&strcasecmp(lt_text($t['driver'],80),$driver)===0)return $t;return null; }
    function lt_trucks_save(array $trucks): void {
        $db=pafuel_db();$db->beginTransaction();try{$db->exec('DELETE FROM trucks');$st=$db->prepare("INSERT INTO trucks(plate,account,hauler,driver,compartments,cap1,cap2,cap3,cap4,cap5,cap6,cap7,cap8,cap9,cap10,cap11,cap12,status,seals,raw_line) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");foreach($trucks as $t){$caps=[];for($i=1;$i<=12;$i++)$caps[]=$t['caps'][$i]??0;$raw=implode('|',array_merge([$t['plate'],$t['account'],$t['hauler'],$t['driver'],$t['n']],$caps,[$t['status'],$t['seals']??'']));$st->execute(array_merge([$t['plate'],$t['account'],$t['hauler'],$t['driver'],$t['n']],$caps,[$t['status'],$t['seals']??'',$raw]));}$db->commit();}catch(Throwable $e){$db->rollBack();throw $e;}}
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
            } catch (Throwable $e) {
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

    /** Replace ALL text in a paragraph with one value. Only safe for paragraphs whose entire text IS the placeholder (no other fixed wording mixed in via tabs). */
    function dr_set_whole_text(DOMElement $p, DOMXPath $xp, string $value): void {
        $nodes = $xp->query('.//w:t', $p);
        if ($nodes->length === 0) { return; }
        $first = true;
        foreach ($nodes as $t) {
            if ($first) {
                $t->nodeValue = '';
                $t->appendChild($t->ownerDocument->createTextNode($value));
                $t->setAttribute('xml:space', 'preserve');
                $first = false;
            } else {
                $t->nodeValue = '';
            }
        }
    }

    /** Replace only the LAST <w:t> run in a paragraph (used when the value is the final trailing run, e.g. "SO#2026"). */
    function dr_set_last_text(DOMElement $p, DOMXPath $xp, string $value): void {
        $nodes = $xp->query('.//w:t', $p);
        if ($nodes->length === 0) { return; }
        $last = $nodes->item($nodes->length - 1);
        $last->nodeValue = '';
        $last->appendChild($last->ownerDocument->createTextNode($value));
        $last->setAttribute('xml:space', 'preserve');
    }

    /** Replace exactly the run whose current trimmed text matches $matchText, leaving every other run (including tabs used for alignment) untouched. */
    function dr_set_named_text(DOMElement $p, DOMXPath $xp, string $matchText, string $value): bool {
        foreach ($xp->query('.//w:t', $p) as $t) {
            if (trim((string)$t->nodeValue) === $matchText) {
                $t->nodeValue = '';
                $t->appendChild($t->ownerDocument->createTextNode($value));
                $t->setAttribute('xml:space', 'preserve');
                return true;
            }
        }
        return false;
    }

    /** A "<qty>LITERS<PRODUCT>" template line: merges the quantity runs and sets the trailing product-name run, keeping the LITERS run and all tab stops untouched. */
    function dr_set_product_line(DOMElement $p, DOMXPath $xp, string $qty, string $label): void {
        $nodes = iterator_to_array($xp->query('.//w:t', $p));
        if (!$nodes) { return; }

        $litIdx = null;
        foreach ($nodes as $i => $t) { if (trim((string)$t->nodeValue) === 'LITERS') { $litIdx = $i; break; } }
        if ($litIdx === null) { $litIdx = 1; } // safety fallback

        $first = true;
        for ($i = 0; $i < $litIdx; $i++) {
            if ($first) {
                $nodes[$i]->nodeValue = '';
                $nodes[$i]->appendChild($nodes[$i]->ownerDocument->createTextNode(' ' . $qty));
                $nodes[$i]->setAttribute('xml:space', 'preserve');
                $first = false;
            } else {
                $nodes[$i]->nodeValue = '';
            }
        }

        $last = end($nodes);
        $last->nodeValue = '';
        $last->appendChild($last->ownerDocument->createTextNode($label));
        $last->setAttribute('xml:space', 'preserve');
    }

    /** "SEAL#: 13750-13766WC#" style line: merges only the digit/dash runs between the fixed "SEAL#:" and "WC#" labels. */
    function dr_set_seal_range(DOMElement $p, DOMXPath $xp, string $range): void {
        $nodes = iterator_to_array($xp->query('.//w:t', $p));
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
                $nodes[$i]->nodeValue = '';
                $nodes[$i]->appendChild($nodes[$i]->ownerDocument->createTextNode($range));
                $nodes[$i]->setAttribute('xml:space', 'preserve');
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
            } catch (Throwable $e) {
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
        $nodes = iterator_to_array($xp->query('.//w:t', $p));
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
                $nodes[$i]->nodeValue = '';
                $nodes[$i]->appendChild($nodes[$i]->ownerDocument->createTextNode($value));
                $nodes[$i]->setAttribute('xml:space', 'preserve');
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
        $nodes = iterator_to_array($xp->query('.//w:t', $p));
        if (!$nodes) { return; }

        $labelEnd = wc_label_end_index($nodes, $label);
        if ($labelEnd === null) { return; }

        for ($i = 0; $i <= $labelEnd; $i++) {
            $nodes[$i]->nodeValue = '';
        }
    }

    /** Appends $suffix to the run whose trimmed text exactly matches $matchText (e.g. turns "DR#" into "DR# 123"), leaving every other run untouched. */
    function wc_append_after_run(DOMElement $p, DOMXPath $xp, string $matchText, string $suffix): bool {
        foreach ($xp->query('.//w:t', $p) as $t) {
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
            $wcTemplate = __DIR__ . '/assets/FORMAT FOR WITHDRAWAL CERTIFICATE.docx';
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
                $dateNodes = iterator_to_array($xp->query('.//w:t', $p));
                if ($dateNodes) {
                    $dateNodes[0]->nodeValue = $wcDate;
                    $dateNodes[0]->setAttribute('xml:space', 'preserve');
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

    /* ===== TANK PLANNER INTEGRATION =====================================
       Shared storage/logic lives in tank_store.php (also used by
       fuel_tank_loading_planner.php). Ticket volumes are NOT changed here.
       recent_load_store.php feeds the per-lorry RECENT LOAD table (today only). */
    require_once __DIR__ . '/tank_store.php';
    require_once __DIR__ . '/recent_load_store.php';
    /* LT_LIB_ONLY: authority_lib.php loads this file only for its functions (trucks, ticket build/save). Nothing below runs, nothing is rendered. */
    if (defined('LT_LIB_ONLY')) { return; }

    /* ===== Boot =========================================================== */
    lt_init();
    app_require_login();
    require_once __DIR__ . '/authority_lib.php';   /* Authority to Withdraw -> pre-fills the CREATE page below (admin only; the ticket itself is still created by the 'generate' action) */

    /* ===== POST actions =================================================== */
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!lt_csrf_ok()) { http_response_code(400); exit('Invalid request. Reload the page and try again.'); }
        $a = (string)($_POST['action'] ?? '');

        /* PHASE SWITCH (Create Ticket page). Changes ONLY the active phase (tks_set_phase); tank volumes, Phase 1 / Phase 2 settings,
           ledger and recent loads are not touched. Same function the Fuel Tank Loading Planner uses. */
        if ($a === 'set_phase') {
            header('Content-Type: application/json; charset=utf-8');
            if (!lt_can_switch_phase()) { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'You are not authorized to switch the phase.']); exit; }
            try { $err = tks_set_phase($_POST['phase'] ?? ''); } catch (Throwable $e) { error_log('[PA FUEL 118 phase switch] ' . $e->getMessage()); $err = 'Phase switch failed while saving the active phase. Check the PHP error log and database table tank_planner.'; }
            echo json_encode($err === '' ? ['ok' => true, 'phase' => tks_active_phase()] : ['ok' => false, 'error' => $err]);
            exit;
        }

        if ($a === 'generate') {
            $plate  = lt_plate($_POST['plate'] ?? '');
            $driver = lt_text($_POST['selected_driver'] ?? '', 80);
            /* AUTHORITY MODE: the CREATE page was opened from an approved Authority to Withdraw (hidden authority_id). Absent for manual tickets. */
            $authId = trim((string)($_POST['authority_id'] ?? ''));
            $authQ  = $authId !== '' ? '&authority=' . urlencode($authId) : '';
            $authReq = null; $authAlloc = []; $buildPost = $_POST;

            $trucks = lt_trucks_load();

            $selectedTruck = lt_truck_find(
                $trucks,
                $plate,
                $driver
            );

            if (!$selectedTruck) {
                lt_flash(
                    'Truck not found for plate ' . $plate .
                    ' and driver ' . $driver . '.',
                    'err'
                );

                lt_redirect('tab=create&plate=' . urlencode($plate) . $authQ);
            }

            if ($selectedTruck['status'] !== 'ACTIVE') {
                lt_flash(
                    'Truck ' . $plate .
                    ' / ' . $driver .
                    ' is INACTIVE and cannot be loaded.',
                    'err'
                );

                lt_redirect('tab=create&plate=' . urlencode($plate) . $authQ);
            }

            if ($authId !== '') {
                if (!app_is_admin()) { lt_flash('Only an Administrator can create a Loading Ticket from an Authority to Withdraw.', 'err'); lt_redirect('tab=create'); }
                $authReq = auth_find(auth_load(), $authId);
                if (!$authReq || ($authReq['status'] ?? '') !== 'Approved') { lt_flash('The Authority to Withdraw was not found or is not approved.', 'err'); lt_redirect('tab=create'); }
                $dupNo = auth_existing_ticket($authReq);
                if ($dupNo > 0) { lt_flash('Loading Ticket #' . $dupNo . ' has already been created from this Authority.', 'err'); lt_redirect('tab=create' . $authQ); }
                /* The Admin's selected compartment products are authoritative for this creation form.
                   Requested product volumes still come from the approved Authority, never from the browser.
                   Reallocate on the server every time so a changed dropdown selection is saved, while
                   enforcing the Authority's approved product totals and the selected truck's capacities. */
                $tCapsA = lt_active($selectedTruck);
                [$compsA, $errsA] = auth_allocate(auth_req_volumes($authReq), $tCapsA, (array)($_POST['product'] ?? []));
                if ($errsA) { lt_flash('Ticket NOT saved. ' . implode(' ', $errsA), 'err'); lt_redirect('tab=create&plate=' . urlencode($plate) . '&driver=' . urlencode($driver) . $authQ); }
                /* Use the standard Authority allocation calculation. Product dropdown changes determine
                   each compartment's calculated volume; no separate Actual Authority Load override. */
                $authAlloc = [];
                foreach ($compsA as $cA) {
                    $nA = (int)$cA['number'];
                    $pA = (string)$cA['product'];
                    $vA = (int)$cA['allocated_volume'];
                    if ($pA !== 'X' && $vA > 0) { $authAlloc[$nA] = ['p' => $pA, 'v' => $vA]; }
                }
                $buildPost['product'] = [];
                foreach ($tCapsA as $nA => $capA) { $buildPost['product'][$nA] = isset($authAlloc[$nA]) ? $authAlloc[$nA]['p'] : 'X'; }
                $buildPost['authority'] = trim((string)($_POST['authority'] ?? ''));
            }

            list($tk, $err) = lt_build_ticket(
                $selectedTruck,
                $buildPost
            );
            if (!$err && $authReq) {
                /* physical size and actual loaded volume are separate: 'capacity' = truck compartment, 'volume' = what the Authority requested */
                foreach ($tk['comps'] as $ci => $cc) {
                    if (($cc['product'] ?? 'X') === 'X') { continue; }
                    $tk['comps'][$ci]['capacity'] = (int)$cc['volume'];
                    $tk['comps'][$ci]['volume'] = (int)$authAlloc[(int)$cc['n']]['v'];
                }
                $tk['totals'] = lt_totals($tk['comps']);
                if ((int)$tk['totals']['total'] !== (int)$authReq['total_volume']) { $err = 'The ticket total (' . auth_fmt_liters($tk['totals']['total']) . ' L) does not equal the Authority total (' . auth_fmt_liters($authReq['total_volume']) . ' L).'; }
                $tk['source_type'] = 'authority'; $tk['authority_id'] = $authId; $tk['authority_control_no'] = (string)$authReq['control_no'];
            }
            if ($err) { lt_flash($err, 'err'); lt_redirect('tab=create&plate=' . urlencode($plate) . $authQ); }
            $reqNo = min(999999999, (int)preg_replace('/\D/', '', (string)($_POST['ticket_no'] ?? '')));
            /* ONE atomic step under the tank lock: (1) blend split + source-tank allocation + stock check,
               (2) save the ticket WITH its blend/source audit data, (3) deduct inventory once for that ticket number.
               If any stock check fails nothing is saved and nothing is deducted. The ticket's physical total is never changed. */
            try {
                $work = function () use ($tk, $reqNo) {
                    /* PHASE: the phase that is active RIGHT NOW (read under the tank lock) is the phase of this ticket. If the form was opened
                       in another phase the ticket is refused, so a ticket can never be saved in a phase the operator did not see. */
                    $activePhase = tks_active_phase();
                    if (isset($_POST['phase']) && (int)$_POST['phase'] !== $activePhase) {
                        return ['tank_errors' => ['The active phase was changed to PHASE ' . $activePhase . ' while this form was open. Reload the page and prepare the ticket again.']];
                    }
                    $plan = tks_plan($tk['comps']);
                    if ($plan['errors']) { return ['tank_errors' => $plan['errors']]; }
                    $tk['blend'] = $plan['blend'];                       /* audit: product tank, source tank(s), %, calculated + actual deduction */
                    $tk['phase'] = (int)$plan['phase'];                  /* the phase and the physical tanks used are saved WITH the ticket and never recalculated */
                    $tk['phase_cfg'] = $plan['phase_cfg'];
                    $saved = lt_save_ticket($tk, $reqNo);
                    if (isset($saved['error'])) { return ['save_error' => $saved['error']]; }
                    $applyErr = '';
                    try {
                        $applied = tks_apply_locked((int)$saved['no'], $plan['deduct'], (int)$plan['phase']);
                        /* TMR: the dispatch writes itself into the Tank Movement Report (one SALES row per tank that gave fuel). Never blocks the ticket. */
                        if ($applied === 'applied') { require_once __DIR__ . '/tmr_lib.php'; tmr_record_ticket((int)$saved['no'], (array)$plan['deduct'], $tk); }
                    }
                    catch (Throwable $e) { $applyErr = 'The tank update could not be completed.'; error_log('PA FUEL tank update: '.$e->getMessage()); }
                    return ['saved' => $saved, 'plan' => $plan, 'apply_error' => $applyErr];
                };
                if ($authReq) {
                    /* same lock order as always (tank -> ticket); the Authority lock is taken last so a ticket can be created ONCE per Authority */
                    $res = tks_locked(function () use ($work, $authId, $selectedTruck) {
                        return auth_locked(function () use ($work, $authId, $selectedTruck) {
                            $cur = auth_find(auth_load(), $authId);
                            if (!$cur || ($cur['status'] ?? '') !== 'Approved') { return ['save_error' => 'The Authority to Withdraw is no longer approved.']; }
                            $had = auth_existing_ticket($cur);
                            if ($had > 0) { return ['save_error' => 'Loading Ticket #' . $had . ' has already been created from this Authority.']; }
                            $r = $work();
                            if (isset($r['saved'])) { try { auth_link_ticket($authId, (int)$r['saved']['no'], $selectedTruck); } catch (Throwable $e) { /* the ticket itself also carries authority_id, so duplicates are still blocked */ } }
                            return $r;
                        });
                    });
                } else {
                    $res = tks_locked($work);
                }
            } catch (Throwable $e) { error_log('[PA FUEL ticket save] ' . get_class($e) . ': ' . $e->getMessage()); lt_flash('Ticket was NOT saved. The online database rejected the save or could not be reached. Please contact the site administrator and check the hosting PHP error log.', 'err'); lt_redirect('tab=create&plate=' . urlencode($plate) . '&driver=' . urlencode($driver) . $authQ); }
            if (isset($res['tank_errors'])) { lt_flash('Ticket NOT saved. ' . implode(' ', $res['tank_errors']), 'err'); lt_redirect('tab=create&plate=' . urlencode($plate) . '&driver=' . urlencode($driver) . $authQ); }
            if (isset($res['save_error'])) { lt_flash($res['save_error'], 'err'); lt_redirect('tab=create&plate=' . urlencode($plate) . $authQ); }
            unset($_SESSION['lt_actual_authority_load_old']); $saved = $res['saved']; sec_audit('TICKET_CREATED','SUCCESS',(string)($_SESSION['user_id']??''),['target_type'=>'ticket','target_id'=>(int)$saved['no'],'plate'=>$saved['plate']??'']); $dd = $res['plan']['deduct'];
            if ($res['apply_error'] !== '') { lt_flash('Ticket saved, but the Tank Planner could not be updated: ' . $res['apply_error'], 'err'); }

            /* RECENT LOAD table: one row per completed ticket (duplicate-safe by ticket number).
               Uses the ACTUAL quantities of this ticket transaction (product portions + source-tank deductions). */
            $uses = [];   /* SOURCE HISTORY for the planner: which product took how many litres from which source tank */
            foreach (($res['plan']['blend']['lines'] ?? []) as $ln) {
                foreach (($ln['sources'] ?? []) as $sr) { $uses[] = ['product' => $ln['product'], 'source' => $sr['key'], 'qty' => (int)$sr['qty']]; }
            }
            try {
                $rlPhase = (int)($res['plan']['phase'] ?? 2);
                $rl = [
                    'uses'      => $uses,
                    'ticket_id' => (int)$saved['no'],
                    'plate'     => $saved['plate'],
                    'hauler'    => $saved['hauler'],
                    'biodiesel' => (int)($dd['ADO'] ?? 0),   // ADO = BIODIESEL (Tank 18), product portion
                    'r95'       => (int)($dd['R95'] ?? 0),
                    'r91'       => (int)($dd['R91'] ?? 0),
                    'e22'       => (int)($dd['E22'] ?? 0),
                    'e23'       => (int)($dd['E23'] ?? 0),
                    'c24'       => (int)($dd['C24'] ?? 0),
                    'c25'       => (int)($dd['C25'] ?? 0),
                    'phase'     => $rlPhase,
                    'cfg'       => $res['plan']['phase_cfg'] ?? null,     // physical tanks used at the time of this load
                    'date'      => (string)($saved['date'] ?? ''),                         // the ticket's own loading date (e.g. Nov 3)
                    'time'      => substr((string)($saved['created_at'] ?? ''), 11, 8),   // time the ticket was created
                ];
                if ($rlPhase === 1) {
                    /* PHASE 1: R91 and R95 share ONE physical Mogas tank, so $dd['T6'] would be their sum. Each product keeps its own
                       litres (from the plan lines); Ethanol / CME litres come from the physical tanks that were used. */
                    $rl['biodiesel'] = 0; $rl['r95'] = 0; $rl['r91'] = 0;
                    foreach (($res['plan']['blend']['lines'] ?? []) as $ln) {
                        if ($ln['product'] === 'ADO') { $rl['biodiesel'] = (int)$ln['product_qty']; }
                        if ($ln['product'] === 'R95') { $rl['r95'] = (int)$ln['product_qty']; }
                        if ($ln['product'] === 'R91') { $rl['r91'] = (int)$ln['product_qty']; }
                    }
                    $pc = $res['plan']['phase_cfg'] ?? [];
                    $rl['x_eth'] = (int)($dd['T' . (int)($pc['ethanol'] ?? 0)] ?? 0);
                    $rl['x_cme'] = (int)($dd['T' . (int)($pc['cme'] ?? 0)] ?? 0);
                }
                rls_record($rl);
            } catch (Throwable $e) { /* never block ticket creation because of the display table */ }

            header('Location: ' . basename($_SERVER['PHP_SELF']) . '?view=ticket&no=' . (int)$saved['no'] . '&created=1'); exit;
        }

        if ($a === 'truck_save' || $a === 'truck_delete') {
            if (!lt_can_manage()) { lt_flash('You are not authorized to manage trucks.', 'err'); lt_redirect('tab=trucks'); }
        }
        /* ===== DELETE LOADING TICKET ========================================= */
        if ($a === 'ticket_delete') {

            if (!lt_can_manage()) {
                lt_flash('You are not authorized to delete loading tickets.', 'err');
                lt_redirect('tab=history');
            }

            $ticketNo = (int)($_POST['ticket_no'] ?? 0);
            if ($ticketNo <= 0) {
                lt_flash('Invalid loading ticket number.', 'err');
                lt_redirect('tab=history');
            }

            /* ONE protected operation. Lock order = tank lock, then ticket lock (same order as ticket creation).
               1) validate + prepare everything in memory   2) write planner+ledger   3) write monthly file
               4) remove Recent Load row.  Any failure puts every earlier write back. */
            try {
                $res = tks_locked(function () use ($ticketNo) {
                    return lt_locked(function () use ($ticketNo) {
                        $loc=lt_ticket_locate($ticketNo); if(!$loc)return ['err'=>'Loading ticket #'.$ticketNo.' was not found (it may already be deleted). No tank volumes were changed.'];
                        $rev=tks_reverse_locked($ticketNo);
                        if(!empty($rev['reversed'])){ require_once __DIR__.'/tmr_lib.php'; tmr_void_ticket($ticketNo); }   /* TMR: the tank litres are back, so the SALES rows leave the book */
                        /* Delete the actual ticket row.  Recent-load history is a secondary display store and must NEVER be allowed to make a valid ticket deletion fail. */
                        $db=pafuel_db();
                        $db->beginTransaction();
                        try {
                            $stDel=$db->prepare("DELETE FROM loading_tickets WHERE ticket_no=?");
                            $stDel->execute([$ticketNo]);
                            if ($stDel->rowCount() < 1) {
                                throw new RuntimeException('Loading ticket #'.$ticketNo.' could not be deleted from the database.');
                            }
                            $db->commit();
                        } catch (Throwable $e) {
                            if ($db->inTransaction()) $db->rollBack();
                            throw $e;
                        }
                        /* Remove the matching Recent Load row after the ticket is gone.  If an old/corrupt history row cannot be rewritten, keep the ticket deletion successful and log it. */
                        try { rls_remove_ticket($ticketNo); } catch (Throwable $historyError) {
                            error_log('PA FUEL recent-load cleanup after ticket delete: '.$historyError->getMessage().' | ticket='.$ticketNo);
                        }
                        return ['ok'=>true,'reversed'=>$rev['reversed'],'restored'=>$rev['restored']];
                    });
                });
            } catch (Throwable $e) {
                error_log('PA FUEL ticket delete: '.$e->getMessage().' | ticket='.$ticketNo);
                lt_flash('Ticket #'.$ticketNo.' deletion failed: '.substr(preg_replace('/[\\r\\n]+/', ' ', $e->getMessage()), 0, 240), 'err');
                lt_redirect('tab=history');
            }

            if (isset($res['err'])) {
                lt_flash($res['err'], 'err');
            } else {
                sec_audit('TICKET_DELETED','SUCCESS',(string)($_SESSION['user_id']??''),['target_type'=>'ticket','target_id'=>$ticketNo]); $msg = 'Loading ticket #' . $ticketNo . ' was deleted.';
                if ($res['reversed']) {
                    $parts = [];
                    foreach ($res['restored'] as $k => $q) { $parts[] = 'Tank ' . tks_tank_no($k) . ' +' . number_format($q) . ' L'; }
                    $msg .= $parts ? ' Tank inventory restored: ' . implode(', ', $parts) . '.' : ' Its tank deduction was 0 L.';
                } else {
                    $msg .= ' No tank deduction was on record for it, so tank volumes were not changed.';
                }
                lt_flash($msg);
            }
            $rtk = (string)($_POST['return_truck'] ?? '');
            if ($rtk !== '' && strlen($rtk) <= 120) { lt_redirect('tab=trucks&show=' . urlencode($rtk)); }
            /* Keep the exact History view the user was using. In particular, deleting from OVERALL HISTORY must return to OVERALL HISTORY. */
            $hd = trim((string)($_POST['history_date'] ?? ''));
            if ($hd === 'overall') {
                lt_redirect('tab=history&history_date=overall');
            }
            lt_redirect('tab=history' . (preg_match('/^\d{4}-\d{2}-\d{2}$/', $hd) ? '&history_date=' . $hd : ''));
        }

        if ($a === 'truck_save') {

            $orig = (string)($_POST['orig'] ?? '');

            $plate   = lt_plate($_POST['plate'] ?? '');
            $account = lt_text($_POST['account'] ?? '');
            $hauler  = lt_text($_POST['hauler'] ?? '');
            $driverInput = (isset($_POST['driver']) && is_array($_POST['driver'])) ? $_POST['driver'] : [($_POST['driver'] ?? '')];
            $drivers = [];
            foreach ($driverInput as $driverValue) { $cleanDriver = lt_text($driverValue, 80); if ($cleanDriver !== '' && !in_array(strtolower($cleanDriver), array_map('strtolower', $drivers), true)) { $drivers[] = $cleanDriver; } }
            $driver = $drivers[0] ?? '';

            $n = (int)($_POST['n'] ?? 0);

            $seals = substr(
                preg_replace('/\D/', '', (string)($_POST['seals'] ?? '')),
                0,
                6
            );

            $capIn = (
                isset($_POST['cap']) && is_array($_POST['cap'])
            ) ? $_POST['cap'] : [];

            $back = 'tab=trucks&' .
                ($orig !== ''
                    ? 'edit=' . urlencode($orig)
                    : 'new=1');

            $err = null;
            $caps = [];

            if (!preg_match('/^[A-Z0-9][A-Z0-9 \-]{1,14}$/', $plate)) {

                $err = 'Invalid plate number.';

            } elseif ($account === '' || $hauler === '' || $driver === '') {

                $err = 'Account, hauler and the primary driver are required. Additional drivers are optional.';

            } elseif ($n < 1 || $n > 12) {

                $err = 'Number of compartments must be 1 to 12.';

            } else {

                for ($i = 1; $i <= 12; $i++) {

                    $v = (int)($capIn[$i] ?? 0);

                    if ($i <= $n) {

                        if ($v <= 0 || $v > 100000) {
                            $err = "Capacity of Compartment $i must be greater than zero.";
                            break;
                        }

                    } else {
                        $v = 0;
                    }

                    $caps[$i] = $v;
                }
            }

            if ($err) {
                lt_flash($err, 'err');
                lt_redirect($back);
            }

            $row = [
                'plate'   => $plate,
                'account' => $account,
                'hauler'  => $hauler,
                'driver'  => $driver,
                'n'       => $n,
                'caps'    => $caps,
                'status'  => (
                    ($_POST['status'] ?? '') === 'INACTIVE'
                        ? 'INACTIVE'
                        : 'ACTIVE'
                ),
                'seals'   => $seals
            ];

            try {
                $err = lt_locked(function () use ($orig, $row, $drivers) {

                $trucks = lt_trucks_load();

                /*
                 * UNIQUE RECORD = PLATE + DRIVER
                 *
                 * Same plate + different driver = ALLOWED
                 * Same plate + same driver = NOT ALLOWED
                 */

                $newKey =
                    lt_plate($row['plate']) .
                    '|' .
                    strtoupper(lt_text($row['driver'], 80));

                /* One truck row per registered driver; optional additional names become separate driver records. */
                if ($orig !== '' && !isset($trucks[$orig])) {
                    return 'Truck to edit was not found.';
                }
                if ($orig !== '' && $newKey !== $orig && isset($trucks[$newKey])) {
                    return 'That plate number and driver combination already exists.';
                }
                if ($orig !== '') { unset($trucks[$orig]); }
                $row['key'] = $newKey;
                $trucks[$newKey] = $row;
                foreach (array_slice($drivers, 1) as $extraDriver) {
                    $extraKey = lt_plate($row['plate']) . '|' . strtoupper(lt_text($extraDriver, 80));
                    if (isset($trucks[$extraKey])) {
                        if ($orig !== '') { /* do not silently overwrite a pre-existing driver record */ return 'Driver "' . $extraDriver . '" is already registered for this truck.'; }
                        return 'Driver "' . $extraDriver . '" is already registered for this truck.';
                    }
                    $extraRow = $row; $extraRow['driver'] = $extraDriver; $extraRow['key'] = $extraKey;
                    $trucks[$extraKey] = $extraRow;
                }
                lt_trucks_save($trucks);

                return null;
                });
            } catch (Throwable $e) {
                error_log('[PA FUEL 118 truck_save] ' . $e->getMessage());
                $err = 'Could not save this truck. The database reported an error; check the PHP error log. Existing truck and ticket records were not intentionally deleted.';
            }

            if ($err) {
                lt_flash($err, 'err');
                lt_redirect($back);
            }

            sec_audit($orig === '' ? 'TRUCK_CREATED' : 'TRUCK_UPDATED','SUCCESS',(string)($_SESSION['user_id']??''),['target_type'=>'truck','target_id'=>$plate]); lt_flash('Truck saved.');
            lt_redirect('tab=trucks');
        }

        if ($a === 'truck_delete') {

            $truckKey = (string)($_POST['truck_key'] ?? '');

            $msg = lt_locked(function () use ($truckKey) {

                $trucks = lt_trucks_load();

                if ($truckKey === '' || !isset($trucks[$truckKey])) {
                    return 'Truck not found.';
                }

                $truck = $trucks[$truckKey];

                $plate  = lt_plate($truck['plate']);
                $driver = lt_text($truck['driver'], 80);

                foreach (lt_tickets_load() as $t) {

                    if (
                        lt_plate($t['plate'] ?? '') === $plate &&
                        lt_text($t['driver'] ?? '', 80) === $driver
                    ) {

                        $trucks[$truckKey]['status'] = 'INACTIVE';

                        lt_trucks_save($trucks);

                        return
                            'Truck ' . $plate .
                            ' / ' . $driver .
                            ' has loading ticket history, so it was set to INACTIVE instead of deleted.';
                    }
                }

                unset($trucks[$truckKey]);

                lt_trucks_save($trucks);

                return 'Truck ' . $plate . ' / ' . $driver . ' was deleted.';
            });

            lt_flash($msg);
            lt_redirect('tab=trucks');
        }

    /* CLOSE MAIN POST ACTION BLOCK */
    }

    /* ===== DR (Delivery Receipt) Word document ============================ */
    if (($_GET['view'] ?? '') === 'dr') {
        $no = (int)($_GET['no'] ?? 0);
        $t  = lt_ticket_get($no);
        if (!$t) { http_response_code(404); exit('Ticket not found.'); }

        try {
            $tmpFile = dr_generate_docx($t);
        } catch (Throwable $e) {
            http_response_code(500);
            error_log('PA FUEL DR generation: '.$e->getMessage()); http_response_code(500); exit('Could not generate the document. Please try again.');
        }

        $downloadName = 'DR 2026 - Loading Ticket ' . $no . '.docx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($tmpFile));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('X-Content-Type-Options: nosniff');

        readfile($tmpFile);
        @unlink($tmpFile);
        exit;
    }

    /* ===== WC (Withdrawal Certificate) Word document ======================= */
    if (($_GET['view'] ?? '') === 'wc') {
        $no = (int)($_GET['no'] ?? 0);
        $t  = lt_ticket_get($no);
        if (!$t) { http_response_code(404); exit('Ticket not found.'); }

        try {
            $tmpFile = wc_generate_docx($t);
        } catch (Throwable $e) {
            http_response_code(500);
            error_log('PA FUEL WC generation: '.$e->getMessage()); http_response_code(500); exit('Could not generate the document. Please try again.');
        }

        $downloadName = 'WC - Loading Ticket ' . $no . '.docx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($tmpFile));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('X-Content-Type-Options: nosniff');

        readfile($tmpFile);
        @unlink($tmpFile);
        exit;
    }

    /* ===== Ticket preview / print page (standalone A4 document) =========== */
    if (($_GET['view'] ?? '') === 'ticket') {
        $t = lt_ticket_get((int)($_GET['no'] ?? 0));
        if (!$t) { http_response_code(404); exit('Ticket not found.'); }
        $auto = !empty($_GET['print']);
        ?><!doctype html><html><head><meta charset="utf-8"><title>Loading Ticket <?= h($t['no']) ?> - <?= h($t['plate']) ?></title>
    <script src="assets/html2pdf.bundle.min.js"></script>
    <style>
    @page{size:A4;margin:6mm}
    *{box-sizing:border-box}
    html,body{margin:0;padding:0}
    body{background:#777;font-family:Bahnschrift,'Bahnschrift Light','Segoe UI',Arial,sans-serif}
    .bar{background:#222;color:#fff;padding:8px 12px;text-align:center;font-size:14px}
    .bar{font-family:Bahnschrift,'Bahnschrift Light','Segoe UI',Arial,sans-serif}.bar a,.bar button{font-family:inherit;margin:0 6px;padding:6px 14px;font-size:14px;cursor:pointer;background:#fff;color:#000;border:0;border-radius:3px;text-decoration:none}
    .bar button:disabled{opacity:.6;cursor:wait}
    /* ---- Offline UI animation system (local CSS only: no fonts, icons, libraries or network) ---- */
    .bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:8px 10px}
    .bar .lt-btn{position:relative;display:inline-block;margin:0;min-height:34px;min-width:36px;padding:7px 14px;line-height:1.2;text-align:center;border-radius:5px;background:#fff;color:#000;font-weight:bold;letter-spacing:.2px;box-shadow:0 1px 2px rgba(0,0,0,.35);transition:transform .18s ease-out,box-shadow .18s ease-out,filter .18s ease-out;-webkit-tap-highlight-color:transparent;user-select:none}
    .bar .lt-btn.lt-dr{background:#1f4d2e;color:#fff}.bar .lt-btn.lt-wc{background:#8a5a00;color:#fff}.bar .lt-btn.lt-close{background:#c62828;color:#fff}
    @media (hover:hover){.bar .lt-btn:hover{transform:translateY(-2px);box-shadow:0 7px 14px -4px rgba(0,0,0,.6);filter:brightness(1.08)}}
    .bar .lt-btn:active,.bar .lt-btn.is-pressed{transform:scale(.96);box-shadow:0 1px 2px rgba(0,0,0,.4);filter:brightness(.94);transition-duration:.08s}
    .bar .lt-btn:focus-visible{outline:2px solid #7dd3fc;outline-offset:2px}
    .bar .lt-btn:disabled{opacity:.75;cursor:progress;transform:none;box-shadow:none;filter:none}
    #savePdfBtn:disabled::before{content:"";display:inline-block;width:11px;height:11px;margin-right:7px;vertical-align:-1px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:lt-spin .7s linear infinite}
    @keyframes lt-spin{to{transform:rotate(360deg)}}
    #zoomLevel{display:inline-block;min-width:52px;text-align:center;font-weight:bold;font-variant-numeric:tabular-nums}
    #zoomLevel.zoom-tick{animation:lt-tick .22s ease-out}
    @keyframes lt-tick{0%{opacity:.25;transform:translateY(4px) scale(.94)}100%{opacity:1;transform:none}}
    @media (prefers-reduced-motion:reduce){.bar .lt-btn,#zoomLevel{transition:none!important}#zoomLevel.zoom-tick{animation:none}}
    .sheet{width:198mm;height:283mm;margin:10px auto;background:#fff;overflow:hidden}
    .cut{
        height:10mm;
        border-top:0;
        position:relative;
    }

    .cut::before{
        content:"";
        position:absolute;
        top:50%;
        left:0;
        width:100%;
        border-top:1px dashed #000;
    }
    .tk{
        height:138mm;
        padding:1.5mm 2mm;
        font:9.5px/1.2 Bahnschrift,'Bahnschrift Light','Segoe UI',Arial,sans-serif;
        color:#000;
        overflow:hidden;
        -webkit-print-color-adjust:exact;
        print-color-adjust:exact;
    }

    .tk table{
        width:100%;
        border-collapse:collapse;
        table-layout:fixed;
    }

    .tk td,.tk th{
        border:1px solid #000;
        padding:1px 3px;
        vertical-align:middle;
        font-weight:normal;
        overflow:hidden;
        white-space:nowrap;
    }

    .tk th{
        font-size:8px;
        text-align:left;
        font-weight:bold;
    }

    .tk .nb{
        border:0;
    }

    .tk .ctr{
        text-align:center;
    }

    .tk .rt{
        text-align:right;
        padding-right:4px;
    }

    .tk .tt{
        border:2px solid #000;
        text-align:center;
        font-size:14px;
        font-weight:bold;
        height:6mm;
        line-height:5.3mm;
        margin-bottom:1mm;
        position:relative;
    }

    .tk .tt .cp{
        position:absolute;
        right:4px;
        font-size:8px;
        letter-spacing:1px;
    }

    .tk .hd>tbody>tr>td{
        border:0;
        padding:0;
    }

    .hd .lg{
        width:14%;
        text-align:right;
        vertical-align:top;
    }

    .hd .lg img{
        height:20mm;
        width:auto;
    }

    .tk .f th{
        border:0;
    }

    .tk .f td,
    .tk .f th{
        height:4.2mm;
        font-size:9px;
    }

    .tk .pf{
        background:#d6284d;
        color:#fff;
        font-weight:bold;
        font-size:11px;
        text-align:center;
        border:0;
        height:4.5mm;
    }

    .tk .cm{
        margin:1.2mm 0;
    }

    .tk .cm th{
        font-size:8px;
        border:1px solid #000;
    }

    .tk .cm .r1 td,
    .tk .cm .r1 th{
        height:4mm;
        font-size:8.5px;
        text-align:center;
    }

    .tk .cm .r2 td{
        height:7mm;
        font-size:12px;
        font-weight:bold;
        text-align:center;
    }

    .tk .cm .r2 th{
        height:7mm;
        text-align:center;
        font-size:8px;
    }

    /* GRAY BOXES — UPPER TICKET ONLY */
    .sheet > .tk:first-child .cm .product-row td,
    .sheet > .tk:first-child .cm .volume-row td,
    .sheet > .tk:first-child .date-box,
    .sheet > .tk:first-child .loading-ticket-box,
    .sheet > .tk:first-child .driver-box,
    .sheet > .tk:first-child .seal-box,
    .sheet > .tk:first-child .valve-box,
    .sheet > .tk:first-child .compartment-box{
        background-color:#d9d9d9 !important;
        color:#000 !important;
    }

    .tk .cm .r1 th{
        text-align:center;
    }

    .tk .mid>tbody>tr>td{
        border:0;
        padding:0;
    }

    .tk .sm th{
        border:0;
        font-weight:normal;
        font-size:8.5px;
    }

    .tk .sm td{
        height:4.5mm;
        font-size:9px;
    }

    .tk .sm th{
        height:4.5mm;
    }

    .tk .sm .big{
        font-size:17px;
        font-weight:bold;
        text-align:center;
        border-width:2px;
    }

    .tk .ck th{
        font-size:8px;
    }

    .tk .ck td,
    .tk .ck th{
        height:4.5mm;
    }

    .tk .ck td{
        font-size:8.5px;
    }

    /* ONLY LOADING SAFETY CHECKLIST HEADER */
    .tk .ck tr:first-child th{
        background-color:#d9d9d9 !important;
        color:#000 !important;
        font-weight:bold;
    }

    .tk .bt{
        margin-top:1.5mm;
    }

    .tk .bt>tbody>tr>td{
        border:0;
        padding:0;
    }

    .tk .dc td,
    .tk .dc th{
        height:3.1mm;
        font-size:8.5px;
        padding:0 2px;
        line-height:1.1;
        text-align:center;
    }

    .tk .dc td:nth-child(2){
        text-align:left;
    }

    /* DOCUMENTARY REQUIREMENTS */
    .tk .dc .doc-header th{
        background-color:#F4B183 !important;
        color:#000 !important;
        font-weight:bold;
    }

    /* PPE */
    .tk .dc .ppe-header th{
        background-color:#A9D18E !important;
        color:#000 !important;
        font-weight:bold;
    }

    .tk .sg th{
        height:3.8mm;
        font-size:8px;
    }

    .tk .sg td{
        height:3.8mm;
        font-size:8px;
    }

    .tk .sg td.nm{
        height:6mm;
        font-weight:bold;
        font-size:8.5px;
    }

    .tk .sg td.ic{
        font-size:9px;
        font-weight:bold;
        text-align:center;
        height:auto;
    }

    @media print {
        body {
            background: #fff;
        }

        .bar {
            display: none;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .ticket-stage {
            width: 198mm !important;
            height: 283mm !important;
            margin: 0 auto !important;
        }

        .sheet {
            width: 198mm !important;
            height: 283mm !important;
            margin: 0 !important;
            transform: none !important;
        }
    }
    </style></head><body>
  <div class="bar">
    Loading Ticket #<?= h($t['no']) ?> &nbsp;

    <button type="button" class="lt-btn" onclick="ticketZoomOut()" aria-label="Zoom out" title="Zoom out">−</button>
    <span id="zoomLevel">100%</span>
    <button type="button" class="lt-btn" onclick="ticketZoomIn()" aria-label="Zoom in" title="Zoom in">+</button>
    <button type="button" class="lt-btn" onclick="ticketZoomReset()" title="Reset zoom to 100%">100%</button>

    <button type="button" class="lt-btn" onclick="window.print()">PRINT LOADING TICKET</button>

    <button type="button" class="lt-btn" id="savePdfBtn" onclick="savePdf()">SAVE AS PDF</button>
    <a class="lt-btn lt-dr" href="<?= h($self ?? basename($_SERVER['PHP_SELF'])) ?>?view=dr&no=<?= (int)$t['no'] ?>">DR</a>
    <a class="lt-btn lt-wc" href="<?= h($self ?? basename($_SERVER['PHP_SELF'])) ?>?view=wc&no=<?= (int)$t['no'] ?>">WC</a>
<button type="button" class="lt-btn lt-close" onclick="ltPressThen(this,closeTicketPage)"> ✕ CLOSE</button>
  </div>
<div class="ticket-stage" id="ticketStage">
    <div class="sheet" id="sheet">
        <?= lt_render_ticket($t, true) ?>
        <div class="cut"></div>
        <?= lt_render_ticket($t, false) ?>
    </div>
</div>

    <script>
var ticketZoom = 1;
var ticketSheet = document.getElementById('sheet');
var ticketStage = document.getElementById('ticketStage');
var zoomLevel = document.getElementById('zoomLevel');

function applyTicketZoom(){
    if (!ticketSheet || !ticketStage) return;

    var h = ticketSheet.offsetHeight;

    ticketSheet.style.transform = 'scale(' + ticketZoom + ')';

    // Keep the ticket centered in the browser at every zoom level.
    ticketStage.style.width = '100%';
    ticketStage.style.height = (h * ticketZoom) + 'px';

    if (zoomLevel) {
        zoomLevel.textContent = Math.round(ticketZoom * 100) + '%';
    }
}

ticketSheet.addEventListener('wheel', function(e) {

    if (!e.ctrlKey) return;

    e.preventDefault();

    if (e.deltaY < 0) {
        ticketZoom += 0.10;
    } else {
        ticketZoom -= 0.10;
    }

    if (ticketZoom > 2) ticketZoom = 2;
    if (ticketZoom < 0.50) ticketZoom = 0.50;

    applyTicketZoom();

}, { passive: false });
function ticketZoomIn(){
    ticketZoom += 0.10;

    if (ticketZoom > 2) {
        ticketZoom = 2;
    }

    applyTicketZoom();
}

function ticketZoomOut(){
    ticketZoom -= 0.10;

    if (ticketZoom < 0.50) {
        ticketZoom = 0.50;
    }

    applyTicketZoom();
}

function ticketZoomReset(){
    ticketZoom = 1;

    if (ticketSheet) {
        ticketSheet.style.transform = 'scale(1)';
    }

    if (ticketStage) {
        ticketStage.style.width = '100%';
        ticketStage.style.height = ticketSheet.offsetHeight + 'px';
    }

    if (zoomLevel) {
        zoomLevel.textContent = '100%';
    }
}

window.addEventListener('load', function(){
    applyTicketZoom();
});
<?php if (!empty($_GET['created']) && !empty($_GET['no'])): ?>
window.addEventListener('load', function(){

    localStorage.setItem(
        'lt_created_ticket',
        '<?= (int)$t['no'] ?>'
    );

});
<?php endif; ?>
/* ================================================================
   SAVE AS PDF
   Generates a real PDF file from the ticket and downloads it
   directly — it no longer opens the browser's print dialog.
   ================================================================ */
function savePdf() {
    var btn = document.getElementById('savePdfBtn');
    var oldZoom = ticketZoom;

    // Render at 100% / true A4 size before capturing, then restore after.
    ticketZoom = 1;

    if (ticketSheet) {
        ticketSheet.style.transform = 'none';
    }

    if (ticketStage) {
        ticketStage.style.width = '198mm';
        ticketStage.style.height = '283mm';
    }

    if (zoomLevel) {
        zoomLevel.textContent = '100%';
    }

    if (btn) {
        btn.disabled = true;
        btn.textContent = 'GENERATING PDF...';
    }

    function restoreView() {
        ticketZoom = oldZoom;

        if (ticketSheet) {
            ticketSheet.style.transform = 'scale(' + ticketZoom + ')';
        }

        if (ticketStage) {
            var h = ticketSheet.offsetHeight;
            ticketStage.style.width = '100%';
            ticketStage.style.height = (h * ticketZoom) + 'px';
        }

        if (zoomLevel) {
            zoomLevel.textContent = Math.round(ticketZoom * 100) + '%';
        }

        if (btn) {
            btn.disabled = false;
            btn.textContent = 'SAVE AS PDF';
        }
    }

    setTimeout(function () {

        if (typeof html2pdf === 'undefined') {
            // Library failed to load (e.g. no internet access) - fall back to print.
            window.print();
            restoreView();
            return;
        }

        var opt = {
            margin: 0,
            filename: 'Loading-Ticket-<?= (int)$t['no'] ?>-<?= h(preg_replace('/[^A-Za-z0-9]+/', '-', (string)$t['plate'])) ?>.pdf',
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
        };

        html2pdf().set(opt).from(ticketSheet).save().then(function () {
            restoreView();
        }).catch(function (err) {
            alert('Could not generate the PDF. Please try again or use PRINT instead.');
            restoreView();
        });

    }, 300);
}

function closeTicketPage() {
    window.close();

    // If the browser does not allow window.close(),
    // go back to the previous page.
    setTimeout(function () {
        if (!window.closed) {
            history.back();
        }
    }, 200);
}


/* ---- UI animation helpers (new names only; nothing above is modified) ---- */
// CLOSE: show the press animation first, then run the existing closeTicketPage() unchanged.
function ltPressThen(el, fn) {
    el.classList.add('is-pressed');
    setTimeout(function () { el.classList.remove('is-pressed'); fn(); }, 140);
}
// Zoom percentage: smooth number transition. Observes the text the existing zoom code writes; no zoom function is changed.
(function () {
    var z = document.getElementById('zoomLevel');
    if (!z || !window.MutationObserver) { return; }
    var last = z.textContent;
    new MutationObserver(function () {
        if (z.textContent === last) { return; }
        last = z.textContent;
        z.classList.remove('zoom-tick'); void z.offsetWidth; z.classList.add('zoom-tick');
    }).observe(z, {childList: true, characterData: true, subtree: true});
})();

    <?php if ($auto) { echo 'window.addEventListener("load",function(){setTimeout(function(){window.print();},300);});'; } ?>
    <?php if (!empty($_GET['pdf'])) { echo 'window.addEventListener("load",function(){setTimeout(savePdf,600);});'; } ?>
    </script>
    </body></html><?php
        exit;
    }

    /* ===== Dashboard-integrated pages ===================================== */
    $tab = (string)($_GET['tab'] ?? 'create');
    if (!in_array($tab, ['create', 'history', 'trucks'], true)) { $tab = 'create'; }
    $flash = $_SESSION['lt_flash'] ?? null; unset($_SESSION['lt_flash']);
    $self = basename($_SERVER['PHP_SELF']);
    $canManage = lt_can_manage();
    $csrf = lt_csrf();

    if (LT_HEADER_FILE !== '' && is_file(LT_HEADER_FILE)) { include LT_HEADER_FILE; }
    else { echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Loading Ticket</title></head><body style="font-family:Arial,sans-serif;margin:0;padding:16px">'; }
    ?>
    <style>
    /* PA FUEL 118 frosted-glass watermark background (decorative only; no workflow changes). */
    body{position:relative;background-color:#f1f6f2;background-image:radial-gradient(ellipse at 12% 8%,rgba(34,100,61,.10),transparent 45%),radial-gradient(ellipse at 88% 92%,rgba(198,157,65,.09),transparent 42%)}
    body::before{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;background-image:url("assets/logo1.webp");background-repeat:no-repeat;background-position:center center;background-size:min(58vw,620px) auto;opacity:.085;filter:saturate(.85);}
    .lt-wrap{position:relative;z-index:1;max-width:1100px;font-family:Bahnschrift,'Bahnschrift Light','Segoe UI',Arial,sans-serif}.lt-wrap input,.lt-wrap select,.lt-wrap button{font-family:inherit}.lt-tabs a{display:inline-block;padding:8px 16px;margin-right:4px;border:1px solid #bbb;text-decoration:none;color:inherit;border-radius:4px 4px 0 0}
    .lt-tabs a.on{background:#1f4d2e;color:#fff;border-color:#1f4d2e}   /* unchanged: still the active colour of the Trucks tab */
    /* Per-tab active colours (only the ACTIVE tab is coloured; each tab has its own class) */
    .lt-tabs a.lt-tab-create.on{background:var(--lt-tab);border-color:var(--lt-tab)}     /* Create Ticket = colour of the ACTIVE PHASE (set inline from tks_active_phase()) */
    .lt-tabs a.lt-tab-history.on{background:#0f766e;border-color:#0f766e}                /* Ticket History = teal, independent of the phase */
    .lt-box{border:1px solid #ccc;padding:14px;margin:0 0 14px;border-radius:0 4px 4px 4px;background:#fff}
    .lt-msg{padding:10px 12px;margin:10px 0;border-radius:4px}.lt-msg.ok{background:#e3f4e6;border:1px solid #9c9}.lt-msg.err{background:#fde5e5;border:1px solid #d99}
    /* PREMIUM TRUCK SEARCH FEEDBACK + HIGH-VISIBILITY TRUCK / HISTORY UI */
    .lt-wrap .lt-msg.err{
        position:relative;display:flex;align-items:flex-start;gap:14px;
        padding:18px 20px;margin:18px 0;border:1px solid #fecaca;border-left:5px solid #dc2626;
        border-radius:16px;background:linear-gradient(135deg,#fff7f7 0%,#fff 72%);
        color:#7f1d1d;box-shadow:0 12px 28px rgba(127,29,29,.09);
        animation:lt-alert-in .32s cubic-bezier(.2,.8,.2,1) both;
    }
    .lt-no-truck-alert .lt-alert-icon{
        display:grid;place-items:center;flex:0 0 44px;width:44px;height:44px;
        border-radius:14px;background:#fee2e2;color:#b91c1c;
        box-shadow:inset 0 0 0 1px rgba(185,28,28,.08);
    }
    .lt-no-truck-alert .lt-alert-title{display:block;margin:0 0 5px;font-size:15px;font-weight:850;letter-spacing:.02em;color:#991b1b}
    .lt-no-truck-alert .lt-alert-copy{margin:0;color:#7f1d1d;line-height:1.55;overflow-wrap:anywhere}
    .lt-no-truck-alert .lt-plate-chip{display:inline-flex;align-items:center;margin:2px 2px;padding:4px 10px;border:1px solid #fca5a5;border-radius:8px;background:#fff;color:#991b1b;font-weight:850;letter-spacing:.07em}
    .lt-wrap .lt-t{border-collapse:separate!important;border-spacing:0;width:100%;font-size:13px;background:#fff;border:1px solid #e2e8f0;border-radius:13px;overflow:hidden}
    .lt-wrap .lt-t th{background:linear-gradient(135deg,#172b24,#24543a);color:#fff;font-size:11px;font-weight:800;letter-spacing:.055em;text-transform:uppercase;white-space:nowrap;border:0;border-bottom:1px solid #dbe5df;padding:13px 12px}
    .lt-wrap .lt-t td{padding:12px;border:0;border-bottom:1px solid #edf1ee;color:#24332b;vertical-align:middle}
    .lt-wrap .lt-t tr:last-child td{border-bottom:0}
    .lt-wrap .lt-t tbody tr:nth-child(even),.lt-wrap .lt-t tr:nth-child(even){background:#f8fbf9}
    .lt-wrap .lt-t tr:hover td{background:#effaf3}
    .lt-wrap .lt-t td:first-child{font-weight:800;color:#334155;white-space:nowrap}
    .lt-wrap .lt-t td.lt-total-volume{font-weight:850;color:#14532d;font-variant-numeric:tabular-nums}
    .lt-wrap .lt-t td.lt-empty{padding:28px 14px;background:#f8fafc;color:#64748b;text-align:center;letter-spacing:.04em}
    .lt-wrap .lt-actions{min-width:150px;white-space:normal}
    .lt-wrap .lt-actions .lt-btn{margin:2px 3px 2px 0;padding:7px 11px;min-height:32px;font-size:11px;font-weight:800;letter-spacing:.025em}
    .lt-wrap .lt-t td:nth-child(2){font-weight:750}
    .lt-wrap .lt-t .lt-status-pill{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:999px;font-size:10px;font-weight:850;letter-spacing:.05em;white-space:nowrap}
    .lt-wrap .lt-truck-heading{display:flex;align-items:center;gap:12px;margin:8px 0 16px}
    .lt-wrap .lt-truck-avatar{display:grid;place-items:center;flex:0 0 48px;height:48px;border-radius:15px;background:linear-gradient(145deg,#dcfce7,#bbf7d0);color:#166534;box-shadow:0 6px 16px rgba(22,101,52,.12)}
    .lt-wrap .lt-truck-heading h3{margin:0;font-size:clamp(20px,3vw,28px);font-weight:900;letter-spacing:.025em;color:#14271c}
    .lt-wrap .lt-truck-subtitle{margin:3px 0 0;color:#64748b;font-size:12px}
    .lt-wrap .lt-truck-facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin:12px 0 18px}
    .lt-wrap .lt-truck-fact{min-width:0;padding:14px 15px;border:1px solid #e2e8f0;border-radius:14px;background:linear-gradient(145deg,#fff,#f8fafc);box-shadow:0 5px 15px rgba(15,23,42,.035)}
    .lt-wrap .lt-truck-fact span{display:block;margin-bottom:6px;color:#64748b;font-size:10px;font-weight:850;letter-spacing:.09em;text-transform:uppercase}
    .lt-wrap .lt-truck-fact b{display:block;color:#172b24;font-size:14px;overflow-wrap:anywhere}
    .lt-wrap .lt-history-title{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin:22px 0 10px}
    .lt-wrap .lt-history-title h4{margin:0;color:#172b24;font-size:17px;font-weight:850}
    .lt-wrap #ovWrap{border:1px solid #e2e8f0;border-radius:13px;background:#fff;box-shadow:0 8px 22px rgba(15,23,42,.045)}
    .lt-wrap #ovTable{min-width:920px}
    .lt-wrap #ltResults{border:1px solid #e2e8f0;border-radius:13px;background:#fff;box-shadow:0 8px 22px rgba(15,23,42,.045)}
    .lt-wrap #ltResults .lt-t{min-width:900px}
    @keyframes lt-alert-in{from{opacity:0;transform:translateY(8px) scale(.99)}to{opacity:1;transform:translateY(0) scale(1)}}
    @media(max-width:640px){
      .lt-wrap .lt-msg.err{padding:14px;gap:10px;border-radius:13px}
      .lt-no-truck-alert .lt-alert-icon{flex-basis:38px;width:38px;height:38px}
      .lt-wrap .lt-truck-facts{grid-template-columns:repeat(2,minmax(0,1fr))}
      .lt-wrap .lt-truck-fact{padding:11px}
    }
    @media(prefers-reduced-motion:reduce){.lt-wrap .lt-msg.err{animation:none!important}}

    .lt-wrap table.lt-t{width:100%;border-collapse:collapse}.lt-t th,.lt-t td{border:1px solid #ccc;padding:6px 8px;text-align:left}
    .lt-t td.lt-total-volume,.lt-t th.lt-total-volume{white-space:nowrap;min-width:88px}
    .lt-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px}
    .lt-grid label{display:block;font-size:12px;font-weight:bold;margin-bottom:3px}.lt-grid input,.lt-grid select{display:block;width:100%;max-width:100%;min-width:0;padding:8px;box-sizing:border-box}.lt-grid>div{min-width:0}.lt-driver-row{display:flex;gap:8px;align-items:center;margin-top:8px;flex-wrap:wrap;max-width:100%}
    .lt-btn{--ltb:#1f4d2e;position:relative;display:inline-block;padding:8px 16px;min-height:36px;border:0;border-radius:6px;background:var(--ltb);color:#fff;cursor:pointer;text-decoration:none;font-size:14px;line-height:1.2;text-align:center;box-shadow:0 1px 2px rgba(0,0,0,.2);transition:transform .18s ease-out,box-shadow .18s ease-out,filter .18s ease-out;-webkit-tap-highlight-color:transparent;user-select:none}
    /* states: normal -> hover -> pressed -> focus -> loading -> disabled (same for every button) */
    @media (hover:hover){.lt-btn:hover{transform:translateY(-2px);box-shadow:0 7px 14px -5px rgba(0,0,0,.4);filter:brightness(1.1)}}
    .lt-btn:active,.lt-btn.is-pressed{transform:scale(.96);box-shadow:0 1px 2px rgba(0,0,0,.25);filter:brightness(.94);transition-duration:.08s}
    .lt-btn:focus-visible{outline:3px solid rgba(37,99,235,.6);outline-offset:2px}
    .lt-btn:disabled,.lt-btn.is-disabled{opacity:.55;cursor:not-allowed;transform:none;box-shadow:none;filter:none}
    .lt-btn.is-loading{cursor:progress;opacity:.92;transform:none;pointer-events:none}
    .lt-btn.is-loading::before{content:"";display:inline-block;width:11px;height:11px;margin-right:8px;vertical-align:-1px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:lt-spin .7s linear infinite}
    .lt-btn[hidden]{display:none}
    .lt-btn.lt-pop{animation:lt-pop .2s ease-out}
    @keyframes lt-spin{to{transform:rotate(360deg)}}
    @keyframes lt-pop{0%{opacity:0;transform:scale(.9)}100%{opacity:1;transform:none}}
    @keyframes lt-rise{0%{opacity:0;transform:translateY(8px)}100%{opacity:1;transform:none}}
    /* plate number search bar */
    .lt-wrap .lt-search-form{display:flex;flex-wrap:wrap;gap:8px;align-items:center;min-width:0;max-width:100%}
    .lt-wrap .lt-search{position:relative;display:flex;align-items:center;width:300px;max-width:100%;transition:width .25s ease-out}
    .lt-wrap .lt-search:focus-within{width:380px}
    .lt-wrap .lt-search input{width:100%;min-height:40px;padding:9px 14px 9px 42px;border:1.5px solid #c4cfc8;border-radius:999px;background:#fff;font-size:14px;letter-spacing:.3px;text-transform:uppercase;box-shadow:0 1px 3px rgba(16,24,20,.1);outline:none;transition:border-color .2s ease-out,box-shadow .2s ease-out}
    .lt-wrap .lt-search input::placeholder{text-transform:none;letter-spacing:0;color:#77847c}
    .lt-wrap .lt-search:focus-within input{border-color:#1f4d2e;box-shadow:0 0 0 3px rgba(31,77,46,.16),0 6px 16px -6px rgba(16,24,20,.3)}
    .lt-search-ic{position:absolute;left:14px;top:50%;width:18px;height:18px;margin-top:-9px;color:#77847c;pointer-events:none;transition:transform .25s ease-out,color .2s ease-out}
    .lt-search:focus-within .lt-search-ic{color:#1f4d2e;transform:scale(1.12) translateX(1px)}
    /* results + "no truck" animation (only opacity/transform: the page never jumps) */
    .lt-results{transition:opacity .12s ease-out}.lt-results.lt-out{opacity:.35}
    .lt-results.lt-rise{animation:lt-rise .28s ease-out both}
    .lt-t td.lt-empty{text-align:center;padding:22px 8px;font-weight:bold;letter-spacing:1px;color:#6b7280}
    .lt-empty span{display:inline-block;animation:lt-rise .3s ease-out both}
    @media (max-width:640px){
        .lt-wrap .lt-search,.lt-wrap .lt-search:focus-within{width:100%}
        .lt-wrap .lt-search input{font-size:16px}
        .lt-btn{min-height:40px}
    }
    @media (prefers-reduced-motion:reduce){.lt-btn,.lt-wrap .lt-search,.lt-search-ic,.lt-results{transition:none!important}.lt-btn.lt-pop,.lt-results.lt-rise,.lt-empty span{animation:none!important}}
    .lt-btn.g{--ltb:#666}.lt-btn.r{--ltb:#a33}.lt-tot{font-size:16px;font-weight:bold;line-height:1.7}
    .lt-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.lt-row input{padding:7px}

    /* ==========================================================
       PREMIUM GLASSMORPHISM — CREATE TICKET INPUTS + PLATE SEARCH
       Visual-only enhancement: keeps the existing form behavior.
       ========================================================== */
    .lt-wrap #lt-form .lt-grid>div{
        position:relative;
        padding:12px;
        border:1px solid rgba(148,163,184,.24);
        border-radius:16px;
        background:linear-gradient(145deg,rgba(255,255,255,.92),rgba(239,246,255,.72));
        box-shadow:0 8px 22px rgba(15,23,42,.055),inset 0 1px 0 rgba(255,255,255,.9);
        backdrop-filter:blur(12px);
        -webkit-backdrop-filter:blur(12px);
        transition:transform .22s ease,box-shadow .22s ease,border-color .22s ease;
        animation:lt-glass-enter .42s both;
    }
    .lt-wrap #lt-form .lt-grid>div:nth-child(2n){animation-delay:.035s}
    .lt-wrap #lt-form .lt-grid>div:nth-child(3n){animation-delay:.07s}
    .lt-wrap #lt-form .lt-grid>div:focus-within{
        border-color:rgba(14,165,233,.72);
        box-shadow:0 0 0 3px rgba(14,165,233,.12),0 12px 28px rgba(15,23,42,.10);
        transform:translateY(-2px);
    }
    .lt-wrap #lt-form .lt-grid label{
        color:#334155;
        font-size:11px;
        font-weight:800;
        letter-spacing:.075em;
        text-transform:uppercase;
        margin:0 0 7px;
    }
    .lt-wrap #lt-form .lt-grid input,
    .lt-wrap #lt-form .lt-grid select{
        min-height:43px;
        padding:10px 12px;
        border:1px solid rgba(148,163,184,.48);
        border-radius:11px;
        color:#0f172a;
        background:rgba(255,255,255,.78);
        box-shadow:inset 0 1px 2px rgba(15,23,42,.035);
        outline:none;
        font-size:14px;
        transition:border-color .2s ease,background .2s ease,box-shadow .2s ease,transform .2s ease;
    }
    .lt-wrap #lt-form .lt-grid input:focus,
    .lt-wrap #lt-form .lt-grid select:focus{
        border-color:#0ea5e9;
        background:rgba(255,255,255,.98);
        box-shadow:0 0 0 4px rgba(14,165,233,.13),0 5px 14px rgba(14,165,233,.08);
    }
    .lt-wrap #lt-form .lt-grid input[readonly]{
        color:#334155;
        background:linear-gradient(135deg,rgba(226,232,240,.82),rgba(248,250,252,.95));
        border-style:dashed;
        font-weight:700;
    }
    .lt-wrap .lt-plate-search{
        position:relative;
        padding:18px;
        gap:12px;
        border:1px solid rgba(255,255,255,.75);
        border-radius:20px;
        background:linear-gradient(125deg,rgba(255,255,255,.82),rgba(224,242,254,.64),rgba(236,253,245,.60));
        box-shadow:0 14px 35px rgba(15,23,42,.085),inset 0 1px 0 rgba(255,255,255,.95);
        backdrop-filter:blur(18px);
        -webkit-backdrop-filter:blur(18px);
        overflow:hidden;
        isolation:isolate;
    }
    .lt-wrap .lt-plate-search:before{
        content:"";
        position:absolute;
        z-index:-1;
        inset:0 auto 0 -45%;
        width:35%;
        pointer-events:none;
        background:linear-gradient(105deg,transparent,rgba(255,255,255,.65),transparent);
        transform:skewX(-18deg);
        animation:lt-glass-shimmer 5.5s ease-in-out infinite;
    }
    .lt-wrap .lt-plate-search>label{
        color:#0f172a;
        font-size:12px;
        letter-spacing:.08em;
        white-space:nowrap;
    }
    .lt-wrap .lt-plate-search .lt-plate-input{
        box-sizing:border-box;
        width:clamp(220px,35vw,370px);
        max-width:100%;
        min-height:48px;
        padding:12px 18px;
        border:1px solid rgba(100,116,139,.38);
        border-radius:14px;
        outline:none;
        color:#0f172a;
        background:rgba(255,255,255,.78);
        box-shadow:inset 0 1px 2px rgba(15,23,42,.04),0 5px 16px rgba(15,23,42,.05);
        font-size:16px;
        font-weight:750;
        letter-spacing:.09em;
        text-transform:uppercase;
        transition:border-color .22s ease,box-shadow .22s ease,background .22s ease,transform .22s ease;
    }
    .lt-wrap .lt-plate-search .lt-plate-input::placeholder{
        color:#94a3b8;font-weight:500;letter-spacing:.015em;text-transform:none;
    }
    .lt-wrap .lt-plate-search .lt-plate-input:focus{
        border-color:#0284c7;
        background:rgba(255,255,255,.98);
        box-shadow:0 0 0 4px rgba(14,165,233,.16),0 10px 24px rgba(2,132,199,.14);
        transform:translateY(-1px);
    }
    .lt-wrap .lt-plate-search .lt-btn{
        min-height:46px;
        padding:11px 22px;
        border-radius:13px;
        background:linear-gradient(135deg,#0369a1,#0f766e);
        box-shadow:0 8px 18px rgba(3,105,161,.22);
        font-weight:800;
        letter-spacing:.045em;
    }
    @keyframes lt-glass-enter{
        from{opacity:0;transform:translateY(9px)}
        to{opacity:1;transform:translateY(0)}
    }
    @keyframes lt-glass-shimmer{
        0%,18%{left:-45%;opacity:0}
        28%{opacity:1}
        55%,100%{left:125%;opacity:0}
    }
    @media(max-width:640px){
        .lt-wrap .lt-plate-search{align-items:stretch;padding:14px;border-radius:16px}
        .lt-wrap .lt-plate-search>label{width:100%}
        .lt-wrap .lt-plate-search .lt-plate-input{width:100%;font-size:16px}
        .lt-wrap .lt-plate-search .lt-btn{width:100%}
        .lt-wrap #lt-form .lt-grid>div{padding:10px}
    }
    @media(prefers-reduced-motion:reduce){
        .lt-wrap #lt-form .lt-grid>div,.lt-wrap .lt-plate-search:before{animation:none!important}
        .lt-wrap #lt-form .lt-grid>div,.lt-wrap #lt-form .lt-grid input,
        .lt-wrap #lt-form .lt-grid select,.lt-wrap .lt-plate-search .lt-plate-input{transition:none!important}
    }
    </style>
    <style>.ticket-stage{
    width:198mm;
    height:283mm;
    margin:10px auto;
    position:relative;
}

.ticket-stage .sheet{
    margin:0;
    transform-origin:top left;
}

#zoomLevel{
    display:inline-block;
    min-width:52px;
    text-align:center;
    font-weight:bold;
}</style>
    <style>
.tk .ic {
    text-align: center !important;
    vertical-align: middle !important;
}
    .tk .dc .doc-header th {
        background:#F4B183;
        color:#000;
        font-weight:bold;
    }

    /* PPE - YELLOW GREEN */
    .tk .dc .ppe-header th {
        background:#A9D18E;
        color:#000;
        font-weight:bold;
    }
    
/* Keep VIEW, EDIT and DELETE fully visible */
.lt-t td.lt-actions,
.lt-t td:last-child {
    white-space: nowrap;
    min-width: 0;
    padding-left: 5px;
    padding-right: 5px;
}

.lt-t td.lt-actions .lt-btn,
.lt-t td:last-child .lt-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-sizing: border-box;
    padding: 8px 10px;
    min-width: 0;
    margin: 2px;
    font-size: 12px;
    white-space: nowrap;
}

.lt-t td.lt-actions form,
.lt-t td:last-child form {
    display: inline-block;
    margin: 0;
    vertical-align: middle;
}


    .lt-t td:last-child .lt-btn,
    .lt-t td:last-child form {
        display: inline-block;
        vertical-align: middle;
        margin-right: 4px;
    }

    .lt-t td:last-child form {
        margin: 0;
    }
</style>
    <div class="lt-wrap">
    <h2>Loading Ticket</h2>
    <div class="lt-tabs">
<?php /* Create Ticket colour = the Loading Planner's colour of the active phase (same constants as tank_store.php; same values as fallback) */
     $ltCreateColor = ((int)tks_active_phase() === 1)
         ? (defined('TKS_COLOR_PHASE1') ? TKS_COLOR_PHASE1 : '#4f46e5')
         : (defined('TKS_COLOR_PHASE2') ? TKS_COLOR_PHASE2 : '#00bcd4'); ?>
     <a class="lt-tab-create <?= $tab === 'create' ? 'on' : '' ?>" style="--lt-tab:<?= h($ltCreateColor) ?>" href="<?= h($self) ?>?tab=create">Create Ticket</a>
     <a class="lt-tab-history <?= $tab === 'history' ? 'on' : '' ?>" href="<?= h($self) ?>?tab=history">Ticket History</a>
     <a class="lt-tab-trucks <?= $tab === 'trucks' ? 'on' : '' ?>" href="<?= h($self) ?>?tab=trucks">Trucks</a>
    </div>
 <div class="lt-box">

<?php
$createdTicket = (int)($_GET['created'] ?? 0);

if ($createdTicket > 0) {
?>
<script>
window.addEventListener('load', function() {
    alert('Loading Ticket #<?= (int)$createdTicket ?> created successfully!');
});
</script>
<?php
}

if ($flash) {
    echo '<div class="lt-msg ' . h($flash[0]) . '">' . h($flash[1]) . '</div>';
}
?>

    <?php /* ---------------- CREATE ---------------- */ if ($tab === 'create'):
        $plateQ = lt_plate($_GET['plate'] ?? '');
        $driverQ = lt_text($_GET['driver'] ?? '');
        $trucks = lt_trucks_load();

        /* ---- AUTHORITY MODE (admin only): the page was opened from an approved Authority to Withdraw. Nothing is created or deducted here;
           the ticket is only created when the Admin presses the create button, through the normal 'generate' action. ---- */
        $authReq = null; $authId = ''; $authTicketNo = 0; $authNoPlate = false; $authQ = '';
        if (!empty($_GET['authority']) && app_is_admin()) {
            $authId = trim((string)$_GET['authority']);
            $authReq = auth_find(auth_load(), $authId);
            if (!$authReq) { echo '<div class="lt-msg err">Authority to Withdraw not found.</div>'; $authId = ''; }
            elseif (($authReq['status'] ?? '') !== 'Approved') { echo '<div class="lt-msg err">Authority ' . h($authReq['control_no']) . ' is not approved yet (status: ' . h($authReq['status']) . ').</div>'; $authReq = null; $authId = ''; }
            else {
                $authQ = '&authority=' . urlencode($authId);
                $authTicketNo = auth_existing_ticket($authReq);
                $authNoPlate = trim((string)($authReq['plate_no'] ?? '')) === '';
            }
        }

        $plateMatches = $plateQ !== ''
            ? lt_trucks_by_plate($trucks, $plateQ)
            : [];

        $truck = null;

        if ($plateQ !== '' && $driverQ !== '') {
            $truck = lt_truck_find($trucks, $plateQ, $driverQ);
            /* authority link carried a driver name that is not registered for this plate: fall back to the normal driver selection */
            if (!$truck && $authReq && $plateMatches) { $driverQ = ''; }
        } ?>
     <?php if ($authReq): $aVol = auth_req_volumes($authReq); ?>
     <div class="lt-msg ok" style="border-width:2px">
      <b>Authority to Withdraw <?= h($authReq['control_no']) ?> &mdash; APPROVED.</b>
      <?php if ($authTicketNo > 0): ?>
       <br>Loading Ticket #<?= (int)$authTicketNo ?> has already been created from this Authority.
       <a class="lt-btn" style="margin-left:8px" target="_blank" href="<?= h($self) ?>?view=ticket&amp;no=<?= (int)$authTicketNo ?>">OPEN LOADING TICKET #<?= (int)$authTicketNo ?></a>
      
       
      <?php endif; ?>
     </div>
     <?php if ($authNoPlate && $authTicketNo <= 0): ?>
     <div class="lt-msg err">This Authority has no Plate Number. Please select or enter the correct truck before creating the Loading Ticket.</div>
     <?php endif; ?>
     <?php endif; ?>
     <?php if (lt_can_switch_phase()): ?>
     <?= tks_phase_switch_css() ?>
     <?= tks_phase_switch_html((int)tks_active_phase()) ?>
     <script>
     (function(){
       var sw=document.getElementById('ph-sw'), btn=document.getElementById('ph-btn'), msg=document.getElementById('ph-msg'), CSRF=<?= json_encode($csrf) ?>, busy=false, dirty=false;
       if(!sw||!btn) return;
       /* any change inside the ticket form counts as unsaved work (the page reloads after a switch) */
       ['input','change'].forEach(function(ev){ document.addEventListener(ev,function(e){ if(e.target&&e.target.closest&&e.target.closest('#lt-form')) dirty=true; },true); });
       btn.addEventListener('click',function(){
         if(busy) return;
         var cur=(sw.getAttribute('data-phase')==='1')?1:2, next=(cur===1)?2:1;
         if(dirty&&!confirm('Switching to PHASE '+next+' reloads this page. The ticket entries you have not generated yet will be cleared. Switch anyway?')) return;
         var fd=new FormData(); fd.append('csrf',CSRF); fd.append('action','set_phase'); fd.append('phase',next);
         busy=true; btn.disabled=true; msg.textContent='';
         PhSwitch.set(next); PhSwitch.busy(true);            /* instant, optimistic animation; reverted if the save fails */
         function undo(t){ busy=false; btn.disabled=false; PhSwitch.busy(false); PhSwitch.set(cur); msg.textContent=t; }
         fetch(location.pathname,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
           if(j&&j.ok){ PhSwitch.set(j.phase); PhSwitch.busy(false); PhSwitch.arrive(); PhSwitch.leave(document.querySelector('.main')); setTimeout(function(){ if(window.paFuelSaveLoadingTicketDraft){ window.paFuelSaveLoadingTicketDraft(); } location.reload(); },520); }
           else { undo((j&&j.error)||'Could not switch phase.'); }
         }).catch(function(){ undo('Could not switch phase. Please try again.'); });
       });
     })();
     </script>
     <?php endif; ?>
     <form method="get" class="lt-row lt-plate-search"><input type="hidden" name="tab" value="create"><?php if ($authId !== '') { echo '<input type="hidden" name="authority" value="' . h($authId) . '">'; } ?>
      <label><b>PLATE NUMBER</b></label>
      <input class="lt-plate-input" name="plate" value="<?= h($plateQ) ?>" placeholder="Enter plate number " style="text-transform:uppercase" autofocus>
      <button class="lt-btn">SEARCH</button></form>
     <?php if ($plateQ !== '' && !$plateMatches): ?>

    <div class="lt-msg err lt-no-truck-alert" role="alert" aria-live="polite">
        <span class="lt-alert-icon" aria-hidden="true">
            <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.3 3.9 2.6 17.2A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
                <path d="M12 9v4"/><path d="M12 17h.01"/>
            </svg>
        </span>
        <span>
            <strong class="lt-alert-title">TRUCK NOT FOUND</strong>
            <p class="lt-alert-copy">We couldn’t find a registered truck matching plate number
                <span class="lt-plate-chip"><?= h($plateQ) ?></span>.
                Check the plate number and try again, or contact an administrator if this truck needs to be registered.
            </p>
        </span>
    </div>

<?php elseif ($plateQ !== '' && count($plateMatches) > 1 && $driverQ === ''): ?>

    <h3>SELECT DRIVER</h3>

    <p>
        Plate number <b><?= h($plateQ) ?></b> has multiple drivers.
        Please select the driver for this loading ticket.
    </p>

    <form method="get" class="lt-row">

        <input type="hidden"
               name="tab"
               value="create">
        <?php if ($authId !== '') { echo '<input type="hidden" name="authority" value="' . h($authId) . '">'; } ?>

        <input type="hidden"
               name="plate"
               value="<?= h($plateQ) ?>">

        <label><b>DRIVER</b></label>

        <select name="driver" required style="padding:7px;min-width:260px;">

            <option value="">-- SELECT DRIVER --</option>

            <?php foreach ($plateMatches as $match): ?>

                <option value="<?= h($match['driver']) ?>">
                    <?= h($match['driver']) ?>
                    <?= $match['status'] !== 'ACTIVE' ? ' - INACTIVE' : '' ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button class="lt-btn">
            SELECT DRIVER
        </button>

    </form>

<?php elseif ($plateQ !== '' && count($plateMatches) === 1 && $driverQ === ''):

    $truck = $plateMatches[0];

    if ($truck['status'] !== 'ACTIVE') {
        echo '<div class="lt-msg err">Truck ' .
             h($plateQ) .
             ' / ' .
             h($truck['driver']) .
             ' is INACTIVE and cannot be loaded.</div>';

        $truck = null;
    }

    ?>

<?php elseif ($truck && $truck['status'] !== 'ACTIVE'): ?>

    <div class="lt-msg err">
        Truck <?= h($plateQ) ?> /
        <?= h($truck['driver']) ?>
        is INACTIVE and cannot be loaded.
    </div>

    <?php $truck = null; ?>

<?php endif; ?>

<?php if ($truck && $authReq && $authTicketNo > 0) { $truck = null; } ?>
<?php if ($truck):
    $now = lt_now();
    $next = lt_next_number(lt_tickets_load());
    /* authority mode: how the Authority's compartments map onto THIS truck */
    $aFits = false; $aAlloc = []; $aReq = [];
    if ($authReq) { [$aFits, $aAlloc] = auth_alloc_for_truck($authReq, lt_active($truck)); $aReq = auth_req_volumes($authReq); }
?>
     <hr><h3>CREATE LOADING TICKET</h3>
     <form method="post" id="lt-form" target="_blank">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="generate"><input type="hidden" name="phase" value="<?= (int)tks_active_phase() ?>"><input type="hidden" name="plate" value="<?= h($truck['plate']) ?>"><?php if ($authReq) { echo '<input type="hidden" name="authority_id" value="' . h($authId) . '">'; } ?>
      <input type="hidden"
       name="selected_driver"
       value="<?= h($truck['driver']) ?>">
      <div class="lt-grid">
       <div><label>Plate Number</label><input value="<?= h($truck['plate']) ?>" readonly></div>
       <div><label>Account</label><input value="<?= h($truck['account']) ?>" readonly></div>
       <div><label>Hauler</label><input value="<?= h($truck['hauler']) ?>" readonly></div>
       <div><label>Driver</label><input value="<?= h($truck['driver']) ?>" readonly></div>
       <div><label>Date </label><input type="date" name="date" value="<?= h($authReq ? $authReq['pickup_date'] : $now->format('Y-m-d')) ?>" required></div>
       <div><label>Loading Ticket No.</label><input type="number" name="ticket_no" min="1" max="999999999" value="<?= h($next) ?>" required></div>
       <div><label>Authority to Load</label><input name="authority" maxlength="60"></div>
       <div>
        <label>Seals</label>
        <input
            name="seals_qty"
            id="seals_qty"
            maxlength="20"
            inputmode="numeric"
            value="<?= h(($authReq && preg_replace('/\D/', '', (string)($authReq['total_seals'] ?? '')) !== '') ? preg_replace('/\D/', '', (string)$authReq['total_seals']) : $truck['seals']) ?>"
        >
    </div>

    <div>
        <label>Valve Box</label>
        <input
            name="valve_box"
            id="valve_box"
            maxlength="20"
            inputmode="numeric"
            value="<?= h(LT_DEFAULT_VALVE_BOX) ?>"
        >
    </div>

   <?php
    /*
     * Get the previous compartment seal end across ALL trucks.
     * The next start continues the global sequence regardless of plate.
     */
    $previousCompEnd = lt_previous_comp_end($truck['plate']);

 if ($previousCompEnd === '') {
    $previousCompEnd = (string)LT_FIRST_COMP_SEAL_START;
} else {
    $previousCompEnd = (string)((int)$previousCompEnd + 1);
}
?>
<div>
    <label>Compartment seals</label>
    <input
        name="comp_qty"
        id="comp_qty"
        maxlength="20"
        inputmode="numeric"
        value=""
    >
</div>

<div>
    <label>Compartment seal start</label>
    <input
    name="comp_start"
    id="comp_start"
    maxlength="20"
    inputmode="numeric"
    value="<?= h($previousCompEnd) ?>"
>
</div>

<div>
    <label>Compartment seal end</label>
    <input
        name="comp_end"
        id="comp_end"
        maxlength="20"
        inputmode="numeric"
        value=""
        required
        autocomplete="off"
    >
</div>
       <div><label>Prepared by </label><input name="prepared_by" maxlength="30" value="<?= h(LT_DEFAULT_PREPARED) ?>"></div>
       <div><label>Inspected by 1 (O/OA)</label><input name="insp1" maxlength="20" value="<?= h(LT_DEFAULT_INSP1) ?>"></div>
       <div><label>Inspected by 2 (O/OA)</label><input name="insp2" maxlength="20" value="<?= h(LT_DEFAULT_INSP2) ?>"></div>
       <div><label>Inspected by 3 (TS)</label><input name="insp3" maxlength="20" value="<?= h(LT_DEFAULT_INSP3) ?>"></div>
       <div>
    <label>IC No.</label>
    <input name="ic_no" maxlength="40">
</div>

<div>
    <label>GANTRY / BAY</label>

<select name="gantry_bc"  style="width:100%;padding:6px;">

    <option value="">-- SELECT GANTRY / BAY --</option>

    <optgroup label="GANTRY 1">
        <option value="G1/BAY-1">G1/BAY-1</option>
        <option value="G1/BAY-2">G1/BAY-2</option>
    </optgroup>

    <optgroup label="GANTRY 2">
        <option value="G2/BAY-3">G2/BAY-3</option>
        <option value="G2/BAY-4">G2/BAY-4</option>
    </optgroup>

    <optgroup label="GANTRY 3">
        <option value="G3/BAY-5">G3/BAY-5</option>
        <option value="G3/BAY-6">G3/BAY-6</option>
    </optgroup>

    <optgroup label="GANTRY 4">
        <option value="G4/BAY-7">G4/BAY-7</option>
        <option value="G4/BAY-8">G4/BAY-8</option>
    </optgroup>

</select>
</div>
      </div>
      <h3>COMPARTMENTS</h3>
      <style>
#lt-form .lt-product-select{min-width:126px;max-width:100%;font-weight:700;border:1px solid #b8c2b8;border-radius:5px;padding:6px;background:#fff;color:#111}
#lt-form .lt-product-select option{font-weight:700}
#lt-form .lt-product-select.pf-prod-r95{background:#fff!important;color:#111!important;border:2px solid #dc2626!important;box-shadow:0 0 0 1px #dc262622;transition:border-color .18s ease,box-shadow .18s ease;animation:pfProductBorderPulse 2.4s ease-in-out infinite}
#lt-form .lt-product-select.pf-prod-r91{background:#fff!important;color:#111!important;border:2px solid #16a34a!important;box-shadow:0 0 0 1px #16a34a22;transition:border-color .18s ease,box-shadow .18s ease;animation:pfProductBorderPulse 2.4s ease-in-out infinite}
#lt-form .lt-product-select.pf-prod-diesel{background:#fff!important;color:#111!important;border:2px solid #ca8a04!important;box-shadow:0 0 0 1px #ca8a0422;transition:border-color .18s ease,box-shadow .18s ease;animation:pfProductBorderPulse 2.4s ease-in-out infinite}
#lt-form .lt-product-select.pf-prod-ethanol{background:#fff!important;color:#111!important;border:2px solid #2563eb!important;box-shadow:0 0 0 1px #2563eb22;transition:border-color .18s ease,box-shadow .18s ease;animation:pfProductBorderPulse 2.4s ease-in-out infinite}
#lt-form .lt-product-select.pf-prod-noload{background:#fff!important;color:#111!important;border:2px solid #111!important;box-shadow:0 0 0 1px #1112;transition:border-color .18s ease,box-shadow .18s ease;animation:pfProductBorderPulse 2.4s ease-in-out infinite}
#lt-form .lt-product-select option{font-weight:700;background:#fff;color:#111}





</style>
<style>
#lt-form .lt-product-select{background:#fff!important;color:#111!important;border:2px solid #b8c2b8;border-radius:5px;box-shadow:none!important;animation:none!important;transition:border-color .12s ease;}
#lt-form .lt-product-select.pf-prod-r95{border-color:#dc2626!important}
#lt-form .lt-product-select.pf-prod-r91{border-color:#16a34a!important}
#lt-form .lt-product-select.pf-prod-diesel{border-color:#ca8a04!important}
#lt-form .lt-product-select.pf-prod-ethanol{border-color:#2563eb!important}
#lt-form .lt-product-select.pf-prod-noload{border-color:#111!important}
#lt-form .lt-product-select option{background:#fff;color:#111}
.lt-driver-row input{width:280px;max-width:100%;min-width:0;padding:9px 11px;border:1px solid #cbd5e1;border-radius:7px;font-size:14px;box-sizing:border-box;flex:0 1 280px}
@media(max-width:600px){.lt-driver-row{align-items:stretch!important}.lt-driver-row input{width:100%;max-width:100%}}
</style>
<script>(function(){function paint(s){s.classList.remove('pf-prod-r95','pf-prod-r91','pf-prod-diesel','pf-prod-ethanol','pf-prod-noload');var v=(s.value||'').trim().toUpperCase().replace(/\s+/g,' ');if(v==='R95'||v.indexOf('R95')===0)s.classList.add('pf-prod-r95');else if(v==='R91'||v.indexOf('R91')===0)s.classList.add('pf-prod-r91');else if(v==='ADO'||v==='DIESEL'||v.indexOf('BIODIESEL')>=0)s.classList.add('pf-prod-diesel');else if(v==='ETHANOL'||v==='ETH'||v.indexOf('ETHANOL')>=0)s.classList.add('pf-prod-ethanol');else if(v==='X'||v===''||v.indexOf('NO LOAD')>=0)s.classList.add('pf-prod-noload');}document.addEventListener('change',function(e){if(e.target&&e.target.matches('#lt-form .lt-product-select'))paint(e.target);});document.querySelectorAll('#lt-form .lt-product-select').forEach(paint);})();</script>
<?php if ($authReq && !$aFits): ?><div class="lt-msg err" style="margin:6px 0">The Authority has no compartment allocation that fits truck <?= h($truck['plate']) ?>. Assign the products below; the loaded volume of each compartment is calculated exactly from the Authority (a compartment may be only partly filled).</div><?php endif; ?>
      <table class="lt-t"><tr><th>Compartment</th><th>Capacity</th><th>Product</th><th>Remarks</th></tr>
      <?php foreach (lt_active($truck) as $i => $cap):
          $aLocked = false; $aProd = $authReq ? ($aAlloc[$i]['p'] ?? 'X') : ''; $aVolI = ($authReq && isset($aAlloc[$i])) ? (int)$aAlloc[$i]['v'] : 0; ?>
       <tr><td><b><?= $i ?></b></td><td><?= h(number_format($cap)) ?> L</td>
        <td><select name="product[<?= $i ?>]" class="lt-product-select" data-cap="<?= $authReq ? ($aLocked ? $aVolI : 0) : $cap ?>" data-capacity="<?= $cap ?>" data-n="<?= $i ?>">
          <option value="" selected>-- SELECT PRODUCT --</option>
          <option value="X">X - NO LOAD</option>
          <?php
            $availableProducts = $authReq ? array_intersect_key(lt_products(), array_flip(array_keys(AUTH_PRODUCTS))) : lt_products();
            unset($availableProducts['X']);
            foreach ($availableProducts as $k => $lbl) {
                echo '<option value="' . h($k) . '">' . h($lbl) . '</option>';
            }
          ?>
        </select></td>
        <td><select name="remarks[<?= $i ?>]"><option>TRUE</option><option>FALSE</option></select></td></tr>
      <?php endforeach; ?></table>
      <?php if ($authReq): ?>
      <script>
      (function(){
        var REQ=<?= json_encode($aReq) ?>, sels=[].slice.call(document.querySelectorAll('#lt-form select[data-capacity]'));
        /* Selected product controls the product label; the approved grand total is fixed.
           A selected R91/ADO compartment remains that product even if its original line total was zero. */
        function realloc(){
          var total=(REQ.R95||0)+(REQ.R91||0)+(REQ.ADO||0), rem=total;
          sels.forEach(function(s){var cap=parseInt(s.getAttribute('data-capacity'),10)||0,p=s.value,a=0;
            if(p && p!=='X' && rem>0){a=Math.min(cap,rem);rem-=a;}
            s.setAttribute('data-cap',a);
          });
          if(rem>0){sels.forEach(function(s){if(rem<=0)return;if(s.value==='X'){s.value='R95';var cap=parseInt(s.getAttribute('data-capacity'),10)||0,a=Math.min(cap,rem);s.setAttribute('data-cap',a);rem-=a;}});}
        }
        sels.forEach(function(s){ s.addEventListener('change',realloc); });
        realloc();
      })();
      </script>
      <?php endif; ?>
      <div class="lt-tot">
    TOTAL VOLUME: <span id="t-total">0</span> L<br>
    R95: <span id="t-R95">0</span> L<br>
    R91: <span id="t-R91">0</span> L<br>
    ADO: <span id="t-ADO">0</span> L<br>
    ETHANOL: <span id="t-ETHANOL">0</span> L
</div>
      <?php $tkState = tks_state(); ?>
      <style>
        .tk-wrap{border:2px solid #143d24;border-radius:6px;padding:12px;margin:16px 0;background:#fafbf9}
        .tk-wrap>h3{margin:0 0 10px}
        .tk-grid{display:grid;gap:8px;margin-bottom:8px}.tk-grid.g3{grid-template-columns:repeat(3,1fr)}.tk-grid.g4{grid-template-columns:repeat(4,1fr)}
        @media(max-width:820px){.tk-grid.g3,.tk-grid.g4{grid-template-columns:repeat(2,1fr)}}@media(max-width:480px){.tk-grid.g3,.tk-grid.g4{grid-template-columns:1fr}}
        .tk-grp{font-size:11px;font-weight:bold;letter-spacing:.5px;color:#143d24;margin:8px 0 4px}
        .tk-box{background:#fff;border:1px solid #ccc;border-top:6px solid var(--c);border-left:4px solid var(--c);border-radius:6px;padding:7px 9px}
        .tk-no{font-size:11px;font-weight:bold;color:#555}.tk-prod{font-size:14px;font-weight:bold;color:var(--c);margin-bottom:2px}
        .tk-l{font-size:10px;font-weight:bold;color:#555;margin-top:4px}.tk-v{font-size:14px;font-weight:bold}.tk-v.rl{color:#b91c1c}
        .tk-st{margin-top:6px;padding:4px 6px;border-radius:4px;font-weight:bold;font-size:12px;background:#eee}
        .tk-st.ok{background:#e3f4e6;color:#166534}.tk-st.bad{background:#fde5e5;color:#b91c1c}.tk-st.none{background:#eef0ee;color:#555}
        .tk-eth{margin-top:4px;font-size:11px;color:#555}
        .tk-ph{display:inline-block;margin-left:8px;padding:2px 10px;border-radius:999px;color:#fff;font-size:11px;font-weight:bold;letter-spacing:.5px;vertical-align:middle}
        .tk-ph.p1{background:#4f46e5}.tk-ph.p2{background:#00bcd4}
        .tk-warn{margin:6px 0;padding:8px 10px;border-radius:6px;background:#fff6d6;border:1px solid #f0dc8f;color:#8a6400;font-weight:bold;font-size:12px}
        .tk-lbls{margin-top:3px;display:flex;gap:6px;flex-wrap:wrap}.tk-lbls span{padding:1px 8px;border-radius:999px;color:#fff;font-size:10.5px;font-weight:bold}
      </style>
      <div class="tk-wrap" id="tk-wrap">
       <?php $tkPhase = (int)$tkState['phase']; ?>
       <h3>TANK PRODUCT AVAILABILITY <span style="font-size:12px;font-weight:normal;color:#555"></span> <span class="tk-ph p<?= $tkPhase ?>">ACTIVE PHASE: PHASE <?= $tkPhase ?></span></h3>
       <?php if ($tkPhase === 1): ?>
       <?php $tkP1Block = !$tkState['p1']['set'] ? 'PHASE 1 tank configuration has not been saved yet. Save it in the Fuel Tank Loading Planner (Phase 1) before creating a Phase 1 ticket.' : ($tkState['p1']['problem'] !== '' ? 'PHASE 1 tank configuration is invalid: ' . $tkState['p1']['problem'] : ''); ?>
       <?php if ($tkP1Block !== ''): ?><div class="tk-warn"><?= h($tkP1Block) ?></div><?php endif; ?>
       <div class="tk-grp">PHASE 1 ASSIGNED TANKS (ONE SOURCE TANK PER GROUP)</div>
       <div class="tk-grid g4">
       <?php foreach ($tkState['p1']['active_tanks'] as $a): $k = $a['key']; ?>
        <div class="tk-box" style="--c:<?= h($a['color']) ?>" data-p="<?= h($k) ?>" data-cur="<?= (int)$tkState['tanks'][$k]['current'] ?>" data-unp="<?= (int)$tkState['tanks'][$k]['unpumpable'] ?>">
         <div class="tk-no">TANK <?= (int)$a['tank'] ?></div><div class="tk-prod"><?= h($a['label']) ?></div>
         <?php if ($a['role'] === 'MOGAS'): ?><div class="tk-lbls"><span style="background:<?= h(TKS_COLOR_R91) ?>">R91 &rarr; Tank <?= (int)$a['tank'] ?></span><span style="background:<?= h(TKS_COLOR_R95) ?>">R95 &rarr; Tank <?= (int)$a['tank'] ?></span></div><div class="tk-eth">R91 and R95 use this ONE tank</div><?php endif; ?>
         <?php if ($a['role'] === 'DIESEL' && isset($tkState['p1']['cfg']['ADO'])): ?><div class="tk-eth"><?= h($tkState['p1']['cfg']['ADO']['text']) ?></div><?php endif; ?>
         <?php if ($a['role'] === 'MOGAS'): ?><div class="tk-eth"><?= h($tkState['p1']['cfg']['R95']['text']) ?> (R95)<br><?= h($tkState['p1']['cfg']['R91']['text']) ?> (R91)</div><?php endif; ?>
         <div class="tk-l">CURRENT VOLUME</div><div class="tk-v"><?= h(number_format($tkState['tanks'][$k]['current'])) ?> L</div>
         <div class="tk-l">LOADABLE VOLUME ( <?= h(number_format($tkState['tanks'][$k]['unpumpable'])) ?> L)</div><div class="tk-v"><?= h(number_format($tkState['tanks'][$k]['loadable'])) ?> L</div>
         <div class="tk-l"><?= ($a['role'] === 'ETHANOL' || $a['role'] === 'CME') ? 'SOURCE DEDUCTION (THIS TICKET)' : 'RECENT LOAD (THIS TICKET)' ?></div><div class="tk-v rl"><span class="tk-load">0</span> L</div>
         <div class="tk-l">VOLUME AFTER THIS TICKET</div><div class="tk-v"><span class="tk-after">0</span> L</div>
         <div class="tk-st none"></div>
        </div>
       <?php endforeach; ?>
       </div>
       <?php else: ?>
       <?php $tkP1Block = ''; ?>
       <?php foreach (['product', 'source'] as $tkGrp): ?>
       <div class="tk-grp"><?= $tkGrp === 'product' ? 'PRODUCT TANKS' : 'SOURCE TANKS (ETHANOL / CME)' ?></div>
       <div class="tk-grid <?= $tkGrp === 'product' ? 'g3' : 'g4' ?>">
       <?php foreach (tks_tanks() as $k => $t): if ($t['kind'] !== $tkGrp) { continue; } ?>
        <div class="tk-box" style="--c:<?= h($t['color']) ?>" data-p="<?= h($k) ?>" data-cur="<?= (int)$tkState['tanks'][$k]['current'] ?>" data-unp="<?= (int)$tkState['tanks'][$k]['unpumpable'] ?>">
         <div class="tk-no">TANK <?= (int)$t['tank'] ?></div><div class="tk-prod"><?= h($t['label']) ?></div>
         <?php if (isset($tkState['cfg'][$k])): ?><div class="tk-eth"><?= h($tkState['cfg'][$k]['text']) ?> &middot; <span style="color:<?= h($tkState['cfg'][$k]['src_color']) ?>;font-weight:bold">Source: <?= h($tkState['cfg'][$k]['source_text']) ?></span></div><?php endif; ?>
         <div class="tk-l">CURRENT VOLUME</div><div class="tk-v"><?= h(number_format($tkState['tanks'][$k]['current'])) ?> L</div>
         <div class="tk-l">LOADABLE VOLUME ( <?= h(number_format($tkState['tanks'][$k]['unpumpable'])) ?> L)</div><div class="tk-v"><?= h(number_format($tkState['tanks'][$k]['loadable'])) ?> L</div>
         <div class="tk-l"><?= $t['kind'] === 'source' ? 'SOURCE DEDUCTION (THIS TICKET)' : 'RECENT LOAD (THIS TICKET)' ?></div><div class="tk-v rl"><span class="tk-load">0</span> L</div>
         <div class="tk-l">VOLUME AFTER THIS TICKET</div><div class="tk-v"><span class="tk-after">0</span> L</div>
         <div class="tk-st none"></div>
        </div>
       <?php endforeach; ?>
       </div>
       <?php endforeach; ?>
       <?php endif; ?>
      </div>
      <script>
      (function(){
        var f=document.getElementById('lt-form'); if(!f) return;
        var sel=f.querySelectorAll('select[data-cap]'), blocked=[];
        var P1BLOCK=<?= json_encode($tkP1Block) ?>;
        function fmt(n){ return n.toLocaleString('en-US'); }
        /* Preview only - the SERVER recalculates everything (tks_plan) and is the authority. Same rules:
           per compartment source = round(volume x source%), product = volume - source; sources used in order. */
        var CFG=<?= json_encode($tkState['active_cfg']) ?>, NAMES=<?= json_encode(array_map(fn($x) => $x['tank'], tks_tanks())) ?>;
        function PT(p){ return CFG[p].ptank||p; }   /* physical product tank: Phase 2 = the product key itself, Phase 1 = the shared Mogas / the Diesel tank */
        function srcTxt(keys){ return keys.map(function(k){ return 'Tank '+NAMES[k]; }).join(' + '); }
        function update(){
          var load={}, phys={R95:0,R91:0,ADO:0}, need={R95:0,R91:0,ADO:0}, avail={}, errs={}, msgs=[]; blocked=[];
          document.querySelectorAll('#tk-wrap .tk-box').forEach(function(b){ var p=b.getAttribute('data-p'); load[p]=0; avail[p]=Math.max(0,(parseInt(b.getAttribute('data-cur'),10)||0)-(parseInt(b.getAttribute('data-unp'),10)||0)); });
          sel.forEach(function(s){
            var p=s.value, v=parseInt(s.getAttribute('data-cap'),10)||0; if(!phys.hasOwnProperty(p)||v<=0) return;
            var sp=Math.round((CFG[p].src||0)*100), sq=Math.min(v,Math.floor((v*sp*2+10000)/20000));
            phys[p]+=v; need[p]+=sq; load[PT(p)]+=v-sq;   /* R91 + R95 add up on the ONE Mogas tank in Phase 1 */
          });
          ['ADO','R91','R95'].forEach(function(p){
            if(phys[p]<=0) return;
            if(avail[PT(p)]<load[PT(p)]) errs[PT(p)]=true;
            var left=need[p], tot=0, c=CFG[p], snap=JSON.parse(JSON.stringify(avail)), take={};
            if(left<=0) return;
            c.sources.forEach(function(k){ tot+=Math.max(0,avail[k]); });
            c.sources.forEach(function(k){ if(left<=0) return; var t=Math.min(left,Math.max(0,avail[k])); if(t>0){ take[k]=t; avail[k]-=t; left-=t; } });
            if(left>0){ avail=snap; take={}; c.sources.forEach(function(k){ errs[k]=true; });
              blocked.push('Insufficient '+c.src_name+' volume in '+srcTxt(c.sources)+'. Required: '+fmt(need[p])+' L. Available: '+fmt(tot)+' L.'); }
            Object.keys(take).forEach(function(k){ load[k]+=take[k]; });
          });
          document.querySelectorAll('#tk-wrap .tk-box').forEach(function(b){
            var p=b.getAttribute('data-p'), cur=Math.max(0,(parseInt(b.getAttribute('data-cur'),10)||0)-(parseInt(b.getAttribute('data-unp'),10)||0)), full=parseInt(b.getAttribute('data-cur'),10)||0, ld=load[p]||0, st=b.querySelector('.tk-st');
            b.querySelector('.tk-load').textContent=(ld>0?'-':'')+fmt(ld);
            b.querySelector('.tk-after').textContent=fmt(Math.max(0,full-ld));
            if(ld<=0&&!errs[p]){ st.className='tk-st none'; st.textContent='NO LOAD FROM CURRENT LORRY'; }
            else if(errs[p]||cur<ld){
              var m='\uD83D\uDED1 INSUFFICIENT VOLUME'+(cur<ld?' \u2014 SHORTAGE: '+fmt(ld-cur)+' L':'');
              st.className='tk-st bad'; st.textContent=m;
              if(cur<ld) blocked.push('TANK '+b.querySelector('.tk-no').textContent.replace('TANK ','')+': '+m.replace(/^\S+\s/,''));
            } else { st.className='tk-st ok'; st.textContent='\u2713 LOADABLE'; }
          });
          if(P1BLOCK&&(phys.R95+phys.R91+phys.ADO)>0) blocked.push(P1BLOCK);
          var eth=document.getElementById('tk-eth-load'); if(eth) eth.textContent=fmt(0);
        }
        sel.forEach(function(s){ s.addEventListener('change',update); });
        f.addEventListener('submit',function(e){ update(); if(blocked.length){ e.preventDefault(); alert('Ticket NOT generated.\n\n'+blocked.join('\n')); } });
        update();
      })();
      </script>
      <button class="lt-btn" type="submit"><?= $authReq ? 'CREATE LOADING TICKET' : 'GENERATE LOADING TICKET' ?></button>
      <button class="lt-btn g" type="button" id="ltCancelDraftBtn" style="margin-left:8px">CANCEL / NEW TICKET</button>
     </form>
    <script>
    <script>
    /* New tickets never restore unfinished form values. Clear any legacy saved draft for this truck. */
    (function () {
        var form = document.getElementById('lt-form');
        if (!form) return;
        var prefix = 'pa_fuel_lt_draft_' + <?= json_encode(strtolower((string)($truck['plate'] ?? ''))) ?> + '_';
        try {
            Object.keys(localStorage).forEach(function (key) {
                if (key.indexOf(prefix) === 0) localStorage.removeItem(key);
            });
        } catch (err) {}
        form.querySelectorAll('.lt-product-select').forEach(function (select) {
            select.value = '';
        });
        var cancel = document.getElementById('ltCancelDraftBtn');
        if (cancel) cancel.addEventListener('click', function () {
            if (!window.confirm('Clear this unfinished ticket and start fresh?')) return;
            form.reset();
            form.querySelectorAll('.lt-product-select').forEach(function (select) { select.value = ''; });
            var start = document.getElementById('comp_start');
            var end = document.getElementById('comp_end');
            if (start) start.dispatchEvent(new Event('input', { bubbles: true }));
            if (end) end.value = '';
        });
    })();
    </script>
    <script>
    (function(){
      var f=document.getElementById('lt-form');
      if(!f)return;
window.addEventListener('storage', function(e) {

    if (e.key === 'lt_created_ticket' && e.newValue) {

        var ticketNo = e.newValue;

        localStorage.removeItem('lt_created_ticket');
        /* The generated ticket is now complete; never restore its old form as a new ticket. */
        if (window.paFuelClearLoadingTicketDraft) window.paFuelClearLoadingTicketDraft();

        window.location.href =
            'dashboard.php?created=' +
            encodeURIComponent(ticketNo);
    }

});
/* ================================================================
   COMPARTMENT SEALS

   COMPARTMENT SEALS = SEALS - VALVE BOX
   END = START + COMPARTMENT SEALS

   Example:
   Seals = 15
   Valve Box = 1
   Compartment Seals = 14

   Start = 15998
   End = 16012
   ================================================================ */

var sealsQtyInput  = document.getElementById('seals_qty');
var valveBoxInput  = document.getElementById('valve_box');
var compQtyInput   = document.getElementById('comp_qty');
var compStartInput = document.getElementById('comp_start');
var compEndInput   = document.getElementById('comp_end');

function calcCompartmentSeals() {

    var seals = parseInt(sealsQtyInput.value, 10) || 0;
    var valve = parseInt(valveBoxInput.value, 10) || 0;

    var qty = seals - valve;

    if (qty > 0) {
        compQtyInput.value = qty;
    } else {
        compQtyInput.value = '';
    }

}

var compEndManuallyEdited = false;
function suggestCompartmentSealEnd(forceRecalculate) {
    if (compEndManuallyEdited && !forceRecalculate) return;
    var start = parseInt(compStartInput.value, 10) || 0;
    var qty   = parseInt(compQtyInput.value, 10) || 0;
    // Automatically calculate end using the existing project formula.
    compEndInput.value = (start > 0 && qty > 0) ? String(start + qty) : '';
    compEndManuallyEdited = false;
}

compEndInput.addEventListener('input', function () {
    compEndManuallyEdited = true;
});
sealsQtyInput.addEventListener('input', function () {
    calcCompartmentSeals();
    suggestCompartmentSealEnd(true);
});
valveBoxInput.addEventListener('input', function () {
    calcCompartmentSeals();
    suggestCompartmentSealEnd(true);
});
compQtyInput.addEventListener('input', function () { suggestCompartmentSealEnd(true); });
compStartInput.addEventListener('input', function () { suggestCompartmentSealEnd(true); });

/* Auto-calculate the initial end; the user can then type over it. */
calcCompartmentSeals();
suggestCompartmentSealEnd(true);

      var sel=f.querySelectorAll('select[data-cap]');

      function fmt(n){
          return n.toLocaleString('en-US');
      }

     function calc(){

    var t = {
        R95: 0,
        R91: 0,
        ADO: 0,
        ETHANOL: 0
    };

    var sum = 0;

    sel.forEach(function(s){

        var c = parseInt(
            s.getAttribute('data-cap'),
            10
        ) || 0;

        /*
         * X = NO LOAD.
         * Do not include this compartment in totals.
         */
        if (s.value === 'X' || s.value === '') {
            return;
        }

        if (t.hasOwnProperty(s.value)) {
            t[s.value] += c;
            sum += c;
        }
    });

    document.getElementById('t-total').textContent = fmt(sum);

    ['R95','R91','ADO','ETHANOL'].forEach(function(k){
        document.getElementById('t-' + k).textContent = fmt(t[k]);
    });
}

      sel.forEach(function(s){
          s.addEventListener('change',calc);
      });

      calc();

      f.addEventListener('submit',function(e){
          for(var i=0;i<sel.length;i++){
              if(!sel[i].value){
                  alert(
                      'Please select a product for Compartment ' +
                      sel[i].getAttribute('data-n') + '.'
                  );

                  sel[i].focus();
                  e.preventDefault();
                  return;
              }
          }
      });

    })();
    </script>
     <?php endif; ?>

    <?php /* ---------------- HISTORY ---------------- */ elseif ($tab === 'history'):
        /* ===== DATE-BASED HISTORY: one selected day at a time, server-side filter ===== */
        $histToday = lt_now();
        $histDate  = trim((string)($_GET['history_date'] ?? ''));
        $histOverall = ($histDate === 'overall');
        $histDt    = DateTime::createFromFormat('!Y-m-d', $histDate, new DateTimeZone(LT_TZ));
        if (!$histOverall && (!$histDt || $histDt->format('Y-m-d') !== $histDate)) { $histDt = clone $histToday; $histDate = $histDt->format('Y-m-d'); }
        $histLabel = $histOverall ? 'Overall History' : $histDt->format('F j, Y');
        $histYest  = (clone $histToday)->modify('-1 day');
        /* Overall reads every saved ticket. Date mode keeps the existing monthly/date behavior. */
        if ($histOverall) {
            $histTickets = lt_tickets_load();
        } else {
            $histTickets = array_filter(lt_tickets_load_file(lt_month_file($histDate)), function ($t) use ($histDate) {
                return ($t['date'] ?? '') === $histDate;
            });
        }
        usort($histTickets, function ($a, $b) { return (int)$b['no'] <=> (int)$a['no']; }); /* newest first */
        $shown = array_values($histTickets); ?>
     <style>
      /* Professional ticket-history panel */
      .lt-hist-head{display:flex;align-items:center;gap:12px;margin:0 0 18px;padding:0 0 14px;border-bottom:1px solid #e2e8f0;color:#0f172a;font-size:clamp(21px,2.3vw,28px);font-weight:850;letter-spacing:.045em}
      .lt-hist-head:before{content:"";display:block;width:5px;height:31px;flex:0 0 5px;border-radius:8px;background:linear-gradient(180deg,#16a34a,#047857);box-shadow:0 3px 10px #16a34a30}
      .lt-hist-toolbar{padding:18px;background:linear-gradient(135deg,#fff 0%,#f8fafc 100%);border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 8px 24px #0f172a08}
      .lt-hist-form{display:flex;gap:10px;flex-wrap:wrap;align-items:end}
      .lt-hist-date-field{display:flex;flex-direction:column;gap:7px;min-width:min(100%,240px);flex:1}
      .lt-hist-date-field label{color:#334155;font-size:12px;font-weight:800;letter-spacing:.075em;text-transform:uppercase}
      .lt-hist-form input[type=date]{box-sizing:border-box;width:100%;min-height:44px;padding:10px 12px;font-size:15px;font-weight:600;color:#0f172a;background:#fff;border:1px solid #cbd5e1;border-radius:10px;outline:none;transition:border-color .18s,box-shadow .18s}
      .lt-hist-form input[type=date]:focus{border-color:#16a34a;box-shadow:0 0 0 4px #16a34a1c}
      .lt-hist-form .lt-btn{min-height:44px;border-radius:10px;font-weight:800;letter-spacing:.035em}
      .lt-hist-form .lt-btn.is-loading{opacity:.7;pointer-events:none}
      .lt-hist-quick{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0 0}
      .lt-hist-quick .lt-btn{padding:8px 13px;min-height:36px;border-radius:9px;font-size:11px;font-weight:800;letter-spacing:.04em}
      .lt-hist-showing{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:18px 0 12px;padding:13px 16px;color:#14532d;background:linear-gradient(110deg,#f0fdf4,#f8fafc);border:1px solid #bbf7d0;border-radius:12px;font-size:12px;font-weight:850;letter-spacing:.065em;text-transform:uppercase}
      .lt-hist-showing:before{content:"";width:9px;height:9px;display:inline-block;border-radius:50%;background:#16a34a;box-shadow:0 0 0 4px #16a34a1a}
      .lt-hist-fade{animation:none!important;opacity:1!important;transform:none!important}
      @keyframes ltHistFade{from{opacity:1;transform:none}to{opacity:1;transform:none}}
      .lt-hist-empty{box-sizing:border-box;position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:9px;width:100%;max-width:none;min-height:245px;margin:0;padding:30px 22px;text-align:center;overflow:hidden;background:radial-gradient(circle at 50% 0%,#f0fdf4 0%,#fff 62%);border:1px solid #dbe5df;border-radius:18px;box-shadow:0 12px 28px #0f172a08}
      .lt-hist-empty:before{content:"";display:flex;align-items:center;justify-content:center;width:66px;height:66px;margin-bottom:3px;border-radius:20px;background:#dcfce7;color:#15803d;box-shadow:inset 0 0 0 1px #bbf7d0}
      .lt-hist-empty:after{content:"";position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,#16a34a,#86efac,#16a34a)}
      .lt-hist-empty b{display:block;margin:0;color:#0f172a;font-size:18px;font-weight:850;letter-spacing:.055em}
      .lt-hist-empty .lt-empty-icon{display:none}
      .lt-hist-empty .lt-empty-message{max-width:470px;color:#64748b;font-size:14px;line-height:1.65}
      .lt-hist-empty .lt-empty-date{display:inline-block;margin-top:3px;padding:5px 10px;color:#166534;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:999px;font-size:12px;font-weight:800}
      .lt-hist-table-wrap{overflow-x:auto;border:1px solid #e2e8f0;border-radius:13px;box-shadow:0 8px 24px #0f172a08}
      .lt-hist-table-wrap .lt-t{margin:0}
      .lt-hist-table-wrap .lt-t th{position:static!important;top:auto!important;z-index:auto!important;white-space:nowrap}
      .lt-hist-table-wrap .lt-t td{vertical-align:middle}
      .lt-hist-table-wrap .lt-t td:nth-child(1){font-weight:850;color:#166534;white-space:nowrap}
      .lt-hist-table-wrap .lt-t td:nth-child(3){font-weight:850;color:#0f172a;white-space:nowrap}
      .lt-hist-table-wrap .lt-t td:nth-child(5){font-variant-numeric:tabular-nums;font-weight:800;white-space:nowrap}
      .lt-hist-table-wrap .lt-t td:last-child{min-width:260px}
      .lt-hist-table-wrap .lt-t td:last-child .lt-btn{display:inline-flex;align-items:center;justify-content:center;margin:2px 2px 2px 0;padding:7px 10px;min-height:32px;border-radius:8px;font-size:11px;font-weight:800;text-decoration:none}
      .lt-hist-table-wrap .lt-t tr:hover td{background:#f8fafc}
      .lt-hist-table-wrap .lt-t td:last-child form{display:inline-block}
      @media(max-width:640px){.lt-hist-toolbar{padding:13px}.lt-hist-form{align-items:stretch}.lt-hist-date-field{min-width:100%}.lt-hist-form>.lt-btn{width:100%}.lt-hist-quick{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.lt-hist-quick .lt-btn{text-align:center}.lt-hist-showing{font-size:11px;padding:11px 12px}.lt-hist-empty{min-height:220px;padding:24px 15px}}
      @media (prefers-reduced-motion:reduce){.lt-hist-fade{animation:none}.lt-hist-form input[type=date]{transition:none}}
     </style>
     <h2 class="lt-hist-head">TICKET HISTORY</h2>
     <div class="lt-hist-toolbar">
      <form method="get" class="lt-hist-form" id="ltHistForm"><input type="hidden" name="tab" value="history">
       <div class="lt-hist-date-field">
        <label for="ltHistDate">Select a date to review</label>
        <input type="date" id="ltHistDate" name="history_date" value="<?= h($histDate) ?>" required>
       </div>
       <button class="lt-btn" id="ltHistBtn" type="submit">VIEW HISTORY</button>
      </form>
      <div class="lt-hist-quick" aria-label="Quick history filters">
       <a class="lt-btn g" href="<?= h($self) ?>?tab=history&history_date=<?= h($histToday->format('Y-m-d')) ?>">TODAY</a>
       <a class="lt-btn g" href="<?= h($self) ?>?tab=history&history_date=<?= h($histYest->format('Y-m-d')) ?>">YESTERDAY</a>
       <a class="lt-btn g" href="<?= h($self) ?>?tab=history&history_date=overall">OVERALL HISTORY</a>
      </div>
     </div>
     <script>
     (function(){
        var f = document.getElementById('ltHistForm'), b = document.getElementById('ltHistBtn');
        if (!f || !b) { return; }
        f.addEventListener('submit', function(){ b.classList.add('is-loading'); b.textContent = 'LOADING...'; });
        window.addEventListener('pageshow', function(){ b.classList.remove('is-loading'); b.textContent = 'VIEW HISTORY'; });
     })();
     </script>
     <div class="lt-hist-showing">SHOWING TICKETS FOR: <?= h(strtoupper($histLabel)) ?></div>
     <?php if ($histOverall): ?>
      <div class="ov-cards" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin:12px 0">
       <?php $overallTotal=0; foreach ($shown as $or) { $overallTotal += (int)($or['totals']['total'] ?? 0); } ?>
       <div style="background:#f2f6f1;border:1px solid #cfd9cc;border-radius:8px;padding:10px;text-align:center"><b style="display:block;font-size:22px"><?= count($shown) ?></b><span style="font-size:12px;text-transform:uppercase">Loading tickets</span></div>
       <div style="background:#f2f6f1;border:1px solid #cfd9cc;border-radius:8px;padding:10px;text-align:center"><b style="display:block;font-size:22px"><?= h(number_format($overallTotal)) ?> L</b><span style="font-size:12px;text-transform:uppercase">Overall total loaded</span></div>
      </div>
     <?php endif; ?>
     <?php if (!$shown): ?>
      <div class="lt-hist-empty lt-hist-fade" role="status" aria-live="polite">
       <span class="lt-empty-icon" aria-hidden="true"></span>
       <b>NO TICKETS FOUND</b>
       <div class="lt-empty-message">
        No loading tickets have been recorded for this date.
        <div class="lt-empty-date"><?= h($histLabel) ?></div>
       </div>
       <div class="lt-empty-message">Choose another date, or use <strong>Overall History</strong> to review all saved tickets.</div>
      </div>
     <?php else: ?>
     <div class="lt-hist-fade lt-hist-table-wrap"><table class="lt-t"><tr><th>Ticket</th><th>Date</th><th>Plate</th><th>Driver</th><th>Total (L)</th><th>Actions</th></tr>
     <?php foreach ($shown as $r): ?>
      <tr><td>#<?= h($r['no']) ?></td><td><?= h($r['date_label']) ?></td><td><?= h($r['plate']) ?></td><td><?= h($r['driver']) ?></td><td><?= h(number_format($r['totals']['total'])) ?></td>
       <td>
        <a class="lt-btn g"
           href="<?= h($self) ?>?view=ticket&no=<?= (int)$r['no'] ?>"
           target="_blank">VIEW</a>

        <a class="lt-btn"
           href="<?= h($self) ?>?view=ticket&no=<?= (int)$r['no'] ?>&print=1"
           target="_blank">PRINT</a>

        <a class="lt-btn g"
           href="<?= h($self) ?>?view=ticket&no=<?= (int)$r['no'] ?>&pdf=1"
           target="_blank">PDF</a>

        <a class="lt-btn"
           href="<?= h($self) ?>?view=dr&no=<?= (int)$r['no'] ?>">DR</a>

        <a class="lt-btn"
           href="<?= h($self) ?>?view=wc&no=<?= (int)$r['no'] ?>">WC</a>

        <?php if ($canManage): ?>
            <form method="post"
                  style="display:inline"
                  onsubmit="return confirm('Are you sure you want to DELETE Loading Ticket #<?= (int)$r['no'] ?>? This cannot be undone.');">

                <input type="hidden"
                       name="csrf"
                       value="<?= h($csrf) ?>">

                <input type="hidden"
                       name="action"
                       value="ticket_delete">

                <input type="hidden"
                       name="ticket_no"
                       value="<?= (int)$r['no'] ?>">
                <input type="hidden" name="history_date" value="<?= h($histDate) ?>">

                <button type="submit"
                        class="lt-btn r">
                    DELETE
                </button>

            </form>
        <?php endif; ?>
    </td></tr>
     <?php endforeach; ?></table></div>
     <?php endif; ?>

    <?php /* ---------------- TRUCKS ---------------- */ else:
        $trucks = lt_trucks_load(); $sq = lt_plate($_GET['q'] ?? '');
        $edit = (string)($_GET['edit'] ?? '');
        $show = (string)($_GET['show'] ?? ''); $isNew = !empty($_GET['new']);
        if (($edit !== '' || $isNew) && $canManage):
            $tr = $edit !== '' ? ($trucks[$edit] ?? null) : null;
            if ($edit !== '' && !$tr) { echo '<div class="lt-msg err">Truck not found.</div>'; }
            else { $tr = $tr ?: ['plate' => '', 'account' => '', 'hauler' => '', 'driver' => '', 'n' => 7, 'caps' => array_fill(1, 12, 0), 'status' => 'ACTIVE', 'seals' => '']; ?>
     <h3><?= $edit !== '' ? 'EDIT TRUCK' : 'ADD TRUCK' ?></h3>
     <form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="truck_save"><input type="hidden" name="orig" value="<?= h($edit) ?>">
      <div class="lt-grid">
       <div><label>Plate Number</label><input name="plate" value="<?= h($tr['plate']) ?>" required maxlength="15"></div>
       <div><label>Account Name</label><input name="account" value="<?= h($tr['account']) ?>" required></div>
       <div><label>Hauler Name</label><input name="hauler" value="<?= h($tr['hauler']) ?>" required></div>
       <div class="lt-driver-list" style="grid-column:1/-1"><label>Driver Name(s)</label><div id="ltDriverFields"><div class="lt-driver-row"><input name="driver[]" value="<?= h($tr['driver']) ?>" maxlength="80" placeholder="Driver name" required></div></div><button type="button" class="lt-btn g" id="ltAddDriver">+ ADD DRIVER</button><small style="display:block;color:#64748b;margin-top:5px">Add every driver who may use this plate number. Driver names can change while the truck plate stays the same. Select the actual driver when creating each loading ticket.</small></div>
       <div><label>Seals</label><input name="seals" value="<?= h($tr['seals']) ?>" inputmode="numeric" maxlength="6"></div>
       <div><label>Number of Compartments</label><select name="n" id="tn"><?php for ($i = 1; $i <= 12; $i++) { echo '<option' . ($i === (int)$tr['n'] ? ' selected' : '') . '>' . $i . '</option>'; } ?></select></div>
       <div><label>Status</label><select name="status"><option<?= $tr['status'] === 'ACTIVE' ? ' selected' : '' ?>>ACTIVE</option><option<?= $tr['status'] === 'INACTIVE' ? ' selected' : '' ?>>INACTIVE</option></select></div>
      </div><h4>Compartment capacities (liters)</h4><div class="lt-grid">
      <?php for ($i = 1; $i <= 12; $i++) { echo '<div><label>Compartment ' . $i . '</label><input type="number" min="0" max="100000" step="1" class="tc" data-i="' . $i . '" name="cap[' . $i . ']" value="' . ($tr['caps'][$i] > 0 ? (int)$tr['caps'][$i] : '') . '"></div>'; } ?>
      </div><p>Total volume: <b id="tsum">0</b> L</p>
      <button class="lt-btn" id="ltSaveBtn">SAVE</button> <a class="lt-btn g" href="<?= h($self) ?>?tab=trucks">CANCEL</a></form>
     <script>(function(){var list=document.getElementById('ltDriverFields'),add=document.getElementById('ltAddDriver');if(list&&add){add.addEventListener('click',function(){var row=document.createElement('div');row.className='lt-driver-row';row.style.cssText='display:flex;gap:8px;align-items:center;margin-top:8px;flex-wrap:wrap';var input=document.createElement('input');input.name='driver[]';input.maxLength=80;input.placeholder='Additional driver name (optional)';input.style.cssText='width:280px;max-width:100%;min-width:0;flex:0 1 280px';var rm=document.createElement('button');rm.type='button';rm.className='lt-btn r';rm.textContent='REMOVE';rm.addEventListener('click',function(){row.remove()});row.appendChild(input);row.appendChild(rm);list.appendChild(row);input.focus()})}var b=document.getElementById('ltSaveBtn');if(!b||!b.form){return;}var t=0;function reset(){clearTimeout(t);b.classList.remove('is-loading');b.disabled=false;b.textContent='SAVE';}b.form.addEventListener('submit',function(){setTimeout(function(){b.classList.add('is-loading');b.textContent='SAVING...';b.disabled=true;},0);t=setTimeout(reset,15000);});window.addEventListener('pageshow',reset);})();</script>
     <script>(function(){var n=document.getElementById('tn'),c=document.querySelectorAll('.tc');function u(){var s=0,k=parseInt(n.value,10);c.forEach(function(e){var on=parseInt(e.getAttribute('data-i'),10)<=k;e.disabled=!on;if(on){s+=parseInt(e.value,10)||0;}});document.getElementById('tsum').textContent=s.toLocaleString('en-US');}n.addEventListener('change',u);c.forEach(function(e){e.addEventListener('input',u);});u();})();</script>
     <?php } elseif ($show !== '' && isset($trucks[$show])): $tr = $trucks[$show]; ?>
     <div class="lt-truck-heading">
      <span class="lt-truck-avatar" aria-hidden="true"><svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v10H3z"/><path d="M14 10h4l3 3v4h-7z"/><circle cx="7.5" cy="18" r="1.8"/><circle cx="17.5" cy="18" r="1.8"/></svg></span>
      <div><h3>TRUCK <?= h($tr['plate']) ?></h3><p class="lt-truck-subtitle">Vehicle profile and loading activity</p></div>
     </div>
     <?php if ($canManage): ?><form method="post" style="display:inline-block;margin:0 0 12px" onsubmit="return confirm('Are you sure? <?= $tkRows ? 'This truck has history and will be set to INACTIVE instead of deleting history.' : 'The truck will be permanently removed.' ?>');"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="truck_delete"><input type="hidden" name="truck_key" value="<?= h($tr['key']) ?>"><button class="lt-btn r">DELETE / DEACTIVATE TRUCK</button></form><?php endif; ?>
     <div class="lt-truck-facts">
      <div class="lt-truck-fact"><span>Account</span><b><?= h($tr['account']) ?></b></div>
      <div class="lt-truck-fact"><span>Hauler</span><b><?= h($tr['hauler']) ?></b></div>
      <div class="lt-truck-fact"><span>Driver</span><b><?= h($tr['driver']) ?></b></div>
      <div class="lt-truck-fact"><span>Seal Count</span><b><?= h($tr['seals'] !== '' ? $tr['seals'] : '-') ?></b></div>
      <div class="lt-truck-fact"><span>Truck Status</span><b><span class="lt-status-pill" style="<?= $tr['status'] === 'ACTIVE' ? 'background:#dcfce7;color:#166534' : 'background:#fee2e2;color:#991b1b' ?>"><?= h($tr['status']) ?></span></b></div>
      <div class="lt-truck-fact"><span>Compartments</span><b><?= (int)$tr['n'] ?></b></div>
     </div>
     <table class="lt-t"><tr><th>Compartment</th><?php foreach (lt_active($tr) as $i => $c) { echo '<td>' . $i . '</td>'; } ?></tr>
     <tr><th>Capacity (L)</th><?php foreach (lt_active($tr) as $c) { echo '<td>' . h(number_format($c)) . '</td>'; } ?></tr></table>
     <p>Total volume: <b><?= h(number_format(array_sum(lt_active($tr)))) ?> L</b></p>
     <?php
        /* ===== OVERALL VIEW / SUMMARY: built only from the real saved tickets of THIS truck (plate + driver) ===== */
        $tkPlate = lt_plate($tr['plate']); $tkDriver = lt_text($tr['driver'], 80); $tkRows = [];
        $sumP = ['R95' => 0, 'R91' => 0, 'ADO' => 0]; $sumAll = 0;
        foreach (lt_tickets_load() as $tx) {
            if (lt_plate($tx['plate'] ?? '') !== $tkPlate || lt_text($tx['driver'] ?? '', 80) !== $tkDriver) { continue; }
            $tkRows[] = $tx;
            foreach (['R95', 'R91', 'ADO'] as $pc) { $sumP[$pc] += (int)($tx['totals'][$pc] ?? 0); }
            $sumAll += (int)($tx['totals']['total'] ?? 0);
        }
        usort($tkRows, function ($a, $b) { return strcmp((string)($b['created_at'] ?? $b['date'] ?? ''), (string)($a['created_at'] ?? $a['date'] ?? '')); });
        $tkFirst = $tkRows ? (string)($tkRows[count($tkRows) - 1]['date'] ?? '') : ''; $tkLast = $tkRows ? (string)($tkRows[0]['date'] ?? '') : '';
        $pName = ['R95' => 'R95', 'R91' => 'R91', 'ADO' => 'Biodiesel'];
     ?>
     <style>.ov-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin:12px 0}.ov-cards div{background:#f2f6f1;border:1px solid #cfd9cc;border-radius:8px;padding:10px;text-align:center}.ov-cards b{display:block;font-size:22px;color:#143d24}.ov-cards span{font-size:12px;color:#555;text-transform:uppercase;letter-spacing:.05em}</style>
     <h3 style="margin-top:20px">OVERALL VIEW / SUMMARY</h3>
     <div class="ov-cards">
      <div><b><?= count($tkRows) ?></b><span>Loading tickets</span></div>
      <div><b><?= h(number_format($sumAll)) ?> L</b><span>Total quantity loaded</span></div>
      <?php foreach ($sumP as $pc => $pv) { echo '<div><b>' . h(number_format($pv)) . ' L</b><span>' . h($pName[$pc]) . '</span></div>'; } ?>
     </div>
     <div class="lt-history-title"><h4>Loading Ticket History</h4><span class="lt-truck-subtitle">Latest activity and saved loading records</span></div>
     <div id="ovWrap" style="overflow-x:auto"><table class="lt-t" id="ovTable"><tr><th>Ticket No.</th><th>Date</th><th>Time</th><th>Products loaded</th><th>Total (L)</th><th>Seals</th><th>Authority</th><th>Status</th><th>Actions</th></tr>
     <?php foreach ($tkRows as $tx) {
        $parts = []; foreach (['R95', 'R91', 'ADO'] as $pc) { $pv = (int)($tx['totals'][$pc] ?? 0); if ($pv > 0) { $parts[] = $pName[$pc] . ' ' . number_format($pv) . ' L'; } }
        $tm = ''; $ca = (string)($tx['created_at'] ?? ''); if (strlen($ca) > 10) { try { $tm = (new DateTime($ca, new DateTimeZone(LT_TZ)))->format('h:i A'); } catch (Throwable $e) { $tm = ''; } }
        $sl = trim((string)($tx['seals_qty'] ?? '')); if ($sl !== '' && (($tx['seals_start'] ?? '') !== '' || ($tx['seals_end'] ?? '') !== '')) { $sl .= ' (' . ($tx['seals_start'] ?? '') . ' - ' . ($tx['seals_end'] ?? '') . ')'; }
     ?>
      <tr data-no="<?= (int)$tx['no'] ?>"><td>#<?= (int)$tx['no'] ?></td><td><?= h($tx['date'] ?? '') ?></td><td><?= h($tm) ?></td><td><?= h(implode(' · ', $parts)) ?></td><td><?= h(number_format((int)($tx['totals']['total'] ?? 0))) ?></td><td><?= h($sl !== '' ? $sl : '-') ?></td><td><?= h((string)($tx['authority_control_no'] ?? $tx['authority'] ?? '') ?: '-') ?></td><td><?= h(strtoupper((string)($tx['status'] ?? 'COMPLETED'))) ?></td>
       <td class="lt-actions"><a class="lt-btn g" target="_blank" href="<?= h($self) ?>?view=ticket&amp;no=<?= (int)$tx['no'] ?>">VIEW</a>
       <?php if ($canManage): ?><form method="post" style="display:inline-block;margin:0" onsubmit="return confirm('Are you sure you want to delete this record? Loading Ticket #<?= (int)$tx['no'] ?> will be removed and its tank deduction restored.');"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="ticket_delete"><input type="hidden" name="ticket_no" value="<?= (int)$tx['no'] ?>"><input type="hidden" name="return_truck" value="<?= h($tr['key']) ?>"><button class="lt-btn r">DELETE</button></form><?php endif; ?></td></tr>
     <?php } if (!$tkRows) { echo '<tr><td colspan="9" class="lt-empty">No loading tickets recorded for this truck yet.</td></tr>'; } ?></table></div>
     <p style="margin-top:14px"><a class="lt-btn g" href="<?= h($self) ?>?tab=trucks">BACK</a>
     </p>
     <?php else: ?>
     <div class="lt-row"><form method="get" class="lt-search-form" id="ltSearchForm" role="search"><input type="hidden" name="tab" value="trucks">
      <label class="lt-search"><svg class="lt-search-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21"/></svg>
       <input name="q" id="ltSearchQ" type="search" placeholder="Search Plate, Driver or Hauler" aria-label="Search Plate, Driver or Hauler" value="<?= h($sq) ?>" maxlength="100" autocomplete="off" autocapitalize="characters" spellcheck="false"></label>
      <button class="lt-btn" id="ltSearchGo">SEARCH</button>
      <button type="button" class="lt-btn g" id="ltClear" data-active="<?= $sq !== '' ? '1' : '0' ?>" data-href="<?= h($self) ?>?tab=trucks"<?= $sq === '' ? ' hidden' : '' ?>>&times; CLEAR</button></form>
      <?php if ($canManage) { echo '<a class="lt-btn" href="' . h($self) . '?tab=trucks&new=1">ADD TRUCK</a>'; } ?></div><br>
     <div id="ltResults" class="lt-results<?= $sq !== '' ? ' lt-rise' : '' ?>" style="overflow-x:auto"><table class="lt-t"><tr><th>#</th><th>Plate Number</th><th>Account</th><th>Hauler</th><th>Driver</th><th>Compartments</th><th>Seals</th><th class="lt-total-volume">Total Volume</th><th>Status</th><th>Actions</th></tr>
     <?php $cnt = 0; foreach ($trucks as $tr) {
         if ($sq !== '') {
    $q = trim($sq);

    $plate  = (string)($tr['plate'] ?? '');
    $hauler = (string)($tr['hauler'] ?? '');
    $driver = (string)($tr['driver'] ?? '');

    $plateCompact = str_replace(' ', '', $plate);
    $qCompact      = str_replace(' ', '', $q);

    $found =
        stripos($plate, $q) !== false ||
        stripos($plateCompact, $qCompact) !== false ||
        stripos($hauler, $q) !== false ||
        stripos($driver, $q) !== false;

    if (!$found) {
        continue;
    }
} $cnt++; ?>
      <tr><td>#<?= h($cnt) ?></td><td><?= h($tr['plate']) ?></td><td><?= h($tr['account']) ?></td><td><?= h($tr['hauler']) ?></td><td><?= h($tr['driver']) ?></td><td><?= h($tr['n']) ?></td><td><?= h(trim((string)($tr['seals'] ?? '')) !== '' ? $tr['seals'] : '-') ?></td>
       <td class="lt-total-volume"><?= h(number_format(array_sum(lt_active($tr)), 0, '.', ',') . ' L') ?></td><td><?= h($tr['status']) ?></td>
       <td class="lt-actions">
        <a class="lt-btn g"
   href="<?= h($self) ?>?tab=trucks&show=<?= urlencode($tr['key']) ?>">
    VIEW
</a>
       <?php if ($canManage): ?>
        <a class="lt-btn"
   href="<?= h($self) ?>?tab=trucks&edit=<?= urlencode($tr['key']) ?>">
    EDIT
</a>
        <form method="post" style="display:inline-block;margin:0;" onsubmit="return confirm('Are you sure you want to delete this truck?');">
         <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="truck_delete"><input type="hidden"
       name="truck_key"
       value="<?= h($tr['key']) ?>">
         <button class="lt-btn r">DELETE</button></form>
       <?php endif; ?></td></tr>
     <?php } if ($cnt === 0) { echo '<tr><td colspan="10" class="lt-empty"><span role="status">NO TRUCK FOUND</span></td></tr>'; } ?></table></div>
<script>
(function () {
    var f = document.getElementById('ltSearchForm'); if (!f) { return; }
    var i = document.getElementById('ltSearchQ'), go = document.getElementById('ltSearchGo'), cl = document.getElementById('ltClear'), r = document.getElementById('ltResults');
    var active = cl.getAttribute('data-active') === '1', label = go.textContent, tm = 0;
    function ss(k, v) { try { if (v === null) { sessionStorage.removeItem(k); } else { sessionStorage.setItem(k, v); } } catch (e) {} }
    function sg(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } }
    function sync() {                                   /* CLEAR is visible while a search term exists */
        var has = i.value.trim() !== '';
        if ((has || active) && cl.hidden) { cl.hidden = false; cl.classList.remove('lt-pop'); void cl.offsetWidth; cl.classList.add('lt-pop'); }
        else if (!has && !active) { cl.hidden = true; }
    }
    function reset() { clearTimeout(tm); go.classList.remove('is-loading'); go.disabled = false; go.textContent = label; }
    i.addEventListener('input', sync);
    f.addEventListener('submit', function () {          /* normal GET submit (Enter or SEARCH) is untouched; only the button state changes */
        ss('lt_anim', '1');
        setTimeout(function () { go.classList.add('is-loading'); go.textContent = 'SEARCHING...'; go.disabled = true; }, 0);
        tm = setTimeout(reset, 15000);                  /* safety: never stay stuck */
    });
    cl.addEventListener('click', function () {
        i.value = '';
        if (active) {                                   /* restore the full truck list */
            ss('lt_anim', '1'); if (r) { r.classList.add('lt-out'); }
            setTimeout(function () { window.location.href = cl.getAttribute('data-href'); }, 120);
        } else { sync(); i.focus(); }
    });
    window.addEventListener('pageshow', function () { reset(); if (r) { r.classList.remove('lt-out'); } });
    if (sg('lt_anim') === '1') { ss('lt_anim', null); if (r && !r.classList.contains('lt-rise')) { r.classList.add('lt-rise'); } }
})();
</script>
     <?php endif; ?>
    <?php endif; ?>
    </div></div>
    <?php
    if (LT_FOOTER_FILE !== '' && is_file(LT_FOOTER_FILE)) { include LT_FOOTER_FILE; }
    else { echo '</body></html>'; }