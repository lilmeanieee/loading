<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Receives tank readings pushed by the SCADA (WinCC) side and builds the data the SCADA page shows.
 * All timestamps are stored in UTC (DATETIME, written explicitly) and converted by the browser.
 */
class ScadaService
{
    private const ID_KEYS    = ['scada_id', 'tank_id', 'id', 'tag'];
    private const LEVEL_KEYS = ['level_m', 'level'];
    private const TEMP_KEYS  = ['temperature_c', 'temperature', 'temp_c', 'temp'];
    private const VOL_KEYS   = ['volume_l', 'volume'];
    private const MA_KEYS    = ['current_ma', 'ma'];
    private const TS_KEYS    = ['timestamp', 'measured_at', 'time', 'ts'];

    /* ------------------------------------------------------------------ ingest */

    /** @return array{received:int,accepted:int,rejected:int,errors:array} */
    public function ingest(array $payload, ?int $tokenId, ?string $ip): array
    {
        $readings = $this->extractReadings($payload);

        if (!$readings) {
            $this->log($tokenId, $ip, false, 0, 0, 'Rejected: the request contained no readings');
            return [
                'received' => 0, 'accepted' => 0, 'rejected' => 0,
                'errors' => [['index' => null, 'scada_id' => null, 'error' => 'No readings found. Send {"readings":[{...}]}.']],
            ];
        }
        if (count($readings) > (int) config('scada.max_readings_per_request')) {
            $this->log($tokenId, $ip, false, count($readings), 0, 'Rejected: too many readings in one request');
            return [
                'received' => count($readings), 'accepted' => 0, 'rejected' => count($readings),
                'errors' => [['index' => null, 'scada_id' => null, 'error' => 'Too many readings in one request (max ' . config('scada.max_readings_per_request') . ').']],
            ];
        }

        $tanks = DB::table('scada_tanks')->where('is_active', 1)->get()->keyBy(fn ($t) => strtoupper($t->scada_id));
        $now = Carbon::now('UTC');
        $accepted = 0;
        $errors = [];

        foreach ($readings as $i => $r) {
            $res = is_array($r) ? $this->normalise($r, $tanks, $now) : 'each reading must be a JSON object';
            if (is_string($res)) {
                $errors[] = ['index' => $i, 'scada_id' => is_array($r) ? $this->pick($r, self::ID_KEYS) : null, 'error' => $res];
                continue;
            }
            $this->store($res, $tokenId, $now);
            $accepted++;
        }

        $received = count($readings);
        $rejected = $received - $accepted;
        $first = $errors ? (($errors[0]['scada_id'] ? $errors[0]['scada_id'] . ': ' : '') . $errors[0]['error']) : '';

        if ($accepted === 0) {
            $message = 'Rejected: ' . $first;
        } elseif ($rejected > 0) {
            $message = "Accepted $accepted of $received readings. First problem: $first";
        } else {
            $message = 'Readings received';
        }
        $this->log($tokenId, $ip, $accepted > 0, $received, $accepted, $message);
        $this->prune();

        return ['received' => $received, 'accepted' => $accepted, 'rejected' => $rejected, 'errors' => $errors];
    }

    private function extractReadings(array $p): array
    {
        foreach (['readings', 'tanks', 'data'] as $key) {
            if (isset($p[$key]) && is_array($p[$key])) {
                return array_is_list($p[$key]) ? $p[$key] : [$p[$key]];
            }
        }
        if ($this->pick($p, self::ID_KEYS) !== null) { return [$p]; }   // a single reading sent as the whole body
        if ($p && array_is_list($p)) { return $p; }                     // a bare list of readings
        return [];
    }

