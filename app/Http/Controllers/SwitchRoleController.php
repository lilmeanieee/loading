<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Lets a Developer account choose which role's interface to view ("Viewing as" dropdown in the sidebar).
 * Only the database role decides who is a developer, so every other account is refused here.
 */
class SwitchRoleController extends LegacyController
{
    protected array $libs = ['common_lib'];

    public function index(Request $request)
    {
        $this->boot();

        return $this->run($request, function () {
            app_require_login();

            if (! app_is_real_developer()) {
                http_response_code(403);
                sec_audit('UNAUTHORIZED_ACCESS', 'FAILED');
                pf_exit('Access denied.');
            }
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ! app_csrf_ok()) {
                http_response_code(400);
                pf_exit('Invalid request.');
            }

            $from = (string) ($_SESSION['role'] ?? 'developer');
            $to = (string) ($_POST['view_as'] ?? '');

            if ($to === 'developer') {
                unset($_SESSION['view_as']);
            } elseif (in_array($to, APP_VIEW_AS_ROLES, true)) {
                $_SESSION['view_as'] = $to;
            } else {
                app_go('dashboard.php');
            }

            sec_audit('DEV_VIEW_AS', 'SUCCESS', null, ['from' => $from, 'to' => $to]);
            app_go('dashboard.php');

            return null;
        });
    }
}