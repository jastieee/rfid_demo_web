<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetailTag extends Model
{
    protected $fillable = [
        'epc_tag',
        'retail_item_id',
        'sku',
        'received_at',
        // ── GS1 decoded identity ──────────────────────
        'gs1_scheme',
        'serial',
        'individual_asset_ref',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'serial'      => 'integer',
    ];

    public function item()
    {
        return $this->belongsTo(RetailItem::class, 'retail_item_id');
    }
}
