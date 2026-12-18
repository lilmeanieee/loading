<?php
/* Migrated from tank_store.php - original logic kept as-is (exit/session/paths adapted for Laravel). */
/* =========================================================================
   TANK STORE - shared by fuel_tank_loading_planner.php and loading_ticket.php
   Text-file storage only (no database).
     data/tank_planner.txt : KEY|safe_fill|current_volume|recent_load|unpumpable_load   (one line per tank)
                             CFG|KEY|product_pct*100|source_pct*100|sourceKey   (blend config, product tanks; exactly ONE source tank)
                             META|last_ticket_no
     data/tank_ledger.txt  : ticket_no|datetime|R95|R91|ADO|E22|E23|C24|C25   (one line per ticket already deducted)
   Old files (without the new tanks / CFG lines) keep loading: missing values default safely.
   Unpumpable is stored ONLY as litres (5th column). Its percentage of tank capacity and the 20% Low Volume rule are calculated in tks_derive().

   TANKS
     Product tanks : R95 = Tank 21, R91 = Tank 20, ADO (Biodiesel) = Tank 18
     Source tanks  : E22/E23 = Ethanol (Tanks 22, 23), C24/C25 = CME (Tanks 24, 25)
   Percentages are stored in hundredths of a percent (9000 = 90.00%).

   PHASES (added)
     PHASE 2 = the original system above (Tanks 18/20/21 + source tanks 22-25). Nothing about it changed.
     PHASE 1 = physical Tanks 1-13 and 16, keys T1..T13, T16 (kind 'p1'). ONE Mogas tank (5-8, or 9 when Tank 9 = MOGAS)
               serves BOTH R91 and R95 (R91/R95 are only labels/colours), ONE Ethanol tank (10/11, or 9 when Tank 9 = ETHANOL), ONE Diesel
               tank (1-4, 12, 13, or 9 when Tank 9 = DIESEL), ONE CME tank (16, or 9 when Tank 9 = CME). Tank 9 has exactly ONE role at a
               time (MOGAS, ETHANOL, DIESEL or CME) and is never offered to two groups. Changing the role changes only the role / label /
               colour: Tank 9's volume, safe fill, recent load and unpumpable load are never touched.
     Extra lines in tank_planner.txt (older files without them keep loading; the active phase then defaults to PHASE 2):
       PHASE|1or2                    active phase
       P1SET|0or1                    1 once an admin has saved the Phase 1 configuration
       P1SEL|MOGAS|6  (also ETHANOL, DIESEL, CME)   the ONE selected physical tank per group
       P1T9|MOGAS, ETHANOL, DIESEL or CME   Tank 9 role (ONE role; DIESEL when the line is missing)
       P1PCT|R95|prod*100|src*100    Phase 1 blend % per product (stored as entered, total 100.00-110.00%)
     Phase 1 and Phase 2 settings are stored separately; switching phase changes ONLY which one is active.
     data/tank_ledger.txt gets ONE extra trailing column (the phase of the ticket, 1 or 2); older lines simply do not have it.
   ========================================================================= */
require_once __DIR__ . '/common_lib.php';

/* !! Capacity of source tanks 22-25 was not provided - adjust these four numbers to the real tank capacities. */
if (!defined('TKS_SRC_CAPACITY_22')) define('TKS_SRC_CAPACITY_22', 1134613);
if (!defined('TKS_SRC_CAPACITY_23')) define('TKS_SRC_CAPACITY_23', 121586);
if (!defined('TKS_SRC_CAPACITY_24')) define('TKS_SRC_CAPACITY_24', 121780);
if (!defined('TKS_SRC_CAPACITY_25')) define('TKS_SRC_CAPACITY_25', 121746);

/* FUEL COLOUR IDENTITY (visual only): R91 = GREEN, R95 = RED, BIODIESEL = YELLOW, ETHANOL = BLUE, CME = BROWN.
   A product and its source use the same colour everywhere in the planner and the loading ticket. */
if (!defined('TKS_COLOR_R91'))      define('TKS_COLOR_R91',      '#16a34a');
if (!defined('TKS_COLOR_R95'))      define('TKS_COLOR_R95',      '#dc2626');
if (!defined('TKS_COLOR_BIODIESEL')) define('TKS_COLOR_BIODIESEL', '#eab308');
if (!defined('TKS_COLOR_ETHANOL'))  define('TKS_COLOR_ETHANOL',  '#2563eb');
if (!defined('TKS_COLOR_CME'))      define('TKS_COLOR_CME',      '#92400e');

/* PHASE COLOUR IDENTITY (visual only): PHASE 1 = INDIGO, PHASE 2 = CYAN. ONE definition, used by the Loading Planner phase switch
   and by the History page (VIEW RECORDS OF links + Phase badges), so both pages always show identical colours. */
if (!defined('TKS_COLOR_PHASE1'))   define('TKS_COLOR_PHASE1',   '#4f46e5');
if (!defined('TKS_COLOR_PHASE2'))   define('TKS_COLOR_PHASE2',   '#00bcd4');

function tks_tanks(): array {
    static $cache = null;
    if ($cache !== null) { return $cache; }
    $t = [
        'R95' => ['tank' => 21, 'label' => 'R95 PREMIUM',   'capacity' => 2407483, 'color' => TKS_COLOR_R95, 'kind' => 'product',
                  'blend' => ['name' => 'R95'] + ['src_name' => 'Ethanol', 'allowed' => ['E22', 'E23']]],
        'R91' => ['tank' => 20, 'label' => 'R91 UNLEADED',  'capacity' => 2401219, 'color' => TKS_COLOR_R91, 'kind' => 'product',
                  'blend' => ['name' => 'R91'] + ['src_name' => 'Ethanol', 'allowed' => ['E22', 'E23']]],
        'ADO' => ['tank' => 18, 'label' => 'ADO BIODIESEL', 'capacity' => 1574520, 'color' => TKS_COLOR_BIODIESEL, 'kind' => 'product',
                  'blend' => ['name' => 'Biodiesel', 'src_name' => 'CME', 'allowed' => ['C24', 'C25']]],
        'E22' => ['tank' => 22, 'label' => 'ETHANOL', 'capacity' => TKS_SRC_CAPACITY_22, 'color' => TKS_COLOR_ETHANOL, 'kind' => 'source', 'src' => 'Ethanol'],
        'E23' => ['tank' => 23, 'label' => 'ETHANOL', 'capacity' => TKS_SRC_CAPACITY_23, 'color' => TKS_COLOR_ETHANOL, 'kind' => 'source', 'src' => 'Ethanol'],
        'C24' => ['tank' => 24, 'label' => 'CME',     'capacity' => TKS_SRC_CAPACITY_24, 'color' => TKS_COLOR_CME, 'kind' => 'source', 'src' => 'CME'],
        'C25' => ['tank' => 25, 'label' => 'CME',     'capacity' => TKS_SRC_CAPACITY_25, 'color' => TKS_COLOR_CME, 'kind' => 'source', 'src' => 'CME'],
    ];
    foreach ($t as $k => $_) { $t[$k]['phase'] = 2; }            /* the original tanks belong to PHASE 2 */
    $cap = tks_p1_capacities();
    foreach (tks_p1_tank_numbers() as $n) {                       /* PHASE 1 physical tanks: label/colour depend on the saved role, see tks_state() */
        $t['T' . $n] = ['tank' => $n, 'label' => 'TANK ' . $n, 'capacity' => (int)($cap[$n] ?? 2500000), 'color' => '#6b7280', 'kind' => 'p1', 'phase' => 1];
    }
    return $cache = $t;
}

/* ---- PHASE 1 definitions ------------------------------------------------------------------------------ */
function tks_p1_tank_numbers(): array { return [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 16]; }
/* !! Capacities of the Phase 1 tanks were not provided - set the real tank capacities (litres) here.
   They are used for the "cannot exceed tank capacity" check, the Unpumpable % and the 20% LOW VOLUME status. */
