<?php
/* Migrated from authority_lib.php - original logic kept as-is (exit/session/paths adapted for Laravel). */
/* =========================================================================
   AUTHORITY TO WITHDRAW - shared storage + validation (text-file storage, same pattern as the rest of the app)
     data/authority_requests.json   : all requests (kept forever - approved / declined are never deleted)
     data/authority_uploads/        : supporting documents (random file names; blocked from the web by data/.htaccess,
                                      served ONLY through authority_file.php after a permission check)
   Existing modules are not touched by this file.
   ========================================================================= */
require_once __DIR__ . '/common_lib.php';


const AUTH_TZ           = 'Asia/Manila';
const AUTH_FILE         = APP_DATA . '/authority_requests.json';
const AUTH_LOCK         = APP_DATA . '/.lock_authority';
const AUTH_UPLOAD_DIR   = APP_DATA . '/authority_uploads';
const AUTH_MAX_FILE     = 5242880;   /* 5 MB per file */
const AUTH_MAX_FILES    = 5;
const AUTH_MAX_ROWS     = 12;        /* product rows */
const AUTH_MAX_REMARKS  = 20;        /* COT# / remarks lines */
/* Authority products (the ONLY three). Key = existing Loading Ticket product code; the ticket codes R95 / R91 / ADO are unchanged. */
const AUTH_PRODUCTS = [
    
'R95' => ['name' => 'Premium R95', 'label' => 'Premium R95', 'full' => 'PREMIUM R95'],
'R91' => ['name' => 'Unleaded R91', 'label' => 'Unleaded R91', 'full' => 'UNLEADED R91'],
    'ADO' => ['name' => 'Diesel',      'label' => 'BioDiesel',  'full' => 'DIESEL'],
];
const AUTH_MAX_COMPS = 12;           /* same maximum as Truck Management */
const AUTH_MAX_COMPANIES = 5;        /* companies (tabs) allowed in one Authority request */
const AUTH_MAX_CAP   = 100000;       /* sanity limit for a manually typed compartment capacity */
const AUTH_ISSUED_BY_NAME  = '';     /* optional printed name under "Issued by" on the document */
const AUTH_STATUSES     = ['Pending Review', 'Approved', 'Declined'];

/* NOTE: the PHP default timezone is NOT changed (existing pages rely on it); Authority code uses explicit Asia/Manila helpers. */
function auth_now(): string { return (new DateTime('now', new DateTimeZone(AUTH_TZ)))->format('c'); }
function auth_today(): string { return (new DateTime('now', new DateTimeZone(AUTH_TZ)))->format('Y-m-d'); }

/* ---------- storage ---------- */
function auth_locked(callable $fn) { return $fn(); }
/* Laravel migration: rows whose data_json lacks id/status/created_at get them from the table columns (request_id, status, request_date). */
function auth_load(): array { $o=[]; foreach(pafuel_db()->query("SELECT request_id,status,request_date,data_json FROM authority_requests ORDER BY id") as $r){$x=json_decode((string)$r['data_json'],true);if(!is_array($x)||(isset($x['items'])&&is_array($x['items'])))continue;$x += array_filter(['id'=>$r['request_id'],'status'=>$r['status'],'created_at'=>$r['request_date']], fn($v)=>$v!==null&&$v!=='');$o[]=$x;} return $o; }
function auth_sql_datetime($value): ?string {
    $value = trim((string)$value);
    if ($value === '') { return null; }
    try { return (new DateTime($value))->setTimezone(new DateTimeZone(AUTH_TZ))->format('Y-m-d H:i:s'); }
    catch (Throwable $e) { return null; }
}
function auth_save(array $items): void { $db=pafuel_db();$db->beginTransaction();try{$db->exec('DELETE FROM authority_requests');$st=$db->prepare("INSERT INTO authority_requests(request_id,status,request_date,data_json,source_hash) VALUES(?,?,?,?,?)");foreach($items as $it){$j=json_encode($it,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);$st->execute([$it['id']??null,$it['status']??null,auth_sql_datetime($it['created_at']??($it['date']??null)),$j,hash('sha256',$j)]);} $db->commit();}catch(Throwable $e){ if ($e instanceof \PfExit) { throw $e; }if($db->inTransaction())$db->rollBack();throw $e;}}
function auth_find(array $items, string $id): ?array {
    foreach ($items as $it) { if (($it['id'] ?? '') === $id) { return $it; } }
    return null;
}
function auth_pending_count(): int {
    $n = 0;
    foreach (auth_load() as $it) { if (($it['status'] ?? '') === 'Pending Review') { $n++; } }
    return $n;
}
/* Unique sequential control number per year: 2026-001, 2026-002 ... (same style as the existing "2026-062"). Call inside auth_locked(). */
function auth_next_control(array $items, ?string $year = null): string {
    $year = $year ?: substr(auth_today(), 0, 4); $max = 0;
    foreach ($items as $it) {
        if (preg_match('/^' . preg_quote($year, '/') . '-(\d+)$/', (string)($it['control_no'] ?? ''), $m)) { $max = max($max, (int)$m[1]); }
    }
    return $year . '-' . str_pad((string)($max + 1), 3, '0', STR_PAD_LEFT);
}
function auth_status_class(?string $s): string { return $s === 'Approved' ? 'ok' : ($s === 'Declined' ? 'err' : 'pend'); }
function auth_fmt_dt(?string $iso): string {
    if (!$iso) { return ''; }
    try { return (new DateTime($iso))->setTimezone(new DateTimeZone(AUTH_TZ))->format('M d, Y h:i A'); } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } return ''; }
}
function auth_fmt_liters($n): string { return number_format((float)$n, 0, '.', ','); }

