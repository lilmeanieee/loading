<?php
/* Page-level helper functions/constants moved out of messages.php */

const PF_MSG_PAGE = 50;

          /* messages loaded when a chat opens, and per "load older" click */
const PF_MSG_MAX_REFRESH = 300;

  /* most messages re-rendered by one live refresh */
const PF_PAIR = '((m.sender_username=? AND m.recipient_username=?) OR (m.sender_username=? AND m.recipient_username=?))';

/* ------------------------------------------------------------------ helpers */
function pf_json(array $d, int $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    pf_exit();
}

function pf_len(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s); }

function pf_cut(string $s, int $n): string {
    $s = trim((string)preg_replace('/\s+/u', ' ', $s));
    if (function_exists('mb_strimwidth')) return mb_strimwidth($s, 0, $n, '…', 'UTF-8');
    return strlen($s) > $n ? substr($s, 0, $n - 1) . '…' : $s;
}

function pf_initial(string $s): string {
    $s = trim($s);
    if ($s === '') return '?';
    if (function_exists('mb_substr') && function_exists('mb_strtoupper')) return mb_strtoupper(mb_substr($s, 0, 1, 'UTF-8'), 'UTF-8');
    return strtoupper(substr($s, 0, 1));
}

function pf_role_label(string $r): string {
    $r = strtolower($r);
    return $r === 'admin' ? 'Administrator' : ($r === 'staff' ? 'Staff' : ucfirst($r));
}

function pf_time_short(string $ts): string {
    $t = strtotime($ts);
    if (!$t) return '';
    $d = date('Y-m-d', $t);
    if ($d === date('Y-m-d')) return date('g:i A', $t);
    if ($d === date('Y-m-d', strtotime('-1 day'))) return 'Yesterday';
    return date(date('Y') === date('Y', $t) ? 'M j' : 'M j, Y', $t);
}

function pf_time_full(string $ts): string {
    $t = strtotime($ts);
    if (!$t) return $ts;
    if (date('Y-m-d', $t) === date('Y-m-d')) return date('g:i A', $t);
    return date(date('Y') === date('Y', $t) ? 'M j, g:i A' : 'M j, Y, g:i A', $t);
}

/* People the current account may message:
   - Every logged-in user can see and message every other account, regardless of role, active/inactive status, or online/offline state.
   - The current account is excluded from its own contact list. */
function pf_contacts(PDO $db, bool $admin, string $me): array {
    $out = [];
    $sql = "SELECT username, full_name, role
            FROM users
            ORDER BY full_name, username";
    foreach ($db->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $u) {
        $username = trim((string)($u['username'] ?? ''));
        if ($username === '' || strcasecmp($username, $me) === 0) continue;
        $key = strtolower($username);
        $out[$key] = $u;
    }
    return $out;
}

/* Newest $limit messages of one conversation (optionally older than a [created_at,id] cursor), returned oldest -> newest. */
function pf_fetch_messages(PDO $db, string $me, string $peer, int $limit, array $before = []): array {
    $sql = 'SELECT m.id,m.sender_username,m.recipient_username,m.message_body,m.attachment_path,m.created_at,m.read_at,m.edited_at,m.unsent_at '
         . 'FROM app_messages m LEFT JOIN app_message_hidden h ON h.message_id=m.id AND h.username=? '
         . 'WHERE h.message_id IS NULL AND ' . PF_PAIR;
    $p = [$me, $me, $peer, $peer, $me];
    if ($before) {
        $sql .= ' AND (m.created_at < ? OR (m.created_at = ? AND m.id < ?))';
        $p[] = $before[0]; $p[] = $before[0]; $p[] = (int)$before[1];
    }
    $sql .= ' ORDER BY m.created_at DESC, m.id DESC LIMIT ' . (int)($limit + 1);
    $st = $db->prepare($sql);
    $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    $more = count($rows) > $limit;
    if ($more) array_pop($rows);              /* drop the extra (oldest) probe row */
    return [array_reverse($rows), $more];     /* chronological: older above, newer below */
}

