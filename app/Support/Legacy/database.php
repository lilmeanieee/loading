<?php
/* Database access for the legacy code: same PDO API as before, but the connection now comes from Laravel (.env DB_* values). */
function pafuel_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) { return $pdo; }
    $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    // Make MySQL NOW()/CURRENT_TIMESTAMP use Philippine local time for new records (unchanged from the original).
    $pdo->exec("SET time_zone = '+08:00'");
    return $pdo;
}
