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
    ];

    protected $casts = [
        'received_at' => 'datetime',
    ];

    public function item()
    {
        return $this->belongsTo(RetailItem::class, 'retail_item_id');
    }
}