<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class VehicleLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'vehicle_id',
        'epc_tag',
        'antenna_no',
        'direction',
        'logged_at',
        'paired_log_id',
    ];

    protected $casts = [
        'logged_at' => 'datetime',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * The IN log this OUT is paired with
     */
    public function pairedIn()
    {
        return $this->belongsTo(VehicleLog::class, 'paired_log_id');
    }

    /**
     * Calculate duration between this OUT log and its paired IN log
     * Returns human-readable string e.g. "2 hrs 15 min"
     */
    public function getDuration(): ?string
    {
        if ($this->direction !== 'out' || !$this->paired_log_id) return null;

        $inLog = VehicleLog::find($this->paired_log_id);
        if (!$inLog) return null;

        $seconds = Carbon::parse($inLog->logged_at)->diffInSeconds(Carbon::parse($this->logged_at));

        $hours   = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs    = $seconds % 60;

        if ($hours > 0)   return "{$hours} hr " . ($minutes > 0 ? "{$minutes} min" : "");
        if ($minutes > 0) return "{$minutes} min {$secs} sec";
        return "{$secs} sec";
    }
}