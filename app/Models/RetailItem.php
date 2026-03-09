<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RetailItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'epc_tag',
        'item_name',
        'sku',
        'category',
        'price',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    /**
     * Scans that matched this item
     */
    public function scans()
    {
        return $this->hasMany(RetailScan::class);
    }

    /**
     * Find item by EPC tag
     */
    public static function findByEpc(string $epc): ?self
    {
        return self::where('epc_tag', $epc)->first();
    }

    /**
     * Get all unique categories
     */
    public static function getCategories(): array
    {
        return self::whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->toArray();
    }
}