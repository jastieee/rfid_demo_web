<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RetailItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_name',
        'sku',
        'category',
        'price',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    public function scans()
    {
        return $this->hasMany(RetailScan::class);
    }

    public function tags()
    {
        return $this->hasMany(RetailTag::class, 'retail_item_id');
    }

    /**
     * Find item by EPC — now looks in retail_tags
     */
    public static function findByEpc(string $epc): ?self
    {
        $tag = RetailTag::where('epc_tag', strtolower(trim($epc)))->first();
        return $tag ? self::find($tag->retail_item_id) : null;
    }

    public static function getCategories(): array
    {
        return self::whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->toArray();
    }
}