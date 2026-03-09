<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetailScan extends Model
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    public $timestamps = false;  // we use scanned_at manually

    protected $fillable = [
        'session_id',
        'epc_tag',
        'retail_item_id',
        'antenna_no',
        'scanned_at',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
    ];

    /**
     * The item this scan matched (null if unknown EPC)
     */
    public function item()
    {
        return $this->belongsTo(RetailItem::class, 'retail_item_id');
    }

    /**
     * Check if EPC already scanned in this session
     */
    public static function alreadyScanned(string $sessionId, string $epc): bool
    {
        return self::where('session_id', $sessionId)
            ->where('epc_tag', $epc)
            ->exists();
    }
}