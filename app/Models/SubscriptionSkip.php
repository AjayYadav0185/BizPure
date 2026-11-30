<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $subscription_id
 * @property \Carbon\CarbonInterface $skip_date
 * @property string|null $reason
 * @property \App\Models\Subscription $subscription
 *
 * Not vendor-scoped directly; accessed through its vendor-scoped subscription.
 */
class SubscriptionSkip extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'skip_date' => 'date',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}