    /** @return array|string a clean reading, or a message describing why it was rejected */
    private function normalise(array $r, $tanks, Carbon $now)
    {
        $id = $this->pick($r, self::ID_KEYS);
        if (!is_string($id) && !is_int($id)) { return 'scada_id is required'; }
        $tank = $tanks->get(strtoupper(trim((string) $id)));
        if (!$tank) { return 'unknown scada_id (not in the tank list)'; }

        $quality = $this->quality($r['quality'] ?? null);
        $maxH = (float) $tank->max_height_m;

        $level = $this->pick($r, self::LEVEL_KEYS);
        if ($level !== null) {
            if (!is_numeric($level)) { return 'level_m must be a number'; }
            $level = round((float) $level, 3);
            if ($level < -0.05 || $level > $maxH * 1.5) {
                return "level_m $level is outside the plausible range for this tank (0 to $maxH m)";
            }
            $level = max(0.0, $level);
        } elseif ($quality === 'valid') {
            return 'level_m is required when quality is good';
        }

        $temp = $this->pick($r, self::TEMP_KEYS);
        $temp = (is_numeric($temp) && $temp >= -50 && $temp <= 150) ? round((float) $temp, 2) : null;

        $ma = $this->pick($r, self::MA_KEYS);
        $ma = (is_numeric($ma) && $ma >= 0 && $ma <= 30) ? round((float) $ma, 3) : null;

        $vol = $this->pick($r, self::VOL_KEYS);
        $vol = (is_numeric($vol) && $vol >= 0) ? (int) round((float) $vol) : null;

        $measured = $this->parseTime($this->pick($r, self::TS_KEYS), $now);
        if (!$measured) { return 'timestamp is not a valid date/time (use ISO 8601, e.g. 2026-10-26T09:15:00+08:00)'; }
        if ($measured->greaterThan($now->copy()->addSeconds((int) config('scada.max_future_seconds')))) {
            return 'timestamp is in the future (check the clock of the WinCC computer)';
        }

        return ['tank' => $tank, 'level' => $level, 'temp' => $temp, 'ma' => $ma, 'vol' => $vol, 'quality' => $quality, 'measured' => $measured];
    }

    private function store(array $r, ?int $tokenId, Carbon $now): void
    {
        $tank = $r['tank'];
        $measured = $r['measured']->format('Y-m-d H:i:s');
        $received = $now->format('Y-m-d H:i:s');

        DB::transaction(function () use ($r, $tank, $tokenId, $measured, $received) {
            $existing = DB::table('scada_readings')->where('tank_id', $tank->id)->lockForUpdate()->first();

            $level = $r['level'];
            $vol = $r['vol'];
            if ($level === null && $existing) {
                // Sensor fault with no value: keep the last known number, flagged by quality = invalid.
                $level = $existing->level_m !== null ? (float) $existing->level_m : null;
                $vol = $existing->volume_l !== null ? (int) $existing->volume_l : null;
            } elseif ($level !== null && $vol === null) {
                $vol = (int) round($level / max(0.001, (float) $tank->max_height_m) * (int) $tank->capacity_l * (float) $tank->volume_factor);
            }

            $row = [
                'level_m' => $level,
                'temperature_c' => $r['temp'],
                'volume_l' => $vol,
                'current_ma' => $r['ma'],
                'quality' => $r['quality'],
                'measured_at' => $measured,
                'received_at' => $received,
            ];

            // History: one point per interval per tank; late/back-filled points are always kept.
            $interval = (int) config('scada.history_interval_seconds');
            $lastHist = DB::table('scada_reading_history')->where('tank_id', $tank->id)->max('measured_at');
            $gap = $lastHist ? (strtotime($measured . ' UTC') - strtotime($lastHist . ' UTC')) : PHP_INT_MAX;
            if ($gap >= $interval || $gap < 0) {
                DB::table('scada_reading_history')->insertOrIgnore($row + ['tank_id' => $tank->id]);
            }

            if (!$existing) {
                DB::table('scada_readings')->insert($row + ['tank_id' => $tank->id, 'token_id' => $tokenId]);
            } elseif ($measured >= $existing->measured_at) {
                DB::table('scada_readings')->where('tank_id', $tank->id)->update($row + ['token_id' => $tokenId]);
            }
        });
    }

