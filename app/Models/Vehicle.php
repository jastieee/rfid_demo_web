<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'epc_tag',
        'plate_number',
        'vehicle_name',
        'vehicle_type',
    ];

    public static $types = ['Car', 'Truck', 'Motorcycle', 'Van', 'Bus', 'Other'];

    public function logs()
    {
        return $this->hasMany(VehicleLog::class);
    }

    /**
     * Get the last log entry for this vehicle
     */
    public function lastLog()
    {
        return $this->hasOne(VehicleLog::class)->latestOfMany('logged_at');
    }

    /**
     * Find vehicle by EPC
     */
    public static function findByEpc(string $epc): ?self
    {
        return self::where('epc_tag', $epc)->first();
    }

    /**
     * Check if vehicle is currently inside (last direction = in)
     */
    public function isInside(): bool
    {
        $last = VehicleLog::where('vehicle_id', $this->id)
            ->orderBy('logged_at', 'desc')
            ->first();

        return $last && $last->direction === 'in';
    }

    /**
     * Get the open IN log if vehicle is inside
     */
    public function openInLog(): ?VehicleLog
    {
        return VehicleLog::where('vehicle_id', $this->id)
            ->where('direction', 'in')
            ->whereNull('paired_log_id')  // not yet paired with an OUT
            ->orderBy('logged_at', 'desc')
            ->first();
    }
}