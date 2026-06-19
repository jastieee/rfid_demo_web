<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetailLocation extends Model
{
    protected $fillable = [
        'zone_id', 'name', 'description', 'is_active', 'sort_order',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function zone()
    {
        return $this->belongsTo(RetailZone::class, 'zone_id');
    }

    public function tagLocations()
    {
        return $this->hasMany(RetailTagLocation::class, 'location_id');
    }
}