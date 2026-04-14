<?php
// ─────────────────────────────────────────────────────────────────
// app/Models/RetailTransaction.php
// ─────────────────────────────────────────────────────────────────

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetailTransaction extends Model
{
    public $timestamps = false;

    protected $table = 'retail_transactions';

    protected $fillable = [
        'session_id',
        'subtotal',
        'discount',
        'discount_label',
        'total',
        'cash_tendered',
        'change',
        'completed_at',
    ];

    protected $casts = [
        'subtotal'      => 'decimal:2',
        'discount'      => 'decimal:2',
        'total'         => 'decimal:2',
        'cash_tendered' => 'decimal:2',
        'change'        => 'decimal:2',
        'completed_at'  => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(RetailTransactionItem::class, 'transaction_id');
    }
}