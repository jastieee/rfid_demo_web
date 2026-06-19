<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BinTag extends Model
{
    protected $fillable = [
        'bin_id',
        'epc_tag',
        'sku',
        'status',
        'confirmed_at',
    ];

    protected $casts = [
        'confirmed_at' => 'datetime',
    ];

    public function bin()
    {
        return $this->belongsTo(Bin::class);
    }

    public function retailTag()
    {
        return $this->hasOne(RetailTag::class, 'epc_tag', 'epc_tag');
    }
}