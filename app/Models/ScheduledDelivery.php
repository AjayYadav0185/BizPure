<?php

namespace App\Models;

use App\Scopes\ScopesByVendor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $vendor_id
 * @property int|null $subscription_id
 * @property int $customer_id
 * @property int $product_id
 * @property int $quantity
 * @property \Carbon\CarbonInterface $scheduled_date
 * @property string $preferred_slot
 * @property string $status
 * @property \Carbon\CarbonInterface|null $delivered_at
 * @property \App\Models\Vendor $vendor
 * @property \App\Models\Subscription|null $subscription
 * @property \App\Models\Customer $customer
 * @property \App\Models\Product $product
 * @property \App\Models\DeliveryLog|null $deliveryLog
 */
class ScheduledDelivery extends Model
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
        'scheduled_date' => 'date',
        'delivered_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function deliveryLog(): HasOne
    {
        return $this->hasOne(DeliveryLog::class, 'scheduled_delivery_id');
    }
}