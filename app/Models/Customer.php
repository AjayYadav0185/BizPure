<?php

namespace App\Models;

use App\Services\JarService;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $vendor_id
 * @property int|null $area_id
 * @property string $name
 * @property string $phone
 * @property string|null $address_room
 * @property float|null $custom_jar_price
 * @property float $current_due_amount
 * @property int $pending_empty_jars
 * @property string $portal_token
 * @property bool $is_paused
 * @property \Carbon\CarbonInterface|null $pause_until
 * @property int $max_jars_allowed
 * @property \App\Models\Vendor $vendor
 * @property \App\Models\Area|null $area
 */
class Customer extends Model
{
    // ... existing code ...
    
    /**
     * Get the maximum number of empty jars allowed for this customer.
     */
    public function getMaxJarsAllowedAttribute(): ?int
    {
        return $this->attributes['max_jars_allowed'];
    }
    
    /**
     * Set the maximum number of empty jars allowed for this customer.
     */
    public function setMaxJarsAllowedAttribute(?int $value): void
    {
        $this->attributes['max_jars_allowed'] = $value;
    }

    protected $guarded = [];

    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope(new ScopesByVendor());
    }

    protected $casts = [
        'custom_jar_price' => 'decimal:2',
        'current_due_amount' => 'decimal:2',
        'pending_empty_jars' => 'integer',
        'is_paused' => 'boolean',
        'pause_until' => 'datetime',
        'portal_token' => 'string',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function deliveryLogs(): HasMany
    {
        return $this->hasMany(DeliveryLog::class)->latest('delivery_date');
    }

    public function customerOrders(): HasMany
    {
        return $this->hasMany(CustomerOrder::class)->latest('ordered_at');
    }

    public function paymentClaims(): HasMany
    {
        return $this->hasMany(PaymentClaim::class)->latest('claimed_at');
    }

    public function scopeActive($query)
    {
        return $query->where('is_paused', false)
            ->where(function ($q) {
                $q->whereNull('pause_until')
                    ->orWhere('pause_until', '<=', now());
            });
    }

    public function scopePaused($query)
    {
        return $query->where('is_paused', true);
    }
}
