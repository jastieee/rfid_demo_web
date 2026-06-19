<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetailTagLocation extends Model
{
    protected $fillable = [
        'epc_tag',
        'retail_item_id',
        'zone_id',
        'location_id',
        'antenna_no',
        'last_seen_at',
        'updated_by',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'zone_id'      => 'integer',
        'location_id'  => 'integer',
        'antenna_no'   => 'integer',
    ];

    public function item()
    {
        return $this->belongsTo(RetailItem::class, 'retail_item_id');
    }

    public function zone()
    {
        return $this->belongsTo(RetailZone::class, 'zone_id');
    }

    public function location()
    {
        return $this->belongsTo(RetailLocation::class, 'location_id');
    }

    public static function findOrCreateForTag(RetailTag $tag): self
    {
        // Default to Stockroom zone (sort_order 2) on first registration
        $stockroom = RetailZone::where('name', 'Stockroom')->first();

        return self::firstOrCreate(
            ['epc_tag' => $tag->epc_tag],
            [
                'retail_item_id' => $tag->retail_item_id,
                'zone_id'        => $stockroom?->id,
                'location_id'    => null,
                'updated_by'     => 'manual',
            ]
        );
    }
}