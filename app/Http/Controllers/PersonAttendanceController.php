<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\PersonAttendanceLog;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PersonAttendanceController extends Controller
{
    public function index(Request $request)
    {
        $query = PersonAttendanceLog::with('person')->orderBy('id', 'desc');
        if ($request->filled('date')) $query->whereDate('logged_at', $request->input('date'));
        return response()->json($query->limit(300)->get()->map(fn ($log) => $this->formatLog($log)));
    }

    public function process(Request $request)
    {
        $epc = trim((string) $request->input('epc_tag'));
        if ($epc === '') return response()->json(['status' => 'error', 'message' => 'epc_tag required'], 422);

        $person = Person::findByEpc($epc);
        if (!$person || $person->status !== 'Active') {
            return response()->json(['status' => 'ignored', 'message' => 'Unregistered or inactive person tag']);
        }

        $openIn = PersonAttendanceLog::where('person_id', $person->id)
            ->where('direction', 'in')
            ->whereNotExists(function ($q) {
                $q->from('person_attendance_logs as paired')->whereColumn('paired.paired_log_id', 'person_attendance_logs.id');
            })
            ->orderBy('logged_at', 'desc')
            ->first();

        if ($openIn) {
            $log = PersonAttendanceLog::create([
                'person_id' => $person->id,
                'epc_tag' => $epc,
                'antenna_no' => $request->input('antenna_no'),
                'direction' => 'out',
                'logged_at' => now(),
                'paired_log_id' => $openIn->id,
            ]);
        } else {
            $log = PersonAttendanceLog::create([
                'person_id' => $person->id,
                'epc_tag' => $epc,
                'antenna_no' => $request->input('antenna_no'),
                'direction' => 'in',
                'logged_at' => now(),
                'paired_log_id' => null,
            ]);
        }

        $log->load('person');
        return response()->json([
            'status' => 'logged',
            'direction' => $log->direction,
            'person' => $this->personPayload($person),
            'log' => $this->formatLog($log),
        ]);
    }

    public function inside()
    {
        $logs = PersonAttendanceLog::with('person')
            ->where('direction', 'in')
            ->whereNotExists(function ($q) {
                $q->from('person_attendance_logs as out_log')->whereColumn('out_log.paired_log_id', 'person_attendance_logs.id');
            })
            ->orderBy('logged_at', 'desc')
            ->get()
            ->map(fn ($log) => $this->formatInside($log));

        return response()->json($logs);
    }

    public function summary()
    {
        $inside = PersonAttendanceLog::where('direction', 'in')
            ->whereNotExists(function ($q) {
                $q->from('person_attendance_logs as out_log')->whereColumn('out_log.paired_log_id', 'person_attendance_logs.id');
            })
            ->count();

        return response()->json([
            'registered' => Person::count(),
            'inside' => $inside,
            'today_in' => PersonAttendanceLog::whereDate('logged_at', today())->where('direction', 'in')->count(),
            'today_out' => PersonAttendanceLog::whereDate('logged_at', today())->where('direction', 'out')->count(),
        ]);
    }

    private function formatInside(PersonAttendanceLog $log): array
    {
        $seconds = Carbon::parse($log->logged_at)->diffInSeconds(now());
        $minutes = intdiv($seconds, 60);
        $secs = $seconds % 60;

        return [
            'id' => $log->id,
            'log_id' => $log->id,
            'direction' => $log->direction,
            'logged_at' => $log->logged_at,
            'elapsed' => $minutes > 0 ? "{$minutes} min {$secs} sec" : "{$secs} sec",
            'antenna_no' => $log->antenna_no,
            'paired_log_id' => $log->paired_log_id,
            'person' => $log->person ? $this->personPayload($log->person) : null,
        ];
    }

    private function formatLog(PersonAttendanceLog $log): array
    {
        return [
            'id' => $log->id,
            'direction' => $log->direction,
            'logged_at' => $log->logged_at,
            'antenna_no' => $log->antenna_no,
            'paired_log_id' => $log->paired_log_id,
            'person' => $log->person ? $this->personPayload($log->person) : null,
        ];
    }

    private function personPayload(Person $person): array
    {
        return [
            'id' => $person->id,
            'employee_no' => $person->employee_no,
            'full_name' => $person->full_name,
            'department' => $person->department,
            'status' => $person->status,
        ];
    }
}
