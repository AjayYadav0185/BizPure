<?php

namespace App\Models;

use App\Scopes\ScopesByVendor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $vendor_id
 * @property int $coins_requested
 * @property float $amount_paid
 * @property string $utr
 * @property string $status
 * @property int|null $reviewed_by
 * @property \Carbon\CarbonInterface|null $reviewed_at
 * @property \App\Models\Vendor $vendor
 * @property \App\Models\User|null $reviewedBy
 */
class CoinRechargeRequest extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope(new ScopesByVendor());
    }

    protected $casts = [
        'coins_requested' => 'integer',
        'amount_paid' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}