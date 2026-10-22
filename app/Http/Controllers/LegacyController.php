<?php

namespace App\Http\Controllers;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Base class for the migrated PA FUEL 118 pages.
 * The original page logic is kept verbatim inside each controller's closure (same SQL, same rules);
 * only the HTML moved out to resources/views.
 */
abstract class LegacyController extends Controller
{
    /** Legacy library files (app/Support/Legacy/<name>.php) this page needs. */
    protected array $libs = ['common_lib'];

    private static bool $booted = false;

    protected function boot(): void
    {
        if (!self::$booted) {
            $dir = app_path('Support/Legacy');
            @mkdir(storage_path('app/pafuel'), 0775, true);
            if (!defined('PF_PUBLIC')) { define('PF_PUBLIC', public_path()); }
            require_once $dir . '/bridge.php';
            self::$booted = true;
        }
        foreach ($this->libs as $lib) {
            require_once app_path('Support/Legacy/' . $lib . '.php');
        }
    }

    /** Run a legacy page body and convert whatever it echoes / exits with into a Laravel response. */
    protected function run(Request $request, Closure $body)
    {
        $this->boot();
        pf_bridge_begin($request);
        try {
            $result = $body();
        } catch (\PfExit $e) {
            $result = null;
        } catch (\Throwable $e) {
            pf_bridge_abort();
            throw $e;
        }
        return pf_bridge_finish($result);
    }

    /** Render a Blade view. Pass $title/$active to wrap it in the sidebar layout. */
    protected function page(string $view, array $vars, ?string $title = null, ?string $active = null): string
    {
        if ($title !== null) {
            $vars = array_merge($vars, ['pfTitle' => $title, 'pfActive' => (string) $active], pf_layout_data($title, (string) $active));
        }
        return view($view, $vars)->render();
    }
}
