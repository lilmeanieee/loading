<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AuthorityFileController extends LegacyController
{
    protected array $libs = ['common_lib', 'authority_lib'];

    public function index(Request $request)
    {
        $this->boot();
        return $this->run($request, function () use ($request) {
            app_require_login();
            if (!app_is_admin() && !app_is_operator() && !app_is_staff()) { http_response_code(403); pf_exit('Not allowed.'); }

            $req = auth_find(auth_load(), (string)($_GET['id'] ?? ''));
            if (!$req || !auth_can_view($req)) { http_response_code(404); pf_exit('File not found.'); }
            $n = (int)($_GET['n'] ?? -1);
            $doc = $req['documents'][$n] ?? null;
            if (!$doc || !preg_match('/^[a-f0-9]{32}\.(pdf|doc|docx|jpg|jpeg|png)$/', (string)$doc['stored'])) { http_response_code(404); pf_exit('File not found.'); }
            $path = AUTH_UPLOAD_DIR . '/' . $doc['stored'];
            if (!is_file($path)) { http_response_code(404); pf_exit('File not found.'); }

            $types = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                      'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            $ext = strtolower((string)$doc['ext']);
            $inline = in_array($ext, ['pdf', 'png', 'jpg', 'jpeg'], true) && !empty($_GET['view']);
            $fname = str_replace('"', '', auth_safe_name((string)$doc['name']));

            header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
            header('Content-Length: ' . filesize($path));
            header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $fname . '"');
            header('X-Content-Type-Options: nosniff');
            header("Content-Security-Policy: sandbox; default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'");
            header('Cache-Control: private, no-store');
            readfile($path);
            pf_exit();
            return null;
        });
    }
}
