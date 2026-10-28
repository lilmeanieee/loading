<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ScadaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Endpoints called by the SCADA (WinCC) side. Read-only towards the plant: nothing here sends a command back. */
class ScadaApiController extends Controller
{
    /** GET /api/scada/ping: connectivity + token + clock check. */
    public function ping(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'server_time_utc' => now('UTC')->toIso8601String(),
            'server_time_local' => now(config('scada.timezone'))->toIso8601String(),
            'timezone' => config('scada.timezone'),
        ]);
    }

    /** GET /api/scada/tanks: the tank IDs this website accepts. */
    public function tanks(): JsonResponse
    {
        $tanks = DB::table('scada_tanks')->where('is_active', 1)->orderBy('area')->orderBy('sort_order')
            ->get(['scada_id', 'tank_no', 'area', 'product', 'capacity_l', 'max_height_m']);

        return response()->json(['ok' => true, 'tanks' => $tanks]);
    }

    /** POST /api/scada/readings: push one or many tank readings. */
    public function store(Request $request, ScadaService $scada): JsonResponse
    {
        $tokenId = $request->attributes->get('scada_token_id');
        $raw = $request->getContent();

        if (strlen($raw) > 262144) {
            $scada->log($tokenId, $request->ip(), false, 0, 0, 'Rejected: request body larger than 256 KB');
            return response()->json(['ok' => false, 'error' => 'payload_too_large', 'message' => 'Request body is larger than 256 KB.'], 413);
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            $scada->log($tokenId, $request->ip(), false, 0, 0, 'Rejected: request body is not valid JSON');
            return response()->json(['ok' => false, 'error' => 'invalid_json', 'message' => 'The request body must be valid JSON (Content-Type: application/json).'], 400);
        }

        $result = $scada->ingest($payload, $tokenId, $request->ip());

        return response()->json([
            'ok' => $result['accepted'] > 0,
            'received' => $result['received'],
            'accepted' => $result['accepted'],
            'rejected' => $result['rejected'],
            'errors' => array_slice($result['errors'], 0, 20),
            'server_time_utc' => now('UTC')->toIso8601String(),
        ], $result['accepted'] > 0 ? 200 : 422);
    }
}