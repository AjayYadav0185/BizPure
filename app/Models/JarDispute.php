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
 * @property int $customer_claimed_count
 * @property int $system_count
 * @property string $status
 * @property string|null $resolution_notes
 * @property \Carbon\CarbonInterface|null $resolved_at
 * @property \App\Models\Vendor $vendor
 * @property \App\Models\Customer $customer
 */
class JarDispute extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope(new ScopesByVendor());
    }

    protected $casts = [
        'customer_claimed_count' => 'integer',
        'system_count' => 'integer',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}