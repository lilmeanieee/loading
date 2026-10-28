<?php

namespace App\Http\Middleware;

use App\Services\ScadaService;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authorises calls from the SCADA side: HTTPS (production), a valid non-revoked token, and an optional IP allow-list.
 * Tokens are created with: php artisan scada:token create "Name"
 */
class ScadaApiAuth
{
    public function __construct(private ScadaService $scada)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (config('scada.require_https') && !$request->isSecure()) {
            return $this->deny(403, 'https_required', 'This endpoint only accepts HTTPS requests.');
        }

        $plain = $request->bearerToken() ?: $request->header('X-API-Key');
        if (!is_string($plain) || $plain === '') {
            return $this->deny(401, 'missing_token', 'Send the API token as "Authorization: Bearer <token>".');
        }

        $row = DB::table('scada_api_tokens')->where('token_hash', hash('sha256', $plain))->first();
        $nowStr = Carbon::now('UTC')->format('Y-m-d H:i:s');

        if (!$row || $row->revoked_at !== null || ($row->expires_at !== null && $row->expires_at < $nowStr)) {
            $this->scada->logAuthFailure($request->ip(), 'Rejected: invalid, revoked or expired API token');
            return $this->deny(401, 'invalid_token', 'The API token is invalid, revoked or expired.');
        }

        $allowed = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) $row->allowed_ips) ?: [])));
        if ($allowed && !IpUtils::checkIp((string) $request->ip(), $allowed)) {
            $this->scada->logAuthFailure($request->ip(), 'Rejected: IP ' . $request->ip() . ' is not on the allowed list for token "' . $row->name . '"');
            return $this->deny(403, 'ip_not_allowed', 'This IP address is not allowed to use this token.');
        }

        // Record usage at most once a minute (or when the IP changes).
        $minuteAgo = Carbon::now('UTC')->subMinute()->format('Y-m-d H:i:s');
        if ($row->last_used_at === null || $row->last_used_at < $minuteAgo || $row->last_used_ip !== $request->ip()) {
            DB::table('scada_api_tokens')->where('id', $row->id)->update(['last_used_at' => $nowStr, 'last_used_ip' => $request->ip()]);
        }

        $request->attributes->set('scada_token_id', (int) $row->id);
        return $next($request);
    }

    private function deny(int $status, string $code, string $message): Response
    {
        $headers = $status === 401 ? ['WWW-Authenticate' => 'Bearer realm="PA FUEL 118 SCADA"'] : [];
        return response()->json(['ok' => false, 'error' => $code, 'message' => $message], $status, $headers);
    }
}