    private function pick(array $r, array $keys)
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $r) && $r[$k] !== null && $r[$k] !== '') { return $r[$k]; }
        }
        return null;
    }

    private function quality($q): string
    {
        if ($q === null) { return 'valid'; }
        if (is_bool($q)) { return $q ? 'valid' : 'invalid'; }
        if (is_numeric($q)) { return ((int) $q === 192) ? 'valid' : 'invalid'; } // 192 = OPC "Good"
        return in_array(strtolower(trim((string) $q)), ['good', 'valid', 'ok'], true) ? 'valid' : 'invalid';
    }

    private function parseTime($ts, Carbon $now): ?Carbon
    {
        if ($ts === null) { return $now->copy(); }
        try {
            if (is_numeric($ts)) {
                $n = (float) $ts;
                if ($n > 1e11) { $n /= 1000; } // milliseconds
                return Carbon::createFromTimestampUTC((int) $n);
            }
            return Carbon::parse((string) $ts, config('scada.timezone'))->utc();
        } catch (Throwable $e) {
            return null;
        }
    }

    /* --------------------------------------------------------------------- log */

    public function log(?int $tokenId, ?string $ip, bool $ok, int $received, int $accepted, string $message): void
    {
        DB::table('scada_sync_log')->insert([
            'token_id' => $tokenId,
            'ok' => $ok ? 1 : 0,
            'received' => min(65535, $received),
            'accepted' => min(65535, $accepted),
            'message' => mb_substr($message, 0, 255),
            'ip' => $ip,
            'created_at' => Carbon::now('UTC')->format('Y-m-d H:i:s'),
        ]);
    }

    /** Failed authentication: logged, but the same message from the same IP is not repeated within a minute. */
    public function logAuthFailure(?string $ip, string $message): void
    {
        $last = DB::table('scada_sync_log')->orderByDesc('id')->first();
        if ($last && !$last->ok && $last->ip === $ip && $last->message === mb_substr($message, 0, 255)
            && strtotime($last->created_at . ' UTC') > time() - 60) {
            return;
        }
        $this->log(null, $ip, false, 0, 0, $message);
    }

    private function prune(): void
    {
        if (random_int(1, 200) !== 1) { return; }
        $fmt = 'Y-m-d H:i:s';
        DB::table('scada_reading_history')->where('measured_at', '<', Carbon::now('UTC')->subDays((int) config('scada.history_keep_days'))->format($fmt))->delete();
        DB::table('scada_sync_log')->where('created_at', '<', Carbon::now('UTC')->subDays(30)->format($fmt))->delete();
    }

    /* ---------------------------------------------------------------- snapshot */

    /** Everything the SCADA page needs, in one JSON-friendly array. */
    public function snapshot(): array
    {
        $now = time();

        $rows = DB::table('scada_tanks as t')
            ->leftJoin('scada_readings as r', 'r.tank_id', '=', 't.id')
            ->where('t.is_active', 1)
            ->orderBy('t.area')->orderBy('t.sort_order')->orderBy('t.id')
            ->get(['t.*', 'r.level_m', 'r.temperature_c', 'r.volume_l', 'r.current_ma', 'r.quality', 'r.measured_at']);

        $tanks = [];
        foreach ($rows as $t) {
            $lim = array_filter([
                'hh' => $t->limit_hh_m !== null ? (float) $t->limit_hh_m : null,
                'h'  => $t->limit_h_m  !== null ? (float) $t->limit_h_m  : null,
                'l'  => $t->limit_l_m  !== null ? (float) $t->limit_l_m  : null,
                'll' => $t->limit_ll_m !== null ? (float) $t->limit_ll_m : null,
            ], fn ($v) => $v !== null);

            $tanks[] = [
                'id' => $t->scada_id,
                'no' => (int) $t->tank_no,
                'area' => (int) $t->area,
                'product' => $t->product,
                'cap' => (int) $t->capacity_l,
                'maxH' => (float) $t->max_height_m,
                'level' => $t->level_m !== null ? (float) $t->level_m : null,
                'temp' => $t->temperature_c !== null ? (float) $t->temperature_c : null,
                'vol' => $t->volume_l !== null ? (int) $t->volume_l : null,
                'ma' => $t->current_ma !== null ? (float) $t->current_ma : null,
                'q' => $t->quality ?? 'valid',
                'age_s' => $t->measured_at ? max(0, $now - strtotime($t->measured_at . ' UTC')) : null,
                'lim' => $lim ?: null,
            ];
        }

        $lastOk = DB::table('scada_sync_log')->where('ok', 1)->max('created_at');
        $lastOkTs = $lastOk ? strtotime($lastOk . ' UTC') : null;
        $timeout = (int) config('scada.connection_timeout_seconds');
        $state = $lastOkTs === null ? 'Awaiting data' : (($now - $lastOkTs) <= $timeout ? 'Connected' : 'Disconnected');

        $error = '';
        if ($state === 'Disconnected') {
            $mins = max(1, (int) round(($now - $lastOkTs) / 60));
            $error = "No readings have been received for $mins min. The last received readings are kept and marked stale.";
        } else {
            $lastLog = DB::table('scada_sync_log')->orderByDesc('id')->first();
            if ($lastLog && !$lastLog->ok && $now - strtotime($lastLog->created_at . ' UTC') < 600) {
                $error = $lastLog->message;
            }
        }

        $log = DB::table('scada_sync_log')->orderByDesc('id')->limit(8)->get()->map(fn ($l) => [
            'age_s' => max(0, $now - strtotime($l->created_at . ' UTC')),
            'ok' => (bool) $l->ok,
            'n' => (int) $l->accepted,
            'm' => $l->message,
        ])->all();

        return [
            'stale_minutes' => (int) config('scada.stale_minutes'),
            'poll_seconds' => max(5, (int) config('scada.poll_seconds')),
            'tanks' => $tanks,
            'integration' => [
                'state' => $state,
                'last_ok_age_s' => $lastOkTs !== null ? max(0, $now - $lastOkTs) : null,
                'error' => $error,
            ],
            'log' => $log,
        ];
    }
}