/* Cheap change signatures used by live polling. */
function pf_sig_global(PDO $db, string $me): array {
    $st = $db->prepare("SELECT COALESCE(MAX(id),0) a, COALESCE(MAX(edited_at),'') b, COALESCE(MAX(unsent_at),'') c, COALESCE(MAX(read_at),'') d, COALESCE(SUM(CASE WHEN recipient_username=? AND read_at IS NULL AND unsent_at IS NULL AND NOT EXISTS (SELECT 1 FROM app_message_hidden h WHERE h.message_id=app_messages.id AND h.username=?) THEN 1 ELSE 0 END),0) e FROM app_messages WHERE sender_username=? OR recipient_username=?");
    $st->execute([$me, $me, $me, $me]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return [implode('|', [$r['a'], $r['b'], $r['c'], $r['d'], $r['e']]), (int)$r['e']];
}

function pf_sig_active(PDO $db, string $me, string $peer): string {
    $st = $db->prepare("SELECT COUNT(*) n, COALESCE(MAX(m.id),0) a, COALESCE(MAX(m.edited_at),'') b, COALESCE(MAX(m.unsent_at),'') c, COALESCE(MAX(m.read_at),'') d FROM app_messages m LEFT JOIN app_message_hidden h ON h.message_id=m.id AND h.username=? WHERE h.message_id IS NULL AND " . PF_PAIR);
    $st->execute([$me, $me, $peer, $peer, $me]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return implode('|', [$r['n'], $r['a'], $r['b'], $r['c'], $r['d']]);
}

/* Conversation list: one entry per permitted contact, newest activity first. Returns [html, firstUsername]. */
function pf_build_convs(PDO $db, string $me, array $allowed, string $active): array {
    $last = [];
    if ($allowed) {
        /* Latest visible message per peer, ordered by created_at then id (fixed-width sortable key). */
        $st = $db->prepare("SELECT IF(m.sender_username=?,m.recipient_username,m.sender_username) AS peer, MAX(CONCAT(COALESCE(DATE_FORMAT(m.created_at,'%Y%m%d%H%i%s'),'00000000000000'),LPAD(m.id,20,'0'))) AS k FROM app_messages m LEFT JOIN app_message_hidden h ON h.message_id=m.id AND h.username=? WHERE h.message_id IS NULL AND (m.sender_username=? OR m.recipient_username=?) GROUP BY peer");
        $st->execute([$me, $me, $me, $me]);
        $ids = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $lk = strtolower((string)$r['peer']);
            if (!isset($allowed[$lk])) continue;
            $mid = (int)substr((string)$r['k'], 14);
            $last[$lk] = ['k' => (string)$r['k'], 'id' => $mid];
            $ids[] = $mid;
        }
        if ($ids) {
            $st = $db->prepare('SELECT id,sender_username,message_body,attachment_path,created_at,unsent_at FROM app_messages WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
            $st->execute($ids);
            $byId = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $m) $byId[(int)$m['id']] = $m;
            foreach ($last as $lk => $info) $last[$lk]['m'] = $byId[$info['id']] ?? null;
        }
    }
    $unread = [];
    $st = $db->prepare('SELECT m.sender_username, COUNT(DISTINCT m.id) c FROM app_messages m LEFT JOIN app_message_hidden h ON h.message_id=m.id AND h.username=? WHERE m.recipient_username=? AND m.read_at IS NULL AND m.unsent_at IS NULL AND h.message_id IS NULL GROUP BY m.sender_username');
    $st->execute([$me, $me]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $unread[strtolower((string)$r['sender_username'])] = (int)$r['c'];

    $items = [];
    foreach ($allowed as $lk => $u) {
        $items[] = ['u' => $u, 'k' => $last[$lk]['k'] ?? '', 'm' => $last[$lk]['m'] ?? null, 'n' => $unread[$lk] ?? 0];
    }
    usort($items, function ($a, $b) {
        if ($a['k'] !== $b['k']) {
            if ($a['k'] === '') return 1;           /* no messages yet -> after every active conversation */
            if ($b['k'] === '') return -1;
            return strcmp($b['k'], $a['k']);        /* newest first */
        }
        return strcasecmp(($a['u']['full_name'] ?: $a['u']['username']), ($b['u']['full_name'] ?: $b['u']['username']));
    });

    $html = '';
    $first = '';
    foreach ($items as $it) {
        $u = $it['u'];
        if ($first === '') $first = (string)$u['username'];
        $name = (string)($u['full_name'] ?: $u['username']);
        $m = $it['m'];
        $prev = 'No messages yet';
        $time = '';
        if ($m) {
            if (!empty($m['unsent_at'])) $prev = 'Message unsent';
            elseif (trim((string)$m['message_body']) !== '') $prev = (strcasecmp((string)$m['sender_username'], $me) === 0 ? 'You: ' : '') . pf_cut((string)$m['message_body'], 60);
            elseif (!empty($m['attachment_path'])) $prev = (strcasecmp((string)$m['sender_username'], $me) === 0 ? 'You: ' : '') . '📷 Photo';
            $time = pf_time_short((string)$m['created_at']);
        }
        $on = strcasecmp((string)$u['username'], $active) === 0;
        $html .= '<a class="mx-conv' . ($on ? ' on' : '') . ($it['n'] > 0 ? ' unread' : '') . '" href="messages.php?to=' . rawurlencode((string)$u['username']) . '" data-name="' . h(strtolower($name . ' ' . $u['username'])) . '"' . ($on ? ' aria-current="true"' : '') . '>'
              . '<span class="mx-av" aria-hidden="true">' . h(pf_initial($name)) . '</span>'
              . '<span class="mx-cbody"><span class="mx-crow"><b class="mx-cname">' . h($name) . '</b><time>' . h($time) . '</time></span>'
              . '<span class="mx-crow"><span class="mx-prev">' . h($prev) . '</span>' . ($it['n'] > 0 ? '<span class="mx-badge">' . ($it['n'] > 99 ? '99+' : (int)$it['n']) . '</span>' : '') . '</span>'
              . '<small class="mx-role">' . h(pf_role_label((string)$u['role'])) . ' · ' . h($u['username']) . '</small></span></a>';
    }
    return [$html, $first];
}

function pf_render_messages(array $rows, string $me, string $peer): string {
    $csrf = h(app_csrf());
    $to = h($peer);
    $out = '';
    foreach ($rows as $m) {
        $id = (int)$m['id'];
        $mine = strcasecmp((string)$m['sender_username'], $me) === 0;
        $unsent = !empty($m['unsent_at']);
        $body = (string)$m['message_body'];
        $hasBody = trim($body) !== '';
        $ts = (string)$m['created_at'];
        $out .= '<div class="mx-row ' . ($mine ? 'mine' : 'theirs') . '" data-id="' . $id . '" data-at="' . h($ts) . '"><div class="mx-bub">';
        if ($unsent) {
            $out .= '<div class="mx-unsent">This message was unsent.</div>';
        } else {
            if ($hasBody) $out .= '<div class="mx-text">' . h($body) . '</div>';
            if (!empty($m['attachment_path'])) $out .= '<a class="mx-img" href="messages.php?image=' . $id . '" target="_blank" rel="noopener"><img decoding="async" src="messages.php?image=' . $id . '" alt="Message attachment"></a>';
        }
        $out .= '<div class="mx-meta"><time title="' . h($ts) . '">' . h(pf_time_full($ts)) . '</time>';
        if (!$unsent && !empty($m['edited_at'])) $out .= '<span>· edited</span>';
        if ($mine && !$unsent && !empty($m['read_at'])) $out .= '<span class="mx-read">· Read ' . h(pf_time_short((string)$m['read_at'])) . '</span>';
        $out .= '</div>';
        $hid = '<input type="hidden" name="csrf" value="' . $csrf . '"><input type="hidden" name="to" value="' . $to . '"><input type="hidden" name="message_id" value="' . $id . '">';
        $menu = '';
        if ($mine && !$unsent && $hasBody) $menu .= '<form method="post" class="mx-act mx-edit">' . $hid . '<input type="hidden" name="message_action" value="edit"><input name="edit_body" maxlength="4000" value="' . h($body) . '" aria-label="Edit message"><button class="btn g" type="submit">Save edit</button></form>';
        if ($mine && !$unsent) $menu .= '<form method="post" class="mx-act" data-confirm="Unsend this message for everyone?">' . $hid . '<input type="hidden" name="message_action" value="unsend"><button class="btn r" type="submit">Unsend for everyone</button></form>';
        $menu .= '<form method="post" class="mx-act" data-confirm="Remove this message only from your view?">' . $hid . '<input type="hidden" name="message_action" value="delete_me"><button class="btn g" type="submit">Delete for me</button></form>';
        $out .= '<details class="mx-menu"><summary aria-label="Message options" title="Message options">⋯</summary><div class="mx-pop">' . $menu . '</div></details>';
        $out .= '</div></div>';
    }
    return $out;
}

/* Edit / unsend / delete-for-me / send. Returns [ok, message]. Authorization rules are unchanged. */
function pf_handle_post(PDO $db, string $me, string $targetUser): array {
    $action = (string)($_POST['message_action'] ?? 'send');
    if (in_array($action, ['edit', 'unsend', 'delete_me'], true)) {
        $mid = filter_var($_POST['message_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$mid || $targetUser === '') return [false, 'Invalid message action.'];
        $st = $db->prepare('SELECT * FROM app_messages WHERE id=? AND ((sender_username=? AND recipient_username=?) OR (sender_username=? AND recipient_username=?)) LIMIT 1');
        $st->execute([$mid, $me, $targetUser, $targetUser, $me]);
        $msg = $st->fetch(PDO::FETCH_ASSOC);
        if (!$msg) return [false, 'Message not found in this conversation.'];
        try {
            if ($action === 'edit') {
                if (strcasecmp($msg['sender_username'], $me) !== 0 || !empty($msg['unsent_at'])) throw new RuntimeException('Only your own sent messages can be edited.');
                $newBody = trim((string)($_POST['edit_body'] ?? ''));
                if ($newBody === '' || pf_len($newBody) > 4000) throw new RuntimeException('Edited message must contain 1–4,000 characters.');
                $up = $db->prepare('UPDATE app_messages SET message_body=?,edited_at=NOW() WHERE id=? AND sender_username=? AND unsent_at IS NULL');
                $up->execute([$newBody, $mid, $me]);
                return [true, 'Message edited.'];
            }
            if ($action === 'unsend') {
                if (strcasecmp($msg['sender_username'], $me) !== 0) throw new RuntimeException('You can only unsend your own messages.');
                if (empty($msg['unsent_at'])) {
                    /* read_at is also set so an unsent message can never leave a phantom unread badge behind */
                    $up = $db->prepare('UPDATE app_messages SET message_body=?,attachment_path=NULL,unsent_at=NOW(),edited_at=edited_at,read_at=COALESCE(read_at,NOW()) WHERE id=? AND sender_username=?');
                    $up->execute(['', $mid, $me]);
                    if (!empty($msg['attachment_path'])) {
                        $f = APP_DATA . '/message_uploads/' . basename($msg['attachment_path']);
                        if (is_file($f)) @unlink($f);
                    }
                }
                return [true, 'Message unsent for everyone.'];
            }
            $up = $db->prepare('INSERT IGNORE INTO app_message_hidden(message_id,username) VALUES(?,?)');
            $up->execute([$mid, $me]);
            return [true, 'Message removed from your view.'];
        } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
            if ($e instanceof RuntimeException) return [false, $e->getMessage()];
            error_log('PA FUEL message action: ' . $e->getMessage());
            return [false, 'Could not update the message. Please check the application log.'];
        }
    }

    /* send */
    $body = trim((string)($_POST['message'] ?? ''));
    $attachment = null;
    $upload = $_FILES['attachment'] ?? null;
    $hasFile = $upload && (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
    if ($targetUser === '' || ($body === '' && !$hasFile) || pf_len($body) > 4000) {
        return [false, 'Choose a recipient and enter a message (up to 4,000 characters) or attach an image.'];
    }
    try {
        if ($hasFile) {
            if (($upload['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('Image upload failed. Please try again.');
            if ((int)($upload['size'] ?? 0) > 5 * 1024 * 1024) throw new RuntimeException('Images must be 5 MB or smaller.');
            $tmp = (string)($upload['tmp_name'] ?? '');
            if (!is_uploaded_file($tmp)) throw new RuntimeException('Invalid uploaded file.');
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            $exts = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($exts[$mime])) throw new RuntimeException('Use a JPG, PNG, or WEBP image.');
            $dir = APP_DATA . '/message_uploads';
            if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) throw new RuntimeException('Could not prepare secure image storage.');
            if (!file_exists($dir . '/.htaccess')) file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
            $attachment = bin2hex(random_bytes(20)) . '.' . $exts[$mime];
            if (!move_uploaded_file($tmp, $dir . '/' . $attachment)) throw new RuntimeException('Could not save the uploaded image.');
        }
        $st = $db->prepare('INSERT INTO app_messages(sender_username,recipient_username,message_body,attachment_path,created_at) VALUES(?,?,?,?,NOW())');
        $st->execute([$me, $targetUser, $body, $attachment]);
        return [true, 'Message sent.'];
    } catch (Throwable $e) { if ($e instanceof \PfExit) { throw $e; }
        if ($attachment && is_file(APP_DATA . '/message_uploads/' . $attachment)) @unlink(APP_DATA . '/message_uploads/' . $attachment);
        error_log('PA FUEL message send/upload: ' . $e->getMessage());
        return [false, $e instanceof RuntimeException ? $e->getMessage() : 'The message could not be saved. Please contact the administrator.'];
    }
}
