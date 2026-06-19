<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bin extends Model
{
    protected $fillable = [
        'bin_code',
        'description',
        'status',
        'shipped_at',
        'received_at',
    ];

    protected $casts = [
        'shipped_at'  => 'datetime',
        'received_at' => 'datetime',
    ];

    // ── Relationships ─────────────────────────────────────

    public function binTags()
    {
        return $this->hasMany(BinTag::class);
    }

    public function expectedTags()
    {
        return $this->hasMany(BinTag::class)->where('status', 'expected');
    }

    public function receivedTags()
    {
        return $this->hasMany(BinTag::class)->where('status', 'received');
    }
}