/* ---------- validation of the staff form (server-side; JS is only a convenience) ---------- */
function auth_parse_int(string $v): ?int {
    $v = str_replace([',', ' '], '', trim($v));
    if ($v === '') { return null; }
    if (!preg_match('/^\d{1,9}$/', $v)) { return -1; }
    return (int)$v;
}
/* ---------- Loading Ticket library bridge ----------
   loading_ticket.php is a page, so it is loaded with LT_LIB_ONLY: it then defines its functions (trucks, ticket build/save, tank planner
   includes) and returns before booting the page. Nothing is rendered and no ticket logic is duplicated. */
function auth_lt(): void {
    if (function_exists('lt_trucks_load')) { return; }
    if (!defined('LT_LIB_ONLY')) { define('LT_LIB_ONLY', true); }
    require_once __DIR__ . '/loading_ticket_lib.php';
}
/* Registered trucks for a plate (one row per driver). Returns [matches, sawInactive].
   A NOV (SUSPENDED / BANNED) only stops the LOADING TICKET, not the Authority to Withdraw: staff can still create it for such a truck.
   Only a truck set INACTIVE in Truck Management is refused here. */
function auth_trucks_for_plate(string $plate): array {
    auth_lt();
    $act = []; $inactive = false;
    foreach (lt_trucks_by_plate(lt_trucks_load(), $plate) as $t) {
        if (in_array($t['status'], ['ACTIVE', 'SUSPENDED', 'BANNED'], true)) { $act[] = $t; } else { $inactive = true; }
    }
    return [$act, $inactive];
}
function auth_registered_plates(): array {
    auth_lt(); $o = [];
    foreach (lt_trucks_load() as $t) { if (in_array($t['status'], ['ACTIVE', 'SUSPENDED', 'BANNED'], true)) { $o[lt_plate($t['plate'])] = true; } }
    $k = array_keys($o); sort($k); return $k;
}
function auth_code_from_name(string $n): ?string {
    $n = strtoupper($n);
    if (strpos($n, 'PREMIUM') !== false || strpos($n, 'R95') !== false) { return 'R95'; }
    if (strpos($n, 'REGULAR') !== false || strpos($n, 'R91') !== false || strpos($n, 'UNLEADED') !== false) { return 'R91'; }
    if (strpos($n, 'DIESEL') !== false || strpos($n, 'ADO') !== false) { return 'ADO'; }
    return null;
}
/* Requested litres per product code from a stored request (also understands requests saved before compartment allocation existed). */
function auth_req_volumes(array $req): array {
    $v = ['R95' => 0, 'R91' => 0, 'ADO' => 0];
    foreach (($req['products'] ?? []) as $p) {
        $c = $p['code'] ?? auth_code_from_name((string)($p['product'] ?? ''));
        if ($c !== null && isset($v[$c])) { $v[$c] += (int)$p['volume']; }
    }
    return $v;
}

/* ---------- EXACT ALLOCATION (server is the authority; the browser only previews the same rule) ----------
   $reqVol : ['R95'=>int,'R91'=>int,'ADO'=>int]   requested litres per product
   $caps   : [compartmentNo => physical capacity]
   $prod   : [compartmentNo => 'R95'|'R91'|'ADO'|'X'|'']
   Rule: for each product, compartments are filled in compartment order; each takes min(capacity, litres still to allocate).
   So allocated volume per product == requested volume, and the last compartment of a product is partially filled when needed.
   Returns [compartments list, errors list]. compartment = number, capacity, product, product_label, allocated_volume. */
function auth_allocate(array $reqVol, array $caps, array $prod): array {
    $err = []; $comps = []; $remainingTotal = 0;
    foreach (AUTH_PRODUCTS as $code => $_info) { $remainingTotal += max(0, (int)($reqVol[$code] ?? 0)); }
    ksort($caps);
    /* Product dropdowns control which product receives the calculated litres.
       Keep the Authority grand total fixed, but do not force a selected product
       with a zero original line-item quantity back to No Load. */
    foreach ($caps as $n => $cap) {
        $n = (int)$n; $cap = (int)$cap; $p = strtoupper(trim((string)($prod[$n] ?? 'X')));
        if ($cap < 1) { $err[] = 'Compartment ' . $n . ' must have a capacity greater than 0.'; continue; }
        if ($p === '' || $p === 'X') { $p = 'X'; }
        elseif (!isset(AUTH_PRODUCTS[$p])) { $err[] = 'Compartment ' . $n . ' has an invalid product.'; $p = 'X'; }
        $alloc = 0;
        if ($p !== 'X' && $remainingTotal > 0) { $alloc = min($cap, $remainingTotal); $remainingTotal -= $alloc; }
        $comps[$n] = ['number'=>$n,'capacity'=>$cap,'product'=>$p,'product_label'=>$p === 'X' ? 'NO LOAD' : AUTH_PRODUCTS[$p]['label'],'allocated_volume'=>$alloc];
    }
    /* If there is still approved volume, automatically assign No Load compartments
       to the remaining amount, without overriding explicit non-X product selections. */
    foreach ($comps as $n => &$c) {
        if ($remainingTotal <= 0) break;
        if ($c['product'] === 'X') {
            $alloc = min((int)$c['capacity'], $remainingTotal);
            if ($alloc > 0) {
                $c['product'] = 'R95';
                $c['product_label'] = AUTH_PRODUCTS['R95']['label'];
                $c['allocated_volume'] = $alloc;
                $remainingTotal -= $alloc;
            }
        }
    }
    unset($c);
    if ($remainingTotal > 0) $err[] = 'The selected compartments are short by ' . auth_fmt_liters($remainingTotal) . ' L for the Authority total.';
    $sumA = 0; foreach ($comps as $c) $sumA += (int)$c['allocated_volume'];
    $sumR = 0; foreach ($reqVol as $v) $sumR += max(0, (int)$v);
    if (!$err && $sumA !== $sumR) $err[] = 'Total allocated volume (' . auth_fmt_liters($sumA) . ' L) must equal the Authority total (' . auth_fmt_liters($sumR) . ' L).';
    ksort($comps);
    return [array_values($comps), $err];
}


