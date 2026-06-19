<?php

namespace App\Http\Controllers;

use App\Models\VehicleLog;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Carbon\Carbon;

class VehicleLogController extends Controller
{
    // Thresholds ARE enforced. They are simply not surfaced on the dashboard.
    private int $outThresholdMinutes = 3;   // must stay parked this long before OUT is allowed
    private int $inThresholdMinutes = 3;    // must wait this long after leaving before IN is allowed

    public function index(Request $request)
    {
        $query = VehicleLog::with('vehicle');

        if ($request->has('after')) {
            $query->where('id', '>', (int) $request->input('after'))->orderBy('id', 'asc');
        } else {
            $query->orderBy('id', 'desc');
        }

        if ($request->filled('date')) $query->whereDate('logged_at', $request->input('date'));
        if ($request->filled('vehicle_id')) $query->where('vehicle_id', $request->input('vehicle_id'));
        if ($request->filled('direction')) $query->where('direction', $request->input('direction'));

        return response()->json($query->limit(500)->get()->map(fn ($log) => $this->formatLog($log)));
    }

    public function summary()
    {
        $inside = VehicleLog::where('direction', 'in')
            ->whereNotExists(function ($q) {
                $q->from('vehicle_logs as out_log')
                    ->whereColumn('out_log.paired_log_id', 'vehicle_logs.id');
            })
            ->count();

        return response()->json([
            'registered' => Vehicle::count(),
            'inside' => $inside,
            'today_in' => VehicleLog::whereDate('logged_at', today())->where('direction', 'in')->count(),
            'today_out' => VehicleLog::whereDate('logged_at', today())->where('direction', 'out')->count(),
        ]);
    }

    /**
     * RFID gate rules (thresholds enforced, but hidden from UI):
     * - Unknown EPC = ignored.
     * - Vehicle currently IN:
     *     - parked < 3 min  = blocked (no OUT log). Returned as 'ignored' so the UI shows nothing.
     *     - parked >= 3 min = create OUT.
     * - Vehicle currently OUT:
     *     - left < 3 min ago  = blocked (no IN log). Returned as 'ignored' so the UI shows nothing.
     *     - left >= 3 min ago = create IN.
     */
    public function process(Request $request)
    {
        $epc = trim((string) $request->input('epc_tag'));
        $antennaNo = $request->input('antenna_no');

        if ($epc === '') {
            return response()->json(['status' => 'error', 'message' => 'epc_tag required'], 422);
        }

        $vehicle = Vehicle::findByEpc($epc);
        if (!$vehicle) {
            return response()->json(['status' => 'ignored', 'message' => 'Unregistered vehicle tag']);
        }

        $openIn = VehicleLog::where('vehicle_id', $vehicle->id)
            ->where('direction', 'in')
            ->whereNotExists(function ($q) {
                $q->from('vehicle_logs as paired')
                    ->whereColumn('paired.paired_log_id', 'vehicle_logs.id');
            })
            ->orderBy('logged_at', 'desc')
            ->first();

        if ($openIn) {
            // Vehicle is INSIDE -> candidate for OUT
            $secondsInside = (int) round(Carbon::parse($openIn->logged_at)->diffInSeconds(now()));
            if ($secondsInside < $this->outThresholdMinutes * 60) {
                // Blocked, but hidden: report as ignored so the dashboard displays nothing.
                return response()->json(['status' => 'ignored', 'message' => 'OUT threshold not met']);
            }

            $log = VehicleLog::create([
                'vehicle_id' => $vehicle->id,
                'epc_tag' => $epc,
                'antenna_no' => $antennaNo,
                'direction' => 'out',
                'logged_at' => now(),
                'paired_log_id' => $openIn->id,
            ]);
        } else {
            // Vehicle is OUTSIDE -> candidate for IN
            $lastOut = VehicleLog::where('vehicle_id', $vehicle->id)
                ->where('direction', 'out')
                ->orderBy('logged_at', 'desc')
                ->first();

            if ($lastOut) {
                $secondsSinceOut = (int) round(Carbon::parse($lastOut->logged_at)->diffInSeconds(now()));
                if ($secondsSinceOut < $this->inThresholdMinutes * 60) {
                    // Blocked, but hidden: report as ignored so the dashboard displays nothing.
                    return response()->json(['status' => 'ignored', 'message' => 'IN threshold not met']);
                }
            }

            $log = VehicleLog::create([
                'vehicle_id' => $vehicle->id,
                'epc_tag' => $epc,
                'antenna_no' => $antennaNo,
                'direction' => 'in',
                'logged_at' => now(),
                'paired_log_id' => null,
            ]);
        }

        $log->load('vehicle');

        return response()->json([
            'status' => 'logged',
            'direction' => $log->direction,
            'duration' => $log->getDuration(),
            'vehicle' => $this->vehiclePayload($vehicle),
            'log' => $this->formatLog($log),
        ]);
    }

    public function inside()
    {
        $logs = VehicleLog::with('vehicle')
            ->where('direction', 'in')
            ->whereNotExists(function ($q) {
                $q->from('vehicle_logs as out_log')->whereColumn('out_log.paired_log_id', 'vehicle_logs.id');
            })
            ->orderBy('logged_at', 'desc')
            ->get()
            ->map(fn ($log) => $this->formatInside($log));

        return response()->json($logs);
    }

    private function formatInside(VehicleLog $log): array
    {
        $seconds = (int) round(Carbon::parse($log->logged_at)->diffInSeconds(now()));
        $minutes = intdiv($seconds, 60);
        $secs = $seconds % 60;

        return [
            'log_id' => $log->id,
            'logged_at' => $log->logged_at,
            'elapsed' => $minutes > 0 ? "{$minutes} min {$secs} sec" : "{$secs} sec",
            'vehicle' => $log->vehicle ? $this->vehiclePayload($log->vehicle) : null,
        ];
    }

    private function formatLog(VehicleLog $log): array
    {
        return [
            'id' => $log->id,
            'direction' => $log->direction,
            'logged_at' => $log->logged_at,
            'antenna_no' => $log->antenna_no,
            'paired_log_id' => $log->paired_log_id,
            'duration' => $log->getDuration(),
            'vehicle' => $log->vehicle ? $this->vehiclePayload($log->vehicle) : null,
        ];
    }

    private function vehiclePayload(Vehicle $vehicle): array
    {
        return [
            'id' => $vehicle->id,
            'plate_number' => $vehicle->plate_number,
            'vehicle_name' => $vehicle->vehicle_name,
            'vehicle_type' => $vehicle->vehicle_type,
        ];
    }
}