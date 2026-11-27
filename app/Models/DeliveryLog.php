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
 * @property int|null $logged_by_user_id
 * @property int $full_jars_delivered
 * @property int $empty_jars_returned
 * @property float $amount_billed
 * @property float $amount_collected_cash
 * @property \Carbon\CarbonInterface $delivery_date
 * @property string|null $notes
 * @property \App\Models\Vendor $vendor
 * @property \App\Models\Customer $customer
 * @property \App\Models\User|null $loggedBy
 */
class DeliveryLog extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope(new ScopesByVendor());
    }

    protected $casts = [
        'full_jars_delivered' => 'integer',
        'empty_jars_returned' => 'integer',
        'amount_billed' => 'decimal:2',
        'amount_collected_cash' => 'decimal:2',
        'delivery_date' => 'date',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function loggedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'logged_by_user_id');
    }
}
