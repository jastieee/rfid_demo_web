<?php

namespace App\Http\Controllers;

use App\Models\VehicleLog;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Carbon\Carbon;

class VehicleLogController extends Controller
{
    /**
     * Get vehicle logs.
     *
     * ?after=<id>   → only rows with id > after, ascending  (used by live monitor)
     * ?date=<date>  → filter by date                        (used by history tab)
     * No params     → latest 200 rows descending            (used by history tab default)
     */
    public function index(Request $request)
    {
        $query = VehicleLog::with('vehicle');

        if ($request->has('after')) {
            $query->where('id', '>', (int) $request->input('after'))
                  ->orderBy('id', 'asc');
        } else {
            $query->orderBy('id', 'desc');
        }

        if ($request->has('date')) {
            $query->whereDate('logged_at', $request->input('date'));
        }

        if ($request->has('vehicle_id')) {
            $query->where('vehicle_id', $request->input('vehicle_id'));
        }

        $logs = $query->limit(500)->get()->map(fn($log) => $this->formatLog($log));

        return response()->json($logs);
    }

    /**
     * Called by the Node.js WebSocket server when it receives a raw RFID tag.
     *
     * Logic:
     *  - Look up vehicle by EPC tag
     *  - If not found → return 'ignored'
     *  - If vehicle last seen direction was 'in' → log 'out', pair with IN log
     *  - Otherwise → log 'in'
     *
     * Returns the full vehicle log entry so Node.js can broadcast it.
     */
    public function process(Request $request)
    {
        $epc       = $request->input('epc_tag');
        $antennaNo = $request->input('antenna_no');

        if (!$epc) {
            return response()->json(['status' => 'error', 'message' => 'epc_tag required'], 422);
        }

        // Look up the vehicle
        $vehicle = Vehicle::findByEpc($epc);

        if (!$vehicle) {
            return response()->json(['status' => 'ignored']);
        }

        // Determine direction: check the last log for this vehicle
        $lastLog = VehicleLog::where('vehicle_id', $vehicle->id)
            ->orderBy('logged_at', 'desc')
            ->first();

        $direction   = (!$lastLog || $lastLog->direction === 'out') ? 'in' : 'out';
        $pairedLogId = null;

        // If going OUT, find the open IN log to pair with
        if ($direction === 'out') {
            $openIn = VehicleLog::where('vehicle_id', $vehicle->id)
                ->where('direction', 'in')
                ->whereNotExists(function ($q) {
                    $q->from('vehicle_logs as paired')
                      ->whereColumn('paired.paired_log_id', 'vehicle_logs.id');
                })
                ->orderBy('logged_at', 'desc')
                ->first();

            $pairedLogId = $openIn?->id;
        }

        // Save the log
        $log = VehicleLog::create([
            'vehicle_id'    => $vehicle->id,
            'epc_tag'       => $epc,
            'antenna_no'    => $antennaNo,
            'direction'     => $direction,
            'logged_at'     => now(),
            'paired_log_id' => $pairedLogId,
        ]);

        // Reload with vehicle relationship
        $log->load('vehicle');

        return response()->json([
            'status'    => 'logged',
            'direction' => $direction,
            'duration'  => $log->getDuration(),
            'vehicle'   => [
                'id'           => $vehicle->id,
                'plate_number' => $vehicle->plate_number,
                'vehicle_name' => $vehicle->vehicle_name,
                'vehicle_type' => $vehicle->vehicle_type,
            ],
            'log' => $this->formatLog($log),
        ]);
    }

    /**
     * Get currently inside vehicles — unpaired IN logs
     */
    public function inside()
    {
        $logs = VehicleLog::with('vehicle')
            ->where('direction', 'in')
            ->whereNotExists(function ($q) {
                $q->from('vehicle_logs as out_log')
                  ->whereColumn('out_log.paired_log_id', 'vehicle_logs.id');
            })
            ->orderBy('logged_at', 'desc')
            ->get()
            ->map(function ($log) {
                $seconds = Carbon::parse($log->logged_at)->diffInSeconds(now());
                $hours   = intdiv($seconds, 3600);
                $minutes = intdiv($seconds % 3600, 60);
                $secs    = $seconds % 60;

                if ($hours > 0)       $elapsed = "{$hours} hr " . ($minutes > 0 ? "{$minutes} min" : "");
                elseif ($minutes > 0) $elapsed = "{$minutes} min {$secs} sec";
                else                  $elapsed = "{$secs} sec";

                return [
                    'log_id'    => $log->id,
                    'logged_at' => $log->logged_at,
                    'elapsed'   => $elapsed,
                    'vehicle'   => $log->vehicle ? [
                        'id'           => $log->vehicle->id,
                        'plate_number' => $log->vehicle->plate_number,
                        'vehicle_name' => $log->vehicle->vehicle_name,
                        'vehicle_type' => $log->vehicle->vehicle_type,
                    ] : null,
                ];
            });

        return response()->json($logs);
    }

    private function formatLog(VehicleLog $log): array
    {
        return [
            'id'            => $log->id,
            'direction'     => $log->direction,
            'logged_at'     => $log->logged_at,
            'antenna_no'    => $log->antenna_no,
            'paired_log_id' => $log->paired_log_id,
            'duration'      => $log->getDuration(),
            'vehicle'       => $log->vehicle ? [
                'id'           => $log->vehicle->id,
                'plate_number' => $log->vehicle->plate_number,
                'vehicle_name' => $log->vehicle->vehicle_name,
                'vehicle_type' => $log->vehicle->vehicle_type,
            ] : null,
        ];
    }
}