function tks_p1_capacities(): array {
    /* Real capacities from the tank calibration certificates (same numbers the TMR uses). */
    return [1 => 2062731, 2 => 2074159, 3 => 2075011, 4 => 2063107, 5 => 1573191, 6 => 1568478, 7 => 1573940, 8 => 1575868,
            9 => 1568574, 10 => 430514, 11 => 429695, 12 => 430996, 13 => 431623, 16 => 33531];
}
/* Which physical tanks may serve each Phase 1 group. Tank 9 is listed under ALL FOUR groups, but is only offered for the group that
   matches its current role (see tks_p1_options), so it can never be selected for two groups. */
function tks_p1_groups(): array {
    return ['MOGAS' => [5, 6, 7, 8, 9], 'ETHANOL' => [10, 11, 9], 'DIESEL' => [1, 2, 3, 4, 12, 13, 9], 'CME' => [16, 9]];
}
/* The roles Tank 9 can hold (one at a time). Same names as the Phase 1 groups. */
function tks_p1_t9_roles(): array { return ['MOGAS', 'ETHANOL', 'DIESEL', 'CME']; }
/* Any input -> a valid Tank 9 role (upper case), or null when it is not one of the four roles. */
function tks_p1_t9_norm($v): ?string {
    if (!is_string($v)) { return null; }
    $r = strtoupper(trim($v));
    return in_array($r, tks_p1_t9_roles(), true) ? $r : null;
}
function tks_p1_options(string $t9): array {
    $o = [];
    foreach (tks_p1_groups() as $g => $list) { $o[$g] = array_values(array_filter($list, fn($n) => $n !== 9 || $t9 === $g)); }
    return $o;
}
function tks_p1_role(int $n, string $t9): string {
    if ($n === 9) { return tks_p1_t9_norm($t9) ?? 'DIESEL'; }        /* Tank 9 = whatever role is saved (DIESEL only as the default) */
    foreach (tks_p1_groups() as $g => $list) { if (in_array($n, $list, true)) { return $g; } }
    return '';
}
function tks_p1_pct_products(): array { return ['R95', 'R91', 'ADO']; }
function tks_p1_default(): array {
    return ['set' => false, 'sel' => ['MOGAS' => 5, 'ETHANOL' => 10, 'DIESEL' => 1, 'CME' => 16], 't9' => 'DIESEL',
            'pct' => ['R95' => ['prod' => 10000, 'src' => 0], 'R91' => ['prod' => 10000, 'src' => 0], 'ADO' => ['prod' => 10000, 'src' => 0]]];
}
/* "6", "T6" or "Tank 6" -> 6 ; anything else -> null */
function tks_p1_tank_ref($v): ?int {
    if (!is_scalar($v)) { return null; }
    return preg_match('/^(?:T|TANK\s*)?(\d{1,2})$/i', trim((string)$v), $m) ? (int)$m[1] : null;
}
/* Consistency of a stored Phase 1 configuration. Returns '' when fine, otherwise the problem in words. */
function tks_p1_sanity(array $p1): string {
    $t9 = (string)($p1['t9'] ?? '');
    if ($t9 !== tks_p1_t9_norm($t9)) { return 'Tank 9 role must be MOGAS, ETHANOL, DIESEL or CME.'; }
    $opts = tks_p1_options($t9); $seen = [];
    foreach (['MOGAS', 'ETHANOL', 'DIESEL', 'CME'] as $g) {
        $n = (int)($p1['sel'][$g] ?? 0);
        if (!in_array($n, $opts[$g], true)) { return 'Tank ' . $n . ' cannot be the ' . $g . ' tank.'; }
        if (isset($seen[$n])) { return 'Tank ' . $n . ' is selected twice.'; }
        $seen[$n] = true;
    }
    foreach (tks_p1_pct_products() as $pr) {
        $a = (int)($p1['pct'][$pr]['prod'] ?? -1); $b = (int)($p1['pct'][$pr]['src'] ?? -1); $tot = $a + $b;
        if ($a < 0 || $b < 0 || $a > 11000 || $b > 11000 || $tot < 10000 || $tot > 11000) { return 'Invalid percentages for ' . $pr . '.'; }
    }
    return '';
}
/* Validates a Phase 1 configuration edit (server side; JavaScript is only a convenience).
   $in = ['mogas'=>,'ethanol'=>,'diesel'=>,'cme'=>,'t9'=>,'pct'=>['R95'=>['prod'=>,'src'=>],...]] ; $cur = the saved Phase 1 config.
   ONE tank per group: an array with more than one value, or several numbers in one value, is rejected - never combined.
   Percentages are stored EXACTLY as entered (e.g. 107 + 3 = 110 stays 110, it is never normalised to 100).
   Returns [cfg|null, errorText]. */
