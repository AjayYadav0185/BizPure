<?php

namespace App\Models;

use App\Scopes\ScopesByVendor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $vendor_id
 * @property int $customer_id
 * @property int $quantity
 * @property string $preferred_slot
 * @property string $status
 * @property \Carbon\CarbonInterface|null $ordered_at
 * @property \Carbon\CarbonInterface|null $fulfilled_at
 * @property \App\Models\Vendor $vendor
 * @property \App\Models\Customer $customer
 */
class CustomerOrder extends Model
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
        'status' => 'string',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeFulfilled($query)
    {
        return $query->where('status', 'fulfilled');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }
}
