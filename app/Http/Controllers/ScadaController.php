<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * SCADA Monitoring page (read-only view of tank readings).
 * Allowed roles: Administrator, Monitoring Officer, Fuel Operations Analyst.
 */
class ScadaController extends LegacyController
{
    protected array $libs = ['common_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            $pfPre = '';

            app_require_login();
            if (!app_is_admin() && !app_is_readonly_monitor()) {
                http_response_code(403);
                sec_audit('UNAUTHORIZED_ACCESS', 'FAILED');
                pf_exit('Access denied.');
            }

            return $this->page('scada', get_defined_vars(), 'SCADA Monitoring', 'scada');
        });
    }
}