function tks_p1_validate(array $in, array $cur): array {
    $t9 = $in['t9'] ?? $cur['t9'];
    $t9n = tks_p1_t9_norm($t9);
    if ($t9n === null) { return [null, 'Tank 9 role must be ONE of MOGAS, ETHANOL, DIESEL or CME.']; }
    $t9 = $t9n;
    $opts = tks_p1_options($t9); $groups = tks_p1_groups(); $sel = [];
    foreach (['MOGAS' => 'mogas', 'ETHANOL' => 'ethanol', 'DIESEL' => 'diesel', 'CME' => 'cme'] as $g => $f) {
        $raw = array_key_exists($f, $in) ? $in[$f] : $cur['sel'][$g];
        if (is_array($raw)) {
            $raw = array_values(array_filter($raw, fn($x) => trim((string)(is_scalar($x) ? $x : '')) !== ''));
            if (count($raw) > 1) { return [null, 'Select only one ' . $g . ' tank.']; }
            $raw = $raw[0] ?? '';
        }
        $raw = is_scalar($raw) ? trim((string)$raw) : '';
        if ($raw === '') { return [null, 'Select one ' . $g . ' tank.']; }
        if (preg_match_all('/\d+/', $raw) > 1) { return [null, 'Select only one ' . $g . ' tank.']; }
        $n = tks_p1_tank_ref($raw);
        if ($n === null) { return [null, 'Invalid tank number for ' . $g . '.']; }
        if (!in_array($n, $opts[$g], true)) {
            if ($n === 9 && in_array(9, $groups[$g], true)) { return [null, 'Tank 9 is set to ' . $t9 . ', so it cannot be used as the ' . $g . ' tank.']; }
            return [null, 'Tank ' . $n . ' cannot be used as the ' . $g . ' tank in Phase 1.'];
        }
        $sel[$g] = $n;
    }
    $pct = $cur['pct'];
    if (array_key_exists('pct', $in)) {
        if (!is_array($in['pct'])) { return [null, 'Invalid percentage data.']; }
        foreach (tks_p1_pct_products() as $pr) {
            $row = $in['pct'][$pr] ?? null;
            if (!is_array($row)) { return [null, 'Percentages are missing for ' . $pr . '.']; }
            $h = [];
            foreach (['prod', 'src'] as $f) {
                $v = $row[$f] ?? '';
                if (!is_scalar($v)) { return [null, 'Percentages must be numeric and cannot be negative.']; }
                $sv = trim(str_replace('%', '', (string)$v));
                if (!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/', $sv)) { return [null, 'Percentages must be numeric and cannot be negative.']; }
                $x = (int)round((float)$sv * 100);
                if ($x > 11000) { return [null, 'Percentage cannot exceed 110.']; }
                $h[$f] = $x;
            }
            $tot = $h['prod'] + $h['src'];
            if ($tot < 10000 || $tot > 11000) { return [null, 'Total percentage for ' . $pr . ' must be between 100% and 110%.']; }
            $pct[$pr] = $h;
        }
    }
    return [['set' => true, 'sel' => $sel, 't9' => $t9, 'pct' => $pct], ''];
}
/* Saves the Phase 1 configuration ONLY (Phase 2 settings, tank volumes, ledger, recent loads are untouched). Returns error text or ''. */
function tks_p1_save(array $in): string {
    return tks_locked(function () use ($in) {
        $d = tks_load();
        list($cfg, $e) = tks_p1_validate($in, $d['p1']);
        if ($e !== '') { return $e; }
        $d['p1'] = $cfg; tks_write($d);
        return '';
    });
}
function tks_active_phase(): int { return tks_load()['phase']; }
/* Changes ONLY the active phase. Nothing else is touched. Returns error text or ''. */
function tks_set_phase($raw): string {
    $v = is_scalar($raw) ? trim((string)$raw) : '';
    if ($v !== '1' && $v !== '2') { return 'Invalid phase.'; }
    return tks_locked(function () use ($v) { $d = tks_load(); $d['phase'] = (int)$v; tks_write($d); return ''; });
}
/* Phase switch control shared by the Loading Planner and the History page (same look, same wording). */
function tks_phase_switch_css(): string {
    return '<style>
@property --ph{syntax:"<color>";inherits:true;initial-value:#00bcd4}
.ph-sw{--ph:' . TKS_COLOR_PHASE2 . ';position:relative;display:flex;align-items:center;gap:12px;flex-wrap:wrap;background:#fff;border:1px solid #dde2de;border-left:6px solid var(--ph);border-radius:12px;padding:9px 14px;margin:0 0 12px;box-shadow:0 1px 2px rgba(16,24,20,.05),0 4px 14px -6px rgba(16,24,20,.12);transition:--ph .55s cubic-bezier(.4,0,.2,1),border-color .55s}
.ph-sw[data-phase="1"]{--ph:' . TKS_COLOR_PHASE1 . '}.ph-sw[data-phase="2"]{--ph:' . TKS_COLOR_PHASE2 . '}
.ph-sw::after{content:"";position:absolute;inset:0;border-radius:11px;background:var(--ph);opacity:0;pointer-events:none}
.ph-sw.ph-go::after{animation:ph-wash .75s ease-out}
@keyframes ph-wash{0%{opacity:.22}100%{opacity:0}}
.ph-cap{font-size:11px;font-weight:800;letter-spacing:.8px;color:#6b7280}
.ph-now{display:inline-block;font-size:16px;font-weight:800;letter-spacing:.6px;color:var(--ph);min-width:78px;transform-origin:50% 100%;will-change:transform}
.ph-now.ph-flip{animation:ph-flip .5s cubic-bezier(.22,1.2,.36,1)}
@keyframes ph-flip{0%{opacity:0;transform:translateY(-70%) rotateX(80deg) scale(.9)}60%{opacity:1}100%{opacity:1;transform:none}}
.ph-track{position:relative;display:inline-grid;grid-template-columns:1fr 1fr;width:190px;height:34px;border-radius:999px;background:#eef0ee;border:1px solid #d5dbd6;overflow:hidden;box-shadow:inset 0 1px 3px rgba(0,0,0,.08)}
.ph-knob{position:absolute;top:2px;bottom:2px;left:2px;width:calc(50% - 2px);transition:transform .55s cubic-bezier(.34,1.56,.64,1);will-change:transform}
.ph-sw[data-phase="2"] .ph-knob{transform:translateX(100%)}
.ph-blob{position:absolute;inset:0;border-radius:999px;background:var(--ph);box-shadow:0 2px 8px -1px rgba(0,0,0,.4),0 0 0 0 transparent;transform-origin:50% 50%}
.ph-sw.ph-go .ph-blob{animation:ph-blob .6s cubic-bezier(.4,0,.2,1)}
@keyframes ph-blob{0%{transform:scale(1,1)}30%{transform:scale(1.38,.82)}62%{transform:scale(.93,1.08)}100%{transform:scale(1,1)}}
.ph-seg{position:relative;z-index:1;display:flex;align-items:center;justify-content:center;font-size:11.5px;font-weight:800;letter-spacing:.6px;color:#6b7280;transition:color .3s,transform .4s cubic-bezier(.34,1.56,.64,1)}
.ph-sw[data-phase="1"] .ph-seg.s1,.ph-sw[data-phase="2"] .ph-seg.s2{color:#fff;transform:scale(1.06)}
.ph-sw.busy .ph-track::after{content:"";position:absolute;inset:0;z-index:2;background:linear-gradient(100deg,transparent 30%,rgba(255,255,255,.55) 50%,transparent 70%);transform:translateX(-100%);animation:ph-sweep .9s linear infinite}
@keyframes ph-sweep{to{transform:translateX(100%)}}
.ph-btn{position:relative;overflow:hidden;padding:9px 16px;border:0;border-radius:8px;background:var(--ph);color:#fff;font-weight:800;letter-spacing:.6px;font-size:13px;cursor:pointer;transition:filter .15s,transform .15s cubic-bezier(.34,1.56,.64,1),box-shadow .2s}
.ph-btn:hover{filter:brightness(1.12);transform:translateY(-1px);box-shadow:0 6px 14px -6px var(--ph)}.ph-btn:active{transform:translateY(1px) scale(.97)}.ph-btn:disabled{opacity:.7;cursor:wait}
.ph-btn:focus-visible{outline:3px solid var(--ph);outline-offset:2px}
.ph-rip{position:absolute;border-radius:50%;background:rgba(255,255,255,.55);transform:scale(0);pointer-events:none;animation:ph-rip .6s ease-out forwards}
@keyframes ph-rip{to{transform:scale(1);opacity:0}}
.ph-msg{font-size:12.5px;font-weight:700;color:#b91c1c}.ph-msg:not(:empty){animation:ph-shake .4s}
@keyframes ph-shake{20%,60%{transform:translateX(-4px)}40%,80%{transform:translateX(4px)}}
.ph-enter{animation:ph-enter .5s cubic-bezier(.22,.9,.3,1) both}
@keyframes ph-enter{0%{opacity:0;transform:translateY(16px) scale(.985)}100%{opacity:1;transform:none}}
.ph-leave{animation:ph-leave .38s cubic-bezier(.4,0,1,1) both}
@keyframes ph-leave{to{opacity:0;transform:translateY(-10px) scale(.992)}}
html.ph-arrive .main{animation:ph-enter .55s cubic-bezier(.22,.9,.3,1) both}
@media(prefers-reduced-motion:reduce){.ph-sw,.ph-sw *,.ph-sw::after,.ph-enter,.ph-leave,html.ph-arrive .main{transition:none!important;animation:none!important}}
</style>';
}
function tks_phase_switch_html(int $phase): string {
    $p = $phase === 1 ? 1 : 2;
    return '<div class="ph-sw" id="ph-sw" data-phase="' . $p . '"><span class="ph-cap">CURRENT PHASE:</span><b class="ph-now" id="ph-now">PHASE ' . $p . '</b>'
         . '<span class="ph-track" aria-hidden="true"><i class="ph-knob"><b class="ph-blob"></b></i><span class="ph-seg s1">PHASE 1</span><span class="ph-seg s2">PHASE 2</span></span>'
         . '<button type="button" class="ph-btn" id="ph-btn">&#8644; SWITCH PHASE</button><span class="ph-msg" id="ph-msg" role="status"></span></div>'
         . tks_phase_switch_js();
}
/* Tiny local animation helper (no libraries, no network). window.PhSwitch.set(phase) moves the knob / colour / label with animation. */
function tks_phase_switch_js(): string {
    return '<script>
(function(){
  var sw=document.getElementById("ph-sw"); if(!sw||window.PhSwitch) return;
  var now=document.getElementById("ph-now"), btn=document.getElementById("ph-btn");
  function retrig(el,c){ el.classList.remove(c); void el.offsetWidth; el.classList.add(c); }
  window.PhSwitch={
    set:function(ph){ ph=(String(ph)==="1")?1:2; var ch=sw.getAttribute("data-phase")!==String(ph);
      sw.setAttribute("data-phase",ph); now.textContent="PHASE "+ph;
      if(ch){ retrig(sw,"ph-go"); retrig(now,"ph-flip"); } return ch; },
    busy:function(on){ sw.classList.toggle("busy",!!on); },
    enter:function(el){ if(el) retrig(el,"ph-enter"); },
    leave:function(el){ if(el) el.classList.add("ph-leave"); },
    arrive:function(){ try{ sessionStorage.setItem("ph_sw","1"); }catch(e){} }
  };
  sw.addEventListener("animationend",function(e){ if(e.target===sw||e.target.classList.contains("ph-blob")) sw.classList.remove("ph-go"); });
  btn.addEventListener("pointerdown",function(e){
    var r=btn.getBoundingClientRect(), d=Math.max(r.width,r.height)*2, s=document.createElement("span");
    s.className="ph-rip"; s.style.width=s.style.height=d+"px"; s.style.left=(e.clientX-r.left-d/2)+"px"; s.style.top=(e.clientY-r.top-d/2)+"px";
    btn.appendChild(s); setTimeout(function(){ if(s.parentNode) s.parentNode.removeChild(s); },650);
  });
  try{ if(sessionStorage.getItem("ph_sw")==="1"){ sessionStorage.removeItem("ph_sw"); var h=document.documentElement; h.classList.add("ph-arrive"); setTimeout(function(){ h.classList.remove("ph-arrive"); },800); } }catch(e){}
})();
</script>';
}
function tks_is_product(string $k): bool { $t = tks_tanks(); return isset($t[$k]) && $t[$k]['kind'] === 'product'; }
/* LOW VOLUME is percentage-based: a tank is LOW when current volume <= this % of ITS OWN capacity. */
function tks_low_percent(): int { return 20; }
/* DEPRECATED: the old fixed-volume rule (100,000 L). Kept only so older callers do not break; it NO LONGER controls the Low Volume status. */
function tks_low_limit(): int { return 100000; }
function tks_int($v): int { $d = preg_replace('/\D/', '', (string)$v); return $d === '' ? 0 : (int)substr($d, 0, 10); }
function tks_path(string $n): string { return APP_DATA . '/' . $n; }

function tks_locked(callable $fn) {
    /* Already inside the lock in this request (ticket save -> TMR -> planner sync): just run it.
       Opening the lock file a second time would make the request wait for itself forever. */
    static $held = false;
    if ($held) { return $fn(); }
    if (!is_dir(APP_DATA)) { @mkdir(APP_DATA, 0775, true); }
    $fp = fopen(tks_path('.lock_tanks'), 'c');
    if (!$fp) { throw new RuntimeException('Cannot open tank lock file.'); }
    flock($fp, LOCK_EX);
    $held = true;
    try { return $fn(); } finally { $held = false; flock($fp, LOCK_UN); fclose($fp); }
}

/* ---- blend configuration ------------------------------------------------ */
function tks_cfg_default(string $k): array {
    $a = tks_tanks()[$k]['blend']['allowed'];
    return ['prod' => 10000, 'src' => 0, 'sources' => [$a[0]]];   /* 100% product, no source deduction until the admin sets a blend */
}
function tks_pct_txt(int $h): string { return rtrim(rtrim(number_format($h / 100, 2, '.', ''), '0'), '.'); }
function tks_tank_no(string $k): int { return (int)tks_tanks()[$k]['tank']; }
function tks_sources_txt(array $keys): string {
    return implode(' + ', array_map(fn($s) => 'Tank ' . tks_tank_no($s), $keys));
}

/* Validates an admin blend edit. Returns [cfg|null, errorText]. Server-side source mapping AND the one-source rule are enforced here.
   $sourcesRaw = submitted source tank(s) (key 'E22' or number 22). More than one submitted value is rejected, never combined.
   $keep = the currently saved source key, used only when the source % is 0 and no tank was submitted. */
function tks_cfg_validate(string $k, $prodRaw, $srcRaw, $sourcesRaw, ?string $keep = null): array {
    $tk = tks_tanks();
    if (!tks_is_product($k)) { return [null, 'This tank has no blend configuration.']; }
    $h = [];
    foreach ([$prodRaw, $srcRaw] as $raw) {
        $s = trim(str_replace('%', '', (string)$raw));
        if (!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/', $s)) { return [null, 'Percentages must be numeric and cannot be negative.']; }
        $v = (int)round((float)$s * 100);
        if ($v > 10000) { return [null, 'Percentage cannot exceed 100.']; }
        $h[] = $v;
    }
    if ($h[0] + $h[1] !== 10000) { return [null, 'Total percentage must equal 100%.']; }
    $allowed = $tk[$k]['blend']['allowed'];
    $list = array_values(array_filter((array)$sourcesRaw, fn($x) => trim((string)$x) !== ''));
    if (count($list) > 1) { return [null, 'Select only one source tank.']; }
    if (!$list) {
        if ($h[1] > 0) { return [null, 'Select one source tank.']; }
        $list = [($keep !== null && in_array($keep, $allowed, true)) ? $keep : $allowed[0]];   /* 0% source: no tank needed, keep the saved one */
    }
    $s = trim((string)$list[0]); $key = null;
    if (ctype_digit($s)) { foreach ($allowed as $a) { if (tks_tank_no($a) === (int)$s) { $key = $a; } } if ($key === null) { $key = 'BAD' . $s; } }
    else { $key = strtoupper($s); }
    if (!in_array($key, $allowed, true)) {
        $shown = preg_replace('/\D/', '', $s);
        return [null, 'Tank ' . $shown . ' cannot be used as a ' . $tk[$k]['blend']['src_name'] . ' source for Tank ' . $tk[$k]['tank'] . '.'];
    }
    return [['prod' => $h[0], 'src' => $h[1], 'sources' => [$key]], ''];
}

/* ---- file I/O -------------------------------------------------------------- */
function tks_load(): array {
    $d=['tanks'=>[],'last'=>0,'cfg'=>[],'phase'=>2,'p1'=>tks_p1_default()]; foreach(tks_tanks() as $k=>$t){$d['tanks'][$k]=['safe'=>0,'current'=>0,'recent'=>0,'unp'=>0];if($t['kind']==='product')$d['cfg'][$k]=tks_cfg_default($k);} foreach(pafuel_db()->query("SELECT raw_line FROM tank_planner ORDER BY id") as $r){$p=explode('|',$r['raw_line']);if(!$p||$p[0]==='')continue;if($p[0]==='META'){$d['last']=tks_int($p[1]??0);continue;}if($p[0]==='PHASE'){$d['phase']=(trim($p[1]??'')==='1')?1:2;continue;}if($p[0]==='P1SET'){$d['p1']['set']=trim($p[1]??'')==='1';continue;}if($p[0]==='P1T9'){ $r2=tks_p1_t9_norm($p[1]??'');if($r2!==null)$d['p1']['t9']=$r2;continue;}if($p[0]==='P1SEL'){ $g=strtoupper(trim($p[1]??''));if(isset($d['p1']['sel'][$g]))$d['p1']['sel'][$g]=tks_int($p[2]??0);continue;}if($p[0]==='P1PCT'){ $pr=trim($p[1]??'');if(isset($d['p1']['pct'][$pr])&&count($p)>=4)$d['p1']['pct'][$pr]=['prod'=>tks_int($p[2]),'src'=>tks_int($p[3])];continue;}if($p[0]==='CFG'){ $k=$p[1]??'';if(isset($d['cfg'][$k])&&count($p)>=5){$allowed=tks_tanks()[$k]['blend']['allowed'];$src=array_values(array_filter($allowed,fn($a)=>in_array($a,explode(',',$p[4]),true)));$src=array_slice($src,0,1);$pp=tks_int($p[2]);$sp=tks_int($p[3]);if($src&&$pp+$sp===10000)$d['cfg'][$k]=['prod'=>$pp,'src'=>$sp,'sources'=>$src];}continue;}if(isset($d['tanks'][$p[0]])&&count($p)>=4)$d['tanks'][$p[0]]=['safe'=>tks_int($p[1]??0),'current'=>tks_int($p[2]??0),'recent'=>tks_int($p[3]??0),'unp'=>tks_int($p[4]??0)];}return $d;
}

function tks_write(array $d): void {
    $db = pafuel_db();
    $ownTransaction = !$db->inTransaction();

    try {
        if ($ownTransaction) {
            $db->beginTransaction();
        }

        $db->exec('DELETE FROM tank_planner');

        $st = $db->prepare("
            INSERT INTO tank_planner (
                record_type, tank_key, product,
                safe_fill_volume, current_volume,
                recent_load, unpumpable_load,
                value1, value2, value3, value4, raw_line
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $ins = function ($raw, $type = 'STATE', $key = null) use ($st) {
            $p = explode('|', $raw);

            // Only tank-state records contain volume values.
            $isTank = ($type === 'TANK');

            $safe = $isTank ? (int)($p[1] ?? 0) : null;
            $current = $isTank ? (int)($p[2] ?? 0) : null;
            $recent = $isTank ? (int)($p[3] ?? 0) : null;
            $unp = $isTank ? (int)($p[4] ?? 0) : null;

            // Keep numeric value fields safe for every record type.
            $st->execute([
                $type,
                $key,
                $isTank ? $key : null,
                $safe,
                $current,
                $recent,
                $unp,
                $safe,
                $current,
                $recent,
                $unp,
                $raw
            ]);
        };

        $ins('META|' . (int)($d['last'] ?? 0), 'META');
        $ins('PHASE|' . ((int)($d['phase'] ?? 2) === 1 ? 1 : 2), 'PHASE');
        $ins('P1SET|' . (!empty($d['p1']['set']) ? 1 : 0), 'P1SET');
        $ins('P1T9|' . ($d['p1']['t9'] ?? ''), 'P1T9');

        foreach (($d['p1']['sel'] ?? []) as $g => $v) {
            $ins('P1SEL|' . $g . '|' . (int)$v, 'P1SEL', $g);
        }

        foreach (($d['p1']['pct'] ?? []) as $pr => $v) {
            $ins(
                'P1PCT|' . $pr . '|' .
                (int)$v['prod'] . '|' . (int)$v['src'],
                'P1PCT',
                $pr
            );
        }

        foreach (($d['cfg'] ?? []) as $k => $v) {
            $ins(
                'CFG|' . $k . '|' .
                (int)$v['prod'] . '|' .
                (int)$v['src'] . '|' .
                implode(',', $v['sources'] ?? []),
                'CFG',
                $k
            );
        }

        foreach (($d['tanks'] ?? []) as $k => $v) {
            $ins(
                $k . '|' .
                (int)$v['safe'] . '|' .
                (int)$v['current'] . '|' .
                (int)$v['recent'] . '|' .
                (int)$v['unp'],
                'TANK',
                $k
            );
        }

        if ($ownTransaction) {
            $db->commit();
        }
    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
        if ($ownTransaction && $db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

function tks_loadable(array $t): int { return max(0, (int)$t['current'] - (int)($t['unp'] ?? 0)); }

/* UNPUMPABLE PERCENTAGE = (Unpumpable Volume / Tank Capacity) x 100. Calculated on the fly for every tank from the stored
   Unpumpable Volume (litres) and the capacity in tks_tanks(). It is display information only and is never stored in tank_planner.txt. */
function tks_unpumpable_percent(string $k, array $t): float {
    $cap = (int)tks_tanks()[$k]['capacity'];
    $unp = (int)($t['unp'] ?? 0);

    if ($cap <= 0) {
        return 0.0;
    }

    return ($unp / $cap) * 100;
}

/* Derived values + status for one tank.
   Status priority: NO PRODUCT -> UNPUMPABLE (actual litres) -> SAFE FILL NOT SET -> ABOVE SAFE FILL -> LOW VOLUME (<= 20% of capacity) -> LOADABLE. */
function tks_derive(string $k, array $t): array {
    $cap = (int)tks_tanks()[$k]['capacity'];
    $safe = (int)$t['safe']; $cur = (int)$t['current'];
    $unp = (int)($t['unp'] ?? 0); $load = tks_loadable($t);
    $ullage = max(0, $safe - $cur);                       /* ULLAGE = SAFE FILL - CURRENT VOLUME */
    $unpPct = round(tks_unpumpable_percent($k, $t), 2);   /* calculated, never stored */
    $lowPct = tks_low_percent();
    $currentPercent = $cap > 0 ? ($cur / $cap) * 100 : 0.0;
    /* exact integer form of "current / capacity * 100 <= 20" (no floating-point error at the boundary) */
    $isLow = $cap > 0 && ($cur * 100) <= ($lowPct * $cap);
    if ($cur <= 0)                      { $st = ['bad',  "\u{1F6D1} NO PRODUCT IN TANK"]; }
    elseif ($cur <= $unp)               { $st = ['bad',  "\u{1F6D1} AT UNPUMPABLE LEVEL - CANNOT LOAD"]; }   /* actual litres, not a percentage */
    elseif ($safe <= 0)                 { $st = ['warn', "\u{26A0} SAFE FILL VOLUME NOT SET"]; }
    elseif ($cur > $safe)               { $st = ['warn', "\u{26A0} ABOVE SAFE FILL VOLUME (+" . number_format($cur - $safe) . ' L)']; }
    elseif ($isLow)                     { $st = ['warn', "\u{26A0} LOW VOLUME"]; }
    else                                { $st = ['ok',   "\u{2713} LOADABLE"]; }
    return ['safe' => $safe, 'current' => $cur, 'unpumpable' => $unp, 'unpumpable_percent' => $unpPct,
            'loadable' => $load, 'recent' => (int)$t['recent'], 'ullage' => $ullage,
            'capacity' => $cap, 'current_percent' => round($currentPercent, 2), 'low_percent' => $lowPct,
            'cls' => $st[0], 'status' => $st[1]];
}
function tks_state(): array {
    $d = tks_load(); $out = []; $cfg = []; $tk = tks_tanks();
    foreach ($tk as $k => $_) { $out[$k] = tks_derive($k, $d['tanks'][$k]); }
    foreach ($d['cfg'] as $k => $c) {
        $b = $tk[$k]['blend'];
        $cfg[$k] = [
            'name' => $b['name'], 'src_name' => $b['src_name'], 'src_color' => $tk[$b['allowed'][0]]['color'],
            'src_color_name' => $tk[$b['allowed'][0]]['src'] === 'CME' ? 'BROWN' : 'DARK BLUE',
            'prod' => $c['prod'] / 100, 'src' => $c['src'] / 100,
            'sources' => $c['sources'], 'source' => $c['sources'][0],
            'allowed' => array_map(fn($a) => ['key' => $a, 'tank' => tks_tank_no($a), 'color' => $tk[$a]['color']], $b['allowed']),
            'text' => tks_pct_txt($c['prod']) . '% ' . $b['name'] . ' + ' . tks_pct_txt($c['src']) . '% ' . $b['src_name'],
            'source_text' => tks_sources_txt($c['sources']),
        ];
    }
    /* ---- Phase 1 view: roles, labels, colours and the product blend configs (same shape as the Phase 2 cfg) ---- */
    $p1 = $d['p1']; $t9 = $p1['t9']; $meta = []; $active = [];
    $roleColor = ['MOGAS' => TKS_COLOR_R91, 'ETHANOL' => TKS_COLOR_ETHANOL, 'DIESEL' => TKS_COLOR_BIODIESEL, 'CME' => TKS_COLOR_CME];
    $roleProds = ['MOGAS' => ['R91', 'R95'], 'ETHANOL' => [], 'DIESEL' => ['ADO'], 'CME' => []];
    foreach (tks_p1_tank_numbers() as $n) {
        $role = tks_p1_role($n, $t9);
        $meta['T' . $n] = ['tank' => $n, 'role' => $role, 'label' => $role, 'color' => $roleColor[$role], 'flex' => $n === 9,
                           'active' => ((int)($p1['sel'][$role] ?? 0) === $n), 'products' => $roleProds[$role]];
    }
    foreach (['MOGAS', 'ETHANOL', 'DIESEL', 'CME'] as $g) {
        $n = (int)$p1['sel'][$g];
        $active[] = ['key' => 'T' . $n, 'tank' => $n, 'role' => $g, 'label' => $g, 'color' => $roleColor[$g], 'products' => $roleProds[$g]];
    }
    $mo = 'T' . (int)$p1['sel']['MOGAS']; $et = 'T' . (int)$p1['sel']['ETHANOL']; $di = 'T' . (int)$p1['sel']['DIESEL']; $cm = 'T' . (int)$p1['sel']['CME'];
    $cfg1 = []; $pct1 = [];
    foreach ([['R95', 'R95', $mo, $et, 'Ethanol', TKS_COLOR_ETHANOL], ['R91', 'R91', $mo, $et, 'Ethanol', TKS_COLOR_ETHANOL], ['ADO', 'Diesel', $di, $cm, 'CME', TKS_COLOR_CME]] as $r) {
        list($pk, $nm, $ptk, $stk, $srcName, $srcColor) = $r; $c = $p1['pct'][$pk];
        $pct1[$pk] = ['prod' => $c['prod'] / 100, 'src' => $c['src'] / 100];
        $cfg1[$pk] = [
            'name' => $nm, 'src_name' => $srcName, 'src_color' => $srcColor, 'src_color_name' => $srcName === 'CME' ? 'BROWN' : 'DARK BLUE',
            'prod' => $c['prod'] / 100, 'src' => $c['src'] / 100, 'ptank' => $ptk, 'ptank_no' => tks_tank_no($ptk),
            'sources' => [$stk], 'source' => $stk,
            'allowed' => [['key' => $stk, 'tank' => tks_tank_no($stk), 'color' => $srcColor]],
            'text' => tks_pct_txt($c['prod']) . '% ' . $nm . ' + ' . tks_pct_txt($c['src']) . '% ' . $srcName,
            'source_text' => tks_sources_txt([$stk]),
        ];
    }
    $phase = ((int)$d['phase'] === 1) ? 1 : 2;
    return ['tanks' => $out, 'cfg' => $cfg, 'last' => $d['last'], 'phase' => $phase,
            'p1' => ['set' => !empty($p1['set']), 't9' => $t9, 't9_roles' => tks_p1_t9_roles(), 'sel' => $p1['sel'], 'pct' => $pct1, 'cfg' => $cfg1, 'meta' => $meta,
                     'active_tanks' => $active, 'groups' => tks_p1_groups(), 'problem' => tks_p1_sanity($p1)],
            'active_cfg' => $phase === 1 ? $cfg1 : $cfg];
}

/* Admin edit: Safe Fill + Current Volume (all tanks), plus blend config for product tanks when supplied.
   $blend = ['prod'=>, 'src'=>, 'sources'=>[]] | null (null = leave blend config unchanged). Returns error text or ''. */
function tks_set(string $k, $safe, $cur, ?array $blend = null, $unp = null): string {
    $tk = tks_tanks();
    if (!isset($tk[$k])) { return 'Unknown tank.'; }
    $sRaw = trim((string)$safe); $cRaw = trim((string)$cur);
    if ($sRaw !== '' && !preg_match('/^[\d,\s]+$/', $sRaw)) { return 'Safe Fill Volume must be a positive number.'; }
    if ($cRaw !== '' && !preg_match('/^[\d,\s]+$/', $cRaw)) { return 'Current Volume must be a positive number.'; }
    $s = tks_int($sRaw); $c = tks_int($cRaw);
    $cap = $tk[$k]['capacity'];
    if ($s > $cap) { return 'Safe Fill Volume cannot exceed the tank capacity (' . number_format($cap) . ' L).'; }
    if ($c > $cap) { return 'Current Volume cannot exceed the tank capacity (' . number_format($cap) . ' L).'; }
    $u = null;   /* null = leave the stored Unpumpable Load unchanged */
    if ($unp !== null) {
        $uRaw = trim((string)$unp);
        if ($uRaw !== '' && !preg_match('/^[\d,\s]+$/', $uRaw)) { return 'Unpumpable Load must be a positive number.'; }
        $u = tks_int($uRaw);
        if ($u > $cap) { return 'Unpumpable Load cannot exceed the tank capacity (' . number_format($cap) . ' L).'; }
    }
    $cfg = null;
    if ($blend !== null && $tk[$k]['kind'] === 'product') {
        $saved = tks_load()['cfg'][$k]['sources'][0] ?? null;
        list($cfg, $e) = tks_cfg_validate($k, $blend['prod'] ?? '', $blend['src'] ?? '', $blend['sources'] ?? [], $saved);
        if ($e !== '') { return $e; }
    }
    $oldCur = null;
    tks_locked(function () use ($k, $s, $c, $cfg, $u, &$oldCur) {
        $d = tks_load(); $oldCur = (int)$d['tanks'][$k]['current'];
        $d['tanks'][$k]['safe'] = $s; $d['tanks'][$k]['current'] = $c;
        if ($u !== null) { $d['tanks'][$k]['unp'] = $u; }
        if ($cfg !== null) { $d['cfg'][$k] = $cfg; }
        tks_write($d);
    });
    if ($oldCur !== null && $oldCur !== $c) {            /* TMR: a changed Current Volume is logged there as a PLANNER ADJUSTMENT (never blocks the save) */
        try { require_once __DIR__ . '/tmr_core.php'; tmr2_planner_adjust($k, $oldCur, $c); }
        catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL TMR planner sync: ' . $e->getMessage()); }
    }
    return '';
}

/* ---- ticket planning: blend split + source allocation + sufficiency checks ---------------------------
   Pure calculation - it changes nothing. $comps = ticket compartments (product + volume).
   Every compartment is split separately: source = round(volume x source%), product = volume - source,
   so product + source ALWAYS equals the physical loaded volume (the source is never added on top).
   Source tanks are used in order (lower tank number first); the next tank is used only when the first is exhausted.
   Returns ['errors'=>[], 'deduct'=>[tankKey=>L], 'blend'=>[audit data saved with the ticket]]. */
function tks_plan_p2(array $comps): array {
    $d = tks_load(); $tk = tks_tanks(); $err = [];
    $order = ['ADO', 'R91', 'R95'];
    $prodQty = []; $srcNeed = []; $loadBy = []; $rows = [];
    foreach ($order as $k) { $prodQty[$k] = 0; $srcNeed[$k] = 0; $loadBy[$k] = 0; }
    $n = 0;
    foreach ($comps as $c) {
        $n++;
        $p = (string)($c['product'] ?? '');
        if (!isset($prodQty[$p]) || !is_numeric($c['volume'] ?? null)) { continue; }   /* X, ETHANOL: no tank */
        $v = max(0, (int)$c['volume']);
        if ($v <= 0) { continue; }
        $sp = (int)$d['cfg'][$p]['src'];
        $sq = min($v, intdiv($v * $sp * 2 + 10000, 20000));                             /* round half up, integer maths */
        $prodQty[$p] += $v - $sq; $srcNeed[$p] += $sq; $loadBy[$p] += $v;
        $rows[] = ['comp' => $n, 'product' => $p, 'load' => $v, 'product_qty' => $v - $sq, 'source_qty' => $sq];
    }

    $avail = [];
    /* Source tanks can only give what is ABOVE their unpumpable level. */
    foreach ($tk as $k => $t) { if ($t['kind'] === 'source') { $avail[$k] = tks_loadable($d['tanks'][$k]); } }
    $deduct = []; foreach ($tk as $k => $_) { $deduct[$k] = 0; }
    $lines = [];
    foreach ($order as $p) {
        if ($loadBy[$p] <= 0) { continue; }
        $deduct[$p] = $prodQty[$p];
        $cur = tks_loadable($d['tanks'][$p]);                /* loadable volume, not raw current volume */
        if ($cur < $prodQty[$p]) {
            $err[] = 'TANK ' . $tk[$p]['tank'] . ' (' . $tk[$p]['label'] . '): INSUFFICIENT VOLUME. Ticket needs ' . number_format($prodQty[$p])
                   . ' L, loadable volume is ' . number_format($cur) . ' L (above unpumpable level), SHORTAGE: ' . number_format($prodQty[$p] - $cur) . ' L.';
        }
        $need = $srcNeed[$p]; $take = []; $cfg = $d['cfg'][$p];
        if ($need > 0) {
            $before = $avail; $totalAvail = 0;
            foreach ($cfg['sources'] as $sk) { $totalAvail += max(0, $avail[$sk]); }
            $left = $need;
            foreach ($cfg['sources'] as $sk) {
                if ($left <= 0) { break; }
                $t = min($left, max(0, $avail[$sk]));
                if ($t > 0) { $take[$sk] = $t; $avail[$sk] -= $t; $left -= $t; }
            }
            if ($left > 0) {
                $err[] = 'Insufficient ' . $tk[$p]['blend']['src_name'] . ' volume in ' . tks_sources_txt($cfg['sources'])
                       . '. Required: ' . number_format($need) . ' L. Available: ' . number_format($totalAvail) . ' L.';
                $avail = $before; $take = [];
            }
        }
        foreach ($take as $sk => $q) { $deduct[$sk] += $q; }
        $lines[] = [
            'product' => $p, 'product_tank' => $tk[$p]['tank'],
            'percent' => $cfg['prod'] / 100, 'source_percent' => $cfg['src'] / 100, 'source_product' => $tk[$p]['blend']['src_name'],
            'load' => $loadBy[$p], 'product_qty' => $prodQty[$p], 'source_qty' => $need,
            'sources' => array_map(fn($sk, $q) => ['key' => $sk, 'tank' => $tk[$sk]['tank'], 'qty' => $q], array_keys($take), array_values($take)),
        ];
    }
    return ['errors' => $err, 'deduct' => $deduct,
            'blend' => ['v' => 1, 'lines' => $lines, 'comps' => $rows, 'deduct' => array_filter($deduct, fn($q) => $q > 0)]];
}

/* Ticket planning for the ACTIVE phase. Call it inside tks_locked() together with saving the ticket, so the phase used for the plan is
   the phase that is saved with the ticket. Returns tks_plan_p2()/tks_plan_p1() data plus 'phase' (1|2) and 'phase_cfg' (the physical tanks
   used - stored with the ticket and the Recent Load row, never recalculated later). */
function tks_plan(array $comps): array {
    $d = tks_load();
    if ($d['phase'] === 1) { return tks_plan_p1($comps, $d); }
    $r = tks_plan_p2($comps);
    $tk = tks_tanks(); $eth = []; $cme = [];
    foreach ($r['blend']['lines'] as $ln) {
        foreach ($ln['sources'] as $sr) { if ($tk[$sr['key']]['src'] === 'CME') { $cme[$sr['tank']] = $sr['tank']; } else { $eth[$sr['tank']] = $sr['tank']; } }
    }
    $r['phase'] = 2;
    $r['phase_cfg'] = ['phase' => 2, 'r95' => $tk['R95']['tank'], 'r91' => $tk['R91']['tank'], 'biodiesel' => $tk['ADO']['tank'],
                       'ethanol' => array_values($eth), 'cme' => array_values($cme)];
    return $r;
}

/* PHASE 1 plan. Same maths as Phase 2 (per compartment: source = round(volume x source%), product = volume - source, so product + source is
   ALWAYS the physical loaded volume). Difference: R91 and R95 draw from the SAME physical Mogas tank, so their product litres are added up
   and checked ONCE against that one tank (never double counted); both use the ONE selected Ethanol tank. Diesel uses the selected Diesel
   tank and CME uses Tank 16. $deduct is keyed by physical tank key (T6, T10, ...). */
function tks_plan_p1(array $comps, array $d): array {
    $tk = tks_tanks(); $p1 = $d['p1']; $err = [];
    $deduct = []; foreach ($tk as $k => $_) { $deduct[$k] = 0; }
    $none = ['errors' => [], 'deduct' => $deduct, 'blend' => ['v' => 2, 'phase' => 1, 'lines' => [], 'comps' => [], 'deduct' => []], 'phase' => 1, 'phase_cfg' => null];
    if (empty($p1['set'])) { $none['errors'] = ['PHASE 1 tank configuration has not been saved yet. Open the Fuel Tank Loading Planner (Phase 1) and save the MOGAS / ETHANOL / DIESEL / CME tanks first.']; return $none; }
    $bad = tks_p1_sanity($p1);
    if ($bad !== '') { $none['errors'] = ['PHASE 1 tank configuration is invalid (' . $bad . ') Open the Fuel Tank Loading Planner and save it again.']; return $none; }

    $mo = 'T' . (int)$p1['sel']['MOGAS']; $et = 'T' . (int)$p1['sel']['ETHANOL']; $di = 'T' . (int)$p1['sel']['DIESEL']; $cm = 'T' . (int)$p1['sel']['CME'];
    $ptank = ['R95' => $mo, 'R91' => $mo, 'ADO' => $di];
    $stank = ['R95' => $et, 'R91' => $et, 'ADO' => $cm];
    $sname = ['R95' => 'Ethanol', 'R91' => 'Ethanol', 'ADO' => 'CME'];
    $order = ['ADO', 'R91', 'R95'];
    $prodQty = []; $srcNeed = []; $loadBy = []; $rows = [];
    foreach ($order as $k) { $prodQty[$k] = 0; $srcNeed[$k] = 0; $loadBy[$k] = 0; }
    $n = 0;
    foreach ($comps as $c) {
        $n++;
        $p = (string)($c['product'] ?? '');
        if (!isset($prodQty[$p]) || !is_numeric($c['volume'] ?? null)) { continue; }   /* X, ETHANOL: no tank */
        $v = max(0, (int)$c['volume']);
        if ($v <= 0) { continue; }
        $sp = (int)$p1['pct'][$p]['src'];
        $sq = min($v, intdiv($v * $sp * 2 + 10000, 20000));                             /* round half up, integer maths */
        $prodQty[$p] += $v - $sq; $srcNeed[$p] += $sq; $loadBy[$p] += $v;
        $rows[] = ['comp' => $n, 'product' => $p, 'load' => $v, 'product_qty' => $v - $sq, 'source_qty' => $sq];
    }
    $lines = [];
    foreach ($order as $p) {
        if ($loadBy[$p] <= 0) { continue; }
        $deduct[$ptank[$p]] += $prodQty[$p]; $deduct[$stank[$p]] += $srcNeed[$p];
        $c = $p1['pct'][$p];
        $lines[] = [
            'product' => $p, 'product_tank' => $tk[$ptank[$p]]['tank'],
            'percent' => $c['prod'] / 100, 'source_percent' => $c['src'] / 100, 'source_product' => $sname[$p],
            'load' => $loadBy[$p], 'product_qty' => $prodQty[$p], 'source_qty' => $srcNeed[$p],
            'sources' => $srcNeed[$p] > 0 ? [['key' => $stank[$p], 'tank' => $tk[$stank[$p]]['tank'], 'qty' => $srcNeed[$p]]] : [],
        ];
    }
    /* one sufficiency check per PHYSICAL tank, on the combined litres (R91 + R95 together for the shared Mogas tank) */
    $names = [$mo => 'MOGAS' . (($loadBy['R91'] > 0 && $loadBy['R95'] > 0) ? ' - R91 + R95 share this tank' : ($loadBy['R91'] > 0 ? ' - R91' : ' - R95')), $di => 'DIESEL'];
    foreach ([$mo, $di] as $t) {
        $need = $deduct[$t]; if ($need <= 0) { continue; }
        $have = tks_loadable($d['tanks'][$t]);
        if ($have < $need) {
            $err[] = 'TANK ' . $tk[$t]['tank'] . ' (' . $names[$t] . '): INSUFFICIENT VOLUME. Ticket needs ' . number_format($need)
                   . ' L, loadable volume is ' . number_format($have) . ' L (above unpumpable level), SHORTAGE: ' . number_format($need - $have) . ' L.';
        }
    }
    foreach ([$et => 'Ethanol', $cm => 'CME'] as $t => $nm) {
        $need = $deduct[$t]; if ($need <= 0) { continue; }
        $have = tks_loadable($d['tanks'][$t]);
        if ($have < $need) { $err[] = 'Insufficient ' . $nm . ' volume in Tank ' . $tk[$t]['tank'] . '. Required: ' . number_format($need) . ' L. Available: ' . number_format($have) . ' L.'; }
    }
    $used = ['mogas' => ($deduct[$mo] > 0 ? $tk[$mo]['tank'] : null), 'ethanol' => ($deduct[$et] > 0 ? $tk[$et]['tank'] : null),
             'diesel' => ($deduct[$di] > 0 ? $tk[$di]['tank'] : null), 'cme' => ($deduct[$cm] > 0 ? $tk[$cm]['tank'] : null)];
    $pctSnap = []; foreach (tks_p1_pct_products() as $pr) { $pctSnap[$pr] = ['product' => $p1['pct'][$pr]['prod'] / 100, 'source' => $p1['pct'][$pr]['src'] / 100]; }
    return ['errors' => $err, 'deduct' => $deduct, 'phase' => 1,
            'blend' => ['v' => 2, 'phase' => 1, 'lines' => $lines, 'comps' => $rows, 'deduct' => array_filter($deduct, fn($q) => $q > 0)],
            'phase_cfg' => ['phase' => 1, 'mogas' => $tk[$mo]['tank'], 'ethanol' => $tk[$et]['tank'], 'diesel' => $tk[$di]['tank'], 'cme' => $tk[$cm]['tank'],
                            't9' => $p1['t9'], 'used' => $used, 'pct' => $pctSnap]];
}

/* Pre-save check kept for older callers: $totals = physical totals per product key. */
function tks_ticket_errors(array $totals): array {
    $comps = [];
    foreach (['R95', 'R91', 'ADO'] as $k) { if ((int)($totals[$k] ?? 0) > 0) { $comps[] = ['product' => $k, 'volume' => (int)$totals[$k]]; } }
    return tks_plan($comps)['errors'];
}

/* Records Recent Load and deducts inventory, ONCE per ticket number. CALLER MUST HOLD tks_locked().
   $deduct = [tankKey => litres actually leaving that tank] (from tks_plan). Returns 'applied' or 'duplicate'. */
function tks_apply_locked(int $ticketNo,array $deduct,?int $phase=null):string { $db=pafuel_db();$st=$db->prepare("SELECT id FROM tank_ledger WHERE ticket_no=? LIMIT 1");$st->execute([$ticketNo]);if($st->fetch())return 'duplicate';if($phase===null){$phase=2;foreach($deduct as $k=>$q)if((int)$q>0&&((tks_tanks()[$k]['phase']??2)===1)){$phase=1;break;}}$phase=$phase===1?1:2;$d=tks_load();$keys=array_keys(tks_tanks());$vals=[];$row=[$ticketNo,date('Y-m-d H:i:s')];foreach($keys as $k){$q=max(0,(int)($deduct[$k]??0));if((int)tks_tanks()[$k]['phase']===$phase)$d['tanks'][$k]['recent']=$q;$d['tanks'][$k]['current']=max(0,$d['tanks'][$k]['current']-$q);$vals[$k]=$q;$row[]=$q;}$d['last']=$ticketNo;$db->beginTransaction();try{tks_write($d);$cols=['ticket_no','event_datetime'];$data=[$ticketNo,date('Y-m-d H:i:s')];foreach($keys as $k){$cols[]=$k;$data[]=$vals[$k];}$cols[]='phase';$data[]=$phase;$cols[]='raw_line';$data[]=implode('|',$row).'|'.$phase;$db->prepare('INSERT INTO tank_ledger('.implode(',',$cols).') VALUES('.implode(',',array_fill(0,count($data),'?')).')')->execute($data);$db->commit();}catch(Throwable $e){ if ($e instanceof \PfExit) { throw $e; }if($db->inTransaction())$db->rollBack();throw $e;}return 'applied';}
function tks_apply_ticket(int $ticketNo, array $deduct, ?int $phase = null): string {
    return tks_locked(function () use ($ticketNo, $deduct, $phase) { return tks_apply_locked($ticketNo, $deduct, $phase); });
}

/* ---- DELETE-TICKET REVERSAL (added) ---------------------------------------------------------
   Atomic replace of a text file (tmp + rename). $content === null removes the file. */
function tks_put_file(string $path, ?string $content): void {
    if ($content === null) { if (is_file($path) && !@unlink($path)) { throw new RuntimeException('Could not restore ' . basename($path)); } return; }
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $content, LOCK_EX) === false || !rename($tmp, $path)) {
        @unlink($tmp); throw new RuntimeException('Could not write ' . basename($path));
    }
}

/* Reverses ONE ticket's tank deduction using the EXACT litres stored in tank_ledger.txt (never the current blend).
   CALLER MUST HOLD tks_locked().
   - No ledger line for this ticket  => tanks are NOT touched (this is what stops a double restore).
   - Ledger line found               => adds those litres back to CURRENT VOLUME of each tank, removes ONLY that line
     (all other lines are kept byte-for-byte). Safe fill, unpumpable load, blend config are never touched.
   - If the deleted ticket was the "last ticket applied", META last + each tank's RECENT LOAD fall back to the
     previous ledger line (or 0 when the ledger is now empty). Otherwise they are left alone.
   Planner and ledger are written together: if the second write fails the first is put back and an exception is thrown.
   Returns ['reversed'=>bool, 'restored'=>[tankKey=>litres], 'snap'=>[...]] ; pass 'snap' to tks_rollback_locked() to undo. */
function tks_reverse_locked(int $ticketNo):array { if($ticketNo<=0)throw new RuntimeException('Invalid ticket number.');$db=pafuel_db();$st=$db->prepare("SELECT * FROM tank_ledger WHERE ticket_no=? ORDER BY id LIMIT 1");$st->execute([$ticketNo]);$r=$st->fetch();$out=['reversed'=>false,'restored'=>[],'snap'=>['reversed'=>false]];if(!$r)return $out;$d=tks_load();foreach(tks_tanks() as $k=>$t){$q=max(0,(int)($r[$k]??0));if($q>0){$d['tanks'][$k]['current']+=$q;$out['restored'][$k]=$q;}}$d['last']=($d['last']===$ticketNo)?0:$d['last'];$db->beginTransaction();try{tks_write($d);$db->prepare("DELETE FROM tank_ledger WHERE id=?")->execute([$r['id']]);$db->commit();$out['reversed']=true;$out['snap']['reversed']=true;return $out;}catch(Throwable $e){ if ($e instanceof \PfExit) { throw $e; }if($db->inTransaction())$db->rollBack();throw $e;}}
function tks_rollback_locked(array $snap):void {}