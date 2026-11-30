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
 * @property string $type
 * @property float $amount
 * @property float $balance_after
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property \App\Models\Vendor $vendor
 * @property \App\Models\Customer $customer
 */
class CustomerLedger extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope(new ScopesByVendor());
    }

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public const TYPE_BILL = 'bill';
    public const TYPE_CASH_COLLECTION = 'cash_collection';
    public const TYPE_UPI_APPROVAL = 'upi_approval';
    public const TYPE_LOST_JAR_CHARGE = 'lost_jar_charge';
    public const TYPE_ADJUSTMENT = 'adjustment';

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}