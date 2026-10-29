<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AuthorityDocController extends LegacyController
{
    protected array $libs = ['common_lib', 'authority_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            app_require_login();
            if (!app_is_admin() && !app_is_operator() && !app_is_staff()) { http_response_code(403); pf_exit('Not allowed.'); }

            $req = auth_find(auth_load(), (string)($_GET['id'] ?? ''));
            if (!$req || !auth_can_view($req)) { http_response_code(404); pf_exit('Request not found.'); }

            /* One sheet per company (tab). Older requests have a single company = the request itself. */
            $cos = !empty($req['companies']) ? array_values((array)$req['companies']) : [$req];
            $cotSplit = count($cos) > 1 ? auth_cot_split($req) : [];
            $sheets = [];
            foreach ($cos as $ci => $co) {
                $rows = $co['products'] ?? [];
                /* COT# / Remarks are generated from the compartment allocation (allocated volume, not capacity); with several companies each sheet shows only its own share.
                   Older requests fall back to their saved text lines. */
                $rems = [];
                if (!empty($req['compartments'])) { foreach ((count($cos) > 1 ? ($cotSplit[$ci] ?? []) : auth_cot_lines($req)) as $ln) { $rems[] = $ln; } }
                else { foreach (($req['remarks'] ?? []) as $i => $r) { $rems[] = ($i + 1) . '- ' . ($r['liters'] !== null ? auth_fmt_liters($r['liters']) . ' L= ' : '') . strtoupper((string)$r['text']); } }
                $sheets[] = ['co' => $co, 'rows' => $rows, 'rems' => $rems, 'lines' => max(7, count($rows), count($rems)),
                             'total' => $co['total_volume'] ?? $req['total_volume']];
            }
            $dash  = function (string $s): string { return $s !== '' ? h($s) : '&nbsp;'; };
            $pdfName = 'Authority-to-Withdraw-' . preg_replace('/[^A-Za-z0-9\-]+/', '-', implode('-', array_column($cos, 'control_no'))) . '.pdf';
            $back = (app_is_admin() || app_is_operator()) ? 'authority_requests.php?id=' . urlencode($req['id']) : 'authority_withdraw.php';
            return $this->page('authority_doc', get_defined_vars());
        });
    }
}