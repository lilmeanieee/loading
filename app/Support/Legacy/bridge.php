<?php
/*
 * Legacy bridge: lets the original procedural PA FUEL 118 code run unchanged inside a Laravel controller.
 *  - $_SESSION is a working copy of Laravel's session, copied in before the controller body and back out afterwards.
 *  - echo / header() / http_response_code() / exit are captured and turned into a normal Laravel response.
 */

class PfExit extends \Exception {}

function pf_exit($message = null): void
{
    if (is_string($message) || is_int($message)) { echo $message; }
    throw new PfExit();
}
function pf_self(): string { return '/' . ltrim(request()->path(), '/'); }
function pf_script_name(): string { return pf_self(); }
function pf_session_destroy(): void { $GLOBALS['__pf']['destroy'] = true; }
function pf_session_regenerate(): void { $GLOBALS['__pf']['regen'] = true; }

function pf_bridge_begin(\Illuminate\Http\Request $request): void
{
    date_default_timezone_set('Asia/Manila');
    $session = $request->session();
    $_SESSION = $session->all();
    $GLOBALS['__pf'] = ['destroy' => false, 'regen' => false, 'session' => $session];
    http_response_code(200);
    header_remove();
    // The original app ran with display_errors=0, so PHP warnings/notices/deprecations (e.g. an undefined array key) never stopped a page.
    // Laravel turns them into exceptions, so inside legacy pages they are only logged, as before.
    set_error_handler(function ($no, $str, $file, $line) {
        if (!(error_reporting() & $no)) { return false; }
        error_log('[PA FUEL legacy] ' . $str . ' in ' . $file . ':' . $line);
        return true;
    });
    $GLOBALS['__pf']['eh'] = true;
    /* Throw away anything already sitting in PHP's output buffers (stray text/whitespace/warnings printed before this point).
       Left in place it is sent IN FRONT of the page, which is harmless for HTML but makes .docx / .xlsx downloads unreadable
       ("file is corrupt"), because those are ZIP files that must start exactly with the bytes "PK". */
    while (ob_get_level() > 0) { @ob_end_clean(); }
    ob_start();
    $GLOBALS['__pf']['ob'] = ob_get_level();
}

function pf_bridge_abort(): void
{
    $pf = $GLOBALS['__pf'] ?? null;
    if (!$pf) { return; }
    if (!empty($pf['eh'])) { restore_error_handler(); $GLOBALS['__pf']['eh'] = false; }
    while (ob_get_level() >= $pf['ob']) { ob_end_clean(); }
    header_remove();
}

function pf_bridge_finish($result): \Symfony\Component\HttpFoundation\Response
{
    $pf = $GLOBALS['__pf'];
    if (!empty($pf['eh'])) { restore_error_handler(); $GLOBALS['__pf']['eh'] = false; }
    $body = '';
    while (ob_get_level() >= $pf['ob']) { $body = ob_get_clean() . $body; }

    // --- session write-back ---
    $session = $pf['session'];
    $keep = ['_token', '_previous', '_flash', '_old_input'];
    $new = is_array($_SESSION ?? null) ? $_SESSION : [];
    if ($pf['destroy']) {
        $session->invalidate();
    } else {
        foreach (array_keys($session->all()) as $k) {
            if (!array_key_exists($k, $new) && !in_array($k, $keep, true)) { $session->forget($k); }
        }
        foreach ($new as $k => $v) { $session->put($k, $v); }
        if ($pf['regen']) { $session->regenerate(); }
    }

    // --- response ---
    $headers = [];
    foreach (headers_list() as $line) {
        $p = strpos($line, ':');
        if ($p === false) { continue; }
        $name = trim(substr($line, 0, $p));
        if (in_array(strtolower($name), ['x-powered-by', 'set-cookie'], true)) { continue; }
        $headers[] = [$name, trim(substr($line, $p + 1))];
    }
    $code = (int) (http_response_code() ?: 200);
    header_remove();
    http_response_code(200);

    if ($result instanceof \Symfony\Component\HttpFoundation\Response) { return $result; }
    if (is_string($result)) { $body .= $result; }

    $hasLocation = false;
    foreach ($headers as $h) { if (strtolower($h[0]) === 'location') { $hasLocation = true; } }
    if ($hasLocation && $code < 300) { $code = 302; }

    $response = new \Illuminate\Http\Response($body, $code);
    foreach ($headers as $h) { $response->headers->set($h[0], $h[1], false); }
    if (!$response->headers->has('Cache-Control')) { $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate'); }
    return $response;
}
