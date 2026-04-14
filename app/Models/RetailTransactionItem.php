<?php
// ─────────────────────────────────────────────────────────────────
// app/Models/RetailTransactionItem.php
// ─────────────────────────────────────────────────────────────────

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetailTransactionItem extends Model
{
    public $timestamps = false;

    protected $table = 'retail_transaction_items';

    protected $fillable = [
        'transaction_id',
        'epc_tag',
        'item_name',
        'sku',
        'price',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    public function transaction()
    {
        return $this->belongsTo(RetailTransaction::class, 'transaction_id');
    }
}