/* ---------- PER-PRODUCT ALLOCATION (Operator, Loading Ticket) ----------
   Each compartment loads the product the Operator selected, taking min(capacity, litres of THAT product still to allocate), in compartment order.
   The ticket therefore loads exactly the requested litres of every product. A compartment set to a product that is not (or no longer) needed,
   or a product that is short of compartment capacity, is reported. Same shape as auth_allocate(): [compartments list, errors list]. */
function auth_allocate_by_product_partial(array $reqVol, array $caps, array $prod): array {
    $err = []; $comps = []; $remain = [];
    foreach (AUTH_PRODUCTS as $code => $_i) { $remain[$code] = max(0, (int)($reqVol[$code] ?? 0)); }
    ksort($caps);
    foreach ($caps as $n => $cap) {
        $n = (int)$n; $cap = (int)$cap; $p = strtoupper(trim((string)($prod[$n] ?? 'X')));
        if ($cap < 1) { $err[] = 'Compartment ' . $n . ' must have a capacity greater than 0.'; continue; }
        if ($p === '') { $p = 'X'; }
        $alloc = 0;
        if ($p !== 'X') {
            if (!isset(AUTH_PRODUCTS[$p])) { $err[] = 'Compartment ' . $n . ' has an invalid product.'; $p = 'X'; }
            else {
                $alloc = min($cap, $remain[$p]); $remain[$p] -= $alloc;
                if ($alloc < 1) { $err[] = 'Compartment ' . $n . ' is set to ' . AUTH_PRODUCTS[$p]['name'] . ' but no more ' . AUTH_PRODUCTS[$p]['name'] . ' is requested. Set it to No Load.'; }
            }
        }
        $comps[$n] = ['number' => $n, 'capacity' => $cap, 'product' => $p, 'product_label' => $p === 'X' ? 'NO LOAD' : AUTH_PRODUCTS[$p]['label'], 'allocated_volume' => $alloc];
    }
    foreach (AUTH_PRODUCTS as $code => $info) {
        if ($remain[$code] > 0) { $err[] = $info['name'] . ' is short by ' . auth_fmt_liters($remain[$code]) . ' L: assign more compartments to it.'; }
    }
    ksort($comps);
    return [array_values($comps), $err];
}

/* =========================================================================
   WHOLE-COMPARTMENT FIT
   A truck is loaded in whole compartments: every compartment is completely full with ONE product for ONE company.
   So (1) the total requested must equal the truck capacity, and (2) every product volume of every company must be the sum of whole
   compartments, with every compartment used exactly once. The same rule is checked in the Authority form (browser + server) and by the
   AUTO-ALLOCATE button / ticket check on the Loading Ticket.
   ========================================================================= */

/* Ordered volume groups of a stored request: one entry per product per company (product order first, then company order).
   Older requests without a companies list are treated as one company. [['p'=>code,'c'=>companyIndex,'v'=>litres], ...] */
function auth_req_groups(array $req): array {
    $cos = !empty($req['companies']) ? array_values((array)$req['companies']) : [$req];
    $out = [];
    foreach (AUTH_PRODUCTS as $code => $_i) {
        foreach ($cos as $ci => $co) {
            foreach ((array)($co['products'] ?? []) as $p) {
                $c = $p['code'] ?? auth_code_from_name((string)($p['product'] ?? ''));
                if ($c === $code && (int)($p['volume'] ?? 0) > 0) { $out[] = ['p' => $code, 'c' => (int)$ci, 'v' => (int)$p['volume']]; }
            }
        }
    }
    return $out;
}
/* Assign EVERY compartment to exactly one group so that each group's litres equal the sum of the capacities of its compartments.
   $caps = [compartmentNo => capacity]; $groups = [groupKey => litres] in preference order (earlier groups get the earliest compartments possible).
   Returns [compartmentNo => groupKey], or null when no exact fit exists. Deterministic; failed states are remembered so it stays fast. */
function auth_fit_compartments(array $caps, array $groups): ?array {
    ksort($caps);
    $nums = array_keys($caps); $cv = array_values(array_map('intval', $caps)); $n = count($nums);
    $keys = array_keys($groups); $rem = array_values(array_map('intval', $groups)); $g = count($keys);
    if ($n === 0 || $g === 0 || array_sum($cv) !== array_sum($rem)) { return null; }
    $assign = array_fill(0, $n, -1); $failed = []; $nodes = 0;
    $solve = function (int $i) use (&$solve, &$rem, &$assign, &$failed, &$nodes, $cv, $n, $g): bool {
        if ($i === $n) { return true; }
        if (++$nodes > 400000) { return false; }
        $sig = $i . ':' . implode(',', $rem);
        if (isset($failed[$sig])) { return false; }
        for ($k = 0; $k < $g; $k++) {
            if ($rem[$k] < $cv[$i]) { continue; }
            $rem[$k] -= $cv[$i]; $assign[$i] = $k;
            if ($solve($i + 1)) { return true; }
            $rem[$k] += $cv[$i];
        }
        $failed[$sig] = true; return false;
    };
    if (!$solve(0)) { return null; }
    $out = []; foreach ($nums as $i => $num) { $out[$num] = $keys[$assign[$i]]; }
    return $out;
}
/* Can $v litres be made from some whole compartments of $caps? */
function auth_subset_ok(array $caps, int $v): bool {
    $reach = [0 => true];
    foreach ($caps as $c) {
        $c = (int)$c; $add = [];
        foreach ($reach as $x => $_) { if ($x + $c <= $v) { $add[$x + $c] = true; } }
        foreach ($add as $x => $_) { $reach[$x] = true; }
    }
    return isset($reach[$v]);
}
function auth_fmt_caps(array $caps): string {
    ksort($caps); $o = [];
    foreach ($caps as $n => $c) { $o[] = '#' . $n . ' ' . auth_fmt_liters($c) . ' L'; }
    return implode(', ', $o);
}
/* Whole-compartment check of the Authority volumes against a truck. $companies = validated companies (products with code + volume).
   Returns [plan|null, error|null]; plan = [compartmentNo => ['c'=>companyIndex,'p'=>productCode]]. */
