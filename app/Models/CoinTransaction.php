<?php

namespace App\Models;

use App\Scopes\ScopesByVendor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $vendor_id
 * @property string $type
 * @property int $coins_change
 * @property int $balance_after
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property \App\Models\Vendor $vendor
 */
class CoinTransaction extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope(new ScopesByVendor());
    }

    protected $casts = [
        'coins_change' => 'integer',
        'balance_after' => 'integer',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function scopeSignupBonus($query)
    {
        return $query->where('type', 'signup_bonus');
    }

    public function scopeRecharge($query)
    {
        return $query->where('type', 'recharge');
    }

    public function scopeOrderDeduction($query)
    {
        return $query->where('type', 'order_deduction');
    }

    public function scopePaymentDeduction($query)
    {
        return $query->where('type', 'payment_deduction');
    }
}
