<?php

namespace App\Models;

use App\Models\Product;
use App\Models\Customer;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $table = "subscriptions";

    protected $fillable = [
        "vendor_id",
        "customer_id",
        "product_id",
        "quantity_per_delivery",
        "frequency_type",
        "weekdays",
        "interval_days",
        "monthly_dates",
        "preferred_slot",
        "start_date",
        "end_date",
        "status",
        "pause_from",
        "pause_until",
    ];

    protected $casts = [
        "quantity_per_delivery" => "integer",
        "frequency_type" => "string",
        "weekdays" => "json",
        "interval_days" => "integer",
        "monthly_dates" => "json",
        "preferred_slot" => "string",
        "start_date" => "date",
        "end_date" => "date",
        "status" => "string",
        "pause_from" => "date",
        "pause_until" => "date",
        ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(ScheduledDelivery::class);
    }

    public function isActive(): bool
    {
        return $this->status === "active";
    }

    public function isPaused(): bool
    {
        return $this->status === "paused";
    }

    public function isCancelled(): bool
    {
        return $this->status === "cancelled";
    }
}