function auth_fit_check(array $companies, array $caps): array {
    ksort($caps); $caps = array_map('intval', $caps);
    $companies = array_values($companies); $multi = count($companies) > 1;
    $groups = []; $meta = []; $total = 0;
    foreach (AUTH_PRODUCTS as $code => $info) {
        foreach ($companies as $ci => $co) {
            foreach ((array)($co['products'] ?? []) as $p) {
                if (($p['code'] ?? '') !== $code || (int)($p['volume'] ?? 0) < 1) { continue; }
                $key = $code . '|' . $ci; $groups[$key] = (int)$p['volume']; $total += (int)$p['volume'];
                $meta[$key] = ['p' => $code, 'c' => $ci, 'name' => $info['name'] . ($multi ? ' (Company ' . ($ci + 1) . ')' : '')];
            }
        }
    }
    $sum = (int)array_sum($caps);
    $tail = ' Every compartment must be completely full with one product' . ($multi ? ' for one company' : '')
          . ' (it cannot be left empty, partly filled' . ($multi ? ' or shared between companies' : '') . '), so each volume must be a sum of whole compartments.'
          . ' Truck compartments: ' . auth_fmt_caps($caps) . '.';
    if ($total !== $sum) { return [null, 'The total requested (' . auth_fmt_liters($total) . ' L) must equal the truck capacity (' . auth_fmt_liters($sum) . ' L).']; }
    $bad = [];
    foreach ($groups as $key => $v) { if (!auth_subset_ok($caps, $v)) { $bad[] = $meta[$key]['name'] . ' ' . auth_fmt_liters($v) . ' L'; } }
    if ($bad) { return [null, 'These volumes cannot be loaded into the truck compartments: ' . implode('; ', $bad) . '.' . $tail]; }
    $fit = auth_fit_compartments($caps, $groups);
    if ($fit === null) { return [null, 'These volumes cannot all be loaded together in this truck.' . $tail]; }
    $plan = []; foreach ($fit as $n => $key) { $plan[$n] = ['c' => $meta[$key]['c'], 'p' => $meta[$key]['p']]; }
    return [$plan, null];
}
/* Operator allocation on the Loading Ticket for an Authority that follows the whole-compartment rule (full_load):
   every compartment loads its chosen product COMPLETELY; the compartments chosen for a product must add up to exactly the litres requested
   (no partial fill, no No Load) and, with several companies, they must be divisible between the companies without sharing a compartment.
   Same shape as the older allocators: [compartments list, errors list]. Requests created before this rule keep the older partial allocator. */
function auth_allocate_by_product(array $reqVol, array $caps, array $prod, array $companies = [], bool $requireFull = false): array {
    if (!$requireFull) { return auth_allocate_by_product_partial($reqVol, $caps, $prod); }
    $err = []; $comps = []; $load = []; $byProd = [];
    foreach (AUTH_PRODUCTS as $code => $_i) { $load[$code] = 0; $byProd[$code] = []; }
    ksort($caps);
    foreach ($caps as $n => $cap) {
        $n = (int)$n; $cap = (int)$cap; $p = strtoupper(trim((string)($prod[$n] ?? 'X')));
        if ($cap < 1) { $err[] = 'Compartment ' . $n . ' must have a capacity greater than 0.'; continue; }
        if ($p === '') { $p = 'X'; }
        $alloc = 0;
        if ($p === 'X') { $err[] = 'Compartment ' . $n . ' is set to No Load. Every compartment must be loaded.'; }
        elseif (!isset(AUTH_PRODUCTS[$p])) { $err[] = 'Compartment ' . $n . ' has an invalid product.'; $p = 'X'; }
        else { $alloc = $cap; $load[$p] += $cap; $byProd[$p][$n] = $cap; }
        $comps[$n] = ['number' => $n, 'capacity' => $cap, 'product' => $p, 'product_label' => $p === 'X' ? 'NO LOAD' : AUTH_PRODUCTS[$p]['label'], 'allocated_volume' => $alloc];
    }
    foreach (AUTH_PRODUCTS as $code => $info) {
        $want = max(0, (int)($reqVol[$code] ?? 0));
        if ($load[$code] < $want) { $err[] = $info['name'] . ': the compartments selected hold ' . auth_fmt_liters($load[$code]) . ' L but ' . auth_fmt_liters($want) . ' L is requested (short by ' . auth_fmt_liters($want - $load[$code]) . ' L).'; }
        elseif ($load[$code] > $want) { $err[] = $info['name'] . ': the compartments selected hold ' . auth_fmt_liters($load[$code]) . ' L but only ' . auth_fmt_liters($want) . ' L is requested (over by ' . auth_fmt_liters($load[$code] - $want) . ' L).'; }
    }
    if (!$err && count($companies) > 1) {      /* one compartment is never shared between two companies */
        foreach (AUTH_PRODUCTS as $code => $info) {
            if (!$byProd[$code]) { continue; }
            $grp = [];
            foreach (array_values($companies) as $ci => $co) {
                foreach ((array)($co['products'] ?? []) as $pr) {
                    $c = $pr['code'] ?? auth_code_from_name((string)($pr['product'] ?? ''));
                    if ($c === $code && (int)$pr['volume'] > 0) { $grp[$ci] = (int)$pr['volume']; }
                }
            }
            if ($grp && auth_fit_compartments($byProd[$code], $grp) === null) {
                $err[] = $info['name'] . ': the compartments selected cannot be divided between the companies without sharing a compartment. Choose other compartments for this product.';
            }
        }
    }
    ksort($comps);
    return [array_values($comps), $err];
}

