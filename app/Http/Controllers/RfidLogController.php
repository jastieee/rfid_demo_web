<?php

namespace App\Http\Controllers;

use App\Models\RfidLog;
use App\Models\AntennaPort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RfidLogController extends Controller
{
    /**
     * Store incoming RFID data
     */
    public function store(Request $request)
    {
        try {
            // Get all request data
            $rawBody = $request->getContent();
            $jsonBody = $request->json()->all();
            $formBody = $request->all();
            $headers = $request->headers->all();

            // Create log entry
            $log = RfidLog::create([
                'method' => $request->method(),
                'headers' => $headers,
                'raw_body' => $rawBody,
                'json_body' => !empty($jsonBody) ? $jsonBody : null,
                'form_body' => !empty($formBody) ? $formBody : null,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'RFID data logged successfully',
                'log_id' => $log->id,
            ], 200);

        } catch (\Exception $e) {
            Log::error('RFID Log Error: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to log RFID data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all RFID logs
     */
    public function index(Request $request)
    {
        $limit = $request->input('limit', 100);
        
        $logs = RfidLog::withValidJson()
            ->recent($limit)
            ->get();

        return response()->json($logs);
    }

    /**
     * Get formatted RFID tag data for UI
     */
    public function getTags(Request $request)
    {
        $limit = $request->input('limit', 1000);
        
        // Get port name mapping
        $portMap = AntennaPort::getPortMap();

        // Get all logs with JSON data
        $logs = RfidLog::withValidJson()
            ->recent($limit)
            ->get();

        $tags = [];
        $counter = 1;

        foreach ($logs as $log) {
            if (!is_array($log->json_body)) {
                continue;
            }

            foreach ($log->json_body as $tag) {
                if (isset($tag['data']['idHex'])) {
                    $antennaNo = $tag['data']['antenna'] ?? null;
                    
                    $tags[] = [
                        'no' => $counter++,
                        'idHex' => $tag['data']['idHex'],
                        'antenna_no' => $antennaNo,
                        'port' => $portMap[$antennaNo] ?? "Antenna " . $antennaNo,
                        'time' => $log->created_at->format('Y-m-d H:i:s'),
                    ];
                }
            }
        }

        return response()->json($tags);
    }

    /**
     * Delete old logs
     */
    public function cleanup(Request $request)
    {
        $days = $request->input('days', 30);
        
        $deleted = RfidLog::where('created_at', '<', now()->subDays($days))->delete();

        return response()->json([
            'status' => 'success',
            'message' => "Deleted {$deleted} old logs",
            'deleted_count' => $deleted,
        ]);
    }
}