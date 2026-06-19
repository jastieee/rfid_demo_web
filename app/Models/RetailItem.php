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
        'brand',
        'price',
        'cost_price',
        'unit',
        'supplier',
        'description',
        // ── GS1 identity ──────────────────────────────
        'gs1_scheme',
        'gs1_partition',
        'company_prefix',
        'item_reference',
        'gtin',
        'next_serial',
    ];

    protected $casts = [
        'price'         => 'decimal:2',
        'cost_price'    => 'decimal:2',
        'gs1_partition' => 'integer',
        'next_serial'   => 'integer',
    ];

    public function scans()
    {
        return $this->hasMany(RetailScan::class);
    }

    public function tags()
    {
        return $this->hasMany(RetailTag::class, 'retail_item_id');
    }

    /** Find item by EPC — looks in retail_tags */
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

    public static function getBrands(): array
    {
        return self::whereNotNull('brand')
            ->distinct()
            ->pluck('brand')
            ->toArray();
    }

    /** True if this item has enough GS1 data to commission tags. */
    public function hasGs1Identity(): bool
    {
        if (empty($this->company_prefix)) {
            return false;
        }
        return $this->gs1_scheme === 'GIAI-96'
            ? !empty($this->item_reference) || true   // GIAI uses asset ref supplied at commission
            : !empty($this->item_reference);
    }
}
