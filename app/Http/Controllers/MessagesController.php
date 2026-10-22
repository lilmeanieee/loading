<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Throwable;

class MessagesController extends LegacyController
{
    protected array $libs = ['common_lib'];

    public function index(Request $request)
    {
        $this->boot();
        require_once app_path('Support/Legacy/pages/messages.php');
        return $this->run($request, function () use ($request) {
            $pfPre = '';

            app_require_login();
            $db = pafuel_db();
            $me = (string)($_SESSION['user_id'] ?? '');
            $admin = app_is_admin();

            /* ------------------------------------------------- schema safety (once per session) */
            if (empty($_SESSION['pf_msg_schema'])) {
                try {
                    $col = $db->query("SHOW COLUMNS FROM app_messages LIKE 'attachment_path'")->fetch();
                    if (!$col) $db->exec("ALTER TABLE app_messages ADD COLUMN attachment_path VARCHAR(255) NULL AFTER message_body");
                    foreach (["edited_at" => "DATETIME NULL", "unsent_at" => "DATETIME NULL"] as $colName => $definition) {
                        $check = $db->query("SHOW COLUMNS FROM app_messages LIKE " . $db->quote($colName))->fetch();
                        if (!$check) $db->exec("ALTER TABLE app_messages ADD COLUMN `$colName` $definition");
                    }
                    $db->exec("CREATE TABLE IF NOT EXISTS app_message_hidden (message_id BIGINT NOT NULL, username VARCHAR(190) NOT NULL, hidden_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(message_id,username), INDEX(username)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                    $_SESSION['pf_msg_schema'] = 1;
                } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL message schema: ' . $e->getMessage()); }
            }

            /* ------------------------------------------------------- authorised image download */
            if (isset($_GET['image'])) {
                $id = filter_var($_GET['image'], FILTER_VALIDATE_INT);
                if (!$id || $id < 1) { http_response_code(404); pf_exit('Image not found.'); }
                $st = $db->prepare("SELECT sender_username,recipient_username,attachment_path FROM app_messages WHERE id=? LIMIT 1");
                $st->execute([$id]); $im = $st->fetch();
                if (!$im || (strcasecmp($im['sender_username'], $me) !== 0 && strcasecmp($im['recipient_username'], $me) !== 0) || empty($im['attachment_path'])) { http_response_code(404); pf_exit('Image not found.'); }
                $base = realpath(APP_DATA . '/message_uploads'); $file = $base ? realpath($base . DIRECTORY_SEPARATOR . basename($im['attachment_path'])) : false;
                if (!$base || !$file || strpos($file, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) { http_response_code(404); pf_exit('Image not found.'); }
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
                if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) { http_response_code(415); pf_exit('Unsupported image.'); }
                header('Content-Type: ' . $mime); header('Content-Length: ' . filesize($file)); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=300'); readfile($file); pf_exit();
            }

            $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');

            /* ----------------------------------------- lightweight unread count (all other pages) */
            if (isset($_GET['unread'])) {
                try {
                    $gs = pf_sig_global($db, $me);
                    $out = ['ok' => true, 'unread' => $gs[1], 'g' => $gs[0]];
                    if (($_GET['g'] ?? '') !== $gs[0]) $out['pop'] = pf_unread_popup_items($db, $me);
                    pf_json($out);
                } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL unread poll: ' . $e->getMessage()); pf_json(['ok' => false], 500); }
            }

            /* ----------------------------------------------------------- conversation selection */
            $allowed = pf_contacts($db, $admin, $me);
            $target = trim((string)($_GET['to'] ?? $_POST['to'] ?? ''));
            if ($target !== '' && !isset($allowed[strtolower($target)])) {
                if ($isAjax || isset($_GET['poll']) || isset($_GET['older'])) pf_json(['ok' => false, 'msg' => 'This conversation is not available to your account.'], 403);
                http_response_code(403);
                pf_exit('This conversation is not available to your account.');
            }
            $targetUser = $target !== '' ? (string)$allowed[strtolower($target)]['username'] : '';

            /* ------------------------------------------------------------- live poll (JSON) */
            if (isset($_GET['poll'])) {
                try {
                    $force = !empty($_GET['force']);
                    if ($targetUser !== '' && !empty($_GET['vis'])) {
                        $st = $db->prepare('UPDATE app_messages SET read_at=NOW() WHERE sender_username=? AND recipient_username=? AND read_at IS NULL');
                        $st->execute([$targetUser, $me]);
                    }
                    $gs = pf_sig_global($db, $me);
                    $out = ['ok' => true, 'gsig' => $gs[0], 'unread' => $gs[1]];
                    if ($force || ($_GET['gsig'] ?? '') !== $gs[0]) {
                        $conv = pf_build_convs($db, $me, $allowed, $targetUser);
                        $out['list'] = $conv[0];
                        $out['pop'] = pf_unread_popup_items($db, $me);
                    }
                    if ($targetUser !== '') {
                        $as = pf_sig_active($db, $me, $targetUser);
                        $out['asig'] = $as;
                        /*
                         * Always send the active conversation's latest HTML during live polling.
                         * This is a deliberate fallback for shared hosting / MySQL timestamp or
                         * signature edge cases that previously made users refresh the page to
                         * see incoming messages. The result is bounded by PF_MSG_MAX_REFRESH.
                         */
                        $limit = max(PF_MSG_PAGE, min(PF_MSG_MAX_REFRESH, (int)($_GET['limit'] ?? PF_MSG_PAGE)));
                        $res = pf_fetch_messages($db, $me, $targetUser, $limit);
                        $out['html'] = pf_render_messages($res[0], $me, $targetUser);
                        $out['more'] = $res[1];
                    }
                    pf_json($out);
                } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL message poll: ' . $e->getMessage()); pf_json(['ok' => false], 500); }
            }

            /* ------------------------------------------------------- older messages (JSON) */
            if (isset($_GET['older'])) {
                $at = (string)($_GET['at'] ?? '');
                $bid = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
                if ($targetUser === '' || !$bid || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $at)) pf_json(['ok' => false], 400);
                try {
                    $res = pf_fetch_messages($db, $me, $targetUser, PF_MSG_PAGE, [$at, $bid]);
                    pf_json(['ok' => true, 'html' => pf_render_messages($res[0], $me, $targetUser), 'more' => $res[1]]);
                } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL older messages: ' . $e->getMessage()); pf_json(['ok' => false], 500); }
            }

            /* ------------------------------------------------------------------ POST actions */
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!app_csrf_ok()) {
                    if ($isAjax) pf_json(['ok' => false, 'msg' => 'Invalid request token. Refresh the page and try again.'], 400);
                    http_response_code(400);
                    pf_exit('Invalid request token. Refresh the page and try again.');
                }
                try { $res = pf_handle_post($db, $me, $targetUser); }
                catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; } error_log('PA FUEL message post: ' . $e->getMessage()); $res = [false, 'The request could not be completed.']; }
                if ($isAjax) pf_json(['ok' => $res[0], 'msg' => $res[1]], $res[0] ? 200 : 422);
                app_flash($res[1], $res[0] ? 'ok' : 'err');
                app_go('messages.php' . ($targetUser !== '' ? '?to=' . rawurlencode($targetUser) : ''));
            }

            /* ---------------------------------------------------------------------- page data */
            $messages = []; $hasMore = false; $gsig = ''; $asig = ''; $convHtml = ''; $firstUser = ''; $unread = 0; $loadError = false;
            try {
                if ($targetUser !== '') {
                    $st = $db->prepare('UPDATE app_messages SET read_at=NOW() WHERE sender_username=? AND recipient_username=? AND read_at IS NULL');
                    $st->execute([$targetUser, $me]);
                    $res = pf_fetch_messages($db, $me, $targetUser, PF_MSG_PAGE);
                    $messages = $res[0]; $hasMore = $res[1];
                    $asig = pf_sig_active($db, $me, $targetUser);
                }
                $gs = pf_sig_global($db, $me); $gsig = $gs[0]; $unread = $gs[1];
                $conv = pf_build_convs($db, $me, $allowed, $targetUser);
                $convHtml = $conv[0]; $firstUser = $conv[1];
            } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
                error_log('PA FUEL messages page: ' . $e->getMessage());
                $loadError = true;
            }
            $tu = $targetUser !== '' ? $allowed[strtolower($targetUser)] : null;
            $tuName = $tu ? (string)($tu['full_name'] ?: $tu['username']) : '';
            $cfg = [
                'to' => $targetUser,
                'gsig' => $gsig,
                'asig' => $asig,
                'first' => ($targetUser === '' && $firstUser !== '') ? 'messages.php?to=' . rawurlencode($firstUser) : '',
            ];

            $pfPre .= app_flash_html();
            return $this->page('messages', get_defined_vars(), 'Messages', 'messages');
        });
    }
}
