<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetailZone extends Model
{
    protected $fillable = [
        'name', 'icon', 'color', 'antenna_no',
        'description', 'is_active', 'sort_order',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function locations()
    {
        return $this->hasMany(RetailLocation::class, 'zone_id')
                    ->where('is_active', true)
                    ->orderBy('sort_order');
    }

    public function tagLocations()
    {
        return $this->hasMany(RetailTagLocation::class, 'zone_id');
    }

    public static function findByAntenna(int $antennaNo): ?self
    {
        return self::where('antenna_no', $antennaNo)
                   ->where('is_active', true)
                   ->first();
    }

    public static function allActive()
    {
        return self::where('is_active', true)
                   ->orderBy('sort_order')
                   ->with('locations')
                   ->get();
    }
}