function auth_cot_lines(array $req): array {
    $out = [];

    foreach (($req['compartments'] ?? []) as $c) {
        $productCode = (string)($c['product'] ?? 'X');

        if ($productCode === 'X' || (int)($c['allocated_volume'] ?? 0) <= 0) {
            continue;
        }

        $productName = AUTH_PRODUCTS[$productCode]['full']
            ?? (string)($c['product_label'] ?? '');

        $out[] = (int)($c['number'] ?? 0)
            . '- ' . auth_fmt_liters($c['allocated_volume'])
            . ' L = ' . $productName;
    }

    return $out;
}

function auth_control_exists(array $items, string $control, string $exceptId = ''): bool {
    foreach ($items as $it) {
        if (($it['id'] ?? '') === $exceptId) { continue; }
        if (strcasecmp(trim((string)($it['control_no'] ?? '')), $control) === 0) { return true; }
        foreach ((array)($it['companies'] ?? []) as $co) {   /* requests with several companies keep one Control No. per company */
            if (is_array($co) && strcasecmp(trim((string)($co['control_no'] ?? '')), $control) === 0) { return true; }
        }
    }
    return false;
}
/* First Control No. of a validated request ($d['companies']) that is already used by another request, or null. Used under the save lock. */
function auth_dup_control(array $items, array $d, string $exceptId = ''): ?string {
    foreach ((array)($d['companies'] ?? []) as $co) {
        if (auth_control_exists($items, (string)$co['control_no'], $exceptId)) { return (string)$co['control_no']; }
    }
    return null;
}
/* COT# / Remarks lines per company. The truck's compartment allocation is shared out to the companies in tab order
   (company 1 is served first for each product), so every company sheet only shows its own litres. Returns [companyIndex => lines]. */
function auth_cot_split(array $req): array {
    $cos = array_values((array)($req['companies'] ?? []));
    if (count($cos) < 2) { return [0 => auth_cot_lines($req)]; }
    $out = array_fill(0, count($cos), []); $remain = [];
    foreach ($cos as $ci => $co) {
        foreach ((array)($co['products'] ?? []) as $p) {
            $code = $p['code'] ?? auth_code_from_name((string)($p['product'] ?? ''));
            if ($code !== null) { $remain[$ci][$code] = ($remain[$ci][$code] ?? 0) + (int)$p['volume']; }
        }
    }
    foreach (($req['compartments'] ?? []) as $c) {
        $code = (string)($c['product'] ?? 'X'); $left = (int)($c['allocated_volume'] ?? 0);
        if ($code === 'X' || $left <= 0) { continue; }
        $name = AUTH_PRODUCTS[$code]['full'] ?? (string)($c['product_label'] ?? '');
        foreach ($cos as $ci => $_) {
            if ($left <= 0) { break; }
            $r = (int)($remain[$ci][$code] ?? 0); if ($r <= 0) { continue; }
            $take = min($left, $r); $remain[$ci][$code] = $r - $take; $left -= $take;
            $out[$ci][] = (int)($c['number'] ?? 0) . '- ' . auth_fmt_liters($take) . ' L = ' . $name;
        }
    }
    return $out;
}

