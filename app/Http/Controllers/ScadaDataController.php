<?php

namespace App\Http\Controllers;

use App\Services\ScadaService;
use Illuminate\Http\Request;

/**
 * JSON feed for the SCADA Monitoring page (scada.php). Same login and role rules as the page itself:
 * Administrator, Monitoring Officer, Fuel Operations Analyst.
 */
class ScadaDataController extends LegacyController
{
    protected array $libs = ['common_lib'];

    public function index(Request $request, ScadaService $scada)
    {
        $this->boot();
        return $this->run($request, function () use ($scada) {
            app_require_login();
            if (!app_is_admin() && !app_is_readonly_monitor()) {
                return response()->json(['error' => 'forbidden'], 403);
            }
            return response()->json($scada->snapshot())->header('Cache-Control', 'no-store');
        });
    }
}