<?php

namespace App\Http\Controllers;

use App\Models\RfidLog;
use App\Models\AntennaPort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class RfidLogController extends Controller
{
    /**
     * Store incoming RFID data from the reader.
     *
     * Behaviour:
     *  - Always push to WebSocket (Node handles per-channel broadcast)
     *  - Only save to rfid_logs if 'basic' channel has active subscribers
     *  - Vehicle processing is handled by Node → /api/vehicle-logs/process
     */
    public function store(Request $request)
    {
        try {
            $jsonBody = $request->json()->all();

            if (empty($jsonBody) || !is_array($jsonBody)) {
                return response()->json(['status' => 'ignored', 'message' => 'No JSON body']);
            }

            // ── Check who is actively subscribed ─────────────
            $subscribers = $this->getSubscribers();
            $basicActive = ($subscribers['basic'] ?? 0) > 0;

            $logId = null;

            // ── Only save to rfid_logs if Basic Reading is open ──
            if ($basicActive) {
                $log = RfidLog::create([
                    'method'    => $request->method(),
                    'headers'   => $request->headers->all(),
                    'raw_body'  => $request->getContent(),
                    'json_body' => $jsonBody,
                    'form_body' => $request->all(),
                ]);
                $logId = $log->id;
            }

            // ── Always push to WebSocket ──────────────────────
            $this->pushToWebSocket($jsonBody);

            return response()->json([
                'status' => 'success',
                'saved'  => $basicActive,
                'log_id' => $logId,
            ]);

        } catch (\Exception $e) {
            Log::error('RFID Log Error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Ask Node how many clients are subscribed per channel.
     * Falls back to saving everything if Node is unreachable.
     */
    private function getSubscribers(): array
    {
        try {
            $url = 'http://127.0.0.1:' . env('WS_VALIDATION_PORT', 8880) . '/subscribers';
            $res = Http::timeout(1)->get($url);
            return $res->json() ?? ['basic' => 0, 'retail' => 0, 'vehicle' => 0];
        } catch (\Exception $e) {
            // Node is down — save everything so no data is lost
            return ['basic' => 1, 'retail' => 0, 'vehicle' => 0];
        }
    }

    /**
     * Parse tags and POST to Node /push endpoint.
     */
    private function pushToWebSocket(array $jsonBody): void
    {
        try {
            $portMap = AntennaPort::getPortMap();
            $tags    = [];

            foreach ($jsonBody as $entry) {
                if (!isset($entry['data']['idHex'])) continue;

                $antennaNo = $entry['data']['antenna'] ?? null;

                $tags[] = [
                    'idHex'      => $entry['data']['idHex'],
                    'antenna'    => $antennaNo,
                    'antenna_no' => $antennaNo,
                    'port'       => $portMap[$antennaNo] ?? 'Antenna ' . $antennaNo,
                ];
            }

            if (empty($tags)) return;

            $wsHttpUrl = 'http://127.0.0.1:' . env('WS_VALIDATION_PORT', 8880) . '/push';
            Http::timeout(2)->post($wsHttpUrl, ['tags' => $tags]);

        } catch (\Exception $e) {
            Log::warning('WS push failed: ' . $e->getMessage());
        }
    }

    public function index(Request $request)
    {
        $limit = $request->input('limit', 100);
        $logs  = RfidLog::withValidJson()->recent($limit)->get();
        return response()->json($logs);
    }

    public function getTags(Request $request)
    {
        $limit   = $request->input('limit', 1000);
        $portMap = AntennaPort::getPortMap();
        $logs    = RfidLog::withValidJson()->recent($limit)->get();
        $tags    = [];
        $counter = 1;

        foreach ($logs as $log) {
            if (!is_array($log->json_body)) continue;
            foreach ($log->json_body as $tag) {
                if (!isset($tag['data']['idHex'])) continue;
                $antennaNo = $tag['data']['antenna'] ?? null;
                $tags[] = [
                    'no'         => $counter++,
                    'idHex'      => $tag['data']['idHex'],
                    'antenna_no' => $antennaNo,
                    'port'       => $portMap[$antennaNo] ?? 'Antenna ' . $antennaNo,
                    'time'       => $log->created_at->format('Y-m-d H:i:s'),
                ];
            }
        }

        return response()->json($tags);
    }

    public function cleanup(Request $request)
    {
        $days    = $request->input('days', 30);
        $deleted = RfidLog::where('created_at', '<', now()->subDays($days))->delete();
        return response()->json(['status' => 'success', 'deleted_count' => $deleted]);
    }
}