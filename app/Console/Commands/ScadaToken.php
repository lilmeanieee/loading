<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ScadaToken extends Command
{
    protected $signature = 'scada:token
        {action : create, list or revoke}
        {value? : Name of the token (create) or token ID (revoke)}
        {--ip= : Only allow these IPs or CIDR ranges, comma separated (create)}
        {--days= : Expire the token after this many days (create)}';

    protected $description = 'Create, list or revoke API tokens for the SCADA (WinCC) integration';

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'create' => $this->create(),
            'list' => $this->listTokens(),
            'revoke' => $this->revoke(),
            default => $this->bad('Use: scada:token create "Name" | list | revoke <id>'),
        };
    }

    private function create(): int
    {
        $name = trim((string) $this->argument('value'));
        if ($name === '') {
            return $this->bad('Give the token a name, for example: php artisan scada:token create "WinCC Gateway"');
        }

        $plain = 'scada_' . Str::random(48);
        $days = $this->option('days');
        $ips = trim((string) $this->option('ip'));

        DB::table('scada_api_tokens')->insert([
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
            'token_hint' => substr($plain, 0, 12),
            'allowed_ips' => $ips !== '' ? $ips : null,
            'expires_at' => $days ? Carbon::now('UTC')->addDays((int) $days)->format('Y-m-d H:i:s') : null,
            'created_at' => Carbon::now('UTC')->format('Y-m-d H:i:s'),
        ]);

        $this->newLine();
        $this->info('Token created. Copy it now. It cannot be shown again:');
        $this->newLine();
        $this->line('  ' . $plain);
        $this->newLine();
        $this->line('Name:        ' . $name);
        $this->line('Allowed IPs: ' . ($ips !== '' ? $ips : 'any (consider restricting to the WinCC server IP)'));
        $this->line('Expires:     ' . ($days ? "in $days days" : 'never'));
        $this->newLine();
        $this->line('Send it with every request:  Authorization: Bearer <token>');
        $this->line('Test it with:                GET  ' . rtrim(config('app.url'), '/') . '/api/scada/ping');

        return self::SUCCESS;
    }

    private function listTokens(): int
    {
        $rows = DB::table('scada_api_tokens')->orderBy('id')->get()->map(fn ($t) => [
            $t->id,
            $t->name,
            $t->token_hint . '...',
            $t->allowed_ips ?: 'any',
            $t->last_used_at ? $t->last_used_at . ' UTC (' . $t->last_used_ip . ')' : 'never',
            $t->expires_at ?: '-',
            $t->revoked_at ? 'REVOKED' : 'active',
        ])->all();

        $this->table(['ID', 'Name', 'Token', 'Allowed IPs', 'Last used', 'Expires', 'Status'], $rows);
        return self::SUCCESS;
    }

    private function revoke(): int
    {
        $id = (int) $this->argument('value');
        $n = DB::table('scada_api_tokens')->where('id', $id)->whereNull('revoked_at')
            ->update(['revoked_at' => Carbon::now('UTC')->format('Y-m-d H:i:s')]);

        return $n ? $this->good("Token $id revoked.") : $this->bad("No active token with ID $id.");
    }

    private function good(string $m): int
    {
        $this->info($m);
        return self::SUCCESS;
    }

    private function bad(string $m): int
    {
        $this->error($m);
        return self::FAILURE;
    }
}