/* Returns [data|null, error|null]. $items = existing requests (for the duplicate Control No. pre-check; re-checked under lock on save). */
function auth_validate_form(array $post, array $items = []): array {
    $d = [];
    $str = function ($v, int $n): string { return app_clean(is_array($v) ? '' : (string)$v, $n); };
    /* One or more companies (tabs on the form): companies[i][company_name | company_address | pickup_date | control_no | so_no[code] | volume[code]].
       A post in the old single-company shape (company_name, so_no[], volume[] ...) is still understood. */
    $raw = $post['companies'] ?? null;
    if (!is_array($raw) || !$raw) {
        $raw = [[
            'company_name' => $post['company_name'] ?? '', 'company_address' => $post['company_address'] ?? '',
            'pickup_date' => $post['pickup_date'] ?? '', 'control_no' => $post['control_no'] ?? '',
            'so_no' => $post['so_no'] ?? [], 'volume' => $post['volume'] ?? [],
        ]];
    }
    $raw = array_values(array_filter($raw, 'is_array'));
    if (!$raw) { return [null, 'Enter the company details.']; }
    if (count($raw) > AUTH_MAX_COMPANIES) { return [null, 'A maximum of ' . AUTH_MAX_COMPANIES . ' companies is allowed in one request.']; }
    $multi = count($raw) > 1;
    $reqVol = ['R95' => 0, 'R91' => 0, 'ADO' => 0]; $total = 0; $companies = []; $seenCtl = []; $mergedSo = [];
    foreach ($raw as $ci => $c) {
        $lbl = $multi ? 'Company ' . ($ci + 1) . ': ' : '';
        $cname = trim($str($c['company_name'] ?? '', 80));
        if ($cname === '') { return [null, $lbl . 'Company Name is required.']; }
        $caddr = trim($str($c['company_address'] ?? '', 100));
        if ($caddr === '') { return [null, $lbl . 'Company Address is required.']; }
        $ctl = trim($str($c['control_no'] ?? '', 60));
        if ($ctl === '') { return [null, $lbl . 'Control No. is required.']; }
        if (preg_match('/^\d{4}-$/', $ctl)) { return [null, $lbl . 'Please type the control number after ' . $ctl . ' (e.g. ' . $ctl . '062).']; }
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._\-\/]{0,29}$/', $ctl)) { return [null, $lbl . 'Control No. may contain only letters, numbers and - . _ / (maximum 30 characters).']; }
        if (isset($seenCtl[strtolower($ctl)])) { return [null, $lbl . 'Control No. ' . $ctl . ' is used by more than one company. Each company needs its own Control No.']; }
        $seenCtl[strtolower($ctl)] = true;
        if (auth_control_exists($items, $ctl)) { return [null, $lbl . 'Control No. ' . $ctl . ' already exists. Please enter a different Control No.']; }
        $pick = trim($str($c['pickup_date'] ?? '', 10));
        $dt = DateTime::createFromFormat('!Y-m-d', $pick);
        if (!$dt || $dt->format('Y-m-d') !== $pick) { return [null, $lbl . 'Date of Pick-up is required (valid date).']; }

        /* products: only Premium R95 / Unleaded R91 / Diesel; the totals are recalculated here */
        $rows = []; $coTotal = 0;
        $so = (array)($c['so_no'] ?? []); $vl = (array)($c['volume'] ?? []);
        foreach (AUTH_PRODUCTS as $code => $info) {
            $v = auth_parse_int(is_array($vl[$code] ?? null) ? '' : (string)($vl[$code] ?? ''));
            if ($v === null) { continue; }
            if ($v < 1) { return [null, $lbl . 'Volume for ' . $info['name'] . ' must be a whole number greater than 0 (or leave it blank).']; }
            $sono = $str($so[$code] ?? '', 30);
            if (preg_match('/^SO\d{4}-\d{2}-$/i', $sono)) { $sono = ''; }   /* prefix only, no number typed */
            if ($sono === '') { return [null, $lbl . 'S.O. No. is required for ' . $info['name'] . '.']; }
            $reqVol[$code] += $v; $coTotal += $v; $total += $v;
            if ($sono !== '' && !isset($mergedSo[$code])) { $mergedSo[$code] = $sono; }
            $rows[] = ['so_no' => $sono, 'product' => $info['full'], 'code' => $code, 'volume' => $v];
        }
        if (!$rows) { return [null, $lbl . 'Enter the requested volume for at least one product.']; }
        $companies[] = [
            'company_name' => $cname, 'company_address' => $caddr,
            'pickup_date' => $pick, 'control_no' => $ctl, 'products' => $rows, 'total_volume' => $coTotal,
        ];
    }
    $d['companies'] = $companies;
    /* Company 1 also fills the original top-level fields, and "products" holds the TOTAL per product for the whole truck,
       so the compartment allocation, Loading Ticket, DR and the admin pages keep working unchanged. */
    $d['control_no'] = $companies[0]['control_no'];
    $d['company_name'] = $companies[0]['company_name']; $d['company_address'] = $companies[0]['company_address'];
    $d['pickup_date'] = $companies[0]['pickup_date'];
    /* Recipient / Authorization are no longer on the form (kept as optional keys for older requests and documents). */
    $d['attention'] = $str($post['attention'] ?? '', 80); $d['address'] = $str($post['address'] ?? '', 100);
    $d['to'] = $str($post['to'] ?? '', 60); $d['thru'] = $str($post['thru'] ?? '', 60);
    $d['authorized_person'] = $str($post['authorized_person'] ?? '', 60);
    $rows = [];
    foreach (AUTH_PRODUCTS as $code => $info) {
        if ($reqVol[$code] > 0) { $rows[] = ['so_no' => $mergedSo[$code] ?? '', 'product' => $info['full'], 'code' => $code, 'volume' => $reqVol[$code]]; }
    }
    $d['products'] = $rows; $d['total_volume'] = $total;

    /* hauling / truck: the Plate # is REQUIRED and must be a registered, active truck. Staff no longer allocate compartments:
       the Operator allocates the products per compartment when the Loading Ticket is created. A truck whose expiry date is near/past
       is only flagged (never blocked). */
    $plate = strtoupper(app_clean((string)($post['plate_no'] ?? ''), 20));
    if ($plate === '') { return [null, 'Plate # is required.']; }
    [$matches, $inactive] = auth_trucks_for_plate($plate);
    if (!$matches) {
        return [null, $inactive ? 'Truck ' . $plate . ' is INACTIVE and cannot be loaded. Please enter a valid registered truck.'
                               : 'Truck/Plate Number not found. Please enter a valid registered truck.'];
    }
    $drv = app_clean((string)($post['driver'] ?? ''), 80); $truck = null;
    if ($drv === '' && count($matches) === 1) { $truck = $matches[0]; }
    elseif ($drv === '') { return [null, 'Plate ' . $plate . ' has more than one driver on record. Please select the driver.']; }
    else { foreach ($matches as $m) { if (strcasecmp($m['driver'], $drv) === 0) { $truck = $m; break; } } }
    if (!$truck) { return [null, 'The selected driver is not registered for plate ' . $plate . '.']; }
    $plate = lt_plate($truck['plate']);
    $caps = lt_active($truck);                    /* capacities come ONLY from Truck Management */
    if (!$caps) { return [null, 'This truck has no active compartments in Truck Management.']; }
    /* The total requested by ALL companies must equal the truck's total capacity (applies to both create and edit). */
    $capacityTotal = (int)array_sum(array_map('intval', $caps));
    if ($total !== $capacityTotal) {
        return [null, 'ALL COMPANIES TOTAL (' . auth_fmt_liters($total) . ' L) must equal the truck Capacity (' . auth_fmt_liters($capacityTotal) . ' L). '
            . ($total < $capacityTotal ? 'Short by ' : 'Over by ') . auth_fmt_liters(abs($capacityTotal - $total)) . ' L.'];
    }
    /* Every compartment must be completely full: each product volume of each company must be made of whole compartments. */
    [$fitPlan, $fitErr] = auth_fit_check($companies, $caps);
    if ($fitErr !== null) { return [null, $fitErr]; }
    $d['full_load'] = true;      /* marks requests that follow the whole-compartment rule (the Loading Ticket enforces it for these) */
    $d['hauling_company'] = $truck['hauler']; $d['driver'] = $truck['driver'];
    $typedSeals = preg_replace('/\D/', '', app_clean((string)($post['total_seals'] ?? ''), 20));
    $d['total_seals'] = ($typedSeals !== '') ? $typedSeals : (string)$truck['seals'];
    $d['plate_no'] = $plate; $d['truck_mode'] = 'registered';
    $d['destination'] = app_clean((string)($post['destination'] ?? ''), 80);
    $d['compartments'] = []; $d['allocation_pending'] = true;
    $d['capacity'] = (string)array_sum(array_map('intval', $caps));
    $d['remarks'] = [];                              /* COT lines derived from compartments (kept for the older document layout) */
    foreach ($d['compartments'] as $c) { if ($c['product'] !== 'X') { $d['remarks'][] = ['liters' => $c['allocated_volume'], 'text' => $c['product_label']]; } }
    return [$d, null];
}

