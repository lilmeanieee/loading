<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Throwable;

class LogoutController extends LegacyController
{
    protected array $libs = ['common_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            app_require_login();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !app_csrf_ok()) { http_response_code(400); pf_exit('Invalid request.'); }
            $user=(string)($_SESSION['user_id']??'');
            sec_audit('LOGOUT','SUCCESS',$user);
            try { $st=pafuel_db()->prepare('DELETE FROM user_presence WHERE LOWER(username)=LOWER(?)'); $st->execute([$user]); } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL presence logout update: '.$e->getMessage()); }
            $_SESSION=[]; if (true) { pf_session_destroy(); } app_go('login.php');
            return null;
        });
    }
}
