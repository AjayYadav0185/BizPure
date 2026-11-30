<?php

namespace App\Models;

use App\Scopes\ScopesByVendor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $vendor_id
 * @property int|null $customer_id
 * @property int|null $user_id
 * @property string $type
 * @property int $quantity
 * @property int $balance_after
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property \App\Models\Vendor $vendor
 * @property \App\Models\Customer|null $customer
 * @property \App\Models\User|null $user
 */
class JarLedger extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope(new ScopesByVendor());
    }

    protected $casts = [
        'quantity' => 'integer',
        'balance_after' => 'integer',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}