<?php
/* =========================================================================
   PA FUEL 118 - TMR attachments (vessel receipts)
   The FILES are kept on disk, never in the database. One folder per vessel receipt (tank movement):
       storage/app/pafuel/tmr_uploads/<year>/<voyage no>_<vessel name>_<date>/<file name>
       example: tmr_uploads/2026/V-12_MT SAMPLE_2026-12-07/delivery receipt.pdf
   (year and date are the date of the tank movement; the folder is blocked from the web by .htaccess)
   The database (table tmr_event_files) only keeps the path and the file's details:
       event_id (the vessel receipt), original name, stored path, type, size, who / when.
   Allowed: PDF, JPG, PNG, Word (doc, docx), Excel (xls, xlsx). 5 MB per file, up to 20 files per vessel receipt.
   Files are opened through tmr_file.php (login + role checked), never from a public path.
   Loaded by tmr_core.php.
   ========================================================================= */

const TMR_FILE_DIR = APP_DATA . '/tmr_uploads';
const TMR_FILE_MAX = 5242880;     /* 5 MB per file */
const TMR_FILE_CAP = 20;          /* files per vessel receipt */

const TMR_FILE_TYPES = [
    'pdf'  => ['mimes' => ['application/pdf'], 'magic' => "%PDF", 'send' => 'application/pdf'],
    'jpg'  => ['mimes' => ['image/jpeg'], 'magic' => "\xFF\xD8\xFF", 'send' => 'image/jpeg'],
    'jpeg' => ['mimes' => ['image/jpeg'], 'magic' => "\xFF\xD8\xFF", 'send' => 'image/jpeg'],
    'png'  => ['mimes' => ['image/png'], 'magic' => "\x89PNG", 'send' => 'image/png'],
    'doc'  => ['mimes' => ['application/msword', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream', 'application/vnd.ms-office'], 'magic' => "\xD0\xCF\x11\xE0", 'send' => 'application/msword'],
    'docx' => ['mimes' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream', 'application/x-zip-compressed'], 'magic' => "PK", 'send' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    'xls'  => ['mimes' => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream', 'application/vnd.ms-office'], 'magic' => "\xD0\xCF\x11\xE0", 'send' => 'application/vnd.ms-excel'],
    'xlsx' => ['mimes' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream', 'application/x-zip-compressed'], 'magic' => "PK", 'send' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
];

function tmr_files_init(): void {
    static $done = false; if ($done) { return; }
    /* CREATE / ALTER TABLE commit the open transaction in MySQL, which would break a TMR save that is in progress: never run them inside one */
    if (pafuel_db()->inTransaction()) { return; }
    pafuel_db()->exec("CREATE TABLE IF NOT EXISTS tmr_event_files (
        file_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        event_id INT UNSIGNED NOT NULL,
        orig_name VARCHAR(120) NOT NULL,
        stored_path VARCHAR(400) NOT NULL,
        ext VARCHAR(8) NOT NULL,
        size_bytes INT UNSIGNED NOT NULL DEFAULT 0,
        uploaded_by VARCHAR(60) NOT NULL DEFAULT '',
        uploaded_at DATETIME NOT NULL,
        KEY idx_event (event_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    try {   /* paths are longer now (year/voyage_vessel_date/file name) */
        $c = pafuel_db()->query("SHOW COLUMNS FROM tmr_event_files LIKE 'stored_path'")->fetch(PDO::FETCH_ASSOC);
        if ($c && stripos((string)$c['Type'], '400') === false) { pafuel_db()->exec("ALTER TABLE tmr_event_files MODIFY stored_path VARCHAR(400) NOT NULL"); }
    } catch (Throwable $e) { error_log('[PA FUEL tmr_event_files] ' . $e->getMessage()); }
    $done = true;
}

function tmr_file_safe_name(string $n): string {
    $n = basename(str_replace('\\', '/', $n));
    $n = preg_replace('/[^A-Za-z0-9._\- ]+/', '_', $n);
    $n = preg_replace('/\.{2,}/', '.', (string)$n);
    $n = trim((string)$n, " .");
    if ($n === '') { return 'file'; }
    return function_exists('mb_substr') ? mb_substr($n, 0, 100) : substr($n, 0, 100);
}

/* Checks every uploaded file of $_FILES[$field] (name="files[]"). Nothing is moved here. Returns [list, error|null]. */
function tmr_files_validate(string $field = 'files'): array {
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) { return [[], null]; }
    $f = $_FILES[$field]; $ok = []; $n = count($f['name']);
    for ($i = 0; $i < $n; $i++) {
        $err = (int)($f['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) { continue; }
        $orig = tmr_file_safe_name((string)($f['name'][$i] ?? ''));
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) { return [[], '"' . $orig . '" is larger than the server allows. Maximum size is 5 MB per file.']; }
        if ($err !== UPLOAD_ERR_OK) { return [[], '"' . $orig . '" could not be uploaded (error ' . $err . ').']; }
        if (count($ok) >= TMR_FILE_CAP) { return [[], 'You can attach at most ' . TMR_FILE_CAP . ' files to one vessel receipt.']; }
        $tmp = (string)$f['tmp_name'][$i]; $size = (int)$f['size'][$i];
        if (!is_uploaded_file($tmp)) { return [[], 'Invalid upload.']; }
        if ($size < 1 || $size > TMR_FILE_MAX) { return [[], '"' . $orig . '" must be between 1 byte and 5 MB.']; }
        if (preg_match('/\.(php\d?|phtml|phar|exe|dll|bat|cmd|com|sh|js|jsx|html?|htaccess|vbs|ps1|jar|msi|scr|asp|aspx|cgi|pl|py)(\.|$)/i', $orig)) { return [[], '"' . $orig . '": this file type is not allowed.']; }
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!isset(TMR_FILE_TYPES[$ext])) { return [[], '"' . $orig . '": only PDF, JPG, PNG, Word (DOC, DOCX) and Excel (XLS, XLSX) files are allowed.']; }
        $fh = fopen($tmp, 'rb'); $head = $fh ? (string)fread($fh, 8) : ''; if ($fh) { fclose($fh); }
        $magic = TMR_FILE_TYPES[$ext]['magic'];
        if (substr($head, 0, strlen($magic)) !== $magic) { return [[], '"' . $orig . '": the file content does not match its type.']; }
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE); $mime = $fi ? (string)finfo_file($fi, $tmp) : ''; if ($fi) { finfo_close($fi); }
            if ($mime !== '' && !in_array($mime, TMR_FILE_TYPES[$ext]['mimes'], true)) { return [[], '"' . $orig . '": unexpected file type (' . $mime . ').']; }
        }
        $ok[] = ['tmp' => $tmp, 'orig' => $orig, 'ext' => $ext, 'size' => $size];
    }
    return [$ok, null];
}

/* One name part of the folder: letters, digits, space . _ - only */
function tmr_folder_part(string $v, int $max): string {
    $v = preg_replace('/[^A-Za-z0-9._\- ]+/', '_', trim($v));
    $v = trim((string)preg_replace('/\.{2,}/', '.', (string)$v), " .");
    return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}

/* Moves the validated files into tmr_uploads/<year>/<voyage no>_<vessel name>_<date>/ (one folder for the tank movement) and records the path of each file.
   Returns an error text or null. */
function tmr_files_attach(int $eventId, array $files, string $user): ?string {
    if (!$files) { return null; }
    tmr_files_init();
    $db = pafuel_db();
    $q = $db->prepare('SELECT e.event_date, r.vessel, r.voyage_no FROM tmr_event e LEFT JOIN tmr_receipt r ON r.event_id = e.event_id WHERE e.event_id = ?');
    $q->execute([$eventId]); $ev = $q->fetch(PDO::FETCH_ASSOC);
    if (!$ev) { return 'The vessel receipt could not be found.'; }
    $date = substr((string)$ev['event_date'], 0, 10); $year = substr($date, 0, 4);
    $voy = tmr_folder_part((string)($ev['voyage_no'] ?? ''), 30); $ves = tmr_folder_part((string)($ev['vessel'] ?? ''), 40);
    $folder = ($voy !== '' ? $voy : 'NO VOYAGE') . '_' . ($ves !== '' ? $ves : 'NO VESSEL') . '_' . $date;
    $sub = $year . '/' . $folder; $dir = TMR_FILE_DIR . '/' . $sub;
    $madeDir = !is_dir($dir);
    if ($madeDir && !@mkdir($dir, 0775, true) && !is_dir($dir)) { return 'The upload folder could not be created.'; }
    @file_put_contents(TMR_FILE_DIR . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    @file_put_contents(TMR_FILE_DIR . '/index.html', '');
    $moved = [];
    $ins = $db->prepare('INSERT INTO tmr_event_files (event_id, orig_name, stored_path, ext, size_bytes, uploaded_by, uploaded_at) VALUES (?,?,?,?,?,?,?)');
    $now = date('Y-m-d H:i:s');
    try {
        foreach ($files as $u) {
            $base = pathinfo($u['orig'], PATHINFO_FILENAME); $ext = $u['ext'];
            if (preg_match('/^(con|prn|aux|nul|com\d|lpt\d)$/i', $base)) { $base = '_' . $base; }
            $name = $base . '.' . $ext; $n = 2;
            while (file_exists($dir . '/' . $name)) { $name = $base . '_' . $n . '.' . $ext; $n++; }
            if (!move_uploaded_file($u['tmp'], $dir . '/' . $name)) { throw new RuntimeException('A file could not be saved.'); }
            @chmod($dir . '/' . $name, 0640);
            $moved[] = $dir . '/' . $name;
            $ins->execute([$eventId, mb_substr($u['orig'], 0, 120), $sub . '/' . $name, $ext, $u['size'], mb_substr($user, 0, 60), $now]);
        }
    } catch (Throwable $e) {
        foreach ($moved as $m) { @unlink($m); }
        if ($madeDir) { @rmdir($dir); }
        $db->prepare('DELETE FROM tmr_event_files WHERE event_id = ? AND uploaded_at = ?')->execute([$eventId, $now]);
        return $e->getMessage();
    }
    return null;
}

/* [event_id => [ ['id', 'name', 'size', 'ext'], ... ]] for the given vessel receipts */
function tmr_files_map(array $eventIds): array {
    $eventIds = array_values(array_unique(array_map('intval', $eventIds)));
    if (!$eventIds) { return []; }
    tmr_files_init(); $out = [];
    try {
        foreach (array_chunk($eventIds, 400) as $chunk) {
            $q = pafuel_db()->prepare('SELECT file_id, event_id, orig_name, ext, size_bytes FROM tmr_event_files WHERE event_id IN (' . implode(',', array_fill(0, count($chunk), '?')) . ') ORDER BY file_id');
            $q->execute($chunk);
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $out[(int)$r['event_id']][] = ['id' => (int)$r['file_id'], 'name' => (string)$r['orig_name'], 'ext' => (string)$r['ext'], 'size' => (int)$r['size_bytes']];
            }
        }
    } catch (Throwable $e) { error_log('[PA FUEL tmr_event_files] ' . $e->getMessage()); return []; }   /* the attachments table is not there yet: no files to show */
    return $out;
}

/* Streams one stored file (images and PDFs open in the browser, Word / Excel download). Returns false when it does not exist. */
function tmr_files_stream(int $fileId): bool {
    tmr_files_init();
    $q = pafuel_db()->prepare('SELECT orig_name, stored_path, ext FROM tmr_event_files WHERE file_id = ?');
    $q->execute([$fileId]); $r = $q->fetch(PDO::FETCH_ASSOC);
    if (!$r) { return false; }
    $rel = (string)$r['stored_path'];
    if ($rel === '' || strpos($rel, '..') !== false || $rel[0] === '/' || strpos($rel, "\0") !== false) { return false; }
    $path = TMR_FILE_DIR . '/' . $rel; $real = realpath($path); $root = realpath(TMR_FILE_DIR);
    if ($real === false || $root === false || strpos($real, $root . DIRECTORY_SEPARATOR) !== 0 || !is_file($real)) { return false; }
    $path = $real;
    $ext = (string)$r['ext']; $type = TMR_FILE_TYPES[$ext]['send'] ?? 'application/octet-stream';
    $inline = in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true);
    $name = str_replace(['"', "\r", "\n"], '', (string)$r['orig_name']);
    header('Content-Type: ' . $type);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($path);
    return true;
}