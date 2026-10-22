<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AccountController extends LegacyController
{
    protected array $libs = ['common_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            $pfPre = '';

            app_require_login();

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!app_csrf_ok()) {
                    http_response_code(400);
                    pf_exit('Invalid request.');
                }

                $cur  = (string)($_POST['current'] ?? '');
                $new  = (string)($_POST['new'] ?? '');
                $conf = (string)($_POST['confirm'] ?? '');

                $res = app_users_locked(function () use ($cur, $new, $conf) {
                    $users = app_users_load();
                    $k = strtolower((string)$_SESSION['user_id']);

                    if (!isset($users[$k]) ||
                        !password_verify($cur, $users[$k]['hash'])) {
                        return 'Current password is incorrect.';
                    }

                    if (strlen($new) < 6) {
                        return 'New password must be at least 6 characters.';
                    }

                    if ($new !== $conf) {
                        return 'New passwords do not match.';
                    }

                    $users[$k]['hash'] = password_hash($new, PASSWORD_DEFAULT);
                    app_users_save($users);
                    sec_audit('PASSWORD_CHANGED', 'SUCCESS', $k);

                    return null;
                });

                if ($res) {
                    app_flash($res, 'err');
                } else {
                    app_flash('Password changed successfully.');
                }

                app_go('account.php');
            }


            $pfPre .= app_flash_html();
            return $this->page('account', get_defined_vars(), 'Change Password', 'account');
        });
    }
}
