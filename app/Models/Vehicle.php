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

    /**
     * Normalize EPC to a canonical form: trim whitespace + uppercase.
     * Used on both write (mutator) and read (findByEpc) so matching is
     * case-insensitive — an uppercase-imported tag still matches a
     * lowercase scan and vice versa, as long as the hex characters are equal.
     */
    public static function normalizeEpc(?string $epc): string
    {
        return strtoupper(trim((string) $epc));
    }

    /**
     * Mutator: always store epc_tag uppercased + trimmed.
     */
    public function setEpcTagAttribute($value): void
    {
        $this->attributes['epc_tag'] = self::normalizeEpc($value);
    }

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
     * Find vehicle by EPC — case-insensitive.
     * Normalizes the incoming EPC and compares against the stored
     * (already-uppercased) value.
     */
    public static function findByEpc(string $epc): ?self
    {
        return self::where('epc_tag', self::normalizeEpc($epc))->first();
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