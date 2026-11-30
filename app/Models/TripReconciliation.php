<?php

namespace App\Models;

use App\Scopes\ScopesByVendor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $vendor_id
 * @property int $user_id
 * @property \Carbon\CarbonInterface $date
 * @property int $load_out_full_jars
 * @property int $load_in_empty_jars
 * @property int $load_in_unsold_full_jars
 * @property float $cash_in_hand
 * @property string $status
 * @property int $shortage_jars
 * @property float $shortage_cash
 * @property int|null $approved_by
 * @property \Carbon\CarbonInterface|null $approved_at
 * @property \App\Models\Vendor $vendor
 * @property \App\Models\User $user
 * @property \App\Models\User|null $approvedBy
 */
class TripReconciliation extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope(new ScopesByVendor());
    }

    protected $casts = [
        'load_out_full_jars' => 'integer',
        'load_in_empty_jars' => 'integer',
        'load_in_unsold_full_jars' => 'integer',
        'cash_in_hand' => 'decimal:2',
        'shortage_jars' => 'integer',
        'shortage_cash' => 'decimal:2',
        'date' => 'date',
        'approved_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}