/* ---------- secure uploads ---------- */
const AUTH_ALLOWED = [
    'pdf'  => ['mimes' => ['application/pdf'], 'magic' => "%PDF"],
    'doc'  => ['mimes' => ['application/msword', 'application/x-ole-storage', 'application/octet-stream', 'application/vnd.ms-office'], 'magic' => "\xD0\xCF\x11\xE0"],
    'docx' => ['mimes' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream', 'application/x-zip-compressed'], 'magic' => "PK"],
    'jpg'  => ['mimes' => ['image/jpeg'], 'magic' => "\xFF\xD8\xFF"],
    'jpeg' => ['mimes' => ['image/jpeg'], 'magic' => "\xFF\xD8\xFF"],
    'png'  => ['mimes' => ['image/png'], 'magic' => "\x89PNG"],
];
function auth_safe_name(string $n): string {
    $n = basename(str_replace('\\', '/', $n));
    $n = preg_replace('/[^A-Za-z0-9._\- ]+/', '_', $n);
    $n = preg_replace('/\.{2,}/', '.', (string)$n);
    $n = trim((string)$n, " .");
    return $n === '' ? 'document' : (function_exists('mb_substr') ? mb_substr($n, 0, 80) : substr($n, 0, 80));
}
/* Validates + stores every uploaded file. Returns [list of stored refs, error|null]. Files are only moved after ALL pass. */
function auth_collect_uploads(string $field = 'docs'): array {
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) { return [[], null]; }
    $f = $_FILES[$field]; $ok = [];
    $count = count($f['name']);
    for ($i = 0; $i < $count; $i++) {
        $err = (int)($f['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) { continue; }
        if ($err !== UPLOAD_ERR_OK) { return [[], 'A document could not be uploaded (error ' . $err . '). Maximum size is 5 MB per file.']; }
        if (count($ok) >= AUTH_MAX_FILES) { return [[], 'You can upload at most ' . AUTH_MAX_FILES . ' documents.']; }
        $orig = (string)$f['name'][$i]; $tmp = (string)$f['tmp_name'][$i]; $size = (int)$f['size'][$i];
        if (!is_uploaded_file($tmp)) { return [[], 'Invalid upload.']; }
        if ($size < 1 || $size > AUTH_MAX_FILE) { return [[], '"' . auth_safe_name($orig) . '" must be between 1 byte and 5 MB.']; }
        $safe = auth_safe_name($orig);
        /* reject double extensions that hide executables, e.g. shell.php.png */
        if (preg_match('/\.(php\d?|phtml|phar|exe|dll|bat|cmd|com|sh|js|jsx|html?|htaccess|vbs|ps1|jar|msi|scr|asp|aspx|cgi|pl|py)(\.|$)/i', $safe)) {
            return [[], '"' . $safe . '": this file type is not allowed.'];
        }
        $ext = strtolower(pathinfo($safe, PATHINFO_EXTENSION));
        if (!isset(AUTH_ALLOWED[$ext])) { return [[], '"' . $safe . '": only PDF, DOC, DOCX, JPG, JPEG and PNG files are allowed.']; }
        $fh = fopen($tmp, 'rb'); $head = $fh ? (string)fread($fh, 8) : ''; if ($fh) { fclose($fh); }
        $magic = AUTH_ALLOWED[$ext]['magic'];
        if (substr($head, 0, strlen($magic)) !== $magic) { return [[], '"' . $safe . '": the file content does not match its type.']; }
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE); $mime = $fi ? (string)finfo_file($fi, $tmp) : ''; if ($fi) { finfo_close($fi); }
            if ($mime !== '' && !in_array($mime, AUTH_ALLOWED[$ext]['mimes'], true)) { return [[], '"' . $safe . '": unexpected file type (' . $mime . ').']; }
        }
        $ok[] = ['tmp' => $tmp, 'orig' => $safe, 'ext' => $ext, 'size' => $size];
    }
    $stored = [];
    if ($ok) {
        if (!is_dir(AUTH_UPLOAD_DIR)) { @mkdir(AUTH_UPLOAD_DIR, 0775, true); }
        @file_put_contents(AUTH_UPLOAD_DIR . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        @file_put_contents(AUTH_UPLOAD_DIR . '/index.html', '');
        foreach ($ok as $u) {
            $stor = bin2hex(random_bytes(16)) . '.' . $u['ext'];
            if (!move_uploaded_file($u['tmp'], AUTH_UPLOAD_DIR . '/' . $stor)) {
                foreach ($stored as $s) { @unlink(AUTH_UPLOAD_DIR . '/' . $s['stored']); }
                return [[], 'Could not save the uploaded document.'];
            }
            @chmod(AUTH_UPLOAD_DIR . '/' . $stor, 0640);
            $stored[] = ['stored' => $stor, 'name' => $u['orig'], 'size' => $u['size'], 'ext' => $u['ext']];
        }
    }
    return [$stored, null];
}

/* Can this session user see this request? (admin: all; staff: only their own) */
function auth_can_view(array $req): bool {
    if (app_is_admin() || app_is_operator()) { return true; }
    return app_is_staff() && strtolower((string)($req['staff_user'] ?? '')) === strtolower((string)($_SESSION['user_id'] ?? ''));
}
function auth_styles(): string {
    return '<style>.pill{display:inline-block;padding:2px 10px;border-radius:12px;font-size:12px;font-weight:bold}.pill.pend{background:#fff3cd;color:#8a6d00}.pill.ok{background:#dff3e3;color:#1b6b30}.pill.err{background:#fde5e5;color:#a33}'
        . '.warn{background:#fff3cd;border:1px solid #e0b84c;color:#6b5200;padding:10px 12px;border-radius:4px;margin-bottom:12px}.grid textarea{width:100%;padding:7px}'
        . '.kv{display:grid;grid-template-columns:170px 1fr;gap:6px 12px}.kv b{color:#143d24}.rowline{display:grid;gap:8px;margin-bottom:6px;align-items:center}'
        . '.rowline.p{grid-template-columns:1.6fr 1fr 1fr}.rowline.r{grid-template-columns:1fr 2fr 36px}.rowline input,.rowline select{width:100%;padding:7px}.sm{padding:4px 10px;font-size:12px}'
        . '.at{width:100%;border-collapse:collapse;margin:8px 0}.at th,.at td{border:1px solid #ccc;padding:6px 8px;text-align:left}.at th{background:#eef2ec}.at td.r,.at th.r{text-align:right}.at select,.at input{padding:5px;width:100%}.bad{color:#a33;font-weight:bold}.good{color:#1b6b30;font-weight:bold}.cot{font-family:Consolas,monospace}'
        . '@media(max-width:700px){.kv{grid-template-columns:1fr}.rowline.p{grid-template-columns:1fr 1fr}.rowline.r{grid-template-columns:1fr 1fr}}</style>';
}

/* =========================================================================
   AUTHORITY -> LOADING TICKET (pre-fill only)
   Approving an Authority NEVER creates a ticket. The Admin is sent to the EXISTING Loading Ticket CREATE page
   (loading_ticket.php?tab=create&authority=<id>), which is pre-filled from the Authority. The ticket is created only when the Admin
   presses the normal create button there, through the existing 'generate' action (existing Tank Planner, stock checks and inventory
   deduction). These helpers only (a) build the link, (b) decide how the Authority fits a truck, (c) record the ticket against the Authority.
   ========================================================================= */

/* URL of the existing Loading Ticket CREATE page for an Authority (plate/driver included when the Authority has them). */
function auth_create_url(array $req, string $plate = '', string $driver = ''): string {
    $q = ['tab' => 'create', 'authority' => (string)$req['id']];
    $pl = $plate !== '' ? $plate : trim((string)($req['plate_no'] ?? ''));
    if ($pl !== '') {
        $q['plate'] = $pl;
        $dr = $driver !== '' ? $driver : trim((string)($req['driver'] ?? ''));
        if ($dr !== '') { $q['driver'] = $dr; }
    }
    return 'loading_ticket.php?' . http_build_query($q);
}

/* Ticket number already created from this Authority (0 = none). Stored link first, then a scan of the real tickets. */
function auth_existing_ticket(array $req): int {
    auth_lt();
    $had = (int)($req['loading_ticket_no'] ?? 0);
    if ($had > 0 && lt_ticket_get($had)) { return $had; }   /* a deleted ticket no longer blocks a new one */
    foreach (lt_tickets_load() as $x) { if (($x['authority_id'] ?? '') === (string)($req['id'] ?? '')) { return (int)$x['no']; } }
    return 0;
}

/* Does the Authority's saved compartment allocation fit this truck? (every loaded compartment exists and is big enough).
   Returns [bool fits, array<int,array{p:string,v:int}> alloc by compartment number]. */
function auth_alloc_for_truck(array $req, array $tCaps): array {
    $alloc = [];
    foreach (($req['compartments'] ?? []) as $c) {
        if (($c['product'] ?? 'X') === 'X') { continue; }
        $n = (int)$c['number']; $av = (int)$c['allocated_volume'];
        if (!isset($tCaps[$n]) || $av < 1 || $av > (int)$tCaps[$n]) { return [false, []]; }
        $alloc[$n] = ['p' => (string)$c['product'], 'v' => $av];
    }
    return [(bool)$alloc, $alloc];
}

/* Record the created ticket against the Authority (called by loading_ticket.php inside the same locks). */
function auth_link_ticket(string $id, int $no, array $truck): void {
    $items = auth_load();
    foreach ($items as $k => $it) {
        if (($it['id'] ?? '') !== $id) { continue; }
        $items[$k]['loading_ticket_no'] = $no; $items[$k]['loading_ticket_created_at'] = auth_now();
        $items[$k]['ticket_source'] = 'authority'; $items[$k]['ticket_error'] = ''; $items[$k]['ticket_error_at'] = '';
        if (trim((string)($it['plate_no'] ?? '')) === '') { $items[$k]['ticket_plate'] = (string)$truck['plate']; $items[$k]['ticket_driver'] = (string)$truck['driver']; }
        auth_save($items); return;
    }
}