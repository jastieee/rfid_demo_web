<?php
// ─────────────────────────────────────────────────────────────────
// app/Models/PromoCode.php
// ─────────────────────────────────────────────────────────────────

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class PromoCode extends Model
{
    protected $table = 'promo_codes';

    protected $fillable = [
        'code',
        'discount_type',
        'discount_value',
        'uses_remaining',
        'expires_at',
        'active',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'active'         => 'boolean',
        'expires_at'     => 'datetime',
    ];

    /**
     * Find an active, non-expired promo code.
     */
    public static function findValid(string $code): ?self
    {
        return self::where('code', strtoupper(trim($code)))
            ->where('active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>=', Carbon::now());
            })
            ->where(function ($q) {
                $q->whereNull('uses_remaining')
                  ->orWhere('uses_remaining', '>', 0);
            })
            ->first();
    }

    /**
     * Decrement the uses_remaining counter (if limited).
     */
    public function consume(): void
    {
        if (!is_null($this->uses_remaining)) {
            $this->decrement('uses_remaining');
            if ($this->uses_remaining <= 0) {
                $this->update(['active' => false]);
